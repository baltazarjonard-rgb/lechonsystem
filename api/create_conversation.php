<?php
/**
 * Chat API: Get or Create Conversation
 */

header('Content-Type: application/json');
session_start();

require_once '../includes/config.php';
require_once '../includes/ChatService.php';
require_once '../includes/security.php';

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
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // For customers: get their own conversation
        // For agents: create conversation with specified customer
        if ($is_customer_user) {
            $customer_id = $user_id;
        } else {
            // Agent case - customer_id should be provided
            $customer_id = $data['customer_id'] ?? null;
            if (!$customer_id) {
                throw new Exception("customer_id is required");
            }
        }
        
        $subject = $data['subject'] ?? null;
        
        $chatService = new ChatService($conn);
        $conversation = $chatService->getOrCreateConversation($customer_id, $subject);
        
        if (!$conversation) {
            throw new Exception($chatService->getLastError());
        }
        
        echo json_encode([
            'success' => true,
            'conversation' => $conversation
        ]);
        
    } else {
        throw new Exception("Invalid request method");
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
