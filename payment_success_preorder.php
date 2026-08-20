<?php
session_start();
require_once 'includes/config.php';

function createNotificationOnce($conn, $user_id, $type, $title, $message, $related_id = null, $related_type = null) {
    $check_sql = "SELECT id FROM notifications WHERE user_id = ? AND type = ? AND related_id <=> ? AND related_type <=> ? LIMIT 1";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    if (!$check_stmt) {
        return false;
    }

    mysqli_stmt_bind_param($check_stmt, "isss", $user_id, $type, $related_id, $related_type);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    $exists = $check_result && mysqli_fetch_assoc($check_result);
    mysqli_stmt_close($check_stmt);

    if ($exists) {
        return true;
    }

    return createNotification($conn, $user_id, $type, $title, $message, $related_id, $related_type);
}

$preorder_id = isset($_GET['preorder_id']) ? intval($_GET['preorder_id']) : 0;

if (!$preorder_id) {
    header("Location: index.php?error=invalid_order");
    exit;
}

// Get preorder details
$query = "SELECT po.*, u.email FROM pre_orders po JOIN users u ON po.user_id = u.id WHERE po.id = ? AND po.user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $preorder_id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$preorder = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$preorder) {
    header("Location: index.php?error=order_not_found");
    exit;
}

$preorder_subtotal = floatval($preorder['unit_price']) * intval($preorder['quantity']);
$preorder_total = floatval($preorder['total_price']);
if ($preorder_total + 0.01 < $preorder_subtotal) {
    $preorder_subtotal = $preorder_total;
}
$preorder_vat = round(max(0, $preorder_total - $preorder_subtotal), 2);

$payment_type = $preorder['payment_type'];
$was_downpayment_paid = strtolower((string)($preorder['downpayment_status'] ?? '')) === 'paid';
$was_final_paid = strtolower((string)($preorder['final_payment_status'] ?? '')) === 'paid';

// Update preorder status to paid
if ($payment_type === 'downpayment') {
    $update_query = "UPDATE pre_orders SET downpayment_status = 'paid', downpayment_paid_at = NOW() WHERE id = ?";
} else {
    $update_query = "UPDATE pre_orders SET final_payment_status = 'paid', final_payment_paid_at = NOW(), reservation_status = 'confirmed' WHERE id = ?";
}
$update_stmt = mysqli_prepare($conn, $update_query);
mysqli_stmt_bind_param($update_stmt, "i", $preorder_id);
mysqli_stmt_execute($update_stmt);
mysqli_stmt_close($update_stmt);

// Deduct inventory if applicable
$should_deduct = false;
if ($payment_type === 'downpayment') {
    // Deduct once when downpayment transitions to paid.
    $should_deduct = !$was_downpayment_paid;
} else {
    // Deduct once when final/full payment transitions to paid.
    $should_deduct = !$was_final_paid;
}

if ($should_deduct) {
    // Deduct inventory from the preferred pickup date
    mysqli_begin_transaction($conn);
    try {
        $int_product_id = $preorder['product_id'];
        $quantity = $preorder['quantity'];
        $inventory_date = $preorder['preferred_pickup_date']; // Use preferred date

        // Atomically create a daily inventory record if it doesn't exist for the preferred date
        $init_daily_inv_sql = "
            INSERT INTO inventory (product_id, inventory_date, current_stock, min_stock_level, last_updated)
            SELECT ?, ?, p.stock, 5, NOW()
            FROM products p
            WHERE p.id = ?
            ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)"; // No-op if exists
        $init_stmt = mysqli_prepare($conn, $init_daily_inv_sql);
        mysqli_stmt_bind_param($init_stmt, "isi", $int_product_id, $inventory_date, $int_product_id);
        mysqli_stmt_execute($init_stmt);
        mysqli_stmt_close($init_stmt);

        // Decrement daily inventory for the preferred date
        $update_daily_sql = "UPDATE inventory SET current_stock = current_stock - ?, last_updated = NOW() WHERE product_id = ? AND inventory_date = ?";
        $daily_stmt = mysqli_prepare($conn, $update_daily_sql);
        mysqli_stmt_bind_param($daily_stmt, "iis", $quantity, $int_product_id, $inventory_date);
        mysqli_stmt_execute($daily_stmt);
        mysqli_stmt_close($daily_stmt);

        mysqli_commit($conn);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        error_log("Inventory deduction failed for preorder #{$preorder_id}: " . $e->getMessage());
        // Don't stop the user, just log the error
    }
}

// Create notifications once (prevents duplicates on page refresh).
$payment_label = ($payment_type === 'downpayment') ? 'Downpayment' : 'Full payment';
$customer_title = 'Pre-Order Payment Received';
$customer_message = $payment_label . " received for Pre-Order #{$preorder_id}. We will keep you updated on the status.";
createNotificationOnce(
    $conn,
    (int)$preorder['user_id'],
    'preorder_payment_received',
    $customer_title,
    $customer_message,
    (string)$preorder_id,
    'pre_order'
);

