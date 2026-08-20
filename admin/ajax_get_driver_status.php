<?php
session_start();
require_once 'auth.php';
checkAdminAccess();
require_once '../includes/config.php';

header('Content-Type: application/json');

// On-Delivery Drivers
$on_delivery_drivers_query = "
    SELECT 
        e.id as employee_id,
        e.first_name,
        e.last_name,
        lt.current_status,
        o.order_number
    FROM employees e
    JOIN logistics_tracking lt ON e.id = lt.driver_id
    JOIN orders o ON lt.order_id = o.id
    WHERE e.department_id = (SELECT id FROM departments WHERE department_name = 'Delivery' LIMIT 1)
    AND lt.current_status IN ('assigned', 'picked_up', 'on_the_way', 'arriving')
    ORDER BY e.first_name, lt.created_at DESC;
";
$on_delivery_result = mysqli_query($conn, $on_delivery_drivers_query);
$on_delivery_drivers = [];
if ($on_delivery_result) {
    while ($row = mysqli_fetch_assoc($on_delivery_result)) {
        $on_delivery_drivers[] = $row;
    }
}

// Available Drivers
$available_drivers_query = "
    SELECT e.id, e.first_name, e.last_name
    FROM employees e
    JOIN departments d ON e.department_id = d.id
    WHERE e.status = 'active' 
    AND d.department_name = 'Delivery'
    AND e.id NOT IN (
        SELECT DISTINCT lt.driver_id 
        FROM logistics_tracking lt 
        WHERE lt.driver_id IS NOT NULL 
        AND lt.current_status IN ('assigned', 'picked_up', 'on_the_way', 'arriving')
    )
    ORDER BY e.first_name ASC;
";
$available_drivers_result = mysqli_query($conn, $available_drivers_query);
$available_drivers = [];
if ($available_drivers_result) {
    while ($row = mysqli_fetch_assoc($available_drivers_result)) {
        $available_drivers[] = $row;
    }
}

mysqli_close($conn);

echo json_encode([
    'success' => true,
    'on_delivery' => $on_delivery_drivers,
    'available' => $available_drivers
]);
?>