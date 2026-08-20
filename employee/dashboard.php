<?php
require_once 'session_check.php';
require_once 'header.php';

// Fetch employee name from users table
$stmt = $conn->prepare("SELECT full_name FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();
$stmt->close();
?>

<!-- Top Navigation Bar -->
<div class="admin-topbar">
    <div class="topbar-content">
        <div class="d-flex align-items-center">
            <button class="sidebar-toggler" id="sidebarToggler"><i class="fas fa-bars"></i></button>
            <div class="topbar-title">
                <h1>Dashboard</h1>
            </div>
        </div>

        <div class="topbar-right d-flex align-items-center">
            <div class="notification-wrapper">
                <button class="theme-toggler" id="notificationBell" title="Notifications">
                    <i class="fas fa-bell"></i>
                    <span class="badge bg-danger" id="notificationCount"></span>
                </button>
                <div class="notification-dropdown" id="notificationDropdown">
                    <div class="notification-header">
                        <span>Notifications</span>
                        <a href="#" id="markAllRead">Mark all as read</a>
                    </div>
                    <div class="notification-list" id="notificationList"><div class="text-center p-3">Loading...</div></div>
                    <div class="notification-footer"><a href="notifications.php">View all notifications</a></div>
                </div>
            </div>
            <button class="theme-toggler" id="themeToggler" title="Toggle Theme">
                <i class="fas fa-moon"></i>
            </button>
            <div class="date-display" id="currentDate" style="color: #666; font-size: 0.9rem; margin-right: 15px;"></div>
            <div class="admin-profile">
                <span><?php echo htmlspecialchars($employee['full_name']); ?></span>
                <i class="fas fa-user-circle"></i>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="admin-main">
    <div class="dashboard-header">
        <h2>Welcome, <?php echo htmlspecialchars($employee['full_name']); ?>!</h2>
        <p>Manage your attendance, payslips, and leave requests.</p>
    </div>

    <!-- Quick Actions Grid -->
    <div class="stats-grid">
        <!-- View Attendance -->
        <a href="attendance.php" class="stat-card">
            <div class="stat-icon" style="background-color: #e3f2fd;">
                <i class="fas fa-calendar-alt" style="color: #1976d2;"></i>
            </div>
            <div class="stat-content">
                <h3>Attendance</h3>
                <p>View Records</p>
            </div>
            <div class="stat-value">
                Check Now <i class="fas fa-arrow-right"></i>
            </div>
        </a>

        <!-- View Payslips -->
        <a href="payslips.php" class="stat-card">
            <div class="stat-icon" style="background-color: #e8f5e9;">
                <i class="fas fa-money-check-alt" style="color: #388e3c;"></i>
            </div>
            <div class="stat-content">
                <h3>Payslips</h3>
                <p>View History</p>
            </div>
            <div class="stat-value" style="color: #388e3c;">
                View Details <i class="fas fa-arrow-right"></i>
            </div>
        </a>

        <!-- Request Leave -->
        <a href="leave_request.php" class="stat-card">
            <div class="stat-icon" style="background-color: #fff3e0;">
                <i class="fas fa-paper-plane" style="color: #f57c00;"></i>
            </div>
            <div class="stat-content">
                <h3>Leave</h3>
                <p>Submit Request</p>
            </div>
            <div class="stat-value" style="color: #f57c00;">
                Apply Now <i class="fas fa-arrow-right"></i>
            </div>
        </a>
    </div>

    <!-- Recent Leave Requests -->
    <div class="recent-section">
        <h3>Recent Leave Requests</h3>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch last 5 leave requests
                    $leave_stmt = $conn->prepare("SELECT start_date, end_date, status FROM leave_requests WHERE employee_id = ? ORDER BY created_at DESC LIMIT 5");
                    $leave_stmt->bind_param("i", $employee_id);
                    $leave_stmt->execute();
                    $leave_result = $leave_stmt->get_result();
                    if ($leave_result->num_rows > 0) {
                        while ($row = $leave_result->fetch_assoc()) {
                            $status_class = 'badge-info';
                            if ($row['status'] == 'approved') $status_class = 'badge-approved';
                            if ($row['status'] == 'rejected') $status_class = 'badge-rejected';
                            if ($row['status'] == 'pending') $status_class = 'badge-pending';
                            
                            echo "<tr>
                                <td>" . htmlspecialchars(date('M d, Y', strtotime($row['start_date']))) . "</td>
                                <td>" . htmlspecialchars(date('M d, Y', strtotime($row['end_date']))) . "</td>
                                <td><span class='status-badge " . $status_class . "'>" . htmlspecialchars(ucfirst($row['status'])) . "</span></td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='3' class='text-center'>No leave requests found.</td></tr>";
                    }
                    $leave_stmt->close();
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // Theme Toggler Logic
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
</script>

<?php
require_once 'footer.php';
?>