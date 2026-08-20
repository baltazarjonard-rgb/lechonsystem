<?php
// Database connection
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'lechon_db';

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
mysqli_set_charset($conn, 'utf8mb4');
mysqli_query($conn, "SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");
mysqli_query($conn, "SET collation_connection = 'utf8mb4_general_ci'");

// Set timezone
date_default_timezone_set('Asia/Manila');

// --- Twilio SMS Configuration ---
// For better security, move these to environment variables (.env file) in production.
// You can get these from your Twilio dashboard: https://www.twilio.com/console
define('TWILIO_ACCOUNT_SID', 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'); // Replace with your Account SID
define('TWILIO_AUTH_TOKEN', 'your_auth_token'); // Replace with your Auth Token
define('TWILIO_PHONE_NUMBER', '+15017122661'); // Replace with your Twilio phone number


// Include RBAC functions
require_once __DIR__ . '/rbac.php';

function userAccountControlColumnExists($conn, $column_name) {
    static $column_cache = [];
    $column_name = trim((string)$column_name);
    if ($column_name === '') {
        return false;
    }
    if (array_key_exists($column_name, $column_cache)) {
        return $column_cache[$column_name];
    }
    $safe_column = mysqli_real_escape_string($conn, $column_name);
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE '{$safe_column}'");
    return $column_cache[$column_name] = ($result && mysqli_num_rows($result) > 0);
}

function getUserAccountControlState($conn, $user_id) {
    $default_state = [
        'status' => 'active',
        'notes' => '',
        'restricted_at' => null,
        'restricted_by' => null
    ];

    $user_id = (int)$user_id;
    if ($user_id <= 0 || !$conn || !userAccountControlColumnExists($conn, 'account_control_status')) {
        return $default_state;
    }

    $select_sql = "SELECT account_control_status";
    if (userAccountControlColumnExists($conn, 'access_restriction_notes')) {
        $select_sql .= ", access_restriction_notes";
    }
    if (userAccountControlColumnExists($conn, 'access_restricted_at')) {
        $select_sql .= ", access_restricted_at";
    }
    if (userAccountControlColumnExists($conn, 'access_restricted_by')) {
        $select_sql .= ", access_restricted_by";
    }
    $select_sql .= " FROM users WHERE id = ? LIMIT 1";

    $stmt = mysqli_prepare($conn, $select_sql);
    if (!$stmt) {
        return $default_state;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    if (!$row) {
        return $default_state;
    }

    $status = strtolower(trim((string)($row['account_control_status'] ?? 'active')));
    if (!in_array($status, ['active', 'restricted', 'suspended', 'banned'], true)) {
        $status = 'active';
    }

    return [
        'status' => $status,
        'notes' => (string)($row['access_restriction_notes'] ?? ''),
        'restricted_at' => $row['access_restricted_at'] ?? null,
        'restricted_by' => isset($row['access_restricted_by']) ? (int)$row['access_restricted_by'] : null
    ];
}

function isUserAccessBlockedByControlState($state) {
    $status = strtolower(trim((string)($state['status'] ?? 'active')));
    return in_array($status, ['suspended', 'banned'], true);
}

function getUserAccountControlMessage($state) {
    $status = strtolower(trim((string)($state['status'] ?? 'active')));
    if ($status === 'banned') {
        return 'Your partner account has been banned by the system owner. Please contact support.';
    }
    if ($status === 'suspended') {
        return 'Your partner account has been suspended by the system owner. Please contact support.';
    }
    if ($status === 'restricted') {
        return 'Your partner account is currently under restricted access by the system owner.';
    }
    return 'Your account is active.';
}

// Enhanced user authentication functions
function registerUser($conn, $email, $password, $full_name, $phone = '', $address = '', $account_type = 'individual', $business_name = null, $business_type = null, $business_registration = null, $website = null, $tax_id = null) {
    $email = strtolower(trim((string)$email));
    $full_name = preg_replace('/\s+/', ' ', trim((string)$full_name));
    $phone = trim((string)$phone);
    $address = preg_replace('/\s+/', ' ', trim((string)$address));
    $account_type = strtolower(trim((string)$account_type));
    $business_name = $business_name !== null ? preg_replace('/\s+/', ' ', trim((string)$business_name)) : null;
    $business_type = $business_type !== null ? trim((string)$business_type) : null;
    $business_registration = $business_registration !== null ? trim((string)$business_registration) : null;
    $website = $website !== null ? trim((string)$website) : null;
    $tax_id = $tax_id !== null ? trim((string)$tax_id) : null;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Please provide a valid email address.'];
    }

    if (!preg_match('/^[\p{L}\p{M}\'\-\s]{2,120}$/u', $full_name)) {
        return ['success' => false, 'message' => 'Please provide a valid full name.'];
    }

    if (!preg_match('/^[0-9]{11}$/', $phone)) {
        return ['success' => false, 'message' => 'Phone number must be exactly 11 digits.'];
    }

    if (!in_array($account_type, ['individual', 'organization'], true)) {
        return ['success' => false, 'message' => 'Invalid account type.'];
    }

    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,72}$/', (string)$password)) {
        return ['success' => false, 'message' => 'Password must be 8-72 chars with uppercase, lowercase, number, and symbol.'];
    }

    if (strlen($address) < 10) {
        return ['success' => false, 'message' => 'Please provide a complete delivery address.'];
    }

    if ($account_type === 'organization' && empty($business_name)) {
        return ['success' => false, 'message' => 'Business name is required for organization accounts.'];
    }

    $allowed_business_types = ['restaurant', 'catering', 'hotel', 'corporate', 'school', 'other'];
    if ($business_type !== null && $business_type !== '' && !in_array($business_type, $allowed_business_types, true)) {
        $business_type = 'other';
    }

    if ($website !== null && $website !== '') {
        if (!preg_match('~^https?://~i', $website)) {
            $website = 'https://' . $website;
        }
        if (!filter_var($website, FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => 'Please provide a valid website URL.'];
        }
    } else {
        $website = null;
    }

    if ($business_registration !== null && $business_registration !== '') {
        $business_registration = preg_replace('/[^A-Za-z0-9\- ]/', '', $business_registration);
    } else {
        $business_registration = null;
    }

    if ($tax_id !== null && $tax_id !== '') {
        $tax_id = preg_replace('/[^A-Za-z0-9\- ]/', '', $tax_id);
    } else {
        $tax_id = null;
    }

    $check_query = "SELECT id FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $check_query);
    if (!$stmt) {
        error_log('Register email check prepare failed: ' . mysqli_error($conn));
        return ['success' => false, 'message' => 'Unable to process registration right now.'];
    }

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) {
        mysqli_stmt_close($stmt);
        return ['success' => false, 'message' => 'Email already registered.'];
    }
    mysqli_stmt_close($stmt);

    $phone_check_query = "SELECT id FROM users WHERE phone = ?";
    $phone_stmt = mysqli_prepare($conn, $phone_check_query);
    if ($phone_stmt) {
        mysqli_stmt_bind_param($phone_stmt, "s", $phone);
        mysqli_stmt_execute($phone_stmt);
        mysqli_stmt_store_result($phone_stmt);
        if (mysqli_stmt_num_rows($phone_stmt) > 0) {
            mysqli_stmt_close($phone_stmt);
            return ['success' => false, 'message' => 'Mobile number already registered.'];
        }
        mysqli_stmt_close($phone_stmt);
    } else {
        error_log('Register phone check prepare failed: ' . mysqli_error($conn));
    }

    $hashed_password = password_hash((string)$password, PASSWORD_DEFAULT);
    if ($hashed_password === false) {
        error_log('Password hashing failed during registration for email: ' . $email);
        return ['success' => false, 'message' => 'Unable to process registration right now.'];
    }

    $query = "INSERT INTO users (email, password, full_name, phone, address, account_type, business_name, business_type, business_registration, website, tax_id) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        error_log('Register insert prepare failed: ' . mysqli_error($conn));
        return ['success' => false, 'message' => 'Unable to create your account right now.'];
    }

    mysqli_stmt_bind_param(
        $stmt,
        "sssssssssss",
        $email,
        $hashed_password,
        $full_name,
        $phone,
        $address,
        $account_type,
        $business_name,
        $business_type,
        $business_registration,
        $website,
        $tax_id
    );

    if (mysqli_stmt_execute($stmt)) {
        $user_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
        return ['success' => true, 'user_id' => $user_id];
    }

    $sql_state = mysqli_stmt_sqlstate($stmt);
    $db_error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    error_log('Registration insert failed [' . $sql_state . ']: ' . $db_error);

    return ['success' => false, 'message' => 'Unable to create your account right now. Please try again later.'];
}

