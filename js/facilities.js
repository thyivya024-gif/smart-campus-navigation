
 // =========================================================
 // MSU CAMPUS NAVIGATOR - FACILITIES FILTERS AND FEEDBACK FORM
 // =========================================================
document.addEventListener('DOMContentLoaded', () => {
  const filters = document.getElementById('facilityCategoryFilters');
  const grid = document.getElementById('facilitiesGrid');
  const message = document.getElementById('facilityResultsMessage');
  const form = document.getElementById('feedbackForm');
  const status = document.getElementById('feedbackStatus');

  if (typeof MSU_CAMPUS_DESTINATIONS === 'undefined') return;

  const places = MSU_CAMPUS_DESTINATIONS;
  let activeCategory = 'all';

  const escapeHTML = (value) =>
    String(value ?? '').replace(/[&<>"']/g, c => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;'
    }[c]));

  const iconFor = (category) => ({
    food: '🍽️',
    shops: '🛍️',
    facilities: '🏛️',
    sports: '⚽',
    parking: '🅿️',
    student: '🎓'
  }[category] || '📍');

  function renderFacilities() {
    const list = activeCategory === 'all'
      ? places
      : places.filter(place => place.category === activeCategory);

    grid.innerHTML = list.map(place => `
      <article class="place-card">
        <div class="place-image-wrap">
          <img
            class="place-image"
            src="${escapeHTML(place.image || '')}"
            alt="${escapeHTML(place.name)}"
            loading="lazy"
            onerror="this.style.display='none';this.nextElementSibling.hidden=false"
          >
          <div class="place-image-fallback" hidden>
            ${iconFor(place.category)}
          </div>
          <span class="place-category">
            ${iconFor(place.category)} ${escapeHTML(place.categoryLabel)}
          </span>
        </div>

        <div class="place-card-body">
          <h3>${escapeHTML(place.name)}</h3>
          <p class="place-location">
            <span>📍</span>${escapeHTML(place.location)}
          </p>
          <p class="place-description">
            ${escapeHTML(place.description)}
          </p>
          <div class="place-card-actions">
            <a class="card-details-button" href="explore.html">
              Explore destination
            </a>
          </div>
        </div>
      </article>
    `).join('');

    message.textContent = `${
      list.length
    } ${
      activeCategory === 'all'
        ? 'campus destinations'
        : getCampusCategoryLabel(activeCategory).toLowerCase() +
          ' destination(s)'
    } displayed.`;
  }

  // Facility category filters
  if (filters && grid && message) {
    filters.addEventListener('click', event => {
      const button = event.target.closest('button[data-category]');
      if (!button) return;

      activeCategory = button.dataset.category;

      filters.querySelectorAll('button[data-category]').forEach(item => {
        const selected = item === button;
        item.classList.toggle('active', selected);
        item.setAttribute('aria-pressed', String(selected));
      });

      renderFacilities();
    });

    renderFacilities();
  }

  // Feedback form
  if (form && status) {
    const nameInput = document.getElementById('feedbackName');
    const emailInput = document.getElementById('feedbackEmail');
    const topicInput = document.getElementById('feedbackTopic');
    const messageInput = document.getElementById('feedbackMessage');

    form.addEventListener('submit', event => {
      event.preventDefault();

      status.textContent = '';
      status.className = '';

      const name = nameInput.value.trim();
      const email = emailInput.value.trim();
      const topic = topicInput.value;
      const feedback = messageInput.value.trim();

      // Validate required fields
      if (!name || !email || !topic || !feedback) {
        status.textContent =
          'Please complete every field before submitting.';
        status.classList.add('feedback-error');

        const firstMissing = [
          nameInput,
          emailInput,
          topicInput,
          messageInput
        ].find(input => !input.value.trim());

        firstMissing?.focus();
        return;
      }

      // Validate email format
      const emailLooksValid =
        /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);

      if (!emailLooksValid) {
        status.textContent =
          'Please enter a valid email address, for example student@example.com.';
        status.classList.add('feedback-error');
        emailInput.focus();
        return;
      }

      // Require at least 10 characters in the feedback
      if (feedback.length < 10) {
        status.textContent =
          'Please provide a little more detail (at least 10 characters).';
        status.classList.add('feedback-error');
        messageInput.focus();
        return;
      }

      // Show confirmation without resetting the form
      status.textContent =
        `Thank you, ${name}! Your feedback has been received successfully. ` +
        'This is a prototype demonstration; no information has been sent to a server.';

      status.classList.remove('feedback-error');
      status.classList.add('feedback-success');

      status.setAttribute('role', 'status');
      status.setAttribute('aria-live', 'polite');
    });

    // Clear old messages when the user edits the form
    form.addEventListener('input', () => {
      status.textContent = '';
      status.className = '';
    });

    // Clear messages when the user clicks Clear Form
    form.addEventListener('reset', () => {
      status.textContent = '';
      status.className = '';
    });
  }
});
