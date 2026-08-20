<?php
session_start();
require_once 'includes/config.php';

// Check if user is logged in BEFORE including header
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_to'] = 'checkout.php';
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    header('Location: menu.php');
    exit;
}

// NOW include header after all redirects are done
$current_page = 'checkout';
$page_title = "Checkout | Lechon Delights";
include 'includes/header.php';

// Get user information
$user_id = $_SESSION['user_id'];
$query = "SELECT full_name, email, phone, address FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Get store locations and delivery fees from session (set in menu.php)
$stores = $_SESSION['store_locations'] ?? [];
$delivery_fees = $_SESSION['delivery_fees'] ?? [];

// Default delivery option
if (!isset($_SESSION['delivery_option'])) {
    $_SESSION['delivery_option'] = 'pickup';
    $_SESSION['pickup_location'] = 1; // Default to first store
}

// Calculate order totals
$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

// Default settings for distance-based pricing
$base_delivery_fee = 50; // PHP 50 base fee
$per_km_rate = 15;       // PHP 15 per km
$preparation_time_minutes = 20; // Fixed time for order prep
$average_speed_kmh = 25; // Average speed in km/h for delivery

// Get delivery fee
$delivery_fee = 0;
$delivery_details = '';
$selected_store = null;

if ($_SESSION['delivery_option'] === 'pickup') {
    $pickup_location = $_SESSION['pickup_location'] ?? 1;
    foreach ($stores as $store) {
        if ($store['id'] == $pickup_location) {
            $selected_store = $store;
            break;
        }
    }
    $delivery_details = "Pickup from: " . ($selected_store['name'] ?? ($selected_store['store_name'] ?? 'Main Store'));
} else {
    $delivery_location = $_SESSION['delivery_location'] ?? 'metro_manila';
    
    if (isset($delivery_fees[$delivery_location])) {
        $delivery_fee = $delivery_fees[$delivery_location]['fee'];
        $delivery_details = "Delivery to: " . $delivery_fees[$delivery_location]['name'] . 
                           " (₱" . number_format($delivery_fee, 2) . ")";
    }
}

$vat_rate = 0.12;
$vat_amount = round($subtotal * $vat_rate, 2);
$total = $subtotal + $vat_amount + $delivery_fee;

// Calculate downpayment (30%)
$downpayment = $total * 0.30;
$remaining = $total - $downpayment;
?>

<section class="page-header">
    <div class="container">
        <h1>Checkout</h1>
        <p>You're almost there! Review your order details, choose your payment method, and finalize your purchase to enjoy your LeChong meal.</p>
    </div>
</section>

