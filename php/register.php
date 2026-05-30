<?php

/**
 * register.php
 * Handles user registration form POST.
 * Responds with JSON so the frontend JS can handle success/error.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// 5 registration attempts per IP per hour
// if (!rate_limit('register:' . $_SERVER['REMOTE_ADDR'], 5, 3600)) {
   // http_response_code(429);
    //echo json_encode(['success' => false, 'message' => 'Too many registration attempts. Please try again later.']);
    //exit;
//}

csrf_validate();

// ── Collect inputs ────────────────────────────────────────────
$full_name = trim($_POST['full_name']        ?? '');
$email     = trim($_POST['email']            ?? '');
$password  = $_POST['password']              ?? '';
$confirm   = $_POST['confirm_password']      ?? '';

// ── Validation ────────────────────────────────────────────────
$errors = [];

if ($full_name === '') {
    $errors[] = 'Full name is required.';
} elseif (mb_strlen($full_name) > 120) {
    $errors[] = 'Full name must be 120 characters or fewer.';
} elseif (!preg_match('/^[\p{L}\p{M}\s\'\-\.]+$/u', $full_name)) {
    $errors[] = 'Full name contains invalid characters.';
}

if ($email === '') {
    $errors[] = 'Email address is required.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
} elseif (mb_strlen($email) > 180) {
    $errors[] = 'Email address is too long.';
}

if ($password === '') {
    $errors[] = 'Password is required.';
} elseif (mb_strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
} elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
    $errors[] = 'Password must contain at least one uppercase letter and one number.';
}

if ($password !== $confirm) {
    $errors[] = 'Passwords do not match.';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// ── Check for duplicate email ─────────────────────────────────
$stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'An account with that email already exists.']);
    exit;
}
mysqli_stmt_close($stmt);

// ── Hash password & insert user ───────────────────────────────
$password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

$stmt = mysqli_prepare($conn, 'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)');
mysqli_stmt_bind_param($stmt, 'sss', $full_name, $email, $password_hash);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
    exit;
}
mysqli_stmt_close($stmt);

// ── Auto-login after registration ─────────────────────────────
session_start();
session_regenerate_id(true);

$_SESSION['user_id']   = mysqli_insert_id($conn);
$_SESSION['full_name'] = $full_name;
$_SESSION['email']     = $email;
$_SESSION['role']      = 'student';

echo json_encode([
    'success'  => true,
    'message'  => 'Account created successfully! Welcome, ' . htmlspecialchars($full_name) . '.',
    'redirect' => './index.html',
]);
