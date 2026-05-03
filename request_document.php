<?php
require_once 'db.php';

$message = '';
$error = '';
$referenceNumber = '';

$documentTypes = [
    'Barangay Clearance',
    'Certificate of Residency',
    'Business Permit Requirement',
    'Incident Report Copy',
    'Community Tax Certificate Assistance',
    'Other Citizen Document'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $citizen_name = trim($_POST['citizen_name'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $document_type = trim($_POST['document_type'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');
    $preferred_release = trim($_POST['preferred_release'] ?? 'For Pickup');

    if (
        $citizen_name === '' ||
        $contact_number === '' ||
        $document_type === '' ||
        $purpose === ''
    ) {
        $error = 'Please complete all required fields.';
    } elseif (!in_array($document_type, $documentTypes)) {
        $error = 'Invalid document type selected.';
    } else {
        $request_ref = 'TAG-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

        $stmt = $pdo->prepare(
            "INSERT INTO document_requests
            (request_ref, citizen_name, contact_number, email, address, document_type, purpose, preferred_release, status)
            VALUES
            (:request_ref, :citizen_name, :contact_number, :email, :address, :document_type, :purpose, :preferred_release, 'Pending')"
        );

        $stmt->execute([
            'request_ref' => $request_ref,
            'citizen_name' => $citizen_name,
            'contact_number' => $contact_number,
            'email' => $email,
            'address' => $address,
            'document_type' => $document_type,
            'purpose' => $purpose,
            'preferred_release' => $preferred_release
        ]);

        $referenceNumber = $request_ref;
        $message = 'Your document request has been submitted successfully.';

        logSecurityEvent($pdo, 'PUBLIC-CITIZEN', 'Submitted document request: ' . $request_ref);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Request Document | City Government of Taguig</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        :root {
            --red: #d91f26;
            --red-dark: #a9151b;
            --gold: #f2b705;
            --blue: #17499e;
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
            max-width: 1100px;
            margin: auto;
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .header img {
            width: 78px;
            height: 78px;
            background: white;
            border-radius: 50%;
            padding: 6px;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
        }

        .header p {
            margin: 5px 0 0;
            color: rgba(255,255,255,0.9);
        }

        .main {
            max-width: 1100px;
            margin: 28px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 0.9fr 1.1fr;
            gap: 24px;
            align-items: start;
        }

        .card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.04);
        }

        .card h2,
        .card h3 {
            color: var(--red);
            margin-top: 0;
        }

        .card p {
            color: var(--muted);
            line-height: 1.6;
        }

        .notice {
            background: #fff8dd;
            border-left: 5px solid var(--gold);
            padding: 14px;
            border-radius: 10px;
            color: #594100;
            line-height: 1.5;
        }

        label {
            display: block;
            font-weight: 700;
            margin-top: 14px;
            margin-bottom: 7px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            background: #fffafa;
            outline: none;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        input:focus,
        select:focus,
        textarea:focus {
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

        .reference-box {
            background: #f9fafb;
            border: 1px dashed #9ca3af;
            padding: 14px;
            border-radius: 12px;
            margin-top: 10px;
            color: var(--text);
        }

        .reference-box strong {
            font-size: 20px;
            color: var(--red);
        }

        .links {
            margin-top: 18px;
        }

        .links a {
            color: var(--red);
            font-weight: 700;
            text-decoration: none;
        }

        .links a:hover {
            text-decoration: underline;
        }

        .footer {
            text-align: center;
            color: var(--muted);
            font-size: 13px;
            padding: 20px;
        }

        @media (max-width: 900px) {
            .main {
                grid-template-columns: 1fr;
            }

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
            <h1>Citizen Document Request Portal</h1>
            <p>City Government of Taguig</p>
        </div>
    </div>
</header>

<main class="main">

    <section class="card">
        <h2>Request a Document</h2>
        <p>
            Citizens may use this page to submit a request for selected city or barangay-related documents.
            After submitting, please keep your reference number for follow-up.
        </p>

        

        <div class="links">
            Already submitted a request?
            <a href="request_status.php">Check request status</a>
        </div>
    </section>

    <section class="card">
        <h3>Document Request Form</h3>

        <?php if ($message !== ''): ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>

                <div class="reference-box">
                    Your reference number is:<br>
                    <strong><?php echo htmlspecialchars($referenceNumber); ?></strong>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" onsubmit="return validateRequestForm();">
            <label for="citizen_name">Full Name *</label>
            <input type="text" id="citizen_name" name="citizen_name" placeholder="Example: Juan Dela Cruz">

            <label for="contact_number">Contact Number *</label>
            <input type="text" id="contact_number" name="contact_number" placeholder="Example: 09171234567">

            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="Example: juan@email.com">

            <label for="address">Address</label>
            <textarea id="address" name="address" placeholder="House number, street, barangay, city"></textarea>

            <label for="document_type">Document Requested *</label>
            <select id="document_type" name="document_type">
                <option value="">Select document</option>
                <?php foreach ($documentTypes as $type): ?>
                    <option value="<?php echo htmlspecialchars($type); ?>">
                        <?php echo htmlspecialchars($type); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="purpose">Purpose of Request *</label>
            <textarea id="purpose" name="purpose" placeholder="Example: Employment requirement, school requirement, business permit, etc."></textarea>

            <label for="preferred_release">Preferred Release Method</label>
            <select id="preferred_release" name="preferred_release">
                <option value="For Pickup">For Pickup</option>
                <option value="Email Copy if Available">Email Copy if Available</option>
                <option value="To Be Advised">To Be Advised</option>
            </select>

            <button type="submit">Submit Document Request</button>
        </form>
    </section>

</main>

<div class="footer">
    City Government of Taguig | Citizen Document Request Portal
</div>

<script>
function validateRequestForm() {
    const name = document.getElementById('citizen_name').value.trim();
    const contact = document.getElementById('contact_number').value.trim();
    const documentType = document.getElementById('document_type').value;
    const purpose = document.getElementById('purpose').value.trim();

    if (name === '') {
        alert('Full name is required.');
        return false;
    }

    if (contact === '') {
        alert('Contact number is required.');
        return false;
    }

    if (documentType === '') {
        alert('Please select the document you are requesting.');
        return false;
    }

    if (purpose === '') {
        alert('Purpose of request is required.');
        return false;
    }

    return true;
}
</script>

</body>
</html>