<?php
session_start();
include 'auth.php';
include '../includes/config.php';
include '../includes/security.php';

checkAdminAccess();

$current_user_id = (int)($_SESSION['user_id'] ?? 0);
$is_super_admin_user = $current_user_id > 0 && function_exists('isSuperAdmin')
    ? isSuperAdmin($conn, $current_user_id)
    : (strtolower(trim((string)($_SESSION['role_name'] ?? ''))) === 'super_admin');

if (!$is_super_admin_user) {
    denyAdminAccess('Access Denied: Only the system owner (super admin) can access the owner dashboard.');
}

$admin_info = getAdminInfo($conn);
$csrf_token = generateCSRFToken();

function ownerTableExists($conn, $table_name) {
    $safe_name = mysqli_real_escape_string($conn, trim((string)$table_name));
    if ($safe_name === '') {
        return false;
    }
    $result = mysqli_query($conn, "SHOW TABLES LIKE '{$safe_name}'");
    return $result && mysqli_num_rows($result) > 0;
}

function ownerColumnExists($conn, $table_name, $column_name) {
    static $column_cache = [];
    $table_name = trim((string)$table_name);
    $column_name = trim((string)$column_name);
    $cache_key = $table_name . '.' . $column_name;
    if ($table_name === '' || $column_name === '') {
        return false;
    }
    if (array_key_exists($cache_key, $column_cache)) {
        return $column_cache[$cache_key];
    }
    $safe_table = mysqli_real_escape_string($conn, $table_name);
    $safe_column = mysqli_real_escape_string($conn, $column_name);
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `{$safe_table}` LIKE '{$safe_column}'");
    return $column_cache[$cache_key] = ($result && mysqli_num_rows($result) > 0);
}

function ownerScalar($conn, $query, $default = 0) {
    $result = mysqli_query($conn, $query);
    if (!$result) {
        return $default;
    }
    $row = mysqli_fetch_row($result);
    return $row[0] ?? $default;
}

function ownerRows($conn, $query) {
    $result = mysqli_query($conn, $query);
    if (!$result) {
        return [];
    }
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

$order_status_scope = "'confirmed', 'preparing', 'delivered', 'completed'";
$current_month_label = date('F Y');
$platform_commission_percent = 10.00;
$platform_commission_rate = $platform_commission_percent / 100;
$has_users = ownerTableExists($conn, 'users');
$has_orders = ownerTableExists($conn, 'orders');
$has_order_items = ownerTableExists($conn, 'order_items');
$has_products = ownerTableExists($conn, 'products');
$has_commission_rules = ownerTableExists($conn, 'commission_rules');
$has_partner_settlements = ownerTableExists($conn, 'partner_settlements');
$has_product_reviews = ownerTableExists($conn, 'product_reviews');
$has_delivery_reviews = ownerTableExists($conn, 'delivery_reviews');
$has_employees = ownerTableExists($conn, 'employees');
$has_expenses = ownerTableExists($conn, 'expenses');
$has_logistics = ownerTableExists($conn, 'logistics_tracking');
$has_applications = ownerTableExists($conn, 'franchise_applications');
$has_cancellations = ownerTableExists($conn, 'cancellations');
$has_refunds = ownerTableExists($conn, 'refunds');
$has_roles = ownerTableExists($conn, 'roles');
$has_permissions = ownerTableExists($conn, 'permissions');
$has_store_locations = ownerTableExists($conn, 'store_locations');
$has_user_control_status = ownerColumnExists($conn, 'users', 'account_control_status');
$has_user_control_notes = ownerColumnExists($conn, 'users', 'access_restriction_notes');
$has_user_control_at = ownerColumnExists($conn, 'users', 'access_restricted_at');
$has_user_control_by = ownerColumnExists($conn, 'users', 'access_restricted_by');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['partner_control_action'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid request token. Please refresh and try again.';
        header('Location: super_admin_dashboard.php');
        exit;
    }

    if (!$has_user_control_status) {
        $_SESSION['error'] = 'Partner account controls are not ready yet. Run Tenant Scope Migration first.';
        header('Location: super_admin_dashboard.php');
        exit;
    }

    $target_partner_user_id = (int)($_POST['partner_user_id'] ?? 0);
    $target_status = strtolower(trim((string)($_POST['target_status'] ?? 'active')));
    $control_note = trim((string)($_POST['control_note'] ?? ''));
    $allowed_statuses = ['active', 'restricted', 'suspended', 'banned'];

    if ($target_partner_user_id <= 0 || !in_array($target_status, $allowed_statuses, true)) {
        $_SESSION['error'] = 'Invalid partner control request.';
        header('Location: super_admin_dashboard.php');
        exit;
    }

    $partner_check_stmt = mysqli_prepare(
        $conn,
        "SELECT fa.user_id
         FROM franchise_applications fa
         WHERE fa.user_id = ?
           AND fa.status = 'approved'
         LIMIT 1"
    );
    if (!$partner_check_stmt) {
        $_SESSION['error'] = 'Unable to validate partner account.';
        header('Location: super_admin_dashboard.php');
        exit;
    }
    mysqli_stmt_bind_param($partner_check_stmt, "i", $target_partner_user_id);
    mysqli_stmt_execute($partner_check_stmt);
    $partner_check_result = mysqli_stmt_get_result($partner_check_stmt);
    $partner_exists = $partner_check_result && mysqli_fetch_assoc($partner_check_result);
    mysqli_stmt_close($partner_check_stmt);

    if (!$partner_exists) {
        $_SESSION['error'] = 'Selected account is not an approved business partner.';
        header('Location: super_admin_dashboard.php');
        exit;
    }

    $is_active = in_array($target_status, ['active', 'restricted'], true) ? 1 : 0;
    $stored_note = $control_note !== '' ? $control_note : null;
    $restricted_at = $target_status === 'active' ? null : date('Y-m-d H:i:s');
    $restricted_by = $target_status === 'active' ? null : $current_user_id;
    $remember_token = in_array($target_status, ['suspended', 'banned'], true) ? null : null;
    $remember_expires = null;

    $has_full_partner_control_schema = $has_user_control_notes && $has_user_control_at && $has_user_control_by;
    $update_sql = "UPDATE users
                   SET account_control_status = ?,
                       is_active = ?,
                       remember_token = ?,
                       remember_expires = ?";
    if ($has_full_partner_control_schema) {
        $update_sql .= ",
                       access_restriction_notes = ?,
                       access_restricted_at = ?,
                       access_restricted_by = ?";
    }
    $update_sql .= " WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_sql);
    if (!$update_stmt) {
        $_SESSION['error'] = 'Unable to update partner account control.';
        header('Location: super_admin_dashboard.php');
        exit;
    }

    if ($has_full_partner_control_schema) {
        mysqli_stmt_bind_param(
            $update_stmt,
            "sissssii",
            $target_status,
            $is_active,
            $remember_token,
            $remember_expires,
            $stored_note,
            $restricted_at,
            $restricted_by,
            $target_partner_user_id
        );
    } else {
        mysqli_stmt_bind_param(
            $update_stmt,
            "sissi",
            $target_status,
            $is_active,
            $remember_token,
            $remember_expires,
            $target_partner_user_id
        );
    }
    $update_ok = mysqli_stmt_execute($update_stmt);
    $update_error = mysqli_stmt_error($update_stmt);
    mysqli_stmt_close($update_stmt);

    if ($update_ok) {
        $_SESSION['success'] = 'Partner account status updated to ' . ucfirst($target_status) . '.';
    } else {
        $_SESSION['error'] = 'Unable to update partner account status: ' . $update_error;
    }

    header('Location: super_admin_dashboard.php');
    exit;
}

