<?php
$current_page = basename($_SERVER['PHP_SELF']);
$user_id = $_SESSION['user_id'] ?? 0;
$is_partner_scoped_admin = false;
$partner_scope_owner_id = null;
$partner_ops_flow = null;
$partner_account_control_state = ['status' => 'active', 'notes' => ''];
if ($user_id && isset($conn) && $conn && function_exists('isApprovedFranchiseSellerAccount')) {
    $is_partner_scoped_admin = isApprovedFranchiseSellerAccount($conn, (int)$user_id);
    if (function_exists('getUserAccountControlState')) {
        $partner_account_control_state = getUserAccountControlState($conn, (int)$user_id);
    }
    if ($is_partner_scoped_admin && function_exists('getFranchiseSellerScopeOwnerId')) {
        $partner_scope_owner_id = (int)getFranchiseSellerScopeOwnerId($conn, (int)$user_id);
        if ($partner_scope_owner_id > 0) {
            require_once __DIR__ . '/partner_operations_flow.php';
            if (function_exists('partnerOpsGetSummary')) {
                $partner_ops_flow = partnerOpsGetSummary($conn, $partner_scope_owner_id);
            }
        }
    }
}
$partner_account_control_status = strtolower(trim((string)($partner_account_control_state['status'] ?? 'active')));
$is_partner_restricted = $is_partner_scoped_admin && $partner_account_control_status === 'restricted';

$is_super_admin_user = false;
if ($user_id && isset($conn) && $conn && function_exists('isSuperAdmin')) {
    $is_super_admin_user = isSuperAdmin($conn, (int)$user_id);
} else {
    $is_super_admin_user = strtolower(trim((string)($_SESSION['role_name'] ?? ''))) === 'super_admin';
}

$canPermission = function($permission) use ($user_id) {
    global $conn;
    static $permission_cache = [];

    if (!$user_id) {
        return false;
    }

    if (array_key_exists($permission, $permission_cache)) {
        return $permission_cache[$permission];
    }

    if (!isset($conn) || !$conn || !function_exists('hasPermission')) {
        return $permission_cache[$permission] = true;
    }

    return $permission_cache[$permission] = hasPermission($conn, $user_id, $permission);
};

$canModule = function($module) use ($user_id) {
    global $conn;
    static $module_cache = [];

    if (!$user_id) {
        return false;
    }

    if (array_key_exists($module, $module_cache)) {
        return $module_cache[$module];
    }

    if (!isset($conn) || !$conn || !function_exists('hasModuleAccess')) {
        return $module_cache[$module] = true;
    }

    return $module_cache[$module] = hasModuleAccess($conn, $user_id, $module);
};

$can_dashboard = $canPermission('dashboard.view') || $canModule('dashboard');

$can_orders = $canPermission('orders.view') || $canModule('orders');
$can_preorders = $canPermission('preorders.view') || $canModule('preorders');
$can_cancellations = $canPermission('cancellations.view') || $canModule('orders');
$can_reviews = $can_orders;
$can_logistics = $canPermission('logistics.view') || $canModule('logistics');
$show_sales_logistics = $can_orders || $can_preorders || $can_cancellations || $can_reviews || $can_logistics;

$can_products = $canPermission('products.view') || $canModule('products');
$can_inventory = $canPermission('inventory.view') || $canModule('inventory');
$can_mrp = $canPermission('mrp.view') || $canModule('mrp');
$show_inventory = $can_products || $can_inventory || $can_mrp;

$can_finance = $canPermission('finance.view') || $canModule('finance');
$can_expenses = $canPermission('expenses.view') || $canModule('finance');
$show_finance = $can_finance || $can_expenses;

$hr_pages = ['hr.php', 'employees.php', 'departments.php', 'attendance.php', 'schedules.php', 'leave_requests.php', 'leave_balance.php', 'payroll.php', 'deductions.php', 'payslip_generation.php', 'performance.php', 'recruitment.php', 'candidates.php', 'turnover.php', 'hr_reports.php', 'hr_migration_checker.php'];
$is_hr_active = in_array($current_page, $hr_pages);

$can_hr_overview = $canPermission('hr.view') || $canModule('hr');
$can_employees = $canPermission('employees.view') || $canPermission('employees.create') || $canPermission('employees.edit');
$can_departments = $canPermission('departments.manage');
$can_attendance = $canPermission('attendance.view') || $canPermission('attendance.manage');
$can_schedules = $canPermission('attendance.manage') || $can_hr_overview;
$can_leave = $canPermission('leave.view') || $canPermission('leave.approve');
$can_payroll = $canPermission('payroll.view') || $canPermission('payroll.manage');
$can_payslips = $canPermission('payslip.view') || $canPermission('payslip.generate');
$can_performance = $canPermission('performance.view') || $canPermission('performance.manage');
$can_recruitment = $can_hr_overview;
$can_candidates = $can_hr_overview;
$can_turnover = $can_hr_overview;
$can_hr_reports = $canPermission('dashboard.analytics') || $can_hr_overview;
$can_hr_db_checker = $can_hr_overview;
$show_hr = $can_hr_overview || $can_employees || $can_departments || $can_attendance || $can_leave || $can_payroll || $can_payslips || $can_performance || $can_recruitment || $can_candidates || $can_turnover || $can_hr_reports || $can_hr_db_checker;

