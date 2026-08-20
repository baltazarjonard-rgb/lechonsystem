<?php
// Admin authentication check with RBAC support
// Include RBAC if not already included
if (!function_exists('hasPermission')) {
    require_once __DIR__ . '/../includes/rbac.php';
}

/**
 * Ensure session exists before reading/writing auth state.
 * @return void
 */
function ensureAdminSessionStarted() {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
}

/**
 * Checks if the current request is an AJAX request.
 * @return bool
 */

function isAjaxRequest() {
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    $accept_header = $_SERVER['HTTP_ACCEPT'] ?? '';
    $content_type = $_SERVER['CONTENT_TYPE'] ?? '';
    $expects_json = strpos($accept_header, 'application/json') !== false;
    $sends_json = stripos($content_type, 'application/json') !== false;

    return $is_ajax || $expects_json || $sends_json;
}

/**
 * Denies access to the page, handling both regular and AJAX requests appropriately.
 * @param string $message The error message to display or return.
 * @return void
 */
function denyAdminAccess($message = 'Access Denied: You do not have permission to access this resource.') {
    ensureAdminSessionStarted();

    if (isAjaxRequest()) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $message
        ]);
        exit;
    }

    $_SESSION['error'] = $message;
    $current_script = str_replace('\\', '/', (string)($_SERVER['PHP_SELF'] ?? ''));
    $redirect_target = (strpos($current_script, '/super_admin/') !== false) ? '../admin/index.php' : 'index.php';
    header('Location: ' . $redirect_target);
    exit;
}

/**
 * Handle unauthorized admin access for both AJAX and regular requests.
 * @param string $message
 * @return void
 */
function denyAdminBackofficeEntry($message = 'Access Denied: Unauthorized access.') {
    if (isAjaxRequest()) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $message,
            'redirect' => '../index.php?error=unauthorized'
        ]);
        exit;
    }

    header("Location: ../index.php?error=unauthorized");
    exit;
}

/**
 * Lightweight fallback check using cached permission names.
 * @return bool
 */
function sessionHasBackofficePermissionHint() {
    $permissions = getSessionPermissions();
    if (empty($permissions)) {
        return false;
    }

    $allowed_modules = ['dashboard', 'orders', 'preorders', 'logistics', 'inventory', 'products', 'mrp', 'hr', 'payroll', 'finance', 'admin', 'forecasting'];
    foreach ($permissions as $permission) {
        if (!is_string($permission) || strpos($permission, '.') === false) {
            continue;
        }
        [$module] = explode('.', $permission, 2);
        if (in_array($module, $allowed_modules, true)) {
            return true;
        }
    }

    return false;
}

/**
 * Checks if the current user is an approved franchise partner account.
 * These accounts should be tenant-scoped inside admin modules.
 * @param mysqli $conn
 * @param int $user_id
 * @return bool
 */
function getFranchiseSellerScopeOwnerId($conn, $user_id) {
    $user_id = intval($user_id);
    if ($user_id <= 0 || !$conn) {
        return null;
    }

    static $cache = [];
    if (array_key_exists($user_id, $cache)) {
        return $cache[$user_id];
    }

    $query = "SELECT u.id
              FROM users u
              WHERE u.id = ?
                AND u.account_type = 'organization'
                AND EXISTS (
                    SELECT 1
                    FROM franchise_applications fa
                    WHERE fa.user_id = u.id
                      AND fa.status = 'approved'
                )
              LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        return $cache[$user_id] = null;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    if (!empty($row['id'])) {
        return $cache[$user_id] = (int)$row['id'];
    }

    // Partner-managed sub-users inherit the partner owner's seller scope.
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'partner_user_links'");
    if (!$table_check || mysqli_num_rows($table_check) <= 0) {
        return $cache[$user_id] = null;
    }

    $link_query = "SELECT pul.owner_user_id
                   FROM partner_user_links pul
                   INNER JOIN users owner_u ON owner_u.id = pul.owner_user_id
                   WHERE pul.managed_user_id = ?
                     AND owner_u.account_type = 'organization'
                     AND EXISTS (
                         SELECT 1
                         FROM franchise_applications fa
                         WHERE fa.user_id = pul.owner_user_id
                           AND fa.status = 'approved'
                     )
                   LIMIT 1";
    $link_stmt = mysqli_prepare($conn, $link_query);
    if (!$link_stmt) {
        return $cache[$user_id] = null;
    }
    mysqli_stmt_bind_param($link_stmt, "i", $user_id);
    mysqli_stmt_execute($link_stmt);
    $link_result = mysqli_stmt_get_result($link_stmt);
    $link_row = $link_result ? mysqli_fetch_assoc($link_result) : null;
    mysqli_stmt_close($link_stmt);

    if (!empty($link_row['owner_user_id'])) {
        return $cache[$user_id] = (int)$link_row['owner_user_id'];
    }

    return $cache[$user_id] = null;
}

