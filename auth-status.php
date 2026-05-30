<?php
/**
 * auth-status.php
 * Returns a JSON object indicating whether a user session is active.
 * Called by lms-auth.js on every page load to update the navigation.
 *
 * Response shape:
 * { "logged_in": true,  "full_name": "Aman Sharma", "role": "student" }
 * { "logged_in": false }
 */

header('Content-Type: application/json');
header('Cache-Control: no-store'); // Never cache auth status

session_start();

if (isset($_SESSION['user_id'])) {
    echo json_encode([
        'logged_in' => true,
        'full_name' => $_SESSION['full_name'],
        'email'     => $_SESSION['email'],
        'role'      => $_SESSION['role']
    ]);
} else {
    echo json_encode(['logged_in' => false]);
}