$can_users = $is_super_admin_user;
$can_franchise = $is_super_admin_user;
$can_statistics = $canPermission('dashboard.analytics') || $canPermission('audit.view');
$can_dss_reports = $canPermission('reports.view');
$can_forecasting = $canPermission('forecasting.view') || $canModule('forecasting');
$can_rbac = $canPermission('roles.manage');
$forecasting_pages = ['forecasting_dashboard.php', 'events.php', 'dss_reports.php', 'statistics.php'];
$is_forecasting_active = in_array($current_page, $forecasting_pages);
$super_admin_module_pages = [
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
$is_super_admin_modules_active = in_array($current_page, $super_admin_module_pages, true);
$can_super_admin_modules = $is_super_admin_user;

$show_admin = $can_users || $can_franchise || $can_statistics || $can_rbac || $can_forecasting || $can_dss_reports;

if ($is_partner_scoped_admin) {
    $can_dashboard = true;
    $can_products = true;

    $can_orders = true;
    $can_preorders = true;
    $can_cancellations = true;
    $can_reviews = true;
    $can_logistics = true;
    $show_sales_logistics = true;

    $can_inventory = true;
    $can_mrp = true;
    $show_inventory = true;

    $can_finance = true;
    $can_expenses = true;
    $show_finance = true;

    $can_hr_overview = true;
    $can_employees = true;
    $can_departments = true;
    $can_attendance = true;
    $can_schedules = true;
    $can_leave = true;
    $can_payroll = true;
    $can_payslips = true;
    $can_performance = true;
    $can_recruitment = true;
    $can_candidates = true;
    $can_turnover = true;
    $can_hr_reports = true;
    $can_hr_db_checker = false;
    $show_hr = true;

    $can_users = false;
    $can_franchise = false;
    $can_statistics = true;
    $can_dss_reports = true;
    $can_forecasting = true;
    $can_rbac = true;
    $show_admin = true;
}

if ($is_partner_restricted) {
    $can_products = false;
    $can_preorders = false;
    $can_logistics = false;
    $show_sales_logistics = $can_orders || $can_cancellations || $can_reviews;

    $can_inventory = false;
    $can_mrp = false;
    $show_inventory = false;

    $can_expenses = false;
    $show_finance = $can_finance;

    $can_hr_overview = false;
    $can_employees = false;
    $can_departments = false;
    $can_attendance = false;
    $can_schedules = false;
    $can_leave = false;
    $can_payroll = false;
    $can_payslips = false;
    $can_performance = false;
    $can_recruitment = false;
    $can_candidates = false;
    $can_turnover = false;
    $can_hr_reports = false;
    $can_hr_db_checker = false;
    $show_hr = false;

    $can_dss_reports = false;
    $can_forecasting = false;
    $can_rbac = false;
    $show_admin = $can_statistics;
}

// Super admin should focus on owner-level governance modules,
// not day-to-day partner operations modules.
if ($is_super_admin_user) {
    $can_orders = false;
    $can_preorders = false;
    $can_cancellations = false;
    $can_reviews = false;
    $can_logistics = false;
    $show_sales_logistics = false;

    $can_products = false;
    $can_inventory = false;
    $can_mrp = false;
    $show_inventory = false;

    $can_finance = false;
    $can_expenses = false;
    $show_finance = false;

    $can_hr_overview = false;
    $can_employees = false;
    $can_departments = false;
    $can_attendance = false;
    $can_schedules = false;
    $can_leave = false;
    $can_payroll = false;
    $can_payslips = false;
    $can_performance = false;
    $can_recruitment = false;
    $can_candidates = false;
    $can_turnover = false;
    $can_hr_reports = false;
    $can_hr_db_checker = false;
    $show_hr = false;
}

$is_employee_user = isset($_SESSION['user_type']) && strtolower(trim($_SESSION['user_type'])) === 'employee';
$dashboard_href = $is_super_admin_user ? '../super_admin/super_admin_dashboard.php' : 'index.php';
$dashboard_active = $is_super_admin_user
    ? in_array($current_page, ['super_admin_dashboard.php', 'index.php'], true)
    : ($current_page === 'index.php');
?>

<!-- Admin Sidebar Navigation -->
<nav class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-header">
        <h3>Lechon Delights</h3>
        <p>Admin Dashboard</p>
    </div>
    
    <ul class="sidebar-menu">
        <?php if ($can_dashboard): ?>
            <li class="menu-header">Main</li>
            <li>
                <a href="<?php echo htmlspecialchars($dashboard_href); ?>" class="menu-item <?php echo $dashboard_active ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line"></i>
                    <span><?php echo $is_super_admin_user ? 'Owner Dashboard' : 'Dashboard'; ?></span>
                </a>
            </li>
        <?php endif; ?>

        <?php if ($is_partner_scoped_admin && is_array($partner_ops_flow)): ?>
            <li class="menu-header">Operations Flow</li>
            <li>
                <div class="menu-item <?php echo (in_array($current_page, ['orders.php', 'preorders.php', 'logistics.php', 'finance.php', 'inventory.php', 'hr.php', 'payroll.php'], true)) ? 'active' : ''; ?>">
                    <i class="fas fa-project-diagram"></i>
                    <span>Partner Pipeline</span>
                </div>
                <div class="sidebar-submenu" style="display:block;">
                    <?php foreach (($partner_ops_flow['modules'] ?? []) as $flow_module): ?>
                        <a href="<?php echo htmlspecialchars((string)$flow_module['url']); ?>" class="submenu-item">
                            <i class="fas fa-arrow-right"></i>
                            <?php echo htmlspecialchars((string)$flow_module['label']); ?>
                            <span style="margin-left:auto;background:#c62828;color:#fff;border-radius:10px;padding:1px 8px;font-size:11px;font-weight:600;">
                                <?php echo (int)($flow_module['count'] ?? 0); ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                    <div style="padding:8px 16px 4px 36px;font-size:11px;color:#9aa0a6;text-transform:uppercase;letter-spacing:.4px;">Next Actions</div>
                    <?php foreach (($partner_ops_flow['steps'] ?? []) as $flow_step): ?>
                        <a href="<?php echo htmlspecialchars((string)$flow_step['url']); ?>" class="submenu-item">
                            <i class="fas fa-check-circle"></i>
                            <?php echo htmlspecialchars((string)$flow_step['label']); ?>
                        </a>
                    <?php endforeach; ?>
                    <div style="padding:6px 16px 8px 36px;font-size:10px;color:#9aa0a6;">Updated <?php echo htmlspecialchars((string)($partner_ops_flow['updated_at'] ?? date('H:i'))); ?></div>
                </div>
            </li>
        <?php endif; ?>

        <?php if ($is_partner_restricted): ?>
            <li class="menu-header">Partner Status</li>
            <li>
                <div class="menu-item active" style="cursor:default;background:#b45309;">
                    <i class="fas fa-user-lock"></i>
                    <span>Restricted Access</span>
                </div>
            </li>
        <?php endif; ?>
        
        <?php if ($show_sales_logistics): ?>
            <li class="menu-header">Sales & Logistics</li>
            <?php if ($can_orders): ?>
                <li>
                    <a href="orders.php" class="menu-item <?php echo ($current_page === 'orders.php') ? 'active' : ''; ?>">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Orders</span>
                    </a>
                </li>
                <li>
                    <a href="kiosk.php" class="menu-item <?php echo ($current_page === 'kiosk.php') ? 'active' : ''; ?>">
                        <i class="fas fa-cash-register"></i>
                        <span>Walk-in Orders</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_preorders): ?>
                <li>
                    <a href="preorders.php" class="menu-item <?php echo ($current_page === 'preorders.php') ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-check"></i>
                        <span>Pre-Orders</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_cancellations): ?>
                <li>
                    <a href="cancellations.php" class="menu-item <?php echo ($current_page === 'cancellations.php') ? 'active' : ''; ?>">
                        <i class="fas fa-ban"></i>
                        <span>Cancellations & Refunds</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_reviews): ?>
                <li>
                    <a href="reviews.php" class="menu-item <?php echo ($current_page === 'reviews.php') ? 'active' : ''; ?>">
                        <i class="fas fa-star"></i>
                        <span>Reviews</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_logistics): ?>
                <li>
                    <a href="logistics.php" class="menu-item <?php echo (in_array($current_page, ['logistics.php', 'logistics_settings.php'])) ? 'active' : ''; ?>">
                        <i class="fas fa-truck"></i>
                        <span>Logistics</span>
                    </a>
                </li>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if ($show_inventory): ?>
            <li class="menu-header">Inventory & Production</li>
            <?php if ($can_products): ?>
                <li>
                    <a href="products.php" class="menu-item <?php echo ($current_page === 'products.php') ? 'active' : ''; ?>">
                        <i class="fas fa-box"></i>
                        <span>Products</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_inventory): ?>
                <li>
                    <a href="inventory.php" class="menu-item <?php echo ($current_page === 'inventory.php') ? 'active' : ''; ?>">
                        <i class="fas fa-warehouse"></i>
                        <span>Inventory</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_mrp): ?>
                <li>
                    <a href="mrp.php" class="menu-item <?php echo (in_array($current_page, ['mrp.php', 'materials.php', 'bom.php'])) ? 'active' : ''; ?>">
                        <i class="fas fa-dolly"></i>
                        <span>Procurement</span>
                    </a>
                </li>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if ($show_finance): ?>
            <li class="menu-header">Finance</li>
            <?php if ($can_finance): ?>
                <li>
                    <a href="finance.php" class="menu-item <?php echo ($current_page === 'finance.php') ? 'active' : ''; ?>">
                        <i class="fas fa-coins"></i>
                        <span>Finance</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_expenses): ?>
                <li>
                    <a href="expenses.php" class="menu-item <?php echo ($current_page === 'expenses.php') ? 'active' : ''; ?>">
                        <i class="fas fa-receipt"></i>
                        <span>Expenses</span>
                    </a>
                </li>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if ($show_hr): ?>
            <li class="menu-header">Human Resources</li>
            <li>
                <a href="hr.php" class="menu-item <?php echo (in_array($current_page, ['hr.php', 'employees.php', 'departments.php', 'attendance.php', 'schedules.php', 'leave_requests.php', 'leave_balance.php', 'payroll.php', 'deductions.php', 'payslip_generation.php', 'performance.php', 'recruitment.php', 'candidates.php', 'turnover.php', 'hr_reports.php', 'hr_migration_checker.php'])) ? 'active' : ''; ?>">
                    <i class="fas fa-people-arrows"></i>
                    <span>HR Management</span>
                </a>
                <div class="sidebar-submenu" id="hrSubmenu" style="<?php echo $is_hr_active ? 'display: block;' : 'display: none;'; ?>">
                    <?php if ($can_employees): ?>
                        <a href="employees.php" class="submenu-item <?php echo ($current_page === 'employees.php') ? 'active' : ''; ?>">
                            <i class="fas fa-id-badge"></i> Employees
                        </a>
                    <?php endif; ?>
                    <?php if ($can_departments): ?>
                        <a href="departments.php" class="submenu-item <?php echo ($current_page === 'departments.php') ? 'active' : ''; ?>">
                            <i class="fas fa-sitemap"></i> Departments
                        </a>
                    <?php endif; ?>
                    <?php if ($can_attendance): ?>
                        <a href="attendance.php" class="submenu-item <?php echo ($current_page === 'attendance.php') ? 'active' : ''; ?>">
                            <i class="fas fa-calendar-check"></i> Attendance
                        </a>
                    <?php endif; ?>
                    <?php if ($can_schedules): ?>
                        <a href="schedules.php" class="submenu-item <?php echo ($current_page === 'schedules.php') ? 'active' : ''; ?>">
                            <i class="fas fa-clock"></i> Schedules
                        </a>
                    <?php endif; ?>
                    <?php if ($can_leave): ?>
                        <a href="leave_requests.php" class="submenu-item <?php echo ($current_page === 'leave_requests.php') ? 'active' : ''; ?>">
                            <i class="fas fa-calendar-minus"></i> Leave Requests
                        </a>
                        <a href="leave_balance.php" class="submenu-item <?php echo ($current_page === 'leave_balance.php') ? 'active' : ''; ?>">
                            <i class="fas fa-balance-scale"></i> Leave Balance
                        </a>
                    <?php endif; ?>
                    <?php if ($can_payroll): ?>
                        <a href="payroll.php" class="submenu-item <?php echo ($current_page === 'payroll.php') ? 'active' : ''; ?>">
                            <i class="fas fa-wallet"></i> Payroll
                        </a>
                        <a href="deductions.php" class="submenu-item <?php echo ($current_page === 'deductions.php') ? 'active' : ''; ?>">
                            <i class="fas fa-file-invoice-dollar"></i> Deductions
                        </a>
                    <?php endif; ?>
                    <?php if ($can_payslips): ?>
                        <a href="payslip_generation.php" class="submenu-item <?php echo ($current_page === 'payslip_generation.php') ? 'active' : ''; ?>">
                            <i class="fas fa-file-invoice-dollar"></i> Payslips
                        </a>
                    <?php endif; ?>
                    <?php if ($can_performance): ?>
                        <a href="performance.php" class="submenu-item <?php echo ($current_page === 'performance.php') ? 'active' : ''; ?>">
                            <i class="fas fa-star"></i> Performance
                        </a>
                    <?php endif; ?>
                    <?php if ($can_recruitment): ?>
                        <a href="recruitment.php" class="submenu-item <?php echo ($current_page === 'recruitment.php') ? 'active' : ''; ?>">
                            <i class="fas fa-briefcase"></i> Recruitment
                        </a>
                    <?php endif; ?>
                    <?php if ($can_candidates): ?>
                        <a href="candidates.php" class="submenu-item <?php echo ($current_page === 'candidates.php') ? 'active' : ''; ?>">
                            <i class="fas fa-users"></i> Candidates
                        </a>
                    <?php endif; ?>
                    <?php if ($can_turnover): ?>
                        <a href="turnover.php" class="submenu-item <?php echo ($current_page === 'turnover.php') ? 'active' : ''; ?>">
                            <i class="fas fa-door-open"></i> Turnover
                        </a>
                    <?php endif; ?>
                    <?php if ($can_hr_reports): ?>
                        <a href="hr_reports.php" class="submenu-item <?php echo ($current_page === 'hr_reports.php') ? 'active' : ''; ?>">
                            <i class="fas fa-chart-bar"></i> Reports
                        </a>
                    <?php endif; ?>
                    <?php if ($can_hr_db_checker): ?>
                        <a href="hr_migration_checker.php" class="submenu-item <?php echo ($current_page === 'hr_migration_checker.php') ? 'active' : ''; ?>">
                            <i class="fas fa-database"></i> DB Checker
                        </a>
                    <?php endif; ?>
                </div>
            </li>
        <?php endif; ?>

        <?php if ($show_admin): ?>
            <li class="menu-header">Administration</li>
            <?php if ($can_users): ?>
                <li>
                    <a href="../super_admin/users.php" class="menu-item <?php echo ($current_page === 'users.php') ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
            <?php endif; ?>
            <?php if ($can_franchise): ?>
                <li>
                    <a href="../super_admin/franchise_applications.php" class="menu-item <?php echo ($current_page === 'franchise_applications.php') ? 'active' : ''; ?>">
                        <i class="fas fa-file-contract"></i>
                        <span>Business Apps</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_super_admin_modules): ?>
                <li>
                    <a href="#" class="menu-item menu-item-with-submenu <?php echo $is_super_admin_modules_active ? 'active' : ''; ?>">
                        <i class="fas fa-crown"></i>
                        <span>Super Admin Modules</span>
                        <i class="fas fa-chevron-down submenu-arrow"></i>
                    </a>
                    <div class="sidebar-submenu" style="<?php echo $is_super_admin_modules_active ? 'display: block;' : 'display: none;'; ?>">
                        <a href="../super_admin/user_business_management.php" class="submenu-item <?php echo ($current_page === 'user_business_management.php') ? 'active' : ''; ?>">
                            <i class="fas fa-users-cog"></i> User & Business
                        </a>
                        <a href="../super_admin/business_monitoring.php" class="submenu-item <?php echo ($current_page === 'business_monitoring.php') ? 'active' : ''; ?>">
                            <i class="fas fa-store"></i> Business Monitoring
                        </a>
                        <a href="../super_admin/analytics_reports.php" class="submenu-item <?php echo ($current_page === 'analytics_reports.php') ? 'active' : ''; ?>">
                            <i class="fas fa-chart-line"></i> Analytics & Reports
                        </a>
                        <a href="../super_admin/reports_complaints.php" class="submenu-item <?php echo ($current_page === 'reports_complaints.php') ? 'active' : ''; ?>">
                            <i class="fas fa-triangle-exclamation"></i> Complaints
                        </a>
                        <a href="../super_admin/security_access_control.php" class="submenu-item <?php echo ($current_page === 'security_access_control.php') ? 'active' : ''; ?>">
                            <i class="fas fa-user-shield"></i> Security Access
                        </a>
                        <a href="../super_admin/activity_logs.php" class="submenu-item <?php echo ($current_page === 'activity_logs.php') ? 'active' : ''; ?>">
                            <i class="fas fa-clipboard-list"></i> Activity Logs
                        </a>
                        <a href="../super_admin/system_monitoring.php" class="submenu-item <?php echo ($current_page === 'system_monitoring.php') ? 'active' : ''; ?>">
                            <i class="fas fa-server"></i> System Monitoring
                        </a>
                        <a href="../super_admin/notification_center.php" class="submenu-item <?php echo ($current_page === 'notification_center.php') ? 'active' : ''; ?>">
                            <i class="fas fa-bell"></i> Notification Center
                        </a>
                        <a href="../super_admin/transactions_financial.php" class="submenu-item <?php echo ($current_page === 'transactions_financial.php') ? 'active' : ''; ?>">
                            <i class="fas fa-coins"></i> Transactions
                        </a>
                    </div>
                </li>
            <?php endif; ?>
            
            <?php if ($can_forecasting): ?>
                <li>
                    <a href="#" class="menu-item menu-item-with-submenu <?php echo $is_forecasting_active ? 'active' : ''; ?>">
                        <i class="fas fa-brain"></i>
                        <span>Forecasting & DSS</span>
                        <i class="fas fa-chevron-down submenu-arrow"></i>
                    </a>
                    <div class="sidebar-submenu" style="<?php echo $is_forecasting_active ? 'display: block;' : 'display: none;'; ?>">
                        <a href="forecasting_dashboard.php" class="submenu-item <?php echo ($current_page === 'forecasting_dashboard.php') ? 'active' : ''; ?>">
                            <i class="fas fa-chart-line"></i> Dashboard
                        </a>
                        <?php if ($can_dss_reports): ?>
                            <a href="dss_reports.php" class="submenu-item <?php echo ($current_page === 'dss_reports.php') ? 'active' : ''; ?>">
                                <i class="fas fa-file-invoice"></i> DSS Reports
                            </a>
                        <?php endif; ?>
                        <?php if ($can_statistics): ?>
                            <a href="statistics.php" class="submenu-item <?php echo ($current_page === 'statistics.php') ? 'active' : ''; ?>">
                                <i class="fas fa-chart-bar"></i> Statistics
                            </a>
                        <?php endif; ?>
                        <a href="events.php" class="submenu-item <?php echo ($current_page === 'events.php') ? 'active' : ''; ?>">
                            <i class="fas fa-calendar-alt"></i> Business Events
                        </a>
                    </div>
                </li>
            <?php endif; ?>
            
            <?php if ($can_rbac): ?>
                <li>
                    <a href="rbac_management.php" class="menu-item <?php echo ($current_page === 'rbac_management.php') ? 'active' : ''; ?>">
                        <i class="fas fa-lock"></i>
                        <span>RBAC Management</span>
                    </a>
                </li>
            <?php endif; ?>
        <?php endif; ?>
    </ul>
    
    <div class="sidebar-footer">
        <div class="admin-user">
            <i class="fas fa-user-circle"></i>
            <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin'); ?></span>
        </div>
        <?php if ($is_employee_user): ?>
            <a href="../employee/dashboard.php" class="logout-btn" style="margin-bottom: 8px; background-color: #1e88e5;">
                <i class="fas fa-user-clock"></i>
                <span>Employee Dashboard</span>
            </a>
        <?php endif; ?>
        <a href="logout.php" class="logout-btn" id="logoutBtn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</nav>

