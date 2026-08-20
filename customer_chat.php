<?php
/**
 * Customer Chat Support Page
 */
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$session_user_type = strtolower(trim((string)($_SESSION['user_type'] ?? 'customer')));
if (in_array($session_user_type, ['admin', 'employee'], true)) {
    // Admin/employee trying to access customer chat - redirect to backoffice dashboard
    header('Location: employee/dashboard.php');
    exit;
}
if (!in_array($session_user_type, ['customer', 'user', ''], true)) {
    // Unknown role
    die('Access Denied: Customer account required');
}

require_once 'includes/config.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Customer';

// Get conversation ID from URL or create new
$conversation_id = $_GET['conversation_id'] ?? null;

$page_title = "Chat Support";
include 'includes/header.php';
?>

    <style>
        /* Enhanced Chat Styles - Matching Admin Design */
        :root {
            --chat-primary: #c62828;
            --chat-primary-light: #fff5f5;
            --chat-bg: #f0f2f5;
            --chat-sidebar-bg: #ffffff;
            --chat-border: #e0e0e0;
            --chat-text: #333;
            --chat-text-light: #6c757d;
            --chat-bubble-customer: #c62828;
            --chat-bubble-customer-text: #ffffff;
            --chat-bubble-agent: #ffffff;
            --chat-bubble-agent-text: #333;
        }

        /* Page Header Style (matching other pages) */
        .page-header {
            background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('images/hero-bg.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 100px 20px;
            margin-bottom: 40px;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .page-header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .chat-section {
            padding-bottom: 60px;
        }

        .chat-container {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0,0,0,0.05);
            border: 1px solid var(--chat-border);
            width: 100%;
            height: 70vh;
            min-height: 500px;
            display: flex;
            flex-direction: column;
            margin: 0 auto;
            overflow: hidden;
        }

        .chat-header {
            padding: 15px 20px;
            background: #fff;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }

        .chat-header-info h2 { 
            font-size: 1.1rem; 
            margin: 0; 
            color: var(--chat-text);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chat-header h2 {
            font-size: 1.1rem;
            margin: 0;
            color: var(--chat-text);
            font-weight: 700;
        }

        .header-status {
            font-size: 0.8rem;
            color: #28a745;
            margin-top: 2px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .chat-header-actions button {
            background: #fff;
            color: #dc3545;
            border: 1px solid #dc3545;
            padding: 6px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: all 0.3s;
        }

        .chat-header-actions button:hover {
            background: #dc3545;
            color: white;
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 25px;
            background: var(--chat-bg);
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .message {
            display: flex;
            flex-direction: column;
            animation: slideIn 0.3s ease;
            max-width: 75%;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message.customer {
            justify-content: flex-end;
            align-self: flex-end;
            align-items: flex-end;
        }
        
        .message.agent {
            justify-content: flex-start;
            align-self: flex-start;
            align-items: flex-start;
        }

        .message-content {
            padding: 12px 15px;
            border-radius: 18px;
            word-wrap: break-word;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .message.customer .message-content {
            background: var(--chat-bubble-customer);
            color: var(--chat-bubble-customer-text);
            border-bottom-right-radius: 4px;
        }

        .message.agent .message-content {
            background: var(--chat-bubble-agent);
            color: var(--chat-bubble-agent-text);
            border-bottom-left-radius: 4px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }

        .message.system .message-content {
            background: transparent;
            color: #666;
            text-align: center;
            font-size: 12px;
            font-style: italic;
            align-self: center;
        }

        .message-time {
            font-size: 0.7rem;
            color: #aaa;
            margin-top: 5px;
            padding: 0 5px;
        }

        .message-attachment {
            margin-top: 5px;
            padding: 8px;
            background: rgba(255,255,255,0.1);
            border-radius: 4px;
            font-size: 12px;
        }

        .message-attachment a {
            color: inherit;
            text-decoration: underline;
        }

        .typing-indicator {
            display: flex;
            align-items: center;
            gap: 4px;
            color: #999;
            font-size: 12px;
            padding: 10px 15px;
        }

        .typing-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #999;
            animation: typing 1.4s infinite;
        }

        .typing-dot:nth-child(2) {
            animation-delay: 0.2s;
        }

        .typing-dot:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes typing {
            0%, 60%, 100% {
                opacity: 0.5;
            }
            30% {
                opacity: 1;
            }
        }

        .chat-input-area {
            padding: 20px;
            border-top: 1px solid #e9ecef;
            background: white;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .input-controls {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }

        .file-upload {
            position: relative;
        }

        .file-upload input[type="file"] {
            display: none;
        }

        .file-upload-btn {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .file-upload-btn:hover {
            background: #e9ecef;
        }

        .message-input-container {
            display: flex;
            gap: 10px;
            align-items: flex-end;
            background: #f8f9fa;
            padding: 8px;
            border-radius: 12px;
            border: 1px solid #e9ecef;
        }

        #messageInput {
            flex: 1;
            padding: 8px 12px;
            border: none;
            background: transparent;
            font-family: inherit;
            font-size: 0.95rem;
            resize: none;
            max-height: 80px;
            min-height: 24px;
        }

        #messageInput:focus {
            outline: none;
        }

        #sendBtn {
            background: var(--chat-primary);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #sendBtn:hover:not(:disabled) {
            transform: scale(1.05);
            background: #b71c1c;
        }

        #sendBtn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .rating-area {
            padding: 15px;
            background: #f0f7ff;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            margin-bottom: 10px;
        }

        .rating-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 8px;
        }

        .rating-stars {
            display: flex;
            gap: 5px;
            margin-bottom: 10px;
        }

        .star {
            font-size: 20px;
            cursor: pointer;
            opacity: 0.3;
            transition: all 0.2s;
        }

        .star:hover {
            opacity: 0.6;
            transform: scale(1.2);
        }

        .star.active {
            opacity: 1;
            color: #ffc107;
        }

        .feedback-input {
            width: 100%;
            padding: 8px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            font-size: 12px;
            margin-bottom: 8px;
            font-family: inherit;
        }

        .close-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
        }

        .close-btn:hover {
            background: #c82333;
        }

        .empty-state {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: #999;
        }

        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 10px;
            opacity: 0.5;
        }

        .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #c62828;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .alert {
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        @media (max-width: 600px) {
            .chat-container {
                height: calc(100vh - 40px);
            }

            .message-content {
                max-width: 85%;
            }

            .chat-messages {
                padding: 15px;
            }

            .message-input-container {
                flex-direction: column;
            }
        }

        /* Order Selection Panel */
        .order-selection-panel {
            background: #fff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border: 1px solid #eee;
        }

        .order-selection-panel h4 {
            margin: 0 0 10px 0;
            font-size: 0.85rem;
            text-transform: uppercase;
            color: #999;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .order-list {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 5px;
        }

        .order-item {
            padding: 8px 12px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.3s;
            flex-shrink: 0;
        }

        .order-item:hover {
            background: #fff;
            border-color: #c62828;
            color: #c62828;
        }

        .order-item.selected {
            background: #c62828;
            color: white;
            border-color: #c62828;
            box-shadow: 0 2px 5px rgba(198, 40, 40, 0.3);
        }

        /* Refund Request Form */
        .refund-form {
            background: #fff5f5;
            border: 1px solid #f8d7da;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }

        .refund-form h5 {
            margin: 0 0 10px 0;
            font-size: 13px;
            color: #721c24;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 10px;
        }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }

        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            font-family: inherit;
            font-size: 12px;
            resize: vertical;
        }

        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #c62828;
            box-shadow: 0 0 0 3px rgba(198, 40, 40, 0.1);
        }

        .refund-button-group {
            display: flex;
            gap: 8px;
        }

        .refund-button-group button {
            flex: 1;
            padding: 8px 12px;
            border: 1px solid #c62828;
            background: white;
            color: #c62828;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .refund-button-group button.submit {
            background: #c62828;
            color: white;
        }

        .refund-button-group button:hover {
            background: #c62828;
            color: white;
        }

        .refund-button-group button.cancel:hover {
            background: #f8f9fa;
        }

        /* Order Context Display */
        .order-context-card {
            background: #fcfcfc;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 10px;
            font-size: 12px;
            border: 1px solid #eee;
        }

        .order-context-card h6 {
            margin: 0 0 8px 0;
            font-weight: 600;
            color: #333;
        }

        .context-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 4px;
        }

        .context-label {
            font-weight: 600;
            color: #999;
        }

        .context-value {
            color: #333;
            font-weight: 500;
        }

        /* Customer Chat Visual Refresh */
        .chat-section {
            padding-bottom: 80px;
        }

        .chat-container {
            border-radius: 16px;
            border: 1px solid #e7ebf1;
            box-shadow: 0 18px 36px rgba(15, 23, 42, 0.12);
            background: linear-gradient(180deg, #ffffff 0%, #fcfcfd 100%);
        }

        .chat-header {
            background: linear-gradient(180deg, #fffafa 0%, #ffffff 100%);
            border-bottom: 1px solid #eceff4;
            height: 74px;
            padding: 16px 20px;
        }

        .chat-header-info h2 {
            font-size: 1.02rem;
            letter-spacing: 0.2px;
        }

        .chat-header-info h2 i {
            color: #c62828;
        }

        .header-status {
            color: #1b8e3e;
            font-weight: 700;
            font-size: 0.78rem;
            letter-spacing: 0.2px;
        }

        .chat-header-actions button {
            border-radius: 999px;
            font-weight: 700;
            border-color: #ef9a9a;
            color: #c62828;
        }

        .chat-header-actions button:hover {
            background: #c62828;
            color: #fff;
        }

        .chat-messages {
            background:
                radial-gradient(circle at 88% 6%, rgba(198, 40, 40, 0.05), transparent 34%),
                radial-gradient(circle at 2% 92%, rgba(13, 110, 253, 0.06), transparent 32%),
                #f4f7fb;
            padding: 20px;
            gap: 12px;
        }

        .message {
            max-width: 82%;
        }

        .message-content {
            border-radius: 14px;
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.06);
            border: 1px solid transparent;
        }

        .message.customer .message-content {
            background: linear-gradient(135deg, #c62828 0%, #b71c1c 100%);
            border-color: rgba(255, 255, 255, 0.24);
        }

        .message.agent .message-content {
            background: #fff;
            border-color: #e5e9f0;
        }

        .chat-input-area {
            background: #fff;
            border-top: 1px solid #eceff4;
            padding: 14px 16px 16px;
        }

        .order-selection-panel,
        .order-context-card,
        .refund-form {
            border-radius: 12px;
            border: 1px solid #e6ebf2;
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.05);
        }

        .order-selection-panel h4 i,
        .refund-form h5 i {
            color: #c62828;
            margin-right: 6px;
        }

        .order-item {
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.74rem;
        }

        .message-input-container {
            border-radius: 14px;
            border-color: #e2e8f0;
            background: #fff;
            box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        #sendBtn {
            width: 42px;
            height: 42px;
            box-shadow: 0 8px 18px rgba(198, 40, 40, 0.25);
        }

        .file-upload-btn {
            border-radius: 999px;
            font-weight: 700;
            padding: 8px 14px;
            border: 1px solid #e1e6ef;
            background: #fff;
        }

        .file-upload-btn i {
            color: #c62828;
            margin-right: 5px;
        }

        .empty-state-icon i {
            color: #c62828;
        }

        @media (max-width: 900px) {
            .chat-container {
                min-height: 560px;
                height: calc(100vh - 190px);
            }
        }
    </style>

<section class="page-header">
    <div class="container">
        <h1>Chat Support</h1>
        <p>How can we help you today?</p>
    </div>
</section>

<section class="chat-section">
    <div class="container">
    <div class="chat-container">
        <!-- Chat Header -->
        <div class="chat-header">
            <div class="chat-header-info">
                <h2><i class="fas fa-comments"></i> Support Chat</h2>
                <div class="header-status" id="connectionStatus">Connecting...</div>
            </div>
            <div class="chat-header-actions">
                <button onclick="window.location.href='index.php'">Back to Home</button>
            </div>
        </div>

        <!-- Messages Area -->
        <div class="chat-messages" id="messagesContainer">
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fas fa-comments"></i></div>
                <p>No messages yet. Start your conversation!</p>
            </div>
        </div>

        <!-- Chat Input Area -->
        <div class="chat-input-area">
            <div id="alertContainer"></div>

            <!-- Order Selection Panel -->
            <div class="order-selection-panel" id="orderSelectionPanel" style="display: none;">
                <h4><i class="fas fa-box-open"></i> Select an Order (Optional)</h4>
                <div class="order-list" id="orderList"></div>
            </div>

            <!-- Order Context Display -->
            <div class="order-context-card" id="orderContextCard" style="display: none;">
                <h6 id="orderContextTitle">Order Details</h6>
                <div id="orderContextBody"></div>
            </div>

            <!-- Refund Request Form -->
            <div class="refund-form" id="refundForm" style="display: none;">
                <h5><i class="fas fa-file-alt"></i> Request a Refund</h5>
                <div class="form-group">
                    <label>Reason for Refund:</label>
                    <select id="refundReason" onchange="updateRefundReason()">
                        <option value="">Select a reason...</option>
                        <option value="The order arrived late">Order arrived late</option>
                        <option value="The order quality was poor">Poor quality</option>
                        <option value="The order was incomplete">Incomplete order</option>
                        <option value="I changed my mind">Changed my mind</option>
                        <option value="Other reason">Other reason</option>
                    </select>
                </div>
                <div class="form-group" id="otherReasonGroup" style="display: none;">
                    <label>Please specify:</label>
                    <textarea id="otherReason" placeholder="Describe your reason..." rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label>Additional Comments (Optional):</label>
                    <textarea id="refundComments" placeholder="Any additional details..." rows="2"></textarea>
                </div>
                <div class="refund-button-group">
                    <button class="submit" onclick="submitRefundRequest()">Submit Request</button>
                    <button class="cancel" onclick="cancelRefundForm()">Cancel</button>
                </div>
            </div>

            <!-- Closing Rating (if conversation closed) -->
            <div id="ratingArea" class="rating-area" style="display: none;">
                <div class="rating-label">How was your experience?</div>
                <div class="rating-stars" id="ratingStars">
                    <span class="star" data-rating="1">&#9733;</span>
                    <span class="star" data-rating="2">&#9733;</span>
                    <span class="star" data-rating="3">&#9733;</span>
                    <span class="star" data-rating="4">&#9733;</span>
                    <span class="star" data-rating="5">&#9733;</span>
                </div>
                <textarea class="feedback-input" id="feedbackInput" placeholder="Optional feedback..."></textarea>
                <button class="close-btn" onclick="submitRating()">Submit & Close</button>
            </div>

            <div class="input-controls">
                <div class="file-upload">
                    <input type="file" id="fileInput" accept="image/*,.pdf,.doc,.docx" />
                    <button class="file-upload-btn" onclick="document.getElementById('fileInput').click()"><i class="fas fa-paperclip"></i> Attach</button>
                </div>
                <span id="uploadStatus"></span>
            </div>

            <div class="message-input-container">
                <textarea id="messageInput" placeholder="Type your message..." rows="1"></textarea>
                <button id="sendBtn" onclick="sendMessage()"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
    </div>
    </div>
</section>

    <script>
        // Configuration
        const API_BASE = './api';
        let conversationId = <?php echo json_encode($conversation_id); ?>;
        const userId = <?php echo json_encode($user_id); ?>;
        const userName = <?php echo json_encode($user_name); ?>;
        
        let isTyping = false;
        let typingTimeout;
        let pollInterval;
        let lastMessageTime = null;
        let conversationClosed = false;

        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            initializeChat();
            setupMessageInput();
            setupFileUpload();
            loadCustomerOrders();
            startPolling();
            setConnectionStatus('Connected');
        });

        function initializeChat() {
            if (!conversationId) {
                createConversation();
            } else {
                loadMessages();
            }
        }

        async function createConversation() {
            try {
                const response = await fetch(`${API_BASE}/create_conversation.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        subject: 'Customer Support Request'
                    })
                });

                const data = await response.json();
                if (data.success) {
                    conversationId = data.conversation.id;
                    window.history.replaceState({}, '', `?conversation_id=${conversationId}`);
                    displayEmptyState();
                    loadMessages();
                } else {
                    showAlert(data.error, 'error');
                }
            } catch (error) {
                showAlert('Failed to create conversation: ' + error.message, 'error');
            }
        }

        async function loadMessages() {
            if (!conversationId) return;

            try {
                const response = await fetch(
                    `${API_BASE}/get_messages.php?conversation_id=${conversationId}&limit=50`,
                    { method: 'GET' }
                );

                const data = await response.json();
                if (data.success) {
                    // Check for new messages to play sound
                    if (lastMessageTime && data.messages.length > 0) {
                        const lastMsg = data.messages[data.messages.length - 1];
                        if (lastMsg.created_at > lastMessageTime && lastMsg.sender_type !== 'customer') {
                            playNotificationSound();
                        }
                    }

                    displayMessages(data.messages);
                    
                    // Display typing indicators
                    if (data.typing_users && data.typing_users.length > 0) {
                        displayTypingIndicators(data.typing_users);
                    }

                    // Update last message time
                    if (data.messages.length > 0) {
                        lastMessageTime = data.messages[data.messages.length - 1].created_at;
                    }
                } else {
                    showAlert(data.error, 'error');
                }
            } catch (error) {
                showAlert('Failed to load messages: ' + error.message, 'error');
            }
        }

        function displayMessages(messages) {
            const container = document.getElementById('messagesContainer');
            
            if (messages.length === 0) {
                displayEmptyState();
                return;
            }

            container.innerHTML = '';

            messages.forEach(msg => {
                const messageEl = createMessageElement(msg);
                container.appendChild(messageEl);
            });

            // Scroll to bottom
            container.scrollTop = container.scrollHeight;
        }

        function createMessageElement(msg) {
            const div = document.createElement('div');
            const messageClass = msg.sender_type === 'customer' ? 'customer' : (msg.sender_type === 'system' ? 'system' : 'agent');
            
            div.className = `message ${messageClass}`;
            
            const fullDate = new Date(msg.created_at).toLocaleString();
            const timeString = new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            
            let content = `<div class="message-content" title="${fullDate}">
                ${escapeHtml(msg.message_text)}`;
            
            // Display attachments
            if (msg.attachments && msg.attachments.length > 0) {
                msg.attachments.forEach(att => {
                    content += `<div class="message-attachment">
                        ðŸ“Ž <a href="${att.file_path}" target="_blank">${escapeHtml(att.file_name)}</a>
                    </div>`;
                });
            }
            
            content += `<div style="font-size: 0.65rem; opacity: 0.7; text-align: right; margin-top: 4px;">${timeString}</div>`;
            content += '</div>';
            
            div.innerHTML = content;
            
            return div;
        }

        function displayTypingIndicators(typingUsers) {
            const names = typingUsers.map(u => u.full_name).join(', ');
            if (names) {
                const existingIndicator = document.querySelector('.typing-indicator');
                if (!existingIndicator) {
                    const div = document.createElement('div');
                    div.className = 'message agent';
                    div.innerHTML = `<div class="typing-indicator">
                        ${names} is typing<span class="typing-dot"></span><span class="typing-dot"></span><span class="typing-dot"></span>
                    </div>`;
                    document.getElementById('messagesContainer').appendChild(div);
                }
            }
        }

        async function sendMessage() {
            const input = document.getElementById('messageInput');
            const message = input.value.trim();

            if (!message) {
                showAlert('Message cannot be empty', 'error');
                return;
            }

            if (!conversationId) {
                showAlert('Please wait for conversation to be created', 'error');
                return;
            }

            try {
                // Clear typing indicator
                setTypingStatus(false);

                const response = await fetch(`${API_BASE}/send_message.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        conversation_id: conversationId,
                        message: message
                    })
                });

                const data = await response.json();
                if (data.success) {
                    input.value = '';
                    input.style.height = 'auto';
                    loadMessages();
                } else {
                    showAlert(data.error, 'error');
                }
            } catch (error) {
                showAlert('Failed to send message: ' + error.message, 'error');
            }
        }

        function setTypingStatus(typing) {
            if (!conversationId) return;
            
            fetch(`${API_BASE}/set_typing_status.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    conversation_id: conversationId,
                    is_typing: typing
                })
            }).catch(err => console.error('Typing status error:', err));
        }

        async function uploadFile(file) {
            if (!conversationId) {
                showAlert('Please initialize conversation first', 'error');
                return;
            }

            const formData = new FormData();
            formData.append('conversation_id', conversationId);
            formData.append('file', file);

            try {
                const uploadStatus = document.getElementById('uploadStatus');
                uploadStatus.textContent = 'Uploading...';

                const response = await fetch(`${API_BASE}/upload_attachment.php`, {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                if (data.success) {
                    uploadStatus.textContent = 'âœ“ Uploaded';
                    setTimeout(() => {
                        uploadStatus.textContent = '';
                    }, 2000);
                    loadMessages();
                } else {
                    showAlert(data.error, 'error');
                    uploadStatus.textContent = '';
                }
            } catch (error) {
                showAlert('Upload failed: ' + error.message, 'error');
                document.getElementById('uploadStatus').textContent = '';
            }
        }

        function setupMessageInput() {
            const input = document.getElementById('messageInput');
            
            input.addEventListener('input', () => {
                // Auto-resize textarea
                input.style.height = 'auto';
                input.style.height = Math.min(input.scrollHeight, 80) + 'px';

                // Set typing indicator
                clearTimeout(typingTimeout);
                if (input.value.trim()) {
                    setTypingStatus(true);
                    typingTimeout = setTimeout(() => {
                        setTypingStatus(false);
                    }, 3000);
                }
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage();
                }
            });
        }

        function setupFileUpload() {
            const fileInput = document.getElementById('fileInput');
            fileInput.addEventListener('change', (e) => {
                if (e.target.files.length > 0) {
                    uploadFile(e.target.files[0]);
                    e.target.value = '';
                }
            });
        }

        function startPolling() {
            // Poll every 2 seconds
            pollInterval = setInterval(loadMessages, 2000);
        }

        function stopPolling() {
            if (pollInterval) {
                clearInterval(pollInterval);
            }
        }

        function displayEmptyState() {
            const container = document.getElementById('messagesContainer');
            if (container.innerHTML.includes('empty-state')) {
                return;
            }
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">ðŸ’¬</div>
                    <p>No messages yet. Start your conversation!</p>
                </div>
            `;
        }

        function showAlert(message, type = 'info') {
            const alertContainer = document.getElementById('alertContainer');
            const alertEl = document.createElement('div');
            alertEl.className = `alert alert-${type}`;
            alertEl.textContent = message;
            alertContainer.appendChild(alertEl);

            setTimeout(() => {
                alertEl.remove();
            }, 4000);
        }

        function setConnectionStatus(status) {
            document.getElementById('connectionStatus').textContent = status;
        }

        // ============= NEW ORDER/REFUND MANAGEMENT =============

        async function loadCustomerOrders() {
            try {
                const response = await fetch(`${API_BASE}/get_customer_orders.php?limit=10`);
                const data = await response.json();
                if (data.success && data.orders && data.orders.length > 0) {
                    displayOrderSelection(data.orders);
                }
            } catch (error) {
                console.error('Error loading orders:', error);
            }
        }

        function displayOrderSelection(orders) {
            const panel = document.getElementById('orderSelectionPanel');
            const list = document.getElementById('orderList');
            
            if (orders.length === 0) {
                panel.style.display = 'none';
                return;
            }

            panel.style.display = 'block';
            list.innerHTML = '';

            orders.forEach(order => {
                const item = document.createElement('div');
                item.className = 'order-item';
                item.textContent = `Order #${order.order_number}`;
                item.onclick = () => selectOrder(order);
                list.appendChild(item);
            });
        }

        function selectOrder(order) {
            window.selectedOrder = order;
            
            // Highlight selected order
            document.querySelectorAll('.order-item').forEach(el => el.classList.remove('selected'));
            event.target.classList.add('selected');
            
            // Show order context
            displayOrderContextCard(order);
            
            // Link conversation to order
            if (conversationId) {
                linkConversationToOrder(conversationId, order.id);
            }
        }

        function displayOrderContextCard(order) {
            const card = document.getElementById('orderContextCard');
            const body = document.getElementById('orderContextBody');
            
            card.style.display = 'block';
            body.innerHTML = `
                <div class="context-row">
                    <span class="context-label">Order #:</span>
                    <span class="context-value">${escapeHtml(order.order_number)}</span>
                </div>
                <div class="context-row">
                    <span class="context-label">Status:</span>
                    <span class="context-value" style="font-weight: 700;">${escapeHtml(order.status)}</span>
                </div>
                <div class="context-row">
                    <span class="context-label">Total:</span>
                    <span class="context-value">PHP ${parseFloat(order.total_amount).toFixed(2)}</span>
                </div>
                <div class="context-row">
                    <span class="context-label">Items:</span>
                    <span class="context-value">${escapeHtml(order.items || 'N/A')}</span>
                </div>
                ${order.status === 'delivered' ? `
                <div class="context-row" style="margin-top: 8px;">
                    <button onclick="showRefundForm()" style="width: 100%; padding: 6px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">
                        ðŸ’° Request Refund
                    </button>
                </div>
                ` : ''}
            `;
        }

        function showRefundForm() {
            const form = document.getElementById('refundForm');
            form.style.display = 'block';
            form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        function cancelRefundForm() {
            document.getElementById('refundForm').style.display = 'none';
            document.getElementById('refundReason').value = '';
            document.getElementById('otherReason').value = '';
            document.getElementById('refundComments').value = '';
            document.getElementById('otherReasonGroup').style.display = 'none';
        }

        function updateRefundReason() {
            const reason = document.getElementById('refundReason').value;
            const otherGroup = document.getElementById('otherReasonGroup');
            
            if (reason === 'Other reason') {
                otherGroup.style.display = 'block';
            } else {
                otherGroup.style.display = 'none';
            }
        }

        async function submitRefundRequest() {
            if (!window.selectedOrder) {
                showAlert('Please select an order first', 'error');
                return;
            }

            if (!conversationId) {
                showAlert('Please wait for conversation to initialize', 'error');
                return;
            }

            const reason = document.getElementById('refundReason').value;
            const otherReason = document.getElementById('otherReason').value;
            const comments = document.getElementById('refundComments').value;

            if (!reason) {
                showAlert('Please select a reason for refund', 'error');
                return;
            }

            const finalReason = reason === 'Other reason' ? otherReason : reason;
            if (!finalReason) {
                showAlert('Please specify your reason', 'error');
                return;
            }

            try {
                const response = await fetch(`${API_BASE}/create_refund_request.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        conversation_id: conversationId,
                        order_id: window.selectedOrder.id,
                        reason: finalReason + (comments ? ' - ' + comments : '')
                    })
                });

                const data = await response.json();
                if (data.success) {
                    showAlert('âœ“ Refund request submitted successfully. Our team will review it shortly.', 'success');
                    cancelRefundForm();
                    loadMessages();
                } else {
                    showAlert(data.error, 'error');
                }
            } catch (error) {
                showAlert('Failed to submit refund request: ' + error.message, 'error');
            }
        }

        async function linkConversationToOrder(convId, orderId) {
            try {
                await fetch(`${API_BASE}/link_conversation_order.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        conversation_id: convId,
                        order_id: orderId
                    })
                }).catch(() => {}); // Silent fail if endpoint doesn't exist yet
            } catch (error) {
                console.error('Error linking order:', error);
            }
        }

        function setConnectionStatus(status) {
            document.getElementById('connectionStatus').textContent = status;
        }

        function formatTime(timestamp) {
            const date = new Date(timestamp);
            const now = new Date();
            const diff = now - date;

            if (diff < 60000) return 'just now';
            if (diff < 3600000) return Math.floor(diff / 60000) + 'm ago';
            if (diff < 86400000 && date.getDate() === now.getDate()) {
                return date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            }
            return date.toLocaleDateString();
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function submitRating() {
            const selectedStar = document.querySelector('.star.active');
            const rating = selectedStar ? parseInt(selectedStar.dataset.rating) : null;
            const feedback = document.getElementById('feedbackInput').value.trim();

            if (!rating) {
                showAlert('Please select a rating', 'error');
                return;
            }

            fetch(`${API_BASE}/close_conversation.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    conversation_id: conversationId,
                    rating: rating,
                    feedback: feedback
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    conversationClosed = true;
                    showAlert('Thank you for your feedback!', 'success');
                    document.getElementById('ratingArea').style.display = 'none';
                    document.getElementById('messageInput').disabled = true;
                    document.getElementById('sendBtn').disabled = true;
                } else {
                    showAlert(data.error, 'error');
                }
            })
            .catch(err => showAlert('Error: ' + err.message, 'error'));
        }

        function playNotificationSound() {
            try {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                if (!AudioContext) return;
                
                const ctx = new AudioContext();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                
                osc.connect(gain);
                gain.connect(ctx.destination);
                
                osc.type = 'sine';
                osc.frequency.setValueAtTime(500, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(1000, ctx.currentTime + 0.1);
                
                gain.gain.setValueAtTime(0.1, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.5);
                
                osc.start();
                osc.stop(ctx.currentTime + 0.5);
            } catch (e) {
                console.error("Audio error", e);
            }
        }

        // Rating stars interaction
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('star')) {
                const rating = parseInt(e.target.dataset.rating);
                document.querySelectorAll('.star').forEach(star => {
                    if (parseInt(star.dataset.rating) <= rating) {
                        star.classList.add('active');
                    } else {
                        star.classList.remove('active');
                    }
                });
            }
        });

        // Cleanup on page unload
        window.addEventListener('beforeunload', () => {
            stopPolling();
            if (conversationId) {
                setTypingStatus(false);
            }
        });
    </script>
<?php include 'includes/footer.php'; ?>