<section class="checkout-section">
    <div class="container">
        <div class="checkout-grid">
            <!-- Order Summary -->
            <div class="checkout-summary">
                <h3>Order Summary</h3>
                <div class="summary-items">
                    <?php foreach ($_SESSION['cart'] as $item): ?>
                    <div class="summary-item">
                        <div class="item-info">
                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                            <?php if (isset($item['size']) && $item['size'] != 'Regular'): ?>
                            <p>Size: <?php echo htmlspecialchars($item['size']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($item['addons'])): ?>
                            <p>Add-ons: <?php echo htmlspecialchars(implode(', ', $item['addons'])); ?></p>
                            <?php endif; ?>
                            <p>Quantity: <?php echo $item['quantity']; ?></p>
                        </div>
                        <div class="item-price">
                            ₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="summary-totals">
                    <div class="total-row">
                        <span>Subtotal</span>
                        <span id="summarySubtotal">₱<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    <div class="total-row">
                        <span>Delivery Fee</span>
                        <span id="summaryDeliveryFee">₱<?php echo number_format($delivery_fee, 2); ?></span>
                    </div>
                    <div class="total-row">
                        <span>VAT (12%)</span>
                        <span id="summaryVat">PHP <?php echo number_format($vat_amount, 2); ?></span>
                    </div>
                    <div class="total-row grand-total">
                        <span>Total Amount</span>
                        <span id="summaryTotal">₱<?php echo number_format($total, 2); ?></span>
                    </div>
                    
                    <!-- Payment Breakdown -->
                    <div class="payment-breakdown">
                        <div class="breakdown-row">
                            <span>Downpayment (30%):</span>
                            <span class="downpayment-amount">₱<?php echo number_format($downpayment, 2); ?></span>
                        </div>
                        <div class="breakdown-row">
                            <span>Remaining Balance:</span>
                            <span class="remaining-amount">₱<?php echo number_format($remaining, 2); ?></span>
                        </div>
                        <div class="breakdown-row">
                            <span>Full Payment:</span>
                            <span class="full-amount">₱<?php echo number_format($total, 2); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="delivery-info">
                    <h4>Delivery Information</h4>
                    <p id="summaryDeliveryDetails"><?php echo htmlspecialchars($delivery_details); ?></p>
                    <p id="summaryDeliveryTime" style="font-weight: bold; color: #28a745; margin-top: 5px;">
                        <!-- ETA will be populated by JS -->
                    </p>
                    <?php if ($selected_store): ?>
                        <p><small><?php echo htmlspecialchars($selected_store['address']); ?></small></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Checkout Form -->
            <div class="checkout-form">
                <h3>Complete Your Order</h3>
                
                <!-- Delivery Option Form -->
                <div class="delivery-option-form" id="deliveryOptionForm">
                    <div class="form-group">
                            <h4>Choose Delivery Method</h4>
                            <div class="delivery-options">
                                <label class="delivery-option">
                                    <input type="radio" name="delivery_option" value="pickup" 
                                           <?php echo ($_SESSION['delivery_option'] === 'pickup') ? 'checked' : ''; ?>>
                                    <span>Pickup from Store</span>
                                </label>
                                <label class="delivery-option">
                                    <input type="radio" name="delivery_option" value="delivery" 
                                           <?php echo ($_SESSION['delivery_option'] === 'delivery') ? 'checked' : ''; ?>>
                                    <span>Home Delivery</span>
                                </label>
                            </div>
                    </div>
                        <!-- Pickup Location -->
                        <div class="form-group pickup-location" id="pickupLocation" 
                             style="<?php echo ($_SESSION['delivery_option'] === 'pickup') ? '' : 'display: none;'; ?>">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                <label for="pickup_location" style="margin-bottom:0;">Select Store for Pickup</label>
                                <button type="button" id="findNearestStoreBtn" class="btn-secondary" style="padding: 6px 12px; font-size: 0.85rem; background:#fff; color:#c62828; border:1px solid #c62828;">
                                    <i class="fas fa-location-arrow"></i> Find Nearest
                                </button>
                            </div>
                            <select id="pickup_location" name="pickup_location" class="store-select">
                                <?php foreach ($stores as $store): ?>
                                <option value="<?php echo $store['id']; ?>" 
                                        <?php echo ($store['id'] == ($_SESSION['pickup_location'] ?? 1)) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($store['name'] ?? ($store['store_name'] ?? 'Store')); ?> - 
                                    <?php echo htmlspecialchars($store['city']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="store-info" id="storeInfo">
                                <?php if ($selected_store): ?>
                                <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($selected_store['address']); ?></p>
                                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($selected_store['phone']); ?></p>
                                <p><i class="fas fa-clock"></i> <?php echo htmlspecialchars($selected_store['hours'] ?? ($selected_store['opening_hours'] ?? '')); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Delivery Location -->
                        <div class="form-group delivery-location" id="deliveryLocation"
                             style="<?php echo ($_SESSION['delivery_option'] === 'delivery') ? '' : 'display: none;'; ?>">
                            <label>Delivery Fee Calculation</label>
                            <div class="delivery-fee-info-box">
                                <p><i class="fas fa-info-circle"></i> The delivery fee is calculated automatically based on the distance from the nearest store to your pinned location.</p>
                                <p><strong>Base Fee:</strong> ₱<?php echo number_format($base_delivery_fee, 2); ?> + 
                                   <strong>Rate:</strong> ₱<?php echo number_format($per_km_rate, 2); ?> / km
                                </p>
                            </div>
                        </div>
                </div>
                
                <!-- Main Checkout Form -->
                <form id="checkoutForm" action="process_order.php" method="POST">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" 
                               value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                               required pattern="[0-9]{11}" 
                               title="11-digit Philippine phone number">
                    </div>
                    
                    <div id="deliveryAddressSection" style="<?php echo ($_SESSION['delivery_option'] === 'delivery') ? '' : 'display: none;'; ?>">
                        <div class="form-group">
                            <label for="street_address">Street Address *</label>
                            <input type="text" id="street_address"
                                   placeholder="House no., Street name, Building"
                                   value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                        </div>

                        <div class="form-row address-fields-row">
                            <div class="form-group">
                                <label for="checkout_region">Region *</label>
                                <select id="checkout_region">
                                    <option value="">-- Select Region --</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="checkout_province">Province</label>
                                <select id="checkout_province">
                                    <option value="">-- Select Province --</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row address-fields-row">
                            <div class="form-group">
                                <label for="checkout_city">City / Municipality *</label>
                                <select id="checkout_city">
                                    <option value="">-- Select City/Municipality --</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="checkout_barangay">Barangay *</label>
                                <select id="checkout_barangay">
                                    <option value="">-- Select Barangay --</option>
                                </select>
                            </div>
                        </div>

                        <input type="hidden" id="delivery_address" name="delivery_address" value="">
                        <input type="hidden" id="delivery_region_name" name="delivery_region_name" value="">
                        <input type="hidden" id="delivery_region_code" name="delivery_region_code" value="">
                        <input type="hidden" id="delivery_province_name" name="delivery_province_name" value="">
                        <input type="hidden" id="delivery_province_code" name="delivery_province_code" value="">
                        <input type="hidden" id="delivery_city_name" name="delivery_city_name" value="">
                        <input type="hidden" id="delivery_city_code" name="delivery_city_code" value="">
                        <input type="hidden" id="delivery_barangay_name" name="delivery_barangay_name" value="">
                        <input type="hidden" id="delivery_barangay_code" name="delivery_barangay_code" value="">
                    
                    <!-- Google Maps Integration -->
                    <div class="form-group">
                        <label for="address_search">Search Address on Map (Optional)</label>
                        <div class="address-search-container">
                            <input type="text" id="address_search" 
                                   placeholder="Type your address to search on map" 
                                   class="address-search">
                            <button type="button" id="searchAddress" class="btn-search">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <button type="button" id="useMyLocation" class="btn-location" title="Use Current Location">
                                <i class="fas fa-crosshairs"></i>
                            </button>
                        </div>
                        <div id="map" style="height: 300px; margin-top: 10px; border-radius: 8px;"></div>
                        <input type="hidden" id="latitude" name="latitude">
                        <input type="hidden" id="longitude" name="longitude">
                        <input type="hidden" id="distance_km" name="distance_km">
                        <input type="hidden" id="calculated_delivery_fee" name="calculated_delivery_fee">
                        <p class="help-text">
                            <i class="fas fa-info-circle"></i> 
                            Pinpoint your location on the map for accurate delivery
                        </p>
                    </div>

                        <div class="form-group">
                        <label for="delivery_instructions">Delivery Instructions (Optional)</label>
                        <textarea id="delivery_instructions" name="delivery_instructions" rows="2" 
                                  placeholder="e.g., Leave at guard house, Call before delivery, etc."></textarea>
                    </div>
                    </div>
                    
                    <!-- Delivery Date & Time (Auto-set to Today/ASAP) -->
                    <input type="hidden" name="delivery_date" value="<?php echo date('Y-m-d'); ?>">
                    <input type="hidden" name="delivery_time" value="ASAP">
                    
                    <div class="form-group">
                        <label for="order_notes">Order Notes (Optional)</label>
                        <textarea id="order_notes" name="order_notes" rows="2" 
                                  placeholder="Special instructions for your order"></textarea>
                    </div>
                    
                    <!-- Payment Type Selection -->
                    <div class="payment-type-section">
                        <h4>Payment Option</h4>
                        <div class="payment-type-options">
                            <label class="payment-type-option">
                                <input type="radio" name="payment_type" value="full" checked>
                                <div class="option-content">
                                    <span class="option-title">Full Payment</span>
                                    <span class="option-amount">₱<?php echo number_format($total, 2); ?></span>
                                    <small>Pay the complete amount now</small>
                                </div>
                            </label>
                            <label class="payment-type-option">
                                <input type="radio" name="payment_type" value="downpayment">
                                <div class="option-content">
                                    <span class="option-title">30% Downpayment</span>
                                    <span class="option-amount">₱<?php echo number_format($downpayment, 2); ?></span>
                                    <small>Pay 30% now, balance on delivery (₱<?php echo number_format($remaining, 2); ?>)</small>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Payment Info Section -->
                    <div class="payment-info-section">
                        <h4>Payment Information</h4>
                        <div class="payment-info-box">
                            <p><strong>Amount to Pay:</strong></p>
                            <p class="payment-amount" id="paymentAmount">₱<?php echo number_format($total, 2); ?></p>
                            <p class="payment-note"><i class="fas fa-info-circle"></i> You will be redirected to PayMongo to complete the payment securely.</p>
                        </div>
                    </div>
                    
                    <input type="hidden" name="payment_method" value="paymongo">
                    
                    <div class="terms-agreement">
                        <label class="checkbox-label">
                            <input type="checkbox" name="terms" required>
                            <span>I agree to the <a href="terms_of_service.php" target="_blank">Terms and Conditions</a></span>
                        </label>
                    </div>
                    
                    <div class="checkout-actions">
                        <a href="menu.php" class="btn-secondary">
                            <i class="fas fa-arrow-left"></i> Continue Shopping
                        </a>
                        <button type="submit" class="btn-primary" id="submitOrder">
                            <i class="fas fa-lock"></i> Proceed to Payment
                        </button>
                    </div>
                    
                    <!-- Hidden fields for delivery option -->
                    <input type="hidden" id="delivery_option_hidden" name="delivery_option" value="<?php echo $_SESSION['delivery_option']; ?>">
                    <input type="hidden" id="pickup_location_hidden" name="pickup_location" value="<?php echo $_SESSION['pickup_location'] ?? 1; ?>">
                    <input type="hidden" id="delivery_location_hidden" name="delivery_location" value="<?php echo $_SESSION['delivery_location'] ?? 'metro_manila'; ?>">
                    <input type="hidden" id="total_amount" name="total_amount" value="<?php echo $total; ?>">
                    <input type="hidden" id="downpayment_amount" name="downpayment_amount" value="<?php echo $downpayment; ?>">
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Add SweetAlert2 CSS & JS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Google Maps API -->
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBET55RIjwdCs6gpVpwoPhgrLMAlqu5UWU&libraries=places,geometry&callback=initMap" async defer></script>

<style>
/* Add new styles for payment breakdown */
.payment-breakdown {
    margin-top: 20px;
    padding: 15px;
    background-color: #f0f7ff;
    border-radius: 8px;
    border-left: 4px solid #1976d2;
}

.breakdown-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    color: #333;
    font-size: 1rem;
}

