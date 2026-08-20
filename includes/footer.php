    <?php
    $normalized_footer_user_type = strtolower(trim((string)($_SESSION['user_type'] ?? '')));
    $is_customer_user_footer = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']) && (
        $normalized_footer_user_type === '' ||
        $normalized_footer_user_type === 'customer' ||
        $normalized_footer_user_type === 'user'
    );
    $footer_script_parent = basename(dirname($_SERVER['PHP_SELF']));
    $footer_path_prefix = ($footer_script_parent === 'admin') ? '../' : '';
    ?>
    </main> <!-- Close main content wrapper from header.php -->
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h3>Lechon Delights</h3>
                    <p>A modern lechon marketplace where customers discover trusted stores fast and partner branches gain stronger visibility.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="footer-col">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="<?php echo $footer_path_prefix; ?>index.php">Home</a></li>
                        <li><a href="<?php echo $footer_path_prefix; ?>menu.php">Browse Menu</a></li>
                        <li><a href="<?php echo $footer_path_prefix; ?>locations.php">Store Locations</a></li>
                        <li><a href="<?php echo $footer_path_prefix; ?>faq.php">FAQ</a></li>
                        <li><a href="<?php echo $footer_path_prefix; ?>franchise_application.php">Become a Partner</a></li>
                    </ul>
                </div>
                
                <div class="footer-col">
                    <h4>Contact Us</h4>
                    <ul class="contact-info">
                        <li><i class="fas fa-phone"></i> 8939-1221 / 8851-2987</li>
                        <li><i class="fas fa-envelope"></i> orders@lechondelights.com</li>
                        <li><i class="fas fa-map-marker-alt"></i> Main Store: Baclaran, Paranaque</li>
                        <li><i class="fas fa-clock"></i> 8:00 AM - 8:00 PM Daily</li>
                    </ul>
                </div>
                
                <div class="footer-col">
                    <h4>Marketplace Channels</h4>
                    <div class="delivery-partners">
                        <div class="partner">Website Orders</div>
                        <div class="partner">Partner Stores</div>
                    </div>
                    <p class="partner-note">Grow your reach with searchable storefronts, branch visibility, and delivery-ready listings.</p>
                </div>
            </div>
            
            <!-- Back to Top Button -->
            <button id="backToTopBtn" title="Go to top" data-tooltip="Back to Top"><i class="fas fa-arrow-up"></i></button>

            <!-- Floating Chat Widget -->
            <?php if ($is_customer_user_footer): ?>
            <a href="javascript:void(0);" onclick="toggleChatWidget()" class="floating-chat-btn with-timestamp" id="floatingChatBtn" title="Chat with Support" data-tooltip="Chat Support">
                <i class="fas fa-comments"></i>
                <span class="floating-chat-timestamp" id="floatingChatTimestamp"></span>
                <span class="badge" id="floatingChatBadge" style="display: none;">0</span>
            </a>

            <!-- Chat Window Modal -->
            <div id="chatWidgetModal" class="chat-widget-window" style="display: none;">
                <div class="chat-widget-header">
                    <div class="chat-header-title">
                        <i class="fas fa-headset"></i> Customer Support
                    </div>
                    <button onclick="toggleChatWidget()" class="close-chat-btn"><i class="fas fa-times"></i></button>
                </div>
                <div class="chat-widget-body" id="chatWidgetMessages">
                    <div class="chat-loading">
                        <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
                    </div>
                </div>
                <div class="chat-widget-footer">
                    <form id="chatWidgetForm" onsubmit="event.preventDefault(); sendWidgetMessage();" style="display: flex; gap: 5px; width: 100%;">
                        <input type="text" id="chatWidgetInput" class="chat-input" placeholder="Type a message..." autocomplete="off">
                        <button type="submit" class="chat-send-btn"><i class="fas fa-paper-plane"></i></button>
                    </form>
                </div>
            </div>

            <style>
            .floating-chat-btn {
                position: fixed;
                bottom: 90px;
                right: 30px;
                width: 60px;
                height: 60px;
                background: linear-gradient(135deg, var(--primary-color, #b3261e) 0%, var(--primary-dark, #8f261a) 100%);
                color: white;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 24px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.2);
                z-index: 999;
                transition: transform var(--motion-fast, .22s) var(--motion-ease, cubic-bezier(.22, 1, .36, 1)), box-shadow var(--motion-fast, .22s) var(--motion-ease, cubic-bezier(.22, 1, .36, 1));
                text-decoration: none;
            }

            .floating-chat-btn:hover {
                transform: translateY(-5px);
                box-shadow: 0 8px 25px rgba(179, 38, 30, 0.4);
                color: white;
            }

            .floating-chat-btn .badge {
                position: absolute;
                top: -5px;
                right: -5px;
                background-color: #ff4757;
                color: white;
                border-radius: 50%;
                width: 24px;
                height: 24px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 12px;
                font-weight: bold;
                border: 2px solid white;
            }

            /* Chat Tooltip */
            .floating-chat-btn::after {
                content: attr(data-tooltip);
                position: absolute;
                right: 110%;
                top: 50%;
                transform: translateY(-50%);
                background-color: rgba(0,0,0,0.8);
                color: white;
                padding: 5px 10px;
                border-radius: 4px;
                font-size: 12px;
                white-space: nowrap;
                opacity: 0;
                visibility: hidden;
                transition: all var(--motion-base, .28s) var(--motion-ease, cubic-bezier(.22, 1, .36, 1));
                pointer-events: none;
            }

            .floating-chat-btn:hover::after {
                opacity: 1;
                visibility: visible;
                right: 120%;
            }

            .floating-chat-btn.with-timestamp {
                flex-direction: column;
                height: 70px;
                width: 70px;
                padding: 8px;
            }

            .floating-chat-timestamp {
                font-size: 10px;
                margin-top: 2px;
                font-weight: 600;
                display: block;
            }

            /* Chat Widget Window */
            .chat-widget-window {
                position: fixed;
                bottom: 100px;
                right: 30px;
                width: 350px;
                height: 450px;
                background: white;
                border-radius: 20px;
                box-shadow: 0 5px 25px rgba(0,0,0,0.2);
                display: none;
                flex-direction: column;
                z-index: 10000;
                overflow: hidden;
                border: 1px solid #efddcc;
                animation: slideUp 0.3s ease;
            }
            
            @keyframes slideUp {
                from { opacity: 0; transform: translateY(20px); }
                to { opacity: 1; transform: translateY(0); }
            }

            .chat-widget-header {
                background: var(--primary-color, #b3261e);
                color: white;
                padding: 15px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                font-weight: 600;
            }

            .close-chat-btn {
                background: none;
                border: none;
                color: white;
                cursor: pointer;
                font-size: 1.1rem;
            }

            .chat-widget-body {
                flex: 1;
                overflow-y: auto;
                padding: 15px;
                background: #fff8f1;
                display: flex;
                flex-direction: column;
                gap: 10px;
            }

            .chat-widget-footer {
                padding: 10px;
                background: white;
                border-top: 1px solid #efddcc;
            }

            .chat-input {
                flex: 1;
                padding: 8px 12px;
                border: 1px solid #e8cfbc;
                border-radius: 20px;
                outline: none;
                font-size: 0.9rem;
            }

            .chat-input:focus {
                border-color: var(--primary-color, #b3261e);
                box-shadow: 0 0 0 3px rgba(179, 38, 30, 0.12);
            }

            .chat-send-btn {
                background: var(--primary-color, #b3261e);
                color: white;
                border: none;
                width: 35px;
                height: 35px;
                border-radius: 50%;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: background-color var(--motion-fast, .22s) var(--motion-ease, cubic-bezier(.22, 1, .36, 1));
            }

            .chat-send-btn:hover {
                background: var(--primary-dark, #8f261a);
            }

            /* Message Bubbles */
            .widget-message {
                max-width: 80%;
                padding: 8px 12px;
                border-radius: 12px;
                font-size: 0.9rem;
                word-wrap: break-word;
            }
            
            .widget-message.customer {
                background: var(--primary-color, #b3261e);
                color: white;
                align-self: flex-end;
                border-bottom-right-radius: 2px;
            }
            
            .widget-message.agent, .widget-message.system {
                background: #e9ecef;
                color: #333;
                align-self: flex-start;
                border-bottom-left-radius: 2px;
            }
            
            .widget-time {
                font-size: 0.7rem;
                color: #999;
                margin-top: 2px;
                align-self: flex-end;
            }
            
            .widget-message.agent + .widget-time {
                align-self: flex-start;
            }

            .chat-loading {
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100%;
            }
            
            @keyframes pulse-red {
                0% {
                    box-shadow: 0 0 0 0 rgba(179, 38, 30, 0.7);
                }
                70% {
                    box-shadow: 0 0 0 15px rgba(179, 38, 30, 0);
                }
                100% {
                    box-shadow: 0 0 0 0 rgba(179, 38, 30, 0);
                }
            }
            
            .floating-chat-btn.pulse {
                animation: pulse-red 2s infinite;
            }
            
            .floating-chat-btn.pulse:hover {
                animation: none;
            }
            </style>
            <?php endif; ?>

            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Lechon Delights. All rights reserved.</p>
                <div class="footer-links">
                    <a href="<?php echo $footer_path_prefix; ?>privacy_policy.php">Privacy Policy</a>
                    <a href="<?php echo $footer_path_prefix; ?>terms_of_service.php">Terms of Service</a>
                    <a href="<?php echo $footer_path_prefix; ?>sitemap.php">Sitemap</a>
                </div>
            </div>
        </div>
    </footer>
    
    <style>
        :root {
            --motion-ease: cubic-bezier(.22, 1, .36, 1);
            --motion-fast: .22s;
            --motion-base: .28s;
            --transition-fast: all var(--motion-fast) var(--motion-ease);
            --transition-lift: transform var(--motion-fast) var(--motion-ease), box-shadow var(--motion-fast) var(--motion-ease), border-color var(--motion-fast) var(--motion-ease), background-color var(--motion-fast) var(--motion-ease), color var(--motion-fast) var(--motion-ease);
        }

        .footer {
            background:
                radial-gradient(circle at top right, rgba(239, 107, 46, 0.2), transparent 34%),
                radial-gradient(circle at 18% 0%, rgba(179, 38, 30, 0.15), transparent 28%),
                linear-gradient(180deg, #22140f 0%, #130c09 100%);
            color: #efe3d8;
            margin-top: 70px;
            border-top: 1px solid rgba(239, 107, 46, 0.45);
        }

        .footer .container {
            padding-top: 46px;
            padding-bottom: 24px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
        }

        .footer-col {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(239, 222, 205, 0.24);
            border-radius: 20px;
            padding: 20px 18px 16px;
            backdrop-filter: blur(5px);
        }

        .footer-col h3,
        .footer-col h4 {
            color: #ffffff;
            margin-bottom: 10px;
            letter-spacing: 0.3px;
            line-height: 1.2;
        }

        .footer-col h3 {
            font-size: 1.22rem;
        }

        .footer-col h4 {
            font-size: 1rem;
        }

        .footer-col p,
        .footer-col li,
        .footer-col small {
            color: #dbc9ba;
            line-height: 1.68;
        }

        .footer-col ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-col ul li {
            margin-bottom: 8px;
        }

        .footer-col a {
            color: #f6ece4;
            text-decoration: none;
            transition: color var(--motion-fast) var(--motion-ease), transform var(--motion-fast) var(--motion-ease);
        }

        .footer-col a:hover {
            color: #ffd9bf;
            transform: translateX(3px);
        }

        .social-links {
            display: flex;
            gap: 10px;
            margin-top: 12px;
        }

        .social-links a {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            transition: var(--transition-fast);
        }

        .social-links a:hover {
            background: #b3261e;
            color: #fff;
            transform: translateY(-2px);
        }

        .delivery-partners {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 8px;
        }

        .partner {
            padding: 6px 10px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.16);
            font-size: 0.82rem;
            font-weight: 700;
            color: #fff;
        }

        .partner-note {
            font-size: 0.86rem;
            color: #e4d3c4;
        }

        .footer-bottom {
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid rgba(239, 222, 205, 0.24);
            display: flex;
            justify-content: space-between;
            gap: 14px;
            align-items: center;
            flex-wrap: wrap;
        }

        .footer-bottom p {
            margin: 0;
            color: #decebf;
            font-size: 0.88rem;
        }

        .footer-links {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }

        .footer-links a {
            color: #f0e2d7;
            font-weight: 600;
            font-size: 0.86rem;
            transition: color var(--motion-fast) var(--motion-ease), transform var(--motion-fast) var(--motion-ease);
        }

        .footer-links a:hover {
            color: #ffd9bf;
            transform: translateY(-1px);
        }

        .floating-chat-btn {
            box-shadow: 0 12px 25px rgba(12, 18, 28, 0.25);
            border: 2px solid rgba(255, 255, 255, 0.24);
        }

        .chat-widget-window {
            border: 1px solid #eadede;
            box-shadow: 0 20px 40px rgba(12, 18, 28, 0.28);
        }

        @media (max-width: 1100px) {
            .footer-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 768px) {
            .footer .container {
                padding-top: 32px;
            }

            .footer-grid {
                grid-template-columns: 1fr;
            }

            .footer-col {
                padding: 16px;
            }

            .footer-bottom {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        #backToTopBtn {
            display: none; /* Hidden by default */
            position: fixed; /* Fixed/sticky position */
            bottom: 20px; /* Place the button at the bottom of the page */
            right: 30px; /* Place the button 30px from the right */
            z-index: 99; /* Make sure it does not overlap */
            border: none; /* Remove borders */
            outline: none; /* Remove outline */
            background: linear-gradient(135deg, var(--primary-color, #b3261e), #ef6b2e); /* Set a background color */
            color: white; /* Text color */
            cursor: pointer; /* Add a mouse pointer on hover */
            padding: 15px; /* Some padding */
            border-radius: 50%; /* Rounded corners */
            font-size: 18px; /* Increase font size */
            width: 50px;
            height: 50px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
            transition: var(--transition-lift);
        }

        #backToTopBtn:hover {
            background: linear-gradient(135deg, var(--primary-dark, #8f261a), #cf4b24); /* Add a dark-grey background on hover */
            transform: translateY(-3px); /* Move up slightly on hover */
        }

        /* Back To Top Tooltip */
        #backToTopBtn::after {
            content: attr(data-tooltip);
            position: absolute;
            right: 110%;
            top: 50%;
            transform: translateY(-50%);
            background-color: rgba(0,0,0,0.8);
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            transition: all var(--motion-base) var(--motion-ease);
            pointer-events: none;
        }

        #backToTopBtn:hover::after {
            opacity: 1;
            visibility: visible;
            right: 120%;
        }
    </style>

    <script>
        // Get the button
        let mybutton = document.getElementById("backToTopBtn");

        // When the user scrolls down 20px from the top of the document, show the button
        window.onscroll = function() {scrollFunction()};

        function scrollFunction() {
            if (document.body.scrollTop > 300 || document.documentElement.scrollTop > 300) {
                mybutton.style.display = "block";
            } else {
                mybutton.style.display = "none";
            }
        }

        // When the user clicks on the button, scroll to the top of the document
        mybutton.addEventListener("click", function() {
            window.scrollTo({top: 0, behavior: 'smooth'});
        });
    </script>
    <script src="<?php echo $footer_path_prefix; ?>js/script.js"></script>
    <script src="<?php echo $footer_path_prefix; ?>js/cancellation.js"></script>

    <!-- Chat Widget Script -->
    <?php if ($is_customer_user_footer): ?>
    <script>
    let widgetConversationId = null;
    let widgetPollInterval;
    let isWidgetOpen = false;

    function formatTimeForButton(timestamp) {
        if (!timestamp) return '';
        const date = new Date(timestamp);
        const now = new Date();
        const diff = now - date; // difference in ms

        const diffSeconds = Math.floor(diff / 1000);
        const diffMinutes = Math.floor(diff / 60000);
        const diffHours = Math.floor(diff / 3600000);
        const diffDays = Math.floor(diff / 86400000);

        if (diffSeconds < 60) return 'now';
        if (diffMinutes < 60) return `${diffMinutes}m`;
        if (diffHours < 24) return `${diffHours}h`;
        if (diffDays < 7) return `${diffDays}d`;
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    }

    document.addEventListener('DOMContentLoaded', function() {
        let lastUnreadCount = -1;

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
                osc.frequency.setValueAtTime(880, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(440, ctx.currentTime + 0.1);
                
                gain.gain.setValueAtTime(0.05, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.3);
                
                osc.start();
                osc.stop(ctx.currentTime + 0.3);
            } catch (e) {
                console.error("Audio error", e);
            }
        }

        function updateFloatingBadge() {
            const badge = document.getElementById('floatingChatBadge');
            const timestampEl = document.getElementById('floatingChatTimestamp');
            if (!badge) return;
            
            fetch('api/get_conversations.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.conversations) {
                        let totalUnread = 0;
                        data.conversations.forEach(conv => totalUnread += parseInt(conv.unread_count || 0));
                        
                        if (lastUnreadCount !== -1 && totalUnread > lastUnreadCount) {
                            // Avoid double sound if header is already handling it
                            if (!document.getElementById('chatBadge')) {
                                playNotificationSound();
                            }
                        }
                        lastUnreadCount = totalUnread;
                        
                        badge.textContent = totalUnread > 99 ? '99+' : totalUnread;
                        badge.style.display = totalUnread > 0 ? 'flex' : 'none';
                        
                        const btn = document.getElementById('floatingChatBtn');
                        if (btn) {
                            if (totalUnread > 0) btn.classList.add('pulse');
                            else btn.classList.remove('pulse');
                        }

                        if (timestampEl && data.conversations.length > 0) {
                            const lastConv = data.conversations[0];
                            if (lastConv.last_message_time) {
                                timestampEl.textContent = formatTimeForButton(lastConv.last_message_time);
                            } else {
                                timestampEl.textContent = '';
                            }
                        } else if (timestampEl) {
                            timestampEl.textContent = '';
                        }
                    }
                })
                .catch(err => console.error('Chat badge error:', err));
        }
        updateFloatingBadge();
        setInterval(updateFloatingBadge, 10000);
    });

    function toggleChatWidget() {
        const modal = document.getElementById('chatWidgetModal');
        if (modal.style.display === 'none') {
            modal.style.display = 'flex';
            isWidgetOpen = true;
            initChatWidget();
        } else {
            modal.style.display = 'none';
            isWidgetOpen = false;
            if (widgetPollInterval) clearInterval(widgetPollInterval);
        }
    }

    async function initChatWidget() {
        if (!widgetConversationId) {
            try {
                const response = await fetch('api/create_conversation.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ subject: 'Support Request' })
                });
                const data = await response.json();
                if (data.success) {
                    widgetConversationId = data.conversation.id;
                    loadWidgetMessages();
                    widgetPollInterval = setInterval(loadWidgetMessages, 3000);
                }
            } catch (error) {
                console.error('Error initializing chat:', error);
            }
        } else {
            loadWidgetMessages();
            widgetPollInterval = setInterval(loadWidgetMessages, 3000);
        }
    }

    async function loadWidgetMessages() {
        if (!widgetConversationId) return;
        try {
            const response = await fetch(`api/get_messages.php?conversation_id=${widgetConversationId}&limit=50`);
            const data = await response.json();
            if (data.success) {
                renderWidgetMessages(data.messages);
            }
        } catch (error) {
            console.error('Error loading messages:', error);
        }
    }

    function renderWidgetMessages(messages) {
        const container = document.getElementById('chatWidgetMessages');
        
        // Simple check to avoid full re-render if count matches (optional optimization)
        // For now, we'll just rebuild to be safe and simple
        container.innerHTML = '';

        if (messages.length === 0) {
            container.innerHTML = '<div class="text-center text-muted p-3" style="font-size: 0.9rem;">Start a conversation with our support team!</div>';
            return;
        }

        messages.forEach(msg => {
            const msgDiv = document.createElement('div');
            msgDiv.className = `widget-message ${msg.sender_type}`;
            msgDiv.textContent = msg.message_text;
            
            container.appendChild(msgDiv);

            // Optional: Time
            // const timeDiv = document.createElement('div');
            // timeDiv.className = 'widget-time';
            // timeDiv.textContent = new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            // container.appendChild(timeDiv);
        });

        container.scrollTop = container.scrollHeight;
    }

    async function sendWidgetMessage() {
        const input = document.getElementById('chatWidgetInput');
        const message = input.value.trim();
        if (!message || !widgetConversationId) return;

        input.value = ''; // Clear input immediately
        
        try {
            await fetch('api/send_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ conversation_id: widgetConversationId, message: message })
            });
            loadWidgetMessages(); // Refresh immediately
        } catch (error) {
            console.error('Error sending message:', error);
        }
    }
    </script>
    <?php endif; ?>
</body>
</html>
