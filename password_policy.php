<?php
function validatePasswordPolicy($password, $username = '') {
    $errors = [];

    if (strlen($password) < 10) {
        $errors[] = "Password must be at least 10 characters long.";
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter.";
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter.";
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number.";
    }

    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character.";
    }

    if ($username !== '' && stripos($password, $username) !== false) {
        $errors[] = "Password must not contain the username.";
    }

    $weakPasswords = [
        'password',
        'password123',
        'admin123',
        'qwerty',
        '123456',
        'taguig123'
    ];

    if (in_array(strtolower($password), $weakPasswords)) {
        $errors[] = "Password is too common or weak.";
    }

    return $errors;
}
?>