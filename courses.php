<?php
/**
 * courses.php
 * Returns a JSON array of published courses.
 * Supports query parameters:
 *   ?search=html          (title search, case-insensitive)
 *   ?category=web-development  (category slug filter)
 *
 * Also returns all active categories so the frontend can build the filter UI.
 *
 * Response shape:
 * {
 *   "courses": [ { id, title, slug, about_course, price_inr, image_path, category_name, category_slug } ],
 *   "categories": [ { id, name, slug } ]
 * }
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store');

require_once __DIR__ . '/config.php';

// ── Read and sanitise query params ───────────────────────────
$search   = trim($_GET['search']   ?? '');
$cat_slug = trim($_GET['category'] ?? '');

// ── Build dynamic query with prepared statement ───────────────
$sql = '
    SELECT
        c.id,
        c.title,
        c.slug,
        c.about_course,
        c.price_inr,
        c.image_path,
        cat.name  AS category_name,
        cat.slug  AS category_slug
    FROM courses c
    JOIN categories cat ON c.category_id = cat.id
    WHERE c.status = ?
';

$params      = ['published'];
$param_types = 's';

if ($search !== '') {
    $sql          .= ' AND c.title LIKE ?';
    $params[]      = '%' . $search . '%';
    $param_types  .= 's';
}

if ($cat_slug !== '') {
    $sql          .= ' AND cat.slug = ?';
    $params[]      = $cat_slug;
    $param_types  .= 's';
}

$sql .= ' ORDER BY c.id ASC';

$stmt = mysqli_prepare($conn, $sql);

// Dynamically bind parameters
mysqli_stmt_bind_param($stmt, $param_types, ...$params);
mysqli_stmt_execute($stmt);

$result  = mysqli_stmt_get_result($stmt);
$courses = [];

while ($row = mysqli_fetch_assoc($result)) {
    // Cast price to float for clean JSON
    $row['price_inr'] = (float) $row['price_inr'];
    $courses[] = $row;
}
mysqli_stmt_close($stmt);

// ── Fetch active categories ───────────────────────────────────
$cat_result  = mysqli_query($conn, 'SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY name ASC');
$categories  = [];

while ($cat = mysqli_fetch_assoc($cat_result)) {
    $categories[] = $cat;
}

// ── Respond ──────────────────────────────────────────────────
echo json_encode([
    'success'    => true,
    'courses'    => $courses,
    'categories' => $categories,
    'count'      => count($courses)
]);