$total_customers = $has_users ? (int)ownerScalar($conn, "SELECT COUNT(*) FROM users WHERE user_type = 'customer'", 0) : 0;
$total_admins = $has_users ? (int)ownerScalar($conn, "SELECT COUNT(*) FROM users WHERE user_type = 'admin'", 0) : 0;
$total_employees = $has_employees ? (int)ownerScalar($conn, "SELECT COUNT(*) FROM employees", 0) : 0;
$approved_partners = $has_applications ? (int)ownerScalar($conn, "SELECT COUNT(DISTINCT user_id) FROM franchise_applications WHERE status = 'approved'", 0) : 0;
$pending_applications = $has_applications ? (int)ownerScalar($conn, "SELECT COUNT(*) FROM franchise_applications WHERE status = 'pending'", 0) : 0;
$store_locations = $has_store_locations ? (int)ownerScalar($conn, "SELECT COUNT(*) FROM store_locations WHERE is_active = 1", 0) : 0;
$today_orders = $has_orders ? (int)ownerScalar($conn, "SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE() AND is_archived = 0", 0) : 0;
$monthly_revenue = $has_orders ? (float)ownerScalar($conn, "SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND status IN ({$order_status_scope}) AND is_archived = 0", 0) : 0;
$monthly_expenses = $has_expenses ? (float)ownerScalar($conn, "SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE MONTH(expense_date) = MONTH(CURDATE()) AND YEAR(expense_date) = YEAR(CURDATE())", 0) : 0;
$net_income = $monthly_revenue - $monthly_expenses;
$low_stock_items = ($has_products && ownerTableExists($conn, 'inventory'))
    ? (int)ownerScalar($conn, "SELECT COUNT(DISTINCT i.product_id) FROM inventory i INNER JOIN products p ON p.id = i.product_id WHERE i.is_archived = 0 AND p.is_archived = 0 AND i.current_stock <= i.min_stock_level", 0)
    : 0;
$active_deliveries = $has_logistics ? (int)ownerScalar($conn, "SELECT COUNT(*) FROM logistics_tracking WHERE current_status IN ('pending', 'assigned', 'picked_up', 'on_the_way', 'arriving')", 0) : 0;
$roles_count = $has_roles ? (int)ownerScalar($conn, "SELECT COUNT(*) FROM roles WHERE is_active = 1", 0) : 0;
$permissions_count = $has_permissions ? (int)ownerScalar($conn, "SELECT COUNT(*) FROM permissions", 0) : 0;
$partner_sales_this_month = 0.0;
$platform_commission_total = 0.0;
$partner_net_revenue_total = 0.0;
$avg_business_rating = 0.0;
$commission_metrics_are_actual = false;

if ($has_commission_rules) {
    $active_global_commission = ownerScalar(
        $conn,
        "SELECT commission_percent
         FROM commission_rules
         WHERE is_active = 1
           AND scope_type = 'global'
         ORDER BY effective_from DESC, id DESC
         LIMIT 1",
        $platform_commission_percent
    );
    $platform_commission_percent = (float)$active_global_commission;
    $platform_commission_rate = $platform_commission_percent / 100;
}

if ($has_applications && $has_orders && $has_order_items && $has_products) {
    $partner_sales_this_month = (float)ownerScalar(
        $conn,
        "SELECT COALESCE(SUM(oi.total), 0)
         FROM order_items oi
         INNER JOIN products p
            ON (oi.product_id = p.product_id OR oi.product_id = CAST(p.id AS CHAR))
         INNER JOIN orders o ON o.id = oi.order_id
         INNER JOIN franchise_applications fa ON fa.user_id = p.seller_id AND fa.status = 'approved'
         WHERE o.is_archived = 0
           AND o.status IN ({$order_status_scope})
           AND MONTH(o.created_at) = MONTH(CURDATE())
           AND YEAR(o.created_at) = YEAR(CURDATE())",
        0
    );
    $platform_commission_total = $partner_sales_this_month * $platform_commission_rate;
    $partner_net_revenue_total = $partner_sales_this_month - $platform_commission_total;
}

if ($has_partner_settlements) {
    $actual_settlement_rows = (int)ownerScalar(
        $conn,
        "SELECT COUNT(*)
         FROM partner_settlements
         WHERE settlement_status IN ('generated', 'approved', 'paid')",
        0
    );
    if ($actual_settlement_rows > 0) {
        $month_start = date('Y-m-01');
        $month_end = date('Y-m-t');
        $settlement_month_query = "
            SELECT
                COALESCE(SUM(gross_sales), 0) AS gross_sales,
                COALESCE(SUM(commission_amount), 0) AS commission_amount,
                COALESCE(SUM(partner_payout_amount), 0) AS partner_payout_amount
            FROM partner_settlements
            WHERE settlement_status IN ('generated', 'approved', 'paid')
              AND period_end >= '{$month_start}'
              AND period_start <= '{$month_end}'
        ";
        $settlement_month_result = mysqli_query($conn, $settlement_month_query);
        $settlement_month_row = $settlement_month_result ? mysqli_fetch_assoc($settlement_month_result) : null;
        $partner_sales_this_month = (float)($settlement_month_row['gross_sales'] ?? $partner_sales_this_month);
        $platform_commission_total = (float)($settlement_month_row['commission_amount'] ?? $platform_commission_total);
        $partner_net_revenue_total = (float)($settlement_month_row['partner_payout_amount'] ?? $partner_net_revenue_total);
        $commission_metrics_are_actual = true;
    }
}

