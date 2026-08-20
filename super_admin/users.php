<?php
session_start();
include 'auth.php';
include '../includes/config.php';

checkAdminAccess();
$current_admin_id = (int)($_SESSION['user_id'] ?? 0);
$is_super_admin_user = $current_admin_id > 0 && function_exists('isSuperAdmin')
    ? isSuperAdmin($conn, $current_admin_id)
    : (strtolower(trim((string)($_SESSION['role_name'] ?? ''))) === 'super_admin');
if (!$is_super_admin_user) {
    denyAdminAccess('Access Denied: Only the system owner (super admin) can access Users Management.');
}
$admin_info = getAdminInfo($conn);

// Get user statistics
$user_stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN account_type = 'individual' THEN 1 ELSE 0 END) as individual,
    SUM(CASE WHEN account_type = 'organization' THEN 1 ELSE 0 END) as organization,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active
    FROM users WHERE user_type = 'customer'";
$user_stats_result = mysqli_query($conn, $user_stats_query);
$user_stats = mysqli_fetch_assoc($user_stats_result);

// Handle deactivate/activate user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $user_id = intval($_POST['user_id']);
    $action = $_POST['action'];
    
    if ($action === 'deactivate') {
        $update_query = "UPDATE users SET is_active = 0 WHERE id = ? AND id != ?";
    } else {
        $update_query = "UPDATE users SET is_active = 1 WHERE id = ?";
    }
    
    $stmt = mysqli_prepare($conn, $action === 'deactivate' ? $update_query : "UPDATE users SET is_active = 1 WHERE id = ?");
    if ($action === 'deactivate') {
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $_SESSION['user_id']);
    } else {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
    }
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['success'] = "User status updated successfully.";
}

// Get filter
$search = isset($_GET['search']) ? $_GET['search'] : '';
$user_type = isset($_GET['user_type']) ? $_GET['user_type'] : '';

// Build query
$where_clauses = [];
$params = [];
$param_types = '';

$where_clauses[] = "u.user_type = 'customer'";

if ($user_type !== '') {
    $where_clauses[] = "u.account_type = ?";
    $params[] = $user_type;
    $param_types .= 's';
}
if ($search !== '') {
    $where_clauses[] = "(u.full_name LIKE ? OR u.email LIKE ?)";
    $search_like = "%{$search}%";
    $params[] = $search_like;
    $params[] = $search_like;
    $param_types .= 'ss';
}

$where_clause = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";
$users_query = "SELECT u.*, COUNT(o.id) as order_count 
                FROM users u 
                LEFT JOIN orders o ON u.id = o.user_id 
                $where_clause 
                GROUP BY u.id
                ORDER BY u.created_at DESC";
$stmt = mysqli_prepare($conn, $users_query);
if (count($params) > 0) {
    mysqli_stmt_bind_param($stmt, $param_types, ...$params);
}
mysqli_stmt_execute($stmt);
$users_result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="../admin/">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management - Admin Dashboard</title>
    <link rel="stylesheet" href="../font_awesome/css/all.css">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Dark Mode Styles */
        :root {
            --bg-color-dark: #1a1a1a;
            --text-color-dark: #e0e0e0;
            --card-bg-dark: #2d2d2d;
            --border-color-dark: #404040;
        }

        body.dark-mode {
            background-color: var(--bg-color-dark) !important;
            color: var(--text-color-dark) !important;
        }

        body.dark-mode .admin-content,
        body.dark-mode .admin-container {
            background-color: var(--bg-color-dark) !important;
        }

        body.dark-mode .admin-topbar,
        body.dark-mode .stat-card,
        body.dark-mode .card,
        body.dark-mode .card-header,
        body.dark-mode .card-body,
        body.dark-mode .admin-table,
        body.dark-mode .admin-table th,
        body.dark-mode .admin-table td,
        body.dark-mode .modal-content,
        body.dark-mode .modal-header,
        body.dark-mode .modal-footer,
        body.dark-mode .form-control,
        body.dark-mode .form-select {
            background-color: var(--card-bg-dark) !important;
            color: var(--text-color-dark) !important;
            border-color: var(--border-color-dark) !important;
        }

        body.dark-mode h1, body.dark-mode h2, body.dark-mode h3, 
        body.dark-mode h4, body.dark-mode h5, body.dark-mode h6,
        body.dark-mode strong, body.dark-mode b,
        body.dark-mode .admin-topbar h1,
        body.dark-mode label,
        body.dark-mode .modal-title {
            color: var(--text-color-dark) !important;
        }

        .theme-toggler {
            background: none;
            border: none;
            color: #666;
            font-size: 1.2rem;
            cursor: pointer;
            margin: 0 15px;
            padding: 5px;
            transition: color 0.3s;
        }

        body.dark-mode .theme-toggler {
            color: #ffc107;
        }
    </style>
