/**
 * Explore More Malaysia — Main Client-Side Script (BIT21503 Ch. 4 & Ch. 6)
 * Vanilla ES6+: DOM manipulation, accessible mobile nav, FAQ accordion,
 * client-side form validation, Open-Meteo weather fetch(), and Trip Planner REST API.
 */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
  initMobileNav();
  initFlashDismiss();
  initImageFallbacks();
  initScrollReveal();
  initFaqAccordion();
  initConfirmForms();
  initFormValidation();
  initWeatherWidget();
  initSaveTripButton();
  initSavedTripsManager();
});

/* --------------------------------------------------------------------------
   1. Accessible Mobile Navigation Toggle
   -------------------------------------------------------------------------- */
const initMobileNav = () => {
  const toggleBtn = document.getElementById('navToggle');
  const navMenu = document.getElementById('primaryNav');
  if (!toggleBtn || !navMenu) return;

  const closeMenu = () => {
    navMenu.classList.remove('is-open');
    toggleBtn.setAttribute('aria-expanded', 'false');
  };

  toggleBtn.addEventListener('click', () => {
    const isOpen = navMenu.classList.toggle('is-open');
    toggleBtn.setAttribute('aria-expanded', String(isOpen));
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && navMenu.classList.contains('is-open')) {
      closeMenu();
      toggleBtn.focus();
    }
  });
};

/* --------------------------------------------------------------------------
   2. Flash Message Banner Dismiss
   -------------------------------------------------------------------------- */
const initFlashDismiss = () => {
  const dismissButtons = document.querySelectorAll('.flash-dismiss');
  dismissButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const banner = btn.closest('.flash-banner');
      if (banner) {
        banner.remove();
      }
    });
  });
};

/* --------------------------------------------------------------------------
   3. Image Error Fallback Protection
   -------------------------------------------------------------------------- */
const initImageFallbacks = () => {
  const images = document.querySelectorAll('img[data-fallback]');
  images.forEach((img) => {
    img.addEventListener('error', () => {
      const fallback = img.getAttribute('data-fallback');
      if (fallback && img.dataset.fallbackApplied !== 'true') {
        img.dataset.fallbackApplied = 'true';
        img.src = fallback;
      }
    });
  });
};

/* --------------------------------------------------------------------------
   4. Scroll Reveal (IntersectionObserver respecting prefers-reduced-motion)
   -------------------------------------------------------------------------- */
const initScrollReveal = () => {
  const elements = document.querySelectorAll('.reveal');
  if (!elements.length) return;

  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (prefersReduced || typeof IntersectionObserver === 'undefined') {
    elements.forEach((el) => el.classList.add('is-visible'));
    return;
  }

  const observer = new IntersectionObserver(
    (entries, obs) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          obs.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.12 }
  );

  elements.forEach((el) => observer.observe(el));
};

/* --------------------------------------------------------------------------
   5. FAQ Accordion (contact.php)
   -------------------------------------------------------------------------- */
const initFaqAccordion = () => {
  const triggers = document.querySelectorAll('.faq-trigger');
  triggers.forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const item = trigger.closest('.faq-item');
      if (!item) return;
      const isOpen = item.classList.toggle('is-open');
      trigger.setAttribute('aria-expanded', String(isOpen));
    });
  });
};

/* --------------------------------------------------------------------------
   6. Accessible Confirmation Dialog on Destructive Forms
   -------------------------------------------------------------------------- */
const initConfirmForms = () => {
  const forms = document.querySelectorAll('form[data-confirm]');
  forms.forEach((form) => {
    form.addEventListener('submit', (event) => {
      const message = form.getAttribute('data-confirm') || 'Are you sure you want to continue?';
      if (!window.confirm(message)) {
        event.preventDefault();
      }
    });
  });
};

/* --------------------------------------------------------------------------
   7. Client-Side Form Validation (Register, Login, Contact, Post, Comment)
   -------------------------------------------------------------------------- */
