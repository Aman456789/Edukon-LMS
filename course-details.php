<?php
/**
 * course-details.php
 * Displays a single course based on ?slug=<slug> GET parameter.
 * Shows: course info, full description, syllabus (course_topics),
 * and a "Buy Now" / "Already Enrolled" / "Login to Enrol" button.
 */

session_start();
require_once __DIR__ . '/php/config.php';

// ── Validate slug ─────────────────────────────────────────
$slug = trim($_GET['slug'] ?? '');

if ($slug === '') {
    header('Location: courses.html');
    exit;
}

// ── Fetch course ──────────────────────────────────────────
$stmt = mysqli_prepare($conn,
    'SELECT c.id, c.title, c.slug, c.about_course, c.price_inr, c.image_path,
            cat.name AS category_name, cat.slug AS category_slug
     FROM courses c
     JOIN categories cat ON c.category_id = cat.id
     WHERE c.slug = ? AND c.status = ?
     LIMIT 1'
);
$status = 'published';
mysqli_stmt_bind_param($stmt, 'ss', $slug, $status);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$course = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$course) {
    // Course not found — redirect to listing
    header('Location: courses.html');
    exit;
}

// ── Fetch syllabus topics ─────────────────────────────────
$stmt = mysqli_prepare($conn,
    'SELECT topic_title FROM course_topics
     WHERE course_id = ?
     ORDER BY sort_order ASC'
);
mysqli_stmt_bind_param($stmt, 'i', $course['id']);
mysqli_stmt_execute($stmt);
$topics_result = mysqli_stmt_get_result($stmt);
$topics = [];
while ($row = mysqli_fetch_assoc($topics_result)) {
    $topics[] = $row['topic_title'];
}
mysqli_stmt_close($stmt);

// ── Check if already purchased (only if logged in) ────────
$is_purchased = false;
$is_logged_in = isset($_SESSION['user_id']);

if ($is_logged_in) {
    $stmt = mysqli_prepare($conn,
        'SELECT id FROM purchases WHERE user_id = ? AND course_id = ? AND payment_status = ? LIMIT 1'
    );
    $ps = 'success';
    mysqli_stmt_bind_param($stmt, 'iis', $_SESSION['user_id'], $course['id'], $ps);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $is_purchased = (mysqli_stmt_num_rows($stmt) > 0);
    mysqli_stmt_close($stmt);
}

// ── Helpers ───────────────────────────────────────────────
$price_formatted = '₹' . number_format((float)$course['price_inr'], 0, '.', ',');
$safe_title      = htmlspecialchars($course['title'],        ENT_QUOTES, 'UTF-8');
$safe_desc       = htmlspecialchars($course['about_course'], ENT_QUOTES, 'UTF-8');
$safe_category   = htmlspecialchars($course['category_name'],ENT_QUOTES, 'UTF-8');