</head>
<body>
    <div class="page-loader">
        <div class="spinner"></div>
    </div>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="admin-content">
            <div class="admin-topbar">
                <div class="topbar-content">
                    <button class="sidebar-toggler" id="sidebarToggler"><i class="fas fa-bars"></i></button>
                    <h1>Users Management</h1>
                    <button class="theme-toggler" id="themeToggler" title="Toggle Theme">
                        <i class="fas fa-moon"></i>
                    </button>
                    <div class="topbar-right">
                        <div class="date-display" id="currentDate"></div>
                        <div class="admin-profile">
                            <span><?php echo htmlspecialchars($admin_info['full_name']); ?></span>
                            <i class="fas fa-user-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="admin-main">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon blue">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3 data-count="<?php echo $user_stats['total'] ?? 0; ?>">0</h3>
                            <p>Total Customers</p>
                        </div>
                    </div>
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon green">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-content">
                            <h3 data-count="<?php echo $user_stats['active'] ?? 0; ?>">0</h3>
                            <p>Active Customers</p>
                        </div>
                    </div>
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon purple">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="stat-content">
                            <h3 data-count="<?php echo $user_stats['organization'] ?? 0; ?>">0</h3>
                            <p>Organizations</p>
                        </div>
                    </div>
                </div>

                <div class="section-header">
                    <h2>All Users</h2>
                    <form method="GET" class="filter-form">
                        <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        <select name="user_type" class="form-select" onchange="this.form.submit()">
                            <option value="">All Types</option>
                            <option value="individual" <?php echo $user_type === 'individual' ? 'selected' : ''; ?>>Individual</option>
                            <option value="organization" <?php echo $user_type === 'organization' ? 'selected' : ''; ?>>Organization</option>
                        </select>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
                    </form>
                </div>
                
                <div class="table-responsive fade-in-up">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Type</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Orders</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (mysqli_num_rows($users_result) > 0) {
                                while ($user = mysqli_fetch_assoc($users_result)) {
                                    $count_row = ['count' => $user['order_count']];
                                    $status_class = $user['is_active'] ? 'badge-success' : 'badge-danger';
                                    $status_text = $user['is_active'] ? 'Active' : 'Inactive';
                                    
                                    echo "
                                    <tr>
                                        <td><strong>{$user['full_name']}</strong></td>
                                        <td>{$user['email']}</td>
                                        <td>" . ucfirst($user['account_type']) . "</td>
                                        <td>{$user['phone']}</td>
                                        <td><span class='status-badge $status_class'>$status_text</span></td>
                                        <td>{$count_row['count']}</td>
                                        <td>" . date('M d, Y', strtotime($user['created_at'])) . "</td>
                                        <td>
                                            <button class='btn-icon' data-bs-toggle='modal' data-bs-target='#userModal' onclick='loadUserDetails({$user['id']})' title='View Details'>
                                                <i class='fas fa-eye'></i>
                                            </button>
                                            <form method='POST' style='display:inline;'>
                                                <input type='hidden' name='user_id' value='{$user['id']}'>
                                                <input type='hidden' name='action' value='" . ($user['is_active'] ? 'deactivate' : 'activate') . "'>
                                                <button type='submit' class='btn-icon' title='" . ($user['is_active'] ? 'Deactivate' : 'Activate') . "'>
                                                    <i class='fas fa-" . ($user['is_active'] ? 'ban' : 'check') . "'></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    ";
                                }
                            } else {
                                echo "<tr><td colspan='8' class='text-center text-muted'>No users found</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- User Details Modal -->
    <div class="modal fade" id="userModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">User Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="userDetails">
                    <!-- Loaded via JS -->
                </div>
            </div>
        </div>
    </div>
    
    <script src="../js/jquery-3.7.1.min.js"></script>
    <script src="../js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="admin.js"></script>
    <script>
        // Theme Toggler
        const themeToggler = document.getElementById('themeToggler');
        const body = document.body;
        const icon = themeToggler.querySelector('i');

        // Check local storage
        if (localStorage.getItem('theme') === 'dark') {
            body.classList.add('dark-mode');
            icon.classList.remove('fa-moon');
            icon.classList.add('fa-sun');
        }

        themeToggler.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            const isDark = body.classList.contains('dark-mode');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
        });

        function loadUserDetails(userId) {
            $.ajax({
                url: '../super_admin/get_user_details.php',
                type: 'GET',
                data: { id: userId },
                success: function(response) {
                    $('#userDetails').html(response);
                }
            });
        }
    </script>
</body>
</html>