const clearFieldError = (field) => {
  field.classList.remove('is-invalid');
  field.removeAttribute('aria-invalid');
  const group = field.closest('.form-group') || field.parentElement;
  if (!group) return;
  const existing = group.querySelector('.field-error[data-js-error="true"]');
  if (existing) {
    existing.remove();
  }
};

const showFieldError = (field, message) => {
  clearFieldError(field);
  field.classList.add('is-invalid');
  field.setAttribute('aria-invalid', 'true');
  const group = field.closest('.form-group') || field.parentElement;
  if (!group) return;
  const errorEl = document.createElement('span');
  errorEl.className = 'field-error';
  errorEl.dataset.jsError = 'true';
  errorEl.setAttribute('role', 'alert');
  errorEl.textContent = message;
  group.appendChild(errorEl);
};

const isValidEmail = (email) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);

const initFormValidation = () => {
  const forms = document.querySelectorAll('form[data-validate]');
  forms.forEach((form) => {
    const type = form.getAttribute('data-validate');

    form.querySelectorAll('input, textarea, select').forEach((input) => {
      input.addEventListener('input', () => clearFieldError(input));
      input.addEventListener('change', () => clearFieldError(input));
    });

    form.addEventListener('submit', (event) => {
      let firstInvalid = null;
      const fail = (field, message) => {
        if (!field) return;
        showFieldError(field, message);
        if (!firstInvalid) {
          firstInvalid = field;
        }
      };

      if (type === 'register') {
        const username = form.querySelector('[name="username"]');
        const email = form.querySelector('[name="email"]');
        const password = form.querySelector('[name="password"]');
        const confirmPw = form.querySelector('[name="confirm_password"]');

        if (username && username.value.trim().length < 3) {
          fail(username, 'Username must be at least 3 characters long.');
        }
        if (email && !isValidEmail(email.value.trim())) {
          fail(email, 'Please enter a valid email address.');
        }
        if (password && password.value.length < 8) {
          fail(password, 'Password must be at least 8 characters long.');
        }
        if (confirmPw && password && confirmPw.value !== password.value) {
          fail(confirmPw, 'Passwords do not match.');
        }
      } else if (type === 'login') {
        const email = form.querySelector('[name="email"]');
        const password = form.querySelector('[name="password"]');

        if (email && !isValidEmail(email.value.trim())) {
          fail(email, 'Please enter a valid email address.');
        }
        if (password && password.value.trim() === '') {
          fail(password, 'Please enter your password.');
        }
      } else if (type === 'contact') {
        const name = form.querySelector('[name="name"]');
        const email = form.querySelector('[name="email"]');
        const subject = form.querySelector('[name="subject"]');
        const message = form.querySelector('[name="message"]');

        if (name && name.value.trim().length < 2) {
          fail(name, 'Please enter your name (at least 2 characters).');
        }
        if (email && !isValidEmail(email.value.trim())) {
          fail(email, 'Please provide a valid email address so we can reply.');
        }
        if (subject && subject.value.trim().length < 3) {
          fail(subject, 'Please enter a short subject.');
        }
        if (message && message.value.trim().length < 15) {
          fail(message, 'Message must be at least 15 characters long.');
        }
      } else if (type === 'post') {
        const title = form.querySelector('[name="title"]');
        const location = form.querySelector('[name="location_name"]');
        const state = form.querySelector('[name="state"]');
        const category = form.querySelector('[name="category_id"]');
        const budget = form.querySelector('[name="est_budget"]');
        const duration = form.querySelector('[name="duration_days"]');
        const lat = form.querySelector('[name="latitude"]');
        const lng = form.querySelector('[name="longitude"]');
        const content = form.querySelector('[name="content"]');
        const cover = form.querySelector('[name="cover_image"]');

        if (title && title.value.trim().length < 5) {
          fail(title, 'Article title must be at least 5 characters.');
        }
        if (location && location.value.trim().length < 2) {
          fail(location, 'Please specify the destination or eatery location.');
        }
        if (state && state.value.trim() === '') {
          fail(state, 'Please select a Malaysian state.');
        }
        if (category && Number(category.value) <= 0) {
          fail(category, 'Please select a category.');
        }
        if (budget) {
          const budgetVal = Number(budget.value);
          if (budget.value.trim() === '' || Number.isNaN(budgetVal) || budgetVal < 0) {
            fail(budget, 'Estimated budget must be RM 0 or higher.');
          }
        }
        if (duration) {
          const days = Number(duration.value);
          if (!Number.isInteger(days) || days < 1 || days > 30) {
            fail(duration, 'Trip duration must be between 1 and 30 days.');
          }
        }
        if (lat && lat.value.trim() !== '') {
          const latVal = Number(lat.value);
          if (Number.isNaN(latVal) || latVal < -90 || latVal > 90) {
            fail(lat, 'Latitude must be between -90 and 90.');
          }
        }
        if (lng && lng.value.trim() !== '') {
          const lngVal = Number(lng.value);
          if (Number.isNaN(lngVal) || lngVal < -180 || lngVal > 180) {
            fail(lng, 'Longitude must be between -180 and 180.');
          }
        }
        if (content && content.value.trim().length < 40) {
          fail(content, 'Article content should be at least 40 characters long.');
        }
        if (cover && cover.files && cover.files.length > 0) {
          const file = cover.files[0];
          const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
          if (!allowedTypes.includes(file.type)) {
            fail(cover, 'Cover image must be JPG, PNG, or WEBP.');
          } else if (file.size > 2 * 1024 * 1024) {
            fail(cover, 'Cover image must be 2MB or smaller.');
          }
        }
      } else if (type === 'profile') {
        const username = form.querySelector('[name="username"]');
        const avatar = form.querySelector('[name="avatar"]');

        if (username && username.value.trim().length < 3) {
          fail(username, 'Display name must be at least 3 characters.');
        }
        if (avatar && avatar.files && avatar.files.length > 0) {
          const file = avatar.files[0];
          const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
          if (!allowedTypes.includes(file.type)) {
            fail(avatar, 'Avatar must be JPG, PNG, or WEBP.');
          } else if (file.size > 2 * 1024 * 1024) {
            fail(avatar, 'Avatar image must be 2MB or smaller.');
          }
        }
      } else if (type === 'comment') {
        const checkedRating = form.querySelector('input[name="rating"]:checked');
        const ratingContainer = form.querySelector('.star-radio-group');
        const commentText = form.querySelector('[name="comment_text"]');

        if (!checkedRating) {
          fail(ratingContainer || form.querySelector('input[name="rating"]'), 'Please choose a star rating (1 to 5).');
        }
        if (commentText && commentText.value.trim().length < 5) {
          fail(commentText, 'Comment must be at least 5 characters long.');
        }
      } else if (type === 'category') {
        const name = form.querySelector('[name="name"]');
        const desc = form.querySelector('[name="description"]');

        if (name && name.value.trim().length < 2) {
          fail(name, 'Category name must be at least 2 characters.');
        }
        if (desc && desc.value.trim().length < 10) {
          fail(desc, 'Description must be at least 10 characters.');
        }
      }

      if (firstInvalid) {
        event.preventDefault();
        if (typeof firstInvalid.focus === 'function') {
          firstInvalid.focus();
        }
      }
    });
  });
};

