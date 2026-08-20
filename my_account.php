<?php
// my_account.php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'includes/config.php';

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Get user information
$query = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    
    // Check if email is already taken by another user
    $check_email = "SELECT id FROM users WHERE email = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $check_email);
    mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        $error_msg = "Email is already taken by another user.";
    } else {
        // Update user profile
        $update_query = "UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "ssssi", $full_name, $email, $phone, $address, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            // Update session variables
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email'] = $email;
            $success_msg = "Profile updated successfully!";
            
            // Refresh user data
            $query = "SELECT * FROM users WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
        } else {
            $error_msg = "Failed to update profile. Please try again.";
        }
    }
    mysqli_stmt_close($stmt);
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    if (password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 8) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_query = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
                $stmt = mysqli_prepare($conn, $update_query);
                mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success_msg = "Password changed successfully!";
                } else {
                    $error_msg = "Failed to change password. Please try again.";
                }
            } else {
                $error_msg = "New password must be at least 8 characters long.";
            }
        } else {
            $error_msg = "New passwords do not match.";
        }
    } else {
        $error_msg = "Current password is incorrect.";
    }
    if (isset($stmt)) mysqli_stmt_close($stmt);
}

$page_title = "My Account | Lechon Delights";
include 'includes/header.php';
?>

<div class="account-page">
    <div class="container">
        <h1>My Account</h1>
        <p class="account-subtitle">Manage your profile, orders, franchise application, and account security in one place.</p>
        
        <?php if ($success_msg): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error_msg): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?>
        </div>
        <?php endif; ?>
        
        <div class="account-tabs">
            <button class="tab-btn active" data-tab="profile">Profile Information</button>
            <button class="tab-btn" data-tab="orders">My Orders</button>
            <button class="tab-btn" data-tab="franchise">Franchise Application</button>
            <button class="tab-btn" data-tab="password">Change Password</button>
        </div>
        
        <div class="tab-content">
            <!-- Profile Tab -->
            <div class="tab-pane active" id="profile">
                <div class="profile-card">
                    <h2>Profile Information</h2>
                    <form method="POST" action="">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="full_name">Full Name</label>
                                <input type="text" id="full_name" name="full_name" 
                                    value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" 
                                    value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" 
                                    value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="user_type">Account Type</label>
                                <input type="text" id="user_type" 
                                    value="<?php echo htmlspecialchars(ucfirst($user['user_type'] ?? 'Customer')); ?>" disabled>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn-primary">Update Profile</button>
                    </form>
                </div>
            </div>
            
            <!-- Orders Tab -->
            <div class="tab-pane" id="orders">
                <div class="orders-card">
                    <h2>My Orders</h2>
                    <?php
                    // Get user orders
                    $orders_query = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
                    $stmt = mysqli_prepare($conn, $orders_query);
                    mysqli_stmt_bind_param($stmt, "i", $user_id);
                    mysqli_stmt_execute($stmt);
                    $orders_result = mysqli_stmt_get_result($stmt);
                    
                    if (mysqli_num_rows($orders_result) > 0): ?>
                    <div class="orders-list">
                        <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                        <div class="order-item">
                            <div class="order-header">
                                <div class="order-number">Order #<?php echo $order['order_number']; ?></div>
                                <div class="order-date"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></div>
                            </div>
                            <div class="order-details">
                                <div class="order-status status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </div>
                                <div class="order-total">₱<?php echo number_format($order['total_amount'], 2); ?></div>
                            </div>
                            <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn-outline">View Details</a>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-bag"></i>
                        <p>You haven't placed any orders yet.</p>
                        <a href="menu.php" class="btn-primary">Order Now</a>
                    </div>
                    <?php endif; ?>
                    <?php mysqli_stmt_close($stmt); ?>
                </div>
            </div>
            
            <!-- Franchise Tab -->
            <div class="tab-pane" id="franchise">
                <div class="franchise-card">
                    <h2>Franchise Application</h2>
                    
                    <?php
                    // Check if user already has a franchise application
                    $franchise_query = "SELECT * FROM franchise_applications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1";
                    $stmt = mysqli_prepare($conn, $franchise_query);
                    mysqli_stmt_bind_param($stmt, "i", $user_id);
                    mysqli_stmt_execute($stmt);
                    $franchise_result = mysqli_stmt_get_result($stmt);
                    $franchise = mysqli_fetch_assoc($franchise_result);
                    mysqli_stmt_close($stmt);

                    if ($franchise && ($franchise['status'] ?? '') === 'approved') {
                        $_SESSION['account_type'] = 'organization';
                    }
                    ?>
                    
                    <?php if ($franchise): ?>
                    <div class="application-status">
                        <h3>Application Status</h3>
                        <div class="status-card status-<?php echo $franchise['status']; ?>">
                            <div class="status-header">
                                <h4>Application #<?php echo $franchise['application_number']; ?></h4>
                                <span class="status-badge"><?php echo ucfirst($franchise['status']); ?></span>
                            </div>
                            <p>Submitted on: <?php echo date('F j, Y, g:i a', strtotime($franchise['created_at'])); ?></p>
                            
                            <?php if ($franchise['status'] == 'approved'): ?>
                            <div class="status-message success">
                                <i class="fas fa-check-circle"></i>
                                <p>Congratulations! Your franchise application has been approved.</p>
                            </div>
                            <div style="margin-top: 14px; display: flex; gap: 10px; flex-wrap: wrap;">
                                <a href="seller_products.php" class="btn-primary">
                                    <i class="fas fa-box"></i> Manage My Products
                                </a>
                                <a href="locations.php" class="btn-outline">
                                    <i class="fas fa-map-marker-alt"></i> View Store In Locations
                                </a>
                            </div>
                            <?php elseif ($franchise['status'] == 'rejected'): ?>
                            <div class="status-message error">
                                <i class="fas fa-times-circle"></i>
                                <p>Your application has been rejected. Reason: <?php echo htmlspecialchars($franchise['admin_notes']); ?></p>
                            </div>
                            <?php elseif ($franchise['status'] == 'pending'): ?>
                            <div class="status-message info">
                                <i class="fas fa-clock"></i>
                                <p>Your application is under review. We'll notify you once it's processed.</p>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($franchise['status'] != 'pending'): ?>
                        <a href="franchise_application.php" class="btn-primary">Apply Again</a>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="application-guide">
                        <h3>Apply for a Lechon Delights Franchise</h3>
                        <p>Want to own and operate your own Lechon Delights store? Fill out our franchise application form.</p>
                        
                        <div class="requirements-list">
                            <h4>Requirements:</h4>
                            <ol>
                                <li>Business Registration (DTI/SEC)</li>
                                <li>Local Permits (Barangay Clearance & Mayor's Permit)</li>
                                <li>BIR Registration</li>
                                <li>Sanitary Permit</li>
                                <li>Business Bank Account</li>
                            </ol>
                        </div>
                        
                        <a href="franchise_application.php" class="btn-primary btn-large">
                            <i class="fas fa-store"></i> Start Franchise Application
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Password Tab -->
            <div class="tab-pane" id="password">
                <div class="password-card">
                    <h2>Change Password</h2>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required minlength="8">
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
                        </div>
                        
                        <div class="password-strength">
                            <span>Password strength:</span>
                            <div class="strength-bars">
                                <div class="strength-bar" id="strengthBar1"></div>
                                <div class="strength-bar" id="strengthBar2"></div>
                                <div class="strength-bar" id="strengthBar3"></div>
                                <div class="strength-bar" id="strengthBar4"></div>
                            </div>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn-primary">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.account-page {
    padding: 86px 0 56px;
    min-height: 100vh;
    background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
}

