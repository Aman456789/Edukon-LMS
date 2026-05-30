<?php
/**
 * my-courses.php
 * Shows all courses purchased by the logged-in user.
 * Requires an active PHP session — redirects to login if not authenticated.
 */

session_start();
require_once __DIR__ . '/php/config.php';

// ── Auth guard ────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html?redirect=my-courses');
    exit;
}

$user_id   = (int) $_SESSION['user_id'];
$full_name = htmlspecialchars($_SESSION['full_name'], ENT_QUOTES, 'UTF-8');

// ── Fetch purchased courses ───────────────────────────────
$stmt = mysqli_prepare($conn,
    'SELECT
        c.id,
        c.title,
        c.slug,
        c.about_course,
        c.image_path,
        cat.name  AS category_name,
        cat.slug  AS category_slug,
        p.amount_inr,
        p.purchased_at
     FROM purchases p
     JOIN courses    c   ON p.course_id    = c.id
     JOIN categories cat ON c.category_id  = cat.id
     WHERE p.user_id = ? AND p.payment_status = ?
     ORDER BY p.purchased_at DESC'
);
$ps = 'success';
mysqli_stmt_bind_param($stmt, 'is', $user_id, $ps);
mysqli_stmt_execute($stmt);
$result  = mysqli_stmt_get_result($stmt);
$courses = [];
while ($row = mysqli_fetch_assoc($result)) {
    $courses[] = $row;
}
mysqli_stmt_close($stmt);

$total_spent = array_sum(array_column($courses, 'amount_inr'));