/* --------------------------------------------------------------------------
   8. Third-Party Weather API Consumption — Open-Meteo (post.php, Ch. 6)
   -------------------------------------------------------------------------- */
const initWeatherWidget = () => {
  const widget = document.getElementById('weatherWidget');
  if (!widget) return;

  const { lat, lng, location } = widget.dataset;
  const outputEl = widget.querySelector('[data-weather-output]');
  if (!lat || !lng || !outputEl) return;

  const url = `https://api.open-meteo.com/v1/forecast?latitude=${encodeURIComponent(lat)}&longitude=${encodeURIComponent(lng)}&current=temperature_2m,wind_speed_10m`;

  fetch(url)
    .then((response) => {
      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }
      return response.json();
    })
    .then((data) => {
      const current = data?.current;
      if (!current || typeof current.temperature_2m !== 'number') {
        throw new Error('Weather payload missing current metrics');
      }
      const temp = current.temperature_2m.toFixed(1);
      const wind = typeof current.wind_speed_10m === 'number'
        ? current.wind_speed_10m.toFixed(1)
        : '—';
      outputEl.textContent = `${temp}°C · Wind ${wind} km/h${location ? ` (${location})` : ''}`;
      widget.classList.remove('is-error');
    })
    .catch(() => {
      widget.classList.add('is-error');
      outputEl.textContent = 'Live weather temporarily unavailable — check back shortly.';
    });
};

