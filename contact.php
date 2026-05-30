<?php
/**
 * contact.php
 * Handles the contact form POST and stores the message in the DB.
 * Returns JSON so lms-auth.js can show success/error feedback.
 *
 * Note: This file is not listed in the original directory spec but is
 * required because lms-auth.js posts to php/contact.php. It is included
 * here as a necessary companion file.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// ── Collect & sanitise ────────────────────────────────────
$name    = trim($_POST['name']    ?? '');
$email   = trim($_POST['email']   ?? '');
$message = trim($_POST['message'] ?? '');

// Subject is optional — merge into message if provided
$subject = trim($_POST['subject'] ?? '');
if ($subject !== '') {
    $message = '[Subject: ' . $subject . "]\n\n" . $message;
}

// ── Validation ────────────────────────────────────────────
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

// ── Insert into DB ────────────────────────────────────────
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
    'message' => 'Thank you, ' . htmlspecialchars($name) . '! Your message has been received. We will reply within 24 hours.'
]);
