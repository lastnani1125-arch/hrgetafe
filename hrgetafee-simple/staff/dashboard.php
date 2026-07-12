<?php
session_start();
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

require_login();
check_role(2);

$staff_id = $_SESSION['employee_id'];
$staff = get_employee_info($conn, $staff_id);

// Get statistics using prepared statements
$total_employees = get_total_employees($conn);
$pending_leaves = count_pending_leaves($conn);

// Get today's present count (prepared)
$stmt = $conn->prepare("SELECT COUNT(DISTINCT employee_id) as count FROM attendance WHERE attendance_date = CURDATE() AND status = 'present'");
$today_present = 0;
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $today_present = $row['count'] ?? 0;
    $stmt->close();
}

// Get pending payroll count (prepared)
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM payroll WHERE status = 'pending'");
$pending_payroll = 0;
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $pending_payroll = $row['count'] ?? 0;
    $stmt->close();
}

// Get pending leave requests (prepared)
$pending = [];
$stmt = $conn->prepare(
    "SELECT lr.leave_id, lr.employee_id, lr.start_date, lr.end_date, lr.number_of_days, lr.reason, lt.leave_type_name, e.first_name, e.last_name, e.employee_code
     FROM leave_requests lr
     JOIN leave_types lt ON lr.leave_type_id = lt.leave_type_id
     JOIN employees e ON lr.employee_id = e.employee_id
     WHERE lr.status = 'pending'
     ORDER BY lr.created_at DESC
     LIMIT 5"
);
if ($stmt) {
    $stmt->execute();
    $res = $stmt->get_result();
    $pending = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Staff Dashboard - HRGetafe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Verdana, sans-serif; background: #f5f7fa; }

        .navbar { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
            padding: 15px 20px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .navbar h2 { margin: 0; font-size: 24px; }
        .navbar-user { display: flex; gap: 15px; align-items: center; }
        .navbar-user span { font-size: 14px; }
        .navbar-user a { color: white; text-decoration: none; font-weight: 600; transition: 0.3s; }
        .navbar-user a:hover { opacity: 0.8; }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 30px 20px; }
        
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .stat-box { 
            background: white;
            padding: 20px; 
            border-radius: 8px; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            text-align: center; 
            border-top: 4px solid #667eea;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .stat-box:hover { transform: translateY(-5px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .stat-box h4 { margin: 0 0 10px 0; font-size: 13px; color: #666; font-weight: 600; }
        .stat-number { font-size: 32px; font-weight: bold; color: #1f2937; }
        .stat-box.warning { border-top-color: #f59e0b; }
        .stat-box.warning .stat-number { color: #f59e0b; }
        .stat-box.success { border-top-color: #10b981; }
        .stat-box.success .stat-number { color: #10b981; }
        .stat-box.info { border-top-color: #3b82f6; }
        .stat-box.info .stat-number { color: #3b82f6; }
        
        .card { 
            background: white; 
            padding: 25px; 
            border-radius: 8px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
            margin-bottom: 25px;
        }
        .card h3 { 
            margin-top: 0; 
            margin-bottom: 5px;
            color: #1f2937; 
            border-bottom: 2px solid #667eea; 
            padding-bottom: 10px; 
            font-size: 18px;
        }
        .card > p { color: #666; margin-bottom: 15px; font-size: 14px; }
        
        .button-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); 
            gap: 12px; 
            margin-top: 15px; 
        }
        .btn-tile { 
            padding: 15px; 
            text-align: center; 
            border-radius: 6px; 
            color: white; 
            text-decoration: none; 
            font-weight: 600; 
            font-size: 13px; 
            transition: all 0.3s; 
            display: block;
            border: none;
            cursor: pointer;
        }
        .btn-tile:hover { transform: translateY(-3px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .btn-tile.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .btn-tile.success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .btn-tile.warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }
        .btn-tile.info { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
        
        .table-container { 
            background: white; 
            border-radius: 8px; 
            overflow: hidden; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
        }
        .table-container table { width: 100%; border-collapse: collapse; }
        .table-container th { 
            background: #f8f9fa; 
            padding: 12px; 
            text-align: left; 
            font-weight: 600; 
            border-bottom: 2px solid #e1e1e1;
            color: #1f2937;
            font-size: 13px;
        }
        .table-container td { 
            padding: 12px; 
            border-bottom: 1px solid #e1e1e1;
            font-size: 13px;
            color: #333;
        }
        .table-container tr:hover { background: #f8f9fa; }
        
        .badge { 
            display: inline-block; 
            padding: 5px 10px; 
            border-radius: 4px; 
            font-size: 11px; 
            font-weight: 600; 
        }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-success { background: #d1fae5; color: #065f46; }
        
        .section-header { 
            display: grid; 
            grid-template-columns: 1fr auto; 
            align-items: center; 
            margin-bottom: 15px; 
        }
        .section-header h3 { margin: 0; }
        .view-all { 
            color: #667eea; 
            text-decoration: none; 
            font-size: 13px; 
            font-weight: 600;
            transition: 0.3s;
        }
        .view-all:hover { color: #764ba2; }

        .empty-state { 
            text-align: center; 
            color: #999; 
            padding: 30px 20px; 
        }

        .back-btn {
            display: inline-block;
            padding: 10px 20px;
            background: #f0f0f0;
            color: #333;
            text-decoration: none;
            border-radius: 4px;
            font-weight: 600;
            margin-bottom: 20px;
            transition: 0.3s;
        }
        .back-btn:hover { background: #e0e0e0; }

        @media (max-width: 768px) {
            .container { padding: 20px 15px; }
            .navbar h2 { font-size: 18px; }
            .dashboard-grid { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
            .button-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>👨‍💼 HR Staff Dashboard</h2>
        <div class="navbar-user">
            <span>Welcome, <strong><?php echo htmlspecialchars($staff['first_name']); ?></strong></span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <a href="../index.php" class="back-btn">← Home</a>

        <!-- Quick Stats -->
        <div class="dashboard-grid">
            <div class="stat-box">
                <h4>👥 Total Employees</h4>
                <div class="stat-number"><?php echo (int)$total_employees; ?></div>
            </div>
            <div class="stat-box warning">
                <h4>⏳ Pending Leaves</h4>
                <div class="stat-number"><?php echo (int)$pending_leaves; ?></div>
            </div>
            <div class="stat-box success">
                <h4>✅ Present Today</h4>
                <div class="stat-number"><?php echo (int)$today_present; ?></div>
            </div>
            <div class="stat-box info">
                <h4>💰 Pending Payroll</h4>
                <div class="stat-number"><?php echo (int)$pending_payroll; ?></div>
            </div>
        </div>

        <!-- Section 2.1: Employee Records Management -->
        <div class="card">
            <h3>👥 2.1 Employee Records Management</h3>
            <p>Manage and view employee information, contacts, and employment details</p>
            <div class="button-grid">
                <a href="employee_list.php" class="btn-tile primary">📋 View Employees</a>
            </div>
        </div>

        <!-- Section 2.2: Attendance Management -->
        <div class="card">
            <h3>📊 2.2 Attendance Management</h3>
            <p>Import biometric data, view attendance logs, and generate summaries</p>
            <div class="button-grid">
                <a href="import_attendance.php" class="btn-tile success">📤 Import Biometric</a>
                <a href="attendance_logs.php" class="btn-tile info">📋 View Logs</a>
                <a href="attendance_summary.php" class="btn-tile info">📊 Generate Summary</a>
            </div>
        </div>

        <!-- Section 2.3: Leave Management -->
        <div class="card">
            <h3>📋 2.3 Leave Management</h3>
            <p>Process and approve leave requests from employees</p>
            <div class="button-grid">
                <a href="approve_leave.php" class="btn-tile primary">✅ Approve Leaves</a>
                <a href="leave_records.php" class="btn-tile info">📝 Leave Records</a>
            </div>
        </div>

        <!-- Section 2.4: Payroll Management -->
        <div class="card">
            <h3>💰 2.4 Payroll Management</h3>
            <p>Process payroll, view and print salary slips, and manage salary information</p>
            <div class="button-grid">
                <a href="payroll.php" class="btn-tile primary">➕ Add/Edit Payroll</a>
                <a href="view_payslips.php" class="btn-tile success">📄 View Payslips</a>
                <a href="print_payslip.php" class="btn-tile warning">🖨️ Print Payslip</a>
                <a href="payment_tracking.php" class="btn-tile info">💳 Payment Tracking</a>
            </div>
        </div>

        <!-- Section 2.5: Report Generation -->
        <div class="card">
            <h3>📊 2.5 Report Generation</h3>
            <p>Generate and export comprehensive reports in CSV format (PDF/Excel)</p>
            <div class="button-grid">
                <a href="reports.php?type=employee" class="btn-tile info">👥 Employee Report</a>
                <a href="reports.php?type=attendance" class="btn-tile info">📅 Attendance Report</a>
                <a href="reports.php?type=leave" class="btn-tile info">📋 Leave Report</a>
                <a href="reports.php?type=payroll" class="btn-tile info">💰 Payroll Report</a>
            </div>
        </div>

        <!-- Section 2.6: Backup Records -->
        <div class="card">
            <h3>💾 2.6 Backup Records</h3>
            <p>Backup and manage system records, create database backups for recovery</p>
            <div class="button-grid">
                <a href="backup.php" class="btn-tile warning">📥 Backup Database</a>
            </div>
        </div>

        <!-- Pending Leave Requests Preview -->
        <div class="card">
            <div class="section-header">
                <h3>📮 Pending Leave Requests</h3>
                <a href="approve_leave.php" class="view-all">View all →</a>
            </div>
            <?php if (!empty($pending)): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>From - To</th>
                            <th>Days</th>
                            <th>Reason</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending as $leave): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($leave['first_name'] . ' ' . $leave['last_name']); ?></strong><br>
                                <small style="color: #999;"><?php echo htmlspecialchars($leave['employee_code']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($leave['leave_type_name']); ?></td>
                            <td><?php echo format_date($leave['start_date']) . ' - ' . format_date($leave['end_date']); ?></td>
                            <td><strong><?php echo (int)$leave['number_of_days']; ?></strong></td>
                            <td><?php echo htmlspecialchars(substr($leave['reason'], 0, 50)) . (strlen($leave['reason']) > 50 ? '...' : ''); ?></td>
                            <td>
                                <a href="approve_leave.php" class="btn-tile primary" style="padding: 8px 12px; font-size: 12px; display: inline-block; margin: 0;">Review</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <p>✓ No pending leave requests at the moment</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Quick Reference -->
        <div class="card" style="background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);">
            <h3>ℹ️ Quick Reference</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-top: 15px; font-size: 13px; color: #666;">
                <div>
                    <strong>📋 Employee Records:</strong> Manage employee information and employment records
                </div>
                <div>
                    <strong>📊 Attendance:</strong> Import biometric data and track employee attendance
                </div>
                <div>
                    <strong>📋 Leave Management:</strong> Approve and manage employee leave requests
                </div>
                <div>
                    <strong>💰 Payroll:</strong> Process salaries and generate payslips
                </div>
                <div>
                    <strong>📊 Reports:</strong> Generate and export comprehensive business reports
                </div>
                <div>
                    <strong>💾 Backup:</strong> Create and manage database backups
                </div>
            </div>
        </div>
    </div>
</body>
</html>