/* --------------------------------------------------------------------------
   9. AJAX "Save to Trip Plan" Toggle Button (post.php -> api/saved_trips.php)
   -------------------------------------------------------------------------- */
const initSaveTripButton = () => {
  const btn = document.getElementById('saveTripBtn');
  if (!btn) return;

  const statusEl = document.getElementById('saveTripStatus');
  const setStatus = (msg) => {
    if (statusEl) {
      statusEl.textContent = msg;
    }
  };

  btn.addEventListener('click', async () => {
    const postId = Number(btn.dataset.postId || 0);
    const savedId = Number(btn.dataset.savedId || 0);
    if (postId <= 0) return;

    btn.disabled = true;

    try {
      if (savedId > 0) {
        const res = await fetch(`api/saved_trips.php?id=${encodeURIComponent(savedId)}`, {
          method: 'DELETE',
          headers: { Accept: 'application/json' },
        });

        if (res.status === 401) {
          window.location.href = `login.php?next=${encodeURIComponent(`post.php?id=${postId}`)}`;
          return;
        }

        if (res.status === 204 || res.ok) {
          btn.dataset.savedId = '0';
          btn.classList.remove('btn-saved');
          btn.classList.add('btn-accent');
          btn.setAttribute('aria-pressed', 'false');
          btn.textContent = 'Save to Trip Plan';
          setStatus('Removed from your Trip Planner.');
        } else {
          const err = await res.json().catch(() => ({}));
          setStatus(err.error || 'Could not remove saved trip.');
        }
      } else {
        const res = await fetch('api/saved_trips.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
          },
          body: JSON.stringify({
            post_id: postId,
            trip_note: 'Added from destination guide — add your travel dates and checklist.',
          }),
        });

        if (res.status === 401) {
          window.location.href = `login.php?next=${encodeURIComponent(`post.php?id=${postId}`)}`;
          return;
        }

        const data = await res.json().catch(() => ({}));
        if (res.status === 201 && data.saved_id) {
          btn.dataset.savedId = String(data.saved_id);
          btn.classList.remove('btn-accent');
          btn.classList.add('btn-saved');
          btn.setAttribute('aria-pressed', 'true');
          btn.textContent = 'Saved in Trip Plan ✓';
          setStatus('Saved! Manage notes anytime in your Trip Planner.');
        } else {
          setStatus(data.error || 'Could not save destination right now.');
        }
      }
    } catch {
      setStatus('Network error while connecting to Trip Planner API.');
    } finally {
      btn.disabled = false;
    }
  });
};

/* --------------------------------------------------------------------------
   10. Trip Planner Manager (saved-trips.php -> GET/PUT/DELETE api/saved_trips.php)
   -------------------------------------------------------------------------- */
const formatRM = (amount) => {
  const num = Number(amount) || 0;
  return `RM ${num.toLocaleString('en-MY', {
    minimumFractionDigits: num % 1 === 0 ? 0 : 2,
    maximumFractionDigits: 2,
  })}`;
};

