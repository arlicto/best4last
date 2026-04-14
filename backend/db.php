<?php

declare(strict_types=1);

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = (int) (getenv('DB_PORT') ?: '3306');
$dbUser = getenv('DB_USER') ?: 'best4last_user';
$dbPass = getenv('DB_PASS') ?: '';
$dbName = getenv('DB_NAME') ?: 'movie_review_db';

$conn = new mysqli($host, $dbUser, $dbPass, $dbName, $port);

if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

return $conn;
