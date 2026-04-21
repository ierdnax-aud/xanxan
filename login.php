<?php
require_once 'config.php';
require_once 'security.php';
require_once 'database_config.php';

set_security_headers();
start_secure_session();
date_default_timezone_set(TIMEZONE);

$login_error = '';
$max_login_attempts = 5;
$lockout_seconds = 60;

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

if (!isset($_SESSION['login_locked_until'])) {
    $_SESSION['login_locked_until'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';

    if (!is_valid_csrf_token($csrf_token)) {
        $login_error = 'Session validation failed. Please refresh and try again.';
    }

    if (empty($login_error) && time() < (int) $_SESSION['login_locked_until']) {
        $remaining = (int) $_SESSION['login_locked_until'] - time();
        $login_error = 'Too many failed attempts. Try again in ' . $remaining . ' seconds.';
    }

    $email = isset($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($login_error)) {
        $user = $db->fetchOne('SELECT id, name, role, email, password, status FROM users WHERE email = ?', [$email]);

        $user_found = false;
        $passwordMatches = false;

        if ($user) {
            $storedPassword = (string) $user['password'];
            $passwordMatches = password_verify($password, $storedPassword);

            // Compatibility path for legacy plain-text password records.
            if (!$passwordMatches && hash_equals($storedPassword, $password)) {
                $passwordMatches = true;
                $db->execute(
                    'UPDATE users SET password = ? WHERE id = ?',
                    [password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]
                );
            }
        }

        if ($user && $user['status'] === 'active' && $passwordMatches) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_locked_until'] = 0;
            $_SESSION['last_activity'] = time();

            $db->execute('UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?', [(int) $user['id']]);

            $user_found = true;
            header('Location: advanced-dashboard.php');
            exit;
        }

        if (!$user_found) {
            $_SESSION['login_attempts'] = (int) $_SESSION['login_attempts'] + 1;
            if ((int) $_SESSION['login_attempts'] >= $max_login_attempts) {
                $_SESSION['login_locked_until'] = time() + $lockout_seconds;
                $_SESSION['login_attempts'] = 0;
                $login_error = 'Too many failed attempts. Try again in ' . $lockout_seconds . ' seconds.';
            } else {
                $remaining_attempts = $max_login_attempts - (int) $_SESSION['login_attempts'];
                $login_error = 'Invalid email or password. Attempts left: ' . $remaining_attempts . '.';
            }
        }
    }
}

$csrf_token = ensure_csrf_token();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xank - Queue Management System Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: radial-gradient(circle at top right, #dbeafe 0%, #f8fafc 45%, #e2e8f0 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 15px;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .login-header {
            background: linear-gradient(130deg, #0f172a 0%, #1e3a8a 100%);
            color: white;
            padding: 40px 20px;
            text-align: center;
        }

        .login-header h1 {
            font-size: 32px;
            margin-bottom: 8px;
        }

        .login-header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .login-body {
            padding: 40px 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1f2937;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .login-button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(130deg, #1e3a8a 0%, #2563eb 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-top: 10px;
        }

        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(30, 58, 138, 0.35);
        }

        .error-message {
            background: #fee;
            color: #c00;
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #c00;
        }

        .demo-credentials {
            background: #f0f9ff;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 15px;
            margin-top: 20px;
            font-size: 12px;
            color: #1e40af;
        }

        .demo-credentials strong {
            display: block;
            margin-bottom: 8px;
            color: #1e3a8a;
        }

        .demo-credentials p {
            margin: 4px 0;
        }

        .footer {
            text-align: center;
            padding: 20px;
            background: #f9fafb;
            color: #6b7280;
            font-size: 12px;
            border-top: 1px solid #e5e7eb;
        }

        .footer a {
            color: #2563eb;
            text-decoration: none;
        }

        .footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>Xank</h1>
            <p>Queue Management System</p>
        </div>

        <div class="login-body">
            <?php if (isset($_GET['timeout']) && $_GET['timeout'] === '1'): ?>
                <div class="error-message">
                    Session expired due to inactivity. Please sign in again.
                </div>
            <?php endif; ?>

            <?php if ($login_error): ?>
                <div class="error-message">
                    ⚠️ <?php echo htmlspecialchars($login_error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="login-button">
                    Sign In
                </button>
            </form>

            <div class="demo-credentials">
                <strong>Demo Credentials:</strong>
                <p><strong>Staff:</strong> staff@xank.com / bank123</p>
                <p><strong>Manager:</strong> manager@xank.com / manager123</p>
                <p><strong>Admin:</strong> admin@xank.com / admin123</p>
            </div>
        </div>

        <div class="footer">
            <p>&copy; 2026 Xank Queue Management System. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
