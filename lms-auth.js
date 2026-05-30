/**
 * lms-auth.js
 * ─────────────────────────────────────────────────────────────
 * Responsibilities:
 *  1. On every page load: check auth status via /php/auth-status.php
 *     and toggle the navigation accordingly.
 *  2. Handle Login form AJAX submission.
 *  3. Handle Registration form AJAX submission.
 *  4. Handle Contact form AJAX submission.
 *  5. Mobile hamburger menu toggle.
 *  6. Global toast notification helper (window.showToast).
 * ─────────────────────────────────────────────────────────────
 */

/* ── Utility: resolve PHP base path ─────────────────────────
   Works whether the HTML file is in the root or a subdir.    */
function phpBase() {
  // If current page is course-details.php or my-courses.php (root level)
  // the php/ folder is one level down: php/
  // All .html files are also in root, so the same applies.
  return 'php/';
}

/* ── Toast Notification ───────────────────────────────────── */
(function initToastContainer() {
  const el = document.createElement('div');
  el.className = 'toast-container';
  el.id = 'toast-container';
  document.body.appendChild(el);
})();

window.showToast = function (message, type = 'info', duration = 3500) {
  const container = document.getElementById('toast-container');
  const toast = document.createElement('div');
  toast.className = `toast toast--${type}`;
  toast.textContent = message;
  container.appendChild(toast);
  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(10px)';
    toast.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
    setTimeout(() => toast.remove(), 320);
  }, duration);
};

/* ── Auth-aware Navigation ────────────────────────────────── */
async function updateNav() {
  try {
    const res  = await fetch(phpBase() + 'auth-status.php', { cache: 'no-store' });
    const data = await res.json();

    const guestLinks  = document.querySelectorAll('[data-guest]');
    const authLinks   = document.querySelectorAll('[data-auth]');
    const greetingEl  = document.getElementById('nav-greeting');

    if (data.logged_in) {
      guestLinks.forEach(el => el.classList.add('hidden'));
      authLinks.forEach(el  => el.classList.remove('hidden'));
      if (greetingEl) {
        // Show first name only
        const firstName = data.full_name.split(' ')[0];
        greetingEl.textContent = 'Hi, ' + firstName;
      }
    } else {
      guestLinks.forEach(el => el.classList.remove('hidden'));
      authLinks.forEach(el  => el.classList.add('hidden'));
    }
  } catch (err) {
    // Fail silently — the page still works without auth state
    console.warn('Auth status check failed:', err);
  }
}

/* ── Mobile Hamburger ─────────────────────────────────────── */
function initHamburger() {
  const btn   = document.getElementById('nav-hamburger');
  const links = document.getElementById('nav-links');
  if (!btn || !links) return;

  btn.addEventListener('click', () => {
    const open = links.classList.toggle('open');
    btn.setAttribute('aria-expanded', open);
  });

  // Close on outside click
  document.addEventListener('click', (e) => {
    if (!btn.contains(e.target) && !links.contains(e.target)) {
      links.classList.remove('open');
      btn.setAttribute('aria-expanded', false);
    }
  });
}

/* ── Generic form helper ──────────────────────────────────── */
function setAlert(formEl, message, type) {
  let alertEl = formEl.querySelector('.form-alert');
  if (!alertEl) return;
  alertEl.textContent = message;
  alertEl.className = `form-alert form-alert--${type} show`;
}

function clearAlert(formEl) {
  let alertEl = formEl.querySelector('.form-alert');
  if (alertEl) { alertEl.className = 'form-alert'; alertEl.textContent = ''; }
}

function setBtnLoading(btn, loading) {
  if (loading) {
    btn.dataset.originalText = btn.textContent;
    btn.textContent = 'Please wait…';
    btn.classList.add('loading');
  } else {
    btn.textContent = btn.dataset.originalText || btn.textContent;
    btn.classList.remove('loading');
  }
}

/* ── Login Form ───────────────────────────────────────────── */
function initLoginForm() {
  const form = document.getElementById('login-form');
  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearAlert(form);
    const btn = form.querySelector('[type=submit]');
    setBtnLoading(btn, true);

    try {
      const body = new FormData(form);
      const res  = await fetch(phpBase() + 'login.php', { method: 'POST', body });
      const data = await res.json();

      if (data.success) {
        setAlert(form, data.message, 'success');
        showToast(data.message, 'success');
        setTimeout(() => {
          window.location.href = data.redirect || 'index.html';
        }, 900);
      } else {
        setAlert(form, data.message, 'error');
        setBtnLoading(btn, false);
      }
    } catch (err) {
      setAlert(form, 'Network error. Please try again.', 'error');
      setBtnLoading(btn, false);
    }
  });
}

/* ── Registration Form ────────────────────────────────────── */
function initRegisterForm() {
  const form = document.getElementById('register-form');
  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearAlert(form);

    // Client-side password match check
    const pw  = form.querySelector('[name=password]').value;
    const cpw = form.querySelector('[name=confirm_password]').value;
    if (pw !== cpw) {
      setAlert(form, 'Passwords do not match.', 'error');
      return;
    }

    const btn = form.querySelector('[type=submit]');
    setBtnLoading(btn, true);

    try {
      const body = new FormData(form);
      const res  = await fetch(phpBase() + 'register.php', { method: 'POST', body });
      const data = await res.json();

      if (data.success) {
        setAlert(form, data.message, 'success');
        showToast('Registration successful! Redirecting…', 'success');
        setTimeout(() => {
          window.location.href = data.redirect || 'index.html';
        }, 1200);
      } else {
        setAlert(form, data.message, 'error');
        setBtnLoading(btn, false);
      }
    } catch (err) {
      setAlert(form, 'Network error. Please try again.', 'error');
      setBtnLoading(btn, false);
    }
  });
}

/* ── Contact Form ─────────────────────────────────────────── */
function initContactForm() {
  const form = document.getElementById('contact-form');
  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearAlert(form);
    const btn = form.querySelector('[type=submit]');
    setBtnLoading(btn, true);

    try {
      const body = new FormData(form);
      const res  = await fetch(phpBase() + 'contact.php', { method: 'POST', body });
      const data = await res.json();

      if (data.success) {
        form.reset();
        setAlert(form, data.message, 'success');
        showToast('Message sent! We will get back to you soon.', 'success');
      } else {
        setAlert(form, data.message, 'error');
      }
    } catch (err) {
      setAlert(form, 'Network error. Please try again.', 'error');
    }
    setBtnLoading(btn, false);
  });
}

/* ── Active Nav Link Highlight ────────────────────────────── */
function highlightActiveLink() {
  const currentPage = window.location.pathname.split('/').pop() || 'index.html';
  document.querySelectorAll('.navbar__links a').forEach(link => {
    const href = link.getAttribute('href') || '';
    if (href === currentPage || (currentPage === '' && href === 'index.html')) {
      link.classList.add('active');
    }
  });
}

/* ── Bootstrap ────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  updateNav();
  initHamburger();
  initLoginForm();
  initRegisterForm();
  initContactForm();
  highlightActiveLink();
});
