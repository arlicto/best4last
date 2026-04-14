<?php

declare(strict_types=1);

require __DIR__ . '/auth.php';

auth_start_session();

if (!auth_is_logged_in() || auth_user_role() !== 'admin') {
    http_response_code(403);
    exit;
}

$action = isset($_GET['action']) ? (string) $_GET['action'] : '';

if ($action === 'create' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $title = isset($_POST['title']) ? trim((string) $_POST['title']) : '';
    $genre = isset($_POST['genre']) ? trim((string) $_POST['genre']) : '';
    $releaseYear = isset($_POST['release_year']) ? (int) $_POST['release_year'] : 0;
    $director = isset($_POST['director']) ? trim((string) $_POST['director']) : '';
    $synopsis = isset($_POST['synopsis']) ? trim((string) $_POST['synopsis']) : '';
    $runtime = isset($_POST['runtime_minutes']) ? (int) $_POST['runtime_minutes'] : 0;
    $language = isset($_POST['language']) ? trim((string) $_POST['language']) : '';
    $criticConsensus = isset($_POST['critic_consensus']) ? trim((string) $_POST['critic_consensus']) : '';
    $visualScore = isset($_POST['visual_fidelity_score']) ? (float) $_POST['visual_fidelity_score'] : 0.0;
    $trailerUrl = isset($_POST['trailer_url']) ? trim((string) $_POST['trailer_url']) : '';

    if ($title === '' || $genre === '' || $releaseYear < 1800 || $director === '' || $synopsis === '' || $runtime < 1 || $language === '' || $criticConsensus === '' || $visualScore <= 0) {
        auth_flash_set('error', 'Please fill all fields (and make sure year/runtime/score are valid).');
        auth_redirect('/best4last/frontend/admin.php');
    }

    if (!isset($_FILES['poster']) || !is_array($_FILES['poster'])) {
        auth_flash_set('error', 'Poster image is required.');
        auth_redirect('/best4last/frontend/admin.php');
    }

    $file = $_FILES['poster'];

    if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
        auth_flash_set('error', 'Poster upload failed.');
        auth_redirect('/best4last/frontend/admin.php');
    }

    $tmpName = isset($file['tmp_name']) ? (string) $file['tmp_name'] : '';
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        auth_flash_set('error', 'Poster upload failed.');
        auth_redirect('/best4last/frontend/admin.php');
    }

    $origName = isset($file['name']) ? (string) $file['name'] : '';
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowed, true)) {
        auth_flash_set('error', 'Poster must be an image (jpg, jpeg, png, webp, gif).');
        auth_redirect('/best4last/frontend/admin.php');
    }

    $safeBase = preg_replace('/[^a-z0-9]+/i', '', strtolower($title)) ?? 'movie';
    $safeBase = $safeBase !== '' ? $safeBase : 'movie';
    $filename = $safeBase . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

    $destDir = realpath(__DIR__ . '/../images/movie_bg');
    if ($destDir === false) {
        auth_flash_set('error', 'Upload folder not found.');
        auth_redirect('/best4last/frontend/admin.php');
    }

    $destPath = $destDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpName, $destPath)) {
        auth_flash_set('error', 'Failed to save uploaded poster.');
        auth_redirect('/best4last/frontend/admin.php');
    }

    $relativePosterPath = 'images/movie_bg/' . $filename;

    $conn = require __DIR__ . '/db.php';

    $stmt = $conn->prepare(
        'INSERT INTO movies (title, genre, release_year, director, synopsis, runtime_minutes, language, critic_consensus, visual_fidelity_score, poster_path, backdrop_path, trailer_url, image_path) '
        . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?)'
    );

    if (!$stmt) {
        auth_flash_set('error', 'Database error.');
        auth_redirect('/best4last/frontend/admin.php');
    }

    if ($trailerUrl === '') {
        $trailerUrl = null;
    }

    $stmt->bind_param(
        'ssississdsss',
        $title,
        $genre,
        $releaseYear,
        $director,
        $synopsis,
        $runtime,
        $language,
        $criticConsensus,
        $visualScore,
        $relativePosterPath,
        $trailerUrl,
        $relativePosterPath
    );

    if (!$stmt->execute()) {
        $stmt->close();
        auth_flash_set('error', 'Failed to add movie.');
        auth_redirect('/best4last/frontend/admin.php');
    }

    $stmt->close();

    auth_flash_set('success', 'Movie added.');
    auth_redirect('/best4last/frontend/admin.php');
}

if ($action === 'delete' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $movieId = isset($_POST['movie_id']) ? (int) $_POST['movie_id'] : 0;

    if ($movieId < 1) {
        auth_flash_set('error', 'Invalid movie.');
        auth_redirect('/best4last/frontend/admin.php');
    }

    $conn = require __DIR__ . '/db.php';

    $stmt = $conn->prepare('DELETE FROM movies WHERE id = ?');
    if (!$stmt) {
        auth_flash_set('error', 'Database error.');
        auth_redirect('/best4last/frontend/admin.php');
    }

    $stmt->bind_param('i', $movieId);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        auth_flash_set('success', 'Movie removed.');
    } else {
        auth_flash_set('error', 'Movie not removed.');
    }

    $stmt->close();

    auth_redirect('/best4last/frontend/admin.php');
}

http_response_code(404);