$recent_applications = ownerTableExists($conn, 'franchise_applications')
    ? ownerRows($conn, "SELECT fa.application_number, COALESCE(NULLIF(fa.business_name, ''), NULLIF(u.business_name, ''), u.full_name, 'Business Partner') AS business_name, COALESCE(u.full_name, 'Unknown Applicant') AS owner_name, fa.status, fa.created_at FROM franchise_applications fa LEFT JOIN users u ON u.id = fa.user_id ORDER BY fa.created_at DESC LIMIT 5")
    : [];

$business_performance_rows = [];
if ($has_applications && $has_users) {
    $partner_control_select_sql = ",
                'active' AS account_control_status,
                '' AS access_restriction_notes";
    if ($has_user_control_status) {
        $partner_control_select_sql = ",
                COALESCE(NULLIF(u.account_control_status, ''), 'active') AS account_control_status,
                " . ($has_user_control_notes ? "COALESCE(u.access_restriction_notes, '')" : "''") . " AS access_restriction_notes";
    }
    $settlement_select_sql = ",
                0 AS settlement_commission_amount,
                0 AS settlement_partner_payout,
                0 AS settlement_gross_sales,
                NULL AS last_paid_at,
                0 AS settlement_count";
    $settlement_join_sql = "";

    if ($has_partner_settlements) {
        $settlement_select_sql = ",
                COALESCE(settlements.total_commission_amount, 0) AS settlement_commission_amount,
                COALESCE(settlements.total_partner_payout, 0) AS settlement_partner_payout,
                COALESCE(settlements.total_settlement_gross, 0) AS settlement_gross_sales,
                settlements.last_paid_at,
                COALESCE(settlements.settlement_count, 0) AS settlement_count";
        $settlement_join_sql = "
         LEFT JOIN (
            SELECT
                partner_user_id,
                COUNT(*) AS settlement_count,
                COALESCE(SUM(gross_sales), 0) AS total_settlement_gross,
                COALESCE(SUM(commission_amount), 0) AS total_commission_amount,
                COALESCE(SUM(partner_payout_amount), 0) AS total_partner_payout,
                MAX(paid_at) AS last_paid_at
            FROM partner_settlements
            WHERE settlement_status IN ('generated', 'approved', 'paid')
            GROUP BY partner_user_id
         ) settlements ON settlements.partner_user_id = u.id";
    }

    $business_performance_rows = ownerRows(
        $conn,
        "SELECT u.id AS partner_user_id,
                COALESCE(NULLIF(fa.business_name, ''), NULLIF(u.business_name, ''), u.full_name, 'Partner Store') AS store_name,
                COALESCE(sales.order_count, 0) AS order_count,
                COALESCE(sales.delivered_orders, 0) AS delivered_orders,
                COALESCE(sales.gross_revenue, 0) AS gross_revenue,
                sales.last_order_at,
                COALESCE(ratings.avg_product_rating, 0) AS avg_product_rating,
                COALESCE(ratings.review_count, 0) AS review_count,
                COALESCE(delivery.avg_delivery_rating, 0) AS avg_delivery_rating,
                COALESCE(delivery.delivery_review_count, 0) AS delivery_review_count,
                COALESCE(ops.cancellations_count, 0) AS cancellations_count,
                COALESCE(ops.refunded_total, 0) AS refunded_total
                {$partner_control_select_sql}
                {$settlement_select_sql}
         FROM franchise_applications fa
         INNER JOIN users u ON u.id = fa.user_id
         LEFT JOIN (
            SELECT p.seller_id,
                   COUNT(DISTINCT o.id) AS order_count,
                   COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.id END) AS delivered_orders,
                   COALESCE(SUM(oi.total), 0) AS gross_revenue,
                   MAX(o.created_at) AS last_order_at
            FROM products p
            INNER JOIN order_items oi
                ON (oi.product_id = p.product_id OR oi.product_id = CAST(p.id AS CHAR))
            INNER JOIN orders o ON o.id = oi.order_id
            WHERE p.seller_id IS NOT NULL
              AND p.is_archived = 0
              AND o.is_archived = 0
              AND o.status IN ({$order_status_scope})
            GROUP BY p.seller_id
         ) sales ON sales.seller_id = u.id
         LEFT JOIN (
            SELECT p.seller_id,
                   ROUND(AVG(CASE WHEN pr.is_approved = 1 THEN pr.rating END), 2) AS avg_product_rating,
                   SUM(CASE WHEN pr.is_approved = 1 THEN 1 ELSE 0 END) AS review_count
            FROM products p
            LEFT JOIN product_reviews pr ON pr.product_id = p.id
            WHERE p.seller_id IS NOT NULL
              AND p.is_archived = 0
            GROUP BY p.seller_id
         ) ratings ON ratings.seller_id = u.id
         LEFT JOIN (
            SELECT seller_orders.seller_id,
                   ROUND(AVG(dr.rating), 2) AS avg_delivery_rating,
                   COUNT(DISTINCT dr.id) AS delivery_review_count
            FROM (
                SELECT DISTINCT p.seller_id, oi.order_id
                FROM products p
                INNER JOIN order_items oi
                    ON (oi.product_id = p.product_id OR oi.product_id = CAST(p.id AS CHAR))
                WHERE p.seller_id IS NOT NULL
            ) seller_orders
            INNER JOIN delivery_reviews dr ON dr.order_id = seller_orders.order_id
            GROUP BY seller_orders.seller_id
         ) delivery ON delivery.seller_id = u.id
         LEFT JOIN (
            SELECT seller_orders.seller_id,
                   COUNT(DISTINCT c.id) AS cancellations_count,
                   COALESCE(SUM(CASE WHEN r.refund_status IN ('Refund Approved', 'Refund Completed') THEN r.refund_amount ELSE 0 END), 0) AS refunded_total
            FROM (
                SELECT DISTINCT p.seller_id, oi.order_id
                FROM products p
                INNER JOIN order_items oi
                    ON (oi.product_id = p.product_id OR oi.product_id = CAST(p.id AS CHAR))
                WHERE p.seller_id IS NOT NULL
            ) seller_orders
            LEFT JOIN cancellations c ON c.order_id = seller_orders.order_id
            LEFT JOIN refunds r ON r.cancellation_id = c.id
            GROUP BY seller_orders.seller_id
         ) ops ON ops.seller_id = u.id
         {$settlement_join_sql}
         WHERE fa.status = 'approved'
         GROUP BY u.id, store_name, sales.order_count, sales.delivered_orders, sales.gross_revenue, sales.last_order_at, ratings.avg_product_rating, ratings.review_count, delivery.avg_delivery_rating, delivery.delivery_review_count, ops.cancellations_count, ops.refunded_total, account_control_status, access_restriction_notes, settlement_commission_amount, settlement_partner_payout, settlement_gross_sales, last_paid_at, settlement_count
         ORDER BY gross_revenue DESC, store_name ASC"
    );
}