<style>
    /* Submenu arrow for sidebar */
    .menu-item-with-submenu {
        position: relative;
    }
    .submenu-arrow {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 0.8rem;
        transition: transform 0.3s;
    }
    .menu-item-with-submenu.active .submenu-arrow {
        transform: translateY(-50%) rotate(180deg);
    }

    /* Force topbar right controls in one horizontal line */
    .admin-topbar .topbar-content {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
    }

    .admin-topbar .topbar-right {
        margin-left: auto;
        display: flex !important;
        align-items: center !important;
        flex-wrap: nowrap !important;
        gap: 10px;
        white-space: nowrap;
    }

    .admin-topbar .topbar-right .date-display {
        display: none;
    }

    .admin-topbar .topbar-right .admin-profile {
        display: flex !important;
        align-items: center;
        flex: 0 0 auto;
    }

    .admin-topbar .topbar-right .theme-toggler {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 1px solid #dbe2ea;
        background: #f1f5f9;
        color: #475569;
        margin: 0 !important;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        transition: all 0.2s ease;
    }

    .admin-topbar .topbar-right .theme-toggler:hover {
        color: #c62828;
        background: #fff1f2;
        border-color: #fecaca;
        transform: translateY(-1px);
    }

    @media (max-width: 576px) {
        .admin-topbar .topbar-right .theme-toggler,
        .admin-topbar .topbar-right .notification-btn {
            width: 36px;
            height: 36px;
        }

        .admin-topbar .topbar-right .admin-profile span {
            display: none;
        }
    }

    /* Admin Notification Styles */
    .admin-header-actions {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        gap: 10px;
        margin-right: 0;
        flex-shrink: 0;
    }

    .admin-notification-wrapper, .admin-chat-wrapper {
        position: relative;
    }
    
    .notification-btn {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #f1f5f9;
        border: 1px solid #dbe2ea;
        font-size: 1rem;
        color: #475569;
        cursor: pointer;
        position: relative;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }
    
    .notification-btn:hover {
        color: #c62828;
        background: #fff1f2;
        border-color: #fecaca;
        transform: translateY(-1px);
    }
    
    .notification-badge {
        position: absolute;
        top: -2px;
        right: -2px;
        background-color: #c62828;
        color: white;
        font-size: 0.7rem;
        font-weight: bold;
        padding: 2px 5px;
        border-radius: 10px;
        min-width: 18px;
        text-align: center;
        display: none;
    }
    
    .notification-dropdown {
        position: absolute;
        top: 100%;
        right: 0;
        width: 320px;
        background: white;
        border-radius: 8px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        z-index: 1000;
        display: none;
        overflow: hidden;
        border: 1px solid #eee;
        margin-top: 10px;
    }
    
    .notification-dropdown.show {
        display: block;
        animation: slideDown 0.2s ease;
    }
    
    .notification-header {
        padding: 12px 15px;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-weight: 600;
        background: #f8f9fa;
    }
    
    .mark-read-btn {
        font-size: 0.8rem;
        color: #c62828;
        text-decoration: none;
        cursor: pointer;
    }
    
    .notification-list {
        max-height: 350px;
        overflow-y: auto;
    }
    
    .notification-item {
        padding: 12px 15px;
        border-bottom: 1px solid #f0f0f0;
        display: flex;
        gap: 12px;
        transition: background 0.2s;
        cursor: pointer;
    }
    
    .notification-item:hover {
        background-color: #f9f9f9;
    }
    
    .notification-item.unread {
        background-color: #fff5f5;
    }
    
    .notif-icon {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        background: #e3f2fd;
        color: #1976d2;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .notif-content {
        flex: 1;
    }
    
    .notif-title {
        font-size: 0.9rem;
        font-weight: 600;
        margin-bottom: 2px;
        color: #333;
    }
    
    .notif-message {
        font-size: 0.85rem;
        color: #666;
        margin-bottom: 4px;
        line-height: 1.3;
    }
    
    .notif-time {
        font-size: 0.75rem;
        color: #999;
    }
    
    .notification-empty {
        padding: 20px;
        text-align: center;
        color: #999;
        font-size: 0.9rem;
    }

    /* Dark Mode Support */
    body.dark-mode .notification-btn {
        color: #e2e8f0;
        background: #2f3543;
        border-color: var(--border-color-dark);
    }
    body.dark-mode .notification-dropdown { background: var(--card-bg-dark); border-color: var(--border-color-dark); }
    body.dark-mode .notification-header { background: #333; border-color: var(--border-color-dark); color: #e0e0e0; }
    body.dark-mode .notification-item { border-color: var(--border-color-dark); }
    body.dark-mode .notification-item:hover { background-color: #3d3d3d; }
    body.dark-mode .notification-item.unread { background-color: #3a2a2a; }
    body.dark-mode .notif-title { color: #e0e0e0; }
    body.dark-mode .notif-message { color: #b0b0b0; }
    body.dark-mode .notification-empty { color: #b0b0b0; }

    @keyframes bell-shake {
        0% { transform: rotate(0); }
        15% { transform: rotate(5deg); }
        30% { transform: rotate(-5deg); }
        45% { transform: rotate(4deg); }
        60% { transform: rotate(-4deg); }
        75% { transform: rotate(2deg); }
        85% { transform: rotate(-2deg); }
        100% { transform: rotate(0); }
    }
    
    .notification-btn.shaking i {
        animation: bell-shake 2s infinite;
        color: #c62828;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Sidebar submenu toggling
        document.querySelectorAll('a.menu-item-with-submenu').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                const submenu = this.nextElementSibling;
                if (submenu) {
                    const isVisible = submenu.style.display === 'block';
                    submenu.style.display = isVisible ? 'none' : 'block';
                    this.parentElement.classList.toggle('active', !isVisible);
                }
            });
        });


        // Inject Notification Bell
        const topbarContent = document.querySelector('.topbar-content');
        let topbarRight = topbarContent ? topbarContent.querySelector('.topbar-right') : null;
        const themeToggler = document.getElementById('themeToggler');

        // Ensure there is a right-side container so actions stay grouped beside the profile.
        if (!topbarRight && topbarContent) {
            const existingProfile = topbarContent.querySelector('.admin-profile');
            const existingDate = topbarContent.querySelector('.date-display');
            if (existingProfile || existingDate || themeToggler) {
                topbarRight = document.createElement('div');
                topbarRight.className = 'topbar-right';

                if (existingDate && existingDate.parentNode === topbarContent) {
                    topbarRight.appendChild(existingDate);
                }
                if (existingProfile && existingProfile.parentNode === topbarContent) {
                    topbarRight.appendChild(existingProfile);
                }

                topbarContent.appendChild(topbarRight);
            }
        }
        
        if (topbarRight || themeToggler) {
            // Normalize topbar children: move any direct profile/date into the right-side group.
            if (topbarContent && topbarRight) {
                Array.from(topbarContent.children).forEach(child => {
                    if (child.classList && (child.classList.contains('admin-profile') || child.classList.contains('date-display'))) {
                        topbarRight.appendChild(child);
                    }
                });
            }

            const notifWrapper = document.createElement('div');
            notifWrapper.className = 'admin-header-actions';
            notifWrapper.innerHTML = `
                <!-- Chat Button -->
                <div class="admin-chat-wrapper">
                    <button class="notification-btn" id="adminChatBtn" title="Chat Support">
                        <i class="fas fa-comment-dots"></i>
                        <span class="notification-badge" id="adminChatBadge" style="display: none;">0</span>
                    </button>
                    <div class="notification-dropdown" id="adminChatDropdown">
                        <div class="notification-header">
                            <span>Messages</span>
                            <a href="chat.php" class="mark-read-btn">View All</a>
                        </div>
                        <div class="notification-list" id="adminChatList"></div>
                    </div>
                </div>
                
                <!-- Notification Button -->
                <div class="admin-notification-wrapper">
                    <button class="notification-btn" id="adminNotifBtn" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge" id="adminNotifBadge" style="display: none;">0</span>
                    </button>
                    <div class="notification-dropdown" id="adminNotifDropdown">
                        <div class="notification-header">
                            <span>Notifications</span>
                            <span class="mark-read-btn" id="markAllRead">Mark all read</span>
                        </div>
                        <div class="notification-list" id="adminNotifList">
                            <div class="notification-empty">Loading...</div>
                        </div>
                    </div>
                </div>
            `;
            
            const adminProfile = topbarRight ? topbarRight.querySelector('.admin-profile') : null;

            // Keep theme button inside the right group and remove spacing overrides from per-page styles.
            if (themeToggler && topbarRight) {
                if (themeToggler.parentNode !== topbarRight) {
                    if (adminProfile) {
                        topbarRight.insertBefore(themeToggler, adminProfile);
                    } else {
                        topbarRight.appendChild(themeToggler);
                    }
                }
                themeToggler.style.margin = '0';
                themeToggler.style.marginLeft = '0';
                themeToggler.style.marginRight = '0';
            }

            // Place message + notification beside profile, then dark mode button.
            if (topbarRight) {
                if (themeToggler && themeToggler.parentNode === topbarRight) {
                    topbarRight.insertBefore(notifWrapper, themeToggler);
                } else if (adminProfile) {
                    topbarRight.insertBefore(notifWrapper, adminProfile);
                } else {
                    topbarRight.appendChild(notifWrapper);
                }
            } else if (themeToggler && themeToggler.parentNode) {
                themeToggler.parentNode.insertBefore(notifWrapper, themeToggler);
            }
            
            // Notification Logic
            const btn = document.getElementById('adminNotifBtn');
            const dropdown = document.getElementById('adminNotifDropdown');
            const badge = document.getElementById('adminNotifBadge');
            const list = document.getElementById('adminNotifList');
            const markAllBtn = document.getElementById('markAllRead');
            
            // Chat Variables
            const chatBtn = document.getElementById('adminChatBtn');
            const chatDropdown = document.getElementById('adminChatDropdown');
            const chatBadge = document.getElementById('adminChatBadge');
            const chatList = document.getElementById('adminChatList');

            function escapeInlineHtml(value) {
                if (value === null || value === undefined) return '';
                return String(value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }
            
            // Toggle Dropdown
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                chatDropdown.classList.remove('show'); // Close chat if open
                dropdown.classList.toggle('show');
                if (dropdown.classList.contains('show')) {
                    loadNotifications();
                    // Stop shaking when opened
                    btn.classList.remove('shaking');
                }
            });
            
            // Toggle Chat Dropdown
            if (chatBtn) {
                chatBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    dropdown.classList.remove('show'); // Close notifications if open
                    chatDropdown.classList.toggle('show');
                    if (chatDropdown.classList.contains('show')) {
                        loadChatConversations();
                    }
                });
            }
            
            // Close on outside click
            document.addEventListener('click', (e) => {
                if (!notifWrapper.contains(e.target)) {
                    dropdown.classList.remove('show');
                    if (chatDropdown) chatDropdown.classList.remove('show');
                }
            });
            
            // Mark all read
            markAllBtn.addEventListener('click', () => {
                fetch('get_notifications.php?action=mark_read', { method: 'POST' })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            loadNotificationCount();
                            loadNotifications();
                        }
                    });
            });
            
            function loadNotificationCount() {
                fetch('get_notifications.php?action=count')
                    .then(res => res.json())
                    .then(data => {
                        if (data.count > 0) {
                            badge.style.display = 'block';
                            badge.textContent = data.count > 99 ? '99+' : data.count;
                            // Add shaking animation if not already open
                            if (!dropdown.classList.contains('show')) {
                                btn.classList.add('shaking');
                            }
                        } else {
                            badge.style.display = 'none';
                            btn.classList.remove('shaking');
                        }
                    });
            }
            
            function loadChatConversations() {
                if (!chatList) return;
                
                fetch('../api/get_conversations.php?limit=5')
                    .then(res => res.json())
                    .then(data => {
                        chatList.innerHTML = '';
                        if (!data.success || !data.conversations || data.conversations.length === 0) {
                            chatList.innerHTML = '<div class="notification-empty">No messages</div>';
                            return;
                        }

                        let totalUnread = 0;
                        data.conversations.forEach(conv => {
                            totalUnread += parseInt(conv.unread_count || 0);
                            
                            const item = document.createElement('div');
                            item.className = `notification-item ${parseInt(conv.unread_count) > 0 ? 'unread' : ''}`;
                            
                            // Calculate time ago
                            const date = new Date(conv.last_message_time);
                            const seconds = Math.floor((new Date() - date) / 1000);
                            let timeString = "just now";
                            if (seconds > 86400) timeString = Math.floor(seconds/86400) + "d ago";
                            else if (seconds > 3600) timeString = Math.floor(seconds/3600) + "h ago";
                            else if (seconds > 60) timeString = Math.floor(seconds/60) + "m ago";

                            item.innerHTML = `
                                <div class="notif-icon" style="background: #e3f2fd; color: #1976d2;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="notif-content">
                                    <div class="notif-title">${escapeInlineHtml(conv.customer_name || 'Customer')}</div>
                                    <div class="notif-message">${escapeInlineHtml(conv.last_message_preview || 'No messages')}</div>
                                    <div class="notif-time">${timeString}</div>
                                </div>
                            `;
                            item.onclick = () => window.location.href = `chat.php?conversation_id=${conv.id}`;
                            chatList.appendChild(item);
                        });

                        if (chatBadge) {
                            chatBadge.textContent = totalUnread > 99 ? '99+' : totalUnread;
                            chatBadge.style.display = totalUnread > 0 ? 'block' : 'none';
                        }
                    }).catch(e => console.error(e));
            }
            
            function loadNotifications() {
                fetch('get_notifications.php?action=get')
                    .then(res => res.json())
                    .then(data => {
                        const notifications = Array.isArray(data) ? data : [];
                        list.innerHTML = '';
                        if (notifications.length === 0) {
                            list.innerHTML = '<div class="notification-empty">No notifications</div>';
                            return;
                        }
                        
                        notifications.forEach(notif => {
                            const item = document.createElement('div');
                            item.className = `notification-item ${notif.is_read == 0 ? 'unread' : ''}`;
                            
                            // Determine icon based on type
                            let icon = 'fa-bell';
                            let color = '#1976d2';
                            let bg = '#e3f2fd';
                            const notifType = String(notif.type || '').toLowerCase();
                            
                            if (notifType.includes('order')) { icon = 'fa-shopping-cart'; color = '#2e7d32'; bg = '#e8f5e9'; }
                            else if (notifType.includes('alert')) { icon = 'fa-exclamation-triangle'; color = '#c62828'; bg = '#ffebee'; }
                            else if (notifType.includes('user')) { icon = 'fa-user'; color = '#ef6c00'; bg = '#fff3e0'; }
                            else if (notifType.includes('franchise')) { icon = 'fa-store'; color = '#7c3aed'; bg = '#f3e8ff'; }
                            
                            item.innerHTML = `
                                <div class="notif-icon" style="color: ${color}; background: ${bg}">
                                    <i class="fas ${icon}"></i>
                                </div>
                                <div class="notif-content">
                                    <div class="notif-title">${escapeInlineHtml(notif.title)}</div>
                                    <div class="notif-message">${escapeInlineHtml(notif.message)}</div>
                                    <div class="notif-time">${escapeInlineHtml(notif.time_ago)}</div>
                                </div>
                            `;
                            
                            item.addEventListener('click', () => {
                                // Mark as read on click
                                if (notif.is_read == 0) {
                                    const formData = new FormData();
                                    formData.append('id', notif.id);
                                    fetch('get_notifications.php?action=mark_read', {
                                        method: 'POST',
                                        body: formData
                                    }).then(() => loadNotificationCount());
                                    item.classList.remove('unread');
                                }
                                
                                // Redirect if related_id exists (basic mapping)
                                if (notif.related_type === 'order') window.location.href = `orders.php?search=${notif.related_id}`;
                                else if (notif.related_type === 'pre_order') window.location.href = `preorders.php?search=${notif.related_id}`;
                                else if (notif.related_type === 'franchise_application') window.location.href = `../super_admin/franchise_applications.php?search=${notif.related_id}`;
                            });
                            
                            list.appendChild(item);
                        });
                    });
            }
            
            // Initial load and polling
            loadNotificationCount();
            setInterval(loadNotificationCount, 30000); // Poll every 30s
            if(typeof loadChatConversations === 'function') { loadChatConversations(); setInterval(loadChatConversations, 10000); }
        }

        <?php if (!empty($_SESSION['error'])): ?>
            const sessionErrorMessage = <?php echo json_encode($_SESSION['error']); ?>;
            <?php unset($_SESSION['error']); ?>
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Access Denied',
                    text: sessionErrorMessage,
                    confirmButtonText: 'OK'
                });
            } else {
                alert(sessionErrorMessage);
            }
        <?php endif; ?>

        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', function(e) {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Are you sure?',
                        text: "You will be logged out of the system.",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Yes, logout!'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = 'logout.php';
                        }
                    });
                } else if (confirm('Are you sure you want to log out?')) {
                    window.location.href = 'logout.php';
                }
            });
        }
    });