function isApprovedFranchiseSellerAccount($conn, $user_id) {
    return getFranchiseSellerScopeOwnerId($conn, $user_id) !== null;
}

/**
 * Maps a PHP page filename to its corresponding module.
 * @deprecated This function is brittle. It's better to declare permissions directly on each page using requirePermission().
 * @param string $page_name The basename of the PHP file.
 * @return string|null The module name or null if not found.
 */
function getAdminModuleByPage($page_name) {
    $module_map = [
        'index.php' => 'dashboard',
        'super_admin_dashboard.php' => 'dashboard',
        'orders.php' => 'orders',
        'get_order_details.php' => 'orders',
        'reviews.php' => 'orders',
        'preorders.php' => 'preorders',
        'get_preorder_details.php' => 'preorders',
        'logistics.php' => 'logistics',
        'logistics_settings.php' => 'logistics',
        'assign_driver.php' => 'logistics',
        'cancel_delivery.php' => 'logistics',
        'update_delivery_status.php' => 'logistics',
        'products.php' => 'products',
        'inventory.php' => 'inventory',
        'get_inventory_details.php' => 'inventory',
        'get_inventory_history.php' => 'inventory',
        'mrp.php' => 'mrp',
        'materials.php' => 'mrp',
        'bom.php' => 'mrp',
        'hr.php' => 'hr',
        'employees.php' => 'hr',
        'departments.php' => 'hr',
        'attendance.php' => 'hr',
        'schedules.php' => 'hr',
        'leave_requests.php' => 'hr',
        'leave_balance.php' => 'hr',
        'performance.php' => 'hr',
        'recruitment.php' => 'hr',
        'candidates.php' => 'hr',
        'turnover.php' => 'hr',
        'hr_reports.php' => 'hr',
        'hr_migration_checker.php' => 'hr',
        'get_employee_details.php' => 'hr',
        'get_leave_details.php' => 'hr',
        'get_performance_details.php' => 'hr',
        'payroll.php' => 'payroll',
        'deductions.php' => 'payroll',
        'ajax_payroll.php' => 'payroll',
        'payslip_generation.php' => 'payroll',
        'view_payslip.php' => 'payroll',
        'send_payslip.php' => 'payroll',
        'get_payroll_details.php' => 'payroll',
        'get_payroll_details_for_approval.php' => 'payroll',
        'finance.php' => 'finance',
        'expenses.php' => 'finance',
        'users.php' => 'admin',
        'get_user_details.php' => 'admin',
        'rbac_management.php' => 'admin',
        'franchise_applications.php' => 'admin',
        'get_application_details.php' => 'admin',
        'statistics.php' => 'admin',
        'chat.php' => 'admin'
    ];

    return $module_map[$page_name] ?? null;
}

/**
 * Pages that should only be accessible by the super admin (system owner).
 * @return array
 */
function getSuperAdminOnlyAdminPages() {
    return [
        'super_admin_dashboard.php',
        'users.php',
        'get_user_details.php',
        'franchise_applications.php',
        'get_application_details.php',
        'user_business_management.php',
        'business_monitoring.php',
        'analytics_reports.php',
        'reports_complaints.php',
        'security_access_control.php',
        'activity_logs.php',
        'system_monitoring.php',
        'notification_center.php',
        'transactions_financial.php'
    ];
}

/**
 * Determines if the current admin page is restricted to super admin only.
 * @return bool
 */
function isCurrentPageSuperAdminOnly() {
    $current_page = basename($_SERVER['PHP_SELF'] ?? '');
    return in_array($current_page, getSuperAdminOnlyAdminPages(), true);
}

