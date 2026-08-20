<?php
session_start();
include 'auth.php';
include '../includes/config.php';
include '../includes/DSSInsightsService.php';

checkAdminAccess();
requirePermission('mrp.view');
$admin_info = getAdminInfo($conn);
$admin_id = (int)($_SESSION['user_id'] ?? 0);
$is_partner_scoped_admin = isApprovedFranchiseSellerAccount($conn, $admin_id);
$seller_scope_id = $is_partner_scoped_admin ? getFranchiseSellerScopeOwnerId($conn, $admin_id) : null;
$partner_material_scope_sql = '';
$partner_pr_scope_sql = '';
$partner_po_scope_sql = '';
$partner_supplier_scope_sql = '';
if ($seller_scope_id !== null) {
    $partner_material_scope_sql = "EXISTS (
        SELECT 1
        FROM bill_of_materials bom_scope
        INNER JOIN products p_scope ON p_scope.id = bom_scope.product_id
        WHERE bom_scope.material_id = m.id
          AND p_scope.seller_id = " . (int)$seller_scope_id . "
    )";
    $partner_pr_scope_sql = "(pr.requested_by = " . (int)$seller_scope_id . " OR EXISTS (
        SELECT 1
        FROM purchase_requisition_items pri_scope
        INNER JOIN bill_of_materials bom_scope ON bom_scope.material_id = pri_scope.material_id
        INNER JOIN products p_scope ON p_scope.id = bom_scope.product_id
        WHERE pri_scope.pr_id = pr.id
          AND p_scope.seller_id = " . (int)$seller_scope_id . "
    ))";
    $partner_po_scope_sql = "(po.created_by = " . (int)$seller_scope_id . " OR EXISTS (
        SELECT 1
        FROM purchase_order_items poi_scope
        INNER JOIN bill_of_materials bom_scope ON bom_scope.material_id = poi_scope.material_id
        INNER JOIN products p_scope ON p_scope.id = bom_scope.product_id
        WHERE poi_scope.purchase_order_id = po.id
          AND p_scope.seller_id = " . (int)$seller_scope_id . "
    ))";
    $partner_supplier_scope_sql = "EXISTS (
        SELECT 1
        FROM purchase_orders po_scope
        WHERE po_scope.supplier_id = s.id
          AND (po_scope.created_by = " . (int)$seller_scope_id . " OR EXISTS (
              SELECT 1
              FROM purchase_order_items poi_scope
              INNER JOIN bill_of_materials bom_scope ON bom_scope.material_id = poi_scope.material_id
              INNER JOIN products p_scope ON p_scope.id = bom_scope.product_id
              WHERE poi_scope.purchase_order_id = po_scope.id
                AND p_scope.seller_id = " . (int)$seller_scope_id . "
          ))
    )";
}

/**
 * Safe helper to keep DSS widgets non-blocking if optional tables are missing.
 */
function safeMrpDssCall($callback, $default) {
    try {
        return $callback();
    } catch (Throwable $e) {
        return $default;
    }
}