$recent_customer_feedback = [];
if ($has_applications && $has_users && $has_products && ($has_product_reviews || $has_delivery_reviews)) {
    $feedback_union_parts = [];

    if ($has_product_reviews) {
        $feedback_union_parts[] = "
            SELECT COALESCE(NULLIF(fa.business_name, ''), NULLIF(owner_u.business_name, ''), owner_u.full_name, 'Partner Store') AS store_name,
                   customer_u.full_name AS customer_name,
                   pr.rating AS rating,
                   pr.comment AS comment,
                   pr.created_at AS created_at,
                   'Store Feedback' AS feedback_type
            FROM product_reviews pr
            INNER JOIN products p ON p.id = pr.product_id
            INNER JOIN franchise_applications fa ON fa.user_id = p.seller_id AND fa.status = 'approved'
            LEFT JOIN users owner_u ON owner_u.id = fa.user_id
            LEFT JOIN users customer_u ON customer_u.id = pr.user_id
            WHERE pr.is_approved = 1";
    }

    if ($has_delivery_reviews && $has_order_items) {
        $feedback_union_parts[] = "
            SELECT seller_orders.store_name AS store_name,
                   customer_u.full_name AS customer_name,
                   dr.rating AS rating,
                   dr.comment AS comment,
                   dr.created_at AS created_at,
                   'Delivery Feedback' AS feedback_type
            FROM delivery_reviews dr
            INNER JOIN (
                SELECT DISTINCT oi.order_id,
                       p.seller_id,
                       COALESCE(NULLIF(fa.business_name, ''), NULLIF(owner_u.business_name, ''), owner_u.full_name, 'Partner Store') AS store_name
                FROM order_items oi
                INNER JOIN products p
                    ON (oi.product_id = p.product_id OR oi.product_id = CAST(p.id AS CHAR))
                INNER JOIN franchise_applications fa ON fa.user_id = p.seller_id AND fa.status = 'approved'
                LEFT JOIN users owner_u ON owner_u.id = fa.user_id
            ) seller_orders ON seller_orders.order_id = dr.order_id
            LEFT JOIN users customer_u ON customer_u.id = dr.user_id";
    }

    if (!empty($feedback_union_parts)) {
        $recent_customer_feedback = ownerRows(
            $conn,
            "SELECT *
             FROM (" . implode(" UNION ALL ", $feedback_union_parts) . ") feedback
             ORDER BY created_at DESC
             LIMIT 8"
        );
    }
}

if (!empty($business_performance_rows)) {
    $rating_total = 0.0;
    $rating_count = 0;
    foreach ($business_performance_rows as &$business_row) {
        $product_rating = (float)($business_row['avg_product_rating'] ?? 0);
        $delivery_rating = (float)($business_row['avg_delivery_rating'] ?? 0);
        $available_ratings = [];
        if ($product_rating > 0) {
            $available_ratings[] = $product_rating;
        }
        if ($delivery_rating > 0) {
            $available_ratings[] = $delivery_rating;
        }
        $business_rating = !empty($available_ratings) ? array_sum($available_ratings) / count($available_ratings) : 0;
        $gross_revenue = (float)($business_row['gross_revenue'] ?? 0);
        $settlement_count = (int)($business_row['settlement_count'] ?? 0);
        $actual_settlement_gross = (float)($business_row['settlement_gross_sales'] ?? 0);
        $actual_commission = (float)($business_row['settlement_commission_amount'] ?? 0);
        $actual_partner_payout = (float)($business_row['settlement_partner_payout'] ?? 0);
        $business_row['business_rating'] = $business_rating;
        $business_row['uses_actual_settlement'] = $settlement_count > 0;
        $business_row['display_gross_revenue'] = $settlement_count > 0 && $actual_settlement_gross > 0 ? $actual_settlement_gross : $gross_revenue;
        $business_row['commission_total'] = $settlement_count > 0 ? $actual_commission : ($gross_revenue * $platform_commission_rate);
        $business_row['partner_net_revenue'] = $settlement_count > 0 ? $actual_partner_payout : ($gross_revenue - ($gross_revenue * $platform_commission_rate));
        $business_row['delivery_rate'] = (int)($business_row['order_count'] ?? 0) > 0
            ? (((int)$business_row['delivered_orders']) / max(1, (int)$business_row['order_count'])) * 100
            : 0;
        if ($business_rating > 0) {
            $rating_total += $business_rating;
            $rating_count++;
        }
    }
    unset($business_row);
    $avg_business_rating = $rating_count > 0 ? $rating_total / $rating_count : 0.0;
}

$recent_orders = ownerTableExists($conn, 'orders')
    ? ownerRows($conn, "SELECT order_number, customer_name, total_amount, status, created_at FROM orders WHERE is_archived = 0 ORDER BY created_at DESC LIMIT 5")
    : [];