/**
 * Returns whether the current session user is super admin.
 * @param mysqli|null $conn
 * @param int $user_id
 * @return bool
 */
function sessionIsSuperAdmin($conn, $user_id) {
    $user_id = intval($user_id);
    if ($user_id <= 0) {
        return false;
    }

    if ($conn && function_exists('isSuperAdmin')) {
        return isSuperAdmin($conn, $user_id);
    }

    $role_name = strtolower(trim((string)($_SESSION['role_name'] ?? '')));
    return $role_name === 'super_admin';
}

/**
 * Enforces super-admin-only module access.
 * @param mysqli|null $conn
 * @param int $user_id
 * @return void
 */
function enforceSuperAdminOnlyPageAccess($conn, $user_id) {
    if (!isCurrentPageSuperAdminOnly()) {
        return;
    }

    if (!sessionIsSuperAdmin($conn, $user_id)) {
        denyAdminAccess('Access Denied: Only the system owner (super admin) can access this module.');
    }
}

/**
 * Gets the user's permissions from the session cache.
 * @return array
 */
function getSessionPermissions() {
    return (isset($_SESSION['permissions']) && is_array($_SESSION['permissions'])) ? $_SESSION['permissions'] : [];
}

/**
 * Checks if the user has any permission within a given module.
 * @param string $module_name The name of the module (e.g., 'orders').
 * @return bool
 */
function sessionHasModuleAccess($module_name) {
    $permissions = getSessionPermissions();
    foreach ($permissions as $permission) {
        if (strpos($permission, $module_name . '.') === 0) {
            return true;
        }
    }
    return false;
}

/**
 * Checks if the user has any write-level permission for a module.
 * @deprecated This is an insecure, broad check. Use specific permission checks like hasPermission($conn, $user_id, 'orders.create') instead.
 * @param string $module_name The name of the module.
 * @return bool
 */
function sessionHasModuleWriteAccess($module_name) {
    $permissions = getSessionPermissions();
    $write_actions = ['create', 'edit', 'delete', 'manage', 'assign', 'approve', 'update', 'generate'];

    foreach ($permissions as $permission) {
        if (strpos($permission, $module_name . '.') !== 0) {
            continue;
        }

        $parts = explode('.', $permission, 2);
        $action = $parts[1] ?? '';
        if (in_array($action, $write_actions, true)) {
            return true;
        }
    }
    return false;
}

/**
 * Enforces module-level access based on the current page.
 * @deprecated This function uses a brittle page-to-module mapping and broad permission checks. Use requirePermission() instead.
 * @return void
 */
function enforceCurrentPageModuleAccess() {
    if (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'super_admin') {
        return;
    }

    $permissions = getSessionPermissions();
    if (empty($permissions)) {
        // Prevent bypass for old sessions created before permission caching.
        if (isset($_SESSION['role_id']) && intval($_SESSION['role_id']) > 0) {
            denyAdminAccess('Session permissions are outdated. Please log out and log in again.');
        }
        return;
    }

    $page_name = basename($_SERVER['PHP_SELF'] ?? '');
    $module_name = getAdminModuleByPage($page_name);
    if (!$module_name) {
        return;
    }

    $request_method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $is_write_request = $request_method !== 'GET';

    if ($is_write_request) {
        if (!sessionHasModuleWriteAccess($module_name)) {
            denyAdminAccess('Access Denied: You only have view permissions for this module.');
        }
        return;
    }

    if (!sessionHasModuleAccess($module_name)) {
        denyAdminAccess('Access Denied: You do not have permission to access this module.');
    }
}

/**
 * The main function to check if a user is authenticated and authorized for the admin area.
 * It populates session with role and permission data.
 * @return void
 */
