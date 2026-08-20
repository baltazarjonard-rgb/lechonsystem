<?php
// Endpoint: POST /api/cancel_request.php
// Accepts: { type: 'order'|'reservation'|'service', id: numeric, reason: enum, other_reason_text?: string, csrf_token }
// Returns JSON
require_once __DIR__ . '/../includes/cancellation_refund_helpers.php';
require_once __DIR__ . '/../email_service.php';

header('Content-Type: application/json');
ensure_csrf();
$user_id = require_login_json();

$type = $_POST['type'] ?? '';
$entity_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$reason = $_POST['reason'] ?? '';
$other_text = trim($_POST['other_reason_text'] ?? '');

if (!in_array($type, ['order','reservation','service'], true)) json_out(['success' => false, 'error' => 'Invalid type']);
$valid_reasons = ['Change of mind','Wrong order','Emergency','Other'];
if (!in_array($reason, $valid_reasons, true)) json_out(['success' => false, 'error' => 'Invalid reason']);
if ($reason === 'Other' && $other_text === '') json_out(['success' => false, 'error' => 'Other reason text required']);
if ($entity_id <= 0) json_out(['success' => false, 'error' => 'Invalid id']);

// Determine table and ownership/status fields
$table = '';$status_field='status';$created_field='created_at';$amount_field='total_amount';$payment_status_field='payment_status';
switch ($type) {
    case 'order':
        $table = 'orders';
        break;
    case 'reservation':
        $table = 'reservations';
        break;
    case 'service':
        $table = 'service_requests';
        break;
}

// Fetch entity with ownership and status
$row = db_fetch_one("SELECT id, user_id, $status_field AS status, $created_field AS created_at, $amount_field AS total_amount, $payment_status_field AS payment_status FROM $table WHERE id = ?", [$entity_id]);
if (!$row) json_out(['success' => false, 'error' => ucfirst($type) . ' not found']);
if ((int)$row['user_id'] !== $user_id) json_out(['success' => false, 'error' => 'You do not own this ' . $type]);

$status = $row['status'];
if (!in_array($status, ['Pending','Confirmed'], true)) {
    json_out(['success' => false, 'error' => 'Cancellation not allowed in current status']);
}

// Disallow if completed/shipped/used (extra safety)
if (in_array($status, ['Completed','Shipped','Used'], true)) {
    json_out(['success' => false, 'error' => 'Already completed/used']);
}

// Begin cancellation: insert into cancellations, set entity status Cancelled
try {
    $conn->begin_transaction();

    // Insert cancellation log
    $sqlC = "INSERT INTO cancellations (user_id, order_id, reservation_id, service_request_id, reason, other_reason_text, status) VALUES (?,?,?,?,?,?,?)";
    $ids = [null, null, null];
    $order_id = $reservation_id = $service_id = null;
    if ($type === 'order') $order_id = $entity_id;
    if ($type === 'reservation') $reservation_id = $entity_id;
    if ($type === 'service') $service_id = $entity_id;

    list($cxl_id,) = db_execute($sqlC, [
        $user_id,
        $order_id,
        $reservation_id,
        $service_id,
        $reason,
        $other_text ?: null,
        'Cancelled'
    ]);

    // Update entity status -> Cancelled
    db_execute("UPDATE $table SET $status_field = 'Cancelled' WHERE id = ?", [$entity_id]);

    // Compute refund eligibility
    $total = (float)($row['total_amount'] ?? 0);
    $rule = compute_refund_rule($row['created_at'], $total);

    // Create refund record (Refund Pending by default)
    $refund_amount = $rule['amount'];
    list($refund_id,) = db_execute(
        "INSERT INTO refunds (cancellation_id, refund_amount, currency, refund_status, computed_rule, percentage) VALUES (?,?,?,?,?,?)",
        [$cxl_id, $refund_amount, 'PHP', 'Refund Pending', $rule['rule'], $rule['percentage']]
    );

    // Update payment status to Refund Pending
    db_execute("UPDATE $table SET $payment_status_field = 'Refund Pending' WHERE id = ?", [$entity_id]);

    $conn->commit();

    // Log + notify
    log_activity($user_id, 'cancel_request', strtoupper($type), $entity_id, [
        'cancellation_id' => $cxl_id,
        'reason' => $reason,
        'other' => $other_text,
        'refund_id' => $refund_id,
        'refund_amount' => $refund_amount,
        'rule' => $rule
    ]);

    // Optional: send email notification (adjust email_service.php API accordingly)
    if (function_exists('send_email_notification')) {
        @send_email_notification($user_id, 'Cancellation Submitted', "Your $type #$entity_id has been cancelled. Refund status: Refund Pending.");
    }

    json_out(['success' => true, 'message' => 'Cancellation submitted', 'cancellation_id' => $cxl_id, 'refund_id' => $refund_id, 'refund_amount' => $refund_amount, 'rule' => $rule]);
} catch (Exception $e) {
    if ($conn && $conn->errno === 0) { $conn->rollback(); }
    http_response_code(500);
    json_out(['success' => false, 'error' => 'Server error', 'detail' => $e->getMessage()]);
}