$emoji_map = [
    'web-development'   => '💻',
    'data-science'      => '📊',
    'ui-ux-design'      => '🎨',
    'digital-marketing' => '📣',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Courses — Edukon</title>
  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>

  <!-- ── Navigation ────────────────────────────────────────── -->
  <nav class="navbar">
    <div class="container">
      <div class="navbar__inner">
        <a href="index.html" class="navbar__logo">edu<span>kon</span></a>
        <ul class="navbar__links" id="nav-links">
          <li><a href="index.html">Home</a></li>
          <li><a href="courses.html">Courses</a></li>
          <li><a href="about.html">About</a></li>
          <li><a href="contact.html">Contact</a></li>
          <li><a href="my-courses.php" class="active">My Courses</a></li>
        </ul>
        <div class="navbar__actions">
          <span class="navbar__greeting" id="nav-greeting"><?= $full_name ?></span>
          <a href="php/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
        <button class="navbar__hamburger" id="nav-hamburger" aria-label="Toggle menu" aria-expanded="false">
          <span></span><span></span><span></span>
        </button>
      </div>
    </div>
  </nav>

  <!-- ── Page Header ────────────────────────────────────────── -->
  <div class="page-header">
    <div class="container">
      <span class="section-label">Your Dashboard</span>
      <h1 class="page-header__title">My Courses</h1>
      <p class="page-header__sub">
        Welcome back, <?= $full_name ?>. You have
        <strong style="color:var(--accent);"><?= count($courses) ?> course<?= count($courses) !== 1 ? 's' : '' ?></strong>
        in your library.
      </p>
    </div>
  </div>

  <!-- ── Stats Bar ──────────────────────────────────────────── -->
  <?php if (!empty($courses)): ?>
  <div style="background:var(--off-white);border-bottom:1px solid var(--border);padding:20px 0;">
    <div class="container">
      <div class="flex gap-24" style="flex-wrap:wrap;">
        <div>
          <span style="font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--text-mute);">Enrolled</span>
          <div style="font-family:var(--font-head);font-size:1.6rem;font-weight:700;color:var(--navy-800);">
            <?= count($courses) ?> Course<?= count($courses) !== 1 ? 's' : '' ?>
          </div>
        </div>
        <div style="width:1px;background:var(--border);"></div>
        <div>
          <span style="font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--text-mute);">Total Invested</span>
          <div style="font-family:var(--font-head);font-size:1.6rem;font-weight:700;color:var(--accent);">
            ₹<?= number_format($total_spent, 0, '.', ',') ?>
          </div>
        </div>
        <div style="width:1px;background:var(--border);"></div>
        <div>
          <span style="font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--text-mute);">Access</span>
          <div style="font-family:var(--font-head);font-size:1.6rem;font-weight:700;color:var(--navy-800);">
            Lifetime
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── Courses Grid ────────────────────────────────────────── -->
  <section class="section">
    <div class="container">

      <?php if (empty($courses)): ?>
      <!-- Empty state -->
      <div class="empty-state">
        <div class="empty-state__icon">📭</div>
        <h2 class="empty-state__title">No courses yet</h2>
        <p class="empty-state__text">
          You haven't enrolled in any courses yet. Browse our catalogue and pick your first course!
        </p>
        <a href="courses.html" class="btn btn-primary btn-lg">Browse Courses &rarr;</a>
      </div>

      <?php else: ?>
      <div class="enrolled-grid">
        <?php foreach ($courses as $course):
          $emoji         = $emoji_map[$course['category_slug']] ?? '📚';
          $safe_title    = htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8');
          $safe_cat      = htmlspecialchars($course['category_name'], ENT_QUOTES, 'UTF-8');
          $safe_desc     = htmlspecialchars(mb_substr($course['about_course'], 0, 100), ENT_QUOTES, 'UTF-8');
          $price         = '₹' . number_format((float)$course['amount_inr'], 0, '.', ',');
          $purchased_on  = date('d M Y', strtotime($course['purchased_at']));
        ?>
        <article class="enrolled-card">

          <div class="enrolled-card__thumb"
               style="display:flex;align-items:center;justify-content:center;font-size:3.5rem;background:linear-gradient(135deg,var(--navy-700),var(--navy-500));">
            <?= $emoji ?>
          </div>

          <div class="enrolled-card__body">
            <p class="enrolled-card__category"><?= $safe_cat ?></p>
            <h2 class="enrolled-card__title"><?= $safe_title ?></h2>
            <p style="font-size:.86rem;color:var(--text-mid);line-height:1.55;margin-bottom:12px;">
              <?= $safe_desc ?>…
            </p>
            <div class="enrolled-card__meta">
              <span>📅 Enrolled: <?= $purchased_on ?></span>
              <span>💰 Paid: <?= $price ?></span>
            </div>
          </div>

          <div class="enrolled-card__footer">
            <span class="enrolled-tag">Enrolled</span>
            <a href="course-details.php?slug=<?= urlencode($course['slug']) ?>"
               class="btn btn-outline btn-sm">
              View Details
            </a>
          </div>

        </article>
        <?php endforeach; ?>
      </div>

      <!-- Browse more -->
      <div class="text-center mt-40">
        <p style="color:var(--text-mute);margin-bottom:16px;">Want to learn more?</p>
        <a href="courses.html" class="btn btn-primary">Browse More Courses &rarr;</a>
      </div>
      <?php endif; ?>

    </div>
  </section>

  <!-- ── Footer ─────────────────────────────────────────────── -->
  <footer class="footer">
    <div class="container">
      <div class="footer__grid">
        <div>
          <div class="footer__brand-logo">edu<span>kon</span></div>
          <p class="footer__brand-text">India's focused online learning platform for ambitious learners.</p>
        </div>
        <div>
          <p class="footer__col-title">Platform</p>
          <ul class="footer__links">
            <li><a href="courses.html">All Courses</a></li>
            <li><a href="about.html">About Us</a></li>
            <li><a href="contact.html">Contact</a></li>
          </ul>
        </div>
        <div>
          <p class="footer__col-title">Account</p>
          <ul class="footer__links">
            <li><a href="my-courses.php">My Courses</a></li>
            <li><a href="php/logout.php">Logout</a></li>
          </ul>
        </div>
        <div>
          <p class="footer__col-title">Categories</p>
          <ul class="footer__links">
            <li><a href="courses.html?category=web-development">Web Development</a></li>
            <li><a href="courses.html?category=data-science">Data Science</a></li>
            <li><a href="courses.html?category=ui-ux-design">UI/UX Design</a></li>
            <li><a href="courses.html?category=digital-marketing">Digital Marketing</a></li>
          </ul>
        </div>
      </div>
      <div class="footer__bottom">
        <p class="footer__copy">&copy; 2025 <span>Edukon</span>. All rights reserved. Made with ♥ in India.</p>
        <p class="footer__copy">Prices in <span>₹ INR</span></p>
      </div>
    </div>
  </footer>

  <!-- No lms-auth.js needed here — nav is hardcoded for logged-in state -->
  <script src="assets/js/lms-auth.js"></script>
</body>
</html>
