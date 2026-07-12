<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/soft_delete_helper.php';
require_once __DIR__ . '/../includes/security_bootstrap.php';
requireRole(1); // admin

require_login();
check_role(1);

$admin = get_employee_info($conn, $_SESSION['employee_id']);

// Get statistics
$total_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'")->fetch_assoc()['count'];
$total_employees = get_total_employees($conn);
$total_departments = $conn->query("SELECT COUNT(*) as count FROM departments WHERE is_deleted = FALSE")->fetch_assoc()['count'];
$pending_leaves = count_pending_leaves($conn);
$today_attendance = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE attendance_date = CURDATE()")->fetch_assoc()['count'];
$recycle_bin_count = getRecycleBinCount($conn);

// Get pending payroll
$pending_payroll = $conn->query("SELECT COUNT(*) as count FROM payroll WHERE status = 'pending' AND payroll_month = MONTH(NOW()) AND payroll_year = YEAR(NOW())")->fetch_assoc()['count'];

// Get recent imports
$recent_imports = [];
$import_check = $conn->query("SHOW TABLES LIKE 'biometric_import_logs'");
if ($import_check->num_rows > 0) {
    $imports = $conn->query("SELECT import_id, import_date, filename, successful_records FROM biometric_import_logs ORDER BY import_date DESC LIMIT 5");
    $recent_imports = $imports ? $imports->fetch_all(MYSQLI_ASSOC) : [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Admin Dashboard - HRGetafe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .stat-box { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .stat-box h4 { margin: 0; font-size: 14px; opacity: 0.9; }
        .stat-number { font-size: 32px; font-weight: bold; margin: 10px 0 0 0; }
        .stat-box.warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }
        .stat-box.danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); }
        .stat-box.success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .stat-box.info { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
        
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .card h3 { margin-top: 0; color: #1f2937; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        
        .button-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-top: 15px; }
        .btn-tile { padding: 15px; text-align: center; border-radius: 6px; color: white; text-decoration: none; font-weight: 600; font-size: 13px; transition: transform 0.2s; }
        .btn-tile:hover { transform: translateY(-2px); }
        .btn-tile.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .btn-tile.success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .btn-tile.warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }
        .btn-tile.danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); }
        .btn-tile.info { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
        
        .activity-list { list-style: none; padding: 0; margin: 0; }
        .activity-list li { padding: 10px 0; border-bottom: 1px solid #eee; }
        .activity-list li:last-child { border-bottom: none; }
        .activity-time { color: #666; font-size: 12px; }
        
        .alert-box { padding: 12px; border-radius: 6px; margin-bottom: 15px; }
        .alert-warning { background: #fef3c7; border: 1px solid #fde68a; color: #92400e; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>🏢 HR Administrator Dashboard</h2>
        <div class="navbar-user">
            <span>Welcome, <strong><?php echo htmlspecialchars($admin['first_name']); ?></strong></span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <!-- Quick Stats -->
        <div class="dashboard-grid">
            <div class="stat-box">
                <h4>👥 Active Users</h4>
                <div class="stat-number"><?php echo $total_users; ?></div>
            </div>
            <div class="stat-box success">
                <h4>👨‍💼 Total Employees</h4>
                <div class="stat-number"><?php echo $total_employees; ?></div>
            </div>
            <div class="stat-box info">
                <h4>📅 Departments</h4>
                <div class="stat-number"><?php echo $total_departments; ?></div>
            </div>
            <div class="stat-box warning">
                <h4>📋 Pending Leaves</h4>
                <div class="stat-number"><?php echo $pending_leaves; ?></div>
            </div>
            <div class="stat-box info">
                <h4>📊 Today's Attendance</h4>
                <div class="stat-number"><?php echo $today_attendance; ?></div>
            </div>
            <div class="stat-box danger">
                <h4>💰 Pending Payroll</h4>
                <div class="stat-number"><?php echo $pending_payroll; ?></div>
            </div>
            <?php if ($recycle_bin_count > 0): ?>
                <div class="stat-box warning">
                    <h4>🗑️ Recycle Bin</h4>
                    <div class="stat-number"><?php echo $recycle_bin_count; ?></div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Alerts -->
        <?php if ($recycle_bin_count > 0): ?>
            <div class="alert-box alert-warning">
                ⚠️ You have <strong><?php echo $recycle_bin_count; ?> deleted items</strong> in recycle bin. 
                <a href="recycle_bin.php" style="color: #92400e; font-weight: 600;">View Recycle Bin →</a>
            </div>
        <?php endif; ?>

        <!-- System Management Section -->
        <div class="card">
            <h3>⚙️ System Management</h3>
            <p style="color: #666; margin-bottom: 15px;">Manage users, roles, departments, and system settings</p>
            <div class="button-grid">
                <a href="manage_users.php" class="btn-tile primary">👤 Manage Users</a>
                <a href="manage_roles.php" class="btn-tile primary">🔐 Roles & Perms</a>
                <a href="manage_departments.php" class="btn-tile primary">🏷️ Departments</a>
                <a href="manage_employees.php" class="btn-tile primary">👥 Employees</a>
                <a href="manage_holidays.php" class="btn-tile primary">📅 Holidays</a>
                <a href="manage_leaves.php" class="btn-tile primary">📋 Leave Types</a>
                <a href="recycle_bin.php" class="btn-tile warning">🗑️ Recycle Bin</a>
                <a href="backup.php" class="btn-tile danger">💾 Backup</a>
            </div>
        </div>

        <!-- Attendance Management Section -->
        <div class="card">
            <h3>📊 Attendance Management</h3>
            <p style="color: #666; margin-bottom: 15px;">Manage attendance records and import biometric data</p>
            <div class="button-grid">
                <a href="import_attendance.php" class="btn-tile success">📤 Import Biometric</a>
                <a href="reports.php" class="btn-tile info">📋 View Reports</a>
            </div>
        </div>

        <!-- Reports Section -->
        <div class="card">
            <h3>📊 Reports & Analytics</h3>
            <p style="color: #666; margin-bottom: 15px;">Generate comprehensive reports for all departments</p>
            <div class="button-grid">
                <a href="reports.php?type=employee" class="btn-tile info">👥 Employee Report</a>
                <a href="reports.php?type=attendance" class="btn-tile info">📅 Attendance Report</a>
                <a href="reports.php?type=leave" class="btn-tile info">📋 Leave Report</a>
                <a href="reports.php?type=payroll" class="btn-tile info">💰 Payroll Report</a>
            </div>
        </div>

        <!-- Recent Activity -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
            <!-- Recent Imports -->
            <div class="card">
                <h3>📤 Recent Biometric Imports</h3>
                <?php if (!empty($recent_imports)): ?>
                    <ul class="activity-list">
                        <?php foreach ($recent_imports as $import): ?>
                            <li>
                                <strong><?php echo htmlspecialchars($import['filename']); ?></strong>
                                <br>
                                <small class="activity-time">
                                    ✓ <?php echo (int)$import['successful_records']; ?> records imported on <?php echo format_datetime($import['import_date']); ?>
                                </small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="import_attendance.php" style="color: #667eea; font-weight: 600; text-decoration: none; display: inline-block; margin-top: 10px;">
                        View all imports →
                    </a>
                <?php else: ?>
                    <p style="color: #666; text-align: center; padding: 20px;">No recent imports</p>
                <?php endif; ?>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <h3>⚡ Quick Actions</h3>
                <ul class="activity-list">
                    <li>
                        <a href="manage_users.php" style="color: #667eea; font-weight: 600; text-decoration: none;">➕ Add New User</a>
                    </li>
                    <li>
                        <a href="manage_employees.php" style="color: #667eea; font-weight: 600; text-decoration: none;">➕ Add Employee</a>
                    </li>
                    <li>
                        <a href="import_attendance.php" style="color: #667eea; font-weight: 600; text-decoration: none;">📤 Import Attendance</a>
                    </li>
                    <li>
                        <a href="reports.php" style="color: #667eea; font-weight: 600; text-decoration: none;">📊 Generate Report</a>
                    </li>
                    <li>
                        <a href="recycle_bin.php" style="color: #667eea; font-weight: 600; text-decoration: none;">🗑️ Manage Recycle Bin</a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- System Info -->
        <div class="card">
            <h3>ℹ️ System Information</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <div>
                    <strong>System:</strong> HRGetafe
                    <br><small>Human Resources Information System</small>
                </div>
                <div>
                    <strong>Organization:</strong> Getafe LGU
                    <br><small>Local Government Unit</small>
                </div>
                <div>
                    <strong>Your Role:</strong> HR Administrator
                    <br><small>Full system access</small>
                </div>
                <div>
                    <strong>Login Time:</strong> <?php echo date('M d, Y h:i A'); ?>
                    <br><small>Current session</small>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