.breakdown-row .downpayment-amount {
    color: #ff9800;
    font-weight: 600;
}

.breakdown-row .remaining-amount {
    color: #666;
}

.breakdown-row .full-amount {
    color: #4caf50;
    font-weight: 600;
}

.payment-type-section {
    margin-bottom: 25px;
}

.payment-type-section h4 {
    color: #333;
    margin-bottom: 15px;
    font-size: 1.1rem;
}

.payment-type-options {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.payment-type-option {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background-color: #f9f9f9;
    border: 2px solid #ddd;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
}

.payment-type-option:hover {
    border-color: #c62828;
    background-color: #fff;
}

.payment-type-option input[type="radio"]:checked + .option-content {
    color: #c62828;
}

.payment-type-option input[type="radio"]:checked ~ .option-content .option-title {
    font-weight: 700;
    color: #c62828;
}

.option-content {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.option-title {
    font-weight: 600;
    font-size: 1.1rem;
    color: #333;
}

.option-amount {
    font-weight: 700;
    font-size: 1.2rem;
}

.option-content small {
    color: #666;
    font-size: 0.85rem;
}

.payment-method-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #c62828, #e53935);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
}

.payment-option {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background-color: #f9f9f9;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
    border: 2px solid transparent;
}

.payment-option:hover {
    background-color: #f0f0f0;
}

.payment-option input[type="radio"]:checked ~ span {
    font-weight: 600;
    color: #c62828;
}

.payment-option input[type="radio"]:checked {
    border-color: #c62828;
}

/* Add to existing checkout CSS */
.btn-primary {
    background: linear-gradient(135deg, #c62828, #e53935);
    color: white;
    border: none;
    padding: 16px 30px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 1.1rem;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(198, 40, 40, 0.4);
}

.btn-secondary {
    background-color: #6c757d;
    color: white;
    border: none;
    padding: 16px 30px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 1.1rem;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    text-decoration: none;
}

.btn-secondary:hover {
    background-color: #5a6268;
    transform: translateY(-2px);
}

.checkout-section {
    padding: 60px 0;
}

.checkout-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
}

.checkout-summary {
    background-color: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
}

.checkout-summary h3 {
    color: #333;
    margin-bottom: 25px;
    font-size: 1.5rem;
    border-bottom: 2px solid #c62828;
    padding-bottom: 10px;
}

.summary-items {
    margin-bottom: 30px;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    padding: 15px 0;
    border-bottom: 1px solid #eee;
}

.summary-item:last-child {
    border-bottom: none;
}

.item-info h4 {
    color: #333;
    margin-bottom: 5px;
    font-size: 1.1rem;
}

.item-info p {
    color: #666;
    font-size: 0.9rem;
    margin: 3px 0;
}

.item-price {
    color: #c62828;
    font-weight: 600;
    font-size: 1.1rem;
}

.summary-totals {
    background-color: #f9f9f9;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 25px;
}

.total-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    color: #555;
}

.total-row.grand-total {
    font-weight: 700;
    color: #333;
    font-size: 1.2rem;
    margin-top: 15px;
    padding-top: 15px;
    border-top: 2px solid #ddd;
}

.delivery-info {
    padding: 20px;
    background-color: #f0f7ff;
    border-radius: 8px;
    color: #1976d2;
}

.delivery-info h4 {
    color: #1976d2;
    margin-bottom: 10px;
    font-size: 1.1rem;
}

.checkout-form {
    background-color: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
}

.checkout-form h3 {
    color: #333;
    margin-bottom: 25px;
    font-size: 1.5rem;
    border-bottom: 2px solid #c62828;
    padding-bottom: 10px;
}

.delivery-option-form {
    background-color: #f9f9f9;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 25px;
}

.delivery-options {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.delivery-option {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 15px;
    background-color: white;
    border: 2px solid #ddd;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
    flex: 1;
}

.delivery-option:hover {
    border-color: #c62828;
}

.delivery-option input[type="radio"]:checked + span {
    font-weight: 600;
    color: #c62828;
}

.store-select, .delivery-select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    margin-top: 10px;
}

.store-info {
    margin-top: 15px;
    padding: 15px;
    background-color: white;
    border-radius: 8px;
    border-left: 4px solid #28a745;
}

.store-info p {
    margin: 5px 0;
    color: #555;
    font-size: 0.9rem;
}

.store-info i {
    color: #c62828;
    width: 20px;
}

.btn-update {
    background-color: #28a745;
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    transition: background-color 0.3s;
    margin-top: 15px;
}

.btn-update:hover {
    background-color: #218838;
}

