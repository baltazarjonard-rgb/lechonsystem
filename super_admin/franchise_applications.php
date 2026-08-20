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
    denyAdminAccess('Access Denied: Only the system owner (super admin) can access Business Applications.');
}
$admin_info = getAdminInfo($conn);

function parseCityProvinceFromLocation($proposed_location, $business_address) {
    $source = trim((string)$proposed_location);
    if ($source === '') {
        $source = trim((string)$business_address);
    }

    $segments = array_values(array_filter(array_map('trim', explode(',', $source)), function ($value) {
        return $value !== '';
    }));

    $city = 'Metro Manila';
    $province = 'Metro Manila';

    if (count($segments) >= 2) {
        $city = $segments[count($segments) - 2];
        $province = $segments[count($segments) - 1];
    } elseif (count($segments) === 1) {
        $city = $segments[0];
    }

    return [
        'city' => substr($city, 0, 100),
        'province' => substr($province, 0, 100)
    ];
}

function upsertFranchiseStoreLocation($conn, $app_data) {
    $store_name = trim((string)($app_data['business_name'] ?? 'Franchise Store'));
    $location_text = trim((string)($app_data['proposed_location'] ?? ''));
    $business_address = trim((string)($app_data['business_address'] ?? ''));
    $address = $location_text !== '' ? $location_text : $business_address;
    if ($address === '') {
        $address = 'TBD - exact store address to be finalized';
    }

    $contact_phone = trim((string)($app_data['contact_phone'] ?? ''));
    if ($contact_phone === '') {
        $contact_phone = 'N/A';
    }

    $contact_email = trim((string)($app_data['contact_email'] ?? ''));
    if ($contact_email === '' || !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
        $contact_email = 'franchise+' . (int)$app_data['user_id'] . '@lechondelights.local';
    }

    $parsed = parseCityProvinceFromLocation($location_text, $business_address);
    $opening_hours = '8:00 AM - 8:00 PM';

    $existing_id = 0;
    $find_query = "SELECT store_id FROM store_locations WHERE email = ? OR (store_name = ? AND address = ?) LIMIT 1";
    $find_stmt = mysqli_prepare($conn, $find_query);
    if (!$find_stmt) {
        throw new RuntimeException('Unable to prepare store lookup query.');
    }
    mysqli_stmt_bind_param($find_stmt, "sss", $contact_email, $store_name, $address);
    mysqli_stmt_execute($find_stmt);
    $find_result = mysqli_stmt_get_result($find_stmt);
    if ($find_result) {
        $existing_row = mysqli_fetch_assoc($find_result);
        if ($existing_row) {
            $existing_id = (int)$existing_row['store_id'];
        }
        mysqli_free_result($find_result);
    }
    mysqli_stmt_close($find_stmt);

    if ($existing_id > 0) {
        $update_query = "UPDATE store_locations
                         SET store_name = ?, address = ?, city = ?, province = ?, phone = ?, email = ?, opening_hours = ?, is_active = 1
                         WHERE store_id = ?";
        $update_stmt = mysqli_prepare($conn, $update_query);
        if (!$update_stmt) {
            throw new RuntimeException('Unable to prepare store update query.');
        }
        mysqli_stmt_bind_param(
            $update_stmt,
            "sssssssi",
            $store_name,
            $address,
            $parsed['city'],
            $parsed['province'],
            $contact_phone,
            $contact_email,
            $opening_hours,
            $existing_id
        );
        if (!mysqli_stmt_execute($update_stmt)) {
            $msg = trim((string)mysqli_stmt_error($update_stmt));
            mysqli_stmt_close($update_stmt);
            throw new RuntimeException($msg !== '' ? $msg : 'Failed to update franchise store location.');
        }
        mysqli_stmt_close($update_stmt);
        return ['store_id' => $existing_id, 'created' => false];
    }

    $insert_query = "INSERT INTO store_locations (store_name, address, city, province, phone, email, opening_hours, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 1)";
    $insert_stmt = mysqli_prepare($conn, $insert_query);
    if (!$insert_stmt) {
        throw new RuntimeException('Unable to prepare store insert query.');
    }
    mysqli_stmt_bind_param(
        $insert_stmt,
        "sssssss",
        $store_name,
        $address,
        $parsed['city'],
        $parsed['province'],
        $contact_phone,
        $contact_email,
        $opening_hours
    );
    if (!mysqli_stmt_execute($insert_stmt)) {
        $msg = trim((string)mysqli_stmt_error($insert_stmt));
        mysqli_stmt_close($insert_stmt);
        throw new RuntimeException($msg !== '' ? $msg : 'Failed to create franchise store location.');
    }
    $new_store_id = (int)mysqli_insert_id($conn);
    mysqli_stmt_close($insert_stmt);

    return ['store_id' => $new_store_id, 'created' => true];
}

