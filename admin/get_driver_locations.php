<?php
session_start();
require_once '../admin/auth.php';
checkAdminAccess();
require_once '../includes/config.php';
requirePermission('logistics.view');

header('Content-Type: application/json');
$current_user_id = (int)($_SESSION['user_id'] ?? 0);
$is_partner_scoped_admin = isApprovedFranchiseSellerAccount($conn, $current_user_id);
$seller_scope_id = $is_partner_scoped_admin ? getFranchiseSellerScopeOwnerId($conn, $current_user_id) : null;

// This query gets the single most recent location for each active driver.
// It avoids plotting multiple old locations for the same driver.
$partner_scope_sql_latest = '';
$partner_scope_sql_outer = '';
if ($seller_scope_id !== null) {
    $scope_exists_condition = "
        EXISTS (
            SELECT 1
            FROM order_items oi_scope
            INNER JOIN products p_scope
                ON (oi_scope.product_id = p_scope.product_id OR oi_scope.product_id = CAST(p_scope.id AS CHAR))
            WHERE oi_scope.order_id = %s.order_id
              AND p_scope.seller_id = " . (int)$seller_scope_id . "
        )";
    $partner_scope_sql_latest = " AND " . sprintf($scope_exists_condition, 'lt_scope');
    $partner_scope_sql_outer = " WHERE " . sprintf($scope_exists_condition, 'lt');
}

$query = "
    SELECT 
        lt.driver_id,
        lt.driver_name,
        lt.current_latitude,
        lt.current_longitude,
        lt.last_location_update,
        o.order_number,
        o.delivery_address
    FROM logistics_tracking lt
    INNER JOIN (
        SELECT driver_id, MAX(last_location_update) as max_update
        FROM logistics_tracking lt_scope
        WHERE lt_scope.current_status IN ('assigned', 'picked_up', 'on_the_way', 'arriving')
        AND lt_scope.driver_id IS NOT NULL AND lt_scope.current_latitude IS NOT NULL AND lt_scope.current_longitude IS NOT NULL
        {$partner_scope_sql_latest}
        GROUP BY driver_id
    ) as latest ON lt.driver_id = latest.driver_id AND lt.last_location_update = latest.max_update
    JOIN orders o ON lt.order_id = o.id
    {$partner_scope_sql_outer}
";

$result = mysqli_query($conn, $query);
$locations = mysqli_fetch_all($result, MYSQLI_ASSOC);

echo json_encode(['success' => true, 'locations' => $locations]);
mysqli_close($conn);