/**
 * Sync approved franchise partners into admin portal access while keeping them
 * as organization sellers (data access should be store-scoped in modules).
 */
function syncApprovedFranchisePartnerAccess($conn, $user_id) {
    $user_id = (int)$user_id;
    if ($user_id <= 0) {
        return false;
    }

    $app_query = "SELECT business_name, business_type
                  FROM franchise_applications
                  WHERE user_id = ? AND status = 'approved'
                  ORDER BY reviewed_at DESC, id DESC
                  LIMIT 1";
    $app_stmt = mysqli_prepare($conn, $app_query);
    if (!$app_stmt) {
        error_log("Franchise sync query prepare failed: " . mysqli_error($conn));
        return false;
    }
    mysqli_stmt_bind_param($app_stmt, "i", $user_id);
    mysqli_stmt_execute($app_stmt);
    $app_result = mysqli_stmt_get_result($app_stmt);
    $approved_app = $app_result ? mysqli_fetch_assoc($app_result) : null;
    mysqli_stmt_close($app_stmt);

    if (!$approved_app) {
        return false;
    }

    $business_name = trim((string)($approved_app['business_name'] ?? ''));
    $business_type = trim((string)($approved_app['business_type'] ?? ''));
    if ($business_type === '') {
        $business_type = 'restaurant';
    }

    $role_id = 0;
    $role_query = "SELECT id FROM roles WHERE name = 'business_owner' AND is_active = 1 LIMIT 1";
    $role_result = mysqli_query($conn, $role_query);
    if ($role_result) {
        $role_row = mysqli_fetch_assoc($role_result);
        $role_id = (int)($role_row['id'] ?? 0);
        mysqli_free_result($role_result);
    }

    if ($role_id > 0) {
        $update_query = "UPDATE users
                         SET user_type = 'admin',
                             role_id = ?,
                             account_type = 'organization',
                             business_name = CASE WHEN ? <> '' THEN ? ELSE business_name END,
                             business_type = ?
                         WHERE id = ?";
    } else {
        $update_query = "UPDATE users
                         SET user_type = 'admin',
                             account_type = 'organization',
                             business_name = CASE WHEN ? <> '' THEN ? ELSE business_name END,
                             business_type = ?
                         WHERE id = ?";
    }

    $update_stmt = mysqli_prepare($conn, $update_query);
    if (!$update_stmt) {
        error_log("Franchise sync update prepare failed: " . mysqli_error($conn));
        return false;
    }
    if ($role_id > 0) {
        mysqli_stmt_bind_param($update_stmt, "isssi", $role_id, $business_name, $business_name, $business_type, $user_id);
    } else {
        mysqli_stmt_bind_param($update_stmt, "sssi", $business_name, $business_name, $business_type, $user_id);
    }
    $ok = mysqli_stmt_execute($update_stmt);
    if (!$ok) {
        error_log("Franchise sync update failed: " . mysqli_stmt_error($update_stmt));
    }
    mysqli_stmt_close($update_stmt);

    return $ok;
}

