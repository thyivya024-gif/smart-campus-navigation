
// =========================================================
// MSU CAMPUS NAVIGATOR - HOMEPAGE INTERACTIONS
// =========================================================

document.addEventListener("DOMContentLoaded", () => {
  const welcomeScreen = document.getElementById("welcomeScreen");
  const mainHomepage = document.getElementById("mainHomepage");
  const enterCampusBtn = document.getElementById("enterCampusBtn");

  const campusSearchForm = document.getElementById("campusSearchForm");
  const campusSearch = document.getElementById("campusSearch");

  const categoryFilters = document.getElementById("categoryFilters");
  const placesGrid = document.getElementById("placesGrid");
  const placesCount = document.getElementById("placesCount");
  const resultsMessage = document.getElementById("resultsMessage");
  const emptyState = document.getElementById("emptyState");
  const resetSearchBtn = document.getElementById("resetSearchBtn");

  const mobileMenuBtn = document.getElementById("mobileMenuBtn");
  const mainNav = document.getElementById("mainNav");
  const homeBrand = document.getElementById("homeBrand");

  const destinationDialog = document.getElementById("destinationDialog");
  const dialogContent = document.getElementById("dialogContent");
  const closeDialogBtn = document.getElementById("closeDialogBtn");

  let selectedCategory = "all";
  let currentQuery = "";

  // Escape text before inserting destination data into HTML.
  function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, (character) => {
      const entities = {
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;"
      };

      return entities[character];
    });
  }

  // Create a simple visual fallback if a destination image fails.
  function createImageFallback(image) {
    const wrapper = image.closest(".place-image-wrap, .dialog-image-container");

    if (!wrapper) {
      image.style.display = "none";
      return;
    }

    const fallback = document.createElement("div");
    fallback.className = wrapper.classList.contains("dialog-image-container")
      ? "dialog-image-fallback"
      : "place-image-fallback";

    fallback.setAttribute("aria-label", "Campus image unavailable");
    fallback.textContent = "MSU";

    image.replaceWith(fallback);
  }

  // Attach error handlers to all destination images.
  function attachImageFallbacks(root = document) {
    root.querySelectorAll("img[data-campus-image]").forEach((image) => {
      image.addEventListener("error", () => createImageFallback(image), {
        once: true
      });

      // Also handle an image that failed before the listener was attached.
      if (image.complete && image.naturalWidth === 0) {
        createImageFallback(image);
      }
    });
  }

  // Show the main homepage when the welcome button is pressed.
  function enterCampus() {
    welcomeScreen.hidden = true;
    mainHomepage.hidden = false;

    window.scrollTo({
      top: 0,
      behavior: "smooth"
    });

    renderPlaces();

    // Move keyboard focus to the main heading area.
    const homepageHeading = mainHomepage.querySelector(".hero-content h1");

    if (homepageHeading) {
      homepageHeading.setAttribute("tabindex", "-1");
      homepageHeading.focus({ preventScroll: true });
    }
  }

  enterCampusBtn.addEventListener("click", enterCampus);

  // Return to the top of the homepage from the brand.
  if (homeBrand) {
    homeBrand.addEventListener("click", (event) => {
      event.preventDefault();

      window.scrollTo({
        top: 0,
        behavior: "smooth"
      });

      mainNav.classList.remove("open");
      mobileMenuBtn.setAttribute("aria-expanded", "false");
    });
  }

  // Create one destination card.
  function createPlaceCard(place, index) {
    const safeName = escapeHTML(place.name);
    const safeCategory = escapeHTML(place.categoryLabel);
    const safeLocation = escapeHTML(place.location);
    const safeDescription = escapeHTML(place.description);
    const safeImage = escapeHTML(place.image);
    const safeId = escapeHTML(place.id);

    return `
      <article class="place-card" style="animation-delay:${Math.min(index * 45, 270)}ms">
        <div class="place-image-wrap">
          <img
            class="place-image"
            src="${safeImage}"
            alt="${safeName}"
            loading="lazy"
            data-campus-image
          >
          <span class="place-category">${safeCategory}</span>
        </div>

        <div class="place-card-body">
          <h3>${safeName}</h3>

          <p class="place-location">
            <span aria-hidden="true">⌖</span>
            <span>${safeLocation}</span>
          </p>

          <p class="place-description">${safeDescription}</p>

          <div class="place-card-actions">
            <button
              type="button"
              class="card-details-button"
              data-details-id="${safeId}"
            >
              View Details <span aria-hidden="true">↗</span>
            </button>

            <button
              type="button"
              class="card-map-button"
              data-map-id="${safeId}"
            >
              Find on Map <span aria-hidden="true">⌖</span>
            </button>
          </div>
        </div>
      </article>
    `;
  }

  // Render cards according to the current search and category.
  function renderPlaces() {
    const filteredPlaces = searchCampusDestinations(
      currentQuery,
      selectedCategory
    );

    placesGrid.innerHTML = filteredPlaces
      .map((place, index) => createPlaceCard(place, index))
      .join("");

    placesCount.textContent =
      `${filteredPlaces.length} ${filteredPlaces.length === 1 ? "place" : "places"} found`;

    if (currentQuery.trim()) {
      resultsMessage.textContent =
        `Search results for "${currentQuery.trim()}"`;
    } else if (selectedCategory !== "all") {
      resultsMessage.textContent =
        `Showing ${getCampusCategoryLabel(selectedCategory).toLowerCase()}`;
    } else {
      resultsMessage.textContent =
        "Explore places around MSU Shah Alam.";
    }

    emptyState.hidden = filteredPlaces.length !== 0;
    placesGrid.hidden = filteredPlaces.length === 0;

    attachImageFallbacks(placesGrid);
    updateFilterButtons();
  }

  // Keep the category buttons visually in sync with the selected filter.
  function updateFilterButtons() {
    categoryFilters.querySelectorAll("[data-category]").forEach((button) => {
      const isActive = button.dataset.category === selectedCategory;

      button.classList.toggle("active", isActive);
      button.setAttribute("aria-pressed", String(isActive));
    });
  }

  // Search form submission.
  campusSearchForm.addEventListener("submit", (event) => {
    event.preventDefault();

    currentQuery = campusSearch.value.trim();
    selectedCategory = "all";

    renderPlaces();

    document.getElementById("explore").scrollIntoView({
      behavior: "smooth",
      block: "start"
    });
  });

  // Live search while the user types.
  campusSearch.addEventListener("input", () => {
    currentQuery = campusSearch.value.trim();
    renderPlaces();
  });

  // Search suggestion chips.
  document.querySelectorAll("[data-search-term]").forEach((button) => {
    button.addEventListener("click", () => {
      campusSearch.value = button.dataset.searchTerm || "";
      currentQuery = campusSearch.value.trim();
      selectedCategory = "all";

      renderPlaces();

      document.getElementById("explore").scrollIntoView({
        behavior: "smooth",
        block: "start"
      });
    });
  });

  // Filter buttons in the directory.
  categoryFilters.addEventListener("click", (event) => {
    const button = event.target.closest("[data-category]");

    if (!button) return;

    selectedCategory = button.dataset.category;
    renderPlaces();
  });

  // Quick category cards.
  document.querySelectorAll("[data-quick-category]").forEach((button) => {
    button.addEventListener("click", () => {
      selectedCategory = button.dataset.quickCategory;
      currentQuery = "";
      campusSearch.value = "";

      renderPlaces();

      document.getElementById("explore").scrollIntoView({
        behavior: "smooth",
        block: "start"
      });
    });
  });

  // Reset the search and show all destinations.
  function resetDirectory() {
    selectedCategory = "all";
    currentQuery = "";
    campusSearch.value = "";

    renderPlaces();
  }

  resetSearchBtn.addEventListener("click", () => {
    resetDirectory();
  });

  // Build the destination details dialog.
  function openDestinationDetails(id) {
    const place = getCampusDestinationById(id);

    if (!place) return;

    const safeName = escapeHTML(place.name);
    const safeCategory = escapeHTML(place.categoryLabel);
    const safeLocation = escapeHTML(place.location);
    const safeDescription = escapeHTML(place.description);
    const safeImage = escapeHTML(place.image);
    const safeId = escapeHTML(place.id);

    dialogContent.innerHTML = `
      <div class="dialog-image-container">
        <img
          class="dialog-image"
          src="${safeImage}"
          alt="${safeName}"
          data-campus-image
        >
      </div>

      <div class="dialog-body">
        <span class="dialog-category">${safeCategory}</span>

        <h2 id="dialogTitle">${safeName}</h2>

        <p class="dialog-location">
          <span aria-hidden="true">⌖</span>
          ${safeLocation}
        </p>

        <p class="dialog-description">${safeDescription}</p>

        <div class="dialog-note">
          <strong>Before you go:</strong>
          Campus access, operating hours and exact entrances may change.
          Check current university information or on-site signs before visiting.
        </div>

        <div class="dialog-actions">
          <button
            type="button"
            class="button button-burgundy"
            data-dialog-map-id="${safeId}"
          >
            Find on Map <span aria-hidden="true">↗</span>
          </button>

          <button
            type="button"
            class="button"
            id="dialogDoneBtn"
            style="background:#f5f0e9;color:#4b1022;border-color:#e9e0e1"
          >
            Done
          </button>
        </div>
      </div>
    `;

    attachImageFallbacks(dialogContent);

    if (typeof destinationDialog.showModal === "function") {
      destinationDialog.showModal();
      document.body.classList.add("dialog-open");
    } else {
      // Fallback for older browsers.
      destinationDialog.setAttribute("open", "");
      document.body.classList.add("dialog-open");
    }
  }

  // Open a Google Maps search for a campus destination.
  // This opens a map search; it does not provide indoor navigation.
  function openMapSearch(id) {
    const place = getCampusDestinationById(id);

    if (!place) return;

    const searchText = `${place.name}, Management and Science University, Shah Alam, Selangor, Malaysia`;
    const mapUrl =
      `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(searchText)}`;

    window.open(mapUrl, "_blank", "noopener,noreferrer");
  }

  // Use event delegation for dynamically generated card buttons.
  placesGrid.addEventListener("click", (event) => {
    const detailsButton = event.target.closest("[data-details-id]");
    const mapButton = event.target.closest("[data-map-id]");

    if (detailsButton) {
      openDestinationDetails(detailsButton.dataset.detailsId);
      return;
    }

    if (mapButton) {
      openMapSearch(mapButton.dataset.mapId);
    }
  });

  // Handle buttons inside the destination details dialog.
  dialogContent.addEventListener("click", (event) => {
    const mapButton = event.target.closest("[data-dialog-map-id]");
    const doneButton = event.target.closest("#dialogDoneBtn");

    if (mapButton) {
      openMapSearch(mapButton.dataset.dialogMapId);
    }

    if (doneButton) {
      destinationDialog.close();
    }
  });

  // Close dialog using the close button.
  closeDialogBtn.addEventListener("click", () => {
    destinationDialog.close();
  });

  // Clicking outside the dialog content closes the dialog.
  destinationDialog.addEventListener("click", (event) => {
    if (event.target === destinationDialog) {
      destinationDialog.close();
    }
  });

  // Clean up body styling when the dialog closes.
  destinationDialog.addEventListener("close", () => {
    document.body.classList.remove("dialog-open");
  });

  // Mobile navigation menu.
  mobileMenuBtn.addEventListener("click", () => {
    const isOpen = mainNav.classList.toggle("open");

    mobileMenuBtn.setAttribute("aria-expanded", String(isOpen));
    mobileMenuBtn.setAttribute(
      "aria-label",
      isOpen ? "Close navigation menu" : "Open navigation menu"
    );
  });

  // Close the mobile menu after selecting a navigation link.
  mainNav.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => {
      mainNav.classList.remove("open");
      mobileMenuBtn.setAttribute("aria-expanded", "false");
      mobileMenuBtn.setAttribute("aria-label", "Open navigation menu");
    });
  });

  // Highlight the current navigation link when a section is clicked.
  mainNav.querySelectorAll(".nav-link").forEach((link) => {
    link.addEventListener("click", () => {
      mainNav.querySelectorAll(".nav-link").forEach((item) => {
        item.classList.remove("active");
      });

      link.classList.add("active");
    });
  });

  // Render the initial directory behind the welcome screen.
  renderPlaces();
});
