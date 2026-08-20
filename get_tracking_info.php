<?php
session_start();
require_once 'includes/config.php';
require_once 'logistics_service.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$user_id = $_SESSION['user_id'];

if ($order_id === 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid Order ID']);
    exit;
}

// Verify user owns the order
$verify_stmt = $conn->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ?");
$verify_stmt->bind_param("ii", $order_id, $user_id);
$verify_stmt->execute();
$verify_result = $verify_stmt->get_result();

if ($verify_result->num_rows === 0) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied to this order.']);
    exit;
}
$verify_stmt->close();

// Fetch tracking info
$logisticsService = new LogisticsService($conn);
$tracking_info = $logisticsService->getTrackingByOrderId($order_id);

// Check if a delivery review has already been submitted for this order
$delivery_review_exists = false;
$review_check_stmt = $conn->prepare("SELECT id FROM delivery_reviews WHERE order_id = ? LIMIT 1");
$review_check_stmt->bind_param("i", $order_id);
$review_check_stmt->execute();
if ($review_check_stmt->get_result()->num_rows > 0) {
    $delivery_review_exists = true;
}
$review_check_stmt->close();

if ($tracking_info) {
    echo json_encode([
        'success' => true,
        'status' => $tracking_info['current_status'],
        'driver_name' => $tracking_info['driver_name'],
        'driver_phone' => $tracking_info['driver_phone'] ?? null,
        'tracking_id' => intval($tracking_info['id'] ?? 0),
        'latitude' => $tracking_info['current_latitude'],
        'longitude' => $tracking_info['current_longitude'],
        'proof_path' => $tracking_info['proof_of_delivery_path'] ?? null,
        'delivery_review_exists' => $delivery_review_exists
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Tracking information not yet available for this order.']);
}

mysqli_close($conn);
?>