function checkAdminAccess() {
    ensureAdminSessionStarted();

    $user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
    if ($user_id <= 0) {
        if (isAjaxRequest()) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Session expired. Please log in again.', 'redirect' => '../login.php']);
            exit;
        }
        $request_uri = $_SERVER['REQUEST_URI'] ?? '/admin/';
        header("Location: ../login.php?redirect=" . urlencode($request_uri));
        exit;
    }

    $conn = (isset($GLOBALS['conn']) && $GLOBALS['conn']) ? $GLOBALS['conn'] : null;
    enforceSuperAdminOnlyPageAccess($conn, $user_id);

    $account_control_state = ($conn && function_exists('getUserAccountControlState'))
        ? getUserAccountControlState($conn, $user_id)
        : ['status' => 'active'];
    $account_control_status = strtolower(trim((string)($account_control_state['status'] ?? 'active')));
    if (in_array($account_control_status, ['suspended', 'banned'], true)) {
        $blocked_message = function_exists('getUserAccountControlMessage')
            ? getUserAccountControlMessage($account_control_state)
            : 'Your account cannot access the admin portal right now.';
        denyAdminBackofficeEntry($blocked_message);
    }

    if ($conn && isApprovedFranchiseSellerAccount($conn, $user_id)) {
        $current_page = basename($_SERVER['PHP_SELF'] ?? '');
        $partner_allowed_pages = [
            'index.php',
            'products.php',
            'orders.php',
            'get_order_details.php',
            'cancellations.php',
            'reviews.php',
            'preorders.php',
            'get_preorder_details.php',
            'ajax_update_preorder.php',
            'logistics.php',
            'assign_driver.php',
            'cancel_delivery.php',
            'update_delivery_status.php',
            'get_logistics_details.php',
            'get_driver_locations.php',
            'kiosk.php',
            'inventory.php',
            'get_inventory_details.php',
            'get_inventory_history.php',
            'mrp.php',
            'finance.php',
            'expenses.php',
            'forecasting_dashboard.php',
            'dss_reports.php',
            'statistics.php',
            'events.php',
            'rbac_management.php',
            'hr.php',
            'employees.php',
            'departments.php',
            'attendance.php',
            'schedules.php',
            'leave_requests.php',
            'leave_balance.php',
            'payroll.php',
            'deductions.php',
            'payslip_generation.php',
            'ajax_payroll.php',
            'view_payslip.php',
            'send_payslip.php',
            'performance.php',
            'recruitment.php',
            'candidates.php',
            'turnover.php',
            'hr_reports.php',
            'get_employee_details.php',
            'get_leave_details.php',
            'get_performance_details.php',
            'get_po_details.php',
            'get_products_for_kiosk.php',
            'create_walkin_order.php',
            'logout.php',
            'get_notifications.php'
        ];
        if (!in_array($current_page, $partner_allowed_pages, true)) {
            if (isAjaxRequest()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'This module is not available for partner admin accounts.',
                    'redirect' => 'products.php'
                ]);
                exit;
            }

            $_SESSION['error'] = 'This module is not available for partner admin accounts.';
            header("Location: products.php");
            exit;
        }

        if ($account_control_status === 'restricted') {
            $restricted_pages = [
                'index.php',
                'orders.php',
                'get_order_details.php',
                'cancellations.php',
                'reviews.php',
                'finance.php',
                'statistics.php',
                'logout.php',
                'get_notifications.php'
            ];
            $request_method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
            $is_safe_read_request = in_array($request_method, ['GET', 'HEAD'], true);

            if (!in_array($current_page, $restricted_pages, true) || !$is_safe_read_request) {
                $restricted_message = function_exists('getUserAccountControlMessage')
                    ? getUserAccountControlMessage($account_control_state)
                    : 'Your partner account is currently under restricted access.';

                if (isAjaxRequest()) {
                    http_response_code(403);
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => false,
                        'message' => $restricted_message,
                        'redirect' => 'index.php'
                    ]);
                    exit;
                }

                $_SESSION['error'] = $restricted_message;
                header("Location: index.php");
                exit;
            }
        }
    }

    $is_legacy_admin = isset($_SESSION['user_type']) && strtolower((string)$_SESSION['user_type']) === 'admin';
    $has_assigned_role = isset($_SESSION['role_id']) && intval($_SESSION['role_id']) > 0;
    $rbac_sync_interval = 300; // seconds
    $last_synced = isset($_SESSION['rbac_synced_at']) ? intval($_SESSION['rbac_synced_at']) : 0;
    $must_refresh_rbac = !isset($_SESSION['permissions'], $_SESSION['role_name'], $_SESSION['has_backoffice_access']) ||
        $last_synced <= 0 ||
        (time() - $last_synced) > $rbac_sync_interval;
    $has_rbac_backoffice_access = false;

    if (isset($GLOBALS['conn']) && $GLOBALS['conn'] && $must_refresh_rbac) {
        $has_rbac_backoffice_access = hasBackofficeAccess($GLOBALS['conn'], $user_id);
        $_SESSION['has_backoffice_access'] = $has_rbac_backoffice_access;

        $current_role = getUserRole($GLOBALS['conn'], $user_id);
        $_SESSION['role_name'] = $current_role['name'] ?? null;
        $_SESSION['permissions'] = getUserPermissions($GLOBALS['conn'], $user_id);
        $_SESSION['rbac_synced_at'] = time();
    } else {
        $has_rbac_backoffice_access = isset($_SESSION['has_backoffice_access']) ? (bool)$_SESSION['has_backoffice_access'] : false;
    }

    // Safe fallback if DB is temporarily unavailable but session has known RBAC context.
    if (!$has_rbac_backoffice_access) {
        $role_name = $_SESSION['role_name'] ?? '';
        if ($role_name === 'super_admin' || sessionHasBackofficePermissionHint()) {
            $has_rbac_backoffice_access = true;
            $_SESSION['has_backoffice_access'] = true;
        }
    }

    // If role is assigned, RBAC decides access strictly.
    if ($has_assigned_role) {
        // Guard against stale permission cache for role-based users.
        if (empty(getSessionPermissions()) && ($_SESSION['role_name'] ?? '') !== 'super_admin') {
            denyAdminAccess('Session permissions are outdated. Please log out and log in again.');
        }

        if (!$has_rbac_backoffice_access) {
            denyAdminBackofficeEntry('Access denied: Your account does not have backoffice access.');
        }
        // The old method is deprecated. Pages should now call requirePermission() themselves.
        // enforceCurrentPageModuleAccess();
        return;
    }

    // Legacy fallback only for old admin accounts without role assignment.
    if (!$is_legacy_admin && !$has_rbac_backoffice_access) {
        denyAdminBackofficeEntry('Access denied: Your account is not authorized for the admin portal.');
    }

    // The old method is deprecated. Pages should now call requirePermission() themselves.
    // enforceCurrentPageModuleAccess();
}