// --- ACTION HANDLING (POST REQUESTS) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePermission('mrp.manage');
    $action = $_POST['action'] ?? '';

    // --- 1. Purchase Requisition Actions ---
    if ($action === 'create_pr') {
        $request_date = date('Y-m-d');
        $notes = trim($_POST['notes']);
        $pr_number = 'PR-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
        
        // Create PR Header
        $stmt = mysqli_prepare($conn, "INSERT INTO purchase_requisitions (pr_number, requested_by, request_date, notes, status) VALUES (?, ?, ?, ?, 'pending')");
        mysqli_stmt_bind_param($stmt, "siss", $pr_number, $admin_id, $request_date, $notes);
        
        if (mysqli_stmt_execute($stmt)) {
            $pr_id = mysqli_insert_id($conn);
            
            // Add Items
            $material_ids = $_POST['material_id'];
            $quantities = $_POST['quantity'];
            
            $item_stmt = mysqli_prepare($conn, "INSERT INTO purchase_requisition_items (pr_id, material_id, quantity_requested) VALUES (?, ?, ?)");
            $added_items = 0;
            foreach ($material_ids as $index => $mid) {
                $mid = (int)$mid;
                $qty = floatval($quantities[$index] ?? 0);
                if ($mid > 0 && $qty > 0) {
                    if ($seller_scope_id !== null) {
                        $material_scope_check = mysqli_query($conn, "
                            SELECT m.id
                            FROM materials m
                            WHERE m.id = {$mid}
                              AND {$partner_material_scope_sql}
                            LIMIT 1
                        ");
                        if (!$material_scope_check || !mysqli_fetch_assoc($material_scope_check)) {
                            continue;
                        }
                    }
                    mysqli_stmt_bind_param($item_stmt, "iid", $pr_id, $mid, $qty);
                    mysqli_stmt_execute($item_stmt);
                    $added_items++;
                }
            }
            if ($added_items === 0) {
                mysqli_query($conn, "DELETE FROM purchase_requisitions WHERE id = " . (int)$pr_id . " LIMIT 1");
                $_SESSION['error'] = "No valid scoped materials were selected for this requisition.";
                header("Location: mrp.php?tab=requisitions");
                exit;
            }
            $_SESSION['success'] = "Purchase Requisition #$pr_number created successfully.";
        } else {
            $_SESSION['error'] = "Error creating PR: " . mysqli_error($conn);
        }
        header("Location: mrp.php?tab=requisitions");
        exit;
    }

    if ($action === 'approve_pr') {
        $pr_id = intval($_POST['pr_id']);
        // In a real system, check if user has 'manager' role here
        $approve_sql = "UPDATE purchase_requisitions pr
                        SET pr.status = 'approved', pr.approved_by = ?, pr.approval_date = NOW()
                        WHERE pr.id = ?" . ($seller_scope_id !== null ? " AND {$partner_pr_scope_sql}" : "");
        $stmt = mysqli_prepare($conn, $approve_sql);
        mysqli_stmt_bind_param($stmt, "ii", $admin_id, $pr_id);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) <= 0) {
            $_SESSION['error'] = "Requisition not found or not within your store scope.";
            mysqli_stmt_close($stmt);
            header("Location: mrp.php?tab=requisitions");
            exit;
        }
        mysqli_stmt_close($stmt);
        $_SESSION['success'] = "Requisition approved. Ready for PO creation.";
        header("Location: mrp.php?tab=requisitions");
        exit;
    }

    if ($action === 'reject_pr') {
        $pr_id = intval($_POST['pr_id']);
        $reject_sql = "UPDATE purchase_requisitions pr
                       SET pr.status = 'rejected', pr.approved_by = ?, pr.approval_date = NOW()
                       WHERE pr.id = ?" . ($seller_scope_id !== null ? " AND {$partner_pr_scope_sql}" : "");
        $stmt = mysqli_prepare($conn, $reject_sql);
        mysqli_stmt_bind_param($stmt, "ii", $admin_id, $pr_id);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) <= 0) {
            $_SESSION['error'] = "Requisition not found or not within your store scope.";
            mysqli_stmt_close($stmt);
            header("Location: mrp.php?tab=requisitions");
            exit;
        }
        mysqli_stmt_close($stmt);
        $_SESSION['success'] = "Requisition rejected.";
        header("Location: mrp.php?tab=requisitions");
        exit;
    }

    // Supplier Actions
    if ($action === 'save_supplier') {
        if ($seller_scope_id !== null) {
            $_SESSION['error'] = "Supplier profile management is only available to the system owner.";
            header("Location: mrp.php?tab=suppliers");
            exit;
        }
        $id = intval($_POST['supplier_id'] ?? 0);
        $name = trim($_POST['name']);
        $contact = trim($_POST['contact_person']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        if ($id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE suppliers SET name=?, contact_person=?, email=?, phone=?, address=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "sssssi", $name, $contact, $email, $phone, $address, $id);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO suppliers (name, contact_person, email, phone, address) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssss", $name, $contact, $email, $phone, $address);
        }
        mysqli_stmt_execute($stmt);
        $_SESSION['success'] = "Supplier saved successfully.";
        header("Location: mrp.php?tab=suppliers");
        exit;
    }

    // Receive Stock Action
    if ($action === 'receive_stock') {
        $po_id = intval($_POST['po_id']);
        $quantities = $_POST['quantity_received'];
        $item_ids = $_POST['item_id'];

        if ($seller_scope_id !== null) {
            $po_scope_check = mysqli_query($conn, "
                SELECT po.id
                FROM purchase_orders po
                WHERE po.id = {$po_id}
                  AND {$partner_po_scope_sql}
                LIMIT 1
            ");
            if (!$po_scope_check || !mysqli_fetch_assoc($po_scope_check)) {
                $_SESSION['error'] = "Purchase order is not within your store scope.";
                header("Location: mrp.php?tab=purchase_orders");
                exit;
            }
        }

        mysqli_begin_transaction($conn);
        try {
            foreach ($item_ids as $index => $item_id) {
                $qty_received = floatval($quantities[$index]);
                if ($qty_received > 0) {
                    // Get item details
                    $item_res = mysqli_query($conn, "SELECT * FROM purchase_order_items WHERE id = " . (int)$item_id . " AND purchase_order_id = " . (int)$po_id);
                    $item = mysqli_fetch_assoc($item_res);
                    if (!$item) {
                        continue;
                    }
                    if ($seller_scope_id !== null) {
                        $material_scope_check = mysqli_query($conn, "
                            SELECT m.id
                            FROM materials m
                            WHERE m.id = " . (int)$item['material_id'] . "
                              AND {$partner_material_scope_sql}
                            LIMIT 1
                        ");
                        if (!$material_scope_check || !mysqli_fetch_assoc($material_scope_check)) {
                            continue;
                        }
                    }

                    // Update PO item
                    mysqli_query($conn, "UPDATE purchase_order_items SET quantity_received = quantity_received + {$qty_received} WHERE id = " . (int)$item_id);

                    // Update material stock (Inventory Logbook)
                    // Check if inventory record exists for today, if not create, else update
                    $today = date('Y-m-d');
                    $mat_id = $item['material_id'];
                    
                    // Update master stock in materials table
                    mysqli_query($conn, "UPDATE materials SET current_stock = current_stock + $qty_received WHERE id = $mat_id");
                    
                    // Update daily inventory tracking
                    $check_inv = mysqli_query($conn, "SELECT id FROM inventory WHERE product_id = $mat_id AND inventory_date = '$today'");
                    if (mysqli_num_rows($check_inv) > 0) {
                        mysqli_query($conn, "UPDATE inventory SET current_stock = current_stock + $qty_received WHERE product_id = $mat_id AND inventory_date = '$today'");
                    } else {
                        // Get min level
                        $mat_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT min_level FROM materials WHERE id = $mat_id"));
                        $min = $mat_info['min_level'];
                        mysqli_query($conn, "INSERT INTO inventory (product_id, inventory_date, current_stock, min_stock_level) VALUES ($mat_id, '$today', $qty_received, $min)");
                    }

                    // Log in inventory history
                    $log_stmt = mysqli_prepare($conn, "INSERT INTO inventory_history (product_id, adjustment_type, quantity_changed, notes, admin_id) VALUES (?, 'received', ?, ?, ?)");
                    $notes = "Delivery Received (PO #$po_id)";
                    mysqli_stmt_bind_param($log_stmt, "idsi", $item['material_id'], $qty_received, $notes, $admin_id);
                    mysqli_stmt_execute($log_stmt);
                }
            }

            // Check if PO is fully received and update status
            $check_res = mysqli_query($conn, "SELECT SUM(quantity_ordered) as ordered, SUM(quantity_received) as received FROM purchase_order_items WHERE purchase_order_id = $po_id");
            $totals = mysqli_fetch_assoc($check_res);
            if ($totals['received'] >= $totals['ordered']) {
                mysqli_query($conn, "UPDATE purchase_orders SET status = 'completed' WHERE id = $po_id");
            } else {
                mysqli_query($conn, "UPDATE purchase_orders SET status = 'partially_received' WHERE id = $po_id");
            }

            mysqli_commit($conn);
            $_SESSION['success'] = "Items inspected and accepted. Inventory updated.";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['error'] = "Error receiving stock: " . $e->getMessage();
        }
        header("Location: mrp.php?tab=purchase_orders");
        exit;
    }
}

// Fetch Materials for PR Modal
$materials_res = mysqli_query($conn, "SELECT m.id, m.name, m.unit FROM materials m" . ($seller_scope_id !== null ? " WHERE {$partner_material_scope_sql}" : "") . " ORDER BY m.name");
$materials_list = [];
while($m = mysqli_fetch_assoc($materials_res)) $materials_list[] = $m;

// Procurement and planning KPIs for DSS-aided decision making.
$mrp_kpis = [
    'pending_pr' => 0,
    'approved_pr' => 0,
    'open_po' => 0,
    'awaiting_delivery_po' => 0,
    'partially_received_po' => 0,
    'critical_materials' => 0
];

$pending_pr_result = mysqli_query($conn, "SELECT COUNT(*) AS count FROM purchase_requisitions pr WHERE pr.status = 'pending'" . ($seller_scope_id !== null ? " AND {$partner_pr_scope_sql}" : ""));
if ($pending_pr_result && ($row = mysqli_fetch_assoc($pending_pr_result))) {
    $mrp_kpis['pending_pr'] = (int)$row['count'];
}

$approved_pr_result = mysqli_query($conn, "SELECT COUNT(*) AS count FROM purchase_requisitions pr WHERE pr.status = 'approved'" . ($seller_scope_id !== null ? " AND {$partner_pr_scope_sql}" : ""));
if ($approved_pr_result && ($row = mysqli_fetch_assoc($approved_pr_result))) {
    $mrp_kpis['approved_pr'] = (int)$row['count'];
}

$open_po_result = mysqli_query($conn, "SELECT COUNT(*) AS count FROM purchase_orders po WHERE po.status IN ('pending', 'ordered', 'partially_received')" . ($seller_scope_id !== null ? " AND {$partner_po_scope_sql}" : ""));
if ($open_po_result && ($row = mysqli_fetch_assoc($open_po_result))) {
    $mrp_kpis['open_po'] = (int)$row['count'];
}

$awaiting_delivery_po_result = mysqli_query($conn, "SELECT COUNT(*) AS count FROM purchase_orders po WHERE po.status IN ('pending', 'ordered')" . ($seller_scope_id !== null ? " AND {$partner_po_scope_sql}" : ""));
if ($awaiting_delivery_po_result && ($row = mysqli_fetch_assoc($awaiting_delivery_po_result))) {
    $mrp_kpis['awaiting_delivery_po'] = (int)$row['count'];
}

$partial_po_result = mysqli_query($conn, "SELECT COUNT(*) AS count FROM purchase_orders po WHERE po.status = 'partially_received'" . ($seller_scope_id !== null ? " AND {$partner_po_scope_sql}" : ""));
if ($partial_po_result && ($row = mysqli_fetch_assoc($partial_po_result))) {
    $mrp_kpis['partially_received_po'] = (int)$row['count'];
}

$critical_material_result = mysqli_query($conn, "SELECT COUNT(*) AS count FROM materials m WHERE m.current_stock <= m.min_level" . ($seller_scope_id !== null ? " AND {$partner_material_scope_sql}" : ""));
if ($critical_material_result && ($row = mysqli_fetch_assoc($critical_material_result))) {
    $mrp_kpis['critical_materials'] = (int)$row['count'];
}

$material_shortages = [];
$shortage_result = mysqli_query($conn, "
    SELECT m.id, m.name, m.unit, m.current_stock, m.min_level, GREATEST(m.min_level - m.current_stock, 0) AS shortage
    FROM materials m
    WHERE m.current_stock <= m.min_level" . ($seller_scope_id !== null ? "
      AND {$partner_material_scope_sql}" : "") . "
    ORDER BY shortage DESC, name ASC
    LIMIT 6
");
if ($shortage_result) {
    while ($row = mysqli_fetch_assoc($shortage_result)) {
        $material_shortages[] = $row;
    }
}

$insights_service = new DSSInsightsService($conn);
$forecast_summary = safeMrpDssCall(function () use ($insights_service) {
    return $insights_service->getForecastingSummary(7);
}, ['predicted_orders' => 0, 'avg_confidence' => 0]);

$decision_brief = safeMrpDssCall(function () use ($insights_service) {
    return $insights_service->generateDecisionBrief(21);
}, []);

$procurement_actions = [];
if ($mrp_kpis['critical_materials'] > 0) {
    $procurement_actions[] = "Fast-track PR approval for {$mrp_kpis['critical_materials']} low-stock material(s).";
}
if ($mrp_kpis['partially_received_po'] > 0) {
    $procurement_actions[] = "Follow up {$mrp_kpis['partially_received_po']} partially received PO(s) to prevent production delays.";
}
if (($forecast_summary['predicted_orders'] ?? 0) > 0 && ($forecast_summary['avg_confidence'] ?? 0) >= 70) {
    $forecast_orders = number_format((float)$forecast_summary['predicted_orders'], 0);
    $procurement_actions[] = "Plan supply for about {$forecast_orders} forecasted orders over the next 7 days.";
}
if (empty($procurement_actions)) {
    $procurement_actions[] = "Procurement flow is stable. Keep weekly review cadence and monitor deliveries.";
}

$next_approved_pr_id = 0;
$next_approved_pr_result = mysqli_query($conn, "SELECT pr.id FROM purchase_requisitions pr WHERE pr.status = 'approved'" . ($seller_scope_id !== null ? " AND {$partner_pr_scope_sql}" : "") . " ORDER BY pr.created_at ASC LIMIT 1");
if ($next_approved_pr_result && ($row = mysqli_fetch_assoc($next_approved_pr_result))) {
    $next_approved_pr_id = (int)$row['id'];
}

// Guided workflow setup for smoother step-by-step processing.
$workflow_steps = [
    [
        'key' => 'identify_needs',
        'title' => 'Identify Needs',
        'icon' => 'fas fa-search',
        'description' => 'Review low-stock materials and shortages.',
        'count' => $mrp_kpis['critical_materials'],
        'count_label' => 'material(s) low',
        'tab' => 'low_stock',
        'action_url' => '?tab=low_stock',
        'action_label' => 'Review Needs'
    ],
    [
        'key' => 'create_pr',
        'title' => 'Create Requisition',
        'icon' => 'fas fa-file-alt',
        'description' => 'Create PR for needed materials.',
        'count' => $mrp_kpis['critical_materials'],
        'count_label' => 'need PR action',
        'tab' => 'requisitions',
        'action_url' => '?tab=requisitions&open_pr=1',
        'action_label' => 'Create PR'
    ],
    [
        'key' => 'approve_pr',
        'title' => 'Approve PR',
        'icon' => 'fas fa-user-check',
        'description' => 'Approve or reject pending requisitions.',
        'count' => $mrp_kpis['pending_pr'],
        'count_label' => 'pending approval',
        'tab' => 'requisitions',
        'action_url' => '?tab=requisitions',
        'action_label' => 'Review Pending PR'
    ],
    [
        'key' => 'create_po',
        'title' => 'Create PO',
        'icon' => 'fas fa-shopping-cart',
        'description' => 'Convert approved PR into purchase orders.',
        'count' => $mrp_kpis['approved_pr'],
        'count_label' => 'approved PR ready',
        'tab' => 'requisitions',
        'action_url' => ($seller_scope_id === null && $next_approved_pr_id > 0) ? ('purchase_order.php?pr_id=' . $next_approved_pr_id) : '?tab=requisitions',
        'action_label' => 'Generate PO'
    ],
    [
        'key' => 'delivery_followup',
        'title' => 'Track Delivery',
        'icon' => 'fas fa-truck',
        'description' => 'Monitor supplier deliveries in transit.',
        'count' => $mrp_kpis['awaiting_delivery_po'],
        'count_label' => 'PO awaiting delivery',
        'tab' => 'purchase_orders',
        'action_url' => '?tab=purchase_orders',
        'action_label' => 'Track Delivery'
    ],
    [
        'key' => 'inspect_receive',
        'title' => 'Inspect & Receive',
        'icon' => 'fas fa-clipboard-check',
        'description' => 'Inspect arrivals and receive stock.',
        'count' => $mrp_kpis['open_po'],
        'count_label' => 'PO to inspect/receive',
        'tab' => 'purchase_orders',
        'action_url' => '?tab=purchase_orders&focus=inspect',
        'action_label' => 'Open Receiving'
    ]
];

$next_workflow_step = null;
foreach ($workflow_steps as $step) {
    if ((int)$step['count'] > 0) {
        $next_workflow_step = $step;
        break;
    }
}

foreach ($workflow_steps as &$step) {
    if ((int)$step['count'] <= 0) {
        $step['state'] = 'done';
    } elseif ($next_workflow_step && $step['key'] === $next_workflow_step['key']) {
        $step['state'] = 'current';
    } else {
        $step['state'] = 'pending';
    }
}
unset($step);

$valid_tabs = ['requisitions', 'purchase_orders', 'low_stock', 'suppliers'];
$requested_tab = $_GET['tab'] ?? '';
if (!in_array($requested_tab, $valid_tabs, true)) {
    $requested_tab = '';
}

if ($requested_tab !== '') {
    $tab = $requested_tab;
} elseif ($next_workflow_step) {
    $tab = $next_workflow_step['tab'];
} else {
    $tab = 'requisitions';
}

$open_pr_modal = (isset($_GET['open_pr']) && $_GET['open_pr'] === '1');
$focus_receiving_queue = (isset($_GET['focus']) && $_GET['focus'] === 'inspect');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Procurement - Lechon Delights</title>
    <link rel="stylesheet" href="../font_awesome/css/all.css">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="ui-refresh.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .nav-tabs .nav-link.active { color: #c62828; border-color: #c62828 #c62828 #fff; }
        .step-indicator { display: flex; justify-content: space-between; margin-bottom: 20px; font-size: 12px; color: #666; }
        .step { text-align: center; position: relative; flex: 1; }
        .step.active { color: #c62828; font-weight: bold; }
        .step i { font-size: 20px; display: block; margin-bottom: 5px; }
        .insight-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin-bottom: 16px; }
        .insight-card { background: #fff; border: 1px solid #e9ecef; border-radius: 10px; padding: 12px 14px; }
        .insight-label { color: #6c757d; font-size: 12px; margin-bottom: 6px; }
        .insight-value { font-size: 22px; font-weight: 700; color: #1f2937; }
        .decision-panel { position: relative; background: linear-gradient(180deg, #ffffff 0%, #f9fbff 100%); border: 1px solid #e8edf3; border-radius: 16px; padding: 16px; margin-bottom: 18px; overflow: hidden; }
        .decision-panel::before { content: ""; position: absolute; inset: 0 auto auto 0; width: 100%; height: 4px; background: linear-gradient(90deg, #c62828, #ef4444); }
        .decision-panel .decision-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .decision-panel .decision-actions .btn { border-radius: 999px; font-weight: 600; padding: 0.35rem 0.75rem; }
        .decision-panel ul { margin: 0; padding: 0; list-style: none; display: grid; gap: 8px; }
        .decision-panel li { margin: 0; background: #fff7f7; border: 1px solid #fecaca; border-radius: 10px; padding: 10px 12px 10px 34px; line-height: 1.45; position: relative; }
        .decision-panel li::before { content: "\f135"; font-family: "Font Awesome 6 Free", "Font Awesome 5 Free"; font-weight: 900; position: absolute; left: 12px; top: 10px; color: #dc2626; font-size: 0.78rem; }
        .workflow-panel { background: #fff; border: 1px solid #e9ecef; border-radius: 10px; padding: 14px; margin-bottom: 18px; }
        .workflow-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; margin-top: 10px; }
        .workflow-step-card { border: 1px solid #e9ecef; border-radius: 10px; padding: 12px; background: #fff; display: flex; flex-direction: column; gap: 8px; min-height: 170px; }
        .workflow-step-card.current { border-color: #c62828; box-shadow: 0 0 0 2px rgba(198, 40, 40, 0.08); }
        .workflow-step-card.done { border-color: #28a745; background: #f7fff9; }
        .workflow-step-card.pending { border-color: #f1f3f5; }
        .workflow-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
        .workflow-step-title { font-weight: 700; margin: 0; font-size: 14px; }
        .workflow-step-desc { margin: 0; font-size: 12px; color: #6c757d; }
        .workflow-step-meta { font-size: 12px; color: #495057; }
        .workflow-badge { font-size: 11px; padding: 4px 8px; border-radius: 999px; display: inline-block; }
        .workflow-badge.done { background: #d4edda; color: #155724; }
        .workflow-badge.current { background: #fde2e2; color: #9f1d1d; }
        .workflow-badge.pending { background: #f1f3f5; color: #495057; }
        .workflow-focus { box-shadow: 0 0 0 3px rgba(198, 40, 40, 0.25) !important; border-radius: 8px; animation: workflowPulse 1.1s ease-in-out infinite alternate; }
        @keyframes workflowPulse { from { transform: scale(1); } to { transform: scale(1.04); } }

        /* MRP page styling enhancements */
        .mrp-page .insight-card {
            position: relative;
            overflow: hidden;
            border-radius: 14px;
            box-shadow: 0 10px 22px rgba(15, 23, 42, 0.05);
        }

        .mrp-page .insight-card::before {
            content: "";
            position: absolute;
            inset: 0 auto auto 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, #c62828, #ef5350);
        }

        .mrp-page .decision-panel,
        .mrp-page .workflow-panel {
            border-radius: 14px;
            box-shadow: 0 10px 24px rgba(17, 24, 39, 0.06);
        }

        .mrp-page .workflow-step-card {
            border-width: 1px;
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .mrp-page .workflow-step-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 22px rgba(15, 23, 42, 0.12);
        }

        .mrp-page .nav-tabs {
            border-bottom: 1px solid #e8edf3;
            margin-bottom: 14px !important;
            gap: 6px;
        }

        .mrp-page .nav-tabs .nav-link {
            border-radius: 10px 10px 0 0;
            font-weight: 600;
            color: #475569;
            border: 1px solid transparent;
        }

        .mrp-page .nav-tabs .nav-link.active {
            background: #fff;
            color: #111827;
            border-color: #e8edf3 #e8edf3 #fff;
        }

        .mrp-page .tab-content {
            background: #fff;
            border: 1px solid #e8edf3;
            border-radius: 14px;
            box-shadow: 0 10px 24px rgba(17, 24, 39, 0.05);
            padding: 16px;
        }

        .mrp-page .tab-pane h4 {
            font-weight: 700;
            color: #0f172a;
        }

        body.dark-mode .mrp-page .decision-panel {
            background: linear-gradient(180deg, #2d2d2d 0%, #252525 100%) !important;
            border-color: var(--border-color-dark) !important;
        }

        body.dark-mode .mrp-page .decision-panel li {
            background: rgba(220, 38, 38, 0.1);
            border-color: #7f1d1d;
        }

        body.dark-mode .mrp-page .decision-panel li::before {
            color: #f87171;
        }

        .mrp-page .admin-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            overflow: hidden;
            border-radius: 12px;
        }

        .mrp-page .admin-table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border-bottom: 1px solid #e8edf3;
        }

        .mrp-page .admin-table th,
        .mrp-page .admin-table td {
            padding: 11px 12px;
            vertical-align: middle;
        }

        .mrp-page .admin-table tbody tr:nth-child(even) {
            background: #fcfdff;
        }

        .mrp-page .admin-table tbody tr:hover {
            background: #f7fafc;
        }

        .mrp-page .btn-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #dbe4ef;
            background: #fff;
            color: #334155;
            transition: all 0.2s ease;
        }

        .mrp-page .btn-icon:hover {
            transform: translateY(-1px);
            color: #c62828;
            border-color: #e3b4b4;
        }

        @media (max-width: 768px) {
            .mrp-page .workflow-grid { grid-template-columns: 1fr; }
            .mrp-page .tab-content { padding: 12px; }
            .mrp-page .tab-pane .d-flex.justify-content-between { gap: 8px; align-items: flex-start !important; }
        }
        @media (max-width: 768px) {
            .workflow-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="admin-polish mrp-page">
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        <div class="admin-content">
            <div class="admin-topbar">
                <div class="topbar-content">
                    <h1>Procurement</h1>
                    <div class="admin-profile">
                        <span><?php echo htmlspecialchars($admin_info['full_name']); ?></span>
                        <i class="fas fa-user-circle"></i>
                    </div>
                </div>
            </div>
            
            <div class="admin-main">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <div class="insight-grid">
                    <div class="insight-card">
                        <div class="insight-label">Pending Requisitions</div>
                        <div class="insight-value"><?php echo number_format($mrp_kpis['pending_pr']); ?></div>
                    </div>
                    <div class="insight-card">
                        <div class="insight-label">Approved PR (For PO)</div>
                        <div class="insight-value"><?php echo number_format($mrp_kpis['approved_pr']); ?></div>
                    </div>
                    <div class="insight-card">
                        <div class="insight-label">Open Purchase Orders</div>
                        <div class="insight-value"><?php echo number_format($mrp_kpis['open_po']); ?></div>
                    </div>
                    <div class="insight-card">
                        <div class="insight-label">Partially Received PO</div>
                        <div class="insight-value"><?php echo number_format($mrp_kpis['partially_received_po']); ?></div>
                    </div>
                    <div class="insight-card">
                        <div class="insight-label">Low Stock Materials</div>
                        <div class="insight-value"><?php echo number_format($mrp_kpis['critical_materials']); ?></div>
                    </div>
                    <div class="insight-card">
                        <div class="insight-label">7-Day Forecasted Orders</div>
                        <div class="insight-value"><?php echo number_format((float)($forecast_summary['predicted_orders'] ?? 0), 0); ?></div>
                    </div>
                </div>

                <div class="decision-panel">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <h5 class="mb-0"><i class="fas fa-clipboard-list text-danger me-1"></i> DSS Procurement Focus</h5>
                        <div class="decision-actions">
                            <a href="inventory.php" class="btn btn-sm btn-outline-primary"><i class="fas fa-boxes me-1"></i>Inventory</a>
                            <?php if ($seller_scope_id === null): ?>
                                <a href="forecasting_dashboard.php" class="btn btn-sm btn-outline-success"><i class="fas fa-chart-line me-1"></i>Forecasting</a>
                                <a href="dss_reports.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-alt me-1"></i>DSS Report</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <ul class="mt-3">
                        <?php foreach ($procurement_actions as $action): ?>
                            <li><?php echo htmlspecialchars($action); ?></li>
                        <?php endforeach; ?>
                        <?php foreach ($material_shortages as $item): ?>
                            <li>
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong> is below minimum by
                                <strong><?php echo number_format((float)$item['shortage'], 2); ?> <?php echo htmlspecialchars($item['unit']); ?></strong>.
                            </li>
                        <?php endforeach; ?>
                        <?php if (!empty($decision_brief)): ?>
                            <li>
                                DSS priority: <strong><?php echo htmlspecialchars($decision_brief[0]['headline']); ?></strong>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="workflow-panel">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="mb-0"><i class="fas fa-route text-primary me-1"></i> Guided MRP Workflow</h5>
                        <?php if ($next_workflow_step): ?>
                            <a href="<?php echo htmlspecialchars($next_workflow_step['action_url']); ?>" class="btn btn-sm btn-primary">
                                Continue Next Step: <?php echo htmlspecialchars($next_workflow_step['title']); ?>
                            </a>
                        <?php else: ?>
                            <span class="badge bg-success">All workflow steps are currently clear</span>
                        <?php endif; ?>
                    </div>
                    <div class="workflow-grid">
                        <?php foreach ($workflow_steps as $index => $step): ?>
                            <div class="workflow-step-card <?php echo htmlspecialchars($step['state']); ?>">
                                <div class="workflow-top">
                                    <p class="workflow-step-title">
                                        <?php echo ($index + 1); ?>. <?php echo htmlspecialchars($step['title']); ?>
                                    </p>
                                    <span class="workflow-badge <?php echo htmlspecialchars($step['state']); ?>">
                                        <?php echo strtoupper($step['state']); ?>
                                    </span>
                                </div>
                                <p class="workflow-step-desc">
                                    <i class="<?php echo htmlspecialchars($step['icon']); ?> me-1"></i>
                                    <?php echo htmlspecialchars($step['description']); ?>
                                </p>
                                <div class="workflow-step-meta">
                                    <strong><?php echo number_format((int)$step['count']); ?></strong> <?php echo htmlspecialchars($step['count_label']); ?>
                                </div>
                                <a href="<?php echo htmlspecialchars($step['action_url']); ?>" class="btn btn-sm <?php echo $step['state'] === 'current' ? 'btn-primary' : 'btn-outline-secondary'; ?> mt-auto">
                                    <?php echo htmlspecialchars($step['action_label']); ?>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <ul class="nav nav-tabs mb-4">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $tab === 'low_stock' ? 'active' : ''; ?>" href="?tab=low_stock">1. Identify Needs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $tab === 'requisitions' ? 'active' : ''; ?>" href="?tab=requisitions">2-4. Requisitions, Approval & PO</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $tab === 'purchase_orders' ? 'active' : ''; ?>" href="?tab=purchase_orders">5-6. Delivery & Receiving</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $tab === 'suppliers' ? 'active' : ''; ?>" href="?tab=suppliers">Support: Suppliers</a>
                    </li>
                </ul>

                <div class="tab-content">
                    
                    <!-- Purchase Requisitions Tab -->
                    <div class="tab-pane fade <?php echo $tab === 'requisitions' ? 'show active' : ''; ?>" id="requisitions">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4>Purchase Requisitions (PR)</h4>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#prModal"><i class="fas fa-plus"></i> Create Requisition</button>
                        </div>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>PR Number</th>
                                    <th>Date</th>
                                    <th>Requested By</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $pr_query = mysqli_query($conn, "SELECT pr.*, u.full_name FROM purchase_requisitions pr LEFT JOIN users u ON pr.requested_by = u.id" . ($seller_scope_id !== null ? " WHERE {$partner_pr_scope_sql}" : "") . " ORDER BY pr.created_at DESC");
                                if(mysqli_num_rows($pr_query) > 0):
                                    while($pr = mysqli_fetch_assoc($pr_query)):
                                        $status_color = match($pr['status']) {
                                            'pending' => 'warning',
                                            'approved' => 'success',
                                            'rejected' => 'danger',
                                            'po_created' => 'info',
                                            default => 'secondary'
                                        };
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($pr['pr_number']); ?></strong></td>
                                    <td><?php echo date('M d, Y', strtotime($pr['request_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($pr['full_name']); ?></td>
                                    <td><span class="badge bg-<?php echo $status_color; ?>"><?php echo strtoupper(str_replace('_', ' ', $pr['status'])); ?></span></td>
                                    <td>
                                        <?php if($pr['status'] === 'pending'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="pr_id" value="<?php echo $pr['id']; ?>">
                                                <button type="submit" name="action" value="approve_pr" class="btn btn-sm btn-success" title="Approve"><i class="fas fa-check"></i></button>
                                                <button type="submit" name="action" value="reject_pr" class="btn btn-sm btn-danger" title="Reject"><i class="fas fa-times"></i></button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if($pr['status'] === 'approved' && $seller_scope_id === null): ?>
                                            <a href="purchase_order.php?pr_id=<?php echo $pr['id']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-file-contract"></i> Create PO</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                    <tr><td colspan="5" class="text-center text-muted">No requisitions found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Purchase Orders Tab -->
                    <div class="tab-pane fade <?php echo $tab === 'purchase_orders' ? 'show active' : ''; ?>" id="purchase_orders">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4>Purchase Orders (PO)</h4>
                            <?php if ($seller_scope_id === null): ?>
                                <a href="purchase_order.php" class="btn btn-outline-primary"><i class="fas fa-plus"></i> Direct PO (No PR)</a>
                            <?php endif; ?>
                        </div>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>PO Number</th>
                                    <th>Supplier</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $po_query = mysqli_query($conn, "SELECT po.*, s.name as supplier_name FROM purchase_orders po LEFT JOIN suppliers s ON po.supplier_id = s.id" . ($seller_scope_id !== null ? " WHERE {$partner_po_scope_sql}" : "") . " ORDER BY po.order_date DESC");
                                if(mysqli_num_rows($po_query) > 0):
                                    while($po = mysqli_fetch_assoc($po_query)):
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($po['po_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($po['supplier_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($po['order_date'])); ?></td>
                                    <td>&#8369;<?php echo number_format($po['total_amount'], 2); ?></td>
                                    <td><span class="status-badge badge-<?php echo str_replace('_', '-', $po['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $po['status'])); ?></span></td>
                                    <td>
                                        <?php if ($seller_scope_id === null): ?>
                                            <a href="purchase_order.php?id=<?php echo $po['id']; ?>" class="btn-icon" title="View/Edit"><i class="fas fa-eye"></i></a>
                                        <?php endif; ?>
                                        <?php if ($po['status'] !== 'completed' && $po['status'] !== 'cancelled'): ?>
                                        <button class="btn-icon" title="Inspect & Receive" data-bs-toggle="modal" data-bs-target="#receiveStockModal" onclick="loadReceiveModal(<?php echo $po['id']; ?>)"><i class="fas fa-box-open"></i></button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                    <tr><td colspan="6" class="text-center text-muted">No purchase orders found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Low Stock Tab -->
                    <div class="tab-pane fade <?php echo $tab === 'low_stock' ? 'show active' : ''; ?>" id="low_stock">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4>Inventory Needs (Low Stock)</h4>
                            <?php if ($seller_scope_id === null): ?>
                                <a href="materials.php" class="btn btn-outline-primary"><i class="fas fa-boxes"></i> Manage All Materials</a>
                            <?php endif; ?>
                        </div>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Material</th>
                                    <th>Current Stock</th>
                                    <th>Min. Level</th>
                                    <th>Suggested Qty</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $low_stock_query = mysqli_query($conn, "SELECT m.* FROM materials m WHERE m.current_stock <= m.min_level" . ($seller_scope_id !== null ? " AND {$partner_material_scope_sql}" : "") . " ORDER BY m.name");
                                if(mysqli_num_rows($low_stock_query) > 0):
                                    while($mat = mysqli_fetch_assoc($low_stock_query)):
                                        $suggested_qty = max(0, (float)$mat['min_level'] - (float)$mat['current_stock']);
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($mat['name']); ?></td>
                                    <td class="text-danger fw-bold"><?php echo number_format($mat['current_stock'], 2) . ' ' . $mat['unit']; ?></td>
                                    <td><?php echo number_format($mat['min_level'], 2) . ' ' . $mat['unit']; ?></td>
                                    <td><strong><?php echo number_format($suggested_qty, 2) . ' ' . $mat['unit']; ?></strong></td>
                                    <td>
                                        <button class="btn btn-sm btn-warning" onclick="openPRModalWithItem(<?php echo $mat['id']; ?>, <?php echo number_format($suggested_qty, 2, '.', ''); ?>)">
                                            <i class="fas fa-file-alt"></i> Create PR
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                    <tr><td colspan="5" class="text-center text-muted">All material stocks are sufficient.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Suppliers Tab -->
                    <div class="tab-pane fade <?php echo $tab === 'suppliers' ? 'show active' : ''; ?>" id="suppliers">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4>Suppliers</h4>
                            <?php if ($seller_scope_id === null): ?>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#supplierModal" onclick="resetSupplierForm()"><i class="fas fa-plus"></i> Add Supplier</button>
                            <?php endif; ?>
                        </div>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Contact Person</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $suppliers_query = mysqli_query($conn, "SELECT s.* FROM suppliers s" . ($seller_scope_id !== null ? " WHERE {$partner_supplier_scope_sql}" : "") . " ORDER BY s.name");
                                if(mysqli_num_rows($suppliers_query) > 0):
                                    while($sup = mysqli_fetch_assoc($suppliers_query)):
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($sup['name']); ?></td>
                                    <td><?php echo htmlspecialchars($sup['contact_person']); ?></td>
                                    <td><?php echo htmlspecialchars($sup['email']); ?></td>
                                    <td><?php echo htmlspecialchars($sup['phone']); ?></td>
                                    <td>
                                        <?php if ($seller_scope_id === null): ?>
                                            <button class="btn-icon" title="Edit" onclick='editSupplier(<?php echo json_encode($sup); ?>)'><i class="fas fa-edit"></i></button>
                                        <?php else: ?>
                                            <span class="text-muted">Read-only</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                    <tr><td colspan="5" class="text-center text-muted">No suppliers found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- PR Modal -->
    <div class="modal fade" id="prModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Create Purchase Requisition</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_pr">
                        <div class="mb-3">
                            <label>Notes / Purpose</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Weekly restocking for kitchen"></textarea>
                        </div>
                        <h6>Items Needed</h6>
                        <table class="table table-sm" id="prItemsTable">
                            <thead>
                                <tr>
                                    <th>Material</th>
                                    <th width="150">Quantity</th>
                                    <th width="50"></th>
                                </tr>
                            </thead>
                            <tbody id="prItemsBody">
                                <tr>
                                    <td>
                                        <select name="material_id[]" class="form-select" required>
                                            <option value="">-- Select Material --</option>
                                            <?php foreach($materials_list as $m): ?>
                                                <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['name']) . ' (' . $m['unit'] . ')'; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><input type="number" name="quantity[]" class="form-control" step="0.01" required></td>
                                    <td><button type="button" class="btn btn-sm btn-danger remove-row"><i class="fas fa-times"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-sm btn-secondary" id="addPrItemRow"><i class="fas fa-plus"></i> Add Item</button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Submit Requisition</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Supplier Modal -->
    <div class="modal fade" id="supplierModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="supplierModalTitle">Add Supplier</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="save_supplier">
                        <input type="hidden" name="supplier_id" id="supplier_id">
                        <div class="mb-3"><label>Name</label><input type="text" name="name" id="s_name" class="form-control" required></div>
                        <div class="mb-3"><label>Contact Person</label><input type="text" name="contact_person" id="s_contact" class="form-control"></div>
                        <div class="mb-3"><label>Email</label><input type="email" name="email" id="s_email" class="form-control"></div>
                        <div class="mb-3"><label>Phone</label><input type="text" name="phone" id="s_phone" class="form-control"></div>
                        <div class="mb-3"><label>Address</label><textarea name="address" id="s_address" class="form-control" rows="2"></textarea></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Supplier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Receive Stock Modal -->
    <div class="modal fade" id="receiveStockModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Inspect & Receive Delivery</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="receiveStockBody">
                    <!-- Content loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <script src="../js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/jquery-3.7.1.min.js"></script>
    <script>
        function resetSupplierForm() {
            document.getElementById('supplierModalTitle').innerText = 'Add Supplier';
            document.getElementById('supplier_id').value = '';
            document.getElementById('s_name').value = '';
            document.getElementById('s_contact').value = '';
            document.getElementById('s_email').value = '';
            document.getElementById('s_phone').value = '';
            document.getElementById('s_address').value = '';
        }

        function editSupplier(data) {
            document.getElementById('supplierModalTitle').innerText = 'Edit Supplier';
            document.getElementById('supplier_id').value = data.id;
            document.getElementById('s_name').value = data.name;
            document.getElementById('s_contact').value = data.contact_person;
            document.getElementById('s_email').value = data.email;
            document.getElementById('s_phone').value = data.phone;
            document.getElementById('s_address').value = data.address;
            new bootstrap.Modal(document.getElementById('supplierModal')).show();
        }

        function loadReceiveModal(poId) {
            $('#receiveStockBody').html('<p>Loading...</p>');
            $.get('get_po_details.php?id=' + poId + '&view=receive', function(data) {
                $('#receiveStockBody').html(data);
            });
        }

        // PR Modal Logic
        const prModal = new bootstrap.Modal(document.getElementById('prModal'));
        const shouldOpenPrModal = <?php echo $open_pr_modal ? 'true' : 'false'; ?>;
        const shouldFocusReceivingQueue = <?php echo $focus_receiving_queue ? 'true' : 'false'; ?>;

        if (shouldOpenPrModal) {
            prModal.show();
        }

        if (shouldFocusReceivingQueue) {
            const firstReceiveBtn = document.querySelector('#purchase_orders button[onclick^="loadReceiveModal"]');
            if (firstReceiveBtn) {
                firstReceiveBtn.classList.add('workflow-focus');
                firstReceiveBtn.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
        
        function openPRModalWithItem(materialId, suggestedQty = 1) {
            prModal.show();
            // Auto-select the item and suggest requisition quantity based on shortage.
            const firstRow = document.querySelector('#prItemsBody tr');
            if (!firstRow) return;

            const firstSelect = firstRow.querySelector('select');
            const firstQty = firstRow.querySelector('input[name="quantity[]"]');

            if (firstSelect) firstSelect.value = materialId;
            if (firstQty) firstQty.value = (Number(suggestedQty) > 0 ? Number(suggestedQty) : 1);
        }

        document.getElementById('addPrItemRow').addEventListener('click', function() {
            const row = document.querySelector('#prItemsBody tr').cloneNode(true);
            row.querySelector('input').value = '';
            document.getElementById('prItemsBody').appendChild(row);
        });

        document.getElementById('prItemsBody').addEventListener('click', function(e) {
            if(e.target.closest('.remove-row')) {
                if(document.querySelectorAll('#prItemsBody tr').length > 1) {
                    e.target.closest('tr').remove();
                }
            }
        });
    </script>
</body>
</html>
