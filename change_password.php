<?php
session_start();
require_once 'db.php';
require_once 'password_policy.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = '';
$error = '';

$currentUsername = $_SESSION['username'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($current_password === '' || $new_password === '' || $confirm_password === '') {
        $error = "Please complete all fields.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New password and confirmation do not match.";
    } else {
        $stmt = $pdo->prepare(
            "SELECT password FROM users WHERE id = :id LIMIT 1"
        );

        $stmt->execute([
            'id' => $_SESSION['user_id']
        ]);

        $user = $stmt->fetch();

        if (!$user || !password_verify($current_password, $user['password'])) {
            $error = "Current password is incorrect.";
        } else {
            $policyErrors = validatePasswordPolicy($new_password, $currentUsername);

            if (!empty($policyErrors)) {
                $error = implode("<br>", $policyErrors);
            } elseif (password_verify($new_password, $user['password'])) {
                $error = "New password cannot be the same as the current password.";
            } else {
                $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);

               $update = $pdo->prepare(
    "UPDATE users
     SET password = :password,
         must_change_password = 0,
         password_changed_at = NOW(),
         account_status = 'Active',
         failed_login_count = 0,
         locked_until = NULL,
         last_failed_login = NULL
     WHERE id = :id"
);
                $update->execute([
                    'password' => $hashedPassword,
                    'id' => $_SESSION['user_id']
                ]);

                logSecurityEvent($pdo, $currentUsername, "Changed own password");

                $message = "Password changed successfully. You may now go to the dashboard.";
            }
        }
    }
}

$stmt = $pdo->prepare(
    "SELECT must_change_password FROM users WHERE id = :id LIMIT 1"
);
$stmt->execute(['id' => $_SESSION['user_id']]);
$userInfo = $stmt->fetch();

$mustChange = $userInfo['must_change_password'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Change Password | Taguig City Hall</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        :root {
            --red: #d91f26;
            --red-dark: #a9151b;
            --bg: #f5f5f5;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
            --green: #198754;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        .header {
            background: linear-gradient(135deg, var(--red), var(--red-dark));
            color: white;
            padding: 24px 28px;
        }

        .main {
            max-width: 720px;
            margin: 28px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.04);
        }

        h1, h2 {
            margin-top: 0;
        }

        h2 {
            color: var(--red);
        }

        p {
            color: var(--muted);
            line-height: 1.6;
        }

        label {
            display: block;
            font-weight: 700;
            margin-top: 14px;
            margin-bottom: 7px;
        }

        input {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
        }

        button {
            width: 100%;
            background: var(--red);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 10px;
            cursor: pointer;
            margin-top: 18px;
            font-weight: 800;
        }

        .message {
            background: #d1e7dd;
            color: #0f5132;
            padding: 14px;
            border-radius: 12px;
            border-left: 5px solid var(--green);
            font-weight: 600;
            margin-bottom: 18px;
        }

        .error {
            background: #ffe8e8;
            color: #a40000;
            padding: 14px;
            border-radius: 12px;
            border-left: 5px solid var(--red);
            font-weight: 600;
            margin-bottom: 18px;
        }

        .policy {
            background: #f9fafb;
            border-left: 5px solid var(--red);
            padding: 14px;
            border-radius: 12px;
            color: #374151;
            line-height: 1.6;
            margin-bottom: 18px;
        }

        a {
            color: var(--red);
            font-weight: 700;
            text-decoration: none;
        }
    </style>
</head>

<body>

<header class="header">
    <h1>City Government of Taguig</h1>
    <p>Password Change Required</p>
</header>

<main class="main">
    <div class="card">
        <h2>Change Password</h2>

        <?php if ($mustChange): ?>
            <p>You are using a temporary password. Please create a new password before continuing.</p>
        <?php else: ?>
            <p>You may update your account password below.</p>
        <?php endif; ?>

        <div class="policy">
            Password must be at least 10 characters and include uppercase, lowercase, number, and special character.
        </div>

        <?php if ($message !== ''): ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?><br>
                <a href="dashboard.php">Continue to Dashboard</a>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <label for="current_password">Current / Temporary Password</label>
            <input type="password" id="current_password" name="current_password">

            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password">

            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password">

            <button type="submit">Change Password</button>
        </form>
    </div>
</main>

</body>
</html>