<?php
// Full login page (overwrite existing file)
// Place at: hrgetafee-simple/login.php

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    $role_id = $_SESSION['role_id'];
    $redirect_map = [
        1 => 'admin/dashboard.php',
        2 => 'staff/dashboard.php',
        3 => 'employee/dashboard.php'
    ];
    header("Location: " . ($redirect_map[$role_id] ?? 'login.php'));
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = get_client_ip();
    $rl_key = 'login:' . $ip;
    if (!checkRateLimit($rl_key, 5, 300)) {
        $error_message = 'Too many attempts. Please wait and try again later.';
    } else {
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $csrf = $_POST['csrf_token'] ?? '';

        if (empty($username) || empty($password)) {
            $error_message = 'Please enter username and password';
        } elseif (!verifyCSRFToken($csrf)) {
            $error_message = 'Invalid or expired form token. Please reload the page and try again.';
        } else {
            $stmt = $conn->prepare("SELECT user_id, username, password, role_id, employee_id, status FROM users WHERE username = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("s", $username);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result && $result->num_rows === 1) {
                    $user = $result->fetch_assoc();
                    if ($user['status'] !== 'active') {
                        $error_message = 'Account inactive';
                    } elseif (verifyPassword($password, $user['password'])) {
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $user['user_id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['role_id'] = $user['role_id'];
                        $_SESSION['employee_id'] = $user['employee_id'];

                        $update = $conn->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
                        if ($update) {
                            $update->bind_param("i", $user['user_id']);
                            $update->execute();
                            $update->close();
                        }

                        $redirect_map = [
                            1 => 'admin/dashboard.php',
                            2 => 'staff/dashboard.php',
                            3 => 'employee/dashboard.php'
                        ];
                        header("Location: " . ($redirect_map[$user['role_id']] ?? 'index.php'));
                        exit;
                    } else {
                        $error_message = 'Invalid username or password';
                    }
                } else {
                    $error_message = 'Invalid username or password';
                }
                $stmt->close();
            } else {
                $error_message = 'Server error. Please try again later.';
            }
        }
    }
    $conn->close();
}

$bg_image = 'assets/images/login-bg.jpg';
$bg_style = file_exists($bg_image) ? "background-image: url('$bg_image');" : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HRGetafe - Login</title>
    <style>
        /* Styles kept minimal/identical to original for presentation */
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Segoe UI', Tahoma, Verdana; background: linear-gradient(135deg,#667eea 0%,#764ba2 100%); min-height:100vh; display:flex; align-items:center; justify-content:center; <?php echo $bg_style; ?> background-size:cover; background-position:center; }
        .login-container { background:#fff; padding:32px; border-radius:10px; width:100%; max-width:420px; box-shadow:0 10px 40px rgba(0,0,0,0.2); }
        .error-message { background:#f8d7da; color:#721c24; padding:12px; border-radius:5px; margin-bottom:16px; border:1px solid #f5c6cb; }
        label{display:block;margin-bottom:6px;font-weight:600}
        input{width:100%;padding:10px;margin-bottom:12px;border:1px solid #ddd;border-radius:6px}
        button{width:100%;padding:12px;border:none;border-radius:6px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;font-weight:700}
    </style>
</head>
<body>
    <div class="login-container">
        <h1>HRGetafe</h1>
        <p>Human Resources Information System for LGU </p>

        <?php if ($error_message): ?>
            <div class="error-message"><?php echo escapeOutput($error_message); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autofocus>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>