<?php
session_start();
require_once 'db.php';

$error = '';

if (!isset($_SESSION['failed_attempts'])) {
    $_SESSION['failed_attempts'] = 0;
}

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        if ($_SESSION['failed_attempts'] >= 3) {
            sleep(2);
        }

        $stmt = $pdo->prepare(
            "SELECT id, full_name, username, password, role, department, must_change_password, account_status, failed_login_count, locked_until
             FROM users
             WHERE username = :username
             LIMIT 1"
        );

        $stmt->execute([
            'username' => $username
        ]);

        $user = $stmt->fetch();

        $genericError = 'Invalid username or password.';

        if ($user) {
            if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
                logSecurityEvent($pdo, $username, "Blocked login attempt on locked account");
                $error = 'This account is temporarily locked. Please try again later or contact ICT/Admin.';
            } elseif (isset($user['account_status']) && $user['account_status'] !== 'Active') {
                logSecurityEvent($pdo, $username, "Login attempt on inactive account");
                $error = 'This account is not active. Please contact ICT/Admin.';
            } elseif (password_verify($password, $user['password'])) {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'] ?? $user['username'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'] ?? 'Staff';
                $_SESSION['department'] = $user['department'] ?? 'Records Office';
                $_SESSION['failed_attempts'] = 0;

                $resetStmt = $pdo->prepare(
                    "UPDATE users
                     SET failed_login_count = 0,
                         locked_until = NULL,
                         last_failed_login = NULL
                     WHERE id = :id"
                );

                $resetStmt->execute([
                    'id' => $user['id']
                ]);

                logSecurityEvent($pdo, $username, "Successful login");

                try {
                    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

                    $sessionStmt = $pdo->prepare(
                        "INSERT INTO active_sessions (username, role, department, ip_address, status)
                         VALUES (:username, :role, :department, :ip_address, 'Active')"
                    );

                    $sessionStmt->execute([
                        'username' => $user['username'],
                        'role' => $user['role'] ?? 'Staff',
                        'department' => $user['department'] ?? 'Records Office',
                        'ip_address' => $ip
                    ]);
                } catch (Exception $e) {
                    // Continue login even if active_sessions table is not available.
                }

                if (!empty($user['must_change_password'])) {
                    header("Location: change_password.php");
                    exit;
                }

                header("Location: dashboard.php");
                exit;
           } else {

   $failedCount = ((int)$user['failed_login_count']) + 1;

$failStmt = $pdo->prepare(
    "UPDATE users
     SET failed_login_count = :failed_login_count,
         last_failed_login = NOW()
     WHERE id = :id"
);

$failStmt->execute([
    'failed_login_count' => $failedCount,
    'id' => $user['id']
]);

logSecurityEvent($pdo, $username, "Failed login attempt");

if ($failedCount >= 3) {
    $lockStmt = $pdo->prepare(
        "UPDATE users
         SET locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
         WHERE id = :id"
    );

    $lockStmt->execute([
        'id' => $user['id']
    ]);

    logSecurityEvent($pdo, $username, "Account temporarily locked after 3 failed login attempts");

    $error = 'Too many failed attempts. This account has been temporarily locked after 3 failed login attempts.';
} else {
    $remainingAttempts = 3 - $failedCount;
    $error = 'Invalid username or password. Remaining attempts before lockout: ' . $remainingAttempts;
}

            }
        
        } else {
            logSecurityEvent($pdo, $username, "Failed login attempt for unknown username");
            $error = $genericError;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | City Government of Taguig</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        :root {
            --red: #d91f26;
            --red-dark: #a9151b;
            --blue: #17499e;
            --gold: #f2b705;
            --bg: #f5f5f5;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Arial, sans-serif;
            background:
                linear-gradient(rgba(255,255,255,0.88), rgba(255,255,255,0.88)),
                radial-gradient(circle at top left, rgba(217,31,38,0.18), transparent 30%),
                radial-gradient(circle at bottom right, rgba(23,73,158,0.15), transparent 28%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text);
        }

        .login-container {
            width: 1050px;
            max-width: 94%;
            background: white;
            border-radius: 22px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 0.95fr 1.05fr;
            box-shadow: 0 24px 60px rgba(0,0,0,0.12);
            border: 1px solid var(--border);
        }

        .brand-panel {
            background: linear-gradient(135deg, var(--red), var(--red-dark));
            color: white;
            padding: 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .brand-panel::before {
            content: "";
            position: absolute;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
            top: -80px;
            right: -80px;
        }

        .brand-panel::after {
            content: "";
            position: absolute;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: rgba(255,255,255,0.06);
            bottom: -80px;
            left: -80px;
        }

        .brand-content {
            position: relative;
            z-index: 1;
        }

        .seal-box {
            width: 110px;
            height: 110px;
            background: white;
            border-radius: 50%;
            padding: 8px;
            margin-bottom: 24px;
            box-shadow: 0 10px 28px rgba(0,0,0,0.22);
        }

        .seal-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        .brand-panel h1 {
            margin: 0;
            font-size: 34px;
            line-height: 1.15;
        }

        .brand-panel p {
            margin-top: 14px;
            line-height: 1.6;
            color: rgba(255,255,255,0.92);
            font-size: 15px;
        }

        .gov-label {
            display: inline-block;
            margin-top: 22px;
            background: var(--gold);
            color: #4a3400;
            padding: 9px 13px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 800;
        }

        .form-panel {
            padding: 52px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-panel h2 {
            margin: 0;
            color: var(--red);
            font-size: 30px;
        }

        .subtitle {
            margin: 8px 0 28px;
            color: var(--muted);
            line-height: 1.5;
        }

        label {
            display: block;
            font-weight: 700;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid var(--border);
            border-radius: 12px;
            font-size: 15px;
            margin-bottom: 18px;
            outline: none;
            background: #fffafa;
        }

        input:focus {
            border-color: var(--red);
            box-shadow: 0 0 0 4px rgba(217,31,38,0.12);
            background: white;
        }

        button {
            width: 100%;
            padding: 14px;
            background: var(--red);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 800;
            cursor: pointer;
        }

        button:hover {
            background: var(--red-dark);
        }

        .error {
            background: #ffe8e8;
            color: #a40000;
            border-left: 5px solid var(--red);
            padding: 13px 14px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-weight: 600;
        }

        .demo-box {
            margin-top: 20px;
            padding: 14px;
            border: 1px dashed #f1b5b8;
            background: #fff7f7;
            border-radius: 14px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.6;
        }

        .demo-box strong {
            color: var(--text);
        }

        .public-link {
            margin-top: 18px;
            text-align: center;
            font-size: 14px;
        }

        .public-link a {
            color: var(--red);
            font-weight: 700;
            text-decoration: none;
        }

        .public-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 850px) {
            .login-container {
                grid-template-columns: 1fr;
            }

            .brand-panel,
            .form-panel {
                padding: 34px;
            }

            .brand-panel h1 {
                font-size: 28px;
            }
        }
    </style>
</head>

<body>

<div class="login-container">

    <section class="brand-panel">
        <div class="brand-content">
            <div class="seal-box">
                <img src="assets/taguig-seal.png" alt="City of Taguig Seal">
            </div>

            <h1>City Government of Taguig</h1>

            <p>
                Citizen Document Records Management Portal for authorized city personnel,
                records officers, and department staff.
            </p>

            <span class="gov-label">Official Records Portal</span>
        </div>
    </section>

    <section class="form-panel">
        <h2>Employee Login</h2>
        <p class="subtitle">
            Sign in using your assigned City Hall account to access the internal dashboard.
        </p>

        <?php if ($error !== ''): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" onsubmit="return validateLoginForm();">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" autocomplete="username" placeholder="Enter username">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" placeholder="Enter password">

            <button type="submit">Login to Dashboard</button>
        </form>

        <div class="demo-box">
           
        </div>

        <div class="login-links">
    <p>
    

    <p>
        Forgot password?
        <a href="request_password_change.php">Request password change</a>
    </p>
</div>

<script>
function validateLoginForm() {
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value.trim();

    if (username === '' || password === '') {
        alert('Please enter both username and password.');
        return false;
    }

    return true;
}


</script>

</body>
</html>