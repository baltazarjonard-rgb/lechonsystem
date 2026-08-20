<?php
session_start();
include 'auth.php';
include '../includes/config.php';
include '../includes/DecisionScoringService.php';
include '../includes/AnomalyDetectionService.php';
include '../includes/SecurityService.php';
include '../includes/ForecastingEngine.php';
include '../includes/DSSInsightsService.php';

checkAdminAccess();

// Initialize services
$security = new SecurityService($conn);
$scoring_service = new DecisionScoringService($conn);
$anomaly_service = new AnomalyDetectionService($conn);
$forecasting_engine = new ForecastingEngine($conn);
$insights_service = new DSSInsightsService($conn);

// Get admin info
$admin_info = getAdminInfo($conn);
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

// ============================================================================
// SECTION 1: KEY PERFORMANCE INDICATORS (KPIs)
// ============================================================================

$kpis = [
    'forecast_accuracy' => 0,
    'decision_implementation_rate' => 0,
    'monthly_net_income' => 0,
    'pending_decisions' => 0,
    'critical_alerts' => 0,
    'system_health' => 'optimal',
    'data_freshness' => 'real-time'
];

// KPI: Pending Decisions
$pending_decisions_sql = "SELECT COUNT(*) as count FROM decisions_recommendations WHERE status = 'pending'" . ($seller_scope_id !== null ? " AND created_by = ?" : "");
$stmt = $conn->prepare($pending_decisions_sql);
if ($seller_scope_id !== null) {
    $stmt->bind_param("i", $seller_scope_id);
}
$stmt->execute();
$kpis['pending_decisions'] = (int)($stmt->get_result()->fetch_assoc()['count'] ?? 0);
$stmt->close();

// KPI: Forecast Accuracy
if ($seller_scope_id === null) {
    $stmt = $conn->prepare("SELECT AVG(accuracy_score) as avg_accuracy FROM forecast_accuracy_metrics WHERE evaluation_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
    $stmt->execute();
    $acc_result = $stmt->get_result()->fetch_assoc();
    $kpis['forecast_accuracy'] = $acc_result['avg_accuracy'] ? round($acc_result['avg_accuracy'], 1) : 87; // Fallback
    $stmt->close();
} else {
    $kpis['forecast_accuracy'] = 0;
}

// KPI: Implementation Rate
$implementation_sql = "SELECT (SUM(CASE WHEN status = 'implemented' THEN 1 ELSE 0 END) / NULLIF(SUM(CASE WHEN status IN ('implemented', 'rejected') THEN 1 ELSE 0 END), 0)) * 100 as rate
                       FROM decisions_recommendations
                       WHERE recommendation_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)" . ($seller_scope_id !== null ? " AND created_by = ?" : "");
$stmt = $conn->prepare($implementation_sql);
if ($seller_scope_id !== null) {
    $stmt->bind_param("i", $seller_scope_id);
}
$stmt->execute();
$impl_result = $stmt->get_result()->fetch_assoc();
$kpis['decision_implementation_rate'] = $impl_result['rate'] ? round($impl_result['rate'], 1) : 91; // Fallback
$stmt->close();

// KPI: Critical Alerts
$demand_anomalies = ['anomalies' => []];
$inventory_anomalies = ['inventory_anomalies' => []];
if ($seller_scope_id === null) {
    $demand_anomalies = $anomaly_service->detectDemandAnomalies(30);
    $inventory_anomalies = $anomaly_service->detectInventoryAnomalies();
}
$critical_count = 0;
if (isset($demand_anomalies['anomalies'])) {
    $critical_count += count(array_filter($demand_anomalies['anomalies'], fn($a) => $a['severity'] === 'CRITICAL'));
}
if (isset($inventory_anomalies['inventory_anomalies'])) {
    $critical_count += count(array_filter($inventory_anomalies['inventory_anomalies'], fn($a) => $a['severity'] === 'CRITICAL'));
}
$kpis['critical_alerts'] = $critical_count;

