<?php
session_start();
include 'auth.php';
include '../includes/config.php';

checkAdminAccess();
$current_admin_id = (int)($_SESSION['user_id'] ?? 0);
$is_super_admin_user = $current_admin_id > 0 && function_exists('isSuperAdmin')
    ? isSuperAdmin($conn, $current_admin_id)
    : (strtolower(trim((string)($_SESSION['role_name'] ?? ''))) === 'super_admin');
if (!$is_super_admin_user) {
    denyAdminAccess('Access Denied: Only the system owner (super admin) can access Users Management.');
}

if (!isset($_GET['id'])) {
    die("Invalid user");
}

$user_id = intval($_GET['id']);

// Get user details
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $user_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user_result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($user_result);
mysqli_stmt_close($stmt);

if (!$user) {
    die("User not found");
}

// Get user orders count
$orders_query = "SELECT COUNT(*) as count, SUM(total_amount) as total FROM orders WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $orders_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$orders_result = mysqli_stmt_get_result($stmt);
$orders_stats = mysqli_fetch_assoc($orders_result);
mysqli_stmt_close($stmt);
?>

<div class="user-details">
    <div class="user-header">
        <div class="user-avatar">
            <i class="fas fa-user-circle"></i>
        </div>
        <div class="user-info">
            <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
            <p><?php echo htmlspecialchars($user['email']); ?></p>
            <span class="status-badge badge-<?php echo $user['is_active'] ? 'success' : 'danger'; ?>">
                <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
            </span>
        </div>
    </div>
    
    <div class="user-info-grid">
        <div class="info-item">
            <label>Phone</label>
            <p><?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?></p>
        </div>
        <div class="info-item">
            <label>Account Type</label>
            <p><?php echo ucfirst($user['account_type']); ?></p>
        </div>
        <div class="info-item">
            <label>Address</label>
            <p><?php echo htmlspecialchars($user['address'] ?? 'Not provided'); ?></p>
        </div>
        <div class="info-item">
            <label>Joined</label>
            <p><?php echo date('M d, Y', strtotime($user['created_at'])); ?></p>
        </div>
    </div>
    
    <div class="user-stats">
        <h6>Order Statistics</h6>
        <div class="stats-row">
            <span>Total Orders:</span>
            <strong><?php echo $orders_stats['count'] ?? 0; ?></strong>
        </div>
        <div class="stats-row">
            <span>Total Spent:</span>
            <strong>₱<?php echo number_format($orders_stats['total'] ?? 0, 2); ?></strong>
        </div>
    </div>
    
    <?php if ($user['business_name']): ?>
        <div class="business-info">
            <h6>Business Information</h6>
            <div class="info-item">
                <label>Business Name</label>
                <p><?php echo htmlspecialchars($user['business_name']); ?></p>
            </div>
            <div class="info-item">
                <label>Business Type</label>
                <p><?php echo htmlspecialchars($user['business_type'] ?? 'Not specified'); ?></p>
            </div>
            <div class="info-item">
                <label>Tax ID</label>
                <p><?php echo htmlspecialchars($user['tax_id'] ?? 'Not provided'); ?></p>
            </div>
        </div>
    <?php endif; ?>
</div>