const initSavedTripsManager = () => {
  const app = document.getElementById('savedTripsApp');
  if (!app) return;

  const listEl = document.getElementById('savedTripsList');
  const countEl = document.getElementById('tripCountStat');
  const budgetEl = document.getElementById('tripBudgetStat');
  const daysEl = document.getElementById('tripDaysStat');
  const feedbackEl = document.getElementById('tripApiFeedback');

  const showFeedback = (type, message) => {
    if (!feedbackEl) return;
    feedbackEl.textContent = message;
    feedbackEl.className = `flash-banner flash-${type}`;
    feedbackEl.hidden = false;
  };

  let trips = [];

  const renderStats = () => {
    const totalBudget = trips.reduce((sum, item) => sum + (Number(item.est_budget) || 0), 0);
    const totalDays = trips.reduce((sum, item) => sum + (Number(item.duration_days) || 0), 0);
    if (countEl) countEl.textContent = String(trips.length);
    if (budgetEl) budgetEl.textContent = formatRM(totalBudget);
    if (daysEl) daysEl.textContent = `${totalDays} ${totalDays === 1 ? 'day' : 'days'}`;
  };

  const renderTrips = () => {
    if (!listEl) return;
    listEl.textContent = '';
    renderStats();

    if (trips.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'empty-state';
      const heading = document.createElement('h2');
      heading.textContent = 'Your Trip Bucket List is empty';
      const para = document.createElement('p');
      para.textContent = 'Browse Malaysian destinations and click "Save to Trip Plan" to start building your itinerary.';
      const link = document.createElement('a');
      link.href = 'explore.php';
      link.className = 'btn btn-accent';
      link.textContent = 'Explore Destinations';
      empty.append(heading, para, link);
      listEl.appendChild(empty);
      return;
    }

    const grid = document.createElement('div');
    grid.className = 'trip-list';

    trips.forEach((trip) => {
      const { saved_id, post_id, title, state, est_budget, duration_days, cover_image, trip_note } = trip;

      const card = document.createElement('article');
      card.className = 'trip-card';
      card.dataset.savedId = String(saved_id);

      const media = document.createElement('a');
      media.href = `post.php?id=${encodeURIComponent(post_id)}`;
      media.className = 'trip-card-media';
      const img = document.createElement('img');
      img.src = cover_image || 'assets/images/placeholder-cover.svg';
      img.alt = `${title} in ${state}`;
      img.loading = 'lazy';
      img.addEventListener('error', () => {
        if (img.dataset.fallbackApplied !== 'true') {
          img.dataset.fallbackApplied = 'true';
          img.src = 'assets/images/placeholder-cover.svg';
        }
      });
      media.appendChild(img);

      const body = document.createElement('div');
      body.className = 'trip-card-body';

      const meta = document.createElement('div');
      meta.className = 'card-meta';
      const stateSpan = document.createElement('span');
      stateSpan.className = 'state-tag';
      stateSpan.textContent = state;
      const budgetSpan = document.createElement('span');
      budgetSpan.className = 'badge badge-soft';
      budgetSpan.textContent = `${formatRM(est_budget)} · ${duration_days}D`;
      meta.append(stateSpan, budgetSpan);

      const heading = document.createElement('h2');
      heading.className = 'post-card-title';
      const titleLink = document.createElement('a');
      titleLink.href = `post.php?id=${encodeURIComponent(post_id)}`;
      titleLink.textContent = title;
      heading.appendChild(titleLink);

      const noteGroup = document.createElement('div');
      noteGroup.className = 'form-group';
      const label = document.createElement('label');
      const noteInputId = `tripNote_${saved_id}`;
      label.setAttribute('for', noteInputId);
      label.className = 'form-label';
      label.textContent = 'Personal Trip Note';

      const textarea = document.createElement('textarea');
      textarea.id = noteInputId;
      textarea.className = 'form-control';
      textarea.rows = 2;
      textarea.maxLength = 255;
      textarea.value = trip_note || '';
      textarea.placeholder = 'Add travel dates, companions, or must-try dishes...';
      noteGroup.append(label, textarea);

      const actions = document.createElement('div');
      actions.className = 'trip-card-actions';

      const saveBtn = document.createElement('button');
      saveBtn.type = 'button';
      saveBtn.className = 'btn btn-primary btn-sm';
      saveBtn.textContent = 'Save Note';
      saveBtn.addEventListener('click', async () => {
        const updatedNote = textarea.value.trim();
        saveBtn.disabled = true;
        try {
          const res = await fetch(`api/saved_trips.php?id=${encodeURIComponent(saved_id)}`, {
            method: 'PUT',
            headers: {
              'Content-Type': 'application/json',
              Accept: 'application/json',
            },
            body: JSON.stringify({ trip_note: updatedNote }),
          });
          const payload = await res.json().catch(() => ({}));
          if (res.ok) {
            trip.trip_note = updatedNote;
            showFeedback('success', `Updated trip note for "${title}".`);
          } else {
            showFeedback('error', payload.error || 'Could not update trip note.');
          }
        } catch {
          showFeedback('error', 'Network error while updating trip note.');
        } finally {
          saveBtn.disabled = false;
        }
      });

      const removeBtn = document.createElement('button');
      removeBtn.type = 'button';
      removeBtn.className = 'btn btn-danger btn-sm';
      removeBtn.textContent = 'Remove Trip';
      removeBtn.addEventListener('click', async () => {
        if (!window.confirm(`Remove "${title}" from your Trip Planner?`)) return;
        removeBtn.disabled = true;
        try {
          const res = await fetch(`api/saved_trips.php?id=${encodeURIComponent(saved_id)}`, {
            method: 'DELETE',
            headers: { Accept: 'application/json' },
          });
          if (res.status === 204 || res.ok) {
            trips = trips.filter((item) => item.saved_id !== saved_id);
            renderTrips();
            showFeedback('info', `Removed "${title}" from your Trip Bucket List.`);
          } else {
            const payload = await res.json().catch(() => ({}));
            showFeedback('error', payload.error || 'Could not remove saved trip.');
          }
        } catch {
          showFeedback('error', 'Network error while removing trip.');
        } finally {
          removeBtn.disabled = false;
        }
      });

      actions.append(saveBtn, removeBtn);
      body.append(meta, heading, noteGroup, actions);
      card.append(media, body);
      grid.appendChild(card);
    });

    listEl.appendChild(grid);
  };

  const loadTrips = async () => {
    try {
      const res = await fetch('api/saved_trips.php', {
        headers: { Accept: 'application/json' },
      });
      if (res.status === 401) {
        window.location.href = 'login.php?next=saved-trips.php';
        return;
      }
      if (!res.ok) {
        throw new Error(`HTTP ${res.status}`);
      }
      const data = await res.json();
      trips = Array.isArray(data.trips) ? data.trips : [];
      renderTrips();
    } catch {
      showFeedback('error', 'Failed to load your saved trips from api/saved_trips.php.');
    }
  };

  const quickForm = document.getElementById('quickAddTripForm');
  if (quickForm) {
    quickForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      const postSelect = document.getElementById('quickPostId');
      const noteInput = document.getElementById('quickTripNote');
      const submitBtn = document.getElementById('quickAddTripBtn');
      const postId = Number(postSelect ? postSelect.value : 0);
      const tripNote = noteInput ? noteInput.value.trim() : '';

      if (postId <= 0) {
        showFeedback('warning', 'Please choose a destination from the dropdown first.');
        if (postSelect) postSelect.focus();
        return;
      }

      if (submitBtn) submitBtn.disabled = true;
      try {
        const res = await fetch('api/saved_trips.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
          },
          body: JSON.stringify({ post_id: postId, trip_note: tripNote }),
        });

        if (res.status === 401) {
          window.location.href = 'login.php?next=saved-trips.php';
          return;
        }

        const payload = await res.json().catch(() => ({}));
        if (res.status === 201 && payload.trip) {
          trips.unshift(payload.trip);
          renderTrips();
          quickForm.reset();
          showFeedback('success', `Added "${payload.trip.title}" to your Trip Bucket List.`);
        } else {
          showFeedback('error', payload.error || 'Could not add destination.');
        }
      } catch {
        showFeedback('error', 'Network error while saving destination.');
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }

  loadTrips();
};