.account-page h1 {
    text-align: center;
    margin-bottom: 8px;
    color: #1f2937;
    letter-spacing: 0.2px;
}

.account-subtitle {
    text-align: center;
    margin-bottom: 28px;
    color: #64748b;
    font-size: 0.97rem;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border-left: 4px solid #28a745;
}

.alert-error {
    background-color: #f8d7da;
    color: #721c24;
    border-left: 4px solid #dc3545;
}

.account-tabs {
    display: flex;
    gap: 8px;
    background-color: #eef2f7;
    border-radius: 12px;
    padding: 7px;
    margin-bottom: 30px;
    flex-wrap: wrap;
    border: 1px solid #e2e8f0;
}

.tab-btn {
    flex: 1;
    min-width: 150px;
    padding: 13px 16px;
    background: none;
    border: none;
    border-radius: 10px;
    font-size: 0.96rem;
    font-weight: 700;
    color: #5f6b7c;
    cursor: pointer;
    transition: all 0.3s;
    text-align: center;
}

.tab-btn.active {
    background-color: #fff;
    color: #c62828;
    box-shadow: 0 8px 14px rgba(15, 23, 42, 0.08);
}

.tab-pane {
    display: none;
}

.tab-pane.active {
    display: block;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.profile-card,
.orders-card,
.franchise-card,
.password-card {
    background-color: white;
    padding: 28px;
    border-radius: 14px;
    border: 1px solid #e7ebf2;
    box-shadow: 0 14px 28px rgba(15, 23, 42, 0.08);
    margin-bottom: 30px;
}

.profile-card h2,
.orders-card h2,
.franchise-card h2,
.password-card h2 {
    color: #333;
    margin-bottom: 25px;
    font-size: 1.5rem;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #333;
    font-weight: 500;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #d8dde6;
    border-radius: 10px;
    font-size: 0.96rem;
    transition: border-color 0.3s;
    background: #fbfcfe;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #c62828;
    box-shadow: 0 0 0 3px rgba(198, 40, 40, 0.1);
    background: #fff;
}

.form-group input:disabled {
    background-color: #f8f9fa;
    cursor: not-allowed;
}

.orders-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.order-item {
    background-color: #f8fafc;
    padding: 20px;
    border-radius: 12px;
    border: 1px solid #e4e9f1;
    border-left: 4px solid #c62828;
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.order-number {
    font-weight: 600;
    color: #333;
}

.order-date {
    color: #666;
    font-size: 0.9rem;
}

.order-details {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.order-status {
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
}

.status-pending { background-color: #fff3cd; color: #856404; }
.status-confirmed { background-color: #d1ecf1; color: #0c5460; }
.status-processing { background-color: #cce5ff; color: #004085; }
.status-shipped { background-color: #d4edda; color: #155724; }
.status-delivered { background-color: #28a745; color: white; }
.status-cancelled { background-color: #f8d7da; color: #721c24; }

.order-total {
    font-weight: 600;
    color: #c62828;
    font-size: 1.1rem;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #666;
}

.empty-state i {
    font-size: 3rem;
    color: #ddd;
    margin-bottom: 15px;
}

.empty-state p {
    margin-bottom: 20px;
}

.application-status {
    background-color: #f8f9fa;
    padding: 30px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.status-card {
    background-color: white;
    padding: 20px;
    border-radius: 12px;
    border: 1px solid #e1e6ef;
    margin-bottom: 20px;
}

.status-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.status-badge {
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
}

.status-approved { background-color: #d4edda; color: #155724; }
.status-rejected { background-color: #f8d7da; color: #721c24; }
.status-pending { background-color: #fff3cd; color: #856404; }

.status-message {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 15px;
    border-radius: 6px;
    margin-top: 15px;
}

.status-message.success {
    background-color: #d4edda;
    color: #155724;
    border-left: 4px solid #28a745;
}

.status-message.error {
    background-color: #f8d7da;
    color: #721c24;
    border-left: 4px solid #dc3545;
}

.status-message.info {
    background-color: #d1ecf1;
    color: #0c5460;
    border-left: 4px solid #17a2b8;
}

.requirements-list {
    background-color: #f8fafc;
    padding: 25px;
    border-radius: 12px;
    border: 1px solid #e4e9f1;
    margin: 30px 0;
}

.requirements-list h4 {
    color: #333;
    margin-bottom: 15px;
}

.requirements-list ol {
    padding-left: 20px;
    color: #666;
    line-height: 1.6;
}

.requirements-list li {
    margin-bottom: 8px;
}

.password-strength {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
    padding: 15px;
    background-color: #f8fafc;
    border-radius: 10px;
    border: 1px solid #e4e9f1;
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
}

.btn-large {
    padding: 15px 30px;
    font-size: 1.1rem;
}

.btn-primary,
.btn-outline {
    border-radius: 10px;
    font-weight: 700;
}

.btn-outline {
    border: 1px solid #d2d8e3;
    color: #344054;
    background: #f8fafc;
}

.btn-outline:hover {
    background: #eef2f7;
}

@media (max-width: 768px) {
    .account-tabs {
        flex-direction: column;
    }
    
    .tab-btn {
        min-width: 100%;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .order-header,
    .order-details {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab switching
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabPanes = document.querySelectorAll('.tab-pane');
    
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const tabId = this.getAttribute('data-tab');
            
            // Update active tab button
            tabBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Show active tab pane
            tabPanes.forEach(pane => {
                pane.classList.remove('active');
                if (pane.id === tabId) {
                    pane.classList.add('active');
                }
            });
        });
    });

    // Check URL hash for active tab
    const hash = window.location.hash.substring(1);
    if (hash) {
        const btn = document.querySelector(`.nav-btn[data-tab="${hash}"]`);
        if (btn) btn.click();
    }
    
    // Password strength indicator
    const newPassword = document.getElementById('new_password');
    if (newPassword) {
        newPassword.addEventListener('input', updatePasswordStrength);
    }
    
    function updatePasswordStrength() {
        const password = this.value;
        const bars = document.querySelectorAll('.strength-bar');
        
        let strength = 0;
        
        // Check password criteria
        if (password.length >= 8) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;
        
        // Reset all bars
        bars.forEach(bar => {
            bar.style.backgroundColor = '#e0e0e0';
        });
        
        // Color the bars based on strength
        for (let i = 0; i < strength; i++) {
            if (strength <= 1) {
                bars[i].style.backgroundColor = '#dc3545';
            } else if (strength <= 2) {
                bars[i].style.backgroundColor = '#ff9800';
            } else {
                bars[i].style.backgroundColor = '#28a745';
            }
        }
    }
    
    // Confirm password validation
    const confirmPassword = document.getElementById('confirm_password');
    if (confirmPassword && newPassword) {
        confirmPassword.addEventListener('input', function() {
            if (this.value !== newPassword.value && this.value !== '') {
                this.style.borderColor = '#dc3545';
            } else {
                this.style.borderColor = '#e0e0e0';
            }
        });
    }
});
</script>

<?php
mysqli_close($conn);
include 'includes/footer.php';
?>
