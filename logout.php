<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['username'])) {
    logSecurityEvent($pdo, $_SESSION['username'], "User logged out");

    $stmt = $pdo->prepare(
        "UPDATE active_sessions
         SET status = 'Logged Out'
         WHERE username = :username
         AND status = 'Active'"
    );

    $stmt->execute([
        'username' => $_SESSION['username']
    ]);
}

session_unset();
session_destroy();

header("Location: login.php");
exit;
?>