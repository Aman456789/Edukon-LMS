/**
 * course-search.js
 * ─────────────────────────────────────────────────────────────
 * Drives the courses.html page:
 *  - Fetches courses + categories from php/courses.php via AJAX.
 *  - Populates the category filter <select> dynamically.
 *  - Renders course cards into #course-grid.
 *  - Live search by typing in #search-input (debounced).
 *  - Filter by category via #category-filter <select>.
 * ─────────────────────────────────────────────────────────────
 */

(function () {
  'use strict';

  // ── DOM refs ──────────────────────────────────────────────
  const searchInput    = document.getElementById('search-input');
  const categoryFilter = document.getElementById('category-filter');
  const courseGrid     = document.getElementById('course-grid');
  const countLabel     = document.getElementById('course-count');
  const loaderEl       = document.getElementById('courses-loader');
  const errorEl        = document.getElementById('courses-error');

  if (!courseGrid) return; // Not on courses page

  // ── State ─────────────────────────────────────────────────
  let debounceTimer = null;

  // ── Emoji fallback map by category slug ───────────────────
  const categoryEmoji = {
    'web-development':  '💻',
    'data-science':     '📊',
    'ui-ux-design':     '🎨',
    'digital-marketing':'📣',
  };

  // ── Render course cards ───────────────────────────────────
  function renderCourses(courses) {
    courseGrid.innerHTML = '';

    if (courses.length === 0) {
      courseGrid.innerHTML = `
        <div class="empty-state" style="grid-column:1/-1;">
          <div class="empty-state__icon">🔍</div>
          <h3 class="empty-state__title">No courses found</h3>
          <p class="empty-state__text">Try adjusting your search or filter.</p>
        </div>`;
      return;
    }

    courses.forEach(course => {
      const emoji  = categoryEmoji[course.category_slug] || '📚';
      const price  = '₹' + parseFloat(course.price_inr).toLocaleString('en-IN', { minimumFractionDigits: 0 });
      const desc   = course.about_course.length > 110
                     ? course.about_course.substring(0, 110) + '…'
                     : course.about_course;

      // Build thumb HTML: use img if image_path is a real image, else emoji fallback
      const thumbHTML = `
        <div class="course-card__thumb">
          <span class="course-card__thumb-fallback">${emoji}</span>
          <span class="course-card__badge">${escapeHTML(course.category_name)}</span>
        </div>`;

      const card = document.createElement('article');
      card.className = 'course-card';
      card.innerHTML = `
        ${thumbHTML}
        <div class="course-card__body">
          <p class="course-card__category">${escapeHTML(course.category_name)}</p>
          <h3 class="course-card__title">${escapeHTML(course.title)}</h3>
          <p class="course-card__desc">${escapeHTML(desc)}</p>
          <div class="course-card__footer">
            <div class="course-card__price">${price} <span>INR</span></div>
            <a href="course-details.php?slug=${encodeURIComponent(course.slug)}"
               class="btn btn-primary btn-sm">View Course</a>
          </div>
        </div>`;

      courseGrid.appendChild(card);
    });
  }

  // ── Populate category dropdown ────────────────────────────
  function renderCategoryFilter(categories) {
    // Keep the "All Categories" option, remove old dynamic options
    while (categoryFilter.options.length > 1) {
      categoryFilter.remove(1);
    }
    categories.forEach(cat => {
      const opt = document.createElement('option');
      opt.value       = cat.slug;
      opt.textContent = cat.name;
      categoryFilter.appendChild(opt);
    });
  }

  // ── Fetch from server ─────────────────────────────────────
  async function fetchCourses() {
    showLoader(true);
    hideError();

    const search   = (searchInput  ? searchInput.value.trim()   : '');
    const category = (categoryFilter ? categoryFilter.value.trim() : '');

    const params = new URLSearchParams();
    if (search)   params.set('search',   search);
    if (category) params.set('category', category);

    const url = 'php/courses.php' + (params.toString() ? '?' + params.toString() : '');

    try {
      const res  = await fetch(url, { cache: 'no-store' });
      if (!res.ok) throw new Error('Server error: ' + res.status);
      const data = await res.json();

      if (!data.success) throw new Error(data.message || 'Unknown error');

      // Only populate categories on the first load (when no filter is active)
      if (!search && !category) {
        renderCategoryFilter(data.categories);
      }

      if (countLabel) {
        const n = data.count;
        countLabel.textContent = n + ' course' + (n !== 1 ? 's' : '') + ' found';
      }

      renderCourses(data.courses);
    } catch (err) {
      showError('Could not load courses: ' + err.message);
    } finally {
      showLoader(false);
    }
  }

  // ── UI helpers ────────────────────────────────────────────
  function showLoader(visible) {
    if (loaderEl)  loaderEl.style.display  = visible ? 'block' : 'none';
    if (courseGrid) courseGrid.style.display = visible ? 'none'  : 'grid';
  }

  function showError(msg) {
    if (errorEl) {
      errorEl.textContent = msg;
      errorEl.style.display = 'block';
    }
  }

  function hideError() {
    if (errorEl) errorEl.style.display = 'none';
  }

  // ── XSS prevention ───────────────────────────────────────
  function escapeHTML(str) {
    if (typeof str !== 'string') return '';
    return str
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // ── Event listeners ───────────────────────────────────────
  if (searchInput) {
    searchInput.addEventListener('input', () => {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(fetchCourses, 380);
    });
  }

  if (categoryFilter) {
    categoryFilter.addEventListener('change', fetchCourses);
  }

  // ── Initial load ──────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', fetchCourses);

})();