$quick_actions = [
    ['label' => 'User & Business', 'href' => '../super_admin/user_business_management.php', 'icon' => 'fa-users-cog', 'meta' => 'Accounts + roles'],
    ['label' => 'Business Monitor', 'href' => '../super_admin/business_monitoring.php', 'icon' => 'fa-store', 'meta' => 'Profiles + performance'],
    ['label' => 'Analytics', 'href' => '../super_admin/analytics_reports.php', 'icon' => 'fa-chart-line', 'meta' => 'Usage trends'],
    ['label' => 'Complaints', 'href' => '../super_admin/reports_complaints.php', 'icon' => 'fa-triangle-exclamation', 'meta' => 'Issue tracking'],
    ['label' => 'Security', 'href' => '../super_admin/security_access_control.php', 'icon' => 'fa-user-shield', 'meta' => 'Access controls'],
    ['label' => 'System', 'href' => '../super_admin/system_monitoring.php', 'icon' => 'fa-server', 'meta' => 'Platform health'],
    ['label' => 'Notifications', 'href' => '../super_admin/notification_center.php', 'icon' => 'fa-bell', 'meta' => 'Alerts center'],
    ['label' => 'Transactions', 'href' => '../super_admin/transactions_financial.php', 'icon' => 'fa-coins', 'meta' => 'Financial monitoring'],
    ['label' => 'Business Apps', 'href' => '../super_admin/franchise_applications.php', 'icon' => 'fa-file-contract', 'meta' => $pending_applications . ' pending'],
    ['label' => 'Users', 'href' => '../super_admin/users.php', 'icon' => 'fa-users-cog', 'meta' => $total_customers . ' customers'],
    ['label' => 'RBAC', 'href' => 'rbac_management.php', 'icon' => 'fa-user-shield', 'meta' => $roles_count . ' roles'],
    ['label' => 'Tenant Tools', 'href' => 'tenant_scope_migration.php', 'icon' => 'fa-diagram-project', 'meta' => 'Owner only']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="../admin/">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard - Lechon Delights</title>
    <link rel="stylesheet" href="../font_awesome/css/all.css">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-topbar .topbar-content {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: nowrap;
        }

        .admin-topbar .topbar-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 10px;
            white-space: nowrap;
        }

        .theme-toggler {
            background: none;
            border: none;
            color: #64748b;
            font-size: 1.2rem;
            cursor: pointer;
            margin: 0;
            padding: 5px;
        }

        .super-owner-page {
            display: grid;
            gap: 18px;
        }

        .owner-hero {
            border-radius: 20px;
            padding: 24px;
            color: #fff;
            background: linear-gradient(135deg, #7f1d1d 0%, #9f1239 50%, #c2410c 100%);
            box-shadow: 0 18px 40px rgba(127, 29, 29, 0.18);
        }

        .owner-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.22);
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 12px;
        }

        .owner-hero h2 {
            margin: 0 0 10px 0;
            font-size: clamp(1.8rem, 3vw, 2.5rem);
            font-weight: 800;
        }

        .owner-hero p {
            margin: 0;
            max-width: 820px;
            color: rgba(255, 255, 255, 0.92);
        }

        .owner-hero-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 18px;
        }

        .owner-hero-meta span {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.14);
            font-weight: 600;
        }

        .owner-metric-grid,
        .owner-action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
        }

        .owner-two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .owner-business-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 14px;
        }

        .owner-business-card {
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 16px;
            background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
            display: grid;
            gap: 14px;
        }

        .owner-business-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .owner-business-head h4 {
            margin: 0 0 4px 0;
            font-size: 1rem;
            font-weight: 800;
            color: #0f172a;
        }

        .owner-business-head small {
            color: #64748b;
        }

        .owner-badge-inline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 10px;
            border-radius: 999px;
            background: #fff1f2;
            color: #9f1239;
            font-size: 0.8rem;
            font-weight: 800;
            white-space: nowrap;
        }

        .owner-business-stats,
        .owner-business-finance {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .owner-business-stats div,
        .owner-business-finance div {
            padding: 10px 12px;
            border-radius: 12px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            display: grid;
            gap: 4px;
        }

        .owner-business-stats span,
        .owner-business-finance span {
            font-size: 0.78rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .owner-business-stats strong,
        .owner-business-finance strong {
            font-size: 0.96rem;
            color: #0f172a;
        }

        .owner-card,
        .owner-section {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05);
        }

        .owner-card {
            padding: 18px;
            display: grid;
            gap: 6px;
        }

        .owner-card strong {
            font-size: 1.9rem;
            line-height: 1.1;
            color: #0f172a;
        }

        .owner-card span {
            font-weight: 700;
            color: #334155;
        }

        .owner-card small,
        .owner-section-head p,
        .owner-stack small {
            color: #64748b;
        }

        .owner-section {
            padding: 18px;
        }

        .owner-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }

        .owner-section-head h3 {
            margin: 0;
            font-size: 1.08rem;
            font-weight: 800;
            color: #0f172a;
        }

        .owner-section-head p {
            margin: 4px 0 0;
        }

        .owner-action {
            display: block;
            padding: 16px;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
            text-decoration: none;
            color: inherit;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .owner-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.08);
            color: inherit;
        }

        .owner-action i {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            margin-bottom: 10px;
            background: #fff1f2;
            color: #9f1239;
        }

        .owner-action strong {
            display: block;
            margin-bottom: 4px;
        }

        .owner-action small {
            color: #64748b;
        }

        .owner-list {
            display: grid;
            gap: 10px;
        }

        .owner-list-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }

        .owner-stack {
            align-items: flex-start;
        }

        .owner-stack div {
            display: grid;
            gap: 4px;
        }

        .owner-link {
            color: #9f1239;
            text-decoration: none;
            font-weight: 700;
        }

        .owner-empty {
            padding: 18px;
            border-radius: 14px;
            border: 1px dashed #cbd5e1;
            background: #f8fafc;
            color: #64748b;
            text-align: center;
        }

        .owner-note {
            margin-top: -4px;
            padding: 12px 14px;
            border-radius: 14px;
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #9a3412;
            font-size: 0.9rem;
        }

        .owner-alert {
            padding: 12px 14px;
            border-radius: 14px;
            font-size: 0.92rem;
            border: 1px solid transparent;
        }

        .owner-alert.success {
            background: #ecfdf5;
            border-color: #a7f3d0;
            color: #065f46;
        }

        .owner-alert.error {
            background: #fff1f2;
            border-color: #fecdd3;
            color: #9f1239;
        }

        .owner-control-form {
            display: grid;
            gap: 10px;
            border-top: 1px solid #e2e8f0;
            padding-top: 12px;
        }

        .owner-control-grid {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 10px;
            align-items: end;
        }

        .owner-control-form label {
            display: block;
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 4px;
        }

        .owner-control-form select,
        .owner-control-form input {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 9px 10px;
            font-size: 0.9rem;
            background: #fff;
        }

        .owner-control-submit {
            border: none;
            border-radius: 10px;
            padding: 10px 14px;
            background: #9f1239;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        .owner-status-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .owner-status-pill.active { background: #dcfce7; color: #166534; }
        .owner-status-pill.restricted { background: #fef3c7; color: #92400e; }
        .owner-status-pill.suspended { background: #fde68a; color: #92400e; }
        .owner-status-pill.banned { background: #fee2e2; color: #b91c1c; }

        body.dark-mode {
            background: #0f172a !important;
            color: #e2e8f0 !important;
        }

        body.dark-mode .admin-content,
        body.dark-mode .admin-main,
        body.dark-mode .admin-topbar,
        body.dark-mode .owner-card,
        body.dark-mode .owner-section {
            background: #111827 !important;
            color: #e2e8f0 !important;
            border-color: #374151 !important;
        }

        body.dark-mode .owner-card strong,
        body.dark-mode .owner-card span,
        body.dark-mode .owner-section-head h3,
        body.dark-mode .owner-action strong,
        body.dark-mode .owner-list-item b,
        body.dark-mode .owner-business-head h4,
        body.dark-mode .owner-business-stats strong,
        body.dark-mode .owner-business-finance strong {
            color: #f8fafc !important;
        }

        body.dark-mode .owner-card small,
        body.dark-mode .owner-section-head p,
        body.dark-mode .owner-action small,
        body.dark-mode .owner-stack small,
        body.dark-mode .theme-toggler {
            color: #cbd5e1 !important;
        }

        body.dark-mode .owner-action,
        body.dark-mode .owner-list-item,
        body.dark-mode .owner-empty,
        body.dark-mode .owner-business-card,
        body.dark-mode .owner-business-stats div,
        body.dark-mode .owner-business-finance div,
        body.dark-mode .owner-note,
        body.dark-mode .owner-control-form select,
        body.dark-mode .owner-control-form input,
        body.dark-mode .owner-alert {
            background: #1f2937 !important;
            border-color: #374151 !important;
        }

        body.dark-mode .owner-business-head small,
        body.dark-mode .owner-business-stats span,
        body.dark-mode .owner-business-finance span,
        body.dark-mode .owner-badge-inline,
        body.dark-mode .owner-control-form label {
            color: #cbd5e1 !important;
        }

        @media (max-width: 960px) {
            .owner-two-col {
                grid-template-columns: 1fr;
            }
            .owner-control-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="page-loader"><div class="spinner"></div></div>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        <div class="admin-content">
            <div class="admin-topbar">
                <div class="topbar-content">
                    <button class="sidebar-toggler" id="sidebarToggler"><i class="fas fa-bars"></i></button>
                    <h1>Owner Dashboard</h1>
                    <button class="theme-toggler" id="themeToggler" title="Toggle Theme"><i class="fas fa-moon"></i></button>
                    <div class="topbar-right">
                        <div class="date-display" id="currentDate"></div>
                        <div class="admin-profile">
                            <span><?php echo htmlspecialchars($admin_info['full_name'] ?? 'System Owner'); ?></span>
                            <i class="fas fa-user-shield"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="admin-main super-owner-page">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="owner-alert success"><?php echo htmlspecialchars((string)$_SESSION['success']); unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="owner-alert error"><?php echo htmlspecialchars((string)$_SESSION['error']); unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <div class="owner-hero">
                    <span class="owner-badge"><i class="fas fa-crown"></i> System Owner Control Center</span>
                    <h2>Full oversight for your integrated platform</h2>
                    <p>This dashboard is exclusive to your super admin account and keeps users, partner onboarding, system governance, and platform operations in one place.</p>
                    <div class="owner-hero-meta">
                        <span><i class="fas fa-store"></i> <?php echo number_format($approved_partners); ?> partners</span>
                        <span><i class="fas fa-hourglass-half"></i> <?php echo number_format($pending_applications); ?> pending apps</span>
                        <span><i class="fas fa-hand-holding-dollar"></i> PHP <?php echo number_format($partner_sales_this_month, 2); ?> partner sales in <?php echo htmlspecialchars($current_month_label); ?></span>
                        <span><i class="fas fa-percent"></i> <?php echo number_format($platform_commission_percent, 2); ?>% commission rate</span>
                    </div>
                </div>

                <div class="owner-metric-grid">
                    <div class="owner-card"><strong><?php echo number_format($pending_applications); ?></strong><span>Pending business applications</span><small>Owner-only approval queue</small></div>
                    <div class="owner-card"><strong><?php echo number_format($approved_partners); ?></strong><span>Approved partners</span><small>Active tenant businesses</small></div>
                    <div class="owner-card"><strong><?php echo number_format($total_customers); ?></strong><span>Customer accounts</span><small>Platform-wide registered users</small></div>
                    <div class="owner-card"><strong><?php echo number_format($total_admins); ?></strong><span>Admin accounts</span><small><?php echo number_format($total_employees); ?> employee records</small></div>
                    <div class="owner-card"><strong><?php echo $avg_business_rating > 0 ? number_format($avg_business_rating, 2) : '0.00'; ?></strong><span>Average business rating</span><small>From store and delivery feedback</small></div>
                    <div class="owner-card"><strong>PHP <?php echo number_format($partner_sales_this_month, 2); ?></strong><span>Partner sales this month</span><small>Gross revenue generated by approved businesses</small></div>
                    <div class="owner-card"><strong>PHP <?php echo number_format($platform_commission_total, 2); ?></strong><span><?php echo $commission_metrics_are_actual ? 'Actual platform commission' : 'Estimated platform commission'; ?></span><small>Based on <?php echo number_format($platform_commission_percent, 2); ?>% commission rate</small></div>
                    <div class="owner-card"><strong>PHP <?php echo number_format($partner_net_revenue_total, 2); ?></strong><span><?php echo $commission_metrics_are_actual ? 'Actual partner payout total' : 'Estimated partner net revenue'; ?></span><small>Gross sales less platform commission</small></div>
                    <div class="owner-card"><strong>PHP <?php echo number_format($monthly_revenue, 2); ?></strong><span>Platform revenue this month</span><small>Net income PHP <?php echo number_format($net_income, 2); ?></small></div>
                    <div class="owner-card"><strong><?php echo number_format($today_orders); ?></strong><span>Orders today</span><small><?php echo number_format($active_deliveries); ?> active deliveries</small></div>
                </div>
                <div class="owner-note">
                    <?php if ($commission_metrics_are_actual): ?>
                        Commission and partner payout figures are now coming from real `partner_settlements` records using the configured commission rules. No partner product list is shown in this owner dashboard.
                    <?php else: ?>
                        Commission and partner revenue figures are still estimated from approved partner order sales using a <?php echo number_format($platform_commission_percent, 2); ?>% commission rate. Run Tenant Scope Migration once to create and backfill real settlement records.
                    <?php endif; ?>
                </div>
                <?php if (!$has_user_control_status): ?>
                    <div class="owner-note">
                        Partner suspension, ban, and restriction controls will appear here after you run <a href="tenant_scope_migration.php" class="owner-link">Tenant Scope Migration</a>.
                    </div>
                <?php endif; ?>

                <div class="owner-section">
                    <div class="owner-section-head">
                        <div>
                            <h3>Owner Quick Controls</h3>
                            <p>Direct links for the modules that should remain under your authority.</p>
                        </div>
                    </div>
                    <div class="owner-action-grid">
                        <?php foreach ($quick_actions as $action): ?>
                            <a class="owner-action" href="<?php echo htmlspecialchars($action['href']); ?>">
                                <i class="fas <?php echo htmlspecialchars($action['icon']); ?>"></i>
                                <strong><?php echo htmlspecialchars($action['label']); ?></strong>
                                <small><?php echo htmlspecialchars($action['meta']); ?></small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="owner-two-col">
                    <div class="owner-section">
                        <div class="owner-section-head">
                            <div>
                                <h3>Platform Watchlist</h3>
                                <p>Important owner-level signals across the whole system.</p>
                            </div>
                        </div>
                        <div class="owner-list">
                            <div class="owner-list-item"><span>Pending partner approvals</span><b><?php echo number_format($pending_applications); ?></b></div>
                            <div class="owner-list-item"><span>Low stock items across stores</span><b><?php echo number_format($low_stock_items); ?></b></div>
                            <div class="owner-list-item"><span>Active store locations</span><b><?php echo number_format($store_locations); ?></b></div>
                            <div class="owner-list-item"><span><?php echo $commission_metrics_are_actual ? 'Actual platform commission' : 'Estimated platform commission'; ?></span><b>PHP <?php echo number_format($platform_commission_total, 2); ?></b></div>
                            <div class="owner-list-item"><span>RBAC permissions configured</span><b><?php echo number_format($permissions_count); ?></b></div>
                        </div>
                    </div>

                    <div class="owner-section">
                        <div class="owner-section-head">
                            <div>
                                <h3>Recent Business Applications</h3>
                                <p>Latest onboarding records visible only to your owner dashboard.</p>
                            </div>
                            <a href="../super_admin/franchise_applications.php" class="owner-link">View all</a>
                        </div>
                        <?php if (!empty($recent_applications)): ?>
                            <div class="owner-list">
                                <?php foreach ($recent_applications as $application): ?>
                                    <div class="owner-list-item owner-stack">
                                        <div>
                                            <strong><?php echo htmlspecialchars($application['application_number'] ?? 'N/A'); ?></strong>
                                            <small><?php echo htmlspecialchars($application['business_name'] ?? 'Business Partner'); ?> by <?php echo htmlspecialchars($application['owner_name'] ?? 'Unknown'); ?></small>
                                        </div>
                                        <b><?php echo htmlspecialchars(ucfirst((string)($application['status'] ?? 'unknown'))); ?></b>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="owner-empty">No business applications found.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="owner-section">
                    <div class="owner-section-head">
                        <div>
                            <h3>Business Performance Board</h3>
                            <p>Strategic performance view for each registered business without exposing their product catalog.</p>
                        </div>
                    </div>
                    <?php if (!empty($business_performance_rows)): ?>
                        <div class="owner-business-grid">
                            <?php foreach ($business_performance_rows as $business): ?>
                                <div class="owner-business-card">
                                    <div class="owner-business-head">
                                        <div>
                                            <h4><?php echo htmlspecialchars($business['store_name'] ?? 'Partner Store'); ?></h4>
                                            <small>
                                                <?php if (!empty($business['last_order_at'])): ?>
                                                    Last order <?php echo date('M d, Y h:i A', strtotime($business['last_order_at'])); ?>
                                                <?php else: ?>
                                                    No orders yet
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                        <div style="display:grid;gap:8px;justify-items:end;">
                                            <span class="owner-badge-inline"><?php echo ($business['business_rating'] ?? 0) > 0 ? number_format((float)$business['business_rating'], 2) . '/5' : 'No rating'; ?></span>
                                            <span class="owner-status-pill <?php echo htmlspecialchars(strtolower((string)($business['account_control_status'] ?? 'active'))); ?>">
                                                <?php echo htmlspecialchars(ucfirst((string)($business['account_control_status'] ?? 'active'))); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="owner-business-stats">
                                        <div><span>Orders</span><strong><?php echo number_format((int)($business['order_count'] ?? 0)); ?></strong></div>
                                        <div><span>Delivered</span><strong><?php echo number_format((int)($business['delivered_orders'] ?? 0)); ?></strong></div>
                                        <div><span>Delivery Rate</span><strong><?php echo number_format((float)($business['delivery_rate'] ?? 0), 1); ?>%</strong></div>
                                        <div><span>Store Reviews</span><strong><?php echo number_format((int)($business['review_count'] ?? 0)); ?></strong></div>
                                        <div><span>Delivery Reviews</span><strong><?php echo number_format((int)($business['delivery_review_count'] ?? 0)); ?></strong></div>
                                        <div><span>Cancellations</span><strong><?php echo number_format((int)($business['cancellations_count'] ?? 0)); ?></strong></div>
                                    </div>
                                    <div class="owner-business-finance">
                                        <div><span>Gross Revenue</span><strong>PHP <?php echo number_format((float)($business['display_gross_revenue'] ?? 0), 2); ?></strong></div>
                                        <div><span><?php echo !empty($business['uses_actual_settlement']) ? 'Commission' : 'Est. Commission'; ?></span><strong>PHP <?php echo number_format((float)($business['commission_total'] ?? 0), 2); ?></strong></div>
                                        <div><span>Partner Net</span><strong>PHP <?php echo number_format((float)($business['partner_net_revenue'] ?? 0), 2); ?></strong></div>
                                        <div><span>Refunded</span><strong>PHP <?php echo number_format((float)($business['refunded_total'] ?? 0), 2); ?></strong></div>
                                    </div>
                                    <?php if (!empty(trim((string)($business['access_restriction_notes'] ?? '')))): ?>
                                        <div class="owner-note" style="margin-top:0;">
                                            Control note: <?php echo htmlspecialchars((string)$business['access_restriction_notes']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($has_user_control_status): ?>
                                        <form method="post" class="owner-control-form">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                            <input type="hidden" name="partner_user_id" value="<?php echo (int)($business['partner_user_id'] ?? 0); ?>">
                                            <input type="hidden" name="partner_control_action" value="1">
                                            <div class="owner-control-grid">
                                                <div>
                                                    <label for="target_status_<?php echo (int)($business['partner_user_id'] ?? 0); ?>">Partner Access</label>
                                                    <select id="target_status_<?php echo (int)($business['partner_user_id'] ?? 0); ?>" name="target_status">
                                                        <?php $selected_status = strtolower((string)($business['account_control_status'] ?? 'active')); ?>
                                                        <option value="active" <?php echo $selected_status === 'active' ? 'selected' : ''; ?>>Active</option>
                                                        <option value="restricted" <?php echo $selected_status === 'restricted' ? 'selected' : ''; ?>>Restricted</option>
                                                        <option value="suspended" <?php echo $selected_status === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                                        <option value="banned" <?php echo $selected_status === 'banned' ? 'selected' : ''; ?>>Banned</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label for="control_note_<?php echo (int)($business['partner_user_id'] ?? 0); ?>">Note</label>
                                                    <input id="control_note_<?php echo (int)($business['partner_user_id'] ?? 0); ?>" type="text" name="control_note" value="<?php echo htmlspecialchars((string)($business['access_restriction_notes'] ?? '')); ?>" placeholder="Reason or internal note">
                                                </div>
                                                <div>
                                                    <button type="submit" class="owner-control-submit">Apply</button>
                                                </div>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="owner-empty">No registered business performance data is available yet.</div>
                    <?php endif; ?>
                </div>

                <div class="owner-two-col">
                    <div class="owner-section">
                        <div class="owner-section-head">
                            <div>
                                <h3>Customer Feedback by Business</h3>
                                <p>Recent customer sentiment tied to each business and their operations.</p>
                            </div>
                        </div>
                        <?php if (!empty($recent_customer_feedback)): ?>
                            <div class="owner-list">
                                <?php foreach ($recent_customer_feedback as $feedback): ?>
                                    <div class="owner-list-item owner-stack">
                                        <div>
                                            <strong><?php echo htmlspecialchars($feedback['store_name'] ?? 'Partner Store'); ?></strong>
                                            <small><?php echo htmlspecialchars($feedback['customer_name'] ?? 'Anonymous Customer'); ?>, <?php echo htmlspecialchars($feedback['feedback_type'] ?? 'Feedback'); ?>, <?php echo !empty($feedback['created_at']) ? date('M d, Y h:i A', strtotime($feedback['created_at'])) : 'N/A'; ?></small>
                                            <small><?php echo htmlspecialchars(trim((string)($feedback['comment'] ?? '')) !== '' ? (string)$feedback['comment'] : 'No written comment provided.'); ?></small>
                                        </div>
                                        <b><?php echo number_format((float)($feedback['rating'] ?? 0), 1); ?>/5</b>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="owner-empty">No customer feedback for partner businesses yet.</div>
                        <?php endif; ?>
                    </div>

                    <div class="owner-section">
                        <div class="owner-section-head">
                            <div>
                                <h3>Latest Orders</h3>
                                <p>Recent order stream across the whole platform.</p>
                            </div>
                        </div>
                        <?php if (!empty($recent_orders)): ?>
                            <div class="owner-list">
                                <?php foreach ($recent_orders as $order): ?>
                                    <div class="owner-list-item owner-stack">
                                        <div>
                                            <strong><?php echo htmlspecialchars($order['order_number'] ?? 'N/A'); ?></strong>
                                            <small><?php echo htmlspecialchars($order['customer_name'] ?? 'Unknown'); ?>, <?php echo !empty($order['created_at']) ? date('M d, Y h:i A', strtotime($order['created_at'])) : 'N/A'; ?></small>
                                        </div>
                                        <b>PHP <?php echo number_format((float)($order['total_amount'] ?? 0), 2); ?></b>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="owner-empty">No orders found yet.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/jquery-3.7.1.min.js"></script>
    <script src="../js/bootstrap.bundle.min.js"></script>
    <script src="admin.js"></script>
    <script>
        const body = document.body;
        const themeToggler = document.getElementById('themeToggler');
        const themeIcon = themeToggler ? themeToggler.querySelector('i') : null;
        const dateDisplay = document.getElementById('currentDate');

        if (localStorage.getItem('theme') === 'dark') {
            body.classList.add('dark-mode');
            if (themeIcon) {
                themeIcon.className = 'fas fa-sun';
            }
        }

        if (themeToggler) {
            themeToggler.addEventListener('click', () => {
                body.classList.toggle('dark-mode');
                const dark = body.classList.contains('dark-mode');
                localStorage.setItem('theme', dark ? 'dark' : 'light');
                if (themeIcon) {
                    themeIcon.className = dark ? 'fas fa-sun' : 'fas fa-moon';
                }
            });
        }

        if (dateDisplay) {
            dateDisplay.textContent = new Date().toLocaleString([], {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: 'numeric',
                minute: '2-digit'
            });
        }
    </script>
</body>
</html>
