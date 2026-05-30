<?php
/**
 * config.php
 * Creates a global $conn (mysqli) database connection.
 * Include this file at the top of every PHP script that needs DB access.
 */

require_once __DIR__ . '/env.php';

// Load .env from the project root (one directory above /php/)
load_env(__DIR__ . '/../.env');

$db_host = $_ENV['DB_HOST'] ?? 'localhost';
$db_name = $_ENV['DB_NAME'] ?? 'edukon_db';
$db_user = $_ENV['DB_USER'] ?? 'root';
$db_pass = $_ENV['DB_PASS'] ?? '';
$db_port = (int) ($_ENV['DB_PORT'] ?? 3306);

// Create the mysqli connection
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name, $db_port);

if (!$conn) {
    // In production you would log this rather than exposing it
    http_response_code(500);
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . mysqli_connect_error()
    ]));
}

// Enforce UTF-8 for all queries
mysqli_set_charset($conn, 'utf8mb4');
