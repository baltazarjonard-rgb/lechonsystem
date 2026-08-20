<?php
session_start();
require_once 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check if order_id is provided
if (!isset($_GET['order_id'])) {
    header('Location: my_orders.php');
    exit;
}

$order_id = $_GET['order_id'];
$user_id = $_SESSION['user_id'];

// Get order details
$query = "
    SELECT 
        o.*,
        u.email as user_email,
        u.full_name as user_name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ? AND o.user_id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Order not found or you don't have permission to view this order.");
}

$order = $result->fetch_assoc();

$vat_rate = 0.12;
$computed_vat = round(floatval($order['subtotal']) * $vat_rate, 2);
$computed_total_with_vat = floatval($order['subtotal']) + floatval($order['delivery_fee']) + $computed_vat;
$vat_amount = (abs(floatval($order['total_amount']) - $computed_total_with_vat) < 0.02) ? $computed_vat : 0.00;

// Get order items
$items_query = "SELECT * FROM order_items WHERE order_id = ? ORDER BY product_name";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
$items = $items_result->fetch_all(MYSQLI_ASSOC);
?>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
            padding: 20px;
        }
        
        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .receipt-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #c62828;
        }
        
        .receipt-header h1 {
            color: #c62828;
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .receipt-header .tagline {
            color: #666;
            font-size: 14px;
        }
        
        .company-info {
            text-align: center;
            margin-bottom: 30px;
            color: #555;
            font-size: 13px;
            line-height: 1.4;
        }
        
        .receipt-details {
            margin-bottom: 30px;
        }
        
        .receipt-details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .detail-group h3 {
            color: #c62828;
            font-size: 16px;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .detail-item {
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
        }
        
        .detail-label {
            font-weight: 500;
            color: #555;
        }
        
        .detail-value {
            font-weight: 600;
            color: #333;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        
        .items-table th {
            background-color: #c62828;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 500;
        }
        
        .items-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        
        .items-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .item-name {
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .item-details {
            font-size: 12px;
            color: #666;
        }
        
        .text-right {
            text-align: right;
        }
        
        .total-section {
            border-top: 2px solid #c62828;
            padding-top: 20px;
            margin-top: 20px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .grand-total {
            font-size: 20px;
            font-weight: 700;
            color: #c62828;
            margin-top: 10px;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending { background-color: #fff3cd; color: #856404; }
        .status-confirmed { background-color: #cce5ff; color: #004085; }
        .status-preparing { background-color: #d1ecf1; color: #0c5460; }
        .status-delivered { background-color: #d4edda; color: #155724; }
        .status-cancelled { background-color: #f8d7da; color: #721c24; }
        
        .footer-note {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px dashed #ddd;
            text-align: center;
            color: #666;
            font-size: 13px;
        }
        
        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #c62828;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            transition: background 0.3s;
        }
        
        .print-btn:hover {
            background: #a71c1c;
        }
        
        @media print {
            .print-btn {
                display: none;
            }
            
            body {
                padding: 0;
                background: white;
            }
            
            .receipt-container {
                box-shadow: none;
                padding: 20px;
            }
        }
        
        @media (max-width: 768px) {
            .receipt-container {
                padding: 20px;
            }
            
            .receipt-details-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

<?php include 'includes/header.php'; ?>

<body>
    <button class="print-btn" onclick="window.print()">
        <i class="fas fa-print"></i> Print Receipt
    </button>
    
    <div class="receipt-container">
        <div class="receipt-header">
            <h1>Lechon Delights</h1>
            <p class="tagline">Crispy. Juicy. Delicious.</p>
        </div>
        
        <div class="company-info">
            <p>123 Ayala Avenue, Makati, Metro Manila</p>
            <p>Phone: (02) 1234-5678 | Email: info@lechondelights.com</p>
            <p>Business Hours: 8:00 AM - 10:00 PM Daily</p>
        </div>
        
        <div class="receipt-details">
            <div class="receipt-details-grid">
                <div class="detail-group">
                    <h3>Order Information</h3>
                    <div class="detail-item">
                        <span class="detail-label">Order Number:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Order Date:</span>
                        <span class="detail-value"><?php echo date('F j, Y, g:i A', strtotime($order['created_at'])); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Status:</span>
                        <span class="detail-value">
                            <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </span>
                    </div>
                </div>
                
                <div class="detail-group">
                    <h3>Customer Information</h3>
                    <div class="detail-item">
                        <span class="detail-label">Customer:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['customer_email']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Phone:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['customer_phone']); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="receipt-details-grid">
                <div class="detail-group">
                    <h3>Delivery Information</h3>
                    <div class="detail-item">
                        <span class="detail-label">Delivery Date:</span>
                        <span class="detail-value"><?php echo date('F j, Y', strtotime($order['delivery_date'])); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Delivery Time:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['delivery_time']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Address:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['delivery_address']); ?></span>
                    </div>
                </div>
                
                <div class="detail-group">
                    <h3>Payment Information</h3>
                    <div class="detail-item">
                        <span class="detail-label">Payment Method:</span>
                        <span class="detail-value"><?php echo ucfirst($order['payment_method']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Transaction ID:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($order['special_instructions'])): ?>
            <div class="detail-group">
                <h3>Special Instructions</h3>
                <p><?php echo htmlspecialchars($order['special_instructions']); ?></p>
            </div>
            <?php endif; ?>
        </div>
        
        <table class="items-table">
            <thead>
                <tr>
                    <th>Item Description</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <div class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                        <?php if ($item['size'] || $item['addons']): ?>
                        <div class="item-details">
                            <?php if ($item['size']): ?>
                                <div>Size: <?php echo htmlspecialchars($item['size']); ?></div>
                            <?php endif; ?>
                            <?php if ($item['addons']): ?>
                                <div>Add-ons: <?php echo htmlspecialchars($item['addons']); ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td>₱<?php echo number_format($item['price'], 2); ?></td>
                    <td class="text-right">₱<?php echo number_format($item['total'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="total-section">
            <div class="total-row">
                <span>Subtotal:</span>
                <span>₱<?php echo number_format($order['subtotal'], 2); ?></span>
            </div>
            
            <?php if ($order['delivery_fee'] > 0): ?>
            <div class="total-row">
                <span>Delivery Fee:</span>
                <span>₱<?php echo number_format($order['delivery_fee'], 2); ?></span>
            </div>
            <?php endif; ?>

            <div class="total-row">
                <span>VAT (12%):</span>
                <span>PHP <?php echo number_format($vat_amount, 2); ?></span>
            </div>

            <div class="total-row grand-total">
                <span>Total Amount:</span>
                <span>₱<?php echo number_format($order['total_amount'], 2); ?></span>
            </div>
        </div>
        
        <div class="footer-note">
            <p>Thank you for choosing Lechon Delights!</p>
            <p>For inquiries, please contact us at (02) 1234-5678 or email orders@lechondelights.com</p>
            <p>This is a computer-generated receipt and does not require a signature.</p>
            <p>Receipt Generated: <?php echo date('F j, Y, g:i A'); ?></p>
        </div>
    </div>
    
    <!-- Font Awesome for icons -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    <script>
        // Auto-print option (uncomment if needed)
        // window.onload = function() {
        //     window.print();
        // };
        
        // Add print button functionality
        document.querySelector('.print-btn').innerHTML = '<i class="fas fa-print"></i> Print Receipt';
        
        // Add page break for printing
        const style = document.createElement('style');
        style.textContent = `
            @media print {
                @page {
                    size: A4;
                    margin: 20mm;
                }
                body {
                    font-size: 12pt;
                }
            }
        `;
        document.head.appendChild(style);
    </script>

<?php include 'includes/footer.php'; ?>