$emoji_map = [
    'web-development'  => '💻',
    'data-science'     => '📊',
    'ui-ux-design'     => '🎨',
    'digital-marketing'=> '📣',
];
$emoji = $emoji_map[$course['category_slug']] ?? '📚';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="<?= $safe_title ?> — Edukon course. <?= mb_substr($course['about_course'], 0, 140) ?>…" />
  <title><?= $safe_title ?> — Edukon</title>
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
          <li data-auth class="hidden"><a href="my-courses.php">My Courses</a></li>
        </ul>
        <div class="navbar__actions">
          <span class="navbar__greeting" id="nav-greeting" data-auth style="display:none"></span>
          <a href="login.html"    class="btn btn-secondary btn-sm" data-guest>Log In</a>
          <a href="register.html" class="btn btn-primary   btn-sm" data-guest>Register</a>
          <a href="my-courses.php"  class="btn btn-outline btn-sm hidden" data-auth>My Courses</a>
          <a href="php/logout.php"  class="btn btn-danger  btn-sm hidden" data-auth>Logout</a>
        </div>
        <button class="navbar__hamburger" id="nav-hamburger" aria-label="Toggle menu" aria-expanded="false">
          <span></span><span></span><span></span>
        </button>
      </div>
    </div>
  </nav>

  <!-- ── Course Hero ─────────────────────────────────────────── -->
  <div class="course-detail-hero">
    <div class="container">
      <div class="course-detail-hero__inner">

        <!-- Left: Course Info -->
        <div>
          <p class="course-detail-hero__breadcrumb">
            <a href="courses.html">Courses</a> &rsaquo; <?= $safe_category ?>
          </p>
          <p class="course-detail-hero__category"><?= $safe_category ?></p>
          <h1 class="course-detail-hero__title"><?= $safe_title ?></h1>
          <p class="course-detail-hero__desc"><?= $safe_desc ?></p>

          <div class="flex gap-16 mt-24" style="flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:6px;font-size:.85rem;color:rgba(255,255,255,.5);">
              <span>📋</span>
              <span><?= count($topics) ?> topics in syllabus</span>
            </div>
            <div style="display:flex;align-items:center;gap:6px;font-size:.85rem;color:rgba(255,255,255,.5);">
              <span>♾️</span>
              <span>Lifetime access</span>
            </div>
            <div style="display:flex;align-items:center;gap:6px;font-size:.85rem;color:rgba(255,255,255,.5);">
              <span>📱</span>
              <span>Access on any device</span>
            </div>
          </div>
        </div>

        <!-- Right: Purchase Card -->
        <div>
          <div class="purchase-card">
            <!-- Thumb -->
            <div class="purchase-card__thumb"
                 style="display:flex;align-items:center;justify-content:center;font-size:4rem;">
              <?= $emoji ?>
            </div>

            <div class="purchase-card__body">
              <div class="purchase-card__price"><?= $price_formatted ?></div>
              <p class="purchase-card__price-label">One-time payment · INR · No hidden charges</p>

              <!-- Purchase button area -->
              <?php if ($is_purchased): ?>
                <a href="my-courses.php" class="btn btn-primary btn-full btn-lg" style="margin-bottom:12px;">
                  ✓ &nbsp;Go to My Courses
                </a>
                <p style="text-align:center;font-size:.82rem;color:var(--success);font-weight:600;">
                  You are already enrolled in this course.
                </p>
              <?php elseif ($is_logged_in): ?>
                <button
                  id="buy-btn"
                  class="btn btn-primary btn-full btn-lg"
                  data-course-id="<?= (int)$course['id'] ?>"
                  style="margin-bottom:12px;"
                >
                  Buy Now — <?= $price_formatted ?>
                </button>
                <div id="purchase-msg" class="form-alert" style="margin-bottom:0;"></div>
              <?php else: ?>
                <a href="login.html" class="btn btn-primary btn-full btn-lg" style="margin-bottom:12px;">
                  Log In to Enrol
                </a>
                <p style="text-align:center;font-size:.82rem;color:var(--text-mute);">
                  New here? <a href="register.html" style="color:var(--accent);font-weight:600;">Create a free account</a>
                </p>
              <?php endif; ?>

              <!-- Included Features -->
              <div class="purchase-card__features">
                <div class="purchase-card__feature">
                  <span class="purchase-card__feature-icon">✓</span>
                  <span><?= count($topics) ?> structured course topics</span>
                </div>
                <div class="purchase-card__feature">
                  <span class="purchase-card__feature-icon">✓</span>
                  <span>Lifetime access from any device</span>
                </div>
                <div class="purchase-card__feature">
                  <span class="purchase-card__feature-icon">✓</span>
                  <span>Secure payment in ₹ INR</span>
                </div>
                <div class="purchase-card__feature">
                  <span class="purchase-card__feature-icon">✓</span>
                  <span>Certificate of completion</span>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- ── Syllabus ────────────────────────────────────────────── -->
  <?php if (!empty($topics)): ?>
  <div class="syllabus">
    <div class="container">
      <span class="section-label">Curriculum</span>
      <h2 class="section-title" style="color:var(--navy-800);">
        What You Will <span class="text-accent">Learn</span>
      </h2>
      <p style="color:var(--text-mid);font-size:.95rem;">
        <?= count($topics) ?> comprehensive topics covering everything from foundations to advanced techniques.
      </p>
      <ol class="syllabus__list">
        <?php foreach ($topics as $topic): ?>
          <li class="syllabus__item"><?= htmlspecialchars($topic, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── More Courses CTA ────────────────────────────────────── -->
  <section class="section section--dark text-center">
    <div class="container">
      <span class="section-label">Keep Exploring</span>
      <h2 class="section-title">Explore More Courses</h2>
      <p class="section-subtitle" style="margin:0 auto 36px;">
        Discover more expert-led courses across Web Development, Data Science, Design, and Digital Marketing.
      </p>
      <a href="courses.html" class="btn btn-primary btn-lg">Browse All Courses</a>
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
            <li><a href="register.html">Register</a></li>
            <li><a href="login.html">Log In</a></li>
            <li><a href="my-courses.php">My Courses</a></li>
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

  <script src="assets/js/lms-auth.js"></script>

  <?php if ($is_logged_in && !$is_purchased): ?>
  <!-- ── Purchase Handler ──────────────────────────────────── -->
  <script>
    (function () {
      var buyBtn = document.getElementById('buy-btn');
      var msgEl  = document.getElementById('purchase-msg');
      if (!buyBtn) return;

      buyBtn.addEventListener('click', async function () {
        buyBtn.disabled = true;
        buyBtn.textContent = 'Processing…';
        buyBtn.classList.add('loading');
        msgEl.className = 'form-alert';
        msgEl.textContent = '';

        try {
          var formData = new FormData();
          formData.append('course_id', buyBtn.dataset.courseId);

          var res  = await fetch('php/purchase-course.php', { method: 'POST', body: formData });
          var data = await res.json();

          if (data.success) {
            msgEl.className = 'form-alert form-alert--success show';
            msgEl.textContent = data.message;
            window.showToast && window.showToast(data.message, 'success', 4000);
            setTimeout(function () {
              window.location.href = data.redirect || 'my-courses.php';
            }, 1400);
          } else {
            msgEl.className = 'form-alert form-alert--error show';
            msgEl.textContent = data.message;
            if (data.redirect) {
              setTimeout(function () { window.location.href = data.redirect; }, 2000);
            }
            buyBtn.disabled = false;
            buyBtn.textContent = 'Buy Now — <?= $price_formatted ?>';
            buyBtn.classList.remove('loading');
          }
        } catch (err) {
          msgEl.className = 'form-alert form-alert--error show';
          msgEl.textContent = 'Network error. Please try again.';
          buyBtn.disabled = false;
          buyBtn.textContent = 'Buy Now — <?= $price_formatted ?>';
          buyBtn.classList.remove('loading');
        }
      });
    })();
  </script>
  <?php endif; ?>

</body>
</html>
