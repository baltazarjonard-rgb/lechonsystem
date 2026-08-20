<?php
session_start();
include 'auth.php';
include '../includes/config.php';
include '../includes/security.php';

checkAdminAccess();
$csrf_token = generateCSRFToken();

if (!isset($_GET['id'])) {
    die("Invalid Request: No Payroll ID provided.");
}

$payroll_id = intval($_GET['id']);

// --- Copied and adapted from payroll.php ---
function calculatePayrollBreakdown($attendance_result, $employee_details) {
    $payroll = [
        'attendance_records' => [], 'total_hours_worked' => 0, 'late_hours' => 0,
        'overtime_hours' => 0, 'gross_pay' => 0, 'late_deduction' => 0,
        'overtime_pay' => 0, 'total_deductions' => 0, 'net_pay' => 0,
        'regular_pay' => 0, 'overtime_premium' => 0, 'hourly_rate' => 0
    ];
    
    $total_hours = 0;
    $late_hours = 0;
    $overtime_hours = 0;
    $daily_hours = 8;
    $hourly_rate = 0;

    if ($employee_details['employment_basis'] === 'monthly') {
        $monthly_salary = floatval($employee_details['salary'] ?? 0);
        $hourly_rate = $monthly_salary > 0 ? ($monthly_salary / 21.75) / $daily_hours : 0;
    } else {
        $daily_rate = floatval($employee_details['daily_rate'] ?? 0);
        $hourly_rate = $daily_rate > 0 ? $daily_rate / $daily_hours : 0;
    }
    
    $attendance_records = [];
    while ($row = mysqli_fetch_assoc($attendance_result)) {
        $record = [
            'date' => $row['attendance_date'], 'time_in' => $row['check_in_time'],
            'time_out' => $row['check_out_time'], 'status' => $row['status'],
            'hours_worked' => 0, 'is_late' => false, 'late_minutes' => 0,
            'is_overtime' => false, 'overtime_hours' => 0
        ];
        
        if ($row['check_in_time'] && $row['check_out_time']) {
            $check_in = new DateTime($row['attendance_date'] . ' ' . $row['check_in_time']);
            $check_out = new DateTime($row['attendance_date'] . ' ' . $row['check_out_time']);
            if ($check_out < $check_in) $check_out->modify('+1 day');
            
            $interval = $check_in->diff($check_out);
            $hours_worked = $interval->h + ($interval->i / 60);
            
            $expected_time = new DateTime($row['attendance_date'] . ' 10:00:00');
            if ($check_in > $expected_time) {
                $late_interval = $check_in->diff($expected_time);
                $record['is_late'] = true;
                $record['late_minutes'] = abs($late_interval->i + ($late_interval->h * 60));
                $late_hours += ($record['late_minutes'] / 60);
            }
            
            if ($hours_worked > $daily_hours) {
                $record['is_overtime'] = true;
                $record['overtime_hours'] = $hours_worked - $daily_hours;
                $overtime_hours += $record['overtime_hours'];
                $total_hours += $daily_hours;
            } else {
                $total_hours += $hours_worked;
            }
            $record['hours_worked'] = $hours_worked;
        }
        $attendance_records[] = $record;
    }
    
    $payroll['attendance_records'] = $attendance_records;
    $payroll['total_hours_worked'] = round($total_hours, 2);
    $payroll['late_hours'] = round($late_hours, 2);
    $payroll['overtime_hours'] = round($overtime_hours, 2);
    $payroll['hourly_rate'] = round($hourly_rate, 2);
    $payroll['regular_pay'] = round($total_hours * $hourly_rate, 2);
    $payroll['overtime_pay'] = round($overtime_hours * $hourly_rate * 1.25, 2);
    $payroll['late_deduction'] = round($late_hours * $hourly_rate, 2);
    
    return $payroll;
}

$payroll_record = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM payroll WHERE id = $payroll_id"));
if (!$payroll_record) die("Payroll record not found.");

$employee_details = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM employees WHERE id = {$payroll_record['employee_id']}"));
if (!$employee_details) die("Employee not found.");

$att_result = mysqli_query($conn, "SELECT * FROM attendance WHERE employee_id = {$payroll_record['employee_id']} AND attendance_date BETWEEN '{$payroll_record['pay_period_start']}' AND '{$payroll_record['pay_period_end']}' ORDER BY attendance_date ASC");

$payroll_breakdown = calculatePayrollBreakdown($att_result, $employee_details);
?>

