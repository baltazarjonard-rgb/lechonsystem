<?php
session_start();
require_once 'includes/config.php';

// Include PHPMailer
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = '';
$success = '';
$debug_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    error_log("=== Password Reset Request ===");
    error_log("Email submitted: " . $email);
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
        error_log("Invalid email format: " . $email);
    } else {
        // Check if user exists with this email
        $check_query = "SELECT id, full_name FROM users WHERE email = ? AND is_active = 1";
        $check_stmt = mysqli_prepare($conn, $check_query);
        
        if (!$check_stmt) {
            $error = "Unable to process your request right now. Please try again shortly.";
            error_log("Failed to prepare check statement: " . mysqli_error($conn));
        } else {
            mysqli_stmt_bind_param($check_stmt, "s", $email);
            
            if (!mysqli_stmt_execute($check_stmt)) {
                $error = "Unable to process your request right now. Please try again shortly.";
                error_log("Failed to execute check query: " . mysqli_error($conn));
                mysqli_stmt_close($check_stmt);
            } else {
                mysqli_stmt_store_result($check_stmt);
                $num_rows = mysqli_stmt_num_rows($check_stmt);
                error_log("User check - Rows found: " . $num_rows);
                
                if ($num_rows > 0) {
                    mysqli_stmt_bind_result($check_stmt, $user_id, $full_name);
                    mysqli_stmt_fetch($check_stmt);
                    mysqli_stmt_close($check_stmt);
                    
                    error_log("User found - ID: " . $user_id . ", Name: " . $full_name);
                    
                    // Generate token directly here
                    $token = bin2hex(random_bytes(32));
                    $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                    
                    error_log("Generated token: " . substr($token, 0, 10) . "...");
                    error_log("Token expires: " . $expires);
                    
                    // Store token in database
                    $updateQuery = "UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?";
                    $updateStmt = mysqli_prepare($conn, $updateQuery);
                    
                    if (!$updateStmt) {
                        $error = "Failed to prepare update statement";
                        error_log("Failed to prepare update statement: " . mysqli_error($conn));
                    } else {
                        mysqli_stmt_bind_param($updateStmt, "ssi", $token, $expires, $user_id);
                        
                        if (!mysqli_stmt_execute($updateStmt)) {
                            $error = "Failed to store reset token";
                            error_log("Failed to execute update: " . mysqli_error($conn));
                            mysqli_stmt_close($updateStmt);
                        } else {
                            error_log("Token stored successfully in database");
                            mysqli_stmt_close($updateStmt);
                            
                            // Send reset email
                            if (sendPasswordResetEmail($conn, $email, $full_name, $token)) {
                                $success = "Password reset link has been sent to your email. Please check your inbox and spam folder.";
                                error_log("Email sent successfully to: " . $email);
                            } else {
                                $error = "Failed to send email. Please try again later or contact support.";
                                error_log("Failed to send email to: " . $email);
                            }
                        }
                    }
                } else {
                    mysqli_stmt_close($check_stmt);
                    // Don't reveal if email exists for security
                    $success = "If this email is registered, you will receive a password reset link shortly.";
                    error_log("No user found with email: " . $email);
                }
            }
        }
    }
    error_log("=== End Password Reset Request ===\n");
}

/**
 * Send password reset email using PHPMailer
 */
