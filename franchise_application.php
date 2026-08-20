<?php
// franchise_application.php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

require_once 'includes/config.php';
require_once 'includes/security.php';

$is_ajax_request = (
    (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
    (strpos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false)
);

$success_msg = '';
$error_msg = '';
$swal_alert = null;
$allowed_business_types = ['sole_proprietorship', 'partnership', 'corporation', 'llc'];
$csrf_token = generateCSRFToken();
$has_pending_application = false;
$latest_application = null;
$application_number = '';

function getUserByIdForSession($conn, $user_id) {
    $user_id = (int)$user_id;
    if ($user_id <= 0) {
        return null;
    }

    $query = "SELECT id, email, full_name, user_type, account_type FROM users WHERE id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = $result ? mysqli_fetch_assoc($result) : null;
    if ($result) {
        mysqli_free_result($result);
    }
    mysqli_stmt_close($stmt);
    return $user ?: null;
}

function getUserByEmailForSession($conn, $email) {
    $email = trim((string)$email);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return null;
    }

    $query = "SELECT id, email, full_name, user_type, account_type FROM users WHERE email = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = $result ? mysqli_fetch_assoc($result) : null;
    if ($result) {
        mysqli_free_result($result);
    }
    mysqli_stmt_close($stmt);
    return $user ?: null;
}

function resolveFranchiseSessionUserId($conn) {
    $session_user_id = (int)($_SESSION['user_id'] ?? 0);
    $session_email = trim((string)($_SESSION['email'] ?? ''));

    if ($session_user_id > 0) {
        $user = getUserByIdForSession($conn, $session_user_id);
        if ($user) {
            return ['ok' => true, 'user_id' => (int)$user['id'], 'recovered' => false];
        }
    }

    if ($session_email !== '') {
        $user = getUserByEmailForSession($conn, $session_email);
        if ($user) {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_type'] = $user['user_type'] ?: ($_SESSION['user_type'] ?? 'customer');
            $_SESSION['account_type'] = $user['account_type'] ?: ($_SESSION['account_type'] ?? 'individual');
            return ['ok' => true, 'user_id' => (int)$user['id'], 'recovered' => true];
        }
    }

    return [
        'ok' => false,
        'message' => 'Your account session is out of sync with the database. Please sign in again and retry your submission.'
    ];
}

$session_resolution = resolveFranchiseSessionUserId($conn);
if (!$session_resolution['ok']) {
    $session_error = $session_resolution['message'];
    unset($_SESSION['user_id'], $_SESSION['email'], $_SESSION['full_name'], $_SESSION['user_type'], $_SESSION['account_type'], $_SESSION['role_id'], $_SESSION['permissions'], $_SESSION['has_backoffice_access']);

    if ($is_ajax_request || $_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => $session_error
        ]);
        mysqli_close($conn);
        exit;
    }

    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$user_id = (int)$session_resolution['user_id'];
if (!empty($session_resolution['recovered'])) {
    error_log("Franchise submission session recovered by email for user {$user_id}.");
}

// Load latest application for workflow guidance
$latest_query = "SELECT id, application_number, status, created_at FROM franchise_applications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1";
$latest_stmt = mysqli_prepare($conn, $latest_query);
if ($latest_stmt) {
    mysqli_stmt_bind_param($latest_stmt, "i", $user_id);
    mysqli_stmt_execute($latest_stmt);
    $latest_result = mysqli_stmt_get_result($latest_stmt);
    $latest_application = mysqli_fetch_assoc($latest_result);
    mysqli_stmt_close($latest_stmt);

    if ($latest_application && ($latest_application['status'] ?? '') === 'pending') {
        $has_pending_application = true;
    }
}

function getFormInput($key, $default = '') {
    return trim((string)($_POST[$key] ?? $default));
}

function oldFormValue($key, $fallback = '') {
    return htmlspecialchars((string)($_POST[$key] ?? $fallback), ENT_QUOTES, 'UTF-8');
}

function isOldSelected($key, $value, $fallback = '') {
    $current = (string)($_POST[$key] ?? $fallback);
    return $current === $value ? 'selected' : '';
}

function iniSizeToBytes($value) {
    $value = trim((string)$value);
    if ($value === '') {
        return 0;
    }

    $unit = strtolower(substr($value, -1));
    $number = (float)$value;

    switch ($unit) {
        case 'g':
            $number *= 1024;
            // no break
        case 'm':
            $number *= 1024;
            // no break
        case 'k':
            $number *= 1024;
            break;
    }

    return (int)$number;
}

function getFranchiseMaxUploadBytes() {
    $five_mb = 5 * 1024 * 1024;
    $upload_limit = iniSizeToBytes(ini_get('upload_max_filesize'));
    $post_limit = iniSizeToBytes(ini_get('post_max_size'));

    $limits = [];
    if ($upload_limit > 0) {
        $limits[] = $upload_limit;
    }
    if ($post_limit > 0) {
        $limits[] = $post_limit;
    }

    if (empty($limits)) {
        return $five_mb;
    }

    return max(1, min($five_mb, min($limits)));
}

function formatFileSizeLabel($bytes) {
    $bytes = max(0, (int)$bytes);
    if ($bytes >= 1024 * 1024) {
        return number_format($bytes / (1024 * 1024), 1) . 'MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . 'KB';
    }
    return $bytes . 'B';
}

function tableExists($conn, $table_name) {
    $query = "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "s", $table_name);
    $ok = mysqli_stmt_execute($stmt);
    $exists = false;
    if ($ok) {
        $result = mysqli_stmt_get_result($stmt);
        if ($result) {
            $exists = mysqli_num_rows($result) > 0;
            mysqli_free_result($result);
        }
    }
    mysqli_stmt_close($stmt);
    return $exists;
}

function resolveSubmissionFailureMessage($conn, $error_msg, $exception, $submission_stage) {
    $error_msg = trim((string)$error_msg);
    if ($error_msg !== '') {
        return $error_msg;
    }

    $runtime_message = trim((string)($exception instanceof Throwable ? $exception->getMessage() : ''));
    if ($runtime_message !== '') {
        if (stripos($runtime_message, 'duplicate') !== false && stripos($runtime_message, 'application_number') !== false) {
            return "A duplicate application number was generated. Please submit again.";
        }
        return $runtime_message;
    }

    $db_error = trim((string)mysqli_error($conn));
    if ($db_error !== '') {
        return "Submission failed during {$submission_stage}: {$db_error}";
    }

    return "Submission failed during {$submission_stage}. Please check server error logs.";
}

function generateUniqueFranchiseApplicationNumber($conn, $user_id) {
    $prefix = 'FR-' . date('Ymd') . '-' . str_pad((string)$user_id, 6, '0', STR_PAD_LEFT) . '-';

    for ($attempt = 0; $attempt < 6; $attempt++) {
        try {
            $suffix = strtoupper(bin2hex(random_bytes(2)));
        } catch (Throwable $e) {
            $suffix = strtoupper(dechex(mt_rand(0, 65535)));
        }
        $candidate = $prefix . str_pad($suffix, 4, '0', STR_PAD_LEFT);

        $check_query = "SELECT id FROM franchise_applications WHERE application_number = ? LIMIT 1";
        $check_stmt = mysqli_prepare($conn, $check_query);
        if (!$check_stmt) {
            return $candidate;
        }

        mysqli_stmt_bind_param($check_stmt, "s", $candidate);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);
        $exists = mysqli_stmt_num_rows($check_stmt) > 0;
        mysqli_stmt_close($check_stmt);

        if (!$exists) {
            return $candidate;
        }
    }

    return $prefix . strtoupper(substr(md5(uniqid((string)$user_id, true)), 0, 6));
}