function getBusinessOwnerRoleId($conn) {
    $role_query = "SELECT id FROM roles WHERE name = 'business_owner' AND is_active = 1 LIMIT 1";
    $role_result = mysqli_query($conn, $role_query);
    if (!$role_result) {
        throw new RuntimeException('Unable to read RBAC roles.');
    }

    $role_row = mysqli_fetch_assoc($role_result);
    mysqli_free_result($role_result);
    $role_id = (int)($role_row['id'] ?? 0);

    if ($role_id <= 0) {
        throw new RuntimeException('Business owner role is missing. Please configure RBAC roles first.');
    }

    return $role_id;
}

// Get application statistics
$app_stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM franchise_applications";
$app_stats_result = mysqli_query($conn, $app_stats_query);
$app_stats = mysqli_fetch_assoc($app_stats_result);

// Handle franchise application status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_action'])) {
    $app_id = intval($_POST['app_id']);
    $action = $_POST['app_action'];
    $notes = $_POST['admin_notes'];
    
    // Map action to status
    $status_map = ['approve' => 'approved', 'reject' => 'rejected'];
    $new_status = $status_map[$action] ?? null;
    
    if ($new_status && in_array($new_status, ['approved', 'rejected'])) {
        $store_result = null;
        try {
            mysqli_begin_transaction($conn);

            // Get application details for notification
            $app_query = "SELECT fa.*, u.email, u.full_name FROM franchise_applications fa 
                          JOIN users u ON fa.user_id = u.id WHERE fa.id = ? FOR UPDATE";
            $stmt = mysqli_prepare($conn, $app_query);
            if (!$stmt) {
                throw new RuntimeException('Unable to prepare application lookup query.');
            }
            mysqli_stmt_bind_param($stmt, "i", $app_id);
            mysqli_stmt_execute($stmt);
            $app_result = mysqli_stmt_get_result($stmt);
            $app_data = $app_result ? mysqli_fetch_assoc($app_result) : null;
            mysqli_stmt_close($stmt);

            if (!$app_data) {
                throw new RuntimeException('Application not found.');
            }

            // Update application status
            $update_query = "UPDATE franchise_applications SET status = ?, admin_notes = ?, admin_id = ?, reviewed_at = NOW() WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_query);
            if (!$stmt) {
                throw new RuntimeException('Unable to prepare application status update.');
            }
            mysqli_stmt_bind_param($stmt, "ssii", $new_status, $notes, $_SESSION['user_id'], $app_id);
            if (!mysqli_stmt_execute($stmt)) {
                $msg = trim((string)mysqli_stmt_error($stmt));
                mysqli_stmt_close($stmt);
                throw new RuntimeException($msg !== '' ? $msg : 'Failed to update application status.');
            }
            mysqli_stmt_close($stmt);

            // If approved, enable product posting and create/update store location.
            if ($new_status === 'approved') {
                $approved_business_type = trim((string)($app_data['business_type'] ?? ''));
                if ($approved_business_type === '') {
                    $approved_business_type = 'restaurant';
                }
                $business_owner_role_id = getBusinessOwnerRoleId($conn);

                // Keep partner in admin portal with business-owner role and organization profile.
                $promote_query = "UPDATE users
                                  SET user_type = 'admin',
                                      role_id = ?,
                                      account_type = 'organization',
                                      business_name = ?,
                                      business_type = ?,
                                      is_active = 1
                                  WHERE id = ?";
                $promote_stmt = mysqli_prepare($conn, $promote_query);
                if (!$promote_stmt) {
                    throw new RuntimeException('Unable to prepare account promotion query.');
                }
                mysqli_stmt_bind_param($promote_stmt, "issi", $business_owner_role_id, $app_data['business_name'], $approved_business_type, $app_data['user_id']);
                if (!mysqli_stmt_execute($promote_stmt)) {
                    $msg = trim((string)mysqli_stmt_error($promote_stmt));
                    mysqli_stmt_close($promote_stmt);
                    throw new RuntimeException($msg !== '' ? $msg : 'Failed to enable partner business-owner account.');
                }
                mysqli_stmt_close($promote_stmt);

                $store_result = upsertFranchiseStoreLocation($conn, $app_data);
            }

            mysqli_commit($conn);

            // Create in-app notification
            if ($new_status === 'approved') {
                $title = "Franchise Application Approved!";
                $message = "Congratulations! Your franchise application for " . htmlspecialchars($app_data['business_name']) . " has been approved. You can now access the admin portal and manage your own store products only.";
            } else {
                $title = "Franchise Application Update";
                $message = "Your franchise application has been reviewed. " . (!empty($notes) ? "Feedback: " . substr($notes, 0, 100) . "..." : "Please check your email for more details.");
            }

            createNotification(
                $conn,
                $app_data['user_id'],
                'franchise_' . $new_status,
                $title,
                $message,
                $app_data['id'],
                'franchise_application'
            );

            // Send notification email
            sendFranchiseNotification($app_data, $new_status, $notes);

            if ($new_status === 'approved' && is_array($store_result)) {
                $store_note = !empty($store_result['created']) ? 'A new store location was created.' : 'Existing store location was updated.';
                $_SESSION['success'] = "Application approved successfully. {$store_note} Business partner now has admin access with store-scoped product management.";
            } else {
                $_SESSION['success'] = "Application status updated successfully. Notification email sent to applicant.";
            }
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            error_log("Franchise approval flow failed for application {$app_id}: " . $e->getMessage());
            $_SESSION['error'] = "Failed to update franchise application: " . $e->getMessage();
        }
    }
}

