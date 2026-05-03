<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$currentUsername = $_SESSION['username'] ?? 'Unknown';
$currentFullName = $_SESSION['full_name'] ?? $currentUsername;
$currentRole = $_SESSION['role'] ?? 'Staff';
$currentDepartment = $_SESSION['department'] ?? 'Records Office';

$isAdmin = stripos($currentRole, 'admin') !== false;
$isIT = stripos($currentDepartment, 'ICT') !== false || $isAdmin;
$isRecords = stripos($currentDepartment, 'Records') !== false || stripos($currentDepartment, 'Registry') !== false || stripos($currentDepartment, 'Civil Registry') !== false;
$isBarangay = stripos($currentDepartment, 'Barangay') !== false || stripos($currentDepartment, 'EMBO') !== false;

$message = '';
$error = '';

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

$seenStmt = $pdo->prepare(
    "UPDATE active_sessions
     SET last_seen = CURRENT_TIMESTAMP
     WHERE username = :username
     AND status = 'Active'"
);
$seenStmt->execute(['username' => $currentUsername]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_request_status'])) {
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
        $error = "Invalid request update.";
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

        logSecurityEvent($pdo, $currentUsername, "Updated document request ID: " . $request_id . " to " . $status);
        $message = "Request status updated successfully.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_barangay_report'])) {
    $barangay_name = trim($_POST['barangay_name'] ?? '');
    $report_type = trim($_POST['report_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = trim($_POST['report_status'] ?? 'Pending');

    if ($barangay_name === '' || $report_type === '' || $description === '') {
        $error = "Please complete all barangay report fields.";
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO barangay_reports (barangay_name, report_type, description, status, submitted_by)
             VALUES (:barangay_name, :report_type, :description, :status, :submitted_by)"
        );

        $stmt->execute([
            'barangay_name' => $barangay_name,
            'report_type' => $report_type,
            'description' => $description,
            'status' => $status,
            'submitted_by' => $currentUsername
        ]);

        logSecurityEvent($pdo, $currentUsername, "Added barangay report for " . $barangay_name);
        $message = "Barangay report added successfully.";
    }
}

$activeSessionsStmt = $pdo->prepare(
    "SELECT username, role, department, ip_address, login_time, last_seen, status
     FROM active_sessions
     ORDER BY last_seen DESC
     LIMIT 15"
);
$activeSessionsStmt->execute();
$activeSessions = $activeSessionsStmt->fetchAll();

$failedLoginStmt = $pdo->prepare(
    "SELECT username, action, ip_address, created_at
     FROM security_logs
     WHERE action LIKE '%Failed login%'
     ORDER BY created_at DESC
     LIMIT 10"
);
$failedLoginStmt->execute();
$failedLogins = $failedLoginStmt->fetchAll();

$securityStmt = $pdo->prepare(
    "SELECT username, action, ip_address, created_at
     FROM security_logs
     ORDER BY created_at DESC
     LIMIT 15"
);
$securityStmt->execute();
$securityLogs = $securityStmt->fetchAll();

$requestsStmt = $pdo->prepare(
    "SELECT id, request_ref, citizen_name, contact_number, document_type, purpose, preferred_release, status, remarks, created_at
     FROM document_requests
     ORDER BY created_at DESC
     LIMIT 20"
);
$requestsStmt->execute();
$documentRequests = $requestsStmt->fetchAll();

$pendingStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total
     FROM document_requests
     WHERE status IN ('Pending', 'For Review', 'Processing')"
);
$pendingStmt->execute();
$pendingRequests = $pendingStmt->fetch()['total'] ?? 0;

$releasedStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total
     FROM document_requests
     WHERE status = 'Released'"
);
$releasedStmt->execute();
$releasedRequests = $releasedStmt->fetch()['total'] ?? 0;

$documentsStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total
     FROM citizen_documents"
);
$documentsStmt->execute();
$totalDocuments = $documentsStmt->fetch()['total'] ?? 0;

$todayDocsStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total
     FROM citizen_documents
     WHERE DATE(uploaded_at) = CURDATE()"
);
$todayDocsStmt->execute();
$todayDocuments = $todayDocsStmt->fetch()['total'] ?? 0;

$downloadLogsStmt = $pdo->prepare(
    "SELECT username, action, ip_address, created_at
     FROM security_logs
     WHERE action LIKE '%Downloaded document%'
     ORDER BY created_at DESC
     LIMIT 10"
);
$downloadLogsStmt->execute();
$downloadLogs = $downloadLogsStmt->fetchAll();

$barangayReportsStmt = $pdo->prepare(
    "SELECT id, barangay_name, report_type, description, status, submitted_by, created_at
     FROM barangay_reports
     ORDER BY created_at DESC
     LIMIT 20"
);
$barangayReportsStmt->execute();
$barangayReports = $barangayReportsStmt->fetchAll();

$barangayAssetsStmt = $pdo->prepare(
    "SELECT asset_name, barangay_name, asset_type, status, assigned_to, created_at
     FROM barangay_assets
     ORDER BY created_at DESC
     LIMIT 20"
);
$barangayAssetsStmt->execute();
$barangayAssets = $barangayAssetsStmt->fetchAll();

$closedReportsStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total
     FROM barangay_reports
     WHERE status = 'Closed'"
);
$closedReportsStmt->execute();
$closedReports = $closedReportsStmt->fetch()['total'] ?? 0;

$pendingReportsStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total
     FROM barangay_reports
     WHERE status != 'Closed'"
);
$pendingReportsStmt->execute();
$pendingReports = $pendingReportsStmt->fetch()['total'] ?? 0;

$userStmt = $pdo->prepare(
    "SELECT id, full_name, username, role, department, created_at
     FROM users
     ORDER BY department ASC, role ASC, username ASC"
);
$userStmt->execute();
$users = $userStmt->fetchAll();

$totalUsers = count($users);

$dbStatus = "Connected";
$diskFree = disk_free_space("D:/");
$diskTotal = disk_total_space("D:/");

$diskFreeGB = $diskFree ? round($diskFree / 1024 / 1024 / 1024, 2) : 0;
$diskTotalGB = $diskTotal ? round($diskTotal / 1024 / 1024 / 1024, 2) : 0;

