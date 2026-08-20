<?php
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Get data from POST
$delivery_option = $_POST['delivery_option'] ?? 'pickup';

// Validate
if (!in_array($delivery_option, ['pickup', 'delivery'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid delivery option.']);
    exit;
}

$_SESSION['delivery_option'] = $delivery_option;

$delivery_fee = 0;
$delivery_details = '';
$selected_store = null;
$stores = $_SESSION['store_locations'] ?? [];
$delivery_fees = $_SESSION['delivery_fees'] ?? [];

if ($delivery_option === 'pickup') {
    $pickup_location_id = $_POST['pickup_location'] ?? 1;
    $_SESSION['pickup_location'] = $pickup_location_id;
    unset($_SESSION['delivery_location']);
    
    foreach ($stores as $store) {
        if ($store['id'] == $pickup_location_id) {
            $selected_store = $store;
            break;
        }
    }
    $delivery_details = "Pickup from: " . ($selected_store['name'] ?? 'Main Store');
} else { // delivery
    unset($_SESSION['pickup_location']);
    // We no longer use a fixed delivery location from session for fee calculation
    unset($_SESSION['delivery_location']);
    
    $delivery_fee = 0; // The fee is now calculated dynamically on the client-side.
    $delivery_details = "Fee will be calculated based on your address.";
}

echo json_encode([
    'success' => true,
    'delivery_fee' => $delivery_fee,
    'delivery_details' => $delivery_details,
    'delivery_option' => $delivery_option,
    'pickup_location' => $_SESSION['pickup_location'] ?? null,
    'delivery_location' => $_SESSION['delivery_location'] ?? null,
]);
?>