<div class="payroll-card">
    <p class="text-muted mb-3">
        <strong><?php echo htmlspecialchars($employee_details['first_name'] . ' ' . $employee_details['last_name']); ?></strong> 
        | <?php echo date('M d, Y', strtotime($payroll_record['pay_period_start'])); ?> to <?php echo date('M d, Y', strtotime($payroll_record['pay_period_end'])); ?>
    </p>

    <div class="row mt-4">
        <div class="col-md-6">
            <h5>Compensation</h5>
            <table class="table table-sm table-borderless">
                <tr>
                    <td>Regular Pay (<?php echo $payroll_breakdown['total_hours_worked']; ?> hrs × ₱<?php echo $payroll_breakdown['hourly_rate']; ?>)</td>
                    <td class="text-end"><strong>₱<?php echo number_format($payroll_breakdown['regular_pay'], 2); ?></strong></td>
                </tr>
                <tr>
                    <td>Overtime Pay (<?php echo $payroll_breakdown['overtime_hours']; ?> hrs × ₱<?php echo number_format($payroll_breakdown['hourly_rate'] * 1.25, 2); ?>)</td>
                    <td class="text-end"><strong>₱<?php echo number_format($payroll_breakdown['overtime_pay'], 2); ?></strong></td>
                </tr>
                <tr style="border-top: 2px solid #ddd; font-weight: bold;">
                    <td>GROSS PAY</td>
                    <td class="text-end"><strong>₱<?php echo number_format($payroll_record['gross_pay'], 2); ?></strong></td>
                </tr>
            </table>
        </div>
        <div class="col-md-6">
            <h5>Deductions</h5>
            <table class="table table-sm table-borderless">
                <tr>
                    <td>Late Deduction (<?php echo $payroll_breakdown['late_hours']; ?> hrs)</td>
                    <td class="text-end"><strong>-₱<?php echo number_format($payroll_breakdown['late_deduction'], 2); ?></strong></td>
                </tr>
                <tr style="border-top: 2px solid #ddd; font-weight: bold;">
                    <td>TOTAL DEDUCTIONS</td>
                    <td class="text-end"><strong>-₱<?php echo number_format($payroll_record['deductions'], 2); ?></strong></td>
                </tr>
                <tr style="border-top: 2px solid #ffc107; background: #fffbea;">
                    <td><strong>NET PAY</strong></td>
                    <td class="text-end"><strong style="font-size: 1.3rem; color: #28a745;">₱<?php echo number_format($payroll_record['net_pay'], 2); ?></strong></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="attendance-table mt-4">
        <h5>Attendance Records for Period</h5>
        <div class="table-responsive" style="max-height: 200px;">
            <table class="table table-sm table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Hours Worked</th>
                        <th>Late</th>
                        <th>Overtime</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($payroll_breakdown['attendance_records'])): ?>
                        <?php foreach ($payroll_breakdown['attendance_records'] as $record): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                                <td><?php echo $record['time_in'] ? date('h:i A', strtotime($record['time_in'])) : '-'; ?></td>
                                <td><?php echo $record['time_out'] ? date('h:i A', strtotime($record['time_out'])) : '-'; ?></td>
                                <td><?php echo number_format($record['hours_worked'], 2); ?> hrs</td>
                                <td>
                                    <?php if ($record['is_late']): ?>
                                        <span class="badge bg-danger"><?php echo $record['late_minutes']; ?> min</span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($record['is_overtime']): ?>
                                        <span class="badge bg-success"><?php echo number_format($record['overtime_hours'], 2); ?> hrs</span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No attendance records for this period</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 border-top pt-3">
        <form id="payrollActionForm" method="POST" action="finance.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="payroll_id" value="<?php echo $payroll_id; ?>">
            <input type="hidden" name="payroll_action" id="payrollActionInput" value="">
            <input type="hidden" name="rejection_reason" id="rejectionReasonInput" value="">
            <input type="hidden" name="payroll_signature" id="payrollSignatureInput" value="">
            <button type="button" class="btn btn-success btn-lg" onclick="handlePayrollAction('approve', <?php echo $payroll_id; ?>)">
                <i class="fas fa-check-circle"></i> Approve
            </button>
            <button type="button" class="btn btn-danger btn-lg ms-2" onclick="handlePayrollAction('reject', <?php echo $payroll_id; ?>)">
                <i class="fas fa-times-circle"></i> Reject
            </button>
            <button type="button" class="btn btn-secondary btn-lg ms-2" data-bs-dismiss="modal">Cancel</button>
        </form>
    </div>
</div>

<style>
    .payroll-card { background: #fff; border-radius: 8px; padding: 20px; }
    .text-end { text-align: right; }
</style>
