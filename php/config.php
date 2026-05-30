<?php

/**
 * config.php
 * Bootstraps env, security headers, and the global $conn (mysqli) connection.
 * Include at the top of every PHP script that needs DB access.
 */

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/security.php';

load_env(__DIR__ . '/../.env');
security_headers();

$db_host = $_ENV['DB_HOST'] ?? 'localhost';
$db_name = $_ENV['DB_NAME'] ?? 'edukon_db';
$db_user = $_ENV['DB_USER'] ?? 'root';
$db_pass = $_ENV['DB_PASS'] ?? '';
$db_port = (int) ($_ENV['DB_PORT'] ?? 3309);

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name, $db_port);

if (!$conn) {
    error_log('mysqli_connect failed: ' . mysqli_connect_error());
    http_response_code(500);
    die(json_encode([
        'success' => false,
        'message' => 'A server error occurred. Please try again later.',
    ]));
}

mysqli_set_charset($conn, 'utf8mb4');
