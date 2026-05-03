<?php
require_once 'db.php';

$error = '';
$request = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_ref = trim($_POST['request_ref'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');

    if ($request_ref === '' || $contact_number === '') {
        $error = 'Please enter your reference number and contact number.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT request_ref, citizen_name, document_type, preferred_release, status, remarks, created_at, updated_at
             FROM document_requests
             WHERE request_ref = :request_ref
             AND contact_number = :contact_number
             LIMIT 1"
        );

        $stmt->execute([
            'request_ref' => $request_ref,
            'contact_number' => $contact_number
        ]);

        $request = $stmt->fetch();

        if (!$request) {
            $error = 'No matching request found.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Check Request Status | City Government of Taguig</title>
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
            max-width: 900px;
            margin: auto;
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .header img {
            width: 74px;
            height: 74px;
            background: white;
            border-radius: 50%;
            padding: 6px;
        }

        .header h1 {
            margin: 0;
            font-size: 27px;
        }

        .header p {
            margin: 5px 0 0;
            color: rgba(255,255,255,0.9);
        }

        .main {
            max-width: 900px;
            margin: 28px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.04);
            margin-bottom: 20px;
        }

        h2, h3 {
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

        input {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            background: #fffafa;
            outline: none;
        }

        input:focus {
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

        .error {
            background: #ffe8e8;
            color: #a40000;
            padding: 14px;
            border-radius: 12px;
            border-left: 5px solid var(--red);
            font-weight: 600;
            margin-bottom: 18px;
        }

        .status-box {
            border-left: 5px solid var(--gold);
            background: #fff8dd;
            padding: 16px;
            border-radius: 12px;
            line-height: 1.8;
        }

        .status {
            display: inline-block;
            background: var(--red);
            color: white;
            padding: 6px 10px;
            border-radius: 999px;
            font-weight: 700;
        }

        a {
            color: var(--red);
            font-weight: 700;
            text-decoration: none;
        }

        @media (max-width: 700px) {
            .header-inner {
                flex-direction: column;
                text-align: center;
            }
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
            <h1>Check Request Status</h1>
            <p>Citizen Document Request Portal</p>
        </div>
    </div>
</header>

<main class="main">

    <div class="card">
        <h2>Track Your Request</h2>
        <p>
            Enter your reference number and contact number to check the current status of your request.
        </p>

        <?php if ($error !== ''): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <label for="request_ref">Reference Number</label>
            <input type="text" id="request_ref" name="request_ref" placeholder="Example: TAG-20260428-ABC12345">

            <label for="contact_number">Contact Number</label>
            <input type="text" id="contact_number" name="contact_number" placeholder="Enter the contact number used in the request">

            <button type="submit">Check Status</button>
        </form>

        <p>
            <a href="request_document.php">Submit a new request</a>
        </p>
    </div>

    <?php if ($request): ?>
        <div class="card">
            <h3>Request Details</h3>

            <div class="status-box">
                <strong>Reference Number:</strong> <?php echo htmlspecialchars($request['request_ref']); ?><br>
                <strong>Citizen Name:</strong> <?php echo htmlspecialchars($request['citizen_name']); ?><br>
                <strong>Document Requested:</strong> <?php echo htmlspecialchars($request['document_type']); ?><br>
                <strong>Preferred Release:</strong> <?php echo htmlspecialchars($request['preferred_release']); ?><br>
                <strong>Status:</strong>
                <span class="status"><?php echo htmlspecialchars($request['status']); ?></span><br>
                <strong>Remarks:</strong> <?php echo htmlspecialchars($request['remarks'] ?? 'No remarks yet.'); ?><br>
                <strong>Date Submitted:</strong> <?php echo htmlspecialchars($request['created_at']); ?><br>
                <strong>Last Updated:</strong> <?php echo htmlspecialchars($request['updated_at']); ?>
            </div>
        </div>
    <?php endif; ?>

</main>

</body>
</html>