function loginUser($conn, $email, $password) {
    // Updated to support RBAC - includes role_id
    $query = "SELECT id, email, password, full_name, user_type, is_active, account_type, role_id FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);
    
    if (!$stmt) {
        error_log("Login Query Error: " . mysqli_error($conn));
        return ['success' => false, 'message' => 'Database error. Please try again.'];
    }
    
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        $account_control_state = getUserAccountControlState($conn, (int)$row['id']);
        if (isUserAccessBlockedByControlState($account_control_state)) {
            mysqli_stmt_close($stmt);
            return ['success' => false, 'message' => getUserAccountControlMessage($account_control_state)];
        }
        if (!$row['is_active']) {
            mysqli_stmt_close($stmt);
            return ['success' => false, 'message' => 'Account is deactivated. Please contact support.'];
        }
        
        // Verify password - handle both plaintext (for migration) and hashed
        $password_valid = false;
        if (password_verify($password, $row['password'])) {
            $password_valid = true;
        } elseif ($row['password'] === $password) {
            // Temporary: allow plaintext for migration purposes
            // This will be removed after data migration
            $password_valid = true;
            // Hash the password for next login
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $hash_query = "UPDATE users SET password = ? WHERE id = ?";
            $hash_stmt = mysqli_prepare($conn, $hash_query);
            if ($hash_stmt) {
                mysqli_stmt_bind_param($hash_stmt, "si", $hashed, $row['id']);
                mysqli_stmt_execute($hash_stmt);
                mysqli_stmt_close($hash_stmt);
            }
        }
        
        if ($password_valid) {
            // Ensure approved franchise partners are synced as organization sellers.
            syncApprovedFranchisePartnerAccess($conn, (int)$row['id']);

            // Re-fetch current auth columns after potential sync.
            $refresh_query = "SELECT user_type, account_type, role_id FROM users WHERE id = ? LIMIT 1";
            $refresh_stmt = mysqli_prepare($conn, $refresh_query);
            if ($refresh_stmt) {
                mysqli_stmt_bind_param($refresh_stmt, "i", $row['id']);
                mysqli_stmt_execute($refresh_stmt);
                $refresh_result = mysqli_stmt_get_result($refresh_stmt);
                if ($refresh_result && ($fresh = mysqli_fetch_assoc($refresh_result))) {
                    $row['user_type'] = $fresh['user_type'] ?? $row['user_type'];
                    $row['account_type'] = $fresh['account_type'] ?? $row['account_type'];
                    $row['role_id'] = $fresh['role_id'] ?? $row['role_id'];
                }
                mysqli_stmt_close($refresh_stmt);
            }

            $normalized_user_type = strtolower(trim((string)($row['user_type'] ?? '')));
            if (!in_array($normalized_user_type, ['admin', 'employee', 'customer'], true)) {
                $normalized_user_type = 'customer';
            }

            // Update last login
            $update_query = "UPDATE users SET last_login = NOW() WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_query);
            if ($update_stmt) {
                mysqli_stmt_bind_param($update_stmt, "i", $row['id']);
                mysqli_stmt_execute($update_stmt);
                mysqli_stmt_close($update_stmt);
            }

            if ($normalized_user_type !== strtolower(trim((string)($row['user_type'] ?? '')))) {
                $fix_type_query = "UPDATE users SET user_type = ? WHERE id = ?";
                $fix_type_stmt = mysqli_prepare($conn, $fix_type_query);
                if ($fix_type_stmt) {
                    mysqli_stmt_bind_param($fix_type_stmt, "si", $normalized_user_type, $row['id']);
                    mysqli_stmt_execute($fix_type_stmt);
                    mysqli_stmt_close($fix_type_stmt);
                }
            }
            
            mysqli_stmt_close($stmt);
            return [
                'success' => true,
                'user_id' => $row['id'],
                'email' => $row['email'],
                'full_name' => $row['full_name'],
                'user_type' => $normalized_user_type,
                'account_type' => $row['account_type'],
                'role_id' => $row['role_id']
            ];
        }
    }
    
    mysqli_stmt_close($stmt);
    return ['success' => false, 'message' => 'Invalid email or password'];
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        $redirect = urlencode($_SERVER['REQUEST_URI']);
        header("Location: login.php?redirect=$redirect");
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['user_type'] !== 'admin') {
        header("Location: index.php");
        exit;
    }
}