/**
 * Fetches detailed information about the currently logged-in admin user.
 * @param mysqli $conn The database connection object.
 * @return array|null An associative array of user info or null if not found.
 */

function getAdminInfo($conn) {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    $query = "SELECT u.id, u.email, u.full_name, u.user_type, r.name as role_name, r.id as role_id 
              FROM users u 
              LEFT JOIN roles r ON u.role_id = r.id
              WHERE u.id = ?";
    $stmt = mysqli_prepare($conn, $query);
    
    if (!$stmt) {
        error_log("Admin Auth Error: " . mysqli_error($conn));
        return null;
    }
    
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $data;
}

/**
 * Checks if the current user has a specific permission. If not, denies access.
 * This is the recommended way to protect pages and actions.
 *
 * Example Usage:
 * At the top of `orders.php`: requirePermission('orders.view');
 * Inside a POST block for creating an order: requirePermission('orders.create');
 *
 * @param string $permission_name The permission string to check (e.g., 'orders.view').
 * @return void
 */
function requirePermission($permission_name) {
    checkAdminAccess();
    
    if (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'super_admin') {
        return; // Super admin has all permissions.
    }

    if (!is_string($permission_name) || $permission_name === '') {
        denyAdminAccess('Access Denied: Invalid permission requirement.');
    }

    if (!in_array($permission_name, getSessionPermissions(), true)) {
        denyAdminAccess('Access Denied: You do not have permission to perform this action.');
    }
}

/**
 * Allow access if user has at least one permission from a list.
 * @param array $permission_names
 * @return void
 */
function requireAnyPermission(array $permission_names) {
    checkAdminAccess();

    if (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'super_admin') {
        return;
    }

    $session_permissions = getSessionPermissions();
    foreach ($permission_names as $permission_name) {
        if (is_string($permission_name) && in_array($permission_name, $session_permissions, true)) {
            return;
        }
    }

    denyAdminAccess('Access Denied: You do not have permission to perform this action.');
}

function logoutAdmin() {
    ensureAdminSessionStarted();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool)$params['secure'], (bool)$params['httponly']);
    }

    session_destroy();
    header("Location: ../index.php");
    exit;
}
?>
