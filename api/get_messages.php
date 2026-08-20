<?php
/**
 * Chat API: Get Messages (Polling Endpoint)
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

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        throw new Exception("Invalid request method. GET required.");
    }
    
    $conversation_id = $_GET['conversation_id'] ?? null;
    $limit = (int)($_GET['limit'] ?? 50);
    $offset = (int)($_GET['offset'] ?? 0);
    $since = $_GET['since'] ?? null; // ISO 8601 timestamp
    
    if (!$conversation_id) {
        throw new Exception("conversation_id is required");
    }
    
    $chatService = new ChatService($conn);
    
    // Get messages
    $messages = $chatService->getMessages($conversation_id, $limit, $offset, $since);
    
    if ($messages === false) {
        throw new Exception($chatService->getLastError());
    }
    
    // Get typing users in this conversation
    $typing_users = $chatService->getTypingUsers($conversation_id, $user_id);
    
    // Mark messages as read
    $chatService->markMessagesAsRead($conversation_id, $user_id);
    
    echo json_encode([
        'success' => true,
        'messages' => $messages,
        'typing_users' => $typing_users,
        'count' => count($messages)
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