.form-group {
    margin-bottom: 25px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.address-fields-row {
    margin-bottom: 6px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #333;
    font-weight: 600;
    font-size: 0.95rem;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    border-color: #c62828;
    outline: none;
}

.form-group textarea {
    resize: vertical;
    min-height: 80px;
}

.address-search-container {
    display: flex;
    gap: 10px;
}

.address-search {
    flex: 1;
    padding: 12px 15px;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
}

.btn-search {
    background-color: #c62828;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-location {
    background-color: #fff;
    color: #c62828;
    border: 2px solid #c62828;
    padding: 12px 15px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1.1rem;
    transition: all 0.3s;
}

.btn-location:hover {
    background-color: #ffebee;
}

.btn-search:hover {
    background-color: #a71c1c;
}

.help-text {
    margin-top: 10px;
    color: #666;
    font-size: 0.85rem;
}

.help-text i {
    color: #c62828;
    margin-right: 5px;
}

.payment-info-section {
    margin-bottom: 25px;
}

.payment-info-section h4 {
    color: #333;
    margin-bottom: 15px;
    font-size: 1.1rem;
}

.payment-info-box {
    background: linear-gradient(135deg, #c62828, #e53935);
    color: white;
    padding: 25px;
    border-radius: 8px;
    text-align: center;
}

.payment-info-box p {
    margin: 10px 0;
}

.payment-info-box p:first-child {
    font-size: 0.95rem;
    opacity: 0.9;
}

.payment-amount {
    font-size: 2.5rem;
    font-weight: 700;
    margin: 15px 0 !important;
}

.payment-note {
    font-size: 0.85rem;
    opacity: 0.95;
    margin-top: 15px !important;
}

.payment-note i {
    margin-right: 8px;
}

.payment-methods {
    margin-bottom: 25px;
}

.payment-methods h4 {
    color: #333;
    margin-bottom: 15px;
    font-size: 1.1rem;
}

.payment-options {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.payment-option {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 15px;
    background-color: #f9f9f9;
    border-radius: 8px;
    cursor: pointer;
    transition: background-color 0.3s;
}

.payment-option:hover {
    background-color: #f0f0f0;
}

.payment-option input {
    width: 18px;
    height: 18px;
}

.terms-agreement {
    margin-bottom: 30px;
    padding: 20px;
    background-color: #f9f9f9;
    border-radius: 8px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
}

.checkbox-label input {
    width: 18px;
    height: 18px;
}

.checkbox-label a {
    color: #c62828;
    text-decoration: none;
}

.checkbox-label a:hover {
    text-decoration: underline;
}

.checkout-actions {
    display: flex;
    gap: 15px;
}

.checkout-actions .btn-secondary,
.checkout-actions .btn-primary {
    flex: 1;
    padding: 16px;
    text-align: center;
    font-weight: 600;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
    border: none;
    font-size: 1rem;
}

.checkout-actions .btn-secondary {
    background-color: #6c757d;
    color: white;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.checkout-actions .btn-secondary:hover {
    background-color: #5a6268;
    transform: translateY(-2px);
}

.checkout-actions .btn-primary {
    background: linear-gradient(135deg, #c62828, #e53935);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.checkout-actions .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(198, 40, 40, 0.4);
}

/* Modern Food Checkout Refresh */
:root {
    --check-red: #b3261e;
    --check-orange: #ef6b2e;
    --check-cream: #fff8ef;
    --check-ink: #2a211d;
    --check-muted: #7d6f65;
    --check-border: #efddcc;
}

body {
    background:
        radial-gradient(circle at 0% 0%, rgba(239, 107, 46, 0.12), transparent 34%),
        radial-gradient(circle at 100% 12%, rgba(179, 38, 30, 0.1), transparent 30%),
        var(--check-cream);
}

.page-header {
    margin-bottom: 0;
    padding: 126px 20px 80px;
    background:
        linear-gradient(128deg, rgba(16, 10, 8, 0.86), rgba(43, 20, 13, 0.75)),
        url('images/faq-bg.jpg') center/cover no-repeat;
    color: #fff;
    text-align: center;
}

.page-header h1 {
    letter-spacing: -0.03em;
}

.page-header p {
    color: #f8e7d8;
    max-width: 740px;
    margin: 0 auto;
}

.checkout-section {
    background: linear-gradient(180deg, #fffaf4 0%, #fff 100%);
    padding-top: 42px;
}

.checkout-summary,
.checkout-form {
    border: 1px solid var(--check-border);
    border-radius: 18px;
    box-shadow: 0 16px 34px rgba(74, 32, 20, 0.1);
}

.checkout-summary h3,
.checkout-form h3 {
    color: var(--check-ink);
    border-bottom: 2px solid #e9cdb7;
}

.summary-item,
.delivery-option-form,
.terms-agreement,
.payment-type-option {
    border: 1px solid var(--check-border);
    border-radius: 12px;
    background: #fff;
}

.summary-totals,
.delivery-info {
    border: 1px solid var(--check-border);
    background: #fff8ef;
}

.delivery-info h4 {
    color: #8f2f1f;
}

.item-price,
.total-row.grand-total,
.option-amount,
.payment-amount {
    color: #9e3322;
}

.payment-breakdown {
    border: 1px solid #e5c6ad;
    background: #fff6eb;
}

.payment-type-option:hover,
.delivery-option:hover {
    border-color: #d59d78;
    background: #fff7ee;
}

.form-group input,
.form-group textarea,
.form-group select,
.address-search {
    border: 1px solid #e8d4c4;
    background: #fffefc;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus,
.address-search:focus {
    border-color: #d1724a;
    box-shadow: 0 0 0 3px rgba(239, 107, 46, 0.15);
}

.btn-primary,
.btn-search,
.payment-info-box {
    background: linear-gradient(135deg, var(--check-red), var(--check-orange));
}

.checkout-actions .btn-secondary {
    background: #233f32;
}

.btn-location {
    border: 1px solid #cd8f67;
    color: #8c2f1f;
    background: #fff4ea;
}

.help-text,
.item-info p,
.option-content small {
    color: var(--check-muted);
}

@media (max-width: 992px) {
    .checkout-grid {
        grid-template-columns: 1fr;
    }
    
    .delivery-options {
        flex-direction: column;
    }
    
    .payment-options {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 576px) {
    .checkout-actions {
        flex-direction: column;
    }
    
    .address-search-container {
        flex-direction: column;
    }

    .form-row {
        grid-template-columns: 1fr;
        gap: 0;
    }
}
</style>

<script>
let map;
let marker;
let geocoder;
let autocomplete;
let isMapInitialized = false;
const storesData = <?php echo json_encode($stores); ?>;
const baseDeliveryFee = <?php echo $base_delivery_fee ?? 50; ?>;
const perKmRate = <?php echo $per_km_rate ?? 15; ?>;
const prepTime = <?php echo $preparation_time_minutes ?? 20; ?>;
const avgSpeed = <?php echo $average_speed_kmh ?? 25; ?>;
const currentSubtotal = <?php echo $subtotal; ?>;
const vatRate = <?php echo $vat_rate; ?>;
const currentVat = Math.round(currentSubtotal * vatRate * 100) / 100;
const PSGC_API_BASE = 'https://psgc.gitlab.io/api';
const userAddressSeed = <?php echo json_encode((string)($user['address'] ?? '')); ?>;

function initMap() {
    if (typeof window.initializeCheckoutMap === 'function') {
        window.initializeCheckoutMap();
    }
}

function normalizePlaceName(value) {
    return String(value || '')
        .toLowerCase()
        .replace(/\b(region|province|city|municipality|barangay|brgy|of|the)\b/g, '')
        .replace(/[^a-z0-9]/g, '');
}

function sortByName(items) {
    return [...items].sort((a, b) => String(a.name || '').localeCompare(String(b.name || '')));
}

function getSelectedOptionText(selectElement) {
    if (!selectElement || selectElement.selectedIndex < 0) return '';
    const option = selectElement.options[selectElement.selectedIndex];
    if (!option || !option.value) return '';
    return option.textContent.trim();
}

function findOptionValueByName(selectElement, targetName) {
    if (!selectElement || !targetName) return '';
    const normalizedTarget = normalizePlaceName(targetName);
    const options = Array.from(selectElement.options || []);
    for (const option of options) {
        if (!option.value) continue;
        const normalizedOption = normalizePlaceName(option.textContent);
        if (normalizedOption === normalizedTarget || normalizedOption.includes(normalizedTarget) || normalizedTarget.includes(normalizedOption)) {
            return option.value;
        }
    }
    return '';
}

function setSelectOptions(selectElement, items, placeholder) {
    if (!selectElement) return;
    selectElement.innerHTML = '';
    const defaultOption = document.createElement('option');
    defaultOption.value = '';
    defaultOption.textContent = placeholder;
    selectElement.appendChild(defaultOption);

    sortByName(items).forEach((item) => {
        const option = document.createElement('option');
        option.value = item.code || '';
        option.textContent = item.name || '';
        selectElement.appendChild(option);
    });
}

async function fetchPsgc(path) {
    const response = await fetch(PSGC_API_BASE + path, {
        method: 'GET',
        headers: { Accept: 'application/json' }
    });
    if (!response.ok) {
        throw new Error('PSGC API request failed for ' + path);
    }
    return response.json();
}

function syncPsgcHiddenFields() {
    const regionSelect = document.getElementById('checkout_region');
    const provinceSelect = document.getElementById('checkout_province');
    const citySelect = document.getElementById('checkout_city');
    const barangaySelect = document.getElementById('checkout_barangay');

    const setValue = (id, value) => {
        const input = document.getElementById(id);
        if (input) input.value = value || '';
    };

    setValue('delivery_region_code', regionSelect?.value || '');
    setValue('delivery_region_name', getSelectedOptionText(regionSelect));
    setValue('delivery_province_code', provinceSelect?.value || '');
    setValue('delivery_province_name', getSelectedOptionText(provinceSelect));
    setValue('delivery_city_code', citySelect?.value || '');
    setValue('delivery_city_name', getSelectedOptionText(citySelect));
    setValue('delivery_barangay_code', barangaySelect?.value || '');
    setValue('delivery_barangay_name', getSelectedOptionText(barangaySelect));
}

function buildDeliveryAddressFromFields() {
    const street = (document.getElementById('street_address')?.value || '').trim();
    const region = getSelectedOptionText(document.getElementById('checkout_region'));
    const province = getSelectedOptionText(document.getElementById('checkout_province'));
    const city = getSelectedOptionText(document.getElementById('checkout_city'));
    const barangay = getSelectedOptionText(document.getElementById('checkout_barangay'));

    if (!street || !region || !city || !barangay) return '';
    return [street, barangay, city, province, region].filter(Boolean).join(', ');
}

function syncDeliveryAddressField() {
    syncPsgcHiddenFields();
    const hiddenAddress = document.getElementById('delivery_address');
    if (hiddenAddress) {
        hiddenAddress.value = buildDeliveryAddressFromFields();
    }
}

document.addEventListener('DOMContentLoaded', function() {
const regionSelect = document.getElementById('checkout_region');
const provinceSelect = document.getElementById('checkout_province');
const citySelect = document.getElementById('checkout_city');
const barangaySelect = document.getElementById('checkout_barangay');
const streetAddressInput = document.getElementById('street_address');

const resetSelect = (selectElement, placeholder, disabled = true) => {
    if (!selectElement) return;
    setSelectOptions(selectElement, [], placeholder);
    selectElement.value = '';
    selectElement.disabled = disabled;
};

const loadRegions = async () => {
    if (!regionSelect) return;
    const regions = await fetchPsgc('/regions');
    setSelectOptions(regionSelect, regions, '-- Select Region --');
    regionSelect.disabled = false;
};

const loadProvinces = async (regionCode) => {
    if (!provinceSelect) return;
    if (!regionCode) {
        resetSelect(provinceSelect, '-- Select Province --');
        return [];
    }
    const provinces = await fetchPsgc('/regions/' + encodeURIComponent(regionCode) + '/provinces');
    setSelectOptions(provinceSelect, provinces, provinces.length ? '-- Select Province --' : '-- No Province --');
    provinceSelect.disabled = provinces.length === 0;
    provinceSelect.required = provinces.length > 0;
    return provinces;
};

const loadCities = async (regionCode, provinceCode) => {
    if (!citySelect) return [];
    if (!regionCode) {
        resetSelect(citySelect, '-- Select City/Municipality --');
        return [];
    }

    const path = provinceCode
        ? '/provinces/' + encodeURIComponent(provinceCode) + '/cities-municipalities'
        : '/regions/' + encodeURIComponent(regionCode) + '/cities-municipalities';

    const cities = await fetchPsgc(path);
    setSelectOptions(citySelect, cities, '-- Select City/Municipality --');
    citySelect.disabled = cities.length === 0;
    return cities;
};

const loadBarangays = async (cityCode) => {
    if (!barangaySelect) return [];
    if (!cityCode) {
        resetSelect(barangaySelect, '-- Select Barangay --');
        return [];
    }
    const barangays = await fetchPsgc('/cities-municipalities/' + encodeURIComponent(cityCode) + '/barangays');
    setSelectOptions(barangaySelect, barangays, '-- Select Barangay --');
    barangaySelect.disabled = barangays.length === 0;
    return barangays;
};

const applyAddressComponentsToPsgc = async (parts = {}) => {
    if (!regionSelect || !citySelect || !barangaySelect) return;

    const regionCode = findOptionValueByName(regionSelect, parts.region);
    if (regionCode) {
        regionSelect.value = regionCode;
        const provinces = await loadProvinces(regionCode);
        if (!provinces.length) {
            await loadCities(regionCode, '');
        }
    }

    const provinceCode = findOptionValueByName(provinceSelect, parts.province);
    if (provinceCode) {
        provinceSelect.value = provinceCode;
        await loadCities(regionSelect.value, provinceCode);
    }

    const cityCode = findOptionValueByName(citySelect, parts.city);
    if (cityCode) {
        citySelect.value = cityCode;
        await loadBarangays(cityCode);
    }

    const barangayCode = findOptionValueByName(barangaySelect, parts.barangay);
    if (barangayCode) {
        barangaySelect.value = barangayCode;
    }

    syncDeliveryAddressField();
};

const extractAddressParts = (components = []) => {
    const getLongName = (typeMatcher) => {
        const match = components.find((component) => (component.types || []).some(typeMatcher));
        return match?.long_name || '';
    };

    return {
        region: getLongName((type) => type === 'administrative_area_level_1'),
        province: getLongName((type) => type === 'administrative_area_level_2'),
        city: getLongName((type) => type === 'locality' || type === 'administrative_area_level_3'),
        barangay: getLongName((type) => type === 'sublocality_level_1' || type === 'neighborhood')
    };
};

const initializeCheckoutPsgcAddress = async () => {
    if (!regionSelect || !provinceSelect || !citySelect || !barangaySelect) return;
    try {
        resetSelect(provinceSelect, '-- Select Province --');
        resetSelect(citySelect, '-- Select City/Municipality --');
        resetSelect(barangaySelect, '-- Select Barangay --');
        regionSelect.disabled = true;
        await loadRegions();

        const lowerAddress = userAddressSeed.toLowerCase();
        if (lowerAddress.includes('cavite')) {
            const caviteRegionCode = findOptionValueByName(regionSelect, 'CALABARZON');
            if (caviteRegionCode) {
                regionSelect.value = caviteRegionCode;
                await loadProvinces(caviteRegionCode);
                const caviteProvinceCode = findOptionValueByName(provinceSelect, 'Cavite');
                if (caviteProvinceCode) {
                    provinceSelect.value = caviteProvinceCode;
                    await loadCities(caviteRegionCode, caviteProvinceCode);
                } else {
                    await loadCities(caviteRegionCode, '');
                }
            }
        }

        syncDeliveryAddressField();
    } catch (error) {
        console.error('Failed to load PSGC data:', error);
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Address Data Unavailable',
                text: 'PSGC address data could not be loaded. Please refresh and try again.',
                confirmButtonColor: '#c62828'
            });
        }
    }
};

window.initializeCheckoutMap = function() {
    if (isMapInitialized) {
        return;
    }
    isMapInitialized = true;

    console.log("Initializing Google Maps...");
    
    // Initialize map centered on Metro Manila
    map = new google.maps.Map(document.getElementById("map"), {
        center: { lat: 14.5995, lng: 120.9842 }, // Metro Manila coordinates
        zoom: 11,
    });
    
    geocoder = new google.maps.Geocoder();
    
    // Initialize autocomplete for address search
    const input = document.getElementById("address_search");
    autocomplete = new google.maps.places.Autocomplete(input);
    autocomplete.bindTo("bounds", map);
    
    // Add marker
    marker = new google.maps.Marker({
        map: map,
        draggable: true,
        animation: google.maps.Animation.DROP,
    });
    
    // When place is selected from autocomplete
    autocomplete.addListener("place_changed", async () => {
        const place = autocomplete.getPlace();
        
        if (!place.geometry) {
            Swal.fire('Address not found', "No details available for: '" + (place.name || '') + "'", 'warning');
            return;
        }
        
        // Update map and marker
        map.setCenter(place.geometry.location);
        map.setZoom(17);
        marker.setPosition(place.geometry.location);
        
        const streetInput = document.getElementById('street_address');
        if (streetInput && !streetInput.value.trim()) {
            streetInput.value = (place.formatted_address || '').split(',')[0] || '';
        }

        await applyAddressComponentsToPsgc(extractAddressParts(place.address_components || []));

        syncDeliveryAddressField();
        
        // Update coordinates
        document.getElementById("latitude").value = place.geometry.location.lat();
        document.getElementById("longitude").value = place.geometry.location.lng();
        calculateDeliveryFee(place.geometry.location.lat(), place.geometry.location.lng());
    });
    
    // When marker is dragged
    marker.addListener("dragend", () => {
        const position = marker.getPosition();
        updateAddressFromCoordinates(position.lat(), position.lng());
        calculateDeliveryFee(position.lat(), position.lng());
    });
    
    // When map is clicked
    map.addListener("click", (event) => {
        marker.setPosition(event.latLng);
        updateAddressFromCoordinates(event.latLng.lat(), event.latLng.lng());
        calculateDeliveryFee(event.latLng.lat(), event.latLng.lng());
    });
    
    console.log("Google Maps initialized successfully");
};

// Use My Location Button Logic
document.getElementById('useMyLocation').addEventListener('click', function() {
    if (navigator.geolocation) {
        Swal.fire({
            title: 'Locating...',
            text: 'Please wait while we find your location',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });
        
        navigator.geolocation.getCurrentPosition((position) => {
            const pos = {
                lat: position.coords.latitude,
                lng: position.coords.longitude,
            };
            
            map.setCenter(pos);
            map.setZoom(17);
            marker.setPosition(pos);
            updateAddressFromCoordinates(pos.lat, pos.lng);
            calculateDeliveryFee(pos.lat, pos.lng);
            Swal.close();
        }, () => {
            Swal.fire('Error', 'Error: The Geolocation service failed.', 'error');
        });
    } else {
        Swal.fire('Error', 'Error: Your browser doesn\'t support geolocation.', 'error');
    }
});

// Find Nearest Store Logic
document.getElementById('findNearestStoreBtn').addEventListener('click', function() {
    if (navigator.geolocation) {
        Swal.fire({ title: 'Finding nearest store...', didOpen: () => { Swal.showLoading() } });
        
        navigator.geolocation.getCurrentPosition((position) => {
            const userLoc = new google.maps.LatLng(position.coords.latitude, position.coords.longitude);
            let nearest = null;
            let minDist = Infinity;
            
            storesData.forEach(store => {
                if (store.latitude && store.longitude) {
                    const storeLoc = new google.maps.LatLng(store.latitude, store.longitude);
                    const dist = google.maps.geometry.spherical.computeDistanceBetween(userLoc, storeLoc);
                    if (dist < minDist) {
                        minDist = dist;
                        nearest = store;
                    }
                }
            });
            
            if (nearest) {
                const select = document.getElementById('pickup_location');
                select.value = nearest.id;
                select.dispatchEvent(new Event('change'));
                Swal.fire('Found!', `Nearest store is ${nearest.name || nearest.store_name} (${(minDist/1000).toFixed(1)}km away)`, 'success');
            } else {
                Swal.fire('Error', 'Could not determine nearest store location.', 'error');
            }
        }, () => {
            Swal.fire('Error', 'Geolocation permission denied.', 'error');
        });
    } else {
        Swal.fire('Error', 'Geolocation not supported.', 'error');
    }
});

function calculateDeliveryFee(lat, lng) {
    if (!lat || !lng) return;

    const userLoc = new google.maps.LatLng(lat, lng);
    let minDistance = Infinity;
    let nearestStoreName = "Nearest Store";

    // Find nearest store distance
    storesData.forEach(store => {
        if (store.latitude && store.longitude) {
            const storeLoc = new google.maps.LatLng(store.latitude, store.longitude);
            const distance = google.maps.geometry.spherical.computeDistanceBetween(userLoc, storeLoc);
            if (distance < minDistance) {
                minDistance = distance;
                nearestStoreName = store.name || store.store_name;
            }
        }
    });

    if (minDistance !== Infinity) {
        // Convert meters to km
        const distanceKm = minDistance / 1000;
        
        // Calculate Fee: Base + (Km * Rate)
        const fee = Math.ceil(baseDeliveryFee + (distanceKm * perKmRate));
        
        // Update UI Elements
        // --- ETA Calculation ---
        const travelTimeMinutes = (distanceKm / avgSpeed) * 60;
        const totalTimeMinutes = prepTime + travelTimeMinutes;
        const minEta = Math.ceil(totalTimeMinutes / 5) * 5; // Round up to nearest 5 mins
        const maxEta = minEta + 15; // Add a 15-minute buffer
        const etaText = `Estimated Delivery: ${minEta} - ${maxEta} minutes`;
        document.getElementById('summaryDeliveryTime').innerHTML = `<i class="fas fa-clock"></i> ${etaText}`;
        // --- End ETA ---

        const feeFormatted = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(fee);
        
        document.getElementById('summaryDeliveryFee').textContent = feeFormatted;
        document.getElementById('summaryDeliveryDetails').innerHTML = `Delivery via ${nearestStoreName} (${distanceKm.toFixed(1)} km)`;
        
        // Update VAT and Total
        const newTotal = currentSubtotal + currentVat + fee;
        const totalFormatted = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(newTotal);
        const vatFormatted = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(currentVat);
        const vatElement = document.getElementById('summaryVat');
        if (vatElement) {
            vatElement.textContent = vatFormatted;
        }
        document.getElementById('summaryTotal').textContent = totalFormatted;

        // Update Hidden Inputs for Form Submission
        document.getElementById('calculated_delivery_fee').value = fee;
        document.getElementById('distance_km').value = distanceKm.toFixed(2);
        
        // Update Payment Logic Variables
        const totalInput = document.getElementById('total_amount');
        const downpaymentInput = document.getElementById('downpayment_amount');
        
        if (totalInput) totalInput.value = newTotal;
        if (downpaymentInput) downpaymentInput.value = newTotal * 0.30;

        // Refresh radio button display if one is selected
        const checkedPayment = document.querySelector('input[name="payment_type"]:checked');
        if (checkedPayment) checkedPayment.dispatchEvent(new Event('change'));
    }
}

function updateAddressFromCoordinates(lat, lng) {
    const latlng = {
        lat: parseFloat(lat),
        lng: parseFloat(lng),
    };
    
    geocoder.geocode({ location: latlng }, (results, status) => {
        if (status === "OK") {
            if (results[0]) {
                document.getElementById("latitude").value = lat;
                document.getElementById("longitude").value = lng;

                const streetInput = document.getElementById('street_address');
                if (streetInput && !streetInput.value.trim()) {
                    streetInput.value = (results[0].formatted_address || '').split(',')[0] || '';
                }
                applyAddressComponentsToPsgc(extractAddressParts(results[0].address_components || [])).catch((error) => {
                    console.error('Unable to sync PSGC fields from coordinates:', error);
                });
                syncDeliveryAddressField();
            }
        } else {
            console.error("Geocoder failed due to: " + status);
        }
    });
}

// Search button handler
document.getElementById("searchAddress").addEventListener("click", () => {
    const address = document.getElementById("address_search").value;
    if (address) {
        geocoder.geocode({ address: address }, (results, status) => {
            if (status === "OK") {
                map.setCenter(results[0].geometry.location);
                marker.setPosition(results[0].geometry.location);
                document.getElementById("latitude").value = results[0].geometry.location.lat();
                document.getElementById("longitude").value = results[0].geometry.location.lng();
                const streetInput = document.getElementById('street_address');
                if (streetInput && !streetInput.value.trim()) {
                    streetInput.value = (results[0].formatted_address || '').split(',')[0] || '';
                }
                applyAddressComponentsToPsgc(extractAddressParts(results[0].address_components || [])).catch((error) => {
                    console.error('Unable to sync PSGC fields from searched address:', error);
                });
                syncDeliveryAddressField();
            } else {
                Swal.fire('Address not found', 'Please try a more specific address.', 'warning');
            }
        });
    } else {
        Swal.fire('Missing address', 'Please enter an address to search.', 'warning');
    }
});

const deliveryOptionForm = document.getElementById('deliveryOptionForm');

function setDeliveryAddressFieldRequirements(isDelivery) {
    if (streetAddressInput) streetAddressInput.required = isDelivery;
    if (regionSelect) regionSelect.required = isDelivery;
    if (provinceSelect) provinceSelect.required = isDelivery && !provinceSelect.disabled && provinceSelect.options.length > 1;
    if (citySelect) citySelect.required = isDelivery;
    if (barangaySelect) barangaySelect.required = isDelivery;

    if (!isDelivery) {
        const hiddenAddress = document.getElementById('delivery_address');
        if (hiddenAddress) hiddenAddress.value = '';
        ['delivery_region_name', 'delivery_region_code', 'delivery_province_name', 'delivery_province_code', 'delivery_city_name', 'delivery_city_code', 'delivery_barangay_name', 'delivery_barangay_code'].forEach((id) => {
            const input = document.getElementById(id);
            if (input) input.value = '';
        });
    } else {
        syncDeliveryAddressField();
    }
}

if (regionSelect) {
    regionSelect.addEventListener('change', async () => {
        try {
            resetSelect(citySelect, '-- Select City/Municipality --');
            resetSelect(barangaySelect, '-- Select Barangay --');
            const provinces = await loadProvinces(regionSelect.value);
            if (!provinces.length) {
                await loadCities(regionSelect.value, '');
            }
            syncDeliveryAddressField();
            setDeliveryAddressFieldRequirements(document.querySelector('input[name="delivery_option"]:checked')?.value === 'delivery');
        } catch (error) {
            console.error('Unable to load provinces/cities:', error);
        }
    });
}

if (provinceSelect) {
    provinceSelect.addEventListener('change', async () => {
        try {
            resetSelect(barangaySelect, '-- Select Barangay --');
            await loadCities(regionSelect?.value || '', provinceSelect.value);
            syncDeliveryAddressField();
        } catch (error) {
            console.error('Unable to load cities:', error);
        }
    });
}

if (citySelect) {
    citySelect.addEventListener('change', async () => {
        try {
            await loadBarangays(citySelect.value);
            syncDeliveryAddressField();
        } catch (error) {
            console.error('Unable to load barangays:', error);
        }
    });
}

if (barangaySelect) {
    barangaySelect.addEventListener('change', syncDeliveryAddressField);
}

if (streetAddressInput) {
    streetAddressInput.addEventListener('input', syncDeliveryAddressField);
}

deliveryOptionForm.addEventListener('change', function(e) {
    if (e.target.name === 'delivery_option') {
        const isPickup = e.target.value === 'pickup';
        document.getElementById('pickupLocation').style.display = isPickup ? 'block' : 'none';
        document.getElementById('deliveryLocation').style.display = isPickup ? 'none' : 'block';
        document.getElementById('deliveryAddressSection').style.display = isPickup ? 'none' : 'block';
        setDeliveryAddressFieldRequirements(!isPickup);
    }
    // Always update session when any option in this form changes
    updateDeliveryOption();
});

document.getElementById('pickup_location').addEventListener('change', function() {
    if (document.querySelector('input[name="delivery_option"]:checked').value === 'pickup') {
        updateDeliveryOption();
    }
});

// Update store info when pickup location changes
document.getElementById('pickup_location').addEventListener('change', function() {
    const storeId = this.value;
    const storeInfo = document.getElementById('storeInfo');
    
    // Show loading
    storeInfo.innerHTML = '<p><i class="fas fa-spinner fa-spin"></i> Loading...</p>';
    setTimeout(() => {
        // This would be replaced with actual AJAX call
        const stores = <?php echo json_encode($stores); ?>;
        const selectedStore = stores.find(store => store.id == storeId);
        
        if (selectedStore) {
            storeInfo.innerHTML = `
                <p><i class="fas fa-map-marker-alt"></i> ${selectedStore.address}</p>
                <p><i class="fas fa-phone"></i> ${selectedStore.phone}</p>
                <p><i class="fas fa-clock"></i> ${selectedStore.hours || selectedStore.opening_hours || ''}</p>
            `;
        }
    }, 500);
});

function initializePage() {
    // Initialize store info
    const storeId = document.getElementById('pickup_location').value;
    const storeInfo = document.getElementById('storeInfo');
    if (storeInfo) {
        const stores = <?php echo json_encode($stores); ?>;
        const selectedStore = stores.find(store => store.id == storeId);
        
        if (selectedStore) {
            storeInfo.innerHTML = `
                <p><i class="fas fa-map-marker-alt"></i> ${selectedStore.address}</p>
                <p><i class="fas fa-phone"></i> ${selectedStore.phone}</p>
                <p><i class="fas fa-clock"></i> ${selectedStore.hours || selectedStore.opening_hours || ''}</p>
            `;
        }
    }
}

// Handle payment type selection
document.querySelectorAll('input[name="payment_type"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const totalAmount = parseFloat(document.getElementById('total_amount').value);
        const downpaymentAmount = parseFloat(document.getElementById('downpayment_amount').value);
        
        let selectedAmount;
        if (this.value === 'downpayment') {
            selectedAmount = downpaymentAmount;
        } else {
            selectedAmount = totalAmount;
        }
        
        // Update payment amount display
        const paymentAmountDisplay = document.getElementById('paymentAmount');
        const formattedAmount = new Intl.NumberFormat('en-PH', {
            style: 'currency',
            currency: 'PHP'
        }).format(selectedAmount);
        paymentAmountDisplay.textContent = formattedAmount;
        
        // Update submit button text
        const submitBtn = document.getElementById('submitOrder');
        submitBtn.innerHTML = `<i class="fas fa-lock"></i> Pay ${formattedAmount}`;
    });
});

// Handle form submission with SweetAlert2
document.getElementById('checkoutForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const selectedDeliveryOption = document.querySelector('input[name="delivery_option"]:checked')?.value || 'pickup';
    if (selectedDeliveryOption === 'delivery') {
        const street = (streetAddressInput?.value || '').trim();
        const region = (regionSelect?.value || '').trim();
        const province = (provinceSelect?.value || '').trim();
        const city = (citySelect?.value || '').trim();
        const barangay = (barangaySelect?.value || '').trim();
        const provinceNeeded = !!(provinceSelect && !provinceSelect.disabled && provinceSelect.options.length > 1);

        if (!street || !region || (provinceNeeded && !province) || !city || !barangay) {
            Swal.fire({
                icon: 'warning',
                title: 'Complete Delivery Address',
                text: 'Please complete Street Address, Region, City/Municipality, and Barangay.',
                confirmButtonColor: '#c62828'
            });
            return;
        }

        syncDeliveryAddressField();
    }
    
    // Get payment type and amounts
    const paymentType = document.querySelector('input[name="payment_type"]:checked').value;
    const totalAmount = parseFloat(document.getElementById('total_amount').value);
    const downpaymentAmount = parseFloat(document.getElementById('downpayment_amount').value);
    
    // Determine amount to pay based on payment type
    let amountToPay = paymentType === 'downpayment' ? downpaymentAmount : totalAmount;
    
    // Format currency
    const formattedAmount = new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP'
    }).format(amountToPay);
    
    // Build confirmation message
    let confirmationHtml = `
        <div style="text-align: left;">
            <p><strong>Payment Type:</strong> ${paymentType === 'downpayment' ? '30% Downpayment' : 'Full Payment'}</p>
            <p><strong>Amount to Pay:</strong></p>
            <p style="font-size: 1.5rem; color: #c62828; font-weight: bold; margin: 15px 0;">${formattedAmount}</p>
    `;
    
    if (paymentType === 'downpayment') {
        const remainingAmount = totalAmount - downpaymentAmount;
        const formattedRemaining = new Intl.NumberFormat('en-PH', {
            style: 'currency',
            currency: 'PHP'
        }).format(remainingAmount);
        confirmationHtml += `<p><strong>Remaining Balance:</strong> ${formattedRemaining} (due on delivery)</p>`;
    }
    
    confirmationHtml += `
            <hr>
            <p><small><i class="fas fa-info-circle"></i> You will be redirected to PayMongo to complete the payment securely.</small></p>
        </div>
    `;
    
    Swal.fire({
        title: 'Confirm Order',
        html: confirmationHtml,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#c62828',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Proceed to Payment',
        cancelButtonText: 'Review Order'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait while we prepare your order',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Submit the form
            this.submit();
        }
    });
});

