<?php
session_start();
require_once 'db.php';
require_once 'password_policy.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$currentUsername = $_SESSION['username'] ?? 'Unknown';
$currentRole = $_SESSION['role'] ?? 'Staff';
$currentDepartment = $_SESSION['department'] ?? '';

$isAuthorizedAdmin = stripos($currentRole, 'admin') !== false || stripos($currentDepartment, 'ICT') !== false;

if (!$isAuthorizedAdmin) {
    die("Access denied. Only ICT/Admin personnel can manage password requests.");
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_request'])) {
    $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
    $username = trim($_POST['username'] ?? '');
    $decision = trim($_POST['decision'] ?? '');
    $temporary_password = $_POST['temporary_password'] ?? '';
    $admin_remarks = trim($_POST['admin_remarks'] ?? '');

    if (!$request_id || $username === '' || $decision === '') {
        $error = "Invalid request processing.";
    } elseif ($decision === 'Approved') {
        $policyErrors = validatePasswordPolicy($temporary_password, $username);

        if (!empty($policyErrors)) {
            $error = implode("<br>", $policyErrors);
        } else {
            $hashedPassword = password_hash($temporary_password, PASSWORD_DEFAULT);

            $pdo->beginTransaction();

           $updateUser = $pdo->prepare(
    "UPDATE users
     SET password = :password,
         must_change_password = 1,
         password_changed_at = NOW(),
         account_status = 'Active',
         failed_login_count = 0,
         locked_until = NULL,
         last_failed_login = NULL
     WHERE username = :username"
);

            $updateUser->execute([
                'password' => $hashedPassword,
                'username' => $username
            ]);

            $updateRequest = $pdo->prepare(
                "UPDATE password_change_requests
                 SET status = 'Approved',
                     admin_remarks = :admin_remarks,
                     processed_by = :processed_by,
                     processed_at = NOW()
                 WHERE id = :id"
            );

            $updateRequest->execute([
                'admin_remarks' => $admin_remarks,
                'processed_by' => $currentUsername,
                'id' => $request_id
            ]);

            $pdo->commit();

            logSecurityEvent($pdo, $currentUsername, "Approved password reset and unlocked account for " . $username);

            $message = "Password reset approved. Temporary password has been set.";
        }
    } elseif ($decision === 'Rejected') {
        $stmt = $pdo->prepare(
            "UPDATE password_change_requests
             SET status = 'Rejected',
                 admin_remarks = :admin_remarks,
                 processed_by = :processed_by,
                 processed_at = NOW()
             WHERE id = :id"
        );

        $stmt->execute([
            'admin_remarks' => $admin_remarks,
            'processed_by' => $currentUsername,
            'id' => $request_id
        ]);

        logSecurityEvent($pdo, $currentUsername, "Rejected password reset request for " . $username);

        $message = "Password request rejected.";
    } else {
        $error = "Invalid decision.";
    }
}

$stmt = $pdo->prepare(
    "SELECT id, username, full_name, department, reason, status, admin_remarks, processed_by, requested_at, processed_at
     FROM password_change_requests
     ORDER BY requested_at DESC"
);
$stmt->execute();
$requests = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Requests | ICT/Admin</title>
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
            --orange: #f59e0b;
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
            padding: 22px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
        }

        .header p {
            margin: 4px 0 0;
            color: rgba(255,255,255,0.9);
        }

        .header a {
            background: white;
            color: var(--red);
            padding: 9px 13px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
        }

        .main {
            padding: 28px;
        }

        .card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.04);
            margin-bottom: 20px;
        }

        h2 {
            margin-top: 0;
            color: var(--red);
        }

        p {
            color: var(--muted);
            line-height: 1.6;
        }

        .message {
            background: #d1e7dd;
            color: #0f5132;
            padding: 13px 15px;
            border-radius: 12px;
            border-left: 5px solid var(--green);
            font-weight: 600;
            margin-bottom: 18px;
        }

        .error {
            background: #ffe8e8;
            color: #a40000;
            padding: 13px 15px;
            border-radius: 12px;
            border-left: 5px solid var(--red);
            font-weight: 600;
            margin-bottom: 18px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1250px;
        }

        th {
            background: #fff3f3;
            color: #7a1e22;
            font-size: 13px;
            text-transform: uppercase;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            vertical-align: top;
            font-size: 14px;
        }

        input, select, textarea {
            width: 100%;
            padding: 9px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
            margin-bottom: 8px;
        }

        textarea {
            min-height: 65px;
            resize: vertical;
        }

        button {
            background: var(--red);
            color: white;
            border: none;
            padding: 9px 11px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
        }

        button:hover {
            background: var(--red-dark);
        }

        .status {
            display: inline-block;
            color: white;
            padding: 6px 9px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            background: var(--orange);
        }

        .approved {
            background: var(--green);
        }

        .rejected {
            background: var(--red);
        }

        .policy-box {
            background: #f9fafb;
            border-left: 5px solid var(--red);
            padding: 14px;
            border-radius: 12px;
            margin-bottom: 18px;
            color: #374151;
            line-height: 1.6;
        }
    </style>
</head>

<body>

<div class="gov-bar">
    Republic of the Philippines | City Government of Taguig
</div>

<header class="header">
    <div>
        <h1>Password Change Requests</h1>
        <p>ICT/Admin verification panel</p>
    </div>

    <a href="dashboard.php">Back to Dashboard</a>
</header>

<main class="main">

    <?php if ($message !== ''): ?>
        <div class="message"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>Password Reset Policy</h2>

        <div class="policy-box">
            Temporary passwords must be at least 10 characters long and contain uppercase letters, lowercase letters, numbers, and special characters.
            After approval, the user must change the temporary password after login.
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Department</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Requested At</th>
                        <th>Admin Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($requests as $req): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($req['username']); ?></td>
                            <td><?php echo htmlspecialchars($req['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($req['department']); ?></td>
                            <td><?php echo htmlspecialchars($req['reason']); ?></td>
                            <td>
                                <?php
                                    $class = '';
                                    if ($req['status'] === 'Approved') {
                                        $class = 'approved';
                                    } elseif ($req['status'] === 'Rejected') {
                                        $class = 'rejected';
                                    }
                                ?>
                                <span class="status <?php echo $class; ?>">
                                    <?php echo htmlspecialchars($req['status']); ?>
                                </span>
                                <br>
                                <?php echo htmlspecialchars($req['admin_remarks'] ?? ''); ?>
                            </td>
                            <td><?php echo htmlspecialchars($req['requested_at']); ?></td>
                            <td>
                                <?php if ($req['status'] === 'Pending'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="process_request" value="1">
                                        <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($req['id']); ?>">
                                        <input type="hidden" name="username" value="<?php echo htmlspecialchars($req['username']); ?>">

                                        <select name="decision">
                                            <option value="">Select decision</option>
                                            <option value="Approved">Approve</option>
                                            <option value="Rejected">Reject</option>
                                        </select>

                                        <input type="text" name="temporary_password" placeholder="Temporary password if approved">

                                        <textarea name="admin_remarks" placeholder="Remarks / verification notes"></textarea>

                                        <button type="submit">Process Request</button>
                                    </form>
                                <?php else: ?>
                                    Processed by: <?php echo htmlspecialchars($req['processed_by'] ?? ''); ?><br>
                                    <?php echo htmlspecialchars($req['processed_at'] ?? ''); ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>
    </div>

</main>

</body>
</html>