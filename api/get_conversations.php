<?php
/**
 * Chat API: Get Conversations
 */

header('Content-Type: application/json');
session_start();

require_once '../includes/config.php';
require_once '../includes/ChatService.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_type = strtolower(trim((string)($_SESSION['user_type'] ?? 'customer')));
$is_customer_user = !in_array($user_type, ['admin', 'employee'], true);

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        throw new Exception("Invalid request method. GET required.");
    }
    
    $limit = (int)($_GET['limit'] ?? 50);
    $offset = (int)($_GET['offset'] ?? 0);
    $status = $_GET['status'] ?? null;
    $search = $_GET['search'] ?? null;
    
    $chatService = new ChatService($conn);
    
    if ($is_customer_user) {
        // Get customer's conversations
        $conversations = $chatService->getCustomerConversations($user_id, $limit, $offset);
    } else {
        // Get agent's assigned conversations
        $conversations = $chatService->getAgentConversations($user_id, $status, $limit, $offset, $search);
    }
    
    if ($conversations === false) {
        throw new Exception($chatService->getLastError());
    }
    
    // Determine support online status
    $support_status = 'offline';
    $hour = (int)date('G');
    
    // Online between 8 AM and 8 PM
    if ($hour >= 8 && $hour < 20) {
        $support_status = 'online';
    } else {
        // Or if agents have been active recently (last 30 mins)
        $check_query = "SELECT 1 FROM chat_messages WHERE sender_type != 'customer' AND created_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE) LIMIT 1";
        $check_res = $conn->query($check_query);
        if ($check_res && $check_res->num_rows > 0) {
            $support_status = 'online';
        }
    }
    
    echo json_encode([
        'success' => true,
        'conversations' => $conversations,
        'count' => count($conversations),
        'support_status' => $support_status
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