$admin_ids = function_exists('getAdminUserIds') ? getAdminUserIds($conn) : [];
$admin_title = 'New Paid Pre-Order';
$admin_message = "Pre-Order #{$preorder_id} for " . $preorder['product_name'] . " is now paid ({$payment_label}).";
foreach ($admin_ids as $admin_id) {
    createNotificationOnce(
        $conn,
        (int)$admin_id,
        'preorder_paid',
        $admin_title,
        $admin_message,
        (string)$preorder_id,
        'pre_order'
    );
}

$current_page = 'preorder-success';
$page_title = "Pre-Order Successful | Lechon Delights";
include 'includes/header.php';
?>

<div style="max-width: 900px; margin: 60px auto; padding: 20px;">
    <div style="background: white; border-radius: 15px; padding: 40px; box-shadow: 0 2px 15px rgba(0,0,0,0.1); text-align: center;">
        <div style="font-size: 4rem; color: #4caf50; margin-bottom: 20px;">
            <i class="fas fa-check-circle"></i>
        </div>
        
        <h1 style="color: #333; margin-bottom: 10px;">Pre-Order Successful!</h1>
        <p style="color: #666; font-size: 1.1rem; margin-bottom: 30px;">Thank you for your pre-order. Your payment has been received.</p>
        
        <div style="background: #f9f9f9; padding: 30px; border-radius: 12px; margin-bottom: 30px; text-align: left;">
            <h3 style="color: #333; margin-bottom: 20px;">Order Details</h3>
            
            <table style="width: 100%; border-collapse: collapse;">
                <tr style="border-bottom: 2px solid #e0e0e0;">
                    <td style="padding: 12px; font-weight: 600;">Order Number:</td>
                    <td style="padding: 12px; text-align: right; color: #c62828;">#<?php echo str_pad($preorder['id'], 6, '0', STR_PAD_LEFT); ?></td>
                </tr>
                <tr style="border-bottom: 2px solid #e0e0e0;">
                    <td style="padding: 12px; font-weight: 600;">Product:</td>
                    <td style="padding: 12px; text-align: right;"><?php echo htmlspecialchars($preorder['product_name']); ?></td>
                </tr>
                <tr style="border-bottom: 2px solid #e0e0e0;">
                    <td style="padding: 12px; font-weight: 600;">Quantity:</td>
                    <td style="padding: 12px; text-align: right;"><?php echo $preorder['quantity']; ?></td>
                </tr>
                <tr style="border-bottom: 2px solid #e0e0e0;">
                    <td style="padding: 12px; font-weight: 600;">Subtotal:</td>
                    <td style="padding: 12px; text-align: right;">₱<?php echo number_format($preorder_subtotal, 2); ?></td>
                </tr>
                <tr style="border-bottom: 2px solid #e0e0e0;">
                    <td style="padding: 12px; font-weight: 600;">VAT (12%):</td>
                    <td style="padding: 12px; text-align: right;">₱<?php echo number_format($preorder_vat, 2); ?></td>
                </tr>
                <tr style="border-bottom: 2px solid #e0e0e0;">
                    <td style="padding: 12px; font-weight: 600;">Total Amount:</td>
                    <td style="padding: 12px; text-align: right; font-size: 1.2rem; color: #c62828; font-weight: bold;">₱<?php echo number_format($preorder_total, 2); ?></td>
                </tr>
                <tr style="border-bottom: 2px solid #e0e0e0;">
                    <td style="padding: 12px; font-weight: 600;">Payment Type:</td>
                    <td style="padding: 12px; text-align: right;">
                        <?php echo ($preorder['payment_type'] === 'downpayment' || $preorder['downpayment_amount'] > 0) ? '30% Downpayment' : 'Full Payment'; ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 12px; font-weight: 600;">Delivery Address:</td>
                    <td style="padding: 12px; text-align: right;">
                        <?php echo htmlspecialchars($preorder['delivery_address']); ?>
                    </td>
                </tr>
            </table>
        </div>
        
        <p style="color: #666; margin-bottom: 20px;">
            A confirmation email has been sent to <strong><?php echo htmlspecialchars($preorder['email']); ?></strong><br>
            Our team will contact you shortly to confirm the delivery date.
        </p>
        
        <div style="display: flex; gap: 15px; justify-content: center;">
            <a href="my_orders.php" class="btn" style="display: inline-block; padding: 12px 30px; background: #c62828; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s ease;">
                View My Orders
            </a>
            <a href="index.php" class="btn" style="display: inline-block; padding: 12px 30px; background: #f5f5f5; color: #333; text-decoration: none; border-radius: 8px; font-weight: 600; border: 2px solid #e0e0e0; transition: all 0.3s ease;">
                Back to Home
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