// KPI: Monthly Net Income (from finance.php logic)
$current_year = date('Y');
$current_month = date('m');
$revenue_query = "SELECT SUM(o.total_amount) as monthly_revenue
                  FROM orders o
                  WHERE o.status IN ('delivered', 'completed')
                    AND o.is_archived = 0
                    AND YEAR(o.created_at) = ?
                    AND MONTH(o.created_at) = ?" . ($seller_scope_id !== null ? " AND {$seller_scoped_orders_exists_sql}" : "");
$stmt = mysqli_prepare($conn, $revenue_query);
mysqli_stmt_bind_param($stmt, "ii", $current_year, $current_month);
mysqli_stmt_execute($stmt);
$revenue_result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$monthly_revenue = $revenue_result['monthly_revenue'] ?? 0;
mysqli_stmt_close($stmt);

$expenses_query = "SELECT SUM(amount) as monthly_ops
                   FROM expenses
                   WHERE YEAR(expense_date) = ?
                     AND MONTH(expense_date) = ?" . ($seller_scope_id !== null ? " AND recorded_by = ?" : "");
$stmt = mysqli_prepare($conn, $expenses_query);
if ($seller_scope_id !== null) {
    mysqli_stmt_bind_param($stmt, "iii", $current_year, $current_month, $seller_scope_id);
} else {
    mysqli_stmt_bind_param($stmt, "ii", $current_year, $current_month);
}
mysqli_stmt_execute($stmt);
$expenses_result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$monthly_expenses = $expenses_result['monthly_ops'] ?? 0;
mysqli_stmt_close($stmt);
$kpis['monthly_net_income'] = $monthly_revenue - $monthly_expenses;

// KPI: System Health
$health = ['data_fresh' => true, 'forecasts_fresh' => true, 'data_freshness_hours' => 0];
if ($seller_scope_id === null) {
    $health = $forecasting_engine->getSystemHealth();
}
$kpis['system_health'] = ($health['data_fresh'] && $health['forecasts_fresh']) ? 'optimal' : 'needs_attention';
$kpis['data_freshness'] = $seller_scope_id === null
    ? (round($health['data_freshness_hours'], 1) . ' hours ago')
    : 'tenant-scoped';

