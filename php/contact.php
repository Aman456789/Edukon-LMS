<?php

/**
 * contact.php
 * Handles the contact form POST and stores the message in the DB.
 * Returns JSON so lms-auth.js can show success/error feedback.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// 3 submissions per IP per hour
if (!rate_limit('contact:' . $_SERVER['REMOTE_ADDR'], 3, 3600)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many submissions. Please try again later.']);
    exit;
}

csrf_validate();

// ── Collect & sanitise ────────────────────────────────────────
$name    = trim($_POST['name']    ?? '');
$email   = trim($_POST['email']   ?? '');
$message = trim($_POST['message'] ?? '');

$subject = trim($_POST['subject'] ?? '');
if ($subject !== '') {
    $message = '[Subject: ' . $subject . "]\n\n" . $message;
}

// ── Validation ────────────────────────────────────────────────
$errors = [];

if ($name === '') {
    $errors[] = 'Your name is required.';
} elseif (mb_strlen($name) > 120) {
    $errors[] = 'Name must be 120 characters or fewer.';
}

if ($email === '') {
    $errors[] = 'Email address is required.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please provide a valid email address.';
}

if ($message === '' || mb_strlen($message) < 10) {
    $errors[] = 'Please write a message of at least 10 characters.';
} elseif (mb_strlen($message) > 2000) {
    $errors[] = 'Message must be 2,000 characters or fewer.';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// ── Insert into DB ────────────────────────────────────────────
$stmt = mysqli_prepare($conn,
    'INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)'
);
mysqli_stmt_bind_param($stmt, 'sss', $name, $email, $message);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not save your message. Please try again.']);
    exit;
}
mysqli_stmt_close($stmt);

echo json_encode([
    'success' => true,
    'message' => 'Thank you, ' . htmlspecialchars($name) . '! Your message has been received. We will reply within 24 hours.',
]);