function sendPasswordResetEmail($conn, $email, $full_name, $token) {
    try {
        // Create PHPMailer instance
        $mail = new PHPMailer(true);
        
        error_log("Initializing PHPMailer...");

        $smtpHost = getenv('LECHON_SMTP_HOST') ?: 'smtp.gmail.com';
        $smtpPort = (int)(getenv('LECHON_SMTP_PORT') ?: 587);
        $smtpUser = trim((string)(getenv('LECHON_SMTP_USER') ?: ''));
        $smtpPass = trim((string)(getenv('LECHON_SMTP_PASS') ?: ''));
        $smtpSecure = strtolower(trim((string)(getenv('LECHON_SMTP_SECURE') ?: 'tls')));
        $fromEmail = trim((string)(getenv('LECHON_MAIL_FROM') ?: $smtpUser));
        $fromName = trim((string)(getenv('LECHON_MAIL_FROM_NAME') ?: 'Lechon Delights'));

        // Fallback values for local setup if env vars are not configured
        if ($smtpUser === '' || $smtpPass === '' || $fromEmail === '') {
            $smtpUser = 'justinehero03@gmail.com';
            $smtpPass = 'fwpu gava wtxm wsoj';
            $fromEmail = $smtpUser;
            $fromName = 'Lechon Delights';
        }

        if ($smtpUser === '' || $smtpPass === '' || $fromEmail === '') {
            error_log("SMTP credentials are missing. Set LECHON_SMTP_USER, LECHON_SMTP_PASS, and LECHON_MAIL_FROM.");
            return false;
        }
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = $smtpHost;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUser;
        $mail->Password = $smtpPass;
        $mail->SMTPSecure = ($smtpSecure === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $smtpPort;
        
        // Set timeout and debugging
        $mail->Timeout = 30;
        $mail->SMTPKeepAlive = true;
        
        error_log("PHPMailer configured for SMTP");
        
        // Sender
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($email, $full_name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Request - Lechon Delights';
        
        error_log("Preparing email content for: " . $email);
        
        // Generate reset link using project base path (e.g., /lechonsystem)
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($scriptDir === '/' || $scriptDir === '\\' || $scriptDir === '.') {
            $scriptDir = '';
        }
        $reset_link = $protocol . "://" . $_SERVER['HTTP_HOST'] . $scriptDir . "/reset_password.php?token=" . urlencode($token);
        
        error_log("Reset link generated: " . $reset_link);
        
        // HTML email content
        $htmlContent = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Password Reset Request</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #c62828 0%, #8b0000 100%); color: white; padding: 30px 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .header h1 { margin: 0; font-size: 28px; }
                .header p { margin: 8px 0 0 0; font-size: 16px; opacity: 0.9; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .content h2 { color: #333; margin-top: 0; }
                .button { display: inline-block; background: linear-gradient(135deg, #c62828 0%, #8b0000 100%); color: white; padding: 14px 40px; text-decoration: none; border-radius: 5px; margin: 25px 0; font-weight: bold; }
                .button:hover { opacity: 0.9; }
                .link-section { background: #fff; padding: 15px; border-radius: 5px; border: 1px solid #ddd; margin: 20px 0; word-break: break-all; }
                .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px; }
                .warning { color: #c62828; font-weight: bold; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Lechon Delights</h1>
                    <p>Password Reset Request</p>
                </div>
                <div class="content">
                    <h2>Hello ' . htmlspecialchars($full_name) . ',</h2>
                    <p>We received a request to reset your password for your Lechon Delights account.</p>
                    <p>Click the button below to reset your password:</p>
                    <div style="text-align: center;">
                        <a href="' . htmlspecialchars($reset_link) . '" class="button" style="display: inline-block;">Reset Password</a>
                    </div>
                    <div class="link-section">
                        <p><strong>Or copy and paste this link in your browser:</strong></p>
                        <p style="color: #0066cc;">' . htmlspecialchars($reset_link) . '</p>
                    </div>
                    <p><span class="warning">Important:</span> This link will expire in 10 minutes for security reasons.</p>
                    <div class="footer">
                        <p>If you did not request a password reset, please ignore this email or contact support if you have concerns.</p>
                        <p>Do not share this link with anyone.</p>
                        <p>&copy; ' . date('Y') . ' Lechon Delights. All rights reserved.</p>
                    </div>
                </div>
            </div>
        </body>
        </html>';
        
        $mail->Body = $htmlContent;
        
        // Plain text alternative
        $mail->AltBody = "Hello $full_name,\n\n" .
            "We received a request to reset your password for your Lechon Delights account.\n\n" .
            "Click this link to reset your password:\n" .
            "$reset_link\n\n" .
            "This link will expire in 10 minutes.\n\n" .
            "If you did not request this, please ignore this email.\n\n" .
            "Best regards,\n" .
            "Lechon Delights Team";
        
        error_log("Attempting to send email...");
        
        // Send the email
        $result = $mail->send();
        
        error_log("Email send result: Success");
        return true;
        
    } catch (Exception $e) {
        error_log("PHPMailer Exception: " . $e->getMessage());
        error_log("PHPMailer Error Code: " . $mail->ErrorInfo);
        return false;
    }
}

$page_title = "Reset Password | Lechon Delights";
include 'includes/header.php';
?>

<!-- Add SweetAlert2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

<style>
.login-page-container {
    min-height: calc(100vh - 70px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.login-wrapper {
    background-color: white;
    border-radius: 16px;
    box-shadow: 0 15px 50px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    max-width: 500px;
    width: 100%;
    min-height: 500px;
    animation: fadeIn 0.6s ease-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

.login-right {
    padding: 50px 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.back-link {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #c62828;
    text-decoration: none;
    font-weight: 600;
    margin-bottom: 20px;
    transition: all 0.3s;
    padding: 8px 12px;
    border-radius: 8px;
    width: fit-content;
}

.back-link:hover {
    color: #8B0000;
    background-color: rgba(198, 40, 40, 0.05);
}

.login-header {
    margin-bottom: 30px;
    text-align: center;
}

.login-header h2 {
    color: #333;
    font-size: 1.8rem;
    margin-bottom: 10px;
    font-weight: 700;
}

.login-header p {
    color: #666;
    font-size: 1rem;
    line-height: 1.5;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    animation: slideDown 0.3s ease;
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

@keyframes slideDown {
    from { transform: translateY(-10px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.alert-error {
    background-color: #FFEBEE;
    border-left: 4px solid #F44336;
    color: #C62828;
}

.alert-success {
    background-color: #E8F5E9;
    border-left: 4px solid #4CAF50;
    color: #2E7D32;
}

.alert i {
    font-size: 1.2rem;
    margin-top: 2px;
    flex-shrink: 0;
}

.login-form {
    animation: slideUp 0.5s ease;
}

@keyframes slideUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #333;
    font-weight: 600;
    font-size: 0.95rem;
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
}

.input-with-icon .form-control {
    padding-left: 50px;
}

.btn-primary {
    width: 100%;
    padding: 16px;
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
    margin-top: 10px;
}

.btn-primary:hover:not(:disabled) {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(198, 40, 40, 0.3);
}

.btn-primary:active:not(:disabled) {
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

@media (max-width: 576px) {
    .login-page-container {
        padding: 20px;
    }
    
    .login-wrapper {
        min-height: auto;
    }
    
    .login-right {
        padding: 40px 25px;
    }
    
    .login-header h2 {
        font-size: 1.5rem;
    }
}

/* Modern Food Reset Refresh */
:root {
    --reset-red: #b3261e;
    --reset-orange: #ef6b2e;
    --reset-cream: #fff8ef;
    --reset-ink: #2a211d;
    --reset-muted: #7b6d64;
    --reset-border: #efddcc;
}

body {
    background:
        radial-gradient(circle at 0% 0%, rgba(239, 107, 46, 0.12), transparent 34%),
        radial-gradient(circle at 100% 12%, rgba(179, 38, 30, 0.1), transparent 30%),
        var(--reset-cream);
}

.login-page-container {
    background: transparent;
}

.login-wrapper {
    border: 1px solid var(--reset-border);
    border-radius: 22px;
    box-shadow: 0 20px 40px rgba(74, 32, 20, 0.14);
}

.login-right {
    background: linear-gradient(180deg, #fffaf4 0%, #fff 100%);
}

.back-link {
    border: 1px solid #e9d2bf;
    background: #fff5ea;
}

.login-header h2,
.form-group label {
    color: var(--reset-ink);
}

.login-header p,
.auth-link,
.auth-link a {
    color: var(--reset-muted);
}

.form-control {
    border: 1px solid #e8d4c3;
    background: #fffefc;
}

.form-control:focus {
    border-color: #d06d44;
    box-shadow: 0 0 0 3px rgba(239, 107, 46, 0.15);
}

.btn-primary {
    background: linear-gradient(135deg, var(--reset-red), var(--reset-orange));
    box-shadow: 0 12px 28px rgba(179, 38, 30, 0.26);
}

.btn-primary:hover:not(:disabled) {
    box-shadow: 0 15px 34px rgba(179, 38, 30, 0.34);
}
</style>

<div class="login-page-container">
    <div class="login-wrapper">
        <div class="login-right">
            <a href="login.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                <span>Back to login</span>
            </a>
            
            <div class="login-header">
                <h2>Reset Your Password</h2>
                <p>Enter your email address and we'll send you a link to reset your password.</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-error" id="errorAlert">
                <i class="fas fa-exclamation-circle"></i>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success" id="successAlert">
                <i class="fas fa-check-circle"></i>
                <div><?php echo htmlspecialchars($success); ?></div>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="login-form" id="resetRequestForm">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-with-icon">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" class="form-control" required 
                            placeholder="Enter your registered email address"
                            autocomplete="email"
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                </div>
                
                <button type="submit" name="reset_request" class="btn-primary" id="submitBtn">
                    <i class="fas fa-paper-plane"></i>
                    <span>Send Reset Link</span>
                </button>
                
                <div class="auth-link">
                    Remember your password? 
                    <a href="login.php">Sign in here</a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const resetForm = document.getElementById('resetRequestForm');
    if (resetForm) {
        resetForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value.trim();
            const btn = document.getElementById('submitBtn');
            
            if (!email) {
                Swal.fire({
                    icon: 'info',
                    title: 'Email Required',
                    text: 'Please enter your email address to continue.',
                    confirmButtonColor: '#c62828'
                });
                return false;
            }
            
            if (!isValidEmail(email)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Invalid Email',
                    text: 'Please enter a valid email address (e.g., user@example.com).',
                    confirmButtonColor: '#c62828'
                });
                return false;
            }
            
            if (btn) {
                btn.classList.add('loading');
                btn.disabled = true;
                const span = btn.querySelector('span');
                if (span) {
                    span.textContent = 'Sending Reset Link...';
                }
            }
            
            this.submit();
        });
    }

    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    setTimeout(() => {
        const emailInput = document.getElementById('email');
        if (emailInput) {
            emailInput.focus();
        }
    }, 300);
    
    <?php if ($error): ?>
    Swal.fire({
        icon: 'error',
        title: 'Oops!',
        text: '<?php echo addslashes($error); ?>',
        confirmButtonColor: '#c62828',
        confirmButtonText: 'Try Again',
        backdrop: 'rgba(0, 0, 0, 0.4)',
        didOpen: function() {
            const button = Swal.getConfirmButton();
            button.focus();
        }
    });
    <?php endif; ?>
    
    <?php if ($success): ?>
    Swal.fire({
        icon: 'success',
        title: 'Success!',
        html: '<p><?php echo addslashes($success); ?></p><p style="font-size: 0.85rem; color: #666; margin-top: 10px;">Check your inbox and spam folder for the reset link.</p>',
        confirmButtonColor: '#c62828',
        confirmButtonText: 'Done',
        backdrop: 'rgba(0, 0, 0, 0.4)',
        didOpen: function() {
            const button = Swal.getConfirmButton();
            button.focus();
        }
    }).then(() => {
        document.getElementById('email').value = '';
    });
    <?php endif; ?>
});
</script>

<?php 
if (isset($conn)) {
    mysqli_close($conn);
}

include 'includes/footer.php'; 
?>
