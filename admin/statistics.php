<?php
session_start();
include 'auth.php';
include '../includes/config.php';
include '../includes/DSSInsightsService.php';

checkAdminAccess();
$admin_info = getAdminInfo($conn);
$insights_service = new DSSInsightsService($conn);
$current_user_id = (int)($_SESSION['user_id'] ?? 0);
$is_partner_scoped_admin = isApprovedFranchiseSellerAccount($conn, $current_user_id);
$seller_scope_id = $is_partner_scoped_admin ? getFranchiseSellerScopeOwnerId($conn, $current_user_id) : null;
$seller_scoped_orders_exists_sql = '';
if ($seller_scope_id !== null) {
    $seller_scoped_orders_exists_sql = "EXISTS (
        SELECT 1
        FROM order_items oi_scope
        INNER JOIN products p_scope
            ON (oi_scope.product_id = p_scope.product_id OR oi_scope.product_id = CAST(p_scope.id AS CHAR))
        WHERE oi_scope.order_id = o.id
          AND p_scope.seller_id = " . (int)$seller_scope_id . "
    )";
}

// Get various statistics
// Daily orders for the last 7 days
$daily_query = "SELECT DATE(o.created_at) as date, COUNT(*) as count, SUM(o.total_amount) as total
                FROM orders o
                WHERE DATE(o.created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                  AND o.is_archived = 0" . ($seller_scope_id !== null ? " AND {$seller_scoped_orders_exists_sql}" : "") . "
                GROUP BY DATE(o.created_at)
                ORDER BY date DESC";
$daily_result = mysqli_query($conn, $daily_query);

// Product sales
$sales_query = "SELECT oi.product_name, SUM(oi.quantity) as quantity, SUM(oi.total) as total
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                WHERE MONTH(o.created_at) = MONTH(CURDATE())
                  AND o.is_archived = 0" . ($seller_scope_id !== null ? " AND {$seller_scoped_orders_exists_sql}" : "") . "
                GROUP BY oi.product_id
                ORDER BY quantity DESC
                LIMIT 10";
$sales_result = mysqli_query($conn, $sales_query);

// Payment methods
$payment_query = "SELECT o.payment_method, COUNT(*) as count, SUM(o.total_amount) as total
                  FROM orders o
                  WHERE MONTH(o.created_at) = MONTH(CURDATE())
                    AND o.is_archived = 0" . ($seller_scope_id !== null ? " AND {$seller_scoped_orders_exists_sql}" : "") . "
                  GROUP BY o.payment_method";
$payment_result = mysqli_query($conn, $payment_query);

// Order status breakdown
$status_query = "SELECT o.status, COUNT(*) as count
                 FROM orders o
                 WHERE o.is_archived = 0" . ($seller_scope_id !== null ? " AND {$seller_scoped_orders_exists_sql}" : "") . "
                 GROUP BY o.status";
$status_result = mysqli_query($conn, $status_query);

// Monthly revenue
$monthly_query = "SELECT DATE_FORMAT(o.created_at, '%b %Y') as month, SUM(o.total_amount) as total
                  FROM orders o
                  WHERE YEAR(o.created_at) = YEAR(CURDATE())
                    AND o.is_archived = 0" . ($seller_scope_id !== null ? " AND {$seller_scoped_orders_exists_sql}" : "") . "
                  GROUP BY YEAR(o.created_at), MONTH(o.created_at)";
$monthly_result = mysqli_query($conn, $monthly_query);

// Unified DSS analytics (orders + pre-orders + forecasts + events + inventory)
if ($seller_scope_id === null) {
    $dss_overview = $insights_service->getOverviewMetrics(30);
    $dss_trend = $insights_service->getRevenueTrend(14);
    $dss_top_products = $insights_service->getTopProducts(30, 10);
    $dss_inventory_pressure = $insights_service->getInventoryPressure(7, 6);
    $dss_forecast_summary = $insights_service->getForecastingSummary(7);
    $dss_decision_brief = $insights_service->generateDecisionBrief(30);
    $dss_event_insights = $insights_service->getEventImpactInsights(45);
} else {
    $dss_overview = ['total_revenue' => 0, 'net_income' => 0, 'records_analyzed' => 0];
    $dss_trend = ['labels' => [], 'actual_orders' => [], 'forecast_accuracy' => 0];
    $dss_top_products = [];
    $dss_inventory_pressure = [];
    $dss_forecast_summary = ['predicted_revenue' => 0];
    $dss_decision_brief = [];
    $dss_event_insights = ['high_impact_events' => 0];

    $overview_stmt = $conn->prepare("SELECT COUNT(DISTINCT o.id) as records_analyzed, COALESCE(SUM(o.total_amount),0) as total_revenue
                                     FROM orders o
                                     WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                                       AND o.status IN ('delivered','completed')
                                       AND o.is_archived = 0
                                       AND {$seller_scoped_orders_exists_sql}");
    if ($overview_stmt) {
        $overview_stmt->execute();
        $overview_row = $overview_stmt->get_result()->fetch_assoc() ?: [];
        $dss_overview['records_analyzed'] = (int)($overview_row['records_analyzed'] ?? 0);
        $dss_overview['total_revenue'] = (float)($overview_row['total_revenue'] ?? 0);
        $overview_stmt->close();
    }

    $expense_stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) as approved_expenses
                                    FROM expenses
                                    WHERE expense_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                                      AND status = 'approved'
                                      AND recorded_by = ?");
    $approved_expenses = 0.0;
    if ($expense_stmt) {
        $expense_stmt->bind_param("i", $seller_scope_id);
        $expense_stmt->execute();
        $approved_expenses = (float)($expense_stmt->get_result()->fetch_assoc()['approved_expenses'] ?? 0);
        $expense_stmt->close();
    }
    $dss_overview['net_income'] = $dss_overview['total_revenue'] - $approved_expenses;

    $trend_stmt = $conn->prepare("SELECT DATE(o.created_at) as day_label, COUNT(DISTINCT o.id) as orders_count
                                  FROM orders o
                                  WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
                                    AND o.is_archived = 0
                                    AND {$seller_scoped_orders_exists_sql}
                                  GROUP BY DATE(o.created_at)
                                  ORDER BY day_label ASC");
    if ($trend_stmt) {
        $trend_stmt->execute();
        $trend_result = $trend_stmt->get_result();
        while ($trend_row = $trend_result->fetch_assoc()) {
            $dss_trend['labels'][] = date('M d', strtotime((string)$trend_row['day_label']));
            $dss_trend['actual_orders'][] = (int)$trend_row['orders_count'];
        }
        $trend_stmt->close();
        if (!empty($dss_trend['labels'])) {
            $dss_trend['forecast_accuracy'] = 100;
        }
    }

    $top_stmt = $conn->prepare("SELECT oi.product_name, SUM(oi.quantity) as quantity, COALESCE(SUM(oi.total),0) as revenue
                                FROM order_items oi
                                INNER JOIN orders o ON oi.order_id = o.id
                                WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                                  AND o.is_archived = 0
                                  AND {$seller_scoped_orders_exists_sql}
                                GROUP BY oi.product_id, oi.product_name
                                ORDER BY quantity DESC
                                LIMIT 10");
    if ($top_stmt) {
        $top_stmt->execute();
        $top_result = $top_stmt->get_result();
        while ($top_row = $top_result->fetch_assoc()) {
            $dss_top_products[] = [
                'product_name' => (string)$top_row['product_name'],
                'quantity' => (int)$top_row['quantity'],
                'revenue' => (float)$top_row['revenue']
            ];
        }
        $top_stmt->close();
    }

    $brief_stmt = $conn->prepare("SELECT priority, recommendation_text
                                  FROM decisions_recommendations
                                  WHERE recommendation_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                                    AND created_by = ?
                                  ORDER BY FIELD(priority, 'critical','high','medium','low'), recommendation_date DESC
                                  LIMIT 6");
    if ($brief_stmt) {
        $brief_stmt->bind_param("i", $seller_scope_id);
        $brief_stmt->execute();
        $brief_result = $brief_stmt->get_result();
        while ($brief_row = $brief_result->fetch_assoc()) {
            $text = trim((string)$brief_row['recommendation_text']);
            $dss_decision_brief[] = [
                'headline' => $text !== '' ? (function_exists('mb_substr') ? mb_substr($text, 0, 90) : substr($text, 0, 90)) : 'Store recommendation',
                'action' => $text !== '' ? $text : 'Review store-level recommendation.',
                'priority' => (string)($brief_row['priority'] ?? 'medium')
            ];
        }
        $brief_stmt->close();
    }

    $events_stmt = $conn->prepare("SELECT COUNT(*) as high_impact_events
                                   FROM business_events
                                   WHERE is_active = 1
                                     AND event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 45 DAY)
                                     AND impact_multiplier >= 1.2");
    if ($events_stmt) {
        $events_stmt->execute();
        $dss_event_insights['high_impact_events'] = (int)($events_stmt->get_result()->fetch_assoc()['high_impact_events'] ?? 0);
        $events_stmt->close();
    }

    $dss_forecast_summary['predicted_revenue'] = ($dss_overview['total_revenue'] / 30) * 7;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistics - Admin Dashboard</title>
    <link rel="stylesheet" href="../font_awesome/css/all.css">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        body.dark-mode .stat-box,
        body.dark-mode .chart-container {
            background-color: var(--card-bg-dark) !important;
            color: var(--text-color-dark) !important;
            border-color: var(--border-color-dark) !important;
        }

        body.dark-mode h1, body.dark-mode h2, body.dark-mode h3, 
        body.dark-mode h4, body.dark-mode h5, body.dark-mode h6,
        body.dark-mode strong, body.dark-mode b,
        body.dark-mode .admin-topbar h1,
        body.dark-mode .stat-box h5,
        body.dark-mode .chart-container h5 {
            color: var(--text-color-dark) !important;
        }

        body.dark-mode .status-list li,
        body.dark-mode .payment-list li {
            border-color: var(--border-color-dark) !important;
        }

        body.dark-mode .payment-list strong {
            color: var(--text-color-dark) !important;
        }

        body.dark-mode .text-muted,
        body.dark-mode .small {
            color: #b0b0b0 !important;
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
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="admin-content">
            <div class="admin-topbar">
                <div class="topbar-content">
                    <h1>Business Statistics</h1>
                    <button class="theme-toggler" id="themeToggler" title="Toggle Theme" style="margin-left: auto;">
                        <i class="fas fa-moon"></i>
                    </button>
                    <div class="admin-profile">
                        <span><?php echo htmlspecialchars($admin_info['full_name']); ?></span>
                        <i class="fas fa-user-circle"></i>
                    </div>
                </div>
            </div>
            
            <div class="admin-main">
                <h2>Analytics & Reports</h2>
                <div class="stats-grid mb-4">
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon green"><i class="fas fa-coins"></i></div>
                        <div class="stat-content">
                            <h3>PHP <?= number_format($dss_overview['total_revenue'], 0) ?></h3>
                            <p>30-Day Total Revenue</p>
                        </div>
                    </div>
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon blue"><i class="fas fa-wallet"></i></div>
                        <div class="stat-content">
                            <h3>PHP <?= number_format($dss_overview['net_income'], 0) ?></h3>
                            <p>30-Day Net Income</p>
                        </div>
                    </div>
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon orange"><i class="fas fa-bullseye"></i></div>
                        <div class="stat-content">
                            <h3><?= number_format($dss_trend['forecast_accuracy'], 1) ?>%</h3>
                            <p>Forecast Accuracy</p>
                        </div>
                    </div>
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon purple"><i class="fas fa-database"></i></div>
                        <div class="stat-content">
                            <h3><?= number_format($dss_overview['records_analyzed']) ?></h3>
                            <p>Records Analyzed</p>
                        </div>
                    </div>
                </div>
                
                <!-- Charts Section -->
                <div class="charts-grid">
                    <!-- Daily Orders Chart -->
                    <div class="chart-container">
                        <h5>Orders (Last 14 Days)</h5>
                        <canvas id="dailyChart"></canvas>
                    </div>
                    
                    <!-- Monthly Revenue Chart -->
                    <div class="chart-container">
                        <h5>Monthly Revenue</h5>
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
                
                <!-- Tables Section -->
                <div class="stats-section">
                    <h3>Top Products (Orders + Pre-Orders, Last 30 Days)</h3>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Product Name</th>
                                    <th>Quantity Sold</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($dss_top_products)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">No product performance data available.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($dss_top_products as $product): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($product['product_name']) ?></td>
                                            <td><?= (int)$product['quantity'] ?></td>
                                            <td>PHP <?= number_format($product['revenue'], 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="stats-grid">
                    <!-- Order Status Breakdown -->
                    <div class="stat-box">
                        <h5>Order Status Breakdown</h5>
                        <ul class="status-list">
                            <?php
                            while ($status = mysqli_fetch_assoc($status_result)) {
                                echo "
                                <li>
                                    <span>{$status['status']}</span>
                                    <strong>{$status['count']}</strong>
                                </li>
                                ";
                            }
                            ?>
                        </ul>
                    </div>
                    
                    <!-- Payment Methods -->
                    <div class="stat-box">
                        <h5>Payment Methods Used</h5>
                        <ul class="payment-list">
                            <?php
                            while ($payment = mysqli_fetch_assoc($payment_result)) {
                                echo "
                                <li>
                                    <span>" . htmlspecialchars($payment['payment_method']) . "</span>
                                    <div>
                                        <strong>{$payment['count']} orders</strong>
                                        <p>PHP " . number_format($payment['total'], 2) . "</p>
                                    </div>
                                </li>
                                ";
                            }
                            ?>
                        </ul>
                    </div>
                </div>

                <div class="stats-grid mt-4">
                    <div class="stat-box">
                        <h5>Inventory Pressure (Next 7 Days)</h5>
                        <?php if (empty($dss_inventory_pressure)): ?>
                            <p class="text-muted mb-0">No high inventory pressure detected.</p>
                        <?php else: ?>
                            <ul class="status-list">
                                <?php foreach ($dss_inventory_pressure as $item): ?>
                                    <li>
                                        <div>
                                            <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                            <p class="mb-0 small text-muted">Stock <?= (int)$item['stock'] ?> | Demand <?= number_format($item['forecast_demand'], 1) ?></p>
                                        </div>
                                        <span class="badge bg-<?= $item['severity'] === 'critical' ? 'danger' : ($item['severity'] === 'high' ? 'warning' : ($item['severity'] === 'medium' ? 'info' : 'secondary')) ?>">
                                            <?= strtoupper($item['severity']) ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <div class="stat-box">
                        <h5>Decision Support Highlights</h5>
                        <ul class="status-list">
                            <?php foreach ($dss_decision_brief as $brief): ?>
                                <li>
                                    <div>
                                        <strong><?= htmlspecialchars($brief['headline']) ?></strong>
                                        <p class="mb-0 small text-muted"><?= htmlspecialchars($brief['action']) ?></p>
                                    </div>
                                    <span class="badge bg-<?= $brief['priority'] === 'critical' ? 'danger' : ($brief['priority'] === 'high' ? 'warning' : 'info') ?>">
                                        <?= strtoupper($brief['priority']) ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="small text-muted mb-0">High-impact upcoming events (45 days): <strong><?= (int)$dss_event_insights['high_impact_events'] ?></strong></p>
                        <p class="small text-muted mb-0">7-day forecasted revenue: <strong>PHP <?= number_format($dss_forecast_summary['predicted_revenue'], 2) ?></strong></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../js/jquery-3.7.1.min.js"></script>
    <script src="../js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

        // Daily Orders Chart
        const dailyCtx = document.getElementById('dailyChart').getContext('2d');
        const dailyData = <?php echo json_encode(['dates' => ($dss_trend['labels'] ?? []), 'counts' => ($dss_trend['actual_orders'] ?? [])]); ?>;
        
        new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: dailyData.dates,
                datasets: [{
                    label: 'Orders',
                    data: dailyData.counts,
                    borderColor: '#1976d2',
                    backgroundColor: 'rgba(25, 118, 210, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: true } }
            }
        });
        
        // Monthly Revenue Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        const monthlyData = <?php
            $months = [];
            $revenues = [];
            mysqli_data_seek($monthly_result, 0);
            while ($row = mysqli_fetch_assoc($monthly_result)) {
                $months[] = $row['month'];
                $revenues[] = $row['total'];
            }
            echo json_encode(['months' => $months, 'revenues' => $revenues]);
        ?>;
        
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: monthlyData.months,
                datasets: [{
                    label: 'Revenue (PHP)',
                    data: monthlyData.revenues,
                    backgroundColor: '#388e3c'
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: true } }
            }
        });
    </script>
</body>
</html>

