<?php

/**
 * login.php
 * Handles the login form POST.
 * Returns JSON; lms-auth.js reads the response and redirects.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// 10 attempts per IP per 15 minutes
if (!rate_limit('login:' . $_SERVER['REMOTE_ADDR'], 10, 900)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many login attempts. Please try again in 15 minutes.']);
    exit;
}

csrf_validate();

// ── Collect inputs ────────────────────────────────────────────
$email    = trim($_POST['email']    ?? '');
$password = $_POST['password']      ?? '';

// ── Basic validation ──────────────────────────────────────────
if ($email === '' || $password === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

// ── Fetch user from DB ────────────────────────────────────────
$stmt = mysqli_prepare($conn, 'SELECT id, full_name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// ── Verify password ───────────────────────────────────────────
// Always run password_verify to maintain constant-time behaviour regardless
// of whether the account exists, preventing user enumeration via timing.
$dummy_hash     = '$2y$12$invalidhashfortimingattackprevention.usedinloginphp..';
$hash_to_verify = $user ? $user['password_hash'] : $dummy_hash;

if (!$user || !password_verify($password, $hash_to_verify)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
    exit;
}

// ── Create session ────────────────────────────────────────────
session_start();
session_regenerate_id(true);

$_SESSION['user_id']   = $user['id'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['email']     = $user['email'];
$_SESSION['role']      = $user['role'];

echo json_encode([
    'success'  => true,
    'message'  => 'Welcome back, ' . htmlspecialchars($user['full_name']) . '!',
    'redirect' => './index.html',
]);
