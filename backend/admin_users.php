<?php

declare(strict_types=1);

require __DIR__ . '/auth.php';

auth_start_session();

if (!auth_is_logged_in() || auth_user_role() !== 'admin') {
    http_response_code(403);
    exit;
}

$action = isset($_GET['action']) ? (string) $_GET['action'] : '';

if ($action === 'delete' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $userId = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;

    if ($userId < 1) {
        auth_flash_set('error', 'Invalid user.');
        auth_redirect('/best4last/frontend/admin.php');
    }

    if ($userId === auth_user_id()) {
        auth_flash_set('error', 'You cannot delete your own account.');
        auth_redirect('/best4last/frontend/admin.php');
    }

    $conn = require __DIR__ . '/db.php';

    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role <> 'admin'");
    if (!$stmt) {
        auth_flash_set('error', 'Database error.');
        auth_redirect('/best4last/frontend/admin.php');
    }

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        auth_flash_set('success', 'User removed.');
    } else {
        auth_flash_set('error', 'User not removed.');
    }

    $stmt->close();

    auth_redirect('/best4last/frontend/admin.php');
}

http_response_code(404);
