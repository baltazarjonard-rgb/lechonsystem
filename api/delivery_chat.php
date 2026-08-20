<?php
/**
 * Delivery Chat API
 * Secure customer-driver chat endpoint for a specific order.
 */

header('Content-Type: application/json');
session_start();

require_once '../includes/config.php';
require_once '../includes/DeliveryChatService.php';

function jsonErrorResponse($code, $message) {
    http_response_code($code);
    echo json_encode([
        'success' => false,
        'message' => $message
    ]);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    jsonErrorResponse(401, 'Unauthorized');
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$payload = [];

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $payload = $decoded;
    }
}

$order_id = intval(
    $payload['order_id']
    ?? $_POST['order_id']
    ?? $_GET['order_id']
    ?? 0
);

if ($order_id <= 0) {
    jsonErrorResponse(400, 'Invalid order_id');
}

$user_id = intval($_SESSION['user_id']);
$user_type = strtolower(trim($_SESSION['user_type'] ?? 'customer'));
$chatService = new DeliveryChatService($conn);

$can_customer_access = $chatService->canCustomerAccess($order_id, $user_id);
$can_driver_access = $chatService->canDriverAccess($order_id, $user_id);

if (!$can_customer_access && !$can_driver_access) {
    jsonErrorResponse(403, 'You do not have access to this delivery chat.');
}

$sender_role = 'customer';
if (($user_type === 'employee' || $user_type === 'admin') && $can_driver_access) {
    $sender_role = 'driver';
} elseif ($can_customer_access) {
    $sender_role = 'customer';
} elseif ($can_driver_access) {
    $sender_role = 'driver';
}
$context = $chatService->getOrderChatContext($order_id);

if (!$context) {
    jsonErrorResponse(404, 'Order not found.');
}

$chat_available = !empty($context['customer_user_id']) && !empty($context['driver_user_id']);

if ($method === 'GET') {
    $after_id = intval($_GET['after_id'] ?? 0);
    $limit = intval($_GET['limit'] ?? 50);
    $after_id = max(0, $after_id);
    $limit = max(1, min(100, $limit));

    $messages = $chatService->getMessages($order_id, $after_id, $limit);
    $chatService->markIncomingAsRead($order_id, $user_id);

    $last_message_id = $after_id;
    if (!empty($messages)) {
        $last = end($messages);
        $last_message_id = intval($last['id'] ?? $after_id);
    }

    echo json_encode([
        'success' => true,
        'role' => $sender_role,
        'chat_available' => $chat_available,
        'context' => [
            'order_id' => intval($context['order_id'] ?? 0),
            'order_number' => $context['order_number'] ?? '',
            'tracking_id' => isset($context['tracking_id']) ? intval($context['tracking_id']) : null,
            'delivery_status' => $context['current_status'] ?? null,
            'customer_name' => $context['customer_name'] ?? null,
            'driver_name' => $context['driver_name'] ?? ($context['driver_user_name'] ?? null),
            'driver_phone' => $context['driver_phone'] ?? null
        ],
        'messages' => $messages,
        'last_message_id' => $last_message_id
    ]);
    exit;
}

if ($method === 'POST') {
    $message_text = trim(
        strval($payload['message'] ?? $_POST['message'] ?? '')
    );

    if ($message_text === '') {
        jsonErrorResponse(400, 'Message cannot be empty.');
    }

    $text_length = function_exists('mb_strlen') ? mb_strlen($message_text, 'UTF-8') : strlen($message_text);
    if ($text_length > 2000) {
        jsonErrorResponse(400, 'Message is too long. Maximum is 2000 characters.');
    }

    if (!$chat_available) {
        jsonErrorResponse(409, 'Chat is not available yet. A driver may not be assigned.');
    }

    $tracking_id = intval($context['tracking_id'] ?? 0);
    $new_message = $chatService->sendMessage($order_id, $tracking_id, $user_id, $sender_role, $message_text);

    if (!$new_message) {
        jsonErrorResponse(500, 'Failed to send message.');
    }

    $chatService->markIncomingAsRead($order_id, $user_id);

    echo json_encode([
        'success' => true,
        'message' => $new_message
    ]);
    exit;
}

jsonErrorResponse(405, 'Method not allowed.');
