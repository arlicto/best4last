<?php

// Very simple MySQL setup script.
// Run from terminal (recommended):
//   DB_USER=root DB_PASS='your_root_password' php backend/setup.php

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = (int) (getenv('DB_PORT') ?: '3306');
$dbName = getenv('DB_NAME') ?: 'movie_review_db';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';

$initSqlPath = __DIR__ . '/../init.sql';

mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli($host, $user, $pass, '', $port);
if ($conn->connect_error) {
    echo "Connection failed: {$conn->connect_error}\n";
    exit(1);
}

echo "Connected to MySQL at {$host}:{$port} as {$user}\n";

// 1) Create database if it does not exist
$createDbSql = "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci";
if (!$conn->query($createDbSql)) {
    echo "Error creating database '{$dbName}': {$conn->error}\n";
    echo "Tip: Use a MySQL user with permission to CREATE DATABASE (often root).\n";
    $conn->close();
    exit(1);
}

echo "Database checked/created: {$dbName}\n";

// 2) Import init.sql
if (!file_exists($initSqlPath)) {
    echo "init.sql not found at: {$initSqlPath}\n";
    $conn->close();
    exit(1);
}

$sql = file_get_contents($initSqlPath);
if ($sql === false || trim($sql) === '') {
    echo "Failed to read init.sql (or file is empty).\n";
    $conn->close();
    exit(1);
}

echo "Importing: {$initSqlPath}\n";

if (!$conn->multi_query($sql)) {
    echo "Error running init.sql: {$conn->error}\n";
    $conn->close();
    exit(1);
}

// Important: multi_query can produce multiple results; we must flush them.
do {
    if ($result = $conn->store_result()) {
        $result->free();
    }

    if ($conn->errno) {
        echo "Error during import: {$conn->error}\n";
        $conn->close();
        exit(1);
    }
} while ($conn->more_results() && $conn->next_result());

if ($conn->errno) {
    echo "Error after import: {$conn->error}\n";
    $conn->close();
    exit(1);
}

echo "Success! Database initialized using init.sql\n";

$conn->close();