</script>

<!-- Admin Floating Chat Button -->
<?php if (basename($_SERVER['PHP_SELF']) !== 'chat.php'): ?>
<a href="javascript:void(0);" onclick="toggleAdminChatWidget()" class="admin-floating-chat-btn with-timestamp" title="Support Chat">
    <i class="fas fa-comments"></i>
    <span class="admin-floating-chat-timestamp" id="adminFloatingTimestamp"></span>
    <span class="badge" id="adminFloatingBadge" style="display: none;">0</span>
</a>

<style>
.admin-floating-chat-btn {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 60px;
    height: 60px;
    background: var(--primary, #c62828);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    box-shadow: 0 4px 15px rgba(198, 40, 40, 0.3);
    z-index: 9999;
    transition: transform 0.3s cubic-bezier(0.25, 0.8, 0.25, 1), box-shadow 0.3s;
    text-decoration: none;
}
.admin-floating-chat-btn:hover {
    transform: scale(1.1);
    background: #b71c1c;
    box-shadow: 0 8px 25px rgba(198, 40, 40, 0.5);
    color: white;
}
.admin-floating-chat-btn .badge {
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

.admin-floating-chat-btn.with-timestamp {
    flex-direction: column;
    height: 70px;
    width: 70px;
    padding: 8px;
}

.admin-floating-chat-timestamp {
    font-size: 10px;
    margin-top: 2px;
    font-weight: 600;
    display: block;
}

/* Admin Chat Widget Window */
.admin-chat-window {
    position: fixed;
    bottom: 100px;
    right: 30px;
    width: 350px;
    height: 500px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.2);
    display: none;
    flex-direction: column;
    z-index: 10000;
    overflow: hidden;
    border: 1px solid #e0e0e0;
    animation: slideUp 0.3s ease;
}

.admin-chat-header {
    background: var(--primary, #c62828);
    color: white;
    padding: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: 600;
}

.admin-chat-back {
    background: none;
    border: none;
    color: white;
    cursor: pointer;
    margin-right: 10px;
    font-size: 1rem;
}

.admin-chat-body {
    flex: 1;
    overflow-y: auto;
    background: #f0f2f5;
    display: flex;
    flex-direction: column;
}

.admin-chat-footer {
    padding: 10px;
    background: white;
    border-top: 1px solid #eee;
}

.widget-conv-item {
    padding: 12px 15px;
    border-bottom: 1px solid #eee;
    cursor: pointer;
    transition: background 0.2s;
}
.widget-conv-item:hover { background: #f0f0f0; }
.widget-conv-name { font-weight: 600; font-size: 0.9rem; color: #333; }
.widget-conv-preview { font-size: 0.8rem; color: #666; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.widget-conv-time { font-size: 0.7rem; color: #999; text-align: right; }

.widget-message {
    max-width: 80%;
    padding: 8px 12px;
    border-radius: 12px;
    font-size: 0.9rem;
    word-wrap: break-word;
    margin-bottom: 8px;
}
.widget-message.agent {
    background: var(--primary, #c62828);
    color: white;
    align-self: flex-end;
    border-bottom-right-radius: 4px;
    margin-right: 10px;
}
.widget-message.customer {
    background: #ffffff;
    color: #333;
    align-self: flex-start;
    border-bottom-left-radius: 4px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    margin-left: 10px;
}

@keyframes pulse-red {
    0% {
        box-shadow: 0 0 0 0 rgba(198, 40, 40, 0.7);
    }
    70% {
        box-shadow: 0 0 0 15px rgba(198, 40, 40, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(198, 40, 40, 0);
    }
}
.admin-floating-chat-btn.pulse {
    animation: pulse-red 2s infinite;
}
.admin-floating-chat-btn.pulse:hover {
    animation: none;
}
</style>

<div id="adminChatWidget" class="admin-chat-window">
    <div class="admin-chat-header">
        <div style="display: flex; align-items: center;">
            <button id="adminChatBackBtn" class="admin-chat-back" style="display: none;" onclick="showAdminConversationList()"><i class="fas fa-arrow-left"></i></button>
            <span id="adminChatTitle">Conversations</span>
        </div>
        <button onclick="toggleAdminChatWidget()" style="background:none;border:none;color:white;"><i class="fas fa-times"></i></button>
    </div>
    <div class="admin-chat-body" id="adminChatBody">
        <!-- Content injected via JS -->
    </div>
    <div class="admin-chat-footer" id="adminChatFooter" style="display: none;">
        <form onsubmit="event.preventDefault(); sendWidgetMessage();" style="display: flex; gap: 5px;">
            <input type="text" id="adminWidgetInput" class="form-control form-control-sm" placeholder="Type..." autocomplete="off">
            <button type="submit" class="btn btn-primary btn-sm" style="background: var(--primary, #c62828); border-color: var(--primary, #c62828);"><i class="fas fa-paper-plane"></i></button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let lastAdminUnreadCount = -1;
    
    // Start polling for badge updates
    setInterval(updateAdminFloatingBadge, 10000);
    updateAdminFloatingBadge();

    function playAdminChatSound() {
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
            // Ignore audio errors
        }
    }

    function formatTimeForButton(dateString) {
        if (!dateString) return '';
        const lastDate = new Date(dateString);
        if (Number.isNaN(lastDate.getTime())) return '';

        const diffMs = Date.now() - lastDate.getTime();
        const diffMinutes = Math.floor(diffMs / 60000);

        if (diffMinutes < 1) return 'now';
        if (diffMinutes < 60) return `${diffMinutes}m`;
        if (diffMinutes < 1440) return `${Math.floor(diffMinutes / 60)}h`;
        return `${Math.floor(diffMinutes / 1440)}d`;
    }

    function updateAdminFloatingBadge() {
        const badge = document.getElementById('adminFloatingBadge');
        const timestampEl = document.getElementById('adminFloatingTimestamp');
        if (!badge) return;
        
        fetch('../api/get_conversations.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.conversations) {
                    let totalUnread = 0;
                    data.conversations.forEach(conv => totalUnread += parseInt(conv.unread_count || 0));
                    
                    if (lastAdminUnreadCount !== -1 && totalUnread > lastAdminUnreadCount) {
                        playAdminChatSound();
                    }
                    lastAdminUnreadCount = totalUnread;
                    
                    badge.textContent = totalUnread > 99 ? '99+' : totalUnread;
                    const hasUnread = totalUnread > 0;
                    badge.style.display = hasUnread ? 'flex' : 'none';
                    
                    const btn = document.querySelector('.admin-floating-chat-btn');
                    if (btn) {
                        if (hasUnread) btn.classList.add('pulse');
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
});

let adminWidgetActiveId = null;
let adminWidgetPollInterval;

function toggleAdminChatWidget() {
    const widget = document.getElementById('adminChatWidget');
    if (!widget) return;

    const isHidden = widget.style.display === 'none' || window.getComputedStyle(widget).display === 'none';
    if (isHidden) {
        widget.style.display = 'flex';
        showAdminConversationList();
    } else {
        widget.style.display = 'none';
        if (adminWidgetPollInterval) clearInterval(adminWidgetPollInterval);
    }
}

function showAdminConversationList() {
    adminWidgetActiveId = null;
    document.getElementById('adminChatBackBtn').style.display = 'none';
    document.getElementById('adminChatTitle').textContent = 'Conversations';
    document.getElementById('adminChatFooter').style.display = 'none';
    
    if (adminWidgetPollInterval) clearInterval(adminWidgetPollInterval);
    
    const body = document.getElementById('adminChatBody');
    body.innerHTML = '<div class="text-center p-3 text-muted">Loading...</div>';
    
    fetch('../api/get_conversations.php')
        .then(r => r.json())
        .then(data => {
            body.innerHTML = '';
            const conversations = (data && data.success && Array.isArray(data.conversations)) ? data.conversations : [];
            if (conversations.length > 0) {
                conversations.forEach(conv => {
                    const div = document.createElement('div');
                    div.className = 'widget-conv-item';
                    // Bold name if unread
                    const nameStyle = conv.unread_count > 0 ? 'font-weight: 800;' : '';
                    div.innerHTML = `
                        <div class="d-flex justify-content-between">
                            <div class="widget-conv-name" style="${nameStyle}">${escapeHtml(conv.customer_name || 'Guest')}</div>
                            <div class="widget-conv-time">${formatTime(conv.last_message_time)}</div>
                        </div>
                        <div class="widget-conv-preview" style="${nameStyle}">${escapeHtml(conv.last_message_preview || 'No messages')}</div>
                    `;
                    div.onclick = () => openAdminWidgetChat(conv.id, conv.customer_name);
                    body.appendChild(div);
                });
            } else {
                body.innerHTML = '<div class="text-center p-3 text-muted">No active conversations</div>';
            }
        })
        .catch(() => {
            body.innerHTML = '<div class="text-center p-3 text-muted">Unable to load conversations</div>';
        });
}

function openAdminWidgetChat(id, name) {
    adminWidgetActiveId = id;
    document.getElementById('adminChatBackBtn').style.display = 'inline-block';
    document.getElementById('adminChatTitle').textContent = name || 'Chat';
    document.getElementById('adminChatFooter').style.display = 'block';
    document.getElementById('adminChatBody').innerHTML = '<div class="text-center p-3 text-muted">Loading messages...</div>';
    
    loadAdminWidgetMessages();
    adminWidgetPollInterval = setInterval(loadAdminWidgetMessages, 3000);
}

function loadAdminWidgetMessages() {
    if (!adminWidgetActiveId) return;
    
    fetch(`../api/get_messages.php?conversation_id=${adminWidgetActiveId}&limit=20`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const body = document.getElementById('adminChatBody');
                const messages = Array.isArray(data.messages) ? data.messages : [];
                // Only clear if loading for the first time or completely replacing
                // Simple approach: replace all content
                body.innerHTML = '<div style="padding: 10px;"></div>'; // spacer
                messages.forEach(msg => {
                    const div = document.createElement('div');
                    div.className = `widget-message ${msg.sender_type === 'customer' ? 'customer' : 'agent'}`;
                    div.innerHTML = `
                        <div>${escapeHtml(msg.message_text)}</div>
                        <div style="font-size: 0.65rem; opacity: 0.7; text-align: right; margin-top: 2px;">
                            ${formatTime(msg.created_at)}
                        </div>
                    `;
                    body.appendChild(div);
                });
                body.scrollTop = body.scrollHeight;
            }
        });
}

async function sendWidgetMessage() {
    const input = document.getElementById('adminWidgetInput');
    if (!input) return;

    const message = input.value.trim();
    if (!message || !adminWidgetActiveId) return;
    
    input.value = '';
    await fetch('../api/send_message.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ conversation_id: adminWidgetActiveId, message: message })
    });
    loadAdminWidgetMessages();
}

function escapeHtml(text) {
    if (!text) return '';
    return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

function formatTime(str) {
    if (!str) return '';
    const d = new Date(str);
    if (Number.isNaN(d.getTime())) return '';
    return d.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
}
</script>
<?php endif; ?>
