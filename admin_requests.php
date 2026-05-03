<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = '';
$error = '';

$currentUsername = $_SESSION['username'] ?? 'Unknown';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_request'])) {
    $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
    $status = trim($_POST['status'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');

    $allowedStatuses = [
        'Pending',
        'For Review',
        'Processing',
        'Ready for Pickup',
        'Released',
        'Rejected'
    ];

    if (!$request_id || !in_array($status, $allowedStatuses)) {
        $error = 'Invalid request update.';
    } else {
        $stmt = $pdo->prepare(
            "UPDATE document_requests
             SET status = :status, remarks = :remarks
             WHERE id = :id"
        );

        $stmt->execute([
            'status' => $status,
            'remarks' => $remarks,
            'id' => $request_id
        ]);

        logSecurityEvent($pdo, $currentUsername, "Updated citizen request ID: " . $request_id);
        $message = 'Request status updated successfully.';
    }
}

$stmt = $pdo->prepare(
    "SELECT id, request_ref, citizen_name, contact_number, email, document_type, purpose,
            preferred_release, status, remarks, created_at, updated_at
     FROM document_requests
     ORDER BY created_at DESC"
);
$stmt->execute();
$requests = $stmt->fetchAll();

$statuses = [
    'Pending',
    'For Review',
    'Processing',
    'Ready for Pickup',
    'Released',
    'Rejected'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Citizen Requests | Admin Portal</title>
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

        .card h2 {
            margin-top: 0;
            color: var(--red);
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
            min-width: 1200px;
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

        select,
        textarea {
            width: 100%;
            padding: 9px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
        }

        textarea {
            min-height: 70px;
            resize: vertical;
        }

        button {
            background: var(--red);
            color: white;
            border: none;
            padding: 9px 11px;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 8px;
            font-weight: 700;
        }

        button:hover {
            background: var(--red-dark);
        }

        .status {
            display: inline-block;
            background: var(--red);
            color: white;
            padding: 6px 9px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }
    </style>
</head>

<body>

<div class="gov-bar">
    Republic of the Philippines | City Government of Taguig
</div>

<header class="header">
    <div>
        <h1>Citizen Document Requests</h1>
        <p>Administrative request processing panel</p>
    </div>

    <a href="dashboard.php">Back to Dashboard</a>
</header>

<main class="main">

    <?php if ($message !== ''): ?>
        <div class="message"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>Submitted Citizen Requests</h2>

        <?php if (count($requests) > 0): ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Citizen</th>
                            <th>Contact</th>
                            <th>Document</th>
                            <th>Purpose</th>
                            <th>Release</th>
                            <th>Current Status</th>
                            <th>Date Submitted</th>
                            <th>Update</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($req['request_ref']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($req['citizen_name']); ?><br>
                                    <?php echo htmlspecialchars($req['email'] ?? ''); ?>
                                </td>
                                <td><?php echo htmlspecialchars($req['contact_number']); ?></td>
                                <td><?php echo htmlspecialchars($req['document_type']); ?></td>
                                <td><?php echo htmlspecialchars($req['purpose']); ?></td>
                                <td><?php echo htmlspecialchars($req['preferred_release']); ?></td>
                                <td>
                                    <span class="status"><?php echo htmlspecialchars($req['status']); ?></span><br>
                                    <?php echo htmlspecialchars($req['remarks'] ?? ''); ?>
                                </td>
                                <td><?php echo htmlspecialchars($req['created_at']); ?></td>
                                <td>
                                    <form method="POST">
                                        <input type="hidden" name="update_request" value="1">
                                        <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($req['id']); ?>">

                                        <select name="status">
                                            <?php foreach ($statuses as $status): ?>
                                                <option value="<?php echo htmlspecialchars($status); ?>"
                                                    <?php echo $req['status'] === $status ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($status); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <textarea name="remarks" placeholder="Remarks"><?php echo htmlspecialchars($req['remarks'] ?? ''); ?></textarea>

                                        <button type="submit">Update</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No citizen requests submitted yet.</p>
        <?php endif; ?>
    </div>

</main>

</body>
</html>