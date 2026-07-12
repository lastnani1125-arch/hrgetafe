<?php
session_start();
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

require_login();
check_role(3);

$employee = get_employee_info($conn, $_SESSION['employee_id']);
$employee_id = $_SESSION['employee_id'];

// Get statistics for dashboard
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM attendance WHERE employee_id = ? AND MONTH(attendance_date) = MONTH(NOW()) AND YEAR(attendance_date) = YEAR(NOW())");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$this_month_attendance = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Check if there's any attendance data at all
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM attendance LIMIT 1");
$stmt->execute();
$total_attendance_records = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Get pending leaves
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM leave_requests WHERE employee_id = ? AND status = 'pending'");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$pending_leaves_count = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Get approved leaves
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM leave_requests WHERE employee_id = ? AND status = 'approved'");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$approved_leaves_count = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Get latest announcements
$stmt = $conn->prepare("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 3");
$stmt->execute();
$latest_announcements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get announcements count
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM announcements");
$stmt->execute();
$announcements_count = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - HRGetafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Verdana, sans-serif; 
            background: #f5f7fa;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styling */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            display: flex;
            flex-direction: column;
        }

        .sidebar-header {
            padding: 0 20px 30px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            margin-bottom: 20px;
        }

        .logo {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .user-info {
            font-size: 12px;
            opacity: 0.8;
            margin-top: 10px;
            word-break: break-word;
        }

        .user-name {
            font-weight: 600;
            display: block;
            margin-bottom: 3px;
        }

        .user-role {
            font-size: 11px;
            opacity: 0.7;
        }

        .nav-menu {
            list-style: none;
            padding: 0 10px;
            flex: 1;
        }

        .nav-item {
            margin-bottom: 8px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s;
            font-size: 14px;
            font-weight: 500;
        }

        .nav-link:hover {
            background: rgba(255,255,255,0.15);
            padding-left: 20px;
        }

        .nav-link.active {
            background: rgba(255,255,255,0.25);
            border-left: 3px solid white;
            padding-left: 12px;
        }

        .nav-icon {
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        .nav-section-title {
            padding: 15px 15px 8px 15px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            opacity: 0.6;
            letter-spacing: 1px;
            margin-top: 15px;
        }

        .logout-btn {
            padding: 12px 15px;
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 6px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: 0.3s;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin: 20px 10px 0 10px;
            width: calc(100% - 20px);
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
            border-color: rgba(255,255,255,0.5);
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 30px 40px;
            overflow-y: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .welcome-section h1 {
            font-size: 32px;
            color: #1f2937;
            margin-bottom: 5px;
        }

        .welcome-section p {
            color: #666;
            font-size: 14px;
        }

        .header-date {
            font-size: 14px;
            color: #666;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-top: 4px solid #667eea;
            transition: all 0.3s;
            position: relative;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        }

        .stat-card.pending { border-top-color: #f59e0b; }
        .stat-card.approved { border-top-color: #10b981; }
        .stat-card.info { border-top-color: #3b82f6; }
        .stat-card.warning { border-top-color: #ef4444; }

        .stat-label {
            font-size: 13px;
            color: #666;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .stat-number {
            font-size: 36px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 10px;
        }

        .stat-icon {
            font-size: 28px;
            opacity: 0.3;
            text-align: right;
        }

        .badge-small {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #fef3c7;
            color: #92400e;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
        }

        /* Content Cards */
        .content-section {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #1f2937;
            border-bottom: 2px solid #667eea;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .announcement-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .announcement-card {
            background: #f9fafb;
            padding: 15px;
            border-radius: 6px;
            border-left: 4px solid #667eea;
            transition: 0.3s;
        }

        .announcement-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .announcement-title {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 5px;
            font-size: 14px;
        }

        .announcement-preview {
            font-size: 13px;
            color: #666;
            margin-bottom: 8px;
            line-height: 1.4;
        }

        .announcement-date {
            font-size: 11px;
            color: #999;
        }

        .view-all-link {
            display: inline-block;
            margin-top: 15px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: 0.3s;
        }

        .view-all-link:hover {
            color: #764ba2;
        }

        .empty-state {
            text-align: center;
            padding: 30px;
            color: #999;
        }

        .setup-notice {
            background: linear-gradient(135deg, #fff3cd 0%, #ffe69c 100%);
            border-left: 4px solid #ffc107;
            padding: 20px;
            border-radius: 6px;
            margin-bottom: 25px;
            color: #664d03;
        }

        .setup-notice strong {
            color: #664d03;
            font-weight: 700;
        }

        /* Scrollbar */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }

        /* Mobile Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                width: 240px;
            }

            .main-content {
                margin-left: 240px;
                padding: 20px 30px;
            }

            .dashboard-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                left: -280px;
                height: 100vh;
                transition: 0.3s;
                z-index: 1000;
            }

            .sidebar.active {
                left: 0;
            }

            .main-content {
                margin-left: 0;
                padding: 20px 15px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .content-section {
                padding: 20px;
            }

            .menu-toggle {
                display: block;
                position: fixed;
                top: 20px;
                left: 20px;
                background: #667eea;
                color: white;
                border: none;
                padding: 10px 15px;
                border-radius: 6px;
                cursor: pointer;
                z-index: 999;
                font-size: 18px;
            }
        }

        @media (min-width: 769px) {
            .menu-toggle {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">🏢 HRGetafe</div>
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></span>
                <span class="user-role">Employee</span>
            </div>
        </div>

        <nav>
            <!-- Main Menu -->
            <div class="nav-section-title">Dashboard</div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link active">
                        <span class="nav-icon">🏠</span>
                        <span>Overview</span>
                    </a>
                </li>
            </ul>

            <!-- Employee Section -->
            <div class="nav-section-title">Employee</div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="view_profile.php" class="nav-link">
                        <span class="nav-icon">👤</span>
                        <span>My Profile</span>
                    </a>
                </li>
            </ul>

            <!-- Attendance Section -->
            <div class="nav-section-title">Attendance</div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="attendance.php" class="nav-link">
                        <span class="nav-icon">📊</span>
                        <span>Attendance Records</span>
                    </a>
                </li>
            </ul>

            <!-- Leave Management -->
            <div class="nav-section-title">Leave Management</div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="apply_leave.php" class="nav-link">
                        <span class="nav-icon">📝</span>
                        <span>Apply for Leave</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="leave_status.php" class="nav-link">
                        <span class="nav-icon">📌</span>
                        <span>Leave Status</span>
                    </a>
                </li>
            </ul>

            <!-- Payroll Section -->
            <div class="nav-section-title">Payroll</div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="salary_slips.php" class="nav-link">
                        <span class="nav-icon">💰</span>
                        <span>My Payslips</span>
                    </a>
                </li>
            </ul>

            <!-- Communications -->
            <div class="nav-section-title">Communications</div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="announcements.php" class="nav-link">
                        <span class="nav-icon">📢</span>
                        <span>Announcements</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Logout Button -->
        <a href="../logout.php" class="logout-btn">
            <span>🚪</span>
            <span>Logout</span>
        </a>
    </aside>

    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" id="menuToggle">☰</button>

    <!-- Main Content -->
    <main class="main-content">
        <div class="header">
            <div class="welcome-section">
                <h1>Welcome back, <?php echo htmlspecialchars($employee['first_name']); ?> 👋</h1>
                <p><?php echo htmlspecialchars($employee['position']); ?> • Employee ID: <?php echo htmlspecialchars($employee['employee_code']); ?></p>
            </div>
            <div class="header-date">
                <?php echo date('l, F j, Y'); ?>
            </div>
        </div>

        <!-- Setup Notice if no attendance data -->
        <?php if ($total_attendance_records == 0): ?>
        <div class="setup-notice">
            <strong>⏳ System Setup in Progress</strong><br>
            <span style="font-size: 14px;">
                The attendance system is being set up. HR Staff will import biometric data soon. 
                Once imported, your attendance records will appear on the Attendance page.
            </span>
        </div>
        <?php endif; ?>

        <!-- Dashboard Statistics -->
        <div class="dashboard-grid">
            <div class="stat-card info">
                <div class="stat-label">📅 This Month Attendance</div>
                <div class="stat-number"><?php echo $this_month_attendance; ?></div>
                <div class="stat-icon">📊</div>
                <?php if ($total_attendance_records == 0): ?>
                    <div class="badge-small">Pending Import</div>
                <?php endif; ?>
            </div>

            <div class="stat-card pending">
                <div class="stat-label">⏳ Pending Leave Requests</div>
                <div class="stat-number"><?php echo $pending_leaves_count; ?></div>
                <div class="stat-icon">📋</div>
            </div>

            <div class="stat-card approved">
                <div class="stat-label">✅ Approved Leaves</div>
                <div class="stat-number"><?php echo $approved_leaves_count; ?></div>
                <div class="stat-icon">✓</div>
            </div>

            <div class="stat-card info">
                <div class="stat-label">📢 New Announcements</div>
                <div class="stat-number"><?php echo $announcements_count; ?></div>
                <div class="stat-icon">📬</div>
            </div>
        </div>

        <!-- Recent Announcements -->
        <div class="content-section">
            <div class="section-title">📢 Recent Announcements</div>
            
            <?php if (!empty($latest_announcements)): ?>
                <div class="announcement-list">
                    <?php foreach ($latest_announcements as $ann): ?>
                        <div class="announcement-card">
                            <div class="announcement-title"><?php echo htmlspecialchars($ann['title']); ?></div>
                            <div class="announcement-preview">
                                <?php echo htmlspecialchars(substr($ann['message'], 0, 100)); ?>
                                <?php if (strlen($ann['message']) > 100) echo '...'; ?>
                            </div>
                            <div class="announcement-date">
                                📅 <?php echo format_datetime($ann['created_at']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <a href="announcements.php" class="view-all-link">View all announcements →</a>
            <?php else: ?>
                <div class="empty-state">
                    <p>📭 No announcements at this time</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Summary -->
        <div class="content-section">
            <div class="section-title">ℹ️ Quick Summary</div>
            <div style="color: #666; line-height: 1.8; font-size: 14px;">
                <p style="margin-bottom: 15px;">
                    👋 Welcome to your employee dashboard! Here you can manage your HR-related tasks and access important information.
                </p>
                <p style="margin-bottom: 15px;">
                    <strong>Quick Actions:</strong>
                </p>
                <ul style="margin-left: 20px; margin-bottom: 15px;">
                    <li>📊 View your attendance records (once imported by HR)</li>
                    <li>📝 Apply for leave and track requests</li>
                    <li>💰 Access your payslips anytime</li>
                    <li>👤 View your profile information</li>
                    <li>📢 Stay updated with announcements</li>
                </ul>
                <p style="font-size: 12px; color: #999;">
                    For any HR-related questions or issues, please contact the HR Department.
                </p>
            </div>
        </div>
    </main>

    <script>
        const sidebar = document.getElementById('sidebar');
        const menuToggle = document.getElementById('menuToggle');

        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });

        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('active');
                }
            });
        });

        const currentPage = window.location.pathname.split('/').pop();
        document.querySelectorAll('.nav-link').forEach(link => {
            const href = link.getAttribute('href');
            if (href === currentPage || (currentPage === '' && href === 'dashboard.php')) {
                link.classList.add('active');
            }
        });
    </script>
</body>
</html>