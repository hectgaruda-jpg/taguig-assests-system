<?php
require_once 'db.php';

$message = '';
$error = '';

$departments = [
    'ICT / Records Office',
    'Records Office',
    'City Civil Registry',
    'Barangay Affairs / EMBO',
    'Business Permits and Licensing Office',
    'City Health Office',
    'Public Safety Office',
    'Treasury Office',
    'Engineering Office'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $reason = trim($_POST['reason'] ?? '');

    if ($username === '' || $full_name === '' || $department === '' || $reason === '') {
        $error = "Please complete all fields.";
    } else {
        $check = $pdo->prepare(
            "SELECT id FROM users WHERE username = :username LIMIT 1"
        );
        $check->execute(['username' => $username]);
        $user = $check->fetch();

        if (!$user) {
            $error = "No employee account was found with that username.";
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO password_change_requests
                (username, full_name, department, reason, status)
                VALUES
                (:username, :full_name, :department, :reason, 'Pending')"
            );

            $stmt->execute([
                'username' => $username,
                'full_name' => $full_name,
                'department' => $department,
                'reason' => $reason
            ]);

            logSecurityEvent($pdo, $username, "Submitted password change request");

            $message = "Password change request submitted. Please wait for ICT/Admin verification.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Change Request | Taguig City Hall</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        :root {
            --red: #d91f26;
            --red-dark: #a9151b;
            --gold: #f2b705;
            --bg: #f5f5f5;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
            --green: #198754;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        .gov-bar {
            background: #111827;
            color: white;
            padding: 8px 28px;
            font-size: 13px;
        }

        .header {
            background: linear-gradient(135deg, var(--red), var(--red-dark));
            color: white;
            padding: 26px 28px;
        }

        .header-inner {
            max-width: 850px;
            margin: auto;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .header img {
            width: 76px;
            height: 76px;
            background: white;
            border-radius: 50%;
            padding: 6px;
        }

        .header h1 {
            margin: 0;
            font-size: 26px;
        }

        .header p {
            margin: 5px 0 0;
            color: rgba(255,255,255,0.9);
        }

        .main {
            max-width: 850px;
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

        h2 {
            color: var(--red);
            margin-top: 0;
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

        input, select, textarea {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            background: #fffafa;
            outline: none;
            font-family: inherit;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--red);
            box-shadow: 0 0 0 4px rgba(217,31,38,0.12);
            background: white;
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
            font-size: 15px;
        }

        button:hover {
            background: var(--red-dark);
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

        .notice {
            background: #fff8dd;
            border-left: 5px solid var(--gold);
            padding: 14px;
            border-radius: 10px;
            color: #594100;
            line-height: 1.5;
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

<div class="gov-bar">
    Republic of the Philippines | City Government of Taguig
</div>

<header class="header">
    <div class="header-inner">
        <img src="assets/taguig-seal.png" alt="City of Taguig Seal">
        <div>
            <h1>Password Change Request</h1>
            <p>For authorized City Hall personnel accounts</p>
        </div>
    </div>
</header>

<main class="main">
    <div class="card">
        <h2>Request Password Change</h2>

        <p>
            Use this form if you forgot your password or need your account password reset.
            ICT/Admin personnel will verify the request before approving it.
        </p>

        <div class="notice">
            For security, administrators cannot view your old password. They can only set a temporary password after verifying the request.
        </div>

        <?php if ($message !== ''): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" onsubmit="return validateForm();">
            <label for="username">Employee Username</label>
            <input type="text" id="username" name="username" placeholder="Example: records.santos.head">

            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" placeholder="Example: Maria Santos">

            <label for="department">Department</label>
            <select id="department" name="department">
                <option value="">Select department</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo htmlspecialchars($dept); ?>">
                        <?php echo htmlspecialchars($dept); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="reason">Reason for Password Change</label>
            <textarea id="reason" name="reason" placeholder="Explain why the password reset is needed."></textarea>

            <button type="submit">Submit Password Change Request</button>
        </form>

        <p style="margin-top:18px;">
            <a href="login.php">Back to employee login</a>
        </p>
    </div>
</main>

<script>
function validateForm() {
    const username = document.getElementById('username').value.trim();
    const fullName = document.getElementById('full_name').value.trim();
    const department = document.getElementById('department').value;
    const reason = document.getElementById('reason').value.trim();

    if (username === '' || fullName === '' || department === '' || reason === '') {
        alert('Please complete all fields.');
        return false;
    }

    return true;
}
</script>

</body>
</html>