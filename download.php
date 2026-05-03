<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$document_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$document_id) {
    http_response_code(400);
    die("Invalid document request.");
}

$stmt = $pdo->prepare(
    "SELECT id, citizen_name, document_type, file_name, file_path
     FROM citizen_documents
     WHERE id = :id
     LIMIT 1"
);

$stmt->execute([
    'id' => $document_id
]);

$document = $stmt->fetch();

if (!$document) {
    http_response_code(404);
    die("Document not found.");
}

$file_path = $document['file_path'];

if (!file_exists($file_path) || !is_readable($file_path)) {
    http_response_code(404);
    die("File is missing or not readable.");
}

logSecurityEvent(
    $pdo,
    $_SESSION['username'],
    "Downloaded document: " . $document['file_name']
);

$download_name = basename($document['file_name']);

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $download_name . '"');
header('Content-Length: ' . filesize($file_path));
header('Cache-Control: private');
header('Pragma: public');

readfile($file_path);
exit;
?>