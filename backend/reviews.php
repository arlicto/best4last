<?php

declare(strict_types=1);

require __DIR__ . '/auth.php';

$action = isset($_GET['action']) ? (string) $_GET['action'] : '';

if ($action === 'delete' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    auth_start_session();

    if (!auth_is_logged_in() || auth_user_role() !== 'admin') {
        http_response_code(403);
        exit;
    }

    $reviewId = isset($_POST['review_id']) ? (int) $_POST['review_id'] : 0;
    $movieId = isset($_POST['movie_id']) ? (int) $_POST['movie_id'] : 0;

    if ($reviewId < 1) {
        http_response_code(400);
        exit;
    }

    $conn = require __DIR__ . '/db.php';

    $stmt = $conn->prepare('DELETE FROM reviews WHERE id = ?');
    if (!$stmt) {
        http_response_code(500);
        exit;
    }

    $stmt->bind_param('i', $reviewId);
    $stmt->execute();
    $stmt->close();

    $to = $movieId > 0 ? ('/best4last/frontend/movie_details.php?id=' . $movieId) : '/best4last/frontend/movies.php';
    header('Location: ' . $to);
    exit;
}

http_response_code(404);