$max_document_size_bytes = getFranchiseMaxUploadBytes();
$max_document_size_label = formatFileSizeLabel($max_document_size_bytes);

function getFranchiseReviewerIds($conn) {
    $reviewer_ids = [];

    // Always include legacy admin accounts.
    foreach (getAdminUserIds($conn) as $admin_id) {
        $reviewer_ids[intval($admin_id)] = true;
    }

    // Include active role-based users who can review franchise applications.
    $required_tables = ['users', 'roles', 'role_permissions', 'permissions'];
    $can_query_role_reviewers = true;
    foreach ($required_tables as $table_name) {
        if (!tableExists($conn, $table_name)) {
            $can_query_role_reviewers = false;
            error_log("Franchise reviewer lookup skipped: missing table {$table_name}");
            break;
        }
    }

    if ($can_query_role_reviewers) {
        $query = "SELECT DISTINCT u.id
                  FROM users u
                  INNER JOIN roles r ON u.role_id = r.id AND r.is_active = 1
                  INNER JOIN role_permissions rp ON r.id = rp.role_id
                  INNER JOIN permissions p ON rp.permission_id = p.id
                  WHERE u.is_active = 1
                    AND p.name IN ('franchise.view', 'franchise.manage', 'users.view', 'admin.view')";

        $result = mysqli_query($conn, $query);
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $reviewer_ids[intval($row['id'])] = true;
            }
            mysqli_free_result($result);
        } else {
            error_log("Franchise reviewer lookup failed: " . mysqli_error($conn));
        }
    }

    return array_keys($reviewer_ids);
}

function notifyAdminsOfFranchiseSubmission($conn, $application_id, $application_number, $business_name, $contact_person) {
    try {
        $reviewer_ids = getFranchiseReviewerIds($conn);
    } catch (Throwable $e) {
        error_log("Franchise notification reviewer lookup failed: " . $e->getMessage());
        return;
    }

    if (empty($reviewer_ids)) {
        error_log("Franchise notification skipped: no reviewer recipients found.");
        return;
    }

    $title = "New Franchise Application";
    $message = $business_name . " submitted application " . $application_number . " (" . $contact_person . ").";

    foreach ($reviewer_ids as $reviewer_id) {
        $ok = createNotification(
            $conn,
            intval($reviewer_id),
            'franchise_submitted',
            $title,
            $message,
            intval($application_id),
            'franchise_application'
        );
        if (!$ok) {
            error_log("Franchise notification insert failed for reviewer {$reviewer_id} and application {$application_id}.");
        }
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && (isset($_POST['submit_application']) || $is_ajax_request)) {
    $transaction_started = false;
    $submission_stage = 'validation';

    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error_msg = "Your session has expired. Please refresh the page and try again.";
    }

    $form_data = [
        'business_name' => getFormInput('business_name'),
        'business_type' => getFormInput('business_type'),
        'tin_number' => getFormInput('tin_number'),
        'dti_sec_number' => getFormInput('dti_sec_number'),
        'bir_registration_number' => getFormInput('bir_registration_number'),
        'mayors_permit' => getFormInput('mayors_permit'),
        'business_address' => getFormInput('business_address'),
        'proposed_location' => getFormInput('proposed_location'),
        'contact_person' => getFormInput('contact_person'),
        'contact_phone' => getFormInput('contact_phone'),
        'contact_email' => getFormInput('contact_email'),
        'capital_investment' => str_replace([',', ' '], '', getFormInput('capital_investment')),
        'business_experience' => getFormInput('business_experience'),
        'marketing_plan' => getFormInput('marketing_plan')
    ];

    $required_fields = [
        'business_name' => 'Business name',
        'business_type' => 'Business type',
        'tin_number' => 'TIN number',
        'dti_sec_number' => 'DTI/SEC registration number',
        'bir_registration_number' => 'BIR registration number',
        'business_address' => 'Business address',
        'proposed_location' => 'Proposed location',
        'contact_person' => 'Contact person',
        'contact_phone' => 'Contact phone',
        'contact_email' => 'Contact email',
        'capital_investment' => 'Capital investment',
        'business_experience' => 'Business experience',
        'marketing_plan' => 'Marketing plan'
    ];

    if (!$error_msg) {
        foreach ($required_fields as $field_key => $field_label) {
            if ($form_data[$field_key] === '') {
                $error_msg = $field_label . " is required.";
                break;
            }
        }
    }

    if (!$error_msg && !in_array($form_data['business_type'], $allowed_business_types, true)) {
        $error_msg = "Please select a valid business type.";
    }

    if (!$error_msg && !filter_var($form_data['contact_email'], FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Please enter a valid contact email address.";
    }

    if (!$error_msg && !preg_match('/^[0-9+\-\s()]{7,20}$/', $form_data['contact_phone'])) {
        $error_msg = "Please enter a valid contact phone number.";
    }

    if (!$error_msg && (!is_numeric($form_data['capital_investment']) || (float)$form_data['capital_investment'] < 100000)) {
        $error_msg = "Capital investment must be at least PHP 100,000.";
    }

    if (!$error_msg && !isset($_POST['agree_terms'])) {
        $error_msg = "You must agree to the terms and conditions before submitting.";
    }

    try {
        if (!$error_msg) {
            $submission_stage = 'session account validation';
            $existing_user = getUserByIdForSession($conn, $user_id);
            if (!$existing_user) {
                throw new RuntimeException('Your account could not be verified. Please sign in again and resubmit your application.');
            }

            $submission_stage = 'duplicate application check';
            // Check if user already has a pending application
            $check_query = "SELECT id FROM franchise_applications WHERE user_id = ? AND status = 'pending'";
            $stmt = mysqli_prepare($conn, $check_query);
            if (!$stmt) {
                throw new RuntimeException("Unable to prepare duplicate application check.");
            }

            mysqli_stmt_bind_param($stmt, "i", $user_id);
            if (!mysqli_stmt_execute($stmt)) {
                $dup_error = trim((string)mysqli_stmt_error($stmt));
                mysqli_stmt_close($stmt);
                throw new RuntimeException($dup_error !== '' ? $dup_error : 'Unable to verify existing pending applications.');
            }
            if (!mysqli_stmt_store_result($stmt)) {
                $dup_error = trim((string)mysqli_stmt_error($stmt));
                mysqli_stmt_close($stmt);
                throw new RuntimeException($dup_error !== '' ? $dup_error : 'Unable to read pending application status.');
            }
            $has_pending_application = mysqli_stmt_num_rows($stmt) > 0;
            mysqli_stmt_close($stmt);

            if ($has_pending_application) {
                $error_msg = "You already have a pending business application.";
            } else {
                $submission_stage = 'application number generation';
                // Generate collision-safe application number
                $application_number = generateUniqueFranchiseApplicationNumber($conn, $user_id);

                $submission_stage = 'transaction start';
                if (!mysqli_begin_transaction($conn)) {
                    throw new RuntimeException('Unable to start application transaction.');
                }
                $transaction_started = true;

                $submission_stage = 'application insert';
                // Insert application
                $insert_query = "INSERT INTO franchise_applications (
                    application_number, user_id, business_name, business_type,
                    tin_number, dti_sec_number, bir_registration_number, mayors_permit,
                    business_address, proposed_location, contact_person,
                    contact_phone, contact_email, capital_investment,
                    business_experience, marketing_plan, status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, NULLIF(?, ''), ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";

                $stmt = mysqli_prepare($conn, $insert_query);
                if (!$stmt) {
                    throw new RuntimeException("Unable to prepare franchise application insert query.");
                }

                $capital_investment = (float)$form_data['capital_investment'];
                mysqli_stmt_bind_param($stmt, "sisssssssssssdss",
                    $application_number,
                    $user_id,
                    $form_data['business_name'],
                    $form_data['business_type'],
                    $form_data['tin_number'],
                    $form_data['dti_sec_number'],
                    $form_data['bir_registration_number'],
                    $form_data['mayors_permit'],
                    $form_data['business_address'],
                    $form_data['proposed_location'],
                    $form_data['contact_person'],
                    $form_data['contact_phone'],
                    $form_data['contact_email'],
                    $capital_investment,
                    $form_data['business_experience'],
                    $form_data['marketing_plan']
                );

                if (!mysqli_stmt_execute($stmt)) {
                    $insert_error = trim((string)mysqli_stmt_error($stmt));
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException($insert_error !== '' ? $insert_error : 'Unable to save franchise application.');
                }
                $application_id = mysqli_insert_id($conn);
                if ($application_id <= 0) {
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException('Application was not saved correctly. Please try again.');
                }
                mysqli_stmt_close($stmt);

                $submission_stage = 'document upload';
                // Handle file uploads and fail fast on upload/document issues
                $upload_result = handleFileUploads($conn, $application_id, $max_document_size_bytes);
                if (!$upload_result['success']) {
                    $upload_error = trim((string)($upload_result['message'] ?? ''));
                    throw new RuntimeException($upload_error !== '' ? $upload_error : 'Document upload validation failed.');
                }

                $submission_stage = 'transaction commit';
                if (!mysqli_commit($conn)) {
                    throw new RuntimeException('Application saved but commit failed. Please retry.');
                }
                $transaction_started = false;
                $submission_stage = 'admin notification';
                try {
                    notifyAdminsOfFranchiseSubmission(
                        $conn,
                        $application_id,
                        $application_number,
                        $form_data['business_name'],
                        $form_data['contact_person']
                    );
                } catch (Throwable $notification_error) {
                    error_log("Franchise notification failed after submit {$application_id}: " . $notification_error->getMessage());
                }
                $has_pending_application = true;
                $latest_application = [
                    'id' => $application_id,
                    'application_number' => $application_number,
                    'status' => 'pending',
                    'created_at' => date('Y-m-d H:i:s')
                ];

                $success_msg = "Business application submitted successfully!<br>Your application number is: <strong>" . $application_number . "</strong><br><a href='my_account.php' style='color:#155724;text-decoration:underline;font-weight:600;'>View application status in My Account</a>";
                $swal_alert = [
                    'icon' => 'success',
                    'title' => 'Application Submitted',
                    'text' => 'Your application was sent successfully. Admin reviewers have been notified.'
                ];
                $_POST = [];
            }
        }
    } catch (Throwable $e) {
        if ($transaction_started) {
            mysqli_rollback($conn);
        }

        error_log("Franchise application submission failed for user {$user_id} at stage {$submission_stage}: " . $e->getMessage());
        $error_msg = resolveSubmissionFailureMessage($conn, $error_msg, $e, $submission_stage);
        $swal_alert = [
            'icon' => 'error',
            'title' => 'Submission Failed',
            'text' => $error_msg
        ];
    }

    if ($error_msg && !$swal_alert) {
        $swal_alert = [
            'icon' => 'error',
            'title' => 'Validation Error',
            'text' => $error_msg
        ];
    }

    if ($is_ajax_request) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $error_msg === '',
            'message' => $error_msg === ''
                ? ('Business application submitted successfully. Application Number: ' . $application_number)
                : $error_msg,
            'application_number' => $application_number,
            'has_pending_application' => $has_pending_application,
            'latest_application' => $latest_application
        ]);
        mysqli_close($conn);
        exit;
    }
}

