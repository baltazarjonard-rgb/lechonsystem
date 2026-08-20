<?php
/**
 * Chat Support System Service
 * Handles all chat operations including conversations, messages, and attachments
 */

class ChatService {
    private $conn;
    private $errors = [];
    
    public function __construct($database_connection) {
        $this->conn = $database_connection;
    }
    
    /**
     * Get or Create Conversation
     * Returns existing conversation or creates new one
     */
    public function getOrCreateConversation($customer_id, $subject = null) {
        try {
            // Check if customer has existing open conversation
            $query = "SELECT id, status FROM chat_conversations 
                     WHERE customer_id = ? AND status IN ('open', 'in_progress')
                     ORDER BY last_message_time DESC LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $customer_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                return $result->fetch_assoc();
            }
            
            // Create new conversation
            $subject = $subject ?? "Support Request - " . date('Y-m-d H:i:s');
            $query = "INSERT INTO chat_conversations (customer_id, subject, status, created_at)
                     VALUES (?, ?, 'open', NOW())";
            
            $stmt = $this->conn->prepare($query);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->conn->error);
            }
            
            $stmt->bind_param("is", $customer_id, $subject);
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            return [
                'id' => $this->conn->insert_id,
                'status' => 'open'
            ];
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get Conversation Details
     */
    public function getConversation($conversation_id, $user_id) {
        try {
            $query = "SELECT cc.*, 
                     cu.full_name as customer_name, cu.email as customer_email,
                     au.full_name as agent_name, au.email as agent_email,
                     COUNT(cm.id) as message_count,
                     SUM(CASE WHEN cm.is_read = 0 THEN 1 ELSE 0 END) as unread_count
                     FROM chat_conversations cc
                     LEFT JOIN users cu ON cc.customer_id = cu.id
                     LEFT JOIN users au ON cc.assigned_agent_id = au.id
                     LEFT JOIN chat_messages cm ON cc.id = cm.conversation_id
                     WHERE cc.id = ? AND (cc.customer_id = ? OR cc.assigned_agent_id = ?)
                     GROUP BY cc.id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("iii", $conversation_id, $user_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->fetch_assoc();
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get Customer's Conversations
     */
    public function getCustomerConversations($customer_id, $limit = 50, $offset = 0) {
        try {
            $query = "SELECT cc.*, 
                     (SELECT COUNT(*) FROM chat_messages WHERE conversation_id = cc.id) as message_count,
                     (SELECT COUNT(*) FROM chat_messages WHERE conversation_id = cc.id AND is_read = 0 AND sender_id != ?) as unread_count,
                     cc.last_message_time,
                     (SELECT SUBSTRING(message_text, 1, 100) FROM chat_messages WHERE conversation_id = cc.id ORDER BY id DESC LIMIT 1) as last_message_preview
                     FROM chat_conversations cc
                     WHERE cc.customer_id = ?
                     ORDER BY cc.last_message_time DESC
                     LIMIT ? OFFSET ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("iiii", $customer_id, $customer_id, $limit, $offset);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $conversations = [];
            while ($row = $result->fetch_assoc()) {
                $conversations[] = $row;
            }
            
            return $conversations;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get Agent's Assigned Conversations
     */
    public function getAgentConversations($agent_id, $status = null, $limit = 50, $offset = 0, $search = null) {
        try {
            $query = "SELECT cc.*, 
                     cu.full_name as customer_name, cu.email as customer_email,
                     (SELECT COUNT(*) FROM chat_messages WHERE conversation_id = cc.id) as message_count,
                     (SELECT COUNT(*) FROM chat_messages WHERE conversation_id = cc.id AND is_read = 0 AND sender_id != ?) as unread_count,
                     cc.last_message_time,
                     (SELECT SUBSTRING(message_text, 1, 100) FROM chat_messages WHERE conversation_id = cc.id ORDER BY id DESC LIMIT 1) as last_message_preview,
                     (SELECT 1 FROM chat_typing_indicators cti WHERE cti.conversation_id = cc.id AND cti.user_id = cc.customer_id AND cti.created_at > DATE_SUB(NOW(), INTERVAL 10 SECOND) LIMIT 1) as is_typing
                     FROM chat_conversations cc
                     LEFT JOIN users cu ON cc.customer_id = cu.id
                     WHERE cc.assigned_agent_id = ?";
            
            if ($status) {
                $query .= " AND cc.status = '" . $this->conn->real_escape_string($status) . "'";
            }
            
            if ($search) {
                $search = $this->conn->real_escape_string($search);
                $query .= " AND (cu.full_name LIKE '%$search%' OR cu.email LIKE '%$search%' OR cc.subject LIKE '%$search%')";
            }
            
            $query .= " ORDER BY cc.last_message_time DESC
                       LIMIT ? OFFSET ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("iiii", $agent_id, $agent_id, $limit, $offset);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $conversations = [];
            while ($row = $result->fetch_assoc()) {
                $conversations[] = $row;
            }
            
            return $conversations;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Send Message
     */
    public function sendMessage($conversation_id, $sender_id, $sender_type, $message_text, $message_type = 'text') {
        try {
            // Validate inputs
            if (empty($message_text)) {
                throw new Exception("Message text cannot be empty");
            }
            
            // Check conversation exists
            $check_query = "SELECT id, customer_id, assigned_agent_id FROM chat_conversations WHERE id = ?";
            $stmt = $this->conn->prepare($check_query);
            $stmt->bind_param("i", $conversation_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                throw new Exception("Conversation not found");
            }
            
            $conv_data = $result->fetch_assoc();
            
            if ($sender_type === 'customer') {
                if ($conv_data['customer_id'] != $sender_id) throw new Exception("Access denied");
            } elseif ($sender_type === 'agent' && is_null($conv_data['assigned_agent_id'])) {
                // Auto-assign agent if they reply to unassigned chat
                $this->assignAgent($conversation_id, $sender_id);
            }
            
            // Insert message
            $query = "INSERT INTO chat_messages 
                     (conversation_id, sender_id, sender_type, message_text, message_type, created_at)
                     VALUES (?, ?, ?, ?, ?, NOW())";
            
            $stmt = $this->conn->prepare($query);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->conn->error);
            }
            
            $stmt->bind_param("iisss", $conversation_id, $sender_id, $sender_type, $message_text, $message_type);
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $message_id = $this->conn->insert_id;
            
            // Update conversation's last message time and set status
            $update_query = "UPDATE chat_conversations 
                            SET last_message_time = NOW(), 
                                status = CASE WHEN status = 'open' THEN 'in_progress' ELSE status END,
                                first_message_time = COALESCE(first_message_time, NOW())
                            WHERE id = ?";
            
            $stmt = $this->conn->prepare($update_query);
            $stmt->bind_param("i", $conversation_id);
            $stmt->execute();
            
            return [
                'id' => $message_id,
                'conversation_id' => $conversation_id,
                'sender_id' => $sender_id,
                'sender_type' => $sender_type,
                'message_text' => $message_text,
                'message_type' => $message_type,
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get Messages (for polling)
     */
    public function getMessages($conversation_id, $limit = 50, $offset = 0, $since_timestamp = null) {
        try {
            $query = "SELECT cm.*, 
                     u.full_name as sender_name, u.email as sender_email,
                     GROUP_CONCAT(
                         JSON_OBJECT('id', ca.id, 'file_name', ca.file_name, 
                                    'file_type', ca.file_type, 'file_size', ca.file_size,
                                    'file_path', ca.file_path, 'mime_type', ca.mime_type)
                     ) as attachments
                     FROM chat_messages cm
                     LEFT JOIN users u ON cm.sender_id = u.id
                     LEFT JOIN chat_attachments ca ON cm.id = ca.message_id
                     WHERE cm.conversation_id = ?";
            
            if ($since_timestamp) {
                $query .= " AND cm.created_at > '" . $this->conn->real_escape_string($since_timestamp) . "'";
            }
            
            $query .= " GROUP BY cm.id
                       ORDER BY cm.created_at ASC
                       LIMIT ? OFFSET ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("iii", $conversation_id, $limit, $offset);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $messages = [];
            while ($row = $result->fetch_assoc()) {
                if ($row['attachments']) {
                    $row['attachments'] = json_decode('[' . $row['attachments'] . ']', true);
                } else {
                    $row['attachments'] = [];
                }
                $messages[] = $row;
            }
            
            return $messages;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Mark Messages as Read
     */
    public function markMessagesAsRead($conversation_id, $user_id) {
        try {
            $query = "UPDATE chat_messages 
                     SET is_read = 1, read_at = NOW()
                     WHERE conversation_id = ? AND sender_id != ? AND is_read = 0";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ii", $conversation_id, $user_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to mark messages as read: " . $stmt->error);
            }
            
            return $stmt->affected_rows;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Assign Agent to Conversation
     */
    public function assignAgent($conversation_id, $agent_id) {
        try {
            $query = "UPDATE chat_conversations 
                     SET assigned_agent_id = ?, status = 'in_progress'
                     WHERE id = ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ii", $agent_id, $conversation_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to assign agent: " . $stmt->error);
            }
            
            // Create system message
            $this->sendMessage($conversation_id, $agent_id, 'system', 
                              "Agent assigned to conversation");
            
            return true;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Close Conversation
     */
    public function closeConversation($conversation_id, $rating = null, $feedback = null) {
        try {
            $query = "UPDATE chat_conversations 
                     SET status = 'closed', resolved_at = NOW()";
            
            if ($rating !== null) {
                $query .= ", satisfaction_rating = " . intval($rating);
            }
            
            if ($feedback) {
                $query .= ", satisfaction_feedback = '" . $this->conn->real_escape_string($feedback) . "'";
            }
            
            $query .= " WHERE id = ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $conversation_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to close conversation: " . $stmt->error);
            }
            
            return true;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get Unread Message Count
     */
    public function getUnreadCount($user_id, $is_agent = false) {
        try {
            if ($is_agent) {
                // For agents: unread messages from customers
                $query = "SELECT COUNT(cm.id) as unread_count
                         FROM chat_messages cm
                         JOIN chat_conversations cc ON cm.conversation_id = cc.id
                         WHERE cc.assigned_agent_id = ? AND cm.is_read = 0 AND cm.sender_type = 'customer'";
            } else {
                // For customers: unread messages from agents
                $query = "SELECT COUNT(cm.id) as unread_count
                         FROM chat_messages cm
                         JOIN chat_conversations cc ON cm.conversation_id = cc.id
                         WHERE cc.customer_id = ? AND cm.is_read = 0 AND cm.sender_type = 'agent'";
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            
            return $result['unread_count'] ?? 0;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return 0;
        }
    }
    
    /**
     * Set Typing Indicator
     */
    public function setTypingStatus($conversation_id, $user_id, $is_typing = true) {
        try {
            if ($is_typing) {
                $query = "INSERT INTO chat_typing_indicators (conversation_id, user_id, is_typing, created_at)
                         VALUES (?, ?, 1, NOW())
                         ON DUPLICATE KEY UPDATE created_at = NOW()";
            } else {
                $query = "DELETE FROM chat_typing_indicators 
                         WHERE conversation_id = ? AND user_id = ?";
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ii", $conversation_id, $user_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to update typing status: " . $stmt->error);
            }
            
            // Cleanup old typing indicators (older than 30 seconds)
            $cleanup_query = "DELETE FROM chat_typing_indicators 
                            WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 SECOND)";
            $this->conn->query($cleanup_query);
            
            return true;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get Typing Users
     */
    public function getTypingUsers($conversation_id, $exclude_user_id = null) {
        try {
            $query = "SELECT cti.user_id, u.full_name 
                     FROM chat_typing_indicators cti
                     JOIN users u ON cti.user_id = u.id
                     WHERE cti.conversation_id = ? 
                     AND cti.created_at > DATE_SUB(NOW(), INTERVAL 30 SECOND)";
            
            if ($exclude_user_id) {
                $query .= " AND cti.user_id != " . intval($exclude_user_id);
            }
            
            $result = $this->conn->query($query);
            $typing_users = [];
            
            while ($row = $result->fetch_assoc()) {
                $typing_users[] = $row;
            }
            
            return $typing_users;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return [];
        }
    }
    
    /**
     * Store Attachment
     */
    public function storeAttachment($message_id, $file_name, $file_path, $file_type, $file_size, $mime_type, $uploaded_by) {
        try {
            $query = "INSERT INTO chat_attachments 
                     (message_id, file_name, file_path, file_type, file_size, mime_type, uploaded_by, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = $this->conn->prepare($query);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->conn->error);
            }
            
            $stmt->bind_param("isssisi", $message_id, $file_name, $file_path, $file_type, $file_size, $mime_type, $uploaded_by);
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            return $this->conn->insert_id;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get All Unassigned Conversations
     */
    public function getUnassignedConversations($limit = 50, $offset = 0, $search = null) {
        try {
            $query = "SELECT cc.*, 
                     cu.full_name as customer_name, cu.email as customer_email,
                     (SELECT COUNT(*) FROM chat_messages WHERE conversation_id = cc.id) as message_count,
                     cc.last_message_time,
                     (SELECT SUBSTRING(message_text, 1, 100) FROM chat_messages WHERE conversation_id = cc.id ORDER BY id DESC LIMIT 1) as last_message_preview,
                     (SELECT 1 FROM chat_typing_indicators cti WHERE cti.conversation_id = cc.id AND cti.user_id = cc.customer_id AND cti.created_at > DATE_SUB(NOW(), INTERVAL 10 SECOND) LIMIT 1) as is_typing
                     FROM chat_conversations cc
                     LEFT JOIN users cu ON cc.customer_id = cu.id
                     WHERE cc.assigned_agent_id IS NULL AND cc.status != 'closed'
                     ORDER BY cc.created_at ASC";
            
            if ($search) {
                $search = $this->conn->real_escape_string($search);
                $query = str_replace("WHERE", "WHERE (cu.full_name LIKE '%$search%' OR cu.email LIKE '%$search%' OR cc.subject LIKE '%$search%') AND", $query);
            }
            
            $query .= " LIMIT ? OFFSET ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ii", $limit, $offset);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $conversations = [];
            while ($row = $result->fetch_assoc()) {
                $conversations[] = $row;
            }
            
            return $conversations;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Link Conversation to Order
     */
    public function linkConversationToOrder($conversation_id, $order_id) {
        try {
            $query = "UPDATE chat_conversations 
                     SET order_id = ?, entity_type = 'order', conversation_type = 'order_tracking'
                     WHERE id = ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ii", $order_id, $conversation_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to link conversation to order: " . $stmt->error);
            }
            
            return true;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Link Conversation to Refund
     */
    public function linkConversationToRefund($conversation_id, $refund_id, $order_id) {
        try {
            $query = "UPDATE chat_conversations 
                     SET refund_id = ?, order_id = ?, entity_type = 'refund', conversation_type = 'refund_inquiry'
                     WHERE id = ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("iii", $refund_id, $order_id, $conversation_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to link conversation to refund: " . $stmt->error);
            }
            
            return true;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get Order Details for Chat Context
     */
    public function getOrderContext($order_id) {
        try {
            $query = "SELECT 
                     o.id, o.order_number, o.status as order_status, 
                     o.customer_name, o.customer_email, o.customer_phone,
                     o.delivery_address, o.delivery_date, o.delivery_time,
                     o.total_amount, o.subtotal, o.delivery_fee,
                     o.payment_status, o.delivery_option,
                     o.created_at as order_created_at,
                     o.actual_delivery_time,
                     lt.current_latitude, lt.current_longitude,
                     lt.driver_name, lt.driver_phone, lt.current_status as delivery_status,
                     lt.proof_of_delivery_path,
                     GROUP_CONCAT(CONCAT(oi.product_name, ' (Qty: ', oi.quantity, ')') SEPARATOR ', ') as items
                     FROM orders o
                     LEFT JOIN logistics_tracking lt ON o.id = lt.order_id
                     LEFT JOIN order_items oi ON o.id = oi.order_id
                     WHERE o.id = ?
                     GROUP BY o.id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->fetch_assoc();
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get Refund Details for Chat Context
     */
    public function getRefundContext($refund_id) {
        try {
            $query = "SELECT 
                     r.id, r.refund_amount, r.refund_status,
                     r.computed_rule, r.percentage,
                     r.remarks, r.refund_reason,
                     r.processed_by, r.processed_date,
                     r.created_at as refund_created_at,
                     c.id as cancellation_id, c.reason as cancellation_reason,
                     c.status as cancellation_status,
                     c.rejection_reason,
                     o.id as order_id, o.order_number, o.status as order_status,
                     o.total_amount, o.customer_name, o.customer_email
                     FROM refunds r
                     LEFT JOIN cancellations c ON r.cancellation_id = c.id
                     LEFT JOIN orders o ON c.order_id = o.id
                     WHERE r.id = ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $refund_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->fetch_assoc();
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get Customer's Orders for Chat Reference
     */
    public function getCustomerOrders($customer_id, $limit = 10) {
        try {
            $query = "SELECT 
                     id, order_number, status, total_amount,
                     delivery_date, created_at,
                     (SELECT SUBSTRING(GROUP_CONCAT(product_name SEPARATOR ', '), 1, 50) 
                      FROM order_items WHERE order_id = orders.id) as items
                     FROM orders
                     WHERE user_id = ?
                     ORDER BY created_at DESC
                     LIMIT ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ii", $customer_id, $limit);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $orders = [];
            while ($row = $result->fetch_assoc()) {
                $orders[] = $row;
            }
            
            return $orders;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Create Refund Request from Chat
     */
    public function createRefundRequestFromChat($conversation_id, $order_id, $requested_by, $reason, $screenshots = null) {
        try {
            // Check if order exists and belongs to customer
            $order_query = "SELECT id, user_id, total_amount, status FROM orders WHERE id = ?";
            $stmt = $this->conn->prepare($order_query);
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
            $order = $stmt->get_result()->fetch_assoc();
            
            if (!$order) {
                throw new Exception("Order not found");
            }
            
            if ($order['user_id'] != $requested_by && $_SESSION['user_type'] !== 'admin') {
                throw new Exception("Unauthorized to request refund for this order");
            }
            
            // Check if cancellation exists
            $cancellation_query = "SELECT id FROM cancellations WHERE order_id = ? AND status IN ('Requested', 'Cancelled')";
            $stmt = $this->conn->prepare($cancellation_query);
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
            $existing_cancellation = $stmt->get_result()->fetch_assoc();
            
            if (!$existing_cancellation) {
                throw new Exception("Cancellation request must be made first");
            }
            
            // Insert into chat_refund_requests
            $insert_query = "INSERT INTO chat_refund_requests 
                           (conversation_id, order_id, requested_by, reason, screenshot_paths, status, created_at)
                           VALUES (?, ?, ?, ?, ?, 'pending', NOW())";
            
            $stmt = $this->conn->prepare($insert_query);
            $screenshot_json = $screenshots ? json_encode($screenshots) : null;
            $stmt->bind_param("iisss", $conversation_id, $order_id, $requested_by, $reason, $screenshot_json);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to create refund request: " . $stmt->error);
            }
            
            $refund_request_id = $this->conn->insert_id;
            
            // Send system message to conversation
            $system_message = "Refund request submitted for order #{$order['id']}. Amount: PHP " . number_format($order['total_amount'], 2) . ". Status: Pending Review";
            $this->sendMessage($conversation_id, $requested_by, 'system', $system_message);
            
            return [
                'id' => $refund_request_id,
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get Quick Response Templates
     */
    public function getQuickResponses($category = null, $agent_id = null) {
        try {
            $query = "SELECT * FROM chat_quick_responses 
                     WHERE is_active = 1";
            
            if ($category) {
                $query .= " AND category = '" . $this->conn->real_escape_string($category) . "'";
            }
            
            if ($agent_id) {
                $query .= " AND (is_global = 1 OR agent_id = " . intval($agent_id) . ")";
            } else {
                $query .= " AND is_global = 1";
            }
            
            $query .= " ORDER BY category, title";
            
            $result = $this->conn->query($query);
            $responses = [];
            
            while ($row = $result->fetch_assoc()) {
                $responses[] = $row;
            }
            
            return $responses;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return [];
        }
    }
    
    /**
     * Escalate Conversation
     */
    public function escalateConversation($conversation_id, $reason = null, $escalated_by = null) {
        try {
            $query = "UPDATE chat_conversations 
                     SET is_escalated = 1, escalated_at = NOW()";
            
            if ($reason) {
                $reason_escaped = $this->conn->real_escape_string($reason);
                $query .= ", escalated_reason = '$reason_escaped'";
            }
            
            $query .= " WHERE id = ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $conversation_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to escalate conversation: " . $stmt->error);
            }
            
            // Add activity log
            $this->logActivity($conversation_id, 'escalated', $escalated_by, 'Conversation escalated', 'false', 'true');
            
            // Send notification to admins
            $this->notifyAdminsEscalation($conversation_id, $reason);
            
            return true;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Log Activity
     */
    public function logActivity($conversation_id, $activity_type, $user_id, $description, $old_value = null, $new_value = null) {
        try {
            $query = "INSERT INTO chat_activity_log 
                     (conversation_id, activity_type, user_id, action_description, old_value, new_value, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("isssss", $conversation_id, $activity_type, $user_id, $description, $old_value, $new_value);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to log activity: " . $stmt->error);
            }
            
            return true;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Notify Admins of Escalation
     */
    private function notifyAdminsEscalation($conversation_id, $reason = null) {
        try {
            // Get all admin users
            $admin_query = "SELECT id FROM users WHERE user_type = 'admin'";
            $result = $this->conn->query($admin_query);
            
            while ($admin = $result->fetch_assoc()) {
                $notif_query = "INSERT INTO chat_notifications 
                              (conversation_id, user_id, notification_type, is_read, created_at)
                              VALUES (?, ?, 'conversation_update', 0, NOW())";
                
                $stmt = $this->conn->prepare($notif_query);
                $stmt->bind_param("ii", $conversation_id, $admin['id']);
                $stmt->execute();
            }
            
            return true;
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get Errors
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Get Last Error
     */
    public function getLastError() {
        return !empty($this->errors) ? end($this->errors) : null;
    }
}
?>
