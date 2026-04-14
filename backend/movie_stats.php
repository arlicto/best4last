<?php

declare(strict_types=1);

$conn = require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=UTF-8');

$sql = "
SELECT
  m.id AS movie_id,
  AVG(r.rating) AS avg_rating,
  COUNT(r.id) AS review_count
FROM movies m
LEFT JOIN reviews r ON r.movie_id = m.id
GROUP BY m.id
ORDER BY m.id ASC
";

$result = $conn->query($sql);
if (!$result) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database error.'], JSON_UNESCAPED_SLASHES);
    exit;
}

$stats = [];
while ($row = $result->fetch_assoc()) {
    $movieId = isset($row['movie_id']) ? (int) $row['movie_id'] : 0;
    if ($movieId < 1) {
        continue;
    }

    $avg = $row['avg_rating'] !== null ? (float) $row['avg_rating'] : 0.0;
    $count = isset($row['review_count']) ? (int) $row['review_count'] : 0;

    $stats[(string) $movieId] = [
        'avg_rating' => $avg,
        'review_count' => $count,
    ];
}

echo json_encode(['ok' => true, 'stats' => $stats], JSON_UNESCAPED_SLASHES);