$page_title = "Business Application | Lechon Delights";
include 'includes/header.php';
?>

<div class="franchise-application-page">
    <div class="container">
        <section class="application-hero">
            <div class="application-hero-content">
                <span class="hero-kicker"><i class="fas fa-store"></i> Lechon Delights Partner Program</span>
                <h1>Launch Your Business With A Trusted Lechon Brand</h1>
                <p class="application-subtitle">Submit your franchise application, upload requirements, and track every review step from your account dashboard.</p>
                <div class="hero-chip-row">
                    <span class="hero-chip"><i class="fas fa-shield-alt"></i> Secure document screening</span>
                    <span class="hero-chip"><i class="fas fa-bolt"></i> Faster admin routing</span>
                    <span class="hero-chip"><i class="fas fa-chart-line"></i> Built for scale operations</span>
                </div>
            </div>
            <div class="application-hero-metrics">
                <div class="metric-card">
                    <small>Minimum Capital</small>
                    <strong>PHP 100K</strong>
                </div>
                <div class="metric-card">
                    <small>Validation Stage</small>
                    <strong>Live API Check</strong>
                </div>
                <div class="metric-card">
                    <small>Tracking</small>
                    <strong>My Account Status</strong>
                </div>
            </div>
        </section>
        
        <?php if ($success_msg): ?>
        <div class="alert alert-success" style="background-color: #d4edda; border: 2px solid #28a745; border-radius: 8px; padding: 20px; color: #155724; font-size: 1.05rem;">
            <i class="fas fa-check-circle" style="color: #28a745; margin-right: 10px;"></i> <?php echo $success_msg; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error_msg): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?>
        </div>
        <?php endif; ?>
        
        <div class="application-container">
            <div class="application-form-container">
                <div class="form-header">
                    <h2>Apply for a Lechon Delights Business Partnership</h2>
                    <p>Fill out the form below to start your business application process.</p>
                </div>
                
                <?php if ($has_pending_application && !$success_msg): ?>
                <div class="alert" style="background:#fff8e1;border:1px solid #ffd54f;color:#8a6d3b;border-radius:10px;padding:16px;margin-bottom:22px;">
                    <i class="fas fa-hourglass-half" style="margin-right:8px;color:#f57f17;"></i>
                    You already have a pending business application:
                    <strong><?php echo htmlspecialchars($latest_application['application_number'] ?? ''); ?></strong>
                    <br>
                    Submitted on <?php echo !empty($latest_application['created_at']) ? date('F j, Y g:i a', strtotime($latest_application['created_at'])) : '-'; ?>.
                    <br>
                    Please wait for the admin review from your My Account page.
                </div>
                <div class="form-actions">
                    <a href="my_account.php" class="btn-primary btn-large" style="text-decoration:none;">
                        <i class="fas fa-user-circle"></i> Go to My Account
                    </a>
                </div>
                <?php else: ?>
                <form method="POST" action="" enctype="multipart/form-data" class="application-form" id="franchiseForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                    
                    <!-- Section 1: Business Information -->
                    <div class="form-section">
                        <h3><i class="fas fa-building"></i> Business Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="business_name">Business Name *</label>
                                <input type="text" id="business_name" name="business_name" required
                                    value="<?php echo oldFormValue('business_name'); ?>"
                                    placeholder="Enter your business name">
                            </div>
                            <div class="form-group">
                                <label for="business_type">Business Type *</label>
                                <select id="business_type" name="business_type" required>
                                    <option value="">Select business type</option>
                                    <option value="sole_proprietorship" <?php echo isOldSelected('business_type', 'sole_proprietorship'); ?>>Sole Proprietorship</option>
                                    <option value="partnership" <?php echo isOldSelected('business_type', 'partnership'); ?>>Partnership</option>
                                    <option value="corporation" <?php echo isOldSelected('business_type', 'corporation'); ?>>Corporation</option>
                                    <option value="llc" <?php echo isOldSelected('business_type', 'llc'); ?>>LLC</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="business_address">Business Address *</label>
                                <textarea id="business_address" name="business_address" rows="3" required
                                        placeholder="Complete business address including street, city, province"><?php echo oldFormValue('business_address'); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="proposed_location">Proposed Franchise Location *</label>
                                <textarea id="proposed_location" name="proposed_location" rows="3" required
                                        placeholder="Preferred city/area and target site details"><?php echo oldFormValue('proposed_location'); ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 2: Registration Documents -->
                    <div class="form-section">
                        <h3><i class="fas fa-file-alt"></i> Registration Documents</h3>
                        <p class="section-description">Please provide your business registration details:</p>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="dti_sec_number">DTI/SEC Registration Number *</label>
                                <input type="text" id="dti_sec_number" name="dti_sec_number" required
                                    value="<?php echo oldFormValue('dti_sec_number'); ?>"
                                    placeholder="DTI or SEC registration number">
                                <small class="form-text">For sole proprietorship: DTI Certificate | For partnership/corporation: SEC Registration</small>
                            </div>
                            <div class="form-group">
                                <label for="tin_number">Tax Identification Number (TIN) *</label>
                                <input type="text" id="tin_number" name="tin_number" required
                                    value="<?php echo oldFormValue('tin_number'); ?>"
                                    placeholder="Business TIN">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="bir_registration_number">BIR Registration Number *</label>
                                <input type="text" id="bir_registration_number" name="bir_registration_number" required
                                    value="<?php echo oldFormValue('bir_registration_number'); ?>"
                                    placeholder="BIR registration number">
                            </div>
                            <div class="form-group">
                                <label for="mayors_permit">Mayor's Permit/Business Permit</label>
                                <input type="text" id="mayors_permit" name="mayors_permit"
                                    value="<?php echo oldFormValue('mayors_permit'); ?>"
                                    placeholder="LGU Business Permit Number">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 3: Contact Information -->
                    <div class="form-section">
                        <h3><i class="fas fa-address-book"></i> Contact Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="contact_person">Contact Person *</label>
                                <input type="text" id="contact_person" name="contact_person" required
                                    value="<?php echo oldFormValue('contact_person', $_SESSION['full_name'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="contact_phone">Contact Phone *</label>
                                <input type="tel" id="contact_phone" name="contact_phone" required
                                    value="<?php echo oldFormValue('contact_phone'); ?>"
                                    placeholder="0912-345-6789">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="contact_email">Contact Email *</label>
                                <input type="email" id="contact_email" name="contact_email" required
                                    value="<?php echo oldFormValue('contact_email', $_SESSION['email'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="capital_investment">Capital Investment (PHP) *</label>
                                <input type="number" id="capital_investment" name="capital_investment" required
                                    value="<?php echo oldFormValue('capital_investment'); ?>"
                                    min="100000" step="10000" placeholder="500000">
                                <small class="form-text">Estimated capital you plan to invest</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 4: Business Background -->
                    <div class="form-section">
                        <h3><i class="fas fa-chart-line"></i> Business Background</h3>
                        
                        <div class="form-group">
                            <label for="business_experience">Business Experience *</label>
                            <textarea id="business_experience" name="business_experience" rows="4" required
                                    placeholder="Describe your previous business experience, if any"><?php echo oldFormValue('business_experience'); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="marketing_plan">Marketing Plan *</label>
                            <textarea id="marketing_plan" name="marketing_plan" rows="4" required
                                    placeholder="How do you plan to market your business?"><?php echo oldFormValue('marketing_plan'); ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Section 5: Required Documents Upload -->
                    <div class="form-section">
                        <h3><i class="fas fa-paperclip"></i> Required Documents</h3>
                        <p class="section-description">Please upload scanned copies of the following documents:</p>
                        <div id="docRequirementStatus" class="doc-requirement-status info">Waiting for required documents upload...</div>
                        
                        <div class="documents-grid">
                            <div class="document-item">
                                <label class="document-label">
                                    <span>DTI/SEC Certificate *</span>
                                    <input type="file" name="dti_doc" accept=".pdf,.jpg,.jpeg,.png" required>
                                    <small>PDF, JPG, or PNG format</small>
                                </label>
                            </div>
                            
                            <div class="document-item">
                                <label class="document-label">
                                    <span>BIR Registration *</span>
                                    <input type="file" name="bir_doc" accept=".pdf,.jpg,.jpeg,.png" required>
                                    <small>PDF, JPG, or PNG format</small>
                                </label>
                            </div>
                            
                            <div class="document-item">
                                <label class="document-label">
                                    <span>Mayor's Permit</span>
                                    <input type="file" name="mayor_doc" accept=".pdf,.jpg,.jpeg,.png">
                                    <small>PDF, JPG, or PNG format</small>
                                </label>
                            </div>
                            
                            <div class="document-item">
                                <label class="document-label">
                                    <span>Valid ID of Owner *</span>
                                    <input type="file" name="valid_id" accept=".pdf,.jpg,.jpeg,.png" required>
                                    <small>Driver's License, Passport, or Postal ID</small>
                                </label>
                            </div>
                            
                            <div class="document-item">
                                <label class="document-label">
                                    <span>Proof of Address *</span>
                                    <input type="file" name="address_proof" accept=".pdf,.jpg,.jpeg,.png" required>
                                    <small>Utility bill or barangay clearance</small>
                                </label>
                            </div>
                            
                            <div class="document-item">
                                <label class="document-label">
                                    <span>Business Bank Account Proof</span>
                                    <input type="file" name="bank_proof" accept=".pdf,.jpg,.jpeg,.png">
                                    <small>Bank certificate or statement</small>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Terms and Conditions -->
                    <div class="form-section">
                        <div class="terms-agreement">
                            <input type="checkbox" id="agree_terms" name="agree_terms" required <?php echo isset($_POST['agree_terms']) ? 'checked' : ''; ?>>
                            <label for="agree_terms">
                                I hereby certify that all information provided is true and correct. 
                                I understand that submitting false information may result in rejection of my application. 
                                I agree to the <a href="franchise_terms.php" target="_blank">Franchise Terms and Conditions</a>.
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn-outline" onclick="window.history.back()">Cancel</button>
                        <button type="submit" name="submit_application" class="btn-primary btn-large">
                            <i class="fas fa-paper-plane"></i> Submit Application
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
            
            <!-- Requirements Sidebar -->
            <div class="requirements-sidebar">
                <div class="requirements-card">
                    <h3><i class="fas fa-clipboard-check"></i> Application Requirements</h3>
                    <div class="requirements-list">
                        <div class="requirement-item">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <strong>Business Registration</strong>
                                <small>DTI for sole proprietorship or SEC for corporations</small>
                            </div>
                        </div>
                        
                        <div class="requirement-item">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <strong>Local Permits</strong>
                                <small>Barangay Clearance and Mayor's Business Permit</small>
                            </div>
                        </div>
                        
                        <div class="requirement-item">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <strong>Tax Registration</strong>
                                <small>BIR Registration and TIN</small>
                            </div>
                        </div>
                        
                        <div class="requirement-item">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <strong>Sanitary Permit</strong>
                                <small>From Local Government Unit (LGU)</small>
                            </div>
                        </div>
                        
                        <div class="requirement-item">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <strong>Bank Account</strong>
                                <small>Business bank account with proof</small>
                            </div>
                        </div>
                        
                        <div class="requirement-item">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <strong>Valid IDs</strong>
                                <small>Government-issued IDs of owners</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="investment-info">
                        <h4>Business Investment Range</h4>
                        <ul>
                            <li>Standard Store: &#8369;500,000 - &#8369;1,000,000</li>
                            <li>Premium Store: &#8369;1,000,000 - &#8369;2,000,000</li>
                            <li>Mall Kiosk: &#8369;300,000 - &#8369;500,000</li>
                        </ul>
                    </div>
                    
                    <div class="support-info">
                        <h4>What We Provide</h4>
                        <ul>
                            <li>Business Licensing Support</li>
                            <li>Operations Manual</li>
                            <li>Staff Training</li>
                            <li>Marketing Materials</li>
                            <li>Ongoing Support</li>
                            <li>Supply Chain Access</li>
                        </ul>
                    </div>
                    
                    <div class="contact-support">
                        <h4>Need Help?</h4>
                        <p>Contact our Business Partnership Team:</p>
                        <p><i class="fas fa-phone"></i> (02) 8123-4567</p>
                        <p><i class="fas fa-envelope"></i> franchise@lechondelights.com</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.franchise-application-page {
    --food-red: #b3261e;
    --food-orange: #ef6b2e;
    --food-ink: #2f1a12;
    --food-cream: #fff4e5;
    --food-shadow: 0 20px 44px rgba(60, 34, 21, 0.12);
    padding: 88px 0 64px;
    background:
        radial-gradient(circle at 90% -10%, rgba(239, 107, 46, 0.22), transparent 42%),
        radial-gradient(circle at -10% 10%, rgba(179, 38, 30, 0.12), transparent 34%),
        linear-gradient(180deg, #fffaf2 0%, #fff4e8 46%, #fffdf9 100%);
    min-height: 100vh;
}

.application-hero {
    display: grid;
    grid-template-columns: 1.75fr 1fr;
    gap: 24px;
    padding: 28px;
    border-radius: 20px;
    margin-bottom: 24px;
    background: linear-gradient(135deg, rgba(179, 38, 30, 0.94), rgba(239, 107, 46, 0.92));
    box-shadow: 0 22px 40px rgba(101, 34, 16, 0.28);
    color: #fff;
}

.hero-kicker {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.82rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    background: rgba(255, 255, 255, 0.18);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 999px;
    padding: 7px 13px;
    margin-bottom: 14px;
}

.application-hero h1 {
    margin: 0 0 10px;
    line-height: 1.2;
    color: #fff;
    font-size: clamp(1.35rem, 2.3vw, 2rem);
}

.application-hero .application-subtitle {
    margin: 0;
    color: rgba(255, 255, 255, 0.9);
    font-size: 0.97rem;
    line-height: 1.55;
}

.hero-chip-row {
    margin-top: 16px;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.hero-chip {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 12px;
    border-radius: 999px;
    font-size: 0.82rem;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.94);
    border: 1px solid rgba(255, 255, 255, 0.3);
    background: rgba(255, 255, 255, 0.14);
}

.application-hero-metrics {
    display: grid;
    gap: 12px;
}

.metric-card {
    background: rgba(255, 255, 255, 0.2);
    border: 1px solid rgba(255, 255, 255, 0.28);
    border-radius: 14px;
    padding: 14px;
    backdrop-filter: blur(3px);
}

.metric-card small {
    display: block;
    opacity: 0.84;
    font-size: 0.78rem;
    margin-bottom: 6px;
    letter-spacing: 0.02em;
}

.metric-card strong {
    font-size: 1rem;
    letter-spacing: 0.02em;
}

.application-container {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    max-width: 1400px;
    margin: 0 auto;
}

.application-form-container {
    background: linear-gradient(180deg, #fffefa 0%, #ffffff 100%);
    border-radius: 20px;
    padding: 32px;
    border: 1px solid #f3e4d7;
    box-shadow: var(--food-shadow);
}

.form-header {
    margin-bottom: 34px;
    text-align: left;
    border-bottom: 1px dashed #f0ddd0;
    padding-bottom: 16px;
}

.form-header h2 {
    color: var(--food-ink);
    margin-bottom: 8px;
    font-size: 1.45rem;
}

.form-header p {
    color: #7a5c4b;
    font-size: 0.95rem;
    margin: 0;
}

.form-section {
    margin-bottom: 34px;
    padding-bottom: 20px;
    border-bottom: 1px solid #f3e8df;
}

.form-section:last-child {
    border-bottom: none;
}

.form-section h3 {
    color: var(--food-red);
    margin-bottom: 18px;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.section-description {
    color: #876552;
    margin-bottom: 20px;
    font-size: 0.9rem;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

@media (max-width: 992px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #4b3428;
    font-weight: 600;
    font-size: 0.95rem;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #e8dacc;
    border-radius: 12px;
    font-size: 0.95rem;
    font-family: inherit;
    transition: all 0.25s ease;
    background-color: #fffdf9;
    color: #2f1d14;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #e66a2f;
    background-color: white;
    box-shadow: 0 0 0 4px rgba(239, 107, 46, 0.14);
}

.form-text {
    display: block;
    margin-top: 5px;
    color: #8d6f5f;
    font-size: 0.85rem;
}

.doc-requirement-status {
    margin: 10px 0 18px;
    padding: 12px 14px;
    border-radius: 10px;
    font-size: 0.9rem;
    border: 1px solid #e4e9f1;
    background: #f8fafc;
    color: #334155;
}

.doc-requirement-status.success {
    border-color: #86efac;
    background: #f0fdf4;
    color: #166534;
}

.doc-requirement-status.warning {
    border-color: #fcd34d;
    background: #fffbeb;
    color: #92400e;
}

.doc-requirement-status.error {
    border-color: #fca5a5;
    background: #fef2f2;
    color: #991b1b;
}

.application-form.submitted {
    opacity: 0.7;
    pointer-events: none;
}

.post-submit-state {
    margin-top: 18px;
    padding: 18px;
    border-radius: 14px;
    border: 1px solid #bde5c8;
    background: linear-gradient(180deg, #f3fff6 0%, #ffffff 100%);
    color: #1f5130;
}

.post-submit-state h4 {
    margin: 0 0 10px;
    color: #1a6f3c;
    font-size: 1.05rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.post-submit-state p {
    margin: 0 0 8px;
    color: #2e5c3c;
}

.documents-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.document-item {
    background: linear-gradient(180deg, #fff9f4 0%, #fff 100%);
    padding: 18px;
    border-radius: 12px;
    border: 1px dashed #edcdb7;
    transition: all 0.3s;
}

.document-item:hover {
    border-color: #df6b36;
    background-color: #fff7ef;
    transform: translateY(-1px);
}

.document-label {
    display: block;
    cursor: pointer;
}

.document-label span {
    display: block;
    font-weight: 600;
    color: #4f3428;
    margin-bottom: 5px;
}

.document-label input[type="file"] {
    width: 100%;
    padding: 10px 0;
    font-size: 0.9rem;
}

.document-label small {
    color: #8d6f5f;
    font-size: 0.8rem;
}

.terms-agreement {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 20px;
    background: #fffaf2;
    border-radius: 12px;
    border: 1px solid #f1dbc7;
    border-left: 4px solid #df652d;
}

.terms-agreement input {
    margin-top: 5px;
    accent-color: #c62828;
}

.terms-agreement label {
    color: #725241;
    font-size: 0.95rem;
    line-height: 1.5;
}

.terms-agreement a {
    color: #c2421f;
    text-decoration: none;
    font-weight: 500;
}

.terms-agreement a:hover {
    text-decoration: underline;
}

.form-actions {
    display: flex;
    gap: 20px;
    margin-top: 40px;
    padding-top: 30px;
    border-top: 1px solid #f2e2d4;
}

.btn-outline {
    padding: 13px 24px;
    background: #fff8f0;
    color: #b63d1c;
    border: 1px solid #efc5a6;
    border-radius: 12px;
    font-size: 0.95rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-outline:hover {
    background: #b63d1c;
    color: #fff;
}

.application-form-container .btn-primary {
    border-radius: 12px;
    font-weight: 700;
    box-shadow: 0 14px 24px rgba(179, 38, 30, 0.26);
}

.requirements-sidebar {
    position: sticky;
    top: 100px;
    height: fit-content;
}

.requirements-card {
    background: linear-gradient(180deg, #fffefb 0%, #fff 100%);
    border-radius: 20px;
    padding: 24px;
    border: 1px solid #f1dfcf;
    box-shadow: var(--food-shadow);
}

.requirements-card h3 {
    color: #4a2618;
    margin-bottom: 25px;
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.requirements-list {
    margin-bottom: 30px;
}

.requirement-item {
    display: flex;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #f2e5da;
}

.requirement-item:last-child {
    border-bottom: none;
}

.requirement-item i {
    color: #db6632;
    font-size: 1.2rem;
    margin-top: 2px;
}

.requirement-item strong {
    display: block;
    color: #4a2618;
    font-size: 0.95rem;
    margin-bottom: 3px;
}

.requirement-item small {
    color: #876c5d;
    font-size: 0.85rem;
}

.investment-info,
.support-info,
.contact-support {
    margin-top: 30px;
    padding-top: 24px;
    border-top: 1px solid #edf1f5;
}

.investment-info h4,
.support-info h4,
.contact-support h4 {
    color: #4a2618;
    margin-bottom: 15px;
    font-size: 1rem;
}

.investment-info ul,
.support-info ul {
    list-style: none;
    padding-left: 0;
    color: #876c5d;
}

.investment-info li,
.support-info li {
    padding: 5px 0;
    border-bottom: 1px solid #f2e5da;
}

.investment-info li:last-child,
.support-info li:last-child {
    border-bottom: none;
}

.contact-support p {
    color: #876c5d;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.contact-support i {
    color: #df652d;
    width: 20px;
}

@media (max-width: 1200px) {
    .application-hero {
        grid-template-columns: 1fr;
    }

    .application-container {
        grid-template-columns: 1fr;
    }
    
    .requirements-sidebar {
        position: static;
    }
}

@media (max-width: 768px) {
    .franchise-application-page {
        padding: 80px 0 30px;
    }

    .application-hero {
        padding: 20px;
        border-radius: 16px;
    }
    
    .application-form-container {
        padding: 25px;
    }
    
    .documents-grid {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn-outline,
    .btn-primary {
        width: 100%;
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('franchiseForm');
    const serverAlert = <?php echo $swal_alert ? json_encode($swal_alert) : 'null'; ?>;
    if (serverAlert && serverAlert.text) {
        if (typeof Swal !== 'undefined' && Swal && typeof Swal.fire === 'function') {
            Swal.fire({
                icon: serverAlert.icon || 'info',
                title: serverAlert.title || 'Notice',
                text: serverAlert.text,
                confirmButtonText: 'OK'
            });
        } else {
            alert(serverAlert.text);
        }
    }

    if (!form) return;

    const submitBtn = form.querySelector('button[type="submit"]');
    const csrfInput = form.querySelector('input[name="csrf_token"]');
    const docStatusEl = document.getElementById('docRequirementStatus');
    const requiredDocumentKeys = ['dti_doc', 'bir_doc', 'valid_id', 'address_proof'];
    const MAX_FILE_SIZE = <?php echo (int)$max_document_size_bytes; ?>;
    const MAX_FILE_SIZE_LABEL = <?php echo json_encode($max_document_size_label); ?>;

    function showSwal(icon, title, text) {
        if (typeof Swal !== 'undefined' && Swal && typeof Swal.fire === 'function') {
            Swal.fire({
                icon: icon || 'info',
                title: title || 'Notice',
                text: text || '',
                confirmButtonText: 'OK'
            });
        } else if (text) {
            alert(text);
        }
    }

    async function callDocumentCheckApi() {
        const makePhaseError = (message) => {
            const err = new Error(message);
            err.phase = 'document_check';
            return err;
        };

        const selectedDocs = [];
        form.querySelectorAll('input[type="file"]').forEach(input => {
            const file = input.files && input.files[0] ? input.files[0] : null;
            if (!file) {
                return;
            }

            selectedDocs.push({
                doc_type: input.name,
                name: file.name,
                size: file.size,
                mime_type: file.type || ''
            });
        });

        const response = await fetch('api/check_franchise_requirements.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                csrf_token: csrfInput ? csrfInput.value : '',
                required_documents: requiredDocumentKeys,
                documents: selectedDocs
            })
        });

        const rawText = await response.text();
        let data = null;
        try {
            data = JSON.parse(rawText);
        } catch (parseError) {
            throw makePhaseError('Document check returned an invalid response. Please contact admin.');
        }

        if (!response.ok) {
            throw makePhaseError(data && data.message ? data.message : 'Document check request failed');
        }

        if (!data || data.success !== true) {
            throw makePhaseError(data && data.message ? data.message : 'Document validation failed');
        }

        return data;
    }

    async function submitApplicationAjax() {
        const makePhaseError = (message) => {
            const err = new Error(message);
            err.phase = 'submission';
            return err;
        };

        const formData = new FormData(form);
        if (!formData.has('submit_application')) {
            formData.append('submit_application', '1');
        }
        const response = await fetch(form.getAttribute('action') || window.location.href, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });

        const rawText = await response.text();
        let payload = null;

        try {
            payload = JSON.parse(rawText);
        } catch (parseError) {
            const textPreview = (rawText || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
            const shortPreview = textPreview.length > 180 ? textPreview.slice(0, 180) + '...' : textPreview;
            throw makePhaseError(shortPreview ? ('Server returned non-JSON response: ' + shortPreview) : 'Submission returned an invalid response. Please check PHP errors/logs.');
        }

        if (!response.ok || !payload || payload.success !== true) {
            throw makePhaseError(payload && payload.message ? payload.message : 'Application submission failed.');
        }

        return payload;
    }

    function setDocStatus(message, state = 'info') {
        if (!docStatusEl) return;

        docStatusEl.classList.remove('info', 'success', 'warning', 'error');
        docStatusEl.classList.add(state);
        docStatusEl.textContent = message;
    }

    function getSelectedDocumentCount() {
        let count = 0;
        form.querySelectorAll('input[type="file"]').forEach(input => {
            if (input.files && input.files.length > 0) {
                count++;
            }
        });
        return count;
    }

    async function refreshDocumentCheckStatus() {
        if (getSelectedDocumentCount() === 0) {
            setDocStatus('Waiting for required documents upload...', 'info');
            return;
        }

        try {
            const check = await callDocumentCheckApi();
            const labelMap = check.required_document_labels || {};
            const toLabel = key => labelMap[key] || key;

            if (check.ready) {
                setDocStatus('All required documents are complete and valid.', 'success');
            } else if (Array.isArray(check.missing_documents) && check.missing_documents.length > 0) {
                setDocStatus('Missing required documents: ' + check.missing_documents.map(toLabel).join(', '), 'warning');
            } else if (Array.isArray(check.invalid_documents) && check.invalid_documents.length > 0) {
                setDocStatus('Some selected documents need correction.', 'warning');
            } else {
                setDocStatus(check.message || 'Waiting for required documents upload...', 'info');
            }
        } catch (error) {
            setDocStatus('Document requirement checker is temporarily unavailable.', 'error');
        }
    }
    
    // Form validation
    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        const requiredFields = form.querySelectorAll('[required]');
        let isValid = true;
        let validationErrorMessage = '';
        
        // Clear previous errors
        clearErrors();
        
        // Validate required fields
        requiredFields.forEach(field => {
            if (field.type === 'file') {
                return;
            }

            if (field.type === 'checkbox' && !field.checked) {
                showError(field, 'You must agree before submitting');
                isValid = false;
                if (!validationErrorMessage) {
                    validationErrorMessage = 'You must agree to the terms before submitting.';
                }
                return;
            }

            if (!field.value.trim()) {
                showError(field, 'This field is required');
                isValid = false;
                if (!validationErrorMessage) {
                    const label = field.closest('.form-group') ? field.closest('.form-group').querySelector('label') : null;
                    validationErrorMessage = (label ? label.textContent.replace('*', '').trim() : 'A required field') + ' is required.';
                }
            }
        });
        
        // Validate file uploads
        const fileInputs = form.querySelectorAll('input[type="file"][required]');
        fileInputs.forEach(input => {
            if (!input.files || input.files.length === 0) {
                showError(input, 'Please upload the required document');
                isValid = false;
                if (!validationErrorMessage) {
                    validationErrorMessage = 'Please upload all required documents.';
                }
            } else {
                const file = input.files[0];
                const validTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'application/octet-stream'];
                const validExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
                const extension = (file.name.split('.').pop() || '').toLowerCase();
                
                const hasValidType = !file.type || validTypes.includes(file.type);
                const hasValidExtension = validExtensions.includes(extension);
                if (!hasValidType && !hasValidExtension) {
                    showError(input, 'File must be PDF, JPG, or PNG');
                    isValid = false;
                    if (!validationErrorMessage) {
                        validationErrorMessage = 'One or more document files have invalid format.';
                    }
                }
                
                if (file.size > MAX_FILE_SIZE) {
                    showError(input, 'File size must be less than ' + MAX_FILE_SIZE_LABEL);
                    isValid = false;
                    if (!validationErrorMessage) {
                        validationErrorMessage = 'One or more documents exceed the ' + MAX_FILE_SIZE_LABEL + ' limit.';
                    }
                }
            }
        });
        
        // Validate capital investment
        const capitalInput = document.getElementById('capital_investment');
        if (capitalInput.value < 100000) {
            showError(capitalInput, 'Minimum capital investment is PHP 100,000');
            isValid = false;
            if (!validationErrorMessage) {
                validationErrorMessage = 'Minimum capital investment is PHP 100,000.';
            }
        }
        
        if (!isValid) {
            // Scroll to first error
            const firstError = form.querySelector('.error-message');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            showSwal('warning', 'Please Fix The Form', validationErrorMessage || 'Please complete all required fields.');
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking documents...';
        }

        try {
            const documentCheck = await callDocumentCheckApi();

            if (!documentCheck.ready) {
                const labelMap = documentCheck.required_document_labels || {};
                const toLabel = key => labelMap[key] || key;
                const missingLabels = Array.isArray(documentCheck.missing_documents) ? documentCheck.missing_documents.map(toLabel) : [];
                const invalidMessages = Array.isArray(documentCheck.invalid_documents)
                    ? documentCheck.invalid_documents.map(item => item.message || ((item.doc_type || 'Document') + ' is invalid.'))
                    : [];

                if (Array.isArray(documentCheck.missing_documents)) {
                    documentCheck.missing_documents.forEach(docKey => {
                        const input = form.querySelector(`input[type="file"][name="${docKey}"]`);
                        if (input) {
                            showError(input, 'This required document is missing');
                        }
                    });
                }

                if (Array.isArray(documentCheck.invalid_documents)) {
                    documentCheck.invalid_documents.forEach(item => {
                        const input = form.querySelector(`input[type="file"][name="${item.doc_type}"]`);
                        if (input) {
                            showError(input, item.message || 'Invalid document');
                        }
                    });
                }

                setDocStatus(documentCheck.message || 'Please complete all required documents.', 'warning');
                const firstError = form.querySelector('.error-message');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }

                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Application';
                }

                const detailParts = [];
                if (missingLabels.length > 0) {
                    detailParts.push('Missing: ' + missingLabels.join(', '));
                }
                if (invalidMessages.length > 0) {
                    detailParts.push('Invalid: ' + invalidMessages.join(' | '));
                }
                const swalMessage = detailParts.length > 0 ? detailParts.join('\n') : (documentCheck.message || 'Please complete required documents before submitting.');
                showSwal('warning', 'Document Check Failed', swalMessage);
                return;
            }

            setDocStatus('All required documents are complete and valid.', 'success');

            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
            }

            const submitResponse = await submitApplicationAjax();
            const successText = submitResponse && submitResponse.message
                ? submitResponse.message
                : 'Your business application has been submitted.';
            setDocStatus('Submission complete. Admin reviewers have been notified.', 'success');
            showSwal('success', 'Application Submitted', successText);

            form.classList.add('submitted');
            form.querySelectorAll('input, select, textarea, button').forEach(el => {
                el.disabled = true;
            });

            const postSubmitState = document.createElement('div');
            postSubmitState.className = 'post-submit-state';
            postSubmitState.innerHTML = `
                <h4><i class="fas fa-check-circle"></i> Submission Completed</h4>
                <p>Your application number is <strong>${submitResponse.application_number || '-'}</strong>.</p>
                <p>You can track review updates inside your account dashboard.</p>
                <div class="form-actions" style="margin-top:18px;padding-top:0;border-top:none;">
                    <a href="my_account.php" class="btn-primary btn-large" style="text-decoration:none;">
                        <i class="fas fa-user-circle"></i> Track In My Account
                    </a>
                </div>
            `;
            form.parentNode.insertBefore(postSubmitState, form.nextSibling);
        } catch (error) {
            const msg = error && error.message ? error.message : 'Unable to verify documents right now. Please try again.';
            const swalTitle = (error && error.phase === 'submission') ? 'Submission Error' : 'Document Check Error';
            setDocStatus(msg, 'error');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Application';
            }
            showSwal('error', swalTitle, msg);
        }
    });
    
    function showError(field, message) {
        const formGroup = field.closest('.form-group, .document-item, .terms-agreement');
        if (!formGroup) return;
        
        // Remove existing error
        const existingError = formGroup.querySelector('.error-message');
        if (existingError) existingError.remove();
        
        // Add error style
        if (field.type === 'checkbox') {
            formGroup.style.borderColor = '#dc3545';
        } else {
            field.style.borderColor = '#dc3545';
        }
        
        // Create error message
        const errorMsg = document.createElement('div');
        errorMsg.className = 'error-message';
        errorMsg.style.color = '#dc3545';
        errorMsg.style.fontSize = '0.85rem';
        errorMsg.style.marginTop = '5px';
        errorMsg.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
        
        formGroup.appendChild(errorMsg);
    }
    
    function clearErrors() {
        // Remove error messages
        document.querySelectorAll('.error-message').forEach(el => el.remove());
        
        // Reset border colors
        document.querySelectorAll('.form-group input, .form-group select, .form-group textarea, .document-item input').forEach(el => {
            el.style.borderColor = '';
        });

        document.querySelectorAll('.terms-agreement').forEach(el => {
            el.style.borderColor = '';
        });
    }
    
    // Real-time validation for inputs
    form.querySelectorAll('input, select, textarea').forEach(field => {
        field.addEventListener('blur', function() {
            if (this.hasAttribute('required') && !this.value.trim()) {
                showError(this, 'This field is required');
            } else {
                clearFieldError(this);
            }
        });
        
        field.addEventListener('input', function() {
            clearFieldError(this);
        });
    });
    
    function clearFieldError(field) {
        const formGroup = field.closest('.form-group, .document-item, .terms-agreement');
        if (!formGroup) return;
        
        const errorMsg = formGroup.querySelector('.error-message');
        if (errorMsg) errorMsg.remove();
        
        if (field.type === 'checkbox') {
            formGroup.style.borderColor = '';
        } else {
            field.style.borderColor = '';
        }
    }
    
    // File preview functionality
    form.querySelectorAll('input[type="file"]').forEach(input => {
        const label = input.closest('.document-label');
        if (label) {
            const span = label.querySelector('span');
            if (span && !span.dataset.originalLabel) {
                span.dataset.originalLabel = span.textContent.trim();
            }
        }

        input.addEventListener('change', function() {
            const file = this.files[0];
            const currentLabel = this.closest('.document-label');
            const span = currentLabel ? currentLabel.querySelector('span') : null;

            if (span) {
                const originalText = span.dataset.originalLabel || span.textContent.trim();
                if (file) {
                    // Update label with file name
                    span.innerHTML = `${originalText} <br><small style="color: #4caf50;">[OK] ${file.name}</small>`;
                } else {
                    span.textContent = originalText;
                }
            }

            if (file) {
                // Clear any errors
                clearFieldError(this);
            }

            refreshDocumentCheckStatus();
        });
    });
    
    // TIN format validation
    const tinInput = document.getElementById('tin_number');
    if (tinInput) {
        tinInput.addEventListener('input', function() {
            // Remove non-numeric characters
            this.value = this.value.replace(/\D/g, '');
            
            // Format as XXX-XXX-XXX-XXX
            if (this.value.length > 3 && this.value.length <= 6) {
                this.value = this.value.slice(0,3) + '-' + this.value.slice(3);
            } else if (this.value.length > 6 && this.value.length <= 9) {
                this.value = this.value.slice(0,3) + '-' + this.value.slice(3,6) + '-' + this.value.slice(6);
            } else if (this.value.length > 9) {
                this.value = this.value.slice(0,3) + '-' + this.value.slice(3,6) + '-' + this.value.slice(6,9) + '-' + this.value.slice(9,12);
            }
        });
    }

    refreshDocumentCheckStatus();
});
</script>

<?php
// Function to handle file uploads
function getUploadErrorText($error_code, $max_size_label) {
    switch ((int)$error_code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return "File exceeds maximum allowed size of {$max_size_label}.";
        case UPLOAD_ERR_PARTIAL:
            return "File upload was interrupted. Please try again.";
        case UPLOAD_ERR_NO_FILE:
            return "No file uploaded.";
        case UPLOAD_ERR_NO_TMP_DIR:
            return "Missing temporary upload directory on server.";
        case UPLOAD_ERR_CANT_WRITE:
            return "Server failed to write uploaded file.";
        case UPLOAD_ERR_EXTENSION:
            return "A server extension blocked the file upload.";
        default:
            return "Unknown file upload error.";
    }
}

function handleFileUploads($conn, $application_id, $max_file_size) {
    $upload_dir = 'uploads/franchise_documents/';
    $doc_types = ['dti_doc', 'bir_doc', 'mayor_doc', 'valid_id', 'address_proof', 'bank_proof'];
    $required_docs = ['dti_doc', 'bir_doc', 'valid_id', 'address_proof'];
    $doc_labels = [
        'dti_doc' => 'DTI/SEC Certificate',
        'bir_doc' => 'BIR Registration',
        'mayor_doc' => "Mayor's Permit",
        'valid_id' => 'Valid ID',
        'address_proof' => 'Proof of Address',
        'bank_proof' => 'Bank Proof'
    ];
    $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
    $allowed_mime_types = ['application/pdf', 'image/jpeg', 'image/png'];
    $saved_files = [];
    $max_size_label = formatFileSizeLabel($max_file_size);

    // Validate required documents
    foreach ($required_docs as $required_doc) {
        if (!isset($_FILES[$required_doc])) {
            return ['success' => false, 'message' => ($doc_labels[$required_doc] ?? $required_doc) . " is required."];
        }

        if ((int)$_FILES[$required_doc]['error'] !== UPLOAD_ERR_OK) {
            return [
                'success' => false,
                'message' => ($doc_labels[$required_doc] ?? $required_doc) . ': ' . getUploadErrorText($_FILES[$required_doc]['error'], $max_size_label)
            ];
        }
    }

    // Create directory if it doesn't exist
    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0777, true) && !is_dir($upload_dir)) {
        return ['success' => false, 'message' => "Unable to prepare document upload directory."];
    }

    try {
        foreach ($doc_types as $doc_type) {
            if (!isset($_FILES[$doc_type]) || $_FILES[$doc_type]['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $file = $_FILES[$doc_type];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                cleanupUploadedFiles($saved_files);
                return [
                    'success' => false,
                    'message' => ($doc_labels[$doc_type] ?? $doc_type) . ': ' . getUploadErrorText($file['error'], $max_size_label)
                ];
            }

            if ($file['size'] > $max_file_size) {
                cleanupUploadedFiles($saved_files);
                return ['success' => false, 'message' => ($doc_labels[$doc_type] ?? $doc_type) . " must be less than {$max_size_label}."];
            }

            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, $allowed_extensions, true)) {
                cleanupUploadedFiles($saved_files);
                return ['success' => false, 'message' => "Documents must be uploaded as PDF, JPG, or PNG files."];
            }

            $mime_type = function_exists('mime_content_type') ? mime_content_type($file['tmp_name']) : false;
            if ($mime_type !== false && !in_array($mime_type, $allowed_mime_types, true)) {
                cleanupUploadedFiles($saved_files);
                return ['success' => false, 'message' => "One of the uploaded files has an invalid file format."];
            }

            $safe_original_name = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($file['name']));
            $file_name = $application_id . '_' . $doc_type . '_' . time() . '_' . mt_rand(1000, 9999) . '_' . $safe_original_name;
            $file_path = $upload_dir . $file_name;

            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $file_path)) {
                cleanupUploadedFiles($saved_files);
                return ['success' => false, 'message' => "Failed to upload one of the documents. Please try again."];
            }

            $saved_files[] = $file_path;

            // Insert into database
            $query = "INSERT INTO franchise_documents (application_id, document_type, file_name, file_path, uploaded_at) 
                    VALUES (?, ?, ?, ?, NOW())";
            $stmt = mysqli_prepare($conn, $query);
            if (!$stmt) {
                cleanupUploadedFiles($saved_files);
                return ['success' => false, 'message' => "Failed to save uploaded document details."];
            }

            mysqli_stmt_bind_param($stmt, "isss", $application_id, $doc_type, $file_name, $file_path);
            if (!mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                cleanupUploadedFiles($saved_files);
                return ['success' => false, 'message' => "Failed to save uploaded document details."];
            }

            mysqli_stmt_close($stmt);
        }
    } catch (Throwable $e) {
        cleanupUploadedFiles($saved_files);
        error_log("Franchise document upload failed for application {$application_id}: " . $e->getMessage());
        return ['success' => false, 'message' => "Failed to upload documents. Please try again."];
    }

    return ['success' => true, 'message' => 'Documents uploaded successfully'];
}

function cleanupUploadedFiles($file_paths) {
    foreach ($file_paths as $file_path) {
        if (is_string($file_path) && $file_path !== '' && file_exists($file_path)) {
            @unlink($file_path);
        }
    }
}

mysqli_close($conn);
include 'includes/footer.php';
?>
