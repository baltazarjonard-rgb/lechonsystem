<?php
session_start();
require_once 'includes/config.php';

$order_id = $_GET['order_id'] ?? '';

if (!empty($order_id)) {
    try {
        // Update payment status to cancelled
        $update_query = "UPDATE payments SET status = 'cancelled' WHERE order_id = ? ORDER BY created_at DESC LIMIT 1";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        // Update order status
        $update_order = "UPDATE orders SET status = 'cancelled', payment_status = 'cancelled' WHERE id = ?";
        $order_stmt = mysqli_prepare($conn, $update_order);
        mysqli_stmt_bind_param($order_stmt, "i", $order_id);
        mysqli_stmt_execute($order_stmt);
        mysqli_stmt_close($order_stmt);
        
    } catch (Exception $e) {
        error_log("Payment cancel error: " . $e->getMessage());
    }
}

// Show cancellation message
echo '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>';
echo '<script>
    Swal.fire({
        title: "Payment Cancelled",
        text: "Payment was cancelled. You can try again or use a different payment method.",
        icon: "warning",
        confirmButtonText: "Return to Checkout"
    }).then(() => {
        window.location.href = "checkout.php";
    });
</script>';
exit();
?>