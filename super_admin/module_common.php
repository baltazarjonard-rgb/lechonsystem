<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/security.php';

checkAdminAccess();

$current_admin_id = (int)($_SESSION['user_id'] ?? 0);
$is_super_admin_user = $current_admin_id > 0 && function_exists('isSuperAdmin')
    ? isSuperAdmin($conn, $current_admin_id)
    : (strtolower(trim((string)($_SESSION['role_name'] ?? ''))) === 'super_admin');

if (!$is_super_admin_user) {
    denyAdminAccess('Access Denied: Only the system owner (super admin) can access this module.');
}

$admin_info = getAdminInfo($conn);
$csrf_token = generateCSRFToken();

function saTableExists($conn, $table_name) {
    static $cache = [];
    $table_name = trim((string)$table_name);
    if ($table_name === '') {
        return false;
    }
    if (array_key_exists($table_name, $cache)) {
        return $cache[$table_name];
    }

    $safe_table = mysqli_real_escape_string($conn, $table_name);
    $result = mysqli_query($conn, "SHOW TABLES LIKE '{$safe_table}'");
    return $cache[$table_name] = ($result && mysqli_num_rows($result) > 0);
}

function saColumnExists($conn, $table_name, $column_name) {
    static $cache = [];
    $table_name = trim((string)$table_name);
    $column_name = trim((string)$column_name);
    $cache_key = $table_name . '.' . $column_name;

    if ($table_name === '' || $column_name === '') {
        return false;
    }
    if (array_key_exists($cache_key, $cache)) {
        return $cache[$cache_key];
    }
    if (!saTableExists($conn, $table_name)) {
        return $cache[$cache_key] = false;
    }

    $safe_table = mysqli_real_escape_string($conn, $table_name);
    $safe_column = mysqli_real_escape_string($conn, $column_name);
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `{$safe_table}` LIKE '{$safe_column}'");
    return $cache[$cache_key] = ($result && mysqli_num_rows($result) > 0);
}

function saQueryRows($conn, $query) {
    $result = mysqli_query($conn, $query);
    if (!$result) {
        return [];
    }

    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_free_result($result);
    return $rows;
}

function saQueryScalar($conn, $query, $default = 0) {
    $result = mysqli_query($conn, $query);
    if (!$result) {
        return $default;
    }

    $row = mysqli_fetch_row($result);
    mysqli_free_result($result);
    return $row[0] ?? $default;
}

function saEscapeLike($conn, $value) {
    $safe = mysqli_real_escape_string($conn, (string)$value);
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $safe);
}

function saSetFlash($type, $message) {
    if (!isset($_SESSION['sa_flash']) || !is_array($_SESSION['sa_flash'])) {
        $_SESSION['sa_flash'] = [];
    }
    $_SESSION['sa_flash'][] = [
        'type' => in_array($type, ['success', 'danger', 'warning', 'info'], true) ? $type : 'info',
        'message' => (string)$message
    ];
}

function saPullFlash() {
    $messages = (isset($_SESSION['sa_flash']) && is_array($_SESSION['sa_flash'])) ? $_SESSION['sa_flash'] : [];
    unset($_SESSION['sa_flash']);
    return $messages;
}

function saRequireValidCsrf($token, $redirect_url) {
    if (!validateCSRFToken($token)) {
        saSetFlash('danger', 'Invalid request token. Please refresh and try again.');
        header('Location: ' . $redirect_url);
        exit;
    }
}

function saLogAudit($conn, $user_id, $action, $module, $description) {
    if (!saTableExists($conn, 'audit_logs')) {
        return;
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $sql = "INSERT INTO audit_logs (user_id, action, module, description, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return;
    }

    $uid = (int)$user_id;
    $action = substr(trim((string)$action), 0, 100);
    $module = substr(trim((string)$module), 0, 50);
    $description = (string)$description;
    mysqli_stmt_bind_param($stmt, "isssss", $uid, $action, $module, $description, $ip, $user_agent);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function saFormatDateTime($value, $format = 'M d, Y h:i A', $fallback = '-') {
    $text = trim((string)$value);
    if ($text === '' || $text === '0000-00-00' || $text === '0000-00-00 00:00:00') {
        return $fallback;
    }

    $timestamp = strtotime($text);
    if ($timestamp === false) {
        return $fallback;
    }

    return date($format, $timestamp);
}

function saFormatCurrency($amount) {
    return 'PHP ' . number_format((float)$amount, 2);
}

function saOutputCsv($filename, array $headers, array $rows) {
    $safe_filename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', (string)$filename);
    if ($safe_filename === '') {
        $safe_filename = 'export.csv';
    }
    if (stripos($safe_filename, '.csv') === false) {
        $safe_filename .= '.csv';
    }

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $safe_filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    if ($out === false) {
        exit;
    }

    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

function saRenderModuleHeader($page_title, $page_heading, $admin_info) {
    $safe_title = htmlspecialchars((string)$page_title, ENT_QUOTES, 'UTF-8');
    $safe_heading = htmlspecialchars((string)$page_heading, ENT_QUOTES, 'UTF-8');
    $safe_admin_name = htmlspecialchars((string)($admin_info['full_name'] ?? 'Super Admin'), ENT_QUOTES, 'UTF-8');
    $flash_messages = saPullFlash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="../admin/">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $safe_title; ?> - Super Admin</title>
    <link rel="stylesheet" href="../font_awesome/css/all.css">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="../super_admin/modules.css">
</head>
<body>
    <div class="page-loader"><div class="spinner"></div></div>
    <div class="admin-container">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <div class="admin-content">
            <div class="admin-topbar">
                <div class="topbar-content">
                    <button class="sidebar-toggler" id="sidebarToggler"><i class="fas fa-bars"></i></button>
                    <h1><?php echo $safe_heading; ?></h1>
                    <button class="theme-toggler" id="themeToggler" title="Toggle Theme">
                        <i class="fas fa-moon"></i>
                    </button>
                    <div class="topbar-right">
                        <div class="date-display" id="currentDate"></div>
                        <div class="admin-profile">
                            <span><?php echo $safe_admin_name; ?></span>
                            <i class="fas fa-user-circle"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-main">
                <?php foreach ($flash_messages as $message): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8'); ?> alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars((string)$message['message'], ENT_QUOTES, 'UTF-8'); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endforeach; ?>
    <?php
}

function saRenderModuleFooter($extra_scripts = '') {
    ?>
            </div>
        </div>
    </div>

    <script src="../js/jquery-3.7.1.min.js"></script>
    <script src="../js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="admin.js"></script>
    <script>
        (function() {
            const themeToggler = document.getElementById('themeToggler');
            if (!themeToggler) return;
            const body = document.body;
            const icon = themeToggler.querySelector('i');

            if (localStorage.getItem('theme') === 'dark') {
                body.classList.add('dark-mode');
                if (icon) {
                    icon.classList.remove('fa-moon');
                    icon.classList.add('fa-sun');
                }
            }

            themeToggler.addEventListener('click', () => {
                body.classList.toggle('dark-mode');
                const isDark = body.classList.contains('dark-mode');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
                if (icon) {
                    icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
                }
            });
        })();
    </script>
    <?php if ($extra_scripts !== ''): ?>
        <?php echo $extra_scripts; ?>
    <?php endif; ?>
</body>
</html>
    <?php
}