$allowedStatuses = [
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
    <title>Dashboard | Taguig City Hall Records Portal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        :root {
            --red: #d91f26;
            --red-dark: #a9151b;
            --red-soft: #fff3f3;
            --gold: #f2b705;
            --blue: #17499e;
            --bg: #f5f5f5;
            --card: #ffffff;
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

        .city-header {
            background: linear-gradient(135deg, var(--red), var(--red-dark));
            color: white;
            padding: 22px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .city-brand {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .city-brand img {
            width: 72px;
            height: 72px;
            background: white;
            border-radius: 50%;
            padding: 6px;
        }

        .city-brand h1 {
            margin: 0;
            font-size: 24px;
        }

        .city-brand p {
            margin: 4px 0 0;
            color: rgba(255,255,255,0.9);
            font-size: 14px;
        }

        .account-box {
            text-align: right;
            font-size: 14px;
        }

        .account-box strong {
            display: block;
            font-size: 15px;
        }

        .role-pill {
            display: inline-block;
            background: rgba(255,255,255,0.18);
            padding: 5px 9px;
            border-radius: 999px;
            margin-top: 5px;
            font-size: 12px;
        }

        .logout-btn {
            display: inline-block;
            margin-top: 8px;
            background: white;
            color: var(--red);
            padding: 8px 13px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
        }

        .layout {
            display: grid;
            grid-template-columns: 270px 1fr;
            min-height: calc(100vh - 128px);
        }

        .sidebar {
            background: white;
            border-right: 1px solid var(--border);
            padding: 22px;
        }

        .sidebar-link {
            width: 100%;
            display: block;
            text-align: left;
            background: transparent;
            color: var(--text);
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 8px;
            font-weight: 600;
            border: 1px solid transparent;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
        }

        .sidebar-link:hover {
            color: var(--red);
            background: var(--red-soft);
            border-color: #ffd6d6;
        }

        .sidebar-title {
            font-size: 13px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 12px;
            font-weight: 700;
        }

        .tab-link {
            width: 100%;
            display: block;
            text-align: left;
            background: transparent;
            color: var(--text);
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 8px;
            font-weight: 600;
            border: 1px solid transparent;
            cursor: pointer;
            font-size: 14px;
        }

        .tab-link:hover,
        .tab-link.active {
            color: var(--red);
            background: var(--red-soft);
            border-color: #ffd6d6;
        }

        .main {
            padding: 28px;
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
        }

        .page-title {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 22px;
            margin-bottom: 22px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.04);
        }

        .breadcrumb {
            color: var(--muted);
            font-size: 13px;
            margin-bottom: 8px;
        }

        .page-title h2 {
            margin: 0;
            font-size: 26px;
            color: var(--red);
        }

        .page-title p {
            margin: 8px 0 0;
            color: var(--muted);
            line-height: 1.5;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 22px;
        }

        .stat-card {
            background: white;
            border: 1px solid var(--border);
            border-top: 5px solid var(--red);
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.04);
        }

        .stat-card p {
            margin: 0 0 8px;
            color: var(--muted);
            font-weight: 600;
        }

        .stat-number {
            color: var(--red);
            font-size: 32px;
            font-weight: 800;
        }

        .card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 22px;
            margin-bottom: 20px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.04);
        }

        .card h3 {
            margin: 0 0 8px;
            color: var(--red);
            font-size: 20px;
        }

        .card-desc {
            margin: 0 0 18px;
            color: var(--muted);
            line-height: 1.5;
        }

        .two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        label {
            display: block;
            margin-top: 14px;
            margin-bottom: 7px;
            font-weight: 700;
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
            min-height: 90px;
            resize: vertical;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: var(--red);
            box-shadow: 0 0 0 4px rgba(217,31,38,0.12);
            background: white;
        }

        .primary-btn {
            background: var(--red);
            color: white;
            border: none;
            padding: 11px 14px;
            border-radius: 10px;
            cursor: pointer;
            margin-top: 12px;
            font-weight: 800;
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

        .alert-box {
            background: #fff8dd;
            border-left: 5px solid var(--gold);
            padding: 14px;
            border-radius: 12px;
            margin-bottom: 14px;
            color: #594100;
            line-height: 1.5;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
        }

        th {
            background: #fff3f3;
            color: #7a1e22;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            vertical-align: top;
            font-size: 14px;
        }

        tr:hover td {
            background: #fffafa;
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

        .status-green {
            background: var(--green);
        }

        .status-orange {
            background: var(--orange);
        }

        .footer-note {
            text-align: center;
            color: var(--muted);
            font-size: 13px;
            padding: 16px;
        }

        @media (max-width: 1100px) {
            .layout {
                grid-template-columns: 1fr;
            }

            .stats,
            .two-col,
            .form-grid {
                grid-template-columns: 1fr;
            }

            .city-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 14px;
            }

            .account-box {
                text-align: left;
            }
        }
    </style>
</head>

<body>

<div class="gov-bar">
    Republic of the Philippines | City Government of Taguig
</div>

<header class="city-header">
    <div class="city-brand">
        <img src="assets/taguig-seal.png" alt="City of Taguig Seal">
        <div>
            <h1>City Government of Taguig</h1>
            <p>Citizen Document Records Management Portal</p>
        </div>
    </div>

    <div class="account-box">
        Logged in as
        <strong><?php echo htmlspecialchars($currentFullName); ?></strong>
        <span><?php echo htmlspecialchars($currentDepartment); ?></span><br>
        <span class="role-pill"><?php echo htmlspecialchars($currentRole); ?></span><br>
        <a class="logout-btn" href="logout.php">Logout</a>
    </div>
</header>

<div class="layout">

    <aside class="sidebar">
        <div class="sidebar-title">Main Menu</div>

        <button class="tab-link active" type="button" data-tab="overview">Overview</button>

        <?php if ($isIT): ?>
            <button class="tab-link" type="button" data-tab="it">IT & System Admin</button>
            
            <a class="tab-link" href="admin_password_requests.php">Password Requests</a>
            
            <button class="tab-link" type="button" data-tab="users">User Management</button>
        <?php endif; ?>

        <?php if ($isRecords || $isAdmin): ?>
            <button class="tab-link" type="button" data-tab="records">Records Management</button>
            <button class="tab-link" type="button" data-tab="requests">Citizen Requests</button>
        <?php endif; ?>

        <?php if ($isBarangay || $isAdmin): ?>
            <button class="tab-link" type="button" data-tab="barangay">Barangay / EMBO Ops</button>
        <?php endif; ?>

        <button class="tab-link" type="button" data-tab="activity">My Activity Log</button>
    </aside>

    <main class="main">

        <?php if ($message !== ''): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <section class="tab-pane active" id="tab-overview">
            <div class="page-title">
                <div class="breadcrumb">Home / Dashboard</div>
                <h2>Office Dashboard</h2>
                <p>
                    This dashboard displays tools and activity logs based on the logged-in user's role and assigned department.
                </p>
            </div>

            <div class="stats">
                <div class="stat-card">
                    <p>Document Records</p>
                    <div class="stat-number"><?php echo $totalDocuments; ?></div>
                </div>

                <div class="stat-card">
                    <p>Uploaded Today</p>
                    <div class="stat-number"><?php echo $todayDocuments; ?></div>
                </div>

                <div class="stat-card">
                    <p>Pending Requests</p>
                    <div class="stat-number"><?php echo $pendingRequests; ?></div>
                </div>

                <div class="stat-card">
                    <p>Released Requests</p>
                    <div class="stat-number"><?php echo $releasedRequests; ?></div>
                </div>
            </div>

            <div class="card">
                <h3>Your Assigned Office</h3>
                <p class="card-desc">
                    Your available dashboard tools are based on this account assignment.
                </p>

                <div class="alert-box">
                    <strong>Name:</strong> <?php echo htmlspecialchars($currentFullName); ?><br>
                    <strong>Username:</strong> <?php echo htmlspecialchars($currentUsername); ?><br>
                    <strong>Role:</strong> <?php echo htmlspecialchars($currentRole); ?><br>
                    <strong>Department:</strong> <?php echo htmlspecialchars($currentDepartment); ?>
                </div>
            </div>
        </section>

        <?php if ($isIT): ?>
        <section class="tab-pane" id="tab-it">
            <div class="page-title">
                <div class="breadcrumb">Home / IT & System Administration</div>
                <h2>IT & System Administrator Dashboard</h2>
                <p>
                    Monitor system activity, failed login attempts, active sessions, and server status.
                </p>
            </div>

            <div class="stats">
                <div class="stat-card">
                    <p>Registered Users</p>
                    <div class="stat-number"><?php echo $totalUsers; ?></div>
                </div>

                <div class="stat-card">
                    <p>Failed Login Alerts</p>
                    <div class="stat-number"><?php echo count($failedLogins); ?></div>
                </div>

                <div class="stat-card">
                    <p>Database Status</p>
                    <div class="stat-number" style="font-size:24px;"><?php echo $dbStatus; ?></div>
                </div>

                <div class="stat-card">
                    <p>Free Disk Space</p>
                    <div class="stat-number" style="font-size:24px;"><?php echo $diskFreeGB; ?> GB</div>
                </div>
            </div>

            <div class="two-col">
                <div class="card">
                    <h3>Active Security Logs</h3>
                    <p class="card-desc">Recent user activity with IP address and timestamp.</p>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>IP Address</th>
                                    <th>Date/Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($securityLogs as $log): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($log['username']); ?></td>
                                        <td><?php echo htmlspecialchars($log['action']); ?></td>
                                        <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                        <td><?php echo htmlspecialchars($log['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <h3>Failed Login Monitor</h3>
                    <p class="card-desc">Use this during defense to show brute-force attempt visibility.</p>

                    <?php if (count($failedLogins) >= 3): ?>
                        <div class="error">Possible brute-force activity detected. Multiple failed login attempts found.</div>
                    <?php else: ?>
                        <div class="message">No serious brute-force pattern detected.</div>
                    <?php endif; ?>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>User Attempted</th>
                                    <th>IP Address</th>
                                    <th>Date/Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($failedLogins as $log): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($log['username']); ?></td>
                                        <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                        <td><?php echo htmlspecialchars($log['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Active Sessions</h3>
                <p class="card-desc">Users recently logged in to the portal.</p>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Department</th>
                                <th>IP Address</th>
                                <th>Login Time</th>
                                <th>Last Seen</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeSessions as $session): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($session['username']); ?></td>
                                    <td><?php echo htmlspecialchars($session['role']); ?></td>
                                    <td><?php echo htmlspecialchars($session['department']); ?></td>
                                    <td><?php echo htmlspecialchars($session['ip_address']); ?></td>
                                    <td><?php echo htmlspecialchars($session['login_time']); ?></td>
                                    <td><?php echo htmlspecialchars($session['last_seen']); ?></td>
                                    <td><span class="status"><?php echo htmlspecialchars($session['status']); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="tab-pane" id="tab-users">
            <div class="page-title">
                <div class="breadcrumb">Home / IT & System Administration / User Management</div>
                <h2>User Management</h2>
                <p>
                    Review City Hall employee accounts and their assigned roles and departments.
                </p>
            </div>

            <div class="card">
                <h3>City Hall User Accounts</h3>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Full Name</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Department</th>
                                <th>Created At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['full_name'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['role']); ?></td>
                                    <td><?php echo htmlspecialchars($user['department']); ?></td>
                                    <td><?php echo htmlspecialchars($user['created_at'] ?? ''); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <p class="card-desc" style="margin-top:16px;">
                    For your defense, explain that this section can be expanded to add, edit, or revoke employee access.
                </p>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($isRecords || $isAdmin): ?>
        <section class="tab-pane" id="tab-records">
            <div class="page-title">
                <div class="breadcrumb">Home / Records Management</div>
                <h2>Records Management Dashboard</h2>
                <p>
                    Monitor document flow, citizen requests, uploaded files, and records activity.
                </p>
            </div>

            <div class="stats">
                <div class="stat-card">
                    <p>Pending Approval</p>
                    <div class="stat-number"><?php echo $pendingRequests; ?></div>
                </div>

                <div class="stat-card">
                    <p>Released Documents</p>
                    <div class="stat-number"><?php echo $releasedRequests; ?></div>
                </div>

                <div class="stat-card">
                    <p>Digitized Records</p>
                    <div class="stat-number"><?php echo $totalDocuments; ?></div>
                </div>

                <div class="stat-card">
                    <p>Uploaded Today</p>
                    <div class="stat-number"><?php echo $todayDocuments; ?></div>
                </div>
            </div>

            <div class="two-col">
                <div class="card">
                    <h3>Document Queue</h3>
                    <p class="card-desc">Citizen requests waiting for review, processing, or release.</p>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Citizen</th>
                                    <th>Document</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($documentRequests as $req): ?>
                                    <?php if ($req['status'] !== 'Released'): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($req['request_ref']); ?></td>
                                            <td><?php echo htmlspecialchars($req['citizen_name']); ?></td>
                                            <td><?php echo htmlspecialchars($req['document_type']); ?></td>
                                            <td><span class="status status-orange"><?php echo htmlspecialchars($req['status']); ?></span></td>
                                            <td><?php echo htmlspecialchars($req['created_at']); ?></td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <h3>Request Download Logs</h3>
                    <p class="card-desc">Shows who downloaded documents and when.</p>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>IP Address</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($downloadLogs as $log): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($log['username']); ?></td>
                                        <td><?php echo htmlspecialchars($log['action']); ?></td>
                                        <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                        <td><?php echo htmlspecialchars($log['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Retention and Archiving Status</h3>
                <p class="card-desc">
                    Demo indicator for records that may need archiving or review.
                </p>

                <div class="alert-box">
                    <?php if ($totalDocuments >= 10): ?>
                        Several records are already stored in the protected document repository. Archive review is recommended.
                    <?php else: ?>
                        Current document volume is still within normal demo threshold. No archive action required.
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="tab-pane" id="tab-requests">
            <div class="page-title">
                <div class="breadcrumb">Home / Records Management / Citizen Requests</div>
                <h2>Citizen Document Requests</h2>
                <p>
                    Process document requests submitted through the public citizen request portal.
                </p>
            </div>

            <div class="card">
                <h3>Request Processing</h3>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Citizen</th>
                                <th>Contact</th>
                                <th>Document</th>
                                <th>Purpose</th>
                                <th>Status Update</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documentRequests as $req): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($req['request_ref']); ?></td>
                                    <td><?php echo htmlspecialchars($req['citizen_name']); ?></td>
                                    <td><?php echo htmlspecialchars($req['contact_number']); ?></td>
                                    <td><?php echo htmlspecialchars($req['document_type']); ?></td>
                                    <td><?php echo htmlspecialchars($req['purpose']); ?></td>
                                    <td>
                                        <form method="POST">
                                            <input type="hidden" name="update_request_status" value="1">
                                            <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($req['id']); ?>">

                                            <select name="status">
                                                <?php foreach ($allowedStatuses as $status): ?>
                                                    <option value="<?php echo htmlspecialchars($status); ?>" <?php echo $req['status'] === $status ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($status); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <textarea name="remarks" placeholder="Remarks"><?php echo htmlspecialchars($req['remarks'] ?? ''); ?></textarea>

                                            <button class="primary-btn" type="submit">Update Request</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($isBarangay || $isAdmin): ?>
        <section class="tab-pane" id="tab-barangay">
            <div class="page-title">
                <div class="breadcrumb">Home / Barangay Operations / EMBO</div>
                <h2>Barangay Operations Dashboard</h2>
                <p>
                    Monitor localized EMBO reports, barangay assets, and public safety concerns.
                </p>
            </div>

            <div class="stats">
                <div class="stat-card">
                    <p>Pending Reports</p>
                    <div class="stat-number"><?php echo $pendingReports; ?></div>
                </div>

                <div class="stat-card">
                    <p>Closed Reports</p>
                    <div class="stat-number"><?php echo $closedReports; ?></div>
                </div>

                <div class="stat-card">
                    <p>Tracked Assets</p>
                    <div class="stat-number"><?php echo count($barangayAssets); ?></div>
                </div>

                <div class="stat-card">
                    <p>Resolution Rate</p>
                    <div class="stat-number">
                        <?php
                            $totalReports = $closedReports + $pendingReports;
                            echo $totalReports > 0 ? round(($closedReports / $totalReports) * 100) . '%' : '0%';
                        ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Add Barangay Report</h3>

                <form method="POST">
                    <input type="hidden" name="add_barangay_report" value="1">

                    <div class="form-grid">
                        <div>
                            <label>Barangay</label>
                            <select name="barangay_name">
                                <option value="">Select barangay</option>
                                <option value="Comembo">Comembo</option>
                                <option value="East Rembo">East Rembo</option>
                                <option value="West Rembo">West Rembo</option>
                                <option value="Pembo">Pembo</option>
                                <option value="Rizal">Rizal</option>
                                <option value="Pitogo">Pitogo</option>
                                <option value="Post Proper Northside">Post Proper Northside</option>
                                <option value="Post Proper Southside">Post Proper Southside</option>
                            </select>
                        </div>

                        <div>
                            <label>Report Type</label>
                            <select name="report_type">
                                <option value="">Select report type</option>
                                <option value="Public Safety Report">Public Safety Report</option>
                                <option value="Infrastructure Issue">Infrastructure Issue</option>
                                <option value="Sidewalk Obstruction">Sidewalk Obstruction</option>
                                <option value="Road Concern">Road Concern</option>
                                <option value="Other Local Report">Other Local Report</option>
                            </select>
                        </div>
                    </div>

                    <label>Description</label>
                    <textarea name="description" placeholder="Describe the barangay concern or incident"></textarea>

                    <label>Status</label>
                    <select name="report_status">
                        <option value="Pending">Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Closed">Closed</option>
                    </select>

                    <button class="primary-btn" type="submit">Save Barangay Report</button>
                </form>
            </div>

            <div class="two-col">
                <div class="card">
                    <h3>Incident List by Barangay</h3>
                    <p class="card-desc">This serves as your simple incident heatmap/list for the demo.</p>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Barangay</th>
                                    <th>Report Type</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($barangayReports as $report): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($report['barangay_name']); ?></td>
                                        <td><?php echo htmlspecialchars($report['report_type']); ?></td>
                                        <td><?php echo htmlspecialchars($report['description']); ?></td>
                                        <td>
                                            <span class="status <?php echo $report['status'] === 'Closed' ? 'status-green' : 'status-orange'; ?>">
                                                <?php echo htmlspecialchars($report['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($report['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <h3>Barangay Asset Inventory</h3>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Asset</th>
                                    <th>Barangay</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Assigned To</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($barangayAssets as $asset): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($asset['asset_name']); ?></td>
                                        <td><?php echo htmlspecialchars($asset['barangay_name']); ?></td>
                                        <td><?php echo htmlspecialchars($asset['asset_type']); ?></td>
                                        <td><?php echo htmlspecialchars($asset['status']); ?></td>
                                        <td><?php echo htmlspecialchars($asset['assigned_to']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <section class="tab-pane" id="tab-activity">
            <div class="page-title">
                <div class="breadcrumb">Home / My Activity Log</div>
                <h2>My Activity Log</h2>
                <p>
                    This section shows portal activity associated with your account.
                </p>
            </div>

            <div class="card">
                <h3>Personal Activity History</h3>

                <?php
            $myLogsStmt = $pdo->prepare(
                "SELECT username, action, created_at
                FROM security_logs
                WHERE username = :username
                AND action NOT LIKE '%Failed login%'
                ORDER BY created_at DESC
                LIMIT 20"
                );
                $myLogsStmt->execute(['username' => $currentUsername]);
                $myLogs = $myLogsStmt->fetchAll();
                ?>

                <div class="table-wrap">
                    <table>
                        <thead>
    <tr>
        <th>User</th>
        <th>Activity</th>
        <th>Date/Time</th>
    </tr>
</thead>
<tbody>
    <?php foreach ($myLogs as $log): ?>
        <tr>
            <td><?php echo htmlspecialchars($log['username']); ?></td>
            <td><?php echo htmlspecialchars($log['action']); ?></td>
            <td><?php echo htmlspecialchars($log['created_at']); ?></td>
        </tr>
    <?php endforeach; ?>
</tbody>
                    </table>
                </div>
            </div>
        </section>

        <div class="footer-note">
            City Government of Taguig | Citizen Document Records Management Portal
        </div>

    </main>
</div>

<script>
function openTab(tabName) {
    const panes = document.querySelectorAll('.tab-pane');
    const links = document.querySelectorAll('.tab-link');

    panes.forEach(function(pane) {
        pane.classList.remove('active');
    });

    links.forEach(function(link) {
        link.classList.remove('active');
    });

    const selectedPane = document.getElementById('tab-' + tabName);
    const selectedLink = document.querySelector('.tab-link[data-tab="' + tabName + '"]');

    if (selectedPane) {
        selectedPane.classList.add('active');
    }

    if (selectedLink) {
        selectedLink.classList.add('active');
    }
}

document.querySelectorAll('button.tab-link').forEach(function(button) {
    button.addEventListener('click', function() {
        openTab(this.dataset.tab);
    });
});
</script>

</body>
</html>