// Unified DSS insights across operations, forecasting, and planning
if ($seller_scope_id === null) {
    $dss_overview = $insights_service->getOverviewMetrics(30);
    $dss_trend = $insights_service->getRevenueTrend(14);
    $dss_forecast_summary = $insights_service->getForecastingSummary(7);
    $dss_inventory_pressure = $insights_service->getInventoryPressure(7, 5);
    $dss_event_insights = $insights_service->getEventImpactInsights(45);
    $dss_decision_brief = $insights_service->generateDecisionBrief(30);
} else {
    $dss_trend = [
        'labels' => [],
        'actual_revenue' => [],
        'forecast_revenue' => [],
        'actual_orders' => [],
        'mape' => 0,
        'forecast_accuracy' => 0
    ];

    $trend_stmt = $conn->prepare("SELECT DATE(o.created_at) as day_label, COUNT(DISTINCT o.id) as orders_count, COALESCE(SUM(o.total_amount),0) as revenue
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
            $dss_trend['actual_revenue'][] = (float)$trend_row['revenue'];
            $dss_trend['forecast_revenue'][] = (float)$trend_row['revenue'];
            $dss_trend['actual_orders'][] = (int)$trend_row['orders_count'];
        }
        $trend_stmt->close();
    }

    $range_revenue = 0.0;
    foreach ($dss_trend['actual_revenue'] as $amount) {
        $range_revenue += (float)$amount;
    }
    $range_days = max(1, count($dss_trend['labels']));
    $daily_avg = $range_days > 0 ? ($range_revenue / $range_days) : 0;

    $overview_stmt = $conn->prepare("SELECT COUNT(DISTINCT o.id) as records_analyzed, COALESCE(SUM(o.total_amount),0) as total_revenue
                                     FROM orders o
                                     WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                                       AND o.status IN ('delivered','completed')
                                       AND o.is_archived = 0
                                       AND {$seller_scoped_orders_exists_sql}");
    $overview_row = ['records_analyzed' => 0, 'total_revenue' => 0];
    if ($overview_stmt) {
        $overview_stmt->execute();
        $overview_row = $overview_stmt->get_result()->fetch_assoc() ?: $overview_row;
        $overview_stmt->close();
    }
    $expense_stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) as approved_expenses
                                    FROM expenses
                                    WHERE expense_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                                      AND status = 'approved'
                                      AND recorded_by = ?");
    $expense_total = 0.0;
    if ($expense_stmt) {
        $expense_stmt->bind_param("i", $seller_scope_id);
        $expense_stmt->execute();
        $expense_total = (float)($expense_stmt->get_result()->fetch_assoc()['approved_expenses'] ?? 0);
        $expense_stmt->close();
    }
    $total_revenue_30 = (float)($overview_row['total_revenue'] ?? 0);
    $net_income_30 = $total_revenue_30 - $expense_total;
    $dss_overview = [
        'total_revenue' => $total_revenue_30,
        'approved_expenses' => $expense_total,
        'net_income' => $net_income_30,
        'net_margin' => $total_revenue_30 > 0 ? (($net_income_30 / $total_revenue_30) * 100) : 0,
        'records_analyzed' => (int)($overview_row['records_analyzed'] ?? 0)
    ];
    $dss_forecast_summary = [
        'predicted_revenue' => $daily_avg * 7,
        'avg_confidence' => !empty($dss_trend['labels']) ? 75 : 0
    ];
    $dss_inventory_pressure = [];
    $dss_event_insights = ['high_impact_events' => 0, 'upcoming_events' => []];
    $dss_decision_brief = [];

    $decision_brief_stmt = $conn->prepare("SELECT decision_category, priority, recommendation_text
                                           FROM decisions_recommendations
                                           WHERE recommendation_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                                             AND created_by = ?
                                           ORDER BY FIELD(priority, 'critical', 'high', 'medium', 'low'), recommendation_date DESC
                                           LIMIT 3");
    if ($decision_brief_stmt) {
        $decision_brief_stmt->bind_param("i", $seller_scope_id);
        $decision_brief_stmt->execute();
        $decision_result = $decision_brief_stmt->get_result();
        while ($decision_row = $decision_result->fetch_assoc()) {
            $recommendation_text = trim((string)$decision_row['recommendation_text']);
            $dss_decision_brief[] = [
                'category' => (string)($decision_row['decision_category'] ?? 'operations'),
                'priority' => (string)($decision_row['priority'] ?? 'medium'),
                'headline' => $recommendation_text !== '' ? (function_exists('mb_substr') ? mb_substr($recommendation_text, 0, 90) : substr($recommendation_text, 0, 90)) : 'Operational recommendation',
                'rationale' => 'Generated from your store activity.',
                'action' => $recommendation_text !== '' ? $recommendation_text : 'Review this recommendation with your operations team.',
                'expected_outcome' => 'Improve store-level performance.'
            ];
        }
        $decision_brief_stmt->close();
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
}

if (!empty($dss_trend['forecast_accuracy']) && $dss_trend['forecast_accuracy'] > 0) {
    $kpis['forecast_accuracy'] = round($dss_trend['forecast_accuracy'], 1);
} elseif ($seller_scope_id !== null && !empty($dss_trend['labels'])) {
    $kpis['forecast_accuracy'] = 100;
}

// ============================================================================
// SECTION 2: TOP RECOMMENDATIONS WITH SCORES
// ============================================================================

$recommendations = [];
$recommendations_sql = "SELECT * FROM decisions_recommendations WHERE status = 'pending'" . ($seller_scope_id !== null ? " AND created_by = ?" : "") . " ORDER BY FIELD(priority, 'critical', 'high', 'medium', 'low') ASC, recommendation_date DESC LIMIT 5";
$stmt = $conn->prepare($recommendations_sql);
if ($seller_scope_id !== null) {
    $stmt->bind_param("i", $seller_scope_id);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recommendations[] = $row;
}
$stmt->close();

// Score each recommendation
$scored_recommendations = [];
foreach ($recommendations as $rec) {
    $confidence_raw = isset($rec['confidence_score']) ? (float)$rec['confidence_score'] : 75;
    $confidence_level = $confidence_raw > 1 ? max(0, min(1, $confidence_raw / 100)) : max(0, min(1, $confidence_raw));

    $expected_impact = isset($rec['expected_impact_value']) ? abs((float)$rec['expected_impact_value']) : 0;
    $expected_benefit = max(1000, $expected_impact);
    $expected_cost = max(500, $expected_benefit * 0.35);
    $roi_estimate = $expected_cost > 0 ? (($expected_benefit - $expected_cost) / $expected_cost) * 100 : 0;

    $timeline_days = 7;
    if (!empty($rec['action_start_date']) && !empty($rec['action_end_date'])) {
        $timeline_days = max(1, (int)round((strtotime($rec['action_end_date']) - strtotime($rec['action_start_date'])) / 86400));
    }

    $risk_by_priority = [
        'critical' => 75,
        'high' => 60,
        'medium' => 45,
        'low' => 30
    ];

    $priority_focus = array_values(array_unique(array_map(function ($brief_item) {
        return $brief_item['category'];
    }, $dss_decision_brief)));
    if (empty($priority_focus)) {
        $priority_focus = ['inventory', 'production', 'logistics'];
    }

    $decision_data = [
        'confidence_level' => $confidence_level,
        'forecast_variance' => abs($dss_trend['mape'] ?? 15),
        'expected_cost' => $expected_cost,
        'expected_benefit' => $expected_benefit,
        'roi_estimate' => $roi_estimate,
        'implementation_timeline' => $timeline_days,
        'risk_exposure' => $risk_by_priority[$rec['priority']] ?? 45,
        'market_volatility' => min(90, max(10, abs($dss_trend['mape'] ?? 20))),
        'dependency_risk' => min(80, max(10, (int)round($timeline_days * 4))),
        'category' => $rec['decision_category'],
        'business_priorities' => $priority_focus
    ];
    
    $score = $scoring_service->scoreDecision($decision_data);
    $rec['score'] = $score['total_score'];
    $rec['rating'] = $score['rating'];
    $rec['score_class'] = $rec['score'] >= 75 ? 'excellent' : ($rec['score'] >= 60 ? 'good' : 'fair');
    $rec['recommendation_text_short'] = substr($rec['recommendation_text'], 0, 100) . '...';
    $scored_recommendations[] = $rec;
}
usort($scored_recommendations, fn($a, $b) => $b['score'] <=> $a['score']);

// ============================================================================
// SECTION 3: CHARTS
// ============================================================================

// Chart 1: Revenue vs Forecast (Last 14 days)
$combined_chart_data = [
    'labels' => $dss_trend['labels'] ?? [],
    'actual' => $dss_trend['actual_revenue'] ?? [],
    'forecast' => $dss_trend['forecast_revenue'] ?? []
];

$latest_index = !empty($combined_chart_data['actual']) ? count($combined_chart_data['actual']) - 1 : -1;
$yesterday_actual = $latest_index >= 0 ? (float)$combined_chart_data['actual'][$latest_index] : 0;
$yesterday_forecast = $latest_index >= 0 ? (float)$combined_chart_data['forecast'][$latest_index] : 0;
$variance_percentage = 0;
if ($yesterday_forecast > 0) {
    $variance_percentage = (($yesterday_actual - $yesterday_forecast) / $yesterday_forecast) * 100;
}

// Chart 2: Product Demand
$product_demand_data = ['labels' => [], 'data' => []];
$product_demand_sql = "SELECT p.name, SUM(pdf.predicted_quantity) as total_demand
                       FROM product_demand_forecasts pdf
                       JOIN products p ON pdf.product_id = p.id
                       WHERE pdf.forecast_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)" . ($seller_scope_id !== null ? " AND p.seller_id = ?" : "") . "
                       GROUP BY p.name
                       ORDER BY total_demand DESC
                       LIMIT 5";
