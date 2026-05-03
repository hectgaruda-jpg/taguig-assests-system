<?php
require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

function logSecurityEvent($pdo, $username, $action) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    $stmt = $pdo->prepare(
        "INSERT INTO security_logs (username, action, ip_address)
         VALUES (:username, :action, :ip_address)"
    );

    $stmt->execute([
        'username' => $username,
        'action' => $action,
        'ip_address' => $ip
    ]);
}

function unlockUserAccount($pdo, $username) {
    $stmt = $pdo->prepare(
        "UPDATE users
         SET failed_login_count = 0,
             locked_until = NULL,
             last_failed_login = NULL,
             account_status = 'Active'
         WHERE username = :username"
    );

    $stmt->execute([
        'username' => $username
    ]);
}
?>