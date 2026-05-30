<?php

/**
 * auth-status.php
 * Returns a JSON object indicating whether a user session is active.
 * Also issues the CSRF token consumed by every subsequent POST request.
 *
 * Response shape:
 * { "logged_in": true,  "full_name": "Aman Sharma", "role": "student", "csrf_token": "<hex>" }
 * { "logged_in": false, "csrf_token": "<hex>" }
 */

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/security.php';

load_env(__DIR__ . '/../.env');

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

security_headers();
session_start();

if (isset($_SESSION['user_id'])) {
    echo json_encode([
        'logged_in'  => true,
        'full_name'  => $_SESSION['full_name'],
        'role'       => $_SESSION['role'],
        'csrf_token' => csrf_token(),
    ]);
} else {
    echo json_encode([
        'logged_in'  => false,
        'csrf_token' => csrf_token(),
    ]);
}
