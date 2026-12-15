
/* =========================================================
   MSU CAMPUS NAVIGATOR - EXPLORE AND SIMULATED NAVIGATION
   Member 3 implementation.
   Map positions and routes are illustrative.
   ========================================================= */

document.addEventListener('DOMContentLoaded', () => {
  const results = document.getElementById('destinationResults');
  const resultsMessage = document.getElementById('destinationResultsMessage');
  const map = document.getElementById('campusMap');

  const startSelect = document.getElementById('startLocation');
  const endSelect = document.getElementById('endLocation');

  const routeInfo = document.getElementById('routeInfo');
  const instructions = document.getElementById('navigationInstructions');

  const startButton = document.getElementById('startNavigation');
  const previousButton = document.getElementById('previousStep');
  const nextButton = document.getElementById('nextStep');
  const endButton = document.getElementById('endNavigation');

  // Stop only if essential page elements or destination data are missing.
  if (
    !results ||
    !map ||
    !startSelect ||
    !endSelect ||
    !routeInfo ||
    !instructions ||
    !startButton ||
    !previousButton ||
    !nextButton ||
    !endButton ||
    typeof MSU_CAMPUS_DESTINATIONS === 'undefined'
  ) {
    console.error(
      'Campus Navigator could not initialize. Check the HTML element IDs and js/data.js.'
    );
    return;
  }

  const places = MSU_CAMPUS_DESTINATIONS;

  let selectedPlaceId = '';
  let routeSteps = [];
  let currentStep = -1;

  // Safely display text in generated HTML.
  const escapeHTML = (value) =>
    String(value ?? '').replace(/[&<>"']/g, character => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;'
    })[character]);

  // Destination category icons.
  const iconFor = (category) => ({
    food: '🍽️',
    shops: '🛍️',
    facilities: '🏛️',
    sports: '⚽',
    parking: '🅿️',
    student: '🎓'
  }[category] || '📍');


  // =========================================================
  // DESTINATION CARDS
  // =========================================================

  function cardHTML(place) {
    return `
      <article
        class="place-card"
        data-place-id="${escapeHTML(place.id)}"
      >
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
            ${iconFor(place.category)}
            ${escapeHTML(place.categoryLabel)}
          </span>
        </div>

        <div class="place-card-body">
          <h3>${escapeHTML(place.name)}</h3>

          <p class="place-location">
            <span>📍</span>
            ${escapeHTML(place.location)}
          </p>

          <p class="place-description">
            ${escapeHTML(place.description)}
          </p>

          <div class="place-card-actions">
            <button
              type="button"
              class="card-details-button"
              data-action="select"
              data-id="${escapeHTML(place.id)}"
            >
              Show on map
            </button>

            <button
              type="button"
              class="card-map-button"
              data-action="route"
              data-id="${escapeHTML(place.id)}"
            >
              Set destination
            </button>
          </div>
        </div>
      </article>
    `;
  }


  function renderResults() {
    results.innerHTML = places.map(cardHTML).join('');

    if (resultsMessage) {
      resultsMessage.textContent =
        `${places.length} campus destinations are available. ` +
        'Select a destination to view its illustrative map marker.';
    }
  }


  // =========================================================
  // ROUTE LOCATION DROPDOWNS
  // =========================================================

  function fillLocationOptions() {
    const options = places.map(place => `
      <option value="${escapeHTML(place.id)}">
        ${escapeHTML(place.name)}
      </option>
    `).join('');

    startSelect.insertAdjacentHTML('beforeend', options);
    endSelect.insertAdjacentHTML('beforeend', options);
  }


  // =========================================================
  // SIMULATED CAMPUS MAP
  // =========================================================

  function renderMap() {
    const blocks = [
      ['Main Campus', 8, 13, 19, 23],
      ['U-Plaza', 35, 8, 18, 20],
      ['Management Tower', 66, 12, 21, 22],
      ['Student Services', 13, 52, 21, 22],
      ['Sports Area', 43, 55, 18, 21],
      ['Residence', 70, 53, 19, 22]
    ];

    const blockHTML = blocks.map(
      ([label, x, y, width, height]) => `
        <div
          class="map-building"
          style="left:${x}%;top:${y}%;width:${width}%;height:${height}%"
        >
          <span>${label}</span>
        </div>
      `
    ).join('');

    const roads = `
      <div class="map-road map-road-horizontal road-one"></div>
      <div class="map-road map-road-horizontal road-two"></div>
      <div class="map-road map-road-vertical road-three"></div>
      <div class="map-road map-road-vertical road-four"></div>
      <div class="map-path map-path-one"></div>
      <div class="map-path map-path-two"></div>
    `;

    const markers = places.map((place, index) => {
      // Illustrative positions only, not verified campus coordinates.
      const x = 8 + ((index * 37 + 13) % 82);
      const y = 13 + ((index * 23 + 9) % 72);

      const selectedClass =
        place.id === selectedPlaceId ? ' selected' : '';

      return `
        <button
          type="button"
          class="map-marker${selectedClass}"
          data-map-id="${escapeHTML(place.id)}"
          style="left:${x}%;top:${y}%"
          aria-label="Show ${escapeHTML(place.name)} on map"
          title="${escapeHTML(place.name)}"
        >
          <span>${iconFor(place.category)}</span>
        </button>
      `;
    }).join('');

    map.innerHTML = `
      <div
        class="map-schematic"
        aria-label="Illustrative campus schematic"
      >
        ${roads}
        ${blockHTML}
        ${markers}

        <div class="map-compass" aria-hidden="true">
          N<br>↑
        </div>

        <div class="map-legend">
          <span>● Destination</span>
          <span>━ Illustrative road</span>
        </div>
      </div>
    `;

    if (routeSteps.length && currentStep >= 0) {
      drawRouteLine();
    }
  }


  // =========================================================
  // DRAW SIMULATED ROUTE ON MAP
  // =========================================================

  function drawRouteLine() {
    const schematic = map.querySelector('.map-schematic');

    if (!schematic) return;

    schematic
      .querySelectorAll('.active-route-line')
      .forEach(element => element.remove());

    const startMarker = Array.from(
      schematic.querySelectorAll('[data-map-id]')
    ).find(marker => marker.dataset.mapId === startSelect.value);

    const endMarker = Array.from(
      schematic.querySelectorAll('[data-map-id]')
    ).find(marker => marker.dataset.mapId === endSelect.value);

    if (!startMarker || !endMarker) return;

    const start = {
      x: parseFloat(startMarker.style.left),
      y: parseFloat(startMarker.style.top)
    };

    const end = {
      x: parseFloat(endMarker.style.left),
      y: parseFloat(endMarker.style.top)
    };

    const dx = end.x - start.x;
    const dy = end.y - start.y;

    const length = Math.sqrt(dx * dx + dy * dy);
    const angle = Math.atan2(dy, dx) * 180 / Math.PI;

    const line = document.createElement('div');

    line.className = 'active-route-line';
    line.style.left = `${start.x}%`;
    line.style.top = `${start.y}%`;
    line.style.width = `${length}%`;
    line.style.transform = `rotate(${angle}deg)`;

    schematic.appendChild(line);
  }


  // =========================================================
  // SELECT A DESTINATION
  // =========================================================

  function selectPlace(id, scrollToRoute = false) {
    const place = places.find(item => item.id === id);

    if (!place) return;

    selectedPlaceId = id;
    endSelect.value = id;

    renderMap();

    map.querySelectorAll('.map-marker').forEach(marker => {
      marker.classList.toggle(
        'selected',
        marker.dataset.mapId === id
      );
    });

    results.querySelectorAll('.place-card').forEach(card => {
      card.classList.toggle(
        'selected-place-card',
        card.dataset.placeId === id
      );
    });

    if (resultsMessage) {
      resultsMessage.textContent =
        `${place.name} selected. Location shown as ` +
        `"${place.location}"; map position is illustrative.`;
    }

    if (scrollToRoute) {
      document.getElementById('route-heading')?.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
      });
    }
  }


  // =========================================================
  // BUILD A SIMULATED ROUTE
  // =========================================================

  function buildRoute() {
    const start = places.find(
      place => place.id === startSelect.value
    );

    const end = places.find(
      place => place.id === endSelect.value
    );

    if (!start || !end) {
      routeInfo.innerHTML = `
        <h3>Your Route</h3>
        <p>Please choose both a starting point and a destination.</p>
      `;

      instructions.innerHTML = `
        <h3>Step-by-Step Instructions</h3>
        <p>Choose both locations to prepare a simulated route.</p>
      `;

      return false;
    }

    if (start.id === end.id) {
      routeInfo.innerHTML = `
        <h3>Your Route</h3>
        <p>Please select two different locations for the start and destination.</p>
      `;

      instructions.innerHTML = `
        <h3>Step-by-Step Instructions</h3>
        <p>The starting point and destination must be different.</p>
      `;

      return false;
    }

    routeSteps = [
      `Begin at ${start.name}.`,
      `Follow the illustrative campus path toward ${end.name}.`,
      'Continue along the indicated route. Check campus signs and ask staff if needed.',
      `You have reached the selected destination: ${end.name}.`
    ];

    currentStep = 0;

    routeInfo.innerHTML = `
      <h3>Your Route</h3>
      <p><strong>From:</strong> ${escapeHTML(start.name)}</p>
      <p><strong>To:</strong> ${escapeHTML(end.name)}</p>
      <p>
        This is a simulated route for demonstration.
        It does not provide verified walking directions or distance.
      </p>
    `;

    updateStep();
    renderMap();

    return true;
  }


  // =========================================================
  // UPDATE STEP-BY-STEP NAVIGATION
  // =========================================================

  function updateStep() {
    if (currentStep < 0 || !routeSteps.length) return;

    instructions.innerHTML = `
      <h3>Step-by-Step Instructions</h3>
      <p class="navigation-step-count">
        Step ${currentStep + 1} of ${routeSteps.length}
      </p>
      <p>${escapeHTML(routeSteps[currentStep])}</p>
    `;

    previousButton.disabled = currentStep <= 0;
    nextButton.disabled = currentStep >= routeSteps.length - 1;

    map.querySelectorAll('.map-marker').forEach(marker => {
      marker.classList.toggle(
        'route-endpoint',
        [startSelect.value, endSelect.value].includes(
          marker.dataset.mapId
        )
      );
    });

    drawRouteLine();
  }


  // =========================================================
  // DESTINATION CARD BUTTONS
  // =========================================================

  results.addEventListener('click', event => {
    const button = event.target.closest('button[data-action]');

    if (!button) return;

    const id = button.dataset.id;

    if (button.dataset.action === 'select') {
      selectPlace(id);
      map.scrollIntoView({
        behavior: 'smooth',
        block: 'center'
      });
    }

    if (button.dataset.action === 'route') {
      selectPlace(id, true);
    }
  });


  // =========================================================
  // CLICK MAP MARKERS
  // =========================================================

  map.addEventListener('click', event => {
    const marker = event.target.closest('[data-map-id]');

    if (marker) {
      selectPlace(marker.dataset.mapId);
    }
  });


  // =========================================================
  // START LOCATION CHANGES
  // =========================================================

  startSelect.addEventListener('change', () => {
    if (!routeSteps.length) return;

    routeSteps = [];
    currentStep = -1;

    routeInfo.innerHTML = `
      <h3>Your Route</h3>
      <p>Location changed. Start navigation to create a new simulated route.</p>
    `;

    instructions.innerHTML = `
      <h3>Step-by-Step Instructions</h3>
      <p>Start navigation to view the steps.</p>
    `;

    previousButton.disabled = true;
    nextButton.disabled = true;

    renderMap();
  });


  // =========================================================
  // DESTINATION CHANGES
  // =========================================================

  endSelect.addEventListener('change', () => {
    if (endSelect.value) {
      selectedPlaceId = endSelect.value;
    }

    if (routeSteps.length) {
      routeSteps = [];
      currentStep = -1;

      routeInfo.innerHTML = `
        <h3>Your Route</h3>
        <p>Destination changed. Start navigation to create a new simulated route.</p>
      `;

      instructions.innerHTML = `
        <h3>Step-by-Step Instructions</h3>
        <p>Start navigation to view the steps.</p>
      `;

      previousButton.disabled = true;
      nextButton.disabled = true;
    }

    renderMap();
  });


  // =========================================================
  // NAVIGATION CONTROLS
  // =========================================================

  startButton.addEventListener('click', () => {
    buildRoute();
  });

  previousButton.addEventListener('click', () => {
    if (currentStep > 0) {
      currentStep--;
      updateStep();
    }
  });

  nextButton.addEventListener('click', () => {
    if (
      currentStep >= 0 &&
      currentStep < routeSteps.length - 1
    ) {
      currentStep++;
      updateStep();
    }
  });

  endButton.addEventListener('click', () => {
    routeSteps = [];
    currentStep = -1;

    routeInfo.innerHTML = `
      <h3>Your Route</h3>
      <p>Navigation ended. Choose locations and start again when ready.</p>
    `;

    instructions.innerHTML = `
      <h3>Step-by-Step Instructions</h3>
      <p>No active navigation.</p>
    `;

    previousButton.disabled = true;
    nextButton.disabled = true;

    renderMap();
  });


  // =========================================================
  // INITIALIZE CAMPUS NAVIGATOR
  // =========================================================

  fillLocationOptions();
  renderResults();
  renderMap();

  previousButton.disabled = true;
  nextButton.disabled = true;

  console.log('MSU Campus Navigator initialized successfully.');
});