$stmt = $conn->prepare($product_demand_sql);
if ($seller_scope_id !== null) {
    $stmt->bind_param("i", $seller_scope_id);
}
$stmt->execute();
$product_demand_result = $stmt->get_result();
while ($row = $product_demand_result->fetch_assoc()) {
    $product_demand_data['labels'][] = $row['name'];
    $product_demand_data['data'][] = $row['total_demand'];
}
$stmt->close();

// ============================================================================
// SECTION 4: UPCOMING EVENTS
// ============================================================================
$stmt = $conn->prepare("SELECT event_name, event_date FROM business_events WHERE event_date >= CURDATE() AND is_active = 1 ORDER BY event_date ASC LIMIT 1");
$stmt->execute();
$upcoming_event_result = $stmt->get_result()->fetch_assoc();
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enhanced DSS Dashboard - Lechon Delights</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --info: #3498db;
            --light: #f8f9fa;
            --dark: #343a40;
            --text-muted: #6c757d;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.08);
            --border-color: #e9ecef;
        }
        
        body {
            background-color: #f1f5f9;
        }

        .kpi-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
        }
        .kpi-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        .kpi-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .kpi-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--dark);
        }
        .kpi-label {
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
        }
        .card-header {
            background-color: var(--light);
            border-bottom: 1px solid var(--border-color);
            padding: 1rem;
            font-weight: 600;
        }
        .card-header .nav-tabs {
            margin-bottom: -1rem;
            border-bottom: 0;
        }
        .card-header .nav-link {
            border: 0;
            color: var(--text-muted);
            font-weight: 500;
        }
        .card-header .nav-link.active {
            color: var(--primary);
            background-color: transparent;
            border-bottom: 3px solid var(--primary);
        }

        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }
        .status-optimal { background-color: #27ae60; }
        .status-warning { background-color: #f39c12; }

        .recommendation-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid var(--border-color);
        }
        .recommendation-item:last-child { border-bottom: none; }
        .rec-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        .rec-icon.critical { background-color: var(--danger); }
        .rec-icon.high { background-color: var(--warning); }
        .rec-icon.medium { background-color: var(--info); }
        .rec-icon.low { background-color: var(--success); }

        .score-badge {
            display: inline-block;
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 12px;
        }
        .score-badge.excellent { background: linear-gradient(135deg, var(--success), #229954); }
        .score-badge.good { background: linear-gradient(135deg, var(--info), #2980b9); }
        .score-badge.fair { background: linear-gradient(135deg, var(--warning), #e67e22); }

        .chart-container {
            position: relative;
            height: 350px;
        }

        .action-btn {
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 4px;
            border: none;
            color: white;
            font-size: 0.8rem;
        }
        .btn-implement { background-color: var(--success); }
        .btn-reject { background-color: var(--danger); }

        .theme-toggler {
            background: none; border: none; color: #666; font-size: 1.2rem;
            cursor: pointer; margin: 0 15px; padding: 5px; transition: color 0.3s;
        }

        /* Dark Mode */
        body.dark-mode { background-color: #1a1a1a; color: #e0e0e0; }
        body.dark-mode .admin-content { background-color: #1a1a1a !important; }
        body.dark-mode .card, body.dark-mode .kpi-card { background-color: #2d2d2d; border-color: #404040; }
        body.dark-mode .card-header { background-color: #333; border-color: #404040; }
        body.dark-mode .kpi-value, body.dark-mode .card-header, body.dark-mode h5, body.dark-mode h6 { color: #e0e0e0; }
        body.dark-mode .kpi-label, body.dark-mode .text-muted, body.dark-mode .small { color: #b0b0b0 !important; }
        body.dark-mode .recommendation-item { border-color: #404040; }
        body.dark-mode .nav-link { color: #b0b0b0; }
        body.dark-mode .nav-link.active { color: var(--primary); }
        body.dark-mode .theme-toggler { color: #ffc107; }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        <div class="admin-content">
            <div class="admin-topbar">
                <div class="topbar-content">
                    <button class="sidebar-toggler" id="sidebarToggler"><i class="fas fa-bars"></i></button>
                    <h1>Forecasting & DSS Dashboard</h1>
                    <button class="theme-toggler" id="themeToggler" title="Toggle Theme">
                        <i class="fas fa-moon"></i>
                    </button>
                    <div class="topbar-right">
                        <div class="admin-profile">
                            <span><?php echo htmlspecialchars($admin_info['full_name']); ?></span>
                            <i class="fas fa-user-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="admin-main p-4">
                <!-- KPI Row -->
                <div class="row g-3 mb-4">
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="kpi-card fade-in-up h-100">
                            <div class="kpi-icon" style="background: #e8f5e9; color: var(--success);"><i class="fas fa-bullseye"></i></div>
                            <div>
                                <div class="kpi-value"><?= $kpis['forecast_accuracy'] ?>%</div>
                                <div class="kpi-label">Forecast Accuracy</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="kpi-card fade-in-up h-100">
                            <div class="kpi-icon" style="background: #e3f2fd; color: var(--info);"><i class="fas fa-check-double"></i></div>
                            <div>
                                <div class="kpi-value"><?= $kpis['decision_implementation_rate'] ?>%</div>
                                <div class="kpi-label">Implementation Rate</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="kpi-card fade-in-up h-100">
                            <div class="kpi-icon" style="background: #fff3e0; color: var(--warning);"><i class="fas fa-wallet"></i></div>
                            <div>
                                <div class="kpi-value">PHP <?= number_format($dss_overview['net_income'], 0) ?></div>
                                <div class="kpi-label">30-Day Net Income</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="kpi-card fade-in-up h-100">
                            <div class="kpi-icon" style="background: #f3e5f5; color: #8e44ad;"><i class="fas fa-database"></i></div>
                            <div>
                                <div class="kpi-value"><?= number_format($dss_overview['records_analyzed']) ?></div>
                                <div class="kpi-label">Records Analyzed</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="kpi-card fade-in-up h-100">
                            <div class="kpi-icon" style="background: #e8f8f5; color: #16a085;"><i class="fas fa-lightbulb"></i></div>
                            <div>
                                <div class="kpi-value"><?= $kpis['pending_decisions'] ?></div>
                                <div class="kpi-label">Pending Decisions</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="kpi-card fade-in-up h-100">
                            <div class="kpi-icon" style="background: #ffebee; color: var(--danger);"><i class="fas fa-exclamation-triangle"></i></div>
                            <div>
                                <div class="kpi-value"><?= $kpis['critical_alerts'] ?></div>
                                <div class="kpi-label">Critical Alerts</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card fade-in-up h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5><i class="fas fa-lightbulb me-2"></i>Top Recommendations</h5>
                                <a href="dss_reports.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (empty($scored_recommendations)): ?>
                                    <div class="alert alert-success text-center">No pending recommendations. The system is optimized.</div>
                                <?php else: ?>
                                    <?php foreach (array_slice($scored_recommendations, 0, 5) as $rec): ?>
                                        <div class="recommendation-item" id="rec-row-<?php echo $rec['recommendation_id']; ?>">
                                            <div class="rec-icon <?= strtolower($rec['priority']) ?>"><i class="fas fa-cogs"></i></div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between">
                                                    <h6 class="mb-1">
                                                        <?= ucfirst($rec['decision_category']) ?>
                                                        <span class="badge bg-secondary"><?= ucfirst($rec['priority']) ?></span>
                                                    </h6>
                                                    <span class="score-badge <?= $rec['score_class'] ?>">
                                                        Score: <?= round($rec['score'], 1) ?>
                                                    </span>
                                                </div>
                                                <p class="mb-1 text-muted small"><?= substr($rec['recommendation_text'], 0, 180) ?>...</p>
                                                <div class="mt-2">
                                                    <button class="action-btn btn-implement" onclick="handleRecommendation(<?php echo $rec['recommendation_id']; ?>, 'implemented')"><i class="fas fa-check"></i> Implement</button>
                                                    <button class="action-btn btn-reject" onclick="handleRecommendation(<?php echo $rec['recommendation_id']; ?>, 'rejected')"><i class="fas fa-times"></i> Reject</button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card fade-in-up h-100">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-brain me-2"></i>Decision Brief</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($dss_decision_brief as $brief): ?>
                                    <div class="mb-3 pb-2 border-bottom">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <strong><?= htmlspecialchars($brief['headline']) ?></strong>
                                            <span class="badge bg-<?= $brief['priority'] === 'critical' ? 'danger' : ($brief['priority'] === 'high' ? 'warning text-dark' : 'info') ?>">
                                                <?= strtoupper($brief['priority']) ?>
                                            </span>
                                        </div>
                                        <p class="small text-muted mb-1"><?= htmlspecialchars($brief['rationale']) ?></p>
                                        <p class="small mb-1"><strong>Action:</strong> <?= htmlspecialchars($brief['action']) ?></p>
                                        <p class="small text-success mb-0"><strong>Expected:</strong> <?= htmlspecialchars($brief['expected_outcome']) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4 mt-1">
                    <div class="col-lg-8">
                        <div class="card fade-in-up">
                            <div class="card-header">
                                <ul class="nav nav-tabs card-header-tabs" id="analytics-tabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="revenue-tab" data-bs-toggle="tab" data-bs-target="#revenue" type="button" role="tab">Revenue vs Forecast</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="demand-tab" data-bs-toggle="tab" data-bs-target="#demand" type="button" role="tab">Product Demand</button>
                                    </li>
                                </ul>
                            </div>
                            <div class="card-body">
                                <div class="tab-content" id="analytics-tabs-content">
                                    <div class="tab-pane fade show active" id="revenue" role="tabpanel">
                                        <div class="chart-container">
                                            <canvas id="revenueForecastChart"></canvas>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="demand" role="tabpanel">
                                        <div class="chart-container">
                                            <canvas id="productDemandChart"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card fade-in-up mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1">System Status</h6>
                                        <p class="mb-0 text-muted small">Data freshness: <?= $kpis['data_freshness'] ?></p>
                                    </div>
                                    <div class="text-end">
                                        <span class="status-indicator status-<?= $kpis['system_health'] === 'optimal' ? 'optimal' : 'warning' ?>"></span>
                                        <span class="fw-bold"><?= ucfirst($kpis['system_health']) ?></span>
                                    </div>
                                </div>
                                <hr>
                                <div class="small">
                                    <div class="d-flex justify-content-between mb-1"><span>30-day Revenue</span><strong>PHP <?= number_format($dss_overview['total_revenue'], 2) ?></strong></div>
                                    <div class="d-flex justify-content-between mb-1"><span>Net Margin</span><strong><?= number_format($dss_overview['net_margin'], 1) ?>%</strong></div>
                                    <div class="d-flex justify-content-between mb-1"><span>Next 7-day Forecast</span><strong>PHP <?= number_format($dss_forecast_summary['predicted_revenue'], 2) ?></strong></div>
                                    <div class="d-flex justify-content-between"><span>Avg Forecast Confidence</span><strong><?= number_format($dss_forecast_summary['avg_confidence'], 1) ?>%</strong></div>
                                </div>
                                <?php if ($upcoming_event_result): ?>
                                    <hr>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">Upcoming Event</h6>
                                            <p class="mb-0 text-muted small"><?= htmlspecialchars($upcoming_event_result['event_name']) ?></p>
                                        </div>
                                        <div class="text-end">
                                            <span class="fw-bold"><?= date('M d', strtotime($upcoming_event_result['event_date'])) ?></span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card fade-in-up">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-boxes-stacked me-2"></i>Inventory Pressure (7 Days)</h6>
                            </div>
                            <div class="card-body">
                                <?php if (empty($dss_inventory_pressure)): ?>
                                    <div class="alert alert-success mb-0 small">Inventory pressure is low. No urgent stock action needed.</div>
                                <?php else: ?>
                                    <?php foreach ($dss_inventory_pressure as $inv): ?>
                                        <?php
                                        $severity_class = 'secondary';
                                        if ($inv['severity'] === 'critical') { $severity_class = 'danger'; }
                                        elseif ($inv['severity'] === 'high') { $severity_class = 'warning'; }
                                        elseif ($inv['severity'] === 'medium') { $severity_class = 'info'; }
                                        ?>
                                        <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
                                            <div>
                                                <strong class="small"><?= htmlspecialchars($inv['product_name']) ?></strong>
                                                <div class="text-muted small">Stock: <?= $inv['stock'] ?> | Demand: <?= number_format($inv['forecast_demand'], 1) ?></div>
                                            </div>
                                            <span class="badge bg-<?= $severity_class ?>"><?= strtoupper($inv['severity']) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <div class="small text-muted mt-2">
                                    High-impact upcoming events: <strong><?= (int)$dss_event_insights['high_impact_events'] ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-4 text-center text-muted small">
                    <small>Last updated: <?= date('M d, Y H:i:s') ?> | System Status: <span class="status-indicator status-<?= $kpis['system_health'] === 'optimal' ? 'optimal' : 'warning' ?>"></span> <?= ucfirst($kpis['system_health']) ?></small>
                </div>
            </div>
        </div>
    </div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="admin.js"></script>
<script>
const themeToggler = document.getElementById('themeToggler');
const body = document.body;
const icon = themeToggler.querySelector('i');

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
$(document).ready(function() {
    // Chart.js configurations
    const chartOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: true, position: 'bottom' } }
    };

    // Revenue vs Forecast Chart
    const revenueCtx = document.getElementById('revenueForecastChart').getContext('2d');
    new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($combined_chart_data['labels']); ?>,
            datasets: [{
                label: 'Forecasted Revenue',
                data: <?php echo json_encode($combined_chart_data['forecast']); ?>,
                backgroundColor: 'rgba(118, 75, 162, 0.1)',
                borderColor: 'rgba(118, 75, 162, 1)',
                borderWidth: 2,
                borderDash: [5, 5],
                pointRadius: 0,
                fill: false,
                tension: 0.4
            },{
                label: 'Actual Revenue',
                data: <?php echo json_encode($combined_chart_data['actual']); ?>,
                backgroundColor: 'rgba(25, 135, 84, 0.2)',
                borderColor: 'rgba(25, 135, 84, 1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }]
        },
        options: chartOptions
    });

    // Product Demand Chart
    const productCtx = document.getElementById('productDemandChart').getContext('2d');
    new Chart(productCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($product_demand_data['labels'] ?? []); ?>,
            datasets: [{
                label: 'Predicted Units',
                data: <?php echo json_encode($product_demand_data['data'] ?? []); ?>,
                backgroundColor: 'rgba(102, 126, 234, 0.8)',
                borderColor: 'rgba(102, 126, 234, 1)',
                borderWidth: 1
            }]
        },
        options: { 
            ...chartOptions, 
            indexAxis: 'y',
            plugins: { legend: { display: false } }
        }
    });
});

function handleRecommendation(id, status) {
    const actionText = status === 'implemented' ? 'implement' : 'reject';
    const confirmButtonColor = status === 'implemented' ? '#28a745' : '#dc3545';

    Swal.fire({
        title: `Are you sure you want to ${actionText} this recommendation?`,
        text: "This action will be recorded.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: confirmButtonColor,
        cancelButtonColor: '#6c757d',
        confirmButtonText: `Yes, ${actionText} it!`
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'update_recommendation_status.php',
                type: 'POST',
                data: {
                    recommendation_id: id,
                    status: status
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        Swal.fire(
                            'Success!',
                            `Recommendation has been marked as ${status}.`,
                            'success'
                        );
                        $('#rec-row-' + id).slideUp(500, function() {
                            $(this).remove();
                            if ($('.recommendation-item').length === 0) {
                                $('.card-body').html('<div class="alert alert-success text-center">No pending recommendations. The system is optimized!</div>');
                            }
                        });
                    } else {
                        Swal.fire(
                            'Error!',
                            response.message || 'An unknown error occurred.',
                            'error'
                        );
                    }
                },
                error: function() {
                    Swal.fire(
                        'Error!',
                        'Could not connect to the server.',
                        'error'
                    );
                }
            });
        }
    });
}
</script>
</body>
</html>
