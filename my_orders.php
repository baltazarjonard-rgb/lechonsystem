<?php
session_start();

// Include database connection
require_once 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['login_redirect'] = 'my_orders.php';
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get current tab (default to 'orders')
$current_tab = isset($_GET['tab']) ? trim($_GET['tab']) : 'orders';

// Legacy server-side cancellation block removed in favor of AJAX cancel_request API

// Handle order archiving (soft delete)
if (isset($_POST['archive_order']) && isset($_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    
    // Archive order (soft delete)
    $stmt = mysqli_prepare($conn, "UPDATE orders SET is_archived = 1, updated_at = NOW() WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);
    
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $_SESSION['success_msg'] = "Order has been archived successfully.";
    } else {
        $_SESSION['error_msg'] = "Failed to archive order.";
    }
    mysqli_stmt_close($stmt);
    
    header('Location: my_orders.php');
    exit;
}

// Handle refund request (for delivered/completed orders)
if (isset($_POST['request_refund']) && isset($_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    $reason = $_POST['reason'] ?? 'Refund requested';
    
    $stmt = mysqli_prepare($conn, "SELECT status, total_amount, user_id, payment_status FROM orders WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($res)) {
        if (in_array(strtolower($row['status']), ['delivered', 'completed'])) {
            // Create cancellation record (as refund request)
            $cxl_query = "INSERT INTO cancellations (user_id, order_id, reason, other_reason_text, status) VALUES (?, ?, 'Other', ?, 'Requested')";
            $cxl_stmt = mysqli_prepare($conn, $cxl_query);
            mysqli_stmt_bind_param($cxl_stmt, "iis", $user_id, $order_id, $reason);
            mysqli_stmt_execute($cxl_stmt);
            $cancellation_id = mysqli_insert_id($conn);
            mysqli_stmt_close($cxl_stmt);
            
            // Create refund record
            $ref_query = "INSERT INTO refunds (cancellation_id, refund_amount, refund_status) VALUES (?, ?, 'Refund Pending')";
            $ref_stmt = mysqli_prepare($conn, $ref_query);
            mysqli_stmt_bind_param($ref_stmt, "id", $cancellation_id, $row['total_amount']);
            mysqli_stmt_execute($ref_stmt);
            mysqli_stmt_close($ref_stmt);
            
            // Notify admins about refund request
            $admin_ids = getAdminUserIds($conn);
            $notif_title = "Refund Request";
            $notif_message = "User #" . $user_id . " requested a refund for Order #" . $order_id . ". Reason: " . $reason;
            
            foreach ($admin_ids as $admin_id) {
                createNotification($conn, $admin_id, 'refund_request', $notif_title, $notif_message, $order_id, 'order');
            }

            if (isset($_POST['ajax'])) {
                echo json_encode(['success' => true, 'message' => "Refund request submitted for Order #$order_id."]);
                exit;
            }
            $_SESSION['success_msg'] = "Refund request submitted.";
        } else {
            if (isset($_POST['ajax'])) {
                echo json_encode(['success' => false, 'message' => "Order not eligible for refund."]);
                exit;
            }
            $_SESSION['error_msg'] = "Order not eligible for refund.";
        }
    }
    mysqli_stmt_close($stmt);
    header('Location: my_orders.php');
    exit;
}

// Handle order cancellation
if (isset($_POST['cancel_order']) && isset($_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';
    
    // Verify order belongs to user and is cancellable
    $stmt = mysqli_prepare($conn, "SELECT status, payment_status, total_amount FROM orders WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($res)) {
        if (in_array(strtolower($row['status']), ['pending', 'confirmed'])) {
            // Cancel order
            $cancel_query = "UPDATE orders SET status = 'cancelled', cancellation_reason = ?, updated_at = NOW() WHERE id = ?";
            $cancel_stmt = mysqli_prepare($conn, $cancel_query);
            
            $success = false;
            if ($cancel_stmt) {
                mysqli_stmt_bind_param($cancel_stmt, "si", $reason, $order_id);
                $success = mysqli_stmt_execute($cancel_stmt);
                mysqli_stmt_close($cancel_stmt);
            } else {
                // Fallback if cancellation_reason column is missing
                $cancel_query = "UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?";
                $cancel_stmt = mysqli_prepare($conn, $cancel_query);
                if ($cancel_stmt) {
                    mysqli_stmt_bind_param($cancel_stmt, "i", $order_id);
                    $success = mysqli_stmt_execute($cancel_stmt);
                    mysqli_stmt_close($cancel_stmt);
                }
            }
            
            if ($success) {
                // Log cancellation in cancellations table
                $cxl_query = "INSERT INTO cancellations (user_id, order_id, reason, other_reason_text, status) VALUES (?, ?, 'Other', ?, 'Cancelled')";
                $cxl_stmt = mysqli_prepare($conn, $cxl_query);
                mysqli_stmt_bind_param($cxl_stmt, "iis", $user_id, $order_id, $reason);
                mysqli_stmt_execute($cxl_stmt);
                $cancellation_id = mysqli_insert_id($conn);
                mysqli_stmt_close($cxl_stmt);

                // Check for refund eligibility (if paid or partial)
                if (in_array(strtolower($row['payment_status'] ?? ''), ['paid', 'partial'])) {
                    $ref_query = "INSERT INTO refunds (cancellation_id, refund_amount, refund_status) VALUES (?, ?, 'Refund Pending')";
                    $ref_stmt = mysqli_prepare($conn, $ref_query);
                    mysqli_stmt_bind_param($ref_stmt, "id", $cancellation_id, $row['total_amount']);
                    mysqli_stmt_execute($ref_stmt);
                    mysqli_stmt_close($ref_stmt);
                }

                // Notify admins
                $admin_ids = getAdminUserIds($conn);
                $notif_title = "Order Cancelled by User";
                $notif_message = "User #" . $user_id . " cancelled Order #$order_id.";
                if (in_array(strtolower($row['payment_status'] ?? ''), ['paid', 'partial'])) {
                    $notif_message .= " A refund may be required.";
                }
                foreach ($admin_ids as $admin_id) {
                    createNotification($conn, $admin_id, 'order_cancelled', $notif_title, $notif_message, $order_id, 'order');
                }

                if (isset($_POST['ajax'])) {
                    echo json_encode(['success' => true, 'message' => "Order #$order_id has been cancelled."]);
                    exit;
                }
                $_SESSION['success_msg'] = "Order #$order_id has been cancelled.";
            } else {
                if (isset($_POST['ajax'])) {
                    echo json_encode(['success' => false, 'message' => "Failed to cancel order."]);
                    exit;
                }
                $_SESSION['error_msg'] = "Failed to cancel order.";
            }
        } else {
            if (isset($_POST['ajax'])) {
                echo json_encode(['success' => false, 'message' => "Cannot cancel order in current status."]);
                exit;
            }
            $_SESSION['error_msg'] = "Cannot cancel order in current status.";
        }
    }
    mysqli_stmt_close($stmt);
    
    header('Location: my_orders.php');
    exit;
}

// Handle re-order
if (isset($_POST['reorder']) && isset($_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    
    // Initialize cart if needed
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Fetch order items
    $items_query = "SELECT product_id, product_name, price, quantity, size, addons FROM order_items WHERE order_id = ?";
    $stmt = mysqli_prepare($conn, $items_query);
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $count = 0;
    while ($row = mysqli_fetch_assoc($result)) {
        // Decode addons
        $addons = [];
        if (!empty($row['addons'])) {
            $decoded = json_decode($row['addons'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $addons = $decoded;
            }
        }
        
        // Try to get image from products table
        $image = '';
        $p_stmt = mysqli_prepare($conn, "SELECT image FROM products WHERE product_id = ? OR id = ? LIMIT 1");
        $pid_str = $row['product_id'];
        $pid_int = intval($row['product_id']);
        mysqli_stmt_bind_param($p_stmt, "si", $pid_str, $pid_int);
        mysqli_stmt_execute($p_stmt);
        $p_res = mysqli_stmt_get_result($p_stmt);
        if ($p_row = mysqli_fetch_assoc($p_res)) {
            $image = $p_row['image'];
        }
        mysqli_stmt_close($p_stmt);

        $_SESSION['cart'][] = [
            'product_id' => $row['product_id'],
            'name' => $row['product_name'],
            'price' => $row['price'],
            'quantity' => $row['quantity'],
            'size' => $row['size'],
            'addons' => $addons,
            'image' => $image
        ];
        $count++;
    }
    mysqli_stmt_close($stmt);
    
    if ($count > 0) {
        $_SESSION['success_msg'] = "Items from Order #$order_id have been added to your cart.";
        header('Location: menu.php');
        exit;
    } else {
        $_SESSION['error_msg'] = "Failed to re-order items.";
    }
    
    header('Location: my_orders.php');
    exit;
}

// Handle pre-order cancellation
if (isset($_POST['cancel_preorder']) && isset($_POST['pre_order_id'])) {
    require_once 'preorder_service.php';
    $preorder_service = new PreOrderService($conn);
    $reason = $_POST['reason'] ?? 'User cancelled';
    
    $result = $preorder_service->cancelPreOrder($_POST['pre_order_id'], $reason);
    if (isset($_POST['ajax'])) {
        echo json_encode($result);
        exit;
    }
    if ($result['success']) {
        $_SESSION['success_msg'] = "Pre-order cancelled successfully.";
    } else {
        $_SESSION['error_msg'] = "Failed to cancel pre-order: " . $result['message'];
    }
    header('Location: my_orders.php?tab=preorders');
    exit;
}

$page_title = "My Orders | Lechon Delights";
include 'includes/header.php';

// Pagination setup
$orders_per_page = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $orders_per_page;

// Get total number of active orders
$count_query = "SELECT COUNT(*) as total FROM orders WHERE user_id = ? AND (is_archived IS NULL OR is_archived = 0)";
$count_stmt = mysqli_prepare($conn, $count_query);
mysqli_stmt_bind_param($count_stmt, "i", $user_id);
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$total_orders = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_orders / $orders_per_page);
mysqli_stmt_close($count_stmt);

$orders_stats = [
    'total_orders' => (int)$total_orders,
    'active_orders' => 0,
    'fulfilled_orders' => 0,
    'lifetime_spent' => 0.00
];

if ($total_orders > 0) {
    $stats_query = "
        SELECT
            COALESCE(SUM(CASE WHEN status IN ('pending', 'confirmed', 'preparing') THEN 1 ELSE 0 END), 0) AS active_orders,
            COALESCE(SUM(CASE WHEN status IN ('delivered', 'completed') THEN 1 ELSE 0 END), 0) AS fulfilled_orders,
            COALESCE(SUM(CASE WHEN status IN ('delivered', 'completed') THEN total_amount ELSE 0 END), 0) AS lifetime_spent
        FROM orders
        WHERE user_id = ?
          AND (is_archived IS NULL OR is_archived = 0)
    ";

    $stats_stmt = mysqli_prepare($conn, $stats_query);
    if ($stats_stmt) {
        mysqli_stmt_bind_param($stats_stmt, "i", $user_id);
        mysqli_stmt_execute($stats_stmt);
        $stats_result = mysqli_stmt_get_result($stats_stmt);
        if ($stats_row = mysqli_fetch_assoc($stats_result)) {
            $orders_stats['active_orders'] = (int)$stats_row['active_orders'];
            $orders_stats['fulfilled_orders'] = (int)$stats_row['fulfilled_orders'];
            $orders_stats['lifetime_spent'] = (float)$stats_row['lifetime_spent'];
        }
        mysqli_stmt_close($stats_stmt);
    }
}

// Check which orders have unreviewed items to determine if the "Leave a Review" button should be shown
$orders_with_unreviewed_items = []; // Initialize the variable
if ($total_orders > 0) {
    // Get all order IDs for the current user that are delivered or completed and not archived
    $eligible_order_ids_query = "SELECT id FROM orders WHERE user_id = ? AND status IN ('delivered', 'completed') AND (is_archived IS NULL OR is_archived = 0)";
    $stmt_eligible_ids = mysqli_prepare($conn, $eligible_order_ids_query);
    mysqli_stmt_bind_param($stmt_eligible_ids, "i", $user_id);
    mysqli_stmt_execute($stmt_eligible_ids);
    $eligible_order_ids_result = mysqli_stmt_get_result($stmt_eligible_ids);
    $eligible_order_ids = array_column(mysqli_fetch_all($eligible_order_ids_result, MYSQLI_ASSOC), 'id');
    mysqli_stmt_close($stmt_eligible_ids);

    if (!empty($eligible_order_ids)) {
        $placeholders = implode(',', array_fill(0, count($eligible_order_ids), '?'));
        $types = str_repeat('i', count($eligible_order_ids));

        // Find order IDs that have at least one unreviewed item
        $unreviewed_items_query = "SELECT DISTINCT order_id FROM order_items WHERE order_id IN ($placeholders) AND is_reviewed = 0";
        $stmt_unreviewed = mysqli_prepare($conn, $unreviewed_items_query);
        mysqli_stmt_bind_param($stmt_unreviewed, $types, ...$eligible_order_ids);
        mysqli_stmt_execute($stmt_unreviewed);
        $unreviewed_items_result = mysqli_stmt_get_result($stmt_unreviewed);
        $orders_with_unreviewed_items = array_column(mysqli_fetch_all($unreviewed_items_result, MYSQLI_ASSOC), 'order_id');
        mysqli_stmt_close($stmt_unreviewed);
    }
}

// Get active orders with order items
$query = "
    SELECT 
        o.id,
        o.order_number,
        o.customer_name,
        o.customer_email,
        o.customer_phone,
        o.delivery_address,
        o.delivery_date,
        o.delivery_time,
        o.payment_method,
        o.subtotal,
        o.delivery_fee,
        o.total_amount,
        o.status,
        o.special_instructions,
        o.created_at,
        o.updated_at,
        o.delivery_option,
        o.pickup_location,
        o.delivery_location,
        o.is_archived,
        oi.product_name,
        oi.price,
        oi.quantity,
        oi.size,
        oi.addons,
        oi.total as item_total
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = ? AND (o.is_archived IS NULL OR o.is_archived = 0)
    ORDER BY o.created_at DESC
    LIMIT ? OFFSET ?
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "iii", $user_id, $orders_per_page, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Group orders by order_id
$orders = [];
while ($row = mysqli_fetch_assoc($result)) {
    $order_id = $row['id'];
    
    if (!isset($orders[$order_id])) {
        $orders[$order_id] = [
            'id' => $row['id'],
            'order_number' => $row['order_number'],
            'customer_name' => $row['customer_name'],
            'customer_email' => $row['customer_email'],
            'customer_phone' => $row['customer_phone'],
            'delivery_address' => $row['delivery_address'],
            'delivery_date' => $row['delivery_date'],
            'delivery_time' => $row['delivery_time'],
            'payment_method' => $row['payment_method'],
            'subtotal' => $row['subtotal'],
            'delivery_fee' => $row['delivery_fee'],
            'total_amount' => $row['total_amount'],
            'status' => $row['status'],
            'special_instructions' => $row['special_instructions'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
            'delivery_option' => $row['delivery_option'],
            'pickup_location' => $row['pickup_location'],
            'delivery_location' => $row['delivery_location'],
            'is_archived' => $row['is_archived'],
            'items' => []
        ];
    }
    
    if ($row['product_name']) {
        $orders[$order_id]['items'][] = [
            'product_name' => $row['product_name'],
            'price' => $row['price'],
            'quantity' => $row['quantity'],
            'size' => $row['size'],
            'addons' => $row['addons'],
            'item_total' => $row['item_total']
        ];
    }
}
mysqli_stmt_close($stmt);
?>

<section class="page-header">
    <div class="container">
        <h1>My Orders</h1>
        <p>View your order history and track current orders</p>
    </div>
</section>

<section class="orders-section">
    <div class="container">
        <!-- Tab Navigation -->
        <div class="orders-tabs" style="margin-bottom: 30px;">
            <a href="my_orders.php?tab=orders" class="tab-link <?php echo $current_tab === 'orders' ? 'active' : ''; ?>">
                <i class="fas fa-shopping-bag"></i> Regular Orders
            </a>
            <a href="my_orders.php?tab=preorders" class="tab-link <?php echo $current_tab === 'preorders' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-check"></i> Pre-Orders
            </a>
        </div>
        
        <?php if (isset($_SESSION['success_msg'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_msg'])): ?>
            <div class="alert alert-danger">
                <?php echo $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?>
            </div>
        <?php endif; ?>

        <!-- REGULAR ORDERS TAB -->
        <?php if ($current_tab === 'orders'): ?>

        <div class="orders-overview">
            <div class="overview-card">
                <div class="overview-icon">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="overview-content">
                    <span class="overview-label">Total Orders</span>
                    <strong class="overview-value"><?php echo number_format($orders_stats['total_orders']); ?></strong>
                </div>
            </div>
            <div class="overview-card">
                <div class="overview-icon overview-active">
                    <i class="fas fa-spinner"></i>
                </div>
                <div class="overview-content">
                    <span class="overview-label">In Progress</span>
                    <strong class="overview-value"><?php echo number_format($orders_stats['active_orders']); ?></strong>
                </div>
            </div>
            <div class="overview-card">
                <div class="overview-icon overview-complete">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="overview-content">
                    <span class="overview-label">Fulfilled</span>
                    <strong class="overview-value"><?php echo number_format($orders_stats['fulfilled_orders']); ?></strong>
                </div>
            </div>
            <div class="overview-card">
                <div class="overview-icon overview-spent">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="overview-content">
                    <span class="overview-label">Total Spent</span>
                    <strong class="overview-value">₱<?php echo number_format($orders_stats['lifetime_spent'], 2); ?></strong>
                </div>
            </div>
        </div>
        
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <h2>No Orders Yet</h2>
                <p>You haven't placed any orders yet. Start shopping now!</p>
                <a href="menu.php" class="btn-primary">
                    <i class="fas fa-utensils"></i> Browse Menu
                </a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <?php
                    $status_key = strtolower(trim((string)$order['status']));
                    $progress_map = [
                        'pending' => 1,
                        'confirmed' => 2,
                        'preparing' => 3,
                        'delivered' => 4,
                        'completed' => 4,
                        'cancelled' => 0
                    ];
                    $order_progress = $progress_map[$status_key] ?? 1;
                    $delivery_label = ucfirst((string)($order['delivery_option'] ?? 'delivery'));
                    ?>
                    <div class="order-card" data-status="<?php echo htmlspecialchars($status_key); ?>">
                        <div class="order-header">
                            <div class="order-info">
                                <h3>Order #<?php echo htmlspecialchars($order['order_number']); ?></h3>
                                <p class="order-date">
                                    <i class="far fa-calendar"></i> 
                                    <?php echo date('F j, Y, g:i A', strtotime($order['created_at'])); ?>
                                </p>
                                <p class="order-method">
                                    <i class="fas fa-truck"></i> 
                                    <?php echo $delivery_label; ?>
                                    <?php if ($order['delivery_option'] === 'pickup' && $order['pickup_location']): ?>
                                        (Pickup)
                                    <?php elseif ($order['delivery_option'] === 'delivery' && $order['delivery_location']): ?>
                                        (Delivery: <?php echo ucfirst(str_replace('_', ' ', $order['delivery_location'])); ?>)
                                    <?php endif; ?>
                                </p>
                                <div class="order-meta-line">
                                    <span class="meta-pill">
                                        <i class="fas fa-credit-card"></i>
                                        <?php echo ucfirst(str_replace('_', ' ', (string)$order['payment_method'])); ?>
                                    </span>
                                    <span class="meta-pill">
                                        <i class="fas fa-box-open"></i>
                                        <?php echo count($order['items']); ?> item<?php echo count($order['items']) !== 1 ? 's' : ''; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="order-status">
                                <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                                <p class="order-total">₱<?php echo number_format($order['total_amount'], 2); ?></p>
                            </div>
                        </div>

                        <?php if ($status_key === 'cancelled'): ?>
                            <div class="order-progress cancelled">
                                <i class="fas fa-ban"></i> This order was cancelled.
                            </div>
                        <?php else: ?>
                            <div class="order-progress">
                                <div class="progress-step <?php echo $order_progress >= 1 ? 'done' : ''; ?>">
                                    <span class="progress-dot"></span>
                                    <span class="progress-label">Placed</span>
                                </div>
                                <div class="progress-step <?php echo $order_progress >= 2 ? 'done' : ''; ?>">
                                    <span class="progress-dot"></span>
                                    <span class="progress-label">Confirmed</span>
                                </div>
                                <div class="progress-step <?php echo $order_progress >= 3 ? 'done' : ''; ?>">
                                    <span class="progress-dot"></span>
                                    <span class="progress-label">Preparing</span>
                                </div>
                                <div class="progress-step <?php echo $order_progress >= 4 ? 'done current' : ''; ?>">
                                    <span class="progress-dot"></span>
                                    <span class="progress-label">Delivered</span>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="order-details">
                            <div class="detail-row">
                                <div class="detail-item">
                                    <span class="detail-label">Customer:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Phone:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($order['customer_phone']); ?></span>
                                </div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-item">
                                    <span class="detail-label">Delivery/Pickup Date:</span>
                                    <span class="detail-value"><?php echo date('F j, Y', strtotime($order['delivery_date'])); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Time:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($order['delivery_time']); ?></span>
                                </div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-item">
                                    <span class="detail-label">Payment Method:</span>
                                    <span class="detail-value"><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Address/Location:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($order['delivery_address']); ?></span>
                                </div>
                            </div>
                            
                            <?php if (!empty($order['special_instructions'])): ?>
                                <div class="special-instructions">
                                    <span class="detail-label">Special Instructions:</span>
                                    <p><?php echo htmlspecialchars($order['special_instructions']); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($order['items'])): ?>
                                <div class="order-items">
                                    <h4>Order Items</h4>
                                    <table class="items-table">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Qty</th>
                                                <th>Price</th>
                                                <th>Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($order['items'] as $item): ?>
                                                <tr>
                                                    <td>
                                                        <div class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                                        <?php if ($item['size']): ?>
                                                            <div class="item-size">Size: <?php echo htmlspecialchars($item['size']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if ($item['addons'] && $item['addons'] != '[]'): ?>
                                                            <div class="item-addons">Add-ons: <?php echo htmlspecialchars($item['addons']); ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo $item['quantity']; ?></td>
                                                    <td>₱<?php echo number_format($item['price'], 2); ?></td>
                                                    <td>₱<?php echo number_format($item['item_total'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <tr class="summary-row">
                                                <td colspan="3" class="text-right"><strong>Subtotal:</strong></td>
                                                <td><strong>₱<?php echo number_format($order['subtotal'], 2); ?></strong></td>
                                            </tr>
                                            <?php if ($order['delivery_fee'] > 0): ?>
                                            <tr class="summary-row">
                                                <td colspan="3" class="text-right"><strong>Delivery Fee:</strong></td>
                                                <td><strong>₱<?php echo number_format($order['delivery_fee'], 2); ?></strong></td>
                                            </tr>
                                            <?php endif; ?>
                                            <tr class="total-row">
                                                <td colspan="3" class="text-right"><strong>Total:</strong></td>
                                                <td><strong class="total-amount">₱<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="order-actions">
                            <?php 
                            $trackable_statuses = ['assigned', 'on_the_way', 'arriving', 'confirmed', 'preparing'];
                            if ($order['delivery_option'] === 'delivery' && in_array(strtolower($order['status']), $trackable_statuses)): 
                            ?>
                                <a href="track_order.php?order_id=<?php echo $order['id']; ?>" class="btn-track">
                                    <i class="fas fa-map-marker-alt"></i> Track Order
                                </a>
                            <?php endif; ?>
                            <?php
                            $can_leave_review = in_array($order['id'], $orders_with_unreviewed_items); // Check if the order has unreviewed items
                            if (($order['status'] == 'delivered' || $order['status'] == 'completed') && $can_leave_review):
                            ?>
                                <a href="leave_review.php?order_id=<?php echo $order['id']; ?>" class="btn-primary" style="background: #ffc107; border: none; color: #333;">
                                    <i class="fas fa-star"></i> Leave a Review
                                </a>
                            <?php elseif (($order['status'] == 'delivered' || $order['status'] == 'completed') && !$can_leave_review): ?>
                                <button type="button" class="btn-secondary" disabled><i class="fas fa-check-circle"></i> All Items Reviewed</button>
                            <?php endif; ?>

                            <?php if (in_array(strtolower($order['status']), ['pending','confirmed'])): ?>
                                <button type="button" class="btn-cancel" onclick="cancelOrder(<?php echo $order['id']; ?>)">
                                    <i class="fas fa-times"></i> Cancel Order
                                </button>
                            <?php endif; ?>
                            
                            <?php if (in_array(strtolower($order['status']), ['delivered', 'completed'])): ?>
                                <button type="button" class="btn-cancel" style="border-color: #ff9800; color: #ff9800;" onclick="requestRefund(<?php echo $order['id']; ?>)">
                                    <i class="fas fa-undo"></i> Request Refund
                                </button>
                            <?php endif; ?>

                            <?php if (in_array(strtolower($order['status']), ['delivered', 'completed', 'cancelled'])): ?>
                                <button type="button" class="btn-reorder" onclick="reorderOrder(<?php echo $order['id']; ?>)">
                                    <i class="fas fa-redo"></i> Re-order
                                </button>
                            <?php endif; ?>
                            
                            <button type="button" class="btn-archive" onclick="archiveOrder(<?php echo $order['id']; ?>)">
                                <i class="fas fa-archive"></i> Archive
                            </button>
                            
                            <a href="receipt.php?order_id=<?php echo $order['id']; ?>" class="btn-details" target="_blank">
                                <i class="fas fa-receipt"></i> View Receipt
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>" class="page-link">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?> <!-- End of else block for empty($orders) -->
        <?php endif; ?> <!-- End of Regular Orders Tab -->
        
        <!-- PRE-ORDERS TAB -->
        <?php endif; ?> <!-- End of else block for empty($orders) -->
        
        <?php if ($current_tab === 'preorders'): ?>
            <?php include 'preorder_tab_content.php'; ?>
        <?php endif; ?> <!-- End of Pre-Orders Tab -->
    </div>
</section>

<!-- Add SweetAlert2 CSS & JS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- cancellation.js is included globally via footer -->

<style>
/* Modern Orders Page Styles */
:root {
    --primary-color: #c62828;
    --primary-dark: #b71c1c;
    --text-dark: #2c3e50;
    --text-light: #6c757d;
    --bg-light: #f8f9fa;
    --card-shadow: 0 2px 12px rgba(0,0,0,0.04);
    --hover-shadow: 0 12px 24px rgba(0,0,0,0.1);
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.orders-section {
    padding: 40px 0 80px;
    background: linear-gradient(180deg, #f9fafc 0%, #f4f6f9 100%);
    min-height: 80vh;
}

.orders-overview {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 28px;
}

.overview-card {
    background: #fff;
    border: 1px solid #ebedf1;
    border-radius: 14px;
    padding: 16px 18px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 2px 10px rgba(14, 22, 33, 0.04);
}

.overview-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #c62828;
    background: #ffebee;
    font-size: 1rem;
}

.overview-icon.overview-active {
    color: #ef6c00;
    background: #fff3e0;
}

.overview-icon.overview-complete {
    color: #2e7d32;
    background: #e8f5e9;
}

.overview-icon.overview-spent {
    color: #1565c0;
    background: #e3f2fd;
}

.overview-content {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.overview-label {
    color: #8892a0;
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.45px;
    font-weight: 700;
}

.overview-value {
    color: #1f2a37;
    font-size: 1.18rem;
    font-weight: 800;
}

/* Modern Tabs */
.orders-tabs {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-bottom: 40px;
    border-bottom: none;
}

.tab-link {
    padding: 12px 30px;
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-light);
    background: white;
    border-radius: 50px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.02);
    cursor: pointer;
    text-decoration: none;
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: 8px;
    border: 2px solid transparent;
}

.tab-link:hover {
    transform: translateY(-2px);
    color: var(--primary-color);
    background: white;
}

.tab-link.active {
    background: var(--primary-color);
    color: white;
    box-shadow: 0 8px 15px rgba(198, 40, 40, 0.25);
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 30px;
    font-size: 1.1rem;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    background-color: white;
    border-radius: 20px;
    box-shadow: var(--card-shadow);
    animation: fadeIn 0.6s ease;
}

.empty-icon {
    font-size: 4rem;
    color: #e9ecef;
    margin-bottom: 20px;
}

.empty-state h2 {
    color: var(--text-dark);
    margin-bottom: 15px;
    font-size: 1.8rem;
}

.empty-state p {
    color: var(--text-light);
    margin-bottom: 30px;
    font-size: 1.1rem;
}

.empty-state .btn-primary {
    padding: 12px 35px;
    border-radius: 50px;
}

.orders-list {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

/* Order Card Design */
.order-card {
    background-color: white;
    border-radius: 12px;
    box-shadow: var(--card-shadow);
    overflow: hidden;
    transition: var(--transition);
    border: 1px solid rgba(0,0,0,0.03);
    opacity: 0;
    animation: slideUp 0.5s ease forwards;
}

.order-card[data-status="pending"] {
    border-left: 5px solid #f59e0b;
}

.order-card[data-status="confirmed"] {
    border-left: 5px solid #3b82f6;
}

.order-card[data-status="preparing"] {
    border-left: 5px solid #14b8a6;
}

.order-card[data-status="delivered"],
.order-card[data-status="completed"] {
    border-left: 5px solid #22c55e;
}

.order-card[data-status="cancelled"] {
    border-left: 5px solid #ef4444;
}

.order-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--hover-shadow);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 30px;
    background: linear-gradient(180deg, #ffffff 0%, #fff9f9 100%);
    border-bottom: 1px solid #f1f1f1;
}

.order-info h3 {
    color: var(--text-dark);
    margin-bottom: 5px;
    font-size: 1.25rem;
    font-weight: 700;
}

.order-date, .order-method {
    color: var(--text-light);
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 3px 0;
}

.order-meta-line {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 9px;
}

.meta-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 10px;
    border-radius: 999px;
    background: #f4f6f9;
    border: 1px solid #e4e8ee;
    color: #475467;
    font-size: 0.78rem;
    font-weight: 700;
}

.order-status {
    text-align: right;
}

.status-badge {
    display: inline-block;
    padding: 6px 16px;
    border-radius: 50px;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Modern Status Colors */
.status-pending { background-color: #fff8e1; color: #f57c00; }
.status-confirmed { background-color: #e3f2fd; color: #1976d2; }
.status-preparing { background-color: #e0f2f1; color: #00796b; }
.status-delivered, .status-completed { background-color: #e8f5e9; color: #2e7d32; }
.status-cancelled { background-color: #ffebee; color: #c62828; }

.order-total {
    color: var(--primary-color);
    font-size: 1.4rem;
    font-weight: 800;
    margin-top: 5px;
}

.order-progress {
    margin: 0 30px;
    padding: 14px 12px 12px;
    border-bottom: 1px solid #f0f2f5;
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
}

.order-progress.cancelled {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #c62828;
    font-size: 0.9rem;
    font-weight: 700;
    background: #fff5f5;
    border-radius: 10px;
    border: 1px solid #ffd9d9;
    padding: 12px 14px;
    margin-top: 16px;
    margin-bottom: 0;
}

.progress-step {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 6px;
    align-items: center;
}

.progress-step:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 5px;
    left: calc(50% + 11px);
    width: calc(100% - 20px);
    height: 2px;
    background: #dde3ea;
}

.progress-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #cbd5e1;
    border: 2px solid #fff;
    box-shadow: 0 0 0 2px #e2e8f0;
    z-index: 1;
}

.progress-label {
    font-size: 0.74rem;
    color: #94a3b8;
    font-weight: 700;
    letter-spacing: 0.15px;
}

.progress-step.done .progress-dot {
    background: #c62828;
    box-shadow: 0 0 0 2px rgba(198, 40, 40, 0.18);
}

.progress-step.done .progress-label {
    color: #334155;
}

.progress-step.done:not(:last-child)::after {
    background: rgba(198, 40, 40, 0.5);
}

.progress-step.current .progress-label {
    color: #c62828;
}

.order-details {
    padding: 30px;
}

.detail-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 30px;
    margin-bottom: 25px;
}

.detail-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.detail-label {
    color: #999;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.detail-value {
    color: var(--text-dark);
    font-size: 1rem;
    font-weight: 600;
}

.special-instructions {
    margin: 20px 0 30px;
    padding: 20px;
    background-color: #fff8e1;
    border-radius: 8px;
    border-left: 4px solid #ffc107;
}

.special-instructions .detail-label {
    color: #f57c00;
}

.special-instructions p {
    color: #5d4037;
    margin: 0;
}

.order-items {
    margin-top: 20px;
    background: #fff;
    border: 1px solid #eee;
    border-radius: 8px;
    overflow: hidden;
}

.order-items h4 {
    padding: 15px 20px;
    background: #f8f9fa;
    margin: 0;
    font-size: 1rem;
    color: var(--text-dark);
    border-bottom: 1px solid #eee;
}

.items-table {
    width: 100%;
    border-collapse: collapse;
}

.items-table th {
    padding: 12px 20px;
    text-align: left;
    color: #888;
    font-weight: 600;
    font-size: 0.85rem;
    border-bottom: 1px solid #eee;
    background: #fff;
}

.items-table td {
    padding: 15px 20px;
    border-bottom: 1px solid #f5f5f5;
    color: var(--text-dark);
    vertical-align: top;
}

.item-name {
    font-weight: 600;
    color: var(--text-dark);
}

.item-size, .item-addons {
    font-size: 0.8rem;
    color: var(--text-light);
    margin-top: 2px;
}

.summary-row td {
    border-bottom: none;
    padding-top: 15px;
    padding-bottom: 5px;
}

.total-row {
    background-color: white;
}

.total-row td {
    border-top: 1px solid #eee;
    border-bottom: none;
    padding-top: 20px;
    padding-bottom: 20px;
    font-size: 1.1rem;
}

.text-right {
    text-align: right;
}

.total-amount {
    color: var(--primary-color);
}

.order-actions {
    padding: 20px 30px 25px;
    background-color: white;
    border-top: 1px solid #f1f1f1;
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    justify-content: flex-end;
}

.order-actions > * {
    min-height: 40px;
}

.btn-cancel, .btn-archive, .btn-details, .btn-reorder, .btn-track {
    padding: 10px 24px;
    border-radius: 8px;
    font-size: 0.95rem;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    transition: var(--transition);
    border: none;
}

.btn-track {
    background-color: #17a2b8;
    color: white;
}

.btn-track:hover {
    background-color: #138496;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(23, 162, 184, 0.3);
}

.btn-cancel {
    background-color: white;
    border: 1px solid #ffcdd2;
    color: #c62828;
}

.btn-cancel:hover {
    background-color: #ffebee;
    transform: translateY(-2px);
}

.btn-archive {
    background-color: #f1f3f5;
    color: var(--text-light);
}

.btn-archive:hover {
    background-color: #e9ecef;
    color: var(--text-dark);
}

.btn-details {
    background-color: white;
    border: 1px solid #e0e0e0;
    color: var(--text-dark);
}

.btn-details:hover {
    border-color: var(--text-dark);
    transform: translateY(-2px);
}

.btn-reorder {
    background-color: white;
    border: 1px solid #28a745;
    color: #28a745;
}

.btn-reorder:hover {
    background-color: #e8f5e9;
    transform: translateY(-2px);
}

.order-actions .btn-primary,
.order-actions .btn-secondary {
    padding: 10px 22px;
    border-radius: 8px;
    font-size: 0.95rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.order-actions .btn-secondary {
    border: 1px solid #d0d5dd;
    color: #667085;
    background: #f8f9fb;
}

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    margin-top: 40px;
}

.page-link {
    width: 40px;
    height: 40px;
    display: flex;
    justify-content: center;
    align-items: center;
    background-color: white;
    border: 1px solid #e0e0e0;
    border-radius: 50%;
    color: var(--text-dark);
    text-decoration: none;
    font-weight: 600;
    transition: var(--transition);
}

.page-link:hover {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
    color: white;
    transform: scale(1.1);
}

.page-link.active {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
    color: white;
    box-shadow: 0 4px 10px rgba(198, 40, 40, 0.3);
}

/* Animations */
@keyframes slideUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

/* Stagger Animation Delays */
.order-card:nth-child(1) { animation-delay: 0.1s; }
.order-card:nth-child(2) { animation-delay: 0.2s; }
.order-card:nth-child(3) { animation-delay: 0.3s; }
.order-card:nth-child(4) { animation-delay: 0.4s; }
.order-card:nth-child(5) { animation-delay: 0.5s; }

@media (max-width: 768px) {
    .orders-overview {
        grid-template-columns: 1fr 1fr;
    }

    .overview-card {
        padding: 14px;
        border-radius: 12px;
    }

    .order-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
    
    .order-status {
        text-align: left;
        width: 100%;
    }

    .order-progress {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px 6px;
        margin: 0 16px;
        padding: 14px 0 10px;
    }

    .progress-step:not(:last-child)::after {
        display: none;
    }
    
    .detail-row {
        grid-template-columns: 1fr;
        gap: 16px;
        margin-bottom: 16px;
    }

    .order-details {
        padding: 20px 16px;
    }
    
    .items-table {
        display: block;
        overflow-x: auto;
    }
    
    .order-actions {
        flex-direction: column;
        padding: 16px;
    }
    
    .btn-cancel, .btn-archive, .btn-details, .btn-reorder, .btn-track, .order-actions .btn-primary, .order-actions .btn-secondary {
        width: 100%;
        justify-content: center;
    }
}
</style>

<script>
function archiveOrder(orderId) {
    Swal.fire({
        title: 'Archive Order?',
        text: "This order will be moved to archives. You can view archived orders later.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, archive it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Submit the form via AJAX
            const formData = new FormData();
            formData.append('archive_order', 'true');
            formData.append('order_id', orderId);
            
            fetch('my_orders.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(() => {
                Swal.fire(
                    'Archived!',
                    'Your order has been archived.',
                    'success'
                ).then(() => {
                    // Refresh the page
                    location.reload();
                });
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire(
                    'Error!',
                    'Failed to archive order. Please try again.',
                    'error'
                );
            });
        }
    });
}

function cancelOrder(orderId) {
    Swal.fire({
        title: 'Cancel Order?',
        text: "Are you sure you want to cancel this order? This action cannot be undone.",
        icon: 'warning',
        input: 'text',
        inputPlaceholder: 'Reason for cancellation (optional)',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, cancel it!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('cancel_order', 'true');
            formData.append('order_id', orderId);
            formData.append('reason', result.value);
            formData.append('ajax', 'true');
            
            fetch('my_orders.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Cancelled!', data.message, 'success').then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error!', 'An error occurred while processing your request.', 'error');
            });
        }
    });
}

function cancelPreOrder(preOrderId) {
    Swal.fire({
        title: 'Cancel Pre-Order?',
        text: "Are you sure you want to cancel this pre-order?",
        icon: 'warning',
        input: 'text',
        inputPlaceholder: 'Reason for cancellation (optional)',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, cancel it!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('cancel_preorder', 'true');
            formData.append('pre_order_id', preOrderId);
            formData.append('reason', result.value);
            formData.append('ajax', 'true');
            
            fetch('my_orders.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Cancelled!', data.message, 'success').then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            });
        }
    });
}

function reorderOrder(orderId) {
    Swal.fire({
        title: 'Re-order Items?',
        text: "This will add items from this order to your current cart.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, add to cart!'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'my_orders.php';
            
            const inputReorder = document.createElement('input');
            inputReorder.type = 'hidden';
            inputReorder.name = 'reorder';
            inputReorder.value = 'true';
            form.appendChild(inputReorder);
            
            const inputId = document.createElement('input');
            inputId.type = 'hidden';
            inputId.name = 'order_id';
            inputId.value = orderId;
            form.appendChild(inputId);
            
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function requestRefund(orderId) {
    Swal.fire({
        title: 'Request Refund?',
        text: "Please provide a reason for your refund request.",
        icon: 'question',
        input: 'text',
        inputPlaceholder: 'Reason for refund',
        showCancelButton: true,
        confirmButtonColor: '#ff9800',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Submit Request'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('request_refund', 'true');
            formData.append('order_id', orderId);
            formData.append('reason', result.value);
            formData.append('ajax', 'true');
            
            fetch('my_orders.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Submitted!', data.message, 'success').then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            });
        }
    });
}

// Handle page load notifications
document.addEventListener('DOMContentLoaded', function() {
    <?php if (isset($_SESSION['success_msg'])): ?>
        Swal.fire({
            title: 'Success!',
            text: '<?php echo addslashes($_SESSION['success_msg']); ?>',
            icon: 'success',
            confirmButtonText: 'OK'
        });
    <?php unset($_SESSION['success_msg']); endif; ?>
    
    <?php if (isset($_SESSION['error_msg'])): ?>
        Swal.fire({
            title: 'Error!',
            text: '<?php echo addslashes($_SESSION['error_msg']); ?>',
            icon: 'error',
            confirmButtonText: 'OK'
        });
    <?php unset($_SESSION['error_msg']); endif; ?>
});
</script>

<?php include 'includes/footer.php'; ?>