async function updateDeliveryOption() {
    const deliveryOption = document.querySelector('input[name="delivery_option"]:checked').value;
    // Clear ETA when switching to pickup
    if (deliveryOption === 'pickup') {
        document.getElementById('summaryDeliveryTime').innerHTML = '';
    }

    let data = { delivery_option: deliveryOption };

    if (deliveryOption === 'pickup') {
        data.pickup_location = document.getElementById('pickup_location').value;
    } // For 'delivery', no extra data is needed as it's calculated on the client side.

    try {
        const response = await fetch('update_delivery_option.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(data)
        });
        const result = await response.json();
        if (result.success) {
            updateSummaryUI(result);
            // --- FIX: Update hidden form fields for submission ---
            document.getElementById('delivery_option_hidden').value = result.delivery_option;
            document.getElementById('pickup_location_hidden').value = result.pickup_location || '';
            document.getElementById('delivery_location_hidden').value = result.delivery_location || '';
        }
    } catch (error) {
        console.error('Error updating delivery option:', error);
    }
}

function updateSummaryUI(data) {
    const subtotal = parseFloat(data.subtotal || '<?php echo $subtotal; ?>');
    const deliveryFee = parseFloat(data.delivery_fee || 0);
    const vatAmount = Math.round(subtotal * vatRate * 100) / 100;
    const total = subtotal + vatAmount + deliveryFee;
    const downpayment = total * 0.30;
    const remaining = total - downpayment;
    const money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });

    document.getElementById('summarySubtotal').textContent = money.format(subtotal);
    document.getElementById('summaryDeliveryFee').textContent = money.format(deliveryFee);
    const vatElement = document.getElementById('summaryVat');
    if (vatElement) {
        vatElement.textContent = money.format(vatAmount);
    }
    document.getElementById('summaryTotal').textContent = money.format(total);
    document.getElementById('summaryDeliveryDetails').textContent = data.delivery_details || '...';

    document.querySelector('.downpayment-amount').textContent = money.format(downpayment);
    document.querySelector('.remaining-amount').textContent = money.format(remaining);
    document.querySelector('.full-amount').textContent = money.format(total);

    const totalInput = document.getElementById('total_amount');
    const downpaymentInput = document.getElementById('downpayment_amount');
    if (totalInput) totalInput.value = total.toFixed(2);
    if (downpaymentInput) downpaymentInput.value = downpayment.toFixed(2);
}

initializePage();
initializeCheckoutPsgcAddress();
setDeliveryAddressFieldRequirements(document.querySelector('input[name="delivery_option"]:checked')?.value === 'delivery');
syncDeliveryAddressField();

if (window.google && window.google.maps && typeof window.initializeCheckoutMap === 'function') {
    window.initializeCheckoutMap();
}
});
</script>

<?php include 'includes/footer.php'; ?>


