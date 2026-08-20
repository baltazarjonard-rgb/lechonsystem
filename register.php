<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/config.php';

// If already logged in, redirect
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$form_data = [];

if (empty($_SESSION['registration_csrf_token'])) {
    $_SESSION['registration_csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['registration_security'])) {
    $_SESSION['registration_security'] = [
        'attempts' => 0,
        'window_started_at' => time(),
        'blocked_until' => 0,
    ];
}

if (!function_exists('normalizePhilippineMobile')) {
    function normalizePhilippineMobile($phone)
    {
        $cleaned = preg_replace('/[^0-9]/', '', (string)$phone);

        if (preg_match('/^63[0-9]{10}$/', $cleaned)) {
            return '0' . substr($cleaned, 2);
        }

        if (preg_match('/^9[0-9]{9}$/', $cleaned)) {
            return '0' . $cleaned;
        }

        return $cleaned;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $max_attempts = 6;
    $window_seconds = 600;
    $lock_seconds = 900;
    $now = time();

    if (
        isset($_SESSION['registration_security']['window_started_at']) &&
        ($now - (int)$_SESSION['registration_security']['window_started_at']) > $window_seconds
    ) {
        $_SESSION['registration_security']['attempts'] = 0;
        $_SESSION['registration_security']['window_started_at'] = $now;
    }

    if (!empty($_SESSION['registration_security']['blocked_until']) && (int)$_SESSION['registration_security']['blocked_until'] > $now) {
        $wait_seconds = (int)$_SESSION['registration_security']['blocked_until'] - $now;
        $error = 'Too many registration attempts. Please try again in ' . ceil($wait_seconds / 60) . ' minute(s).';
    }

    // Get form data
    $account_type = strtolower(trim($_POST['account_type'] ?? 'individual'));
    $first_name = preg_replace('/\s+/', ' ', trim($_POST['first_name'] ?? ''));
    $last_name = preg_replace('/\s+/', ' ', trim($_POST['last_name'] ?? ''));
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $accept_terms = isset($_POST['accept_terms']);
    
    // Business partner fields
    $business_name = preg_replace('/\s+/', ' ', trim($_POST['business_name'] ?? ''));
    $business_type = 'restaurant';
    $business_registration = trim($_POST['business_registration'] ?? '');
    $website = null;
    $tax_id = trim($_POST['tax_id'] ?? '');
    $street_address = trim($_POST['street_address'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $psgc_region_code = trim($_POST['psgc_region_code'] ?? '');
    $psgc_region_name = trim($_POST['psgc_region_name'] ?? '');
    $psgc_province_code = trim($_POST['psgc_province_code'] ?? '');
    $psgc_province_name = trim($_POST['psgc_province_name'] ?? '');
    $psgc_city_code = trim($_POST['psgc_city_code'] ?? '');
    $psgc_city_name = trim($_POST['psgc_city_name'] ?? '');
    $psgc_barangay_code = trim($_POST['psgc_barangay_code'] ?? '');
    $psgc_barangay_name = trim($_POST['psgc_barangay_name'] ?? '');

    $address_parts = array_filter([
        $street_address,
        $psgc_barangay_name,
        $psgc_city_name,
        $psgc_province_name,
        $psgc_region_name
    ], static function ($part) {
        return $part !== '';
    });

    if (!empty($address_parts)) {
        $address = implode(', ', array_unique($address_parts));
    }

    // Store form data for repopulation
    $form_data = [
        'account_type' => $account_type,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'phone' => $phone,
        'business_name' => $business_name,
        'business_type' => $business_type,
        'business_registration' => $business_registration,
        'tax_id' => $tax_id,
        'street_address' => $street_address,
        'address' => $address,
        'psgc_region_code' => $psgc_region_code,
        'psgc_region_name' => $psgc_region_name,
        'psgc_province_code' => $psgc_province_code,
        'psgc_province_name' => $psgc_province_name,
        'psgc_city_code' => $psgc_city_code,
        'psgc_city_name' => $psgc_city_name,
        'psgc_barangay_code' => $psgc_barangay_code,
        'psgc_barangay_name' => $psgc_barangay_name
    ];

    // Validation
    if ($error === '') {
        $csrf_token = $_POST['csrf_token'] ?? '';
        if (empty($csrf_token) || empty($_SESSION['registration_csrf_token']) || !hash_equals($_SESSION['registration_csrf_token'], $csrf_token)) {
            $error = 'Invalid security token. Please refresh the page and try again.';
        } elseif (!in_array($account_type, ['individual', 'organization'], true)) {
            $error = 'Invalid account type selected.';
        } elseif (!$accept_terms) {
            $error = 'You must accept the Terms of Service and Privacy Policy.';
        } elseif (empty($first_name) || empty($last_name)) {
            $error = 'Please enter your first and last name.';
        } elseif (!preg_match('/^[\p{L}\p{M}\'\-\s]{2,60}$/u', $first_name) || !preg_match('/^[\p{L}\p{M}\'\-\s]{2,60}$/u', $last_name)) {
            $error = 'Please enter a valid first and last name.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,72}$/', $password)) {
            $error = 'Password must be 8-72 characters with uppercase, lowercase, number, and symbol.';
        } elseif (!hash_equals($password, $confirm_password)) {
            $error = 'Passwords do not match.';
        } elseif (empty($phone)) {
            $error = 'Please enter your mobile number.';
        } elseif ($account_type === 'organization' && empty($business_name)) {
            $error = 'Please enter your restaurant name.';
        } elseif (strlen($address) < 10) {
            $error = 'Please provide a complete delivery address.';
        } elseif (
            ($psgc_region_code !== '' || $psgc_region_name !== '' || $psgc_city_code !== '' || $psgc_city_name !== '' || $psgc_barangay_code !== '' || $psgc_barangay_name !== '') &&
            ($psgc_region_name === '' || $psgc_city_name === '' || $psgc_barangay_name === '')
        ) {
            $error = 'Please complete the PSGC address fields (region, city/municipality, and barangay).';
        } elseif (
            (
                $psgc_region_code === '' || $psgc_region_name === '' ||
                $psgc_province_code === '' || $psgc_province_name === '' ||
                $psgc_city_code === '' || $psgc_city_name === '' ||
                $psgc_barangay_code === '' || $psgc_barangay_name === ''
            )
        ) {
            $error = 'Please complete your PSGC address details for Cavite (Region IV-A CALABARZON).';
        } elseif (
            $psgc_region_name !== '' &&
            stripos($psgc_region_name, 'calabarzon') === false
        ) {
            $error = 'Registration is limited to CALABARZON (Region IV-A).';
        } elseif (
            $psgc_region_code !== '' &&
            $psgc_region_code !== '040000000'
        ) {
            $error = 'Registration is limited to CALABARZON (Region IV-A).';
        } elseif (
            $psgc_province_name !== '' &&
            stripos($psgc_province_name, 'cavite') === false
        ) {
            $error = 'Registration is limited to Cavite province.';
        } elseif (
            $psgc_province_code !== '' &&
            $psgc_province_code !== '042100000'
        ) {
            $error = 'Registration is limited to Cavite province.';
        }
    }

    if ($error === '') {
        $phone_cleaned = normalizePhilippineMobile($phone);
        $business_registration = preg_replace('/[^A-Za-z0-9\- ]/', '', $business_registration);
        $tax_id = preg_replace('/[^A-Za-z0-9\- ]/', '', $tax_id);
        $full_name = trim($first_name . ' ' . $last_name);
        $address = preg_replace('/\s+/', ' ', $address);
        if (strlen($address) > 255) {
            $address = substr($address, 0, 255);
        }

        $result = registerUser(
            $conn,
            $email,
            $password,
            $full_name,
            $phone_cleaned,
            $address,
            $account_type,
            $business_name,
            $business_type,
            $business_registration,
            $website,
            $tax_id
        );

        if (!empty($result['success'])) {
            $_SESSION['registration_security'] = [
                'attempts' => 0,
                'window_started_at' => $now,
                'blocked_until' => 0,
            ];
            $_SESSION['registration_csrf_token'] = bin2hex(random_bytes(32));
            session_regenerate_id(true);

            if (isset($result['user_id'])) {
                $registered_user_id = (int)$result['user_id'];
                $_SESSION['user_id'] = $registered_user_id;
                $_SESSION['email'] = $email;
                $_SESSION['full_name'] = $full_name;
                $_SESSION['user_type'] = 'customer';
                $_SESSION['account_type'] = $account_type;
                $_SESSION['role_id'] = null;
                $_SESSION['has_backoffice_access'] = false;
                $_SESSION['permissions'] = [];

                $registered_profile = getUserInfo($conn, $registered_user_id);
                if (!empty($registered_profile)) {
                    $_SESSION['full_name'] = $registered_profile['full_name'] ?? $_SESSION['full_name'];
                    $_SESSION['email'] = $registered_profile['email'] ?? $_SESSION['email'];
                    $_SESSION['user_type'] = strtolower(trim((string)($registered_profile['user_type'] ?? ''))) === 'employee' ? 'employee' :
                        (strtolower(trim((string)($registered_profile['user_type'] ?? ''))) === 'admin' ? 'admin' : 'customer');
                    $_SESSION['account_type'] = $registered_profile['account_type'] ?? $_SESSION['account_type'];
                }
            }

            $_SESSION['register_success'] = true;
            $_SESSION['register_email'] = $email;
            header('Location: index.php');
            exit;
        }

        $error = $result['message'] ?? 'Unable to create your account right now.';
    }

    if ($error !== '') {
        $_SESSION['registration_security']['attempts'] = (int)($_SESSION['registration_security']['attempts'] ?? 0) + 1;
        if ($_SESSION['registration_security']['attempts'] >= $max_attempts) {
            $_SESSION['registration_security']['blocked_until'] = $now + $lock_seconds;
            $_SESSION['registration_security']['attempts'] = 0;
            $_SESSION['registration_security']['window_started_at'] = $now;
            $error = 'Too many registration attempts. Please try again in 15 minutes.';
        }
    }
}

$page_title = "Create Account | Lechon Delights";
include 'includes/header.php';
?>

<!-- SweetAlert2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<!-- Add this for better mobile input handling -->
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">

<style>
.registration-page {
    min-height: calc(100vh - 200px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    -webkit-tap-highlight-color: transparent; /* Remove tap highlight on mobile */
}

.registration-container {
    background-color: white;
    border-radius: 16px;
    box-shadow: 0 15px 50px rgba(0, 0, 0, 0.1);
    max-width: 800px;
    width: 100%;
    overflow: hidden;
    animation: fadeIn 0.6s ease-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

.registration-header {
    background: linear-gradient(135deg, #8B0000 0%, #c62828 100%);
    color: white;
    padding: 30px 40px;
    text-align: center;
}

.registration-header h1 {
    font-size: 2rem;
    margin: 0 0 10px 0;
    font-weight: 700;
}

.registration-header p {
    margin: 0;
    opacity: 0.9;
    font-size: 1.05rem;
}

.registration-body {
    padding: 40px;
}

/* Progress Steps */
.progress-steps {
    display: flex;
    justify-content: space-between;
    margin-bottom: 40px;
    position: relative;
}

.progress-steps::before {
    content: '';
    position: absolute;
    top: 20px;
    left: 10%;
    right: 10%;
    height: 3px;
    background: #e0e0e0;
    z-index: 1;
}

.progress-bar {
    position: absolute;
    top: 20px;
    left: 10%;
    right: 10%;
    height: 3px;
    background: #c62828;
    z-index: 2;
    transition: all 0.3s ease;
    transform-origin: left;
}

.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    z-index: 3;
    flex: 1;
}

.step-number {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #e0e0e0;
    color: #666;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 1.1rem;
    margin-bottom: 10px;
    transition: all 0.3s ease;
    border: 3px solid white;
    -webkit-tap-highlight-color: transparent;
}

.step.active .step-number {
    background: #c62828;
    color: white;
    transform: scale(1.1);
}

.step.completed .step-number {
    background: #4CAF50;
    color: white;
}

.step-label {
    font-size: 0.9rem;
    font-weight: 600;
    color: #666;
    text-align: center;
}

.step.active .step-label {
    color: #c62828;
}

/* Form Steps */
.form-step {
    display: none;
    animation: slideIn 0.5s ease;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateX(30px); }
    to { opacity: 1; transform: translateX(0); }
}

.form-step.active {
    display: block;
}

/* Account Type Selection */
.account-type-selection {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
}

.account-type-card {
    border: 2px solid #e0e0e0;
    border-radius: 12px;
    padding: 30px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: white;
    -webkit-tap-highlight-color: transparent;
    user-select: none;
}

.account-type-card:hover {
    border-color: #c62828;
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
}

.account-type-card.selected {
    border-color: #c62828;
    background: linear-gradient(135deg, rgba(198, 40, 40, 0.05) 0%, rgba(139, 0, 0, 0.05) 100%);
}

.account-type-card i {
    font-size: 3rem;
    color: #c62828;
    margin-bottom: 20px;
}

.account-type-card h3 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 1.3rem;
}

.account-type-card p {
    color: #666;
    font-size: 0.95rem;
    margin: 0;
    line-height: 1.5;
}

/* Form Styles */
.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #333;
    font-weight: 600;
    font-size: 0.95rem;
    -webkit-tap-highlight-color: transparent;
}

.form-control {
    width: 100%;
    padding: 15px 18px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 1rem;
    transition: all 0.3s;
    font-family: inherit;
    background-color: #fafafa;
    -webkit-appearance: none; /* Remove iOS input styling */
    appearance: none;
    min-height: 50px; /* Better touch target */
}

.form-control:focus {
    outline: none;
    border-color: #c62828;
    background-color: white;
    box-shadow: 0 0 0 4px rgba(198, 40, 40, 0.1);
}

.input-with-icon {
    position: relative;
}

.input-with-icon i {
    position: absolute;
    left: 18px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
    font-size: 1.1rem;
    pointer-events: none; /* Prevent icon from interfering with clicks */
}

.input-with-icon .form-control {
    padding-left: 50px;
}

.password-wrapper {
    position: relative;
}

.toggle-password {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #666;
    cursor: pointer;
    padding: 12px; /* Larger touch target */
    font-size: 1.1rem;
    transition: color 0.3s;
    z-index: 10; /* Ensure button is above other elements */
    -webkit-tap-highlight-color: transparent;
}

.toggle-password:hover {
    color: #c62828;
}

/* Form Row */
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

/* Button Styles */
.btn-primary {
    width: 100%;
    padding: 18px; /* Increased padding for better touch */
    background: linear-gradient(135deg, #c62828 0%, #8B0000 100%);
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    position: relative;
    overflow: hidden;
    letter-spacing: 0.5px;
    min-height: 56px; /* Better touch target */
    -webkit-tap-highlight-color: transparent;
    touch-action: manipulation; /* Improve touch response */
}

.btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(198, 40, 40, 0.3);
}

.btn-primary:active {
    transform: translateY(-1px);
}

.btn-primary:disabled {
    background: #cccccc;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.btn-primary.loading {
    color: transparent;
}

.btn-primary.loading::after {
    content: '';
    position: absolute;
    width: 22px;
    height: 22px;
    border: 3px solid rgba(255, 255, 255, 0.3);
    border-top-color: white;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

.btn-secondary {
    width: 100%;
    padding: 18px; /* Increased padding for better touch */
    background: white;
    color: #c62828;
    border: 2px solid #c62828;
    border-radius: 10px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    letter-spacing: 0.5px;
    min-height: 56px; /* Better touch target */
    -webkit-tap-highlight-color: transparent;
    touch-action: manipulation; /* Improve touch response */
}

.btn-secondary:hover {
    background: linear-gradient(135deg, #c62828 0%, #8B0000 100%);
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(198, 40, 40, 0.3);
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}

/* Password Strength */
.password-strength {
    margin-top: 12px;
    font-size: 0.9rem;
}

.strength-indicator {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 8px;
}

.strength-text {
    font-weight: 600;
    min-width: 50px;
}

.strength-bars {
    display: flex;
    gap: 4px;
    flex: 1;
}

.strength-bar {
    flex: 1;
    height: 6px;
    background-color: #e0e0e0;
    border-radius: 3px;
    transition: all 0.3s;
}

.strength-bar.weak {
    background-color: #ff5252;
}

.strength-bar.medium {
    background-color: #ff9800;
}

.strength-bar.strong {
    background-color: #4caf50;
}

/* Terms Agreement */
.terms-agreement {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 25px;
    padding: 15px;
    background-color: #f9f9f9;
    border-radius: 10px;
    border-left: 4px solid #c62828;
}

.terms-agreement input {
    margin-top: 3px;
    accent-color: #c62828;
    cursor: pointer;
    min-width: 18px; /* Better touch target */
    min-height: 18px;
}

.terms-agreement label {
    color: #666;
    font-size: 0.9rem;
    line-height: 1.5;
    cursor: pointer;
    -webkit-tap-highlight-color: transparent;
}

.terms-agreement a {
    color: #c62828;
    text-decoration: none;
    font-weight: 600;
}

.terms-agreement a:hover {
    text-decoration: underline;
}

/* Auth Link */
.auth-link {
    text-align: center;
    margin-top: 25px;
    color: #666;
    font-size: 0.95rem;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.auth-link a {
    color: #c62828;
    text-decoration: none;
    font-weight: 600;
    margin-left: 5px;
    transition: all 0.3s;
}

.auth-link a:hover {
    color: #8B0000;
    text-decoration: underline;
}

/* Social Login Divider */
.social-divider {
    display: flex;
    align-items: center;
    margin: 25px 0 20px;
    gap: 15px;
    color: #999;
    font-size: 0.9rem;
}

.social-divider::before,
.social-divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background-color: #e0e0e0;
}

/* Social Login Buttons */
.social-login-buttons {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 20px;
}

.social-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    background-color: #fafafa;
    color: #333;
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
    min-height: 50px;
}

.social-btn:hover {
    border-color: #333;
    background-color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.social-btn:active {
    transform: translateY(0);
}

.social-btn i {
    font-size: 1.2rem;
}

.social-btn span {
    display: none;
}

/* Social button specific colors */
.google-btn {
    border-color: #EA4335;
    color: #EA4335;
}

.google-btn:hover {
    background-color: #EA4335;
    color: white;
}

.facebook-btn {
    border-color: #1877F2;
    color: #1877F2;
}

.facebook-btn:hover {
    background-color: #1877F2;
    color: white;
}

.twitter-btn {
    border-color: #000;
    color: #000;
}

.twitter-btn:hover {
    background-color: #000;
    color: white;
}

.instagram-btn {
    border-color: #E4405F;
    color: #E4405F;
}

.instagram-btn:hover {
    background-color: #E4405F;
    color: white;
}

@media (min-width: 576px) {
    .social-btn span {
        display: inline;
    }
    
    .social-login-buttons {
        grid-template-columns: 1fr 1fr;
    }
}

/* Mobile-specific fixes */
@media (max-width: 768px) {
    .registration-body {
        padding: 30px 25px;
    }
    
    .account-type-selection {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .progress-steps {
        flex-direction: column;
        gap: 20px;
    }
    
    .progress-steps::before,
    .progress-bar {
        display: none;
    }
    
    .step {
        flex-direction: row;
        gap: 15px;
        width: 100%;
        justify-content: flex-start;
    }
    
    .step-number {
        margin-bottom: 0;
        flex-shrink: 0;
    }
    
    .step-label {
        text-align: left;
    }
    
    /* Fix for mobile inputs */
    input, select, textarea, button {
        font-size: 16px !important; /* Prevents iOS zoom on focus */
    }
    
    .form-control {
        padding: 14px 16px;
        min-height: 52px;
    }
    
    .btn-primary, .btn-secondary {
        padding: 16px;
        min-height: 52px;
        font-size: 1rem;
    }
    
    /* Prevent form from jumping on mobile */
    .registration-container {
        margin: 10px;
        max-width: calc(100% - 20px);
    }
}

@media (max-width: 480px) {
    .registration-header {
        padding: 25px 20px;
    }
    
    .registration-header h1 {
        font-size: 1.6rem;
    }
    
    .registration-body {
        padding: 25px 20px;
    }
    
    .form-actions {
        flex-direction: column;
        gap: 12px;
    }
    
    .account-type-card {
        padding: 20px;
    }
    
    .account-type-card i {
        font-size: 2.5rem;
        margin-bottom: 15px;
    }
    
    /* Ensure buttons are easily tappable */
    button, 
    .account-type-card,
    .terms-agreement label,
    .toggle-password {
        min-height: 44px; /* Apple's recommended minimum touch target */
    }
}

/* Fix for iOS Safari */
@supports (-webkit-overflow-scrolling: touch) {
    .registration-page {
        -webkit-overflow-scrolling: touch;
    }
    
    .form-control {
        font-size: 16px; /* Prevents zoom on iOS */
    }
}

/* Modern Food Registration Refresh */
:root {
    --reg-red: #b3261e;
    --reg-orange: #ef6b2e;
    --reg-cream: #fff8ef;
    --reg-ink: #2a211d;
    --reg-muted: #7c6e65;
    --reg-border: #efddcc;
}

body {
    background:
        radial-gradient(circle at 0% 0%, rgba(239, 107, 46, 0.12), transparent 34%),
        radial-gradient(circle at 100% 12%, rgba(179, 38, 30, 0.1), transparent 30%),
        var(--reg-cream);
}

.registration-page {
    background: transparent;
}

.registration-container {
    border: 1px solid var(--reg-border);
    border-radius: 22px;
    box-shadow: 0 22px 44px rgba(74, 32, 20, 0.14);
}

.registration-header {
    background:
        linear-gradient(130deg, rgba(22, 14, 10, 0.9), rgba(65, 30, 20, 0.78)),
        url('images/about-us-bg.jpg') center/cover no-repeat;
}

.registration-body {
    background: linear-gradient(180deg, #fffaf4 0%, #fff 100%);
}

.step.active .step-number {
    background: linear-gradient(135deg, var(--reg-red), var(--reg-orange));
}

.account-type-card,
.form-control,
.terms-agreement {
    border: 1px solid #ead4c1;
    background: #fffdfb;
}

.account-type-card.selected {
    border-color: #d79972;
    background: #fff5e9;
}

.account-type-card i,
.step.active .step-label,
.auth-link a {
    color: #9a3322;
}

.form-control:focus {
    border-color: #d17148;
    box-shadow: 0 0 0 3px rgba(239, 107, 46, 0.15);
}

.btn-primary {
    background: linear-gradient(135deg, var(--reg-red), var(--reg-orange));
    box-shadow: 0 12px 28px rgba(179, 38, 30, 0.26);
}

.btn-primary:hover {
    box-shadow: 0 16px 34px rgba(179, 38, 30, 0.34);
}

.btn-secondary {
    background: #233f32;
}
</style>

<div class="registration-page">
    <div class="registration-container">
        <div class="registration-header">
            <h1>Create Your Account</h1>
            <p>Join Lechon Delights and start enjoying delicious lechon delivered to your doorstep</p>
        </div>
        
        <div class="registration-body">
            <!-- Progress Steps -->
            <div class="progress-steps">
                <div class="progress-bar" id="progressBar"></div>
                <div class="step active" id="step1">
                    <div class="step-number">1</div>
                    <div class="step-label">Account Type</div>
                </div>
                <div class="step" id="step2">
                    <div class="step-number">2</div>
                    <div class="step-label">Personal Info</div>
                </div>
                <div class="step" id="step3">
                    <div class="step-number">3</div>
                    <div class="step-label">Partner Info</div>
                </div>
                <div class="step" id="step4">
                    <div class="step-number">4</div>
                    <div class="step-label">Create Account</div>
                </div>
            </div>
            
            <form method="POST" action="" id="registrationForm" data-swal-validate="off" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['registration_csrf_token']); ?>">

                <!-- Step 1: Account Type -->
                <div class="form-step active" id="step1Form">
                    <h2 style="color: #333; margin-bottom: 25px; font-size: 1.5rem;">Select Account Type</h2>
                    
                    <div class="account-type-selection">
                        <div class="account-type-card" data-type="individual">
                            <i class="fas fa-user"></i>
                            <h3>Individual</h3>
                            <p>Personal account for ordering lechon for yourself, family, or friends</p>
                        </div>
                        <div class="account-type-card" data-type="organization">
                            <i class="fas fa-building"></i>
                            <h3>Business Partner</h3>
                            <p>Restaurant partner account for listing your branch in Cavite</p>
                        </div>
                    </div>
                    
                    <input type="hidden" name="account_type" id="accountType" value="<?php echo htmlspecialchars($form_data['account_type'] ?? 'individual'); ?>">
                    <input type="hidden" name="psgc_region_name" id="psgcRegionName" value="<?php echo htmlspecialchars($form_data['psgc_region_name'] ?? ''); ?>">
                    <input type="hidden" name="psgc_province_name" id="psgcProvinceName" value="<?php echo htmlspecialchars($form_data['psgc_province_name'] ?? ''); ?>">
                    <input type="hidden" name="psgc_city_name" id="psgcCityName" value="<?php echo htmlspecialchars($form_data['psgc_city_name'] ?? ''); ?>">
                    <input type="hidden" name="psgc_barangay_name" id="psgcBarangayName" value="<?php echo htmlspecialchars($form_data['psgc_barangay_name'] ?? ''); ?>">
                    
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" id="backToLoginBtn">
                            <i class="fas fa-arrow-left"></i>
                            Back to Login
                        </button>
                        <button type="button" class="btn-primary" id="nextStep1">
                            Continue
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Step 2: Personal Information -->
                <div class="form-step" id="step2Form">
                    <h2 style="color: #333; margin-bottom: 25px; font-size: 1.5rem;">Personal Information</h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="firstName">First Name *</label>
                            <input type="text" id="firstName" name="first_name" class="form-control" required 
                                placeholder="Enter your first name"
                                value="<?php echo htmlspecialchars($form_data['first_name'] ?? ''); ?>"
                                autocomplete="given-name">
                        </div>
                        <div class="form-group">
                            <label for="lastName">Last Name *</label>
                            <input type="text" id="lastName" name="last_name" class="form-control" required 
                                placeholder="Enter your last name"
                                value="<?php echo htmlspecialchars($form_data['last_name'] ?? ''); ?>"
                                autocomplete="family-name">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <div class="input-with-icon">
                            <i class="fas fa-envelope"></i>
                            <input type="email" id="email" name="email" class="form-control" required 
                                placeholder="Enter your email address"
                                value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>"
                                autocomplete="email"
                                inputmode="email">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Mobile Number *</label>
                        <div class="input-with-icon">
                            <i class="fas fa-phone"></i>
                            <input type="tel" id="phone" name="phone" class="form-control" required 
                                placeholder="e.g., 09171234567 or +639171234567"
                                value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>"
                                autocomplete="tel"
                                inputmode="tel">
                        </div>
                        <small style="display: block; margin-top: 5px; color: #666; font-size: 0.85rem;">
                            Enter your 11-digit mobile number (starting with 09) or with country code (+63)
                        </small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" id="prevStep2">
                            <i class="fas fa-arrow-left"></i>
                            Back
                        </button>
                        <button type="button" class="btn-primary" id="nextStep2">
                            Continue
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Step 3: Business Partner Information (Conditional) -->
                <div class="form-step" id="step3Form">
                    <h2 style="color: #333; margin-bottom: 25px; font-size: 1.5rem;">Business Partner Information</h2>
                    
                        <div id="organizationFields">
                            <div class="form-group">
                            <label for="businessName">Restaurant Name *</label>
                            <input type="text" id="businessName" name="business_name" class="form-control" 
                                placeholder="Enter your restaurant name"
                                value="<?php echo htmlspecialchars($form_data['business_name'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="businessType">Business Type</label>
                                <select id="businessType" name="business_type" class="form-control">
                                    <option value="restaurant" selected>Restaurant</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="businessRegistration">Business Registration Number</label>
                                <input type="text" id="businessRegistration" name="business_registration" class="form-control" 
                                    placeholder="Enter registration number"
                                    value="<?php echo htmlspecialchars($form_data['business_registration'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="taxId">Tax ID Number</label>
                            <input type="text" id="taxId" name="tax_id" class="form-control" 
                                placeholder="Enter TIN"
                                value="<?php echo htmlspecialchars($form_data['tax_id'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="psgcRegion">Address (PSGC) *</label>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="psgcRegion">Region (CALABARZON only) *</label>
                                <select id="psgcRegion" name="psgc_region_code" class="form-control" required data-selected="<?php echo htmlspecialchars($form_data['psgc_region_code'] ?? ''); ?>">
                                    <option value="">Select region</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="psgcProvince">Province (Cavite only) *</label>
                                <select id="psgcProvince" name="psgc_province_code" class="form-control" required data-selected="<?php echo htmlspecialchars($form_data['psgc_province_code'] ?? ''); ?>">
                                    <option value="">Select province</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="psgcCity">City / Municipality *</label>
                                <select id="psgcCity" name="psgc_city_code" class="form-control" required data-selected="<?php echo htmlspecialchars($form_data['psgc_city_code'] ?? ''); ?>">
                                    <option value="">Select city or municipality</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="psgcBarangay">Barangay *</label>
                                <select id="psgcBarangay" name="psgc_barangay_code" class="form-control" required data-selected="<?php echo htmlspecialchars($form_data['psgc_barangay_code'] ?? ''); ?>">
                                    <option value="">Select barangay</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="streetAddress">House No. / Street / Landmark *</label>
                            <input type="text" id="streetAddress" name="street_address" class="form-control"
                                placeholder="e.g., Blk 5 Lot 2, Brgy. San Agustin"
                                value="<?php echo htmlspecialchars($form_data['street_address'] ?? ''); ?>"
                                maxlength="120"
                                required>
                        </div>
                        <small id="psgcAddressHelp" style="display:block; margin-top:4px; color:#666; font-size:0.84rem;">
                            Registration is limited to Cavite, Region IV-A (CALABARZON).
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="address">Complete Delivery Address *</label>
                        <textarea id="address" name="address" class="form-control" rows="3"
                                placeholder="Your complete address will appear here after selecting PSGC fields"
                                readonly required><?php echo htmlspecialchars($form_data['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" id="prevStep3">
                            <i class="fas fa-arrow-left"></i>
                            Back
                        </button>
                        <button type="button" class="btn-primary" id="nextStep3">
                            Continue
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Step 4: Create Account -->
                <div class="form-step" id="step4Form">
                    <h2 style="color: #333; margin-bottom: 25px; font-size: 1.5rem;">Create Account</h2>
                    
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <div class="password-wrapper input-with-icon">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="password" name="password" class="form-control" required 
                                placeholder="Create a strong password"
                                autocomplete="new-password"
                                minlength="8"
                                maxlength="72"
                                pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,72}"
                                title="Use at least 8 characters with uppercase, lowercase, number, and symbol.">
                            <button type="button" class="toggle-password" aria-label="Toggle password visibility">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength">
                            <div class="strength-indicator">
                                <span class="strength-text" id="strengthText">Weak</span>
                                <div class="strength-bars">
                                    <div class="strength-bar" id="strengthBar1"></div>
                                    <div class="strength-bar" id="strengthBar2"></div>
                                    <div class="strength-bar" id="strengthBar3"></div>
                                    <div class="strength-bar" id="strengthBar4"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmPassword">Confirm Password *</label>
                        <div class="password-wrapper input-with-icon">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="confirmPassword" name="confirm_password" class="form-control" required 
                                placeholder="Confirm your password"
                                autocomplete="new-password">
                            <button type="button" class="toggle-password" aria-label="Toggle password visibility">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="terms-agreement">
                        <input type="checkbox" id="acceptTerms" name="accept_terms" required>
                        <label for="acceptTerms">
                            I agree to the <a href="terms.php" target="_blank">Terms of Service</a> and 
                            <a href="privacy.php" target="_blank">Privacy Policy</a>
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" id="prevStep4">
                            <i class="fas fa-arrow-left"></i>
                            Back
                        </button>
                        <button type="submit" class="btn-primary" id="submitRegistration">
                            <i class="fas fa-user-plus"></i>
                            <span>Create Account</span>
                        </button>
                    </div>
                </div>
            </form>
            
            <!-- Social Registration Divider -->
            <div class="social-divider">
                <span>Or register with</span>
            </div>
            
            <!-- Social Login Buttons -->
            <div class="social-login-buttons">
                <button type="button" class="social-btn google-btn" id="googleRegisterBtn" title="Register with Google">
                    <i class="fab fa-google"></i>
                    <span>Google</span>
                </button>
                <button type="button" class="social-btn facebook-btn" id="facebookRegisterBtn" title="Register with Facebook">
                    <i class="fab fa-facebook-f"></i>
                    <span>Facebook</span>
                </button>
                <button type="button" class="social-btn twitter-btn" id="twitterRegisterBtn" title="Register with X">
                    <i class="fab fa-x-twitter"></i>
                    <span>X</span>
                </button>
                <button type="button" class="social-btn instagram-btn" id="instagramRegisterBtn" title="Register with Instagram">
                    <i class="fab fa-instagram"></i>
                    <span>Instagram</span>
                </button>
            </div>
            
            <div class="auth-link">
                Already have an account? 
                <a href="login.php">Sign in here</a>
            </div>
        </div>
    </div>
</div>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script type="text/plain" data-legacy-registration-script>
document.addEventListener('DOMContentLoaded', function() {
    if (!window.__useLegacyRegistrationScript) {
        return;
    }

    console.log('DOM loaded - registration form initialized');
    
    // Initialize SweetAlert2
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });
    
    // Current step tracking
    let currentStep = 1;
    const totalSteps = 4;
    let accountType = 'individual';
    
    // DOM Elements
    const steps = document.querySelectorAll('.step');
    const formSteps = document.querySelectorAll('.form-step');
    const accountTypeCards = document.querySelectorAll('.account-type-card');
    const accountTypeInput = document.getElementById('accountType');
    const organizationFields = document.getElementById('organizationFields');
    
    // Initialize
    updateProgressBar();
    updateOrganizationFields();
    
    // Debug logging
    console.log('Form steps found:', formSteps.length);
    console.log('Account type cards found:', accountTypeCards.length);
    
    // Back to login button
    document.getElementById('backToLoginBtn').addEventListener('click', function() {
        window.location.href = 'login.php';
    });
    
    // Account Type Selection
    accountTypeCards.forEach(card => {
        card.addEventListener('click', function() {
            console.log('Account type card clicked:', this.dataset.type);
            // Remove selected class from all cards
            accountTypeCards.forEach(c => c.classList.remove('selected'));
            
            // Add selected class to clicked card
            this.classList.add('selected');
            
            // Update account type
            accountType = this.dataset.type;
            accountTypeInput.value = accountType;
            console.log('Account type set to:', accountType);
            
            // Update organization fields visibility
            updateOrganizationFields();
        });
    });
    
    // Step Navigation - SIMPLIFIED EVENT LISTENERS
    document.getElementById('nextStep1').addEventListener('click', function() {
        console.log('Next Step 1 clicked');
        goToStep(2);
    });
    
    document.getElementById('nextStep2').addEventListener('click', function() {
        console.log('Next Step 2 clicked');
        validateStep2();
    });
    
    document.getElementById('nextStep3').addEventListener('click', function() {
        console.log('Next Step 3 clicked');
        validateStep3();
    });
    
    document.getElementById('prevStep2').addEventListener('click', function() {
        console.log('Prev Step 2 clicked');
        goToStep(1);
    });
    
    document.getElementById('prevStep3').addEventListener('click', function() {
        console.log('Prev Step 3 clicked');
        goToStep(2);
    });
    
    document.getElementById('prevStep4').addEventListener('click', function() {
        console.log('Prev Step 4 clicked');
        goToStep(3);
    });
    
    // Toggle password visibility
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', function() {
            const input = this.closest('.password-wrapper').querySelector('input');
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
                this.setAttribute('aria-label', 'Hide password');
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
                this.setAttribute('aria-label', 'Show password');
            }
        });
    });
    
    // Password strength indicator
    const passwordInput = document.getElementById('password');
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strengthBars = [
                document.getElementById('strengthBar1'),
                document.getElementById('strengthBar2'),
                document.getElementById('strengthBar3'),
                document.getElementById('strengthBar4')
            ];
            const strengthText = document.getElementById('strengthText');
            
            let score = 0;
            if (password.length >= 8) score++;
            if (/[A-Z]/.test(password)) score++;
            if (/[0-9]/.test(password)) score++;
            if (/[^A-Za-z0-9]/.test(password)) score++;
            
            // Reset bars
            strengthBars.forEach(bar => {
                bar.className = 'strength-bar';
            });
            
            // Update bars
            for (let i = 0; i < score; i++) {
                if (score <= 1) {
                    strengthBars[i].classList.add('weak');
                    strengthText.textContent = 'Weak';
                    strengthText.style.color = '#ff5252';
                } else if (score <= 2) {
                    strengthBars[i].classList.add('medium');
                    strengthText.textContent = 'Fair';
                    strengthText.style.color = '#ff9800';
                } else {
                    strengthBars[i].classList.add('strong');
                    strengthText.textContent = 'Strong';
                    strengthText.style.color = '#4caf50';
                }
            }
            
            if (password.length === 0) {
                strengthText.textContent = 'Weak';
                strengthText.style.color = '#666';
            }
        });
    }
    
    // Form submission
    const registrationForm = document.getElementById('registrationForm');
    if (registrationForm) {
        registrationForm.addEventListener('submit', function(e) {
            console.log('Form submission attempted');
            e.preventDefault();
            
            // Validate step 4
            if (!validateStep4()) {
                return false;
            }
            
            const submitBtn = document.getElementById('submitRegistration');
            if (submitBtn) {
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;
                const span = submitBtn.querySelector('span');
                if (span) {
                    span.textContent = 'Creating account...';
                }
            }
            
            // Submit form
            console.log('Submitting form...');
            this.submit();
        });
    }
    
    // Functions
    function goToStep(step) {
        console.log('Going to step:', step, 'from current step:', currentStep);
        
        // Validate current step before proceeding
        if (currentStep === 1 && !validateStep1()) {
            console.log('Step 1 validation failed');
            return;
        }
        
        // Update current step
        currentStep = step;
        console.log('Current step updated to:', currentStep);
        
        // Update UI
        updateSteps();
        updateProgressBar();
        
        // Scroll to top of form
        window.scrollTo({ top: 0, behavior: 'smooth' });
        
        // Focus on first input
        setTimeout(() => {
            const formStep = document.getElementById(`step${step}Form`);
            if (formStep) {
                const firstInput = formStep.querySelector('input:not([type="hidden"]), select, textarea');
                if (firstInput) {
                    firstInput.focus();
                    console.log('Focused on:', firstInput.id);
                }
            }
        }, 300);
    }
    
    function updateSteps() {
        console.log('Updating steps UI');
        // Update step indicators
        steps.forEach((step, index) => {
            step.classList.remove('active', 'completed');
            if (index + 1 === currentStep) {
                step.classList.add('active');
            } else if (index + 1 < currentStep) {
                step.classList.add('completed');
            }
        });
        
        // Update form steps
        formSteps.forEach((formStep, index) => {
            formStep.classList.remove('active');
            if (index + 1 === currentStep) {
                formStep.classList.add('active');
                console.log('Activated form step:', index + 1);
            }
        });
    }
    
    function updateProgressBar() {
        const progressBar = document.getElementById('progressBar');
        const progress = ((currentStep - 1) / (totalSteps - 1)) * 100;
        if (progressBar) {
            progressBar.style.width = `${progress}%`;
        }
    }
    
    function updateOrganizationFields() {
        console.log('Updating organization fields for account type:', accountType);
        if (accountType === 'organization') {
            organizationFields.style.display = 'block';
            // Make business name required
            const businessNameInput = document.getElementById('businessName');
            if (businessNameInput) {
                businessNameInput.required = true;
            }
        } else {
            organizationFields.style.display = 'none';
            // Make business name optional
            const businessNameInput = document.getElementById('businessName');
            if (businessNameInput) {
                businessNameInput.required = false;
            }
        }
    }
    
    // Validation functions
    function validateStep1() {
        console.log('Validating step 1, account type:', accountType);
        if (!accountType) {
            Swal.fire({
                icon: 'error',
                title: 'Account Type Required',
                text: 'Please select an account type to continue.',
                confirmButtonColor: '#c62828'
            });
            return false;
        }
        return true;
    }
    
    function validateStep2() {
        console.log('Validating step 2');
        
        const firstName = document.getElementById('firstName').value.trim();
        const lastName = document.getElementById('lastName').value.trim();
        const email = document.getElementById('email').value.trim();
        const phone = document.getElementById('phone').value.trim();
        
        console.log('First name:', firstName);
        console.log('Last name:', lastName);
        console.log('Email:', email);
        console.log('Phone:', phone);
        
        // Check for empty fields
        if (!firstName || !lastName || !email || !phone) {
            console.log('Validation failed: Empty fields');
            Swal.fire({
                icon: 'error',
                title: 'Missing Information',
                text: 'Please fill in all required fields.',
                confirmButtonColor: '#c62828'
            });
            return false;
        }
        
        // Validate email
        if (!isValidEmail(email)) {
            console.log('Validation failed: Invalid email');
            Swal.fire({
                icon: 'error',
                title: 'Invalid Email',
                text: 'Please enter a valid email address.',
                confirmButtonColor: '#c62828'
            });
            return false;
        }
        
        // Validate phone - MUCH MORE FLEXIBLE
        if (!isValidPhone(phone)) {
            console.log('Validation failed: Invalid phone');
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Phone Number',
                    text: 'Please enter a valid Philippine mobile number (e.g., 09XXXXXXXXX).',
                    confirmButtonColor: '#c62828'
                });
                return false;
            }
        
        console.log('Step 2 validation passed');
        goToStep(3);
        return true;
    }
    
    function validateStep3() {
        console.log('Validating step 3');
        
        if (accountType === 'organization') {
            const businessName = document.getElementById('businessName').value.trim();
            console.log('Business name:', businessName);
            
            if (!businessName) {
                console.log('Validation failed: Business name required');
                Swal.fire({
                    icon: 'error',
                    title: 'Business Name Required',
                    text: 'Please enter your business name.',
                    confirmButtonColor: '#c62828'
                });
                return false;
            }
        }
        
        console.log('Step 3 validation passed');
        goToStep(4);
        return true;
    }
    
    function validateStep4() {
        console.log('Validating step 4');
        
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        const terms = document.getElementById('acceptTerms');
        
        console.log('Password length:', password.length);
        console.log('Terms checked:', terms.checked);
        
        if (!password || !confirmPassword) {
            console.log('Validation failed: Password required');
            Swal.fire({
                icon: 'error',
                title: 'Password Required',
                text: 'Please enter and confirm your password.',
                confirmButtonColor: '#c62828'
            });
            return false;
        }
        
        if (password.length < 8) {
            console.log('Validation failed: Password too short');
            Swal.fire({
                icon: 'error',
                title: 'Weak Password',
                text: 'Password must be at least 8 characters long.',
                confirmButtonColor: '#c62828'
            });
            return false;
        }
        
        if (password !== confirmPassword) {
            console.log('Validation failed: Passwords dont match');
            Swal.fire({
                icon: 'error',
                title: 'Passwords Mismatch',
                text: 'Passwords do not match. Please try again.',
                confirmButtonColor: '#c62828'
            });
            return false;
        }
        
        if (!terms.checked) {
            console.log('Validation failed: Terms not accepted');
            Swal.fire({
                icon: 'error',
                title: 'Terms Required',
                text: 'Please accept the Terms of Service and Privacy Policy.',
                confirmButtonColor: '#c62828'
            });
            return false;
        }
        
        console.log('Step 4 validation passed');
        return true;
    }
    
    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    function isValidPhone(phone) {
        // Accept PH mobile formats:
        // 09XXXXXXXXX, 9XXXXXXXXX, +639XXXXXXXXX, 639XXXXXXXXX
        console.log('Validating phone:', phone);
        
        const cleaned = phone.replace(/[^\d]/g, '');
        console.log('Cleaned phone:', cleaned);
        
        const valid =
            /^09\d{9}$/.test(cleaned) ||
            /^9\d{9}$/.test(cleaned) ||
            /^639\d{9}$/.test(cleaned);

        if (valid) {
            console.log('Phone validation passed');
            return true;
        }
        
        console.log('Phone validation failed');
        return false;
    }
    
    // Auto-select account type card based on previous selection
    if (accountType === 'organization') {
        const orgCard = document.querySelector('.account-type-card[data-type="organization"]');
        if (orgCard) {
            orgCard.classList.add('selected');
        }
    }
    
    // Show error message if exists
    <?php if ($error): ?>
    Toast.fire({
        icon: 'error',
        title: '<?php echo addslashes($error); ?>'
    });
    <?php endif; ?>
    
    // Add Enter key support for mobile keyboards
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (currentStep === 1) {
                document.getElementById('nextStep1').click();
            } else if (currentStep === 2) {
                document.getElementById('nextStep2').click();
            } else if (currentStep === 3) {
                document.getElementById('nextStep3').click();
            } else if (currentStep === 4) {
                document.getElementById('submitRegistration').click();
            }
        }
    });
    
    // Test button functionality
    console.log('All event listeners attached');
    console.log('nextStep2 button exists:', !!document.getElementById('nextStep2'));
    console.log('nextStep3 button exists:', !!document.getElementById('nextStep3'));

    // Social Registration Handlers
    document.getElementById('googleRegisterBtn').addEventListener('click', function(e) {
        e.preventDefault();
        window.location.href = 'controllers/google_auth.php?action=register';
    });

    document.getElementById('facebookRegisterBtn').addEventListener('click', function(e) {
        e.preventDefault();
        window.location.href = 'controllers/facebook_auth.php?action=register';
    });

    document.getElementById('twitterRegisterBtn').addEventListener('click', function(e) {
        e.preventDefault();
        window.location.href = 'controllers/twitter_auth.php?action=register';
    });

    document.getElementById('instagramRegisterBtn').addEventListener('click', function(e) {
        e.preventDefault();
        window.location.href = 'controllers/instagram_auth.php?action=register';
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: function(toast) {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        }
    });

    let currentStep = 1;
    const totalSteps = 4;
    const steps = document.querySelectorAll('.step');
    const formSteps = document.querySelectorAll('.form-step');
    const accountTypeCards = document.querySelectorAll('.account-type-card');
    const accountTypeInput = document.getElementById('accountType');
    const organizationFields = document.getElementById('organizationFields');
    let accountType = (accountTypeInput ? accountTypeInput.value : 'individual') || 'individual';

    const regionSelect = document.getElementById('psgcRegion');
    const provinceSelect = document.getElementById('psgcProvince');
    const citySelect = document.getElementById('psgcCity');
    const barangaySelect = document.getElementById('psgcBarangay');
    const streetAddressInput = document.getElementById('streetAddress');
    const addressPreviewInput = document.getElementById('address');
    const psgcAddressHelp = document.getElementById('psgcAddressHelp');
    const psgcRegionNameInput = document.getElementById('psgcRegionName');
    const psgcProvinceNameInput = document.getElementById('psgcProvinceName');
    const psgcCityNameInput = document.getElementById('psgcCityName');
    const psgcBarangayNameInput = document.getElementById('psgcBarangayName');

    const PSGC_API_BASE = 'https://psgc.gitlab.io/api';
    const CALABARZON_REGION_CODE = '040000000';
    const CAVITE_PROVINCE_CODE = '042100000';
    let psgcEnabled = true;

    function showError(title, text) {
        Swal.fire({
            icon: 'error',
            title: title,
            text: text,
            confirmButtonColor: '#c62828'
        });
    }

    function sortByName(items) {
        return [].slice.call(items).sort(function(a, b) {
            return String(a.name || '').localeCompare(String(b.name || ''));
        });
    }

    function setSelectOptions(selectElement, items, placeholder) {
        if (!selectElement) {
            return;
        }
        selectElement.innerHTML = '';
        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = placeholder;
        selectElement.appendChild(defaultOption);

        sortByName(items).forEach(function(item) {
            const option = document.createElement('option');
            option.value = item.code || '';
            option.textContent = item.name || '';
            selectElement.appendChild(option);
        });
    }

    function getSelectedLabel(selectElement) {
        if (!selectElement || selectElement.selectedIndex < 0) {
            return '';
        }
        const selectedOption = selectElement.options[selectElement.selectedIndex];
        if (!selectedOption || !selectedOption.value) {
            return '';
        }
        return selectedOption.textContent.trim();
    }

    function syncAddressPreview() {
        if (!addressPreviewInput) {
            return;
        }

        if (psgcRegionNameInput) {
            psgcRegionNameInput.value = getSelectedLabel(regionSelect);
        }
        if (psgcProvinceNameInput) {
            psgcProvinceNameInput.value = getSelectedLabel(provinceSelect);
        }
        if (psgcCityNameInput) {
            psgcCityNameInput.value = getSelectedLabel(citySelect);
        }
        if (psgcBarangayNameInput) {
            psgcBarangayNameInput.value = getSelectedLabel(barangaySelect);
        }

        if (!psgcEnabled) {
            return;
        }

        const composedAddress = [
            streetAddressInput ? streetAddressInput.value.trim() : '',
            psgcBarangayNameInput ? psgcBarangayNameInput.value.trim() : '',
            psgcCityNameInput ? psgcCityNameInput.value.trim() : '',
            psgcProvinceNameInput ? psgcProvinceNameInput.value.trim() : '',
            psgcRegionNameInput ? psgcRegionNameInput.value.trim() : ''
        ].filter(Boolean).join(', ');

        addressPreviewInput.value = composedAddress;
    }

    function setManualAddressFallback(message) {
        psgcEnabled = false;
        if (psgcAddressHelp) {
            psgcAddressHelp.textContent = message;
            psgcAddressHelp.style.color = '#b71c1c';
        }

        [regionSelect, provinceSelect, citySelect, barangaySelect].forEach(function(selectElement) {
            if (selectElement) {
                selectElement.required = false;
                selectElement.disabled = true;
            }
        });

        if (streetAddressInput) {
            streetAddressInput.required = true;
            streetAddressInput.disabled = true;
            streetAddressInput.value = '';
        }

        if (addressPreviewInput) {
            addressPreviewInput.readOnly = true;
            addressPreviewInput.value = '';
            addressPreviewInput.placeholder = 'PSGC location service is required. Please try again shortly.';
        }
    }

    function resetSelect(selectElement, placeholder) {
        if (!selectElement) {
            return;
        }
        setSelectOptions(selectElement, [], placeholder);
        selectElement.value = '';
        selectElement.disabled = true;
    }

    async function fetchPSGC(path) {
        const response = await fetch(PSGC_API_BASE + path, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        });
        if (!response.ok) {
            throw new Error('PSGC API request failed');
        }
        return response.json();
    }

    async function loadRegions() {
        const regions = await fetchPSGC('/regions');
        const allowedRegions = regions.filter(function(region) {
            return String(region.code || '') === CALABARZON_REGION_CODE ||
                String(region.name || '').toLowerCase().includes('calabarzon');
        });
        setSelectOptions(regionSelect, allowedRegions, allowedRegions.length ? 'Select region' : 'No allowed region');
        regionSelect.disabled = allowedRegions.length === 0;
        if (allowedRegions.length === 1) {
            regionSelect.value = allowedRegions[0].code || CALABARZON_REGION_CODE;
        }
    }

    async function loadProvinces(regionCode) {
        if (!regionCode) {
            resetSelect(provinceSelect, 'Select province');
            return [];
        }

        const provinces = await fetchPSGC('/regions/' + encodeURIComponent(regionCode) + '/provinces');
        const allowedProvinces = provinces.filter(function(province) {
            return String(province.code || '') === CAVITE_PROVINCE_CODE ||
                String(province.name || '').toLowerCase().includes('cavite');
        });
        setSelectOptions(provinceSelect, allowedProvinces, allowedProvinces.length ? 'Select province' : 'No allowed province');
        provinceSelect.disabled = allowedProvinces.length === 0;
        if (allowedProvinces.length === 1) {
            provinceSelect.value = allowedProvinces[0].code || CAVITE_PROVINCE_CODE;
        }
        return allowedProvinces;
    }

    async function loadCities(regionCode, provinceCode) {
        if (!regionCode) {
            resetSelect(citySelect, 'Select city or municipality');
            return [];
        }

        let cities = [];
        if (provinceCode) {
            cities = await fetchPSGC('/provinces/' + encodeURIComponent(provinceCode) + '/cities-municipalities');
        } else {
            cities = await fetchPSGC('/regions/' + encodeURIComponent(regionCode) + '/cities-municipalities');
        }

        setSelectOptions(citySelect, cities, 'Select city or municipality');
        citySelect.disabled = cities.length === 0;
        return cities;
    }

    async function loadBarangays(cityCode) {
        if (!cityCode) {
            resetSelect(barangaySelect, 'Select barangay');
            return [];
        }

        const barangays = await fetchPSGC('/cities-municipalities/' + encodeURIComponent(cityCode) + '/barangays');
        setSelectOptions(barangaySelect, barangays, 'Select barangay');
        barangaySelect.disabled = barangays.length === 0;
        return barangays;
    }

    async function handleRegionChange(isRestore) {
        const regionCode = regionSelect ? regionSelect.value : '';
        if (!isRestore) {
            resetSelect(provinceSelect, 'Select province');
            resetSelect(citySelect, 'Select city or municipality');
            resetSelect(barangaySelect, 'Select barangay');
            if (psgcProvinceNameInput) {
                psgcProvinceNameInput.value = '';
            }
            if (psgcCityNameInput) {
                psgcCityNameInput.value = '';
            }
            if (psgcBarangayNameInput) {
                psgcBarangayNameInput.value = '';
            }
            syncAddressPreview();
        }

        if (!regionCode) {
            syncAddressPreview();
            return;
        }

        const provinces = await loadProvinces(regionCode);
        provinceSelect.required = provinces.length > 0;
        if (provinces.length === 0) {
            await loadCities(regionCode, '');
        } else if (provinces.length === 1 && provinceSelect.value) {
            await handleProvinceChange(true);
        }
        syncAddressPreview();
    }

    async function handleProvinceChange(isRestore) {
        const regionCode = regionSelect ? regionSelect.value : '';
        const provinceCode = provinceSelect ? provinceSelect.value : '';

        if (!isRestore) {
            resetSelect(citySelect, 'Select city or municipality');
            resetSelect(barangaySelect, 'Select barangay');
            if (psgcCityNameInput) {
                psgcCityNameInput.value = '';
            }
            if (psgcBarangayNameInput) {
                psgcBarangayNameInput.value = '';
            }
            syncAddressPreview();
        }

        await loadCities(regionCode, provinceCode);
        syncAddressPreview();
    }

    async function handleCityChange(isRestore) {
        const cityCode = citySelect ? citySelect.value : '';
        if (!isRestore) {
            resetSelect(barangaySelect, 'Select barangay');
            if (psgcBarangayNameInput) {
                psgcBarangayNameInput.value = '';
            }
            syncAddressPreview();
        }

        await loadBarangays(cityCode);
        syncAddressPreview();
    }

    async function restoreAddressSelections() {
        if (!psgcEnabled) {
            return;
        }

        const presetRegion = regionSelect ? (regionSelect.getAttribute('data-selected') || '') : '';
        const presetProvince = provinceSelect ? (provinceSelect.getAttribute('data-selected') || '') : '';
        const presetCity = citySelect ? (citySelect.getAttribute('data-selected') || '') : '';
        const presetBarangay = barangaySelect ? (barangaySelect.getAttribute('data-selected') || '') : '';

        if (!presetRegion) {
            if (regionSelect && regionSelect.value) {
                await handleRegionChange(true);
            }
            syncAddressPreview();
            return;
        }

        regionSelect.value = presetRegion;
        await handleRegionChange(true);

        if (presetProvince && !provinceSelect.disabled) {
            provinceSelect.value = presetProvince;
            await handleProvinceChange(true);
        } else if (!provinceSelect.required) {
            await handleProvinceChange(true);
        }

        if (presetCity && !citySelect.disabled) {
            citySelect.value = presetCity;
            await handleCityChange(true);
        }

        if (presetBarangay && !barangaySelect.disabled) {
            barangaySelect.value = presetBarangay;
        }

        syncAddressPreview();
    }

    function updateSteps() {
        steps.forEach(function(step, index) {
            step.classList.remove('active', 'completed');
            if (index + 1 === currentStep) {
                step.classList.add('active');
            } else if (index + 1 < currentStep) {
                step.classList.add('completed');
            }
        });

        formSteps.forEach(function(formStep, index) {
            formStep.classList.toggle('active', index + 1 === currentStep);
        });
    }

    function updateProgressBar() {
        const progressBar = document.getElementById('progressBar');
        const progress = ((currentStep - 1) / (totalSteps - 1)) * 100;
        if (progressBar) {
            progressBar.style.width = progress + '%';
        }
    }

    function updateOrganizationFields() {
        if (!organizationFields) {
            return;
        }

        const businessNameInput = document.getElementById('businessName');
        if (accountType === 'organization') {
            organizationFields.style.display = 'block';
            if (businessNameInput) {
                businessNameInput.required = true;
            }
        } else {
            organizationFields.style.display = 'none';
            if (businessNameInput) {
                businessNameInput.required = false;
            }
        }
    }

    function goToStep(step) {
        if (step > currentStep) {
            if (currentStep === 1 && !validateStep1()) {
                return;
            }
            if (currentStep === 2 && !validateStep2()) {
                return;
            }
            if (currentStep === 3 && !validateStep3()) {
                return;
            }
        }

        currentStep = step;
        updateSteps();
        updateProgressBar();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    function isValidPhone(phone) {
        const cleaned = phone.replace(/[^\d]/g, '');
        return /^09\d{9}$/.test(cleaned) || /^9\d{9}$/.test(cleaned) || /^639\d{9}$/.test(cleaned);
    }

    function isValidName(name) {
        return /^[\p{L}\p{M}'\-\s]{2,60}$/u.test(name);
    }

    function isStrongPassword(password) {
        return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,72}$/.test(password);
    }

    function validateStep1() {
        if (!accountType || !['individual', 'organization'].includes(accountType)) {
            showError('Account Type Required', 'Please select either Individual or Business Partner to continue.');
            return false;
        }
        return true;
    }

    function validateStep2() {
        const firstName = ((document.getElementById('firstName') || {}).value || '').trim();
        const lastName = ((document.getElementById('lastName') || {}).value || '').trim();
        const email = ((document.getElementById('email') || {}).value || '').trim();
        const phone = ((document.getElementById('phone') || {}).value || '').trim();

        if (!firstName || !lastName || !email || !phone) {
            showError('Missing Information', 'Please fill in all required personal details.');
            return false;
        }

        if (!isValidName(firstName) || !isValidName(lastName)) {
            showError('Invalid Name', 'Please use letters, spaces, apostrophes, or hyphens only.');
            return false;
        }

        if (!isValidEmail(email)) {
            showError('Invalid Email', 'Please enter a valid email address.');
            return false;
        }

        if (!isValidPhone(phone)) {
            showError('Invalid Phone Number', 'Please enter a valid Philippine mobile number (e.g., 09171234567).');
            return false;
        }

        return true;
    }

    function validateStep3() {
        if (accountType === 'organization') {
            const businessName = ((document.getElementById('businessName') || {}).value || '').trim();
            if (!businessName) {
                showError('Restaurant Name Required', 'Please enter your restaurant name.');
                return false;
            }
        }

        if (!addressPreviewInput || addressPreviewInput.value.trim().length < 10) {
            showError('Address Required', 'Please provide a complete delivery address.');
            return false;
        }

        if (!psgcEnabled) {
            showError('Address Service Unavailable', 'PSGC address lookup is currently unavailable. Please try again in a few minutes.');
            return false;
        }

        if (psgcEnabled) {
            if (!regionSelect.value || !provinceSelect.value || !citySelect.value || !barangaySelect.value || !streetAddressInput.value.trim()) {
                showError('Incomplete Address', 'Please complete your CALABARZON region, Cavite province, city/municipality, barangay, and street details.');
                return false;
            }
            if (regionSelect.value !== CALABARZON_REGION_CODE) {
                showError('Region Restricted', 'Registration is available only in Region IV-A (CALABARZON).');
                return false;
            }
            if (provinceSelect.value !== CAVITE_PROVINCE_CODE) {
                showError('Province Restricted', 'Registration is available only in Cavite.');
                return false;
            }
        }

        return true;
    }

    function validateStep4() {
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirmPassword');
        const termsInput = document.getElementById('acceptTerms');
        const password = passwordInput ? passwordInput.value : '';
        const confirmPassword = confirmPasswordInput ? confirmPasswordInput.value : '';

        if (!password || !confirmPassword) {
            showError('Password Required', 'Please enter and confirm your password.');
            return false;
        }

        if (!isStrongPassword(password)) {
            showError('Weak Password', 'Use 8+ characters with uppercase, lowercase, number, and symbol.');
            return false;
        }

        if (password !== confirmPassword) {
            showError('Passwords Mismatch', 'Passwords do not match. Please try again.');
            return false;
        }

        if (!termsInput || !termsInput.checked) {
            showError('Terms Required', 'Please accept the Terms of Service and Privacy Policy.');
            return false;
        }

        return true;
    }

    accountTypeCards.forEach(function(card) {
        card.addEventListener('click', function() {
            accountTypeCards.forEach(function(item) {
                item.classList.remove('selected');
            });
            card.classList.add('selected');
            accountType = card.dataset.type;
            if (accountTypeInput) {
                accountTypeInput.value = accountType;
            }
            updateOrganizationFields();
        });
    });

    accountTypeCards.forEach(function(card) {
        if (card.dataset.type === accountType) {
            card.classList.add('selected');
        }
    });

    const backToLoginBtn = document.getElementById('backToLoginBtn');
    if (backToLoginBtn) {
        backToLoginBtn.addEventListener('click', function() {
            window.location.href = 'login.php';
        });
    }

    const nextStep1 = document.getElementById('nextStep1');
    if (nextStep1) {
        nextStep1.addEventListener('click', function() {
            goToStep(2);
        });
    }

    const nextStep2 = document.getElementById('nextStep2');
    if (nextStep2) {
        nextStep2.addEventListener('click', function() {
            if (validateStep2()) {
                goToStep(3);
            }
        });
    }

    const nextStep3 = document.getElementById('nextStep3');
    if (nextStep3) {
        nextStep3.addEventListener('click', function() {
            if (validateStep3()) {
                goToStep(4);
            }
        });
    }

    const prevStep2 = document.getElementById('prevStep2');
    if (prevStep2) {
        prevStep2.addEventListener('click', function() {
            goToStep(1);
        });
    }

    const prevStep3 = document.getElementById('prevStep3');
    if (prevStep3) {
        prevStep3.addEventListener('click', function() {
            goToStep(2);
        });
    }

    const prevStep4 = document.getElementById('prevStep4');
    if (prevStep4) {
        prevStep4.addEventListener('click', function() {
            goToStep(3);
        });
    }

    document.querySelectorAll('.toggle-password').forEach(function(button) {
        button.addEventListener('click', function() {
            const wrapper = button.closest('.password-wrapper');
            if (!wrapper) {
                return;
            }
            const input = wrapper.querySelector('input');
            const icon = button.querySelector('i');
            if (!input || !icon) {
                return;
            }

            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
                button.setAttribute('aria-label', 'Hide password');
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
                button.setAttribute('aria-label', 'Show password');
            }
        });
    });

    const passwordInput = document.getElementById('password');
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const password = passwordInput.value;
            const bars = [
                document.getElementById('strengthBar1'),
                document.getElementById('strengthBar2'),
                document.getElementById('strengthBar3'),
                document.getElementById('strengthBar4')
            ];
            const strengthText = document.getElementById('strengthText');
            const checks = [/[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z\d]/];
            let score = password.length >= 8 ? 1 : 0;
            checks.forEach(function(regex) {
                if (regex.test(password)) {
                    score += 1;
                }
            });
            score = Math.min(score, 4);

            bars.forEach(function(bar) {
                if (bar) {
                    bar.className = 'strength-bar';
                }
            });

            let label = 'Weak';
            let cssClass = 'weak';
            let color = '#ff5252';

            if (score >= 3) {
                label = 'Fair';
                cssClass = 'medium';
                color = '#ff9800';
            }
            if (score >= 4) {
                label = 'Strong';
                cssClass = 'strong';
                color = '#4caf50';
            }
            if (!password.length) {
                label = 'Weak';
                color = '#666';
            }

            for (let i = 0; i < score; i += 1) {
                if (bars[i]) {
                    bars[i].classList.add(cssClass);
                }
            }
            if (strengthText) {
                strengthText.textContent = label;
                strengthText.style.color = color;
            }
        });
    }

    if (regionSelect && provinceSelect && citySelect && barangaySelect && streetAddressInput && addressPreviewInput) {
        Promise.resolve()
            .then(loadRegions)
            .then(restoreAddressSelections)
            .catch(function() {
                setManualAddressFallback('PSGC address lookup is unavailable right now. You can enter your complete address manually.');
            });

        regionSelect.addEventListener('change', function() {
            handleRegionChange(false).catch(function() {
                setManualAddressFallback('PSGC address lookup failed while loading provinces/cities. Use manual address entry for now.');
            });
        });

        provinceSelect.addEventListener('change', function() {
            handleProvinceChange(false).catch(function() {
                setManualAddressFallback('PSGC address lookup failed while loading cities/municipalities.');
            });
        });

        citySelect.addEventListener('change', function() {
            handleCityChange(false).catch(function() {
                setManualAddressFallback('PSGC address lookup failed while loading barangays.');
            });
        });

        barangaySelect.addEventListener('change', syncAddressPreview);
        streetAddressInput.addEventListener('input', syncAddressPreview);
    }

    const registrationForm = document.getElementById('registrationForm');
    if (registrationForm) {
        registrationForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (!validateStep4() || !validateStep3()) {
                return false;
            }

            if (psgcEnabled) {
                syncAddressPreview();
            }

            const submitBtn = document.getElementById('submitRegistration');
            if (submitBtn) {
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;
                const span = submitBtn.querySelector('span');
                if (span) {
                    span.textContent = 'Creating account...';
                }
            }
            this.submit();
            return true;
        });
    }

    [
        ['googleRegisterBtn', 'controllers/google_auth.php?action=register'],
        ['facebookRegisterBtn', 'controllers/facebook_auth.php?action=register'],
        ['twitterRegisterBtn', 'controllers/twitter_auth.php?action=register'],
        ['instagramRegisterBtn', 'controllers/instagram_auth.php?action=register']
    ].forEach(function(item) {
        const button = document.getElementById(item[0]);
        if (button) {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                window.location.href = item[1];
            });
        }
    });

    updateOrganizationFields();
    updateSteps();
    updateProgressBar();
    syncAddressPreview();

    const serverRegistrationError = <?php echo json_encode($error ?? ''); ?>;
    if (serverRegistrationError) {
        const loweredError = serverRegistrationError.toLowerCase();
        let targetStep = 1;

        if (/(email|mobile|phone|name)/.test(loweredError)) {
            targetStep = 2;
        } else if (/(business|partner|address|psgc|delivery|restaurant)/.test(loweredError)) {
            targetStep = 3;
        } else if (/(password|terms|token|security)/.test(loweredError)) {
            targetStep = 4;
        }

        if (targetStep !== currentStep) {
            currentStep = targetStep;
            updateSteps();
            updateProgressBar();
        }

        Swal.fire({
            icon: 'error',
            title: 'Registration failed',
            text: serverRegistrationError,
            confirmButtonColor: '#c62828'
        });
    }
});
</script>

<?php 
// Close database connection
if (isset($conn)) {
    mysqli_close($conn);
}

include 'includes/footer.php'; 
?>