// Function to send franchise notification email
function sendFranchiseNotification($app_data, $status, $admin_notes) {
    include '../email_service.php';
    
    $subject = ($status === 'approved') 
        ? "Good News! Your Business Application Has Been Approved" 
        : "Update on Your Business Application";
    
    if ($status === 'approved') {
        $message = "
        <h2>Congratulations!</h2>
        <p>Dear " . htmlspecialchars($app_data['full_name']) . ",</p>
        <p>We are pleased to inform you that your business application has been <strong>APPROVED</strong>!</p>
        <p><strong>Application Number:</strong> " . htmlspecialchars($app_data['application_number']) . "</p>
        <p><strong>Business Name:</strong> " . htmlspecialchars($app_data['business_name']) . "</p>
        <p><strong>Capital Investment:</strong> ₱" . number_format($app_data['capital_investment'], 2) . "</p>
        ";
        
        if (!empty($admin_notes)) {
            $message .= "<p><strong>Admin Notes:</strong><br>" . nl2br(htmlspecialchars($admin_notes)) . "</p>";
        }
        
        $message .= "
        <p>Your account now has business-owner admin access so you can manage your own store and menu/products.</p>
        <p>Our team will be in touch with you shortly to discuss the next steps and franchise agreement details.</p>
        <p>Thank you for choosing to be part of our franchise family!</p>
        <p>Best regards,<br>Lechong Sarao Management Team</p>
        ";
    } else {
        $message = "
        <h2>Update on Your Business Application</h2>
        <p>Dear " . htmlspecialchars($app_data['full_name']) . ",</p>
        <p>Thank you for your interest in becoming a Lechong Sarao franchisee. After careful review, we regret to inform you that your application status is <strong>REJECTED</strong>.</p>
        <p><strong>Application Number:</strong> " . htmlspecialchars($app_data['application_number']) . "</p>
        ";
        
        if (!empty($admin_notes)) {
            $message .= "<p><strong>Reason/Feedback:</strong><br>" . nl2br(htmlspecialchars($admin_notes)) . "</p>";
        }
        
        $message .= "
        <p>We appreciate your interest, and we encourage you to apply again in the future. If you have any questions or would like feedback on your application, please feel free to contact us.</p>
        <p>Best regards,<br>Lechong Sarao Management Team</p>
        ";
    }
    
    // Send email (optional - wrapped in error handling for XAMPP local testing)
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@lechongsarao.com" . "\r\n";
    
    // Attempt to send email - will fail silently on localhost without SMTP configured
    @mail($app_data['email'], $subject, $message, $headers);
}