function getUserInfo($conn, $user_id) {
    $query = "SELECT id, email, full_name, phone, address, user_type, account_type, business_name, business_type, created_at, last_login 
              FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $data;
}

function updateUserProfile($conn, $user_id, $full_name, $phone, $address, $business_name = null, $business_type = null) {
    // Validate phone number
    if (!preg_match('/^[0-9]{11}$/', $phone)) {
        return false;
    }
    
    $query = "UPDATE users SET full_name = ?, phone = ?, address = ?, business_name = ?, business_type = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "sssssi", $full_name, $phone, $address, $business_name, $business_type, $user_id);
    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $result;
}

function changePassword($conn, $user_id, $current_password, $new_password) {
    // Verify current password
    $query = "SELECT password FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (password_verify($current_password, $row['password'])) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_query = "UPDATE users SET password = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, "si", $hashed_password, $user_id);
        $result = mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);
        return $result;
    }
    
    return false;
}

// In includes/config.php, add these functions if they don't exist:

/**
 * Generate password reset token for a user
 */
function generateResetToken($conn, $email) {
    // Check if user exists and is active
    $query = "SELECT id FROM users WHERE email = ? AND is_active = 1";
    if ($stmt = mysqli_prepare($conn, $query)) {
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            mysqli_stmt_bind_result($stmt, $user_id);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);
            
            // Generate unique token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store token in database
            $updateQuery = "UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?";
            if ($updateStmt = mysqli_prepare($conn, $updateQuery)) {
                mysqli_stmt_bind_param($updateStmt, "ssi", $token, $expires, $user_id);
                if (mysqli_stmt_execute($updateStmt)) {
                    mysqli_stmt_close($updateStmt);
                    return $token;
                }
                mysqli_stmt_close($updateStmt);
            }
        } else {
            mysqli_stmt_close($stmt);
        }
    }
    return false;
}

