<?php

declare(strict_types=1);

$conn = require __DIR__ . '/db.php';

$result = $conn->query('SELECT 1 AS ok');
if (!$result) {
    die('DB query failed: ' . $conn->error);
}

$row = $result->fetch_assoc();
echo 'DB OK: ' . ($row['ok'] ?? '') . "\n";

$userResult = $conn->query("SELECT id, email, password FROM users WHERE email = 'admin@best4last.com' LIMIT 1");
if (!$userResult) {
    die('User query failed: ' . $conn->error);
}

$user = $userResult->fetch_assoc();
if (!$user) {
    echo "Admin user not found.\n";
    exit;
}

echo 'Admin user id: ' . ($user['id'] ?? '') . "\n";
echo 'Admin stored password: ' . ($user['password'] ?? '') . "\n";
