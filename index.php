
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#701d32">
  <meta name="description" content="Explore Management and Science University Shah Alam with Smart Campus Navigation. Discover campus facilities, dining, shops, parking and student services.">

  <title>MSU Campus Navigator | Smart Campus Navigation</title>

  <link rel="preconnect" href="https://www.msu.edu.my">
  <link rel="preconnect" href="https://commons.wikimedia.org">
  <link rel="stylesheet" href="css/style.css">

  <script src="js/data.js" defer></script>
  <script src="js/home.js" defer></script>
</head>

<body>

  <!-- WELCOME SCREEN -->
  <section class="welcome-screen" id="welcomeScreen">
    <div class="welcome-image"></div>
    <div class="welcome-overlay"></div>

    <header class="welcome-header">
      <a class="brand brand-light" href="#" aria-label="MSU Campus Navigator home">
        <img
          src="https://www.msu.edu.my/files/logo_msu.webp"
          alt="Management and Science University logo"
          class="msu-logo"
          onerror="this.style.display='none'"
        >
        <span class="brand-divider"></span>
        <span class="brand-name">CAMPUS <strong>NAVIGATOR</strong></span>
      </a>

      <span class="welcome-label">
        <span class="status-dot"></span>
        YOUR CAMPUS, CONNECTED
      </span>
    </header>

    <div class="welcome-content">
      <p class="eyebrow eyebrow-light">
        MANAGEMENT AND SCIENCE UNIVERSITY
      </p>

      <h1>
        Your campus.<br>
        <span>Your direction.</span>
      </h1>

      <p class="welcome-description">
        Discover places, find your way and make every campus visit
        simpler with your personal MSU campus guide.
      </p>

      <div class="welcome-actions">
        <button class="button button-gold button-large" id="enterCampusBtn" type="button">
          Explore MSU Campus
          <span class="button-arrow" aria-hidden="true">→</span>
        </button>

        <span class="welcome-note">
          <span aria-hidden="true">✦</span>
          A smarter way to explore
        </span>
      </div>
    </div>

    <div class="welcome-bottom">
      <span>SHAH ALAM, SELANGOR</span>
      <span class="welcome-bottom-center">DISCOVER · EXPLORE · NAVIGATE</span>
      <span>SMART CAMPUS GUIDE</span>
    </div>
  </section>

  <!-- MAIN HOMEPAGE -->
  <main id="mainHomepage" class="main-homepage" hidden>

    <!-- Announcement strip -->
    <div class="top-strip">
      <div class="container top-strip-inner">
        <span>
          <span class="status-dot"></span>
          YOUR GUIDE TO MSU SHAH ALAM
        </span>
        <span class="top-strip-right">EXPLORE MORE. GET THERE EASIER.</span>
      </div>
    </div>

    <!-- Main navigation -->
    <header class="site-header">
      <div class="container header-inner">

        <a class="brand brand-dark" href="#" id="homeBrand" aria-label="Return to campus homepage">
          <img
            src="https://www.msu.edu.my/files/logo_msu.webp"
            alt="Management and Science University logo"
            class="msu-logo"
            onerror="this.style.display='none'"
          >
          <span class="brand-divider"></span>
          <span class="brand-name">CAMPUS <strong>NAVIGATOR</strong></span>
        </a>

        <button
          type="button"
          class="mobile-menu-button"
          id="mobileMenuBtn"
          aria-label="Open navigation menu"
          aria-expanded="false"
        >
          <span></span><span></span><span></span>
        </button>

        <!-- MAIN NAVIGATION -->
        <nav class="main-nav" id="mainNav" aria-label="Main navigation">

          <a href="#home" class="nav-link active">Home</a>

          <a href="#explore" class="nav-link">Explore Places</a>

          <a href="#campus-guide" class="nav-link">Campus Guide</a>

          <!-- KAUSALYA: FACILITY MANAGEMENT -->
          <a href="facilities.html" class="nav-link">Facilities</a>

          <a href="facilities_booking.php" class="nav-link">Book Facilities</a>

          <a href="my_bookings.php" class="nav-link">My Bookings</a>

          <!-- ANUSHRI: CAMPUS ISSUE REPORTING -->
          <a href="report_issue.php" class="nav-link">Report Issues</a>

          <a href="my_issues.php" class="nav-link">My Reports</a>

          <a href="#about" class="nav-link">About</a>

        </nav>

        <a href="#explore" class="header-cta">
          Find a Place <span aria-hidden="true">↗</span>
        </a>

        <?php include __DIR__ . '/account_nav.php'; ?>

      </div>
    </header>

    <!-- Search area -->
    <section class="search-section" aria-label="Search campus locations">
      <div class="container search-section-inner">

        <div class="search-heading">
          <span class="search-heading-icon" aria-hidden="true">⌕</span>
          <div>
            <strong>Where do you want to go?</strong>
            <span>Search a place, facility or campus service</span>
          </div>
        </div>

        <form class="search-form" id="campusSearchForm" role="search">
          <label class="sr-only" for="campusSearch">Search campus places</label>
          <span class="search-input-icon" aria-hidden="true">⌕</span>

          <input
            id="campusSearch"
            type="search"
            placeholder="Try Subway, library, parking..."
            autocomplete="off"
          >

          <button type="submit" class="button button-burgundy search-button">
            Search <span aria-hidden="true">→</span>
          </button>
        </form>

        <div class="search-suggestions">
          <span>POPULAR:</span>
          <button type="button" data-search-term="Subway">Subway</button>
          <button type="button" data-search-term="parking">Parking</button>
          <button type="button" data-search-term="gym">Gym</button>
          <button type="button" data-search-term="student support">Student support</button>
        </div>

      </div>
    </section>

    <!-- Campus hero -->
    <section class="campus-hero" id="home">
      <div class="container">

        <div class="hero-panel">

          <div class="hero-image" role="img" aria-label="View of the MSU Shah Alam campus">
            <span class="image-caption">
              <span class="caption-dot"></span>
              MANAGEMENT AND SCIENCE UNIVERSITY
            </span>
          </div>

          <div class="hero-content">

            <p class="eyebrow">WELCOME TO YOUR CAMPUS</p>

            <h1>Everything on campus.<br><span>One simple guide.</span></h1>

            <p>
              From your favourite lunch spot to essential student services,
              discover the places that make campus life easier.
            </p>

            <div class="hero-actions">
              <a class="button button-burgundy" href="#explore">
                Explore Locations <span aria-hidden="true">→</span>
              </a>

              <a class="text-link" href="#campus-guide">
                How it works <span aria-hidden="true">↗</span>
              </a>
            </div>

            <div class="hero-stat-row">

              <div class="hero-stat">
                <strong>01</strong>
                <span>Search</span>
              </div>

              <span class="stat-separator"></span>

              <div class="hero-stat">
                <strong>02</strong>
                <span>Discover</span>
              </div>

              <span class="stat-separator"></span>

              <div class="hero-stat">
                <strong>03</strong>
                <span>Navigate</span>
              </div>

            </div>
          </div>

        </div>
      </div>
    </section>

    <!-- Quick category cards -->
    <section class="quick-section section-space">
      <div class="container">

        <div class="section-heading">
          <div>
            <p class="eyebrow">YOUR CAMPUS AT A GLANCE</p>
            <h2>What are you looking for?</h2>
            <p class="section-description">
              Start with a category and find the place you need.
            </p>
          </div>

          <a class="text-link section-heading-link" href="#explore">
            View all places <span aria-hidden="true">→</span>
          </a>
        </div>

        <div class="quick-grid">

          <button type="button" class="quick-card quick-food" data-quick-category="food">
            <span class="quick-card-top">
              <span class="quick-icon" aria-hidden="true">♨</span>
              <span class="quick-arrow" aria-hidden="true">↗</span>
            </span>
            <span class="quick-card-title">Food & Dining</span>
            <span class="quick-card-description">Find meals, coffee and places to eat.</span>
            <span class="quick-card-footer">EXPLORE DINING <span aria-hidden="true">→</span></span>
          </button>

          <button type="button" class="quick-card quick-shops" data-quick-category="shops">
            <span class="quick-card-top">
              <span class="quick-icon" aria-hidden="true">⌑</span>
              <span class="quick-arrow" aria-hidden="true">↗</span>
            </span>
            <span class="quick-card-title">Shops & Essentials</span>
            <span class="quick-card-description">Discover convenience stores and services.</span>
            <span class="quick-card-footer">EXPLORE SHOPS <span aria-hidden="true">→</span></span>
          </button>

          <button type="button" class="quick-card quick-facilities" data-quick-category="facilities">
            <span class="quick-card-top">
              <span class="quick-icon" aria-hidden="true">⌂</span>
              <span class="quick-arrow" aria-hidden="true">↗</span>
            </span>
            <span class="quick-card-title">Campus Facilities</span>
            <span class="quick-card-description">Locate student services and useful spaces.</span>
            <span class="quick-card-footer">EXPLORE FACILITIES <span aria-hidden="true">→</span></span>
          </button>

          <button type="button" class="quick-card quick-sports" data-quick-category="sports">
            <span class="quick-card-top">
              <span class="quick-icon" aria-hidden="true">◎</span>
              <span class="quick-arrow" aria-hidden="true">↗</span>
            </span>
            <span class="quick-card-title">Sports & Fitness</span>
            <span class="quick-card-description">Find spaces for movement and recreation.</span>
            <span class="quick-card-footer">EXPLORE SPORTS <span aria-hidden="true">→</span></span>
          </button>

        </div>
      </div>
    </section>

    <!-- Destination directory -->
    <section class="directory-section section-space" id="explore">
      <div class="container">

        <div class="section-heading directory-heading">
          <div>
            <p class="eyebrow">THE CAMPUS DIRECTORY</p>
            <h2>Find your next destination.</h2>
            <p class="section-description">
              Browse campus places or filter the list to find what you need.
            </p>
          </div>

          <div class="directory-decoration" aria-hidden="true">
            <span>MSU</span><span>SHAH ALAM</span>
          </div>
        </div>

        <div class="filter-bar" id="categoryFilters" aria-label="Filter places by category">

          <button type="button" class="filter-button active" data-category="all" aria-pressed="true">
            All places
          </button>

          <button type="button" class="filter-button" data-category="food" aria-pressed="false">
            <span aria-hidden="true">♨</span> Food & Dining
          </button>

          <button type="button" class="filter-button" data-category="shops" aria-pressed="false">
            <span aria-hidden="true">⌑</span> Shops
          </button>

          <button type="button" class="filter-button" data-category="facilities" aria-pressed="false">
            <span aria-hidden="true">⌂</span> Facilities
          </button>

          <button type="button" class="filter-button" data-category="sports" aria-pressed="false">
            <span aria-hidden="true">◎</span> Sports
          </button>

          <button type="button" class="filter-button" data-category="parking" aria-pressed="false">
            <span aria-hidden="true">▣</span> Parking
          </button>

          <button type="button" class="filter-button" data-category="student" aria-pressed="false">
            <span aria-hidden="true">♧</span> Student Services
          </button>

        </div>

        <div class="results-toolbar">
          <p id="resultsMessage" aria-live="polite">Explore places around MSU Shah Alam.</p>
          <span id="placesCount" class="results-count">Loading places...</span>
        </div>

        <div class="places-grid" id="placesGrid">
          <!-- Destination cards are generated by js/data.js and js/home.js -->
        </div>

        <div class="empty-state" id="emptyState" hidden>
          <div class="empty-icon" aria-hidden="true">⌕</div>
          <h3>No matching places found</h3>
          <p>Try another search term or select a different category.</p>

          <button type="button" class="button button-burgundy" id="resetSearchBtn">
            Show all places
          </button>
        </div>

      </div>
    </section>

    <!-- Campus guide banner -->
    <section class="guide-section section-space" id="campus-guide">
      <div class="container">

        <div class="guide-panel">

          <div class="guide-content">
            <p class="eyebrow eyebrow-light">YOUR NEXT STOP IS CLOSER</p>

            <h2>Know where to go.<br><span>Enjoy the journey.</span></h2>

            <p>
              Choose a destination to see its details, then open a map
              to help you plan your route.
            </p>

            <a class="button button-gold" href="#explore">
              Start Exploring <span aria-hidden="true">→</span>
            </a>
          </div>

          <div class="guide-art" aria-hidden="true">
            <div class="guide-circle guide-circle-one"></div>
            <div class="guide-circle guide-circle-two"></div>

            <div class="guide-route">
              <span class="route-point route-point-start"></span>
              <span class="route-line"></span>
              <span class="route-point route-point-end"></span>
            </div>

            <div class="guide-pin">
              <span>✦</span>
            </div>

            <div class="guide-mini-card">
              <span class="mini-card-icon">⌖</span>
              <span>
                <strong>Next destination</strong>
                <small>Your campus adventure</small>
              </span>
            </div>
          </div>

        </div>
      </div>
    </section>

    <!-- About -->
    <section class="about-section section-space" id="about">
      <div class="container about-inner">

        <div class="about-mark" aria-hidden="true">CC<span>.</span></div>

        <div class="about-copy">
          <p class="eyebrow">ABOUT CAMPUS NAVIGATOR</p>
          <h2>Campus life, made easier.</h2>

          <p>
            MSU Campus NAVIGATOR is a student-focused navigation website
            concept designed to help the university community discover
            campus destinations through search, categories and location
            information.
          </p>
        </div>

        <a href="#home" class="back-to-top">
          Back to top <span aria-hidden="true">↑</span>
        </a>

      </div>
    </section>

    <!-- Footer -->
    <footer class="site-footer">
      <div class="container footer-inner">

        <div class="footer-brand">
          <span class="footer-brand-name">CAMPUS <strong>NAVIGATOR</strong></span>
          <span>Discover your MSU.</span>
        </div>

        <p>Designed as a Smart Campus Navigation System concept.</p>

        <span class="footer-location">SHAH ALAM, MALAYSIA</span>

      </div>
    </footer>

  </main>

  <!-- Destination details dialog -->
  <dialog class="destination-dialog" id="destinationDialog">

    <div class="dialog-shell">

      <button
        type="button"
        class="dialog-close"
        id="closeDialogBtn"
        aria-label="Close destination details"
      >
        ×
      </button>

      <div id="dialogContent"></div>

    </div>

  </dialog>

  <noscript>
    <p class="noscript-message">
      Please enable JavaScript to use the campus search and destination directory.
    </p>
  </noscript>

</body>
</html>