/**
 * Validate reset token
 */
function validateResetToken($conn, $token) {
    $query = "SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()";
    if ($stmt = mysqli_prepare($conn, $query)) {
        mysqli_stmt_bind_param($stmt, "s", $token);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            mysqli_stmt_bind_result($stmt, $user_id);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);
            return $user_id;
        }
        mysqli_stmt_close($stmt);
    }
    return false;
}

/**
 * Reset password using token
 */
function resetPassword($conn, $token, $new_password) {
    $user_id = validateResetToken($conn, $token);
    
    if ($user_id) {
        // Hash the new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update password and clear reset token
        $query = "UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?";
        if ($stmt = mysqli_prepare($conn, $query)) {
            mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                return true;
            }
            mysqli_stmt_close($stmt);
        }
    }
    return false;
}

/**
 * Get all active admin user IDs
 */
function getAdminUserIds($conn) {
    $admin_ids = [];
    $query = "SELECT id FROM users WHERE user_type = 'admin' AND is_active = 1";
    $result = mysqli_query($conn, $query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $admin_ids[] = $row['id'];
        }
        mysqli_free_result($result);
    }
    return $admin_ids;
}

/**
 * Create a notification for users
 * @param $conn - Database connection
 * @param $user_id - User ID
 * @param $type - Notification type (order_confirmed, order_preparing, order_delivered, preorder_confirmed, preorder_ready, etc.)
 * @param $title - Notification title
 * @param $message - Notification message
 * @param $related_id - Related order/preorder ID
 * @param $related_type - Type of related item (order, pre_order)
 */
function createNotification($conn, $user_id, $type, $title, $message, $related_id = null, $related_type = null) {
    $notif_query = "INSERT INTO notifications (user_id, type, title, message, related_id, related_type, is_read, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, 0, NOW())";
    $stmt = mysqli_prepare($conn, $notif_query);
    
    if (!$stmt) {
        error_log("Notification Error: " . mysqli_error($conn));
        return false;
    }
    
    mysqli_stmt_bind_param($stmt, "isssss", $user_id, $type, $title, $message, $related_id, $related_type);
    
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return true;
    } else {
        error_log("Notification Insert Error: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return false;
    }
}
?>
