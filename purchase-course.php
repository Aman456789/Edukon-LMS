<?php
/**
 * purchase-course.php
 * Simulates a course purchase.
 * Requires an active user session.
 * POST body: { course_id: <int> }
 * Returns JSON.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

session_start();
require_once __DIR__ . '/config.php';

// ── Auth check ───────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success'  => false,
        'message'  => 'You must be logged in to purchase a course.',
        'redirect' => '../login.html'
    ]);
    exit;
}

// ── Accept POST only ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// ── Validate course_id ────────────────────────────────────────
$course_id = (int) ($_POST['course_id'] ?? 0);

if ($course_id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid course ID.']);
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// ── Check course exists and is published ─────────────────────
$stmt = mysqli_prepare($conn, 'SELECT id, title, price_inr FROM courses WHERE id = ? AND status = ? LIMIT 1');
$status_val = 'published';
mysqli_stmt_bind_param($stmt, 'is', $course_id, $status_val);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$course = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$course) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Course not found.']);
    exit;
}

// ── Check if already purchased ────────────────────────────────
$stmt = mysqli_prepare($conn, 'SELECT id FROM purchases WHERE user_id = ? AND course_id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'ii', $user_id, $course_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    echo json_encode([
        'success'  => false,
        'message'  => 'You have already enrolled in "' . htmlspecialchars($course['title']) . '".',
        'redirect' => '../my-courses.php'
    ]);
    exit;
}
mysqli_stmt_close($stmt);

// ── Simulate payment & insert purchase record ─────────────────
// In a real system you would call a payment gateway (Razorpay, PayU, etc.)
// here before inserting. We simulate an instant successful payment.
$amount_inr     = (float) $course['price_inr'];
$payment_status = 'success';

$stmt = mysqli_prepare($conn,
    'INSERT INTO purchases (user_id, course_id, amount_inr, payment_status) VALUES (?, ?, ?, ?)'
);
mysqli_stmt_bind_param($stmt, 'iids', $user_id, $course_id, $amount_inr, $payment_status);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Purchase failed. Please try again.']);
    exit;
}
mysqli_stmt_close($stmt);

echo json_encode([
    'success'  => true,
    'message'  => 'Enrollment successful! "' . htmlspecialchars($course['title']) . '" has been added to your courses.',
    'redirect' => '../my-courses.php'
]);