// Get filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$where_clauses = [];
if ($status_filter) {
    $where_clauses[] = "status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
}
if ($search) {
    $search_safe = mysqli_real_escape_string($conn, $search);
    $search_id = intval($search);
    $where_clauses[] = "(application_number LIKE '%" . $search_safe . "%' OR business_name LIKE '%" . $search_safe . "%' OR contact_email LIKE '%" . $search_safe . "%' OR id = " . $search_id . ")";
}

$where_clause = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";
$apps_query = "SELECT * FROM franchise_applications $where_clause ORDER BY created_at DESC";
$apps_result = mysqli_query($conn, $apps_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="../admin/">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Applications - Admin Dashboard</title>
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
                    <h1>Business Applications</h1>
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
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon pink">
                            <i class="fas fa-file-contract"></i>
                        </div>
                        <div class="stat-content">
                            <h3 data-count="<?php echo $app_stats['total'] ?? 0; ?>">0</h3>
                            <p>Total Applications</p>
                        </div>
                    </div>
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon orange">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                        <div class="stat-content">
                            <h3 data-count="<?php echo $app_stats['pending'] ?? 0; ?>">0</h3>
                            <p>Pending Review</p>
                        </div>
                    </div>
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon green">
                            <i class="fas fa-check-double"></i>
                        </div>
                        <div class="stat-content">
                            <h3 data-count="<?php echo $app_stats['approved'] ?? 0; ?>">0</h3>
                            <p>Approved</p>
                        </div>
                    </div>
                </div>

                <div class="section-header">
                    <h2>Business Applications</h2>
                    <form method="GET" class="filter-form">
                        <input type="text" name="search" placeholder="Search applications..." value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        <select name="status" class="form-select" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
                    </form>
                </div>
                
                <div class="table-responsive fade-in-up">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Application #</th>
                                <th>Business Name</th>
                                <th>Contact</th>
                                <th>Investment</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (mysqli_num_rows($apps_result) > 0) {
                                while ($app = mysqli_fetch_assoc($apps_result)) {
                                    $status_class = 'badge-' . str_replace(' ', '-', $app['status']);
                                    echo "
                                    <tr>
                                        <td><strong>{$app['application_number']}</strong></td>
                                        <td>{$app['business_name']}</td>
                                        <td>
                                            <div>{$app['contact_person']}</div>
                                            <small>{$app['contact_email']}</small>
                                        </td>
                                        <td>₱" . number_format($app['capital_investment'], 2) . "</td>
                                        <td><span class='status-badge $status_class'>{$app['status']}</span></td>
                                        <td>" . date('M d, Y', strtotime($app['created_at'])) . "</td>
                                        <td>
                                            <button class='btn-icon' data-bs-toggle='modal' data-bs-target='#appModal' onclick='loadApplicationDetails({$app['id']})' title='View Details'>
                                                <i class='fas fa-eye'></i>
                                            </button>
                                        </td>
                                    </tr>
                                    ";
                                }
                            } else {
                                echo "<tr><td colspan='7' class='text-center text-muted'>No applications found</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Application Details Modal -->
    <div class="modal fade" id="appModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Application Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="appDetails">
                    <!-- Loaded via JS -->
                </div>
            </div>
        </div>
    </div>
    
    <script src="../js/jquery-3.7.1.min.js"></script>
    <script src="../js/bootstrap.bundle.min.js"></script>
    <script src="admin.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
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

        function loadApplicationDetails(appId) {
            $.ajax({
                url: '../super_admin/get_application_details.php',
                type: 'GET',
                data: { id: appId },
                success: function(response) {
                    $('#appDetails').html(response);
                }
            });
        }
        
        function handleReject(applicationNumber, appId) {
            Swal.fire({
                title: 'Confirm Rejection',
                html: 'Are you sure you want to <strong>REJECT</strong> this application?<br><br><strong>Application #:</strong> ' + applicationNumber + '<br><br>This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Reject Application',
                cancelButtonText: 'Cancel',
                backdrop: 'rgba(0,0,0,0.5)',
                customClass: {
                    popup: 'swal-custom',
                    title: 'swal-title',
                    confirmButton: 'swal-confirm',
                    cancelButton: 'swal-cancel'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Set the hidden input and submit the form
                    document.getElementById('app_action').value = 'reject';
                    document.getElementById('appForm').submit();
                }
            });
        }
    </script>
</body>
</html>
