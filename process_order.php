<?php
session_start();
require_once 'includes/config.php';
require_once 'paymongo_integration.php';
require_once 'email_service.php';

// Check if cart is empty
if (empty($_SESSION['cart'])) {
    header('Location: menu.php');
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate required fields
    $required_fields = ['full_name', 'email', 'phone', 'payment_method', 'delivery_date', 'delivery_time', 'delivery_option', 'payment_type'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            die("Error: Missing required field: $field");
        }
    }
    
    // Get form data
    $user_id = $_SESSION['user_id'];
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $delivery_date = mysqli_real_escape_string($conn, $_POST['delivery_date']);
    $delivery_time = mysqli_real_escape_string($conn, $_POST['delivery_time']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $payment_type = mysqli_real_escape_string($conn, $_POST['payment_type']);
    $delivery_option = mysqli_real_escape_string($conn, $_POST['delivery_option']);
    $order_notes = isset($_POST['order_notes']) ? mysqli_real_escape_string($conn, $_POST['order_notes']) : '';
    $total_amount = floatval($_POST['total_amount'] ?? 0);
    $downpayment_amount = floatval($_POST['downpayment_amount'] ?? 0);
    $calculated_delivery_fee = isset($_POST['calculated_delivery_fee']) ? floatval($_POST['calculated_delivery_fee']) : 0;
    $distance_km = isset($_POST['distance_km']) ? floatval($_POST['distance_km']) : 0;
    
    // Handle delivery/pickup specific data
    if ($delivery_option === 'delivery') {
        $delivery_address = isset($_POST['delivery_address']) ? mysqli_real_escape_string($conn, $_POST['delivery_address']) : '';
        $delivery_instructions = isset($_POST['delivery_instructions']) ? mysqli_real_escape_string($conn, $_POST['delivery_instructions']) : '';
        $latitude = isset($_POST['latitude']) ? floatval($_POST['latitude']) : NULL;
        $longitude = isset($_POST['longitude']) ? floatval($_POST['longitude']) : NULL;
        $delivery_location = isset($_POST['delivery_location']) ? mysqli_real_escape_string($conn, $_POST['delivery_location']) : 'metro_manila';
        $pickup_location = NULL;
        
        // Validate delivery address
        if (empty($delivery_address)) {
            die("Error: Delivery address is required for delivery option");
        }
    } else {
        // Pickup option
        $pickup_location = isset($_POST['pickup_location']) ? intval($_POST['pickup_location']) : 1;
        $delivery_location = NULL;
        $latitude = NULL;
        $longitude = NULL;
        $delivery_instructions = '';
        
        // Get store address for pickup
        $store_query = "SELECT store_name, address FROM store_locations WHERE store_id = ?";
        $store_stmt = mysqli_prepare($conn, $store_query);
        mysqli_stmt_bind_param($store_stmt, "i", $pickup_location);
        mysqli_stmt_execute($store_stmt);
        $store_result = mysqli_stmt_get_result($store_stmt);
        $store = mysqli_fetch_assoc($store_result);
        mysqli_stmt_close($store_stmt);
        
        $delivery_address = $store['store_name'] . ', ' . $store['address'];
    }
    
    // Calculate order totals
    $subtotal = 0;
    foreach ($_SESSION['cart'] as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    
    // Get delivery fee
    $delivery_fee = 0;
    if ($delivery_option === 'delivery') {
        if ($calculated_delivery_fee > 0) {
            $delivery_fee = $calculated_delivery_fee;
            if ($distance_km > 0) {
                $order_notes .= ($order_notes ? "\n" : "") . "Delivery Distance: " . $distance_km . " km";
            }
        } else {
            $delivery_location = $_POST['delivery_location'] ?? 'metro_manila';
            if (isset($_SESSION['delivery_fees'][$delivery_location])) {
                $delivery_fee = $_SESSION['delivery_fees'][$delivery_location]['fee'];
            }
        }
    }
    
    $vat_rate = 0.12;
    $vat_amount = round($subtotal * $vat_rate, 2);
    $total_amount = $subtotal + $vat_amount + $delivery_fee;
    
    // Calculate payment amounts
    if ($payment_type === 'downpayment') {
        $downpayment_amount = $total_amount * 0.30;
        $remaining_balance = $total_amount - $downpayment_amount;
        $payment_status = 'partial';
    } else {
        $downpayment_amount = 0;
        $remaining_balance = 0;
        $payment_status = 'pending'; // Will be updated after payment
    }
    
    // Generate order number
    $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(uniqid());
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Set status variable
        $status = 'pending';
        
        // Debug: Check what data we have
        error_log("Creating order with data:");
        error_log("User ID: " . $user_id);
        error_log("Order Number: " . $order_number);
        error_log("Full Name: " . $full_name);
        error_log("Email: " . $email);
        error_log("Phone: " . $phone);
        error_log("Delivery Address: " . $delivery_address);
        error_log("Delivery Date: " . $delivery_date);
        error_log("Delivery Time: " . $delivery_time);
        error_log("Payment Method: " . $payment_method);
        error_log("Delivery Option: " . $delivery_option);
        error_log("Pickup Location: " . ($pickup_location ?? 'NULL'));
        error_log("Delivery Location: " . ($delivery_location ?? 'NULL'));
        error_log("Subtotal: " . $subtotal);
        error_log("VAT Amount: " . $vat_amount);
        error_log("Delivery Fee: " . $delivery_fee);
        error_log("Total Amount: " . $total_amount);
        error_log("Order Notes: " . $order_notes);
        error_log("Latitude: " . ($latitude ?? 'NULL'));
        error_log("Longitude: " . ($longitude ?? 'NULL'));
        error_log("Delivery Instructions: " . $delivery_instructions);
        error_log("Payment Status: " . $payment_status);
        error_log("Downpayment Amount: " . $downpayment_amount);
        error_log("Remaining Balance: " . $remaining_balance);
        error_log("Status: " . $status);
        
        // Check if columns exist in database
        $check_columns = "SHOW COLUMNS FROM orders";
        $columns_result = mysqli_query($conn, $check_columns);
        $columns = [];
        while ($row = mysqli_fetch_assoc($columns_result)) {
            $columns[] = $row['Field'];
        }
        
        // Insert order based on actual database structure
        if (in_array('delivery_option', $columns) && 
            in_array('pickup_location', $columns) && 
            in_array('delivery_location', $columns)) {
            // Database has new columns
            $query = "INSERT INTO orders (
                order_number, user_id, customer_name, customer_email, customer_phone, 
                delivery_address, delivery_date, delivery_time, payment_method,
                delivery_option, pickup_location, delivery_location,
                subtotal, delivery_fee, total_amount, special_instructions,
                status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = mysqli_prepare($conn, $query);
            
            if (!$stmt) {
                throw new Exception("Prepare failed: " . mysqli_error($conn));
            }
            
            // Handle NULL values properly
            $pickup_location_param = $pickup_location ?? NULL;
            $delivery_location_param = $delivery_location ?? NULL;
            
            mysqli_stmt_bind_param($stmt, "sissssssssiisddss", 
                $order_number,          // s
                $user_id,               // i
                $full_name,             // s
                $email,                 // s
                $phone,                 // s
                $delivery_address,      // s
                $delivery_date,         // s
                $delivery_time,         // s
                $payment_method,        // s
                $delivery_option,       // s
                $pickup_location_param, // i (could be NULL)
                $delivery_location_param, // s (could be NULL)
                $subtotal,              // d
                $delivery_fee,          // d
                $total_amount,          // d
                $order_notes,           // s
                $status                 // s - must be a variable, not literal
            );
        } else {
            // Database has old structure
            $query = "INSERT INTO orders (
                order_number, user_id, customer_name, customer_email, customer_phone, 
                delivery_address, delivery_date, delivery_time, payment_method,
                subtotal, delivery_fee, total_amount, special_instructions,
                status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = mysqli_prepare($conn, $query);
            
            if (!$stmt) {
                throw new Exception("Prepare failed: " . mysqli_error($conn));
            }
            
            mysqli_stmt_bind_param($stmt, "sisssssssdddss", 
                $order_number,          // s
                $user_id,               // i
                $full_name,             // s
                $email,                 // s
                $phone,                 // s
                $delivery_address,      // s
                $delivery_date,         // s
                $delivery_time,         // s
                $payment_method,        // s
                $subtotal,              // d
                $delivery_fee,          // d
                $total_amount,          // d
                $order_notes,           // s
                $status                 // s - must be a variable, not literal
            );
        }
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to create order: " . mysqli_stmt_error($stmt));
        }
        
        $order_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
        
        // Insert order items
        foreach ($_SESSION['cart'] as $item) {
            $product_id = $item['product_id'] ?? '';
            $product_name = $item['name'] ?? '';
            $price = floatval($item['price'] ?? 0);
            $quantity = intval($item['quantity'] ?? 0);
            $size = isset($item['size']) ? $item['size'] : 'Regular';
            
            if (empty($product_id)) {
                $product_id = 'unknown-' . uniqid();
            }
            
            $query = "INSERT INTO order_items (order_id, product_id, product_name, price, quantity, size, addons, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            
            if (!$stmt) {
                throw new Exception("Prepare failed for order items: " . mysqli_error($conn));
            }
            
            $addons_json = !empty($item['addons']) ? json_encode($item['addons']) : '[]';
            $item_total = $price * $quantity;
            
            mysqli_stmt_bind_param($stmt, "issdissd", 
                $order_id, $product_id, $product_name, $price, $quantity, $size, $addons_json, $item_total
            );
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to add order item: " . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
        }
        
        // Check if payments table exists and insert payment record
        $check_payments = mysqli_query($conn, "SHOW TABLES LIKE 'payments'");
        if (mysqli_num_rows($check_payments) > 0) {
            // Insert initial payment record
            $payment_amount = ($payment_type === 'downpayment') ? $downpayment_amount : $total_amount;
            $payment_record = "INSERT INTO payments (order_id, payment_type, amount, payment_method, status) VALUES (?, ?, ?, ?, 'pending')";
            $payment_stmt = mysqli_prepare($conn, $payment_record);
            mysqli_stmt_bind_param($payment_stmt, "isds", $order_id, $payment_type, $payment_amount, $payment_method);
            mysqli_stmt_execute($payment_stmt);
            $payment_id = mysqli_insert_id($conn);
            mysqli_stmt_close($payment_stmt);
            
            // Update order with payment information if columns exist
            if (in_array('payment_status', $columns) && 
                in_array('downpayment_amount', $columns) && 
                in_array('remaining_balance', $columns)) {
                $update_payment_query = "UPDATE orders SET 
                    payment_status = ?,
                    downpayment_amount = ?,
                    remaining_balance = ?
                    WHERE id = ?";
                $update_stmt = mysqli_prepare($conn, $update_payment_query);
                mysqli_stmt_bind_param($update_stmt, "sddi", 
                    $payment_status, 
                    $downpayment_amount, 
                    $remaining_balance,
                    $order_id
                );
                mysqli_stmt_execute($update_stmt);
                mysqli_stmt_close($update_stmt);
            }
        }
        
        // Commit transaction
        mysqli_commit($conn);
        
        // All payments go through PayMongo
        $payment_amount = ($payment_type === 'downpayment') ? $downpayment_amount : $total_amount;

        // Initialize PayMongo
        $paymongo = new PayMongoIntegration(
            'sk_test_YOUR_PAYMONGO_SECRET_KEY',
            'pk_test_YOUR_PAYMONGO_PUBLIC_KEY'
        );

        // Prepare checkout session data
        $checkoutData = [
            'amount' => $payment_amount,
            'description' => 'Order #' . $order_number . ' - Lechon Delights',
            'order_id' => $order_id,
            'customer_name' => $full_name,
            'customer_email' => $email,
            'customer_phone' => $phone,
            'success_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/lechonsystem/payment_success.php?order_id=' . $order_id,
            'cancel_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/lechonsystem/payment_cancel.php?order_id=' . $order_id,
            'payment_method' => $payment_method
        ];

        $result = $paymongo->createCheckoutSession($checkoutData);

        if ($result['success']) {
            // Save checkout session ID to database
            $query = "UPDATE payments SET checkout_session_id = ? WHERE order_id = ? ORDER BY created_at DESC LIMIT 1";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "si", $result['session_id'], $order_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // Send order confirmation email
            try {
                $emailService = new EmailService($conn);
                $emailService->sendOrderConfirmation($order_id);
            } catch (Exception $e) {
                error_log("Email sending error: " . $e->getMessage());
            }

            // Redirect to PayMongo checkout
            header('Location: ' . $result['checkout_url']);
            exit;
        } else {
            // Handle error
            $errorMessage = $result['error'] ?? 'Unknown error occurred';
            error_log("PayMongo checkout creation failed: " . $errorMessage);
            
            // Show error with SweetAlert2
            echo '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>';
            echo '<script>
                Swal.fire({
                    title: "Payment Error",
                    text: "Could not create payment session: ' . addslashes($errorMessage) . '",
                    icon: "error",
                    confirmButtonText: "Go Back"
                }).then(() => {
                    window.location.href = "checkout.php";
                });
            </script>';
            exit;
        }
        
    } catch (Exception $e) {
        // Rollback transaction
        if (isset($conn) && mysqli_ping($conn)) {
            mysqli_rollback($conn);
        }
        
        error_log("Order processing error: " . $e->getMessage());
        
        // Show error with SweetAlert2
        echo '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>';
        echo '<script>
            Swal.fire({
                title: "Order Error",
                text: "There was an error processing your order: ' . addslashes($e->getMessage()) . '",
                icon: "error",
                confirmButtonText: "Go Back"
            }).then(() => {
                window.location.href = "checkout.php";
            });
        </script>';
        exit;
    }
} else {
    header('Location: checkout.php');
    exit;
}
?>
