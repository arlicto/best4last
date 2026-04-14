<?php

declare(strict_types=1);

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function auth_is_logged_in(): bool
{
    auth_start_session();
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
}

function auth_user_id(): int
{
    auth_start_session();
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
}

function auth_user_role(): string
{
    auth_start_session();
    $role = isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';
    return $role !== '' ? $role : 'user';
}

function auth_login(string $email, string $password): array
{
    $email = trim($email);
    $password = trim($password);

    if ($email === '' || $password === '') {
        return ['ok' => false, 'error' => 'Email and password are required.'];
    }

    $conn = require __DIR__ . '/db.php';

    $emailEsc = $conn->real_escape_string($email);
    $result = $conn->query("SELECT id, password, role FROM users WHERE email = '$emailEsc' LIMIT 1");
    $row = $result ? $result->fetch_assoc() : null;

    if (!$row) {
        return ['ok' => false, 'error' => 'Invalid email or password.'];
    }

    $userId = isset($row['id']) ? (int) $row['id'] : 0;
    $stored = isset($row['password']) ? (string) $row['password'] : '';
    $role = isset($row['role']) ? (string) $row['role'] : 'user';

    $storedPlain = trim($stored);
    $looksHashed = str_starts_with($storedPlain, '$2y$') || str_starts_with($storedPlain, '$2a$') || str_starts_with($storedPlain, '$2b$');
    if ($looksHashed) {
        $verified = password_verify($password, $storedPlain);
    } else {
        $storedNorm = preg_replace('/\s+/u', '', $storedPlain) ?? '';
        $passNorm = preg_replace('/\s+/u', '', $password) ?? '';
        $verified = hash_equals($storedNorm, $passNorm);
    }

    if ($verified && !$looksHashed) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $update = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
        if ($update) {
            $update->bind_param('si', $newHash, $userId);
            $update->execute();
            $update->close();
        }
    }

    if (!$verified) {
        if (getenv('AUTH_DEBUG')) {
            return [
                'ok' => false,
                'error' => 'Invalid email or password.',
                'debug' => [
                    'email' => $email,
                    'user_id' => $userId,
                    'stored_plain' => $storedPlain,
                    'password_in' => $password,
                    'looks_hashed' => $looksHashed,
                ],
            ];
        }
        return ['ok' => false, 'error' => 'Invalid email or password.'];
    }

    auth_start_session();
    session_regenerate_id(true);

    $_SESSION['user_id'] = $userId;
    $_SESSION['role'] = $role;

    return ['ok' => true, 'user_id' => $userId, 'role' => $role];
}

function auth_register(string $name, string $email, string $password): array
{
    $name = trim($name);
    $email = trim($email);
    $password = trim($password);

    if ($name === '' || $email === '' || $password === '') {
        return ['ok' => false, 'error' => 'Name, email, and password are required.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Please enter a valid email address.'];
    }

    if (strlen($password) < 6) {
        return ['ok' => false, 'error' => 'Password must be at least 6 characters.'];
    }

    $conn = require __DIR__ . '/db.php';

    $emailEsc = $conn->real_escape_string($email);
    $result = $conn->query("SELECT id FROM users WHERE email = '$emailEsc' LIMIT 1");
    $existing = $result ? $result->fetch_assoc() : null;

    if ($existing) {
        return ['ok' => false, 'error' => 'An account with that email already exists.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $role = 'user';

    $stmt = $conn->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    if (!$stmt) {
        return ['ok' => false, 'error' => 'Registration failed.'];
    }

    $stmt->bind_param('ssss', $name, $email, $hash, $role);
    $ok = $stmt->execute();
    $newId = $ok ? (int) $stmt->insert_id : 0;
    $stmt->close();

    if (!$ok || $newId < 1) {
        return ['ok' => false, 'error' => 'Registration failed.'];
    }

    auth_start_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $newId;
    $_SESSION['role'] = $role;

    return ['ok' => true, 'user_id' => $newId, 'role' => $role];
}

function auth_logout(): void
{
    auth_start_session();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }

    session_destroy();
}

function auth_redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function auth_flash_set(string $key, string $value): void
{
    auth_start_session();
    $_SESSION['_flash'][$key] = $value;
}

function auth_flash_get(string $key): string
{
    auth_start_session();
    $val = '';
    if (isset($_SESSION['_flash'][$key])) {
        $val = (string) $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
    }
    return $val;
}

$action = isset($_GET['action']) ? (string) $_GET['action'] : '';

if ($action === 'me') {
    auth_start_session();
    header('Content-Type: application/json; charset=UTF-8');

    $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    $role = isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';

    if ($userId < 1) {
        echo json_encode(['ok' => true, 'logged_in' => false], JSON_UNESCAPED_SLASHES);
        exit;
    }

    $conn = require __DIR__ . '/db.php';
    $name = '';

    $userId = (int) $userId;
    $result = $conn->query("SELECT name FROM users WHERE id = $userId LIMIT 1");
    $row = $result ? $result->fetch_assoc() : null;
    if ($row && isset($row['name'])) {
        $name = (string) $row['name'];
    }

    echo json_encode([
        'ok' => true,
        'logged_in' => true,
        'user_id' => $userId,
        'role' => $role !== '' ? $role : 'user',
        'name' => $name,
    ], JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action === 'login' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = isset($_POST['email']) ? (string) $_POST['email'] : '';
    $pass = isset($_POST['password']) ? (string) $_POST['password'] : '';

    $result = auth_login($email, $pass);

    if (!$result['ok']) {
        auth_flash_set('error', (string) ($result['error'] ?? 'Login failed.'));
        auth_redirect('/best4last/frontend/login.php');
    }

    auth_redirect('/best4last/frontend/index.html');
}

if ($action === 'register' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name = isset($_POST['name']) ? (string) $_POST['name'] : '';
    $email = isset($_POST['email']) ? (string) $_POST['email'] : '';
    $pass = isset($_POST['password']) ? (string) $_POST['password'] : '';

    $result = auth_register($name, $email, $pass);

    if (!$result['ok']) {
        auth_flash_set('error', (string) ($result['error'] ?? 'Registration failed.'));
        auth_redirect('/best4last/frontend/register.php');
    }

    auth_redirect('/best4last/frontend/index.html');
}

if ($action === 'logout') {
    auth_logout();
    auth_redirect('/best4last/frontend/login.php');
}
