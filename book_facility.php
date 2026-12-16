
<?php
session_start();

require_once "config/db.php";

// Only logged-in students can access this page.
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    header("Location: login.php?type=student");
    exit;
}

$error = "";
$success = "";

// Process booking request.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $facility_id = filter_input(INPUT_POST, "facility_id", FILTER_VALIDATE_INT);
    $booking_date = $_POST["booking_date"] ?? "";
    $start_time = $_POST["start_time"] ?? "";
    $end_time = $_POST["end_time"] ?? "";
    $purpose = trim($_POST["purpose"] ?? "");

    $today = date("Y-m-d");
    $currentTime = date("H:i");

    // Validate all required fields.
    if (!$facility_id || !$booking_date || !$start_time || !$end_time || $purpose === "") {

        $error = "Incomplete Booking Details: Please fill in all required fields before submitting.";

    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_date) ||
              !checkdate(
                  (int)date("m", strtotime($booking_date)),
                  (int)date("d", strtotime($booking_date)),
                  (int)date("Y", strtotime($booking_date))
              )) {

        $error = "Invalid Booking Date: Please enter a valid date.";

    } elseif ($booking_date < $today) {

        $error = "Invalid Booking Date: You cannot book a facility for a past date. Please select today or a future date.";

    } elseif (!preg_match('/^\d{2}:\d{2}$/', $start_time) ||
              !preg_match('/^\d{2}:\d{2}$/', $end_time) ||
              $start_time > "23:59" || $end_time > "23:59") {

        $error = "Invalid Booking Time: Please enter valid start and end times.";

    } elseif ($end_time <= $start_time) {

        $error = "Invalid Booking Time: The end time must be later than the start time. Please check your booking details.";

    } elseif ($booking_date === $today && $start_time <= $currentTime) {

        $error = "Invalid Booking Time: You cannot book a time that has already passed. Please select a future time.";

    } elseif (strlen($purpose) > 255) {

        $error = "Booking Purpose is too long. Please enter no more than 255 characters.";

    } else {

        try {

            $pdo->beginTransaction();

            // Check that the facility exists and is available.
            $stmt = $pdo->prepare("
                SELECT facility_id
                FROM facilities
                WHERE facility_id = ?
                AND availability_status = 'Available'
                FOR UPDATE
            ");

            $stmt->execute([$facility_id]);

            if (!$stmt->fetch()) {
                throw new Exception("This facility is currently unavailable. Please choose another facility.");
            }

            // Prevent overlapping approved bookings.
            $stmt = $pdo->prepare("
                SELECT booking_id
                FROM bookings
                WHERE facility_id = ?
                AND booking_date = ?
                AND booking_status = 'Approved'
                AND start_time < ?
                AND end_time > ?
                LIMIT 1
            ");

            $stmt->execute([
                $facility_id,
                $booking_date,
                $end_time,
                $start_time
            ]);

            if ($stmt->fetch()) {
                throw new Exception("This facility already has an approved booking during your selected time. Please choose another time.");
            }

            // Insert booking request.
            $stmt = $pdo->prepare("
                INSERT INTO bookings
                (user_id, facility_id, booking_date, start_time, end_time, purpose, booking_status)
                VALUES (?, ?, ?, ?, ?, ?, 'Pending')
            ");

            $stmt->execute([
                $_SESSION["user_id"],
                $facility_id,
                $booking_date,
                $start_time,
                $end_time,
                $purpose
            ]);

            $pdo->commit();

            $success = "Booking request submitted successfully! Your booking status is Pending. Please check My Bookings for the approval result.";

            // Clear submitted values after success.
            $_POST = [];

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e instanceof PDOException
                ? "Unable to submit your booking. Please try again."
                : $e->getMessage();
        }
    }
}

// Retrieve available facilities.
$stmt = $pdo->query("
    SELECT
        f.facility_id,
        f.facility_name,
        f.facility_type,
        f.description,
        f.availability_status,
        l.location_name
    FROM facilities f
    INNER JOIN locations l ON f.location_id = l.location_id
    WHERE f.availability_status = 'Available'
    ORDER BY f.facility_name
");

$facilities = $stmt->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Book a Facility | Smart Campus Navigator</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: #f3f6fb;
            color: #263449;
            min-height: 100vh;
        }

        /* NAVIGATION */

        .navbar {
            background: #142c4c;
            padding: 18px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .brand {
            color: white;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: 0.5px;
        }

        .brand span {
            color: #42c6e8;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .nav-link:hover {
            color: #42c6e8;
        }

        /* MAIN CONTAINER */

        .container {
            max-width: 1150px;
            margin: auto;
            padding: 40px 22px;
        }

        /* HEADER */

        .page-header {
            background: linear-gradient(120deg, #142c4c, #245b8b);
            padding: 38px;
            border-radius: 17px;
            color: white;
            margin-bottom: 38px;
            position: relative;
            overflow: hidden;
        }

        .page-header::after {
            content: "⌖";
            position: absolute;
            right: 45px;
            top: 5px;
            font-size: 125px;
            color: rgba(255,255,255,0.07);
        }

        .header-label {
            color: #65d3f1;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2px;
            margin-bottom: 12px;
        }

        .page-header h1 {
            font-size: 30px;
            margin-bottom: 11px;
            position: relative;
            z-index: 1;
        }

        .page-header p {
            color: #d1e2f3;
            font-size: 14px;
            line-height: 1.7;
            max-width: 570px;
            position: relative;
            z-index: 1;
        }

        /* SECTION HEADINGS */

        .section-heading {
            margin-bottom: 22px;
        }

        .small-heading {
            color: #2481b9;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.5px;
            margin-bottom: 8px;
        }

        .section-heading h2 {
            color: #172f50;
            font-size: 23px;
            margin-bottom: 7px;
        }

        .section-heading p {
            color: #8491a4;
            font-size: 13px;
            line-height: 1.6;
        }

        /* NOTIFICATIONS */

        .alert {
            padding: 16px 19px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.7;
        }

        .alert-success {
            background: #e5f7ed;
            border: 1px solid #b9e8ce;
            color: #187b4b;
        }

        .alert-error {
            background: #fff0ee;
            border: 1px solid #f3c8c2;
            color: #bd4439;
        }

        /* FACILITY CARDS */

        .facility-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 19px;
            margin-bottom: 45px;
        }

        .facility-card {
            background: white;
            border: 1px solid #e5eaf1;
            border-radius: 13px;
            padding: 23px;
            box-shadow: 0 5px 18px rgba(20,40,70,0.035);
            transition: 0.25s;
        }

        .facility-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 24px rgba(20,40,70,0.09);
            border-color: #b9d9ef;
        }

        .facility-icon {
            width: 47px;
            height: 47px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e9f4fc;
            color: #176fb5;
            border-radius: 12px;
            font-size: 23px;
            margin-bottom: 17px;
        }

        .facility-card h3 {
            color: #172f50;
            font-size: 16px;
            margin-bottom: 8px;
            line-height: 1.4;
        }

        .facility-type {
            color: #2380b5;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .facility-description {
            color: #7c899b;
            font-size: 12px;
            line-height: 1.7;
            min-height: 42px;
            margin-bottom: 14px;
        }

        .facility-location {
            color: #65758a;
            font-size: 11px;
            padding-top: 13px;
            border-top: 1px solid #edf0f5;
            margin-bottom: 13px;
        }

        .available-badge {
            display: inline-block;
            background: #e3f7ed;
            color: #188653;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 800;
        }

        /* BOOKING FORM */

        .booking-section {
            background: white;
            padding: 32px;
            border-radius: 15px;
            border: 1px solid #e5eaf1;
            box-shadow: 0 6px 22px rgba(20,40,70,0.04);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            color: #344258;
            font-size: 12px;
            font-weight: 700;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #dce3ec;
            border-radius: 8px;
            background: #fbfcfe;
            color: #293b55;
            font-family: inherit;
            font-size: 13px;
            outline: none;
            transition: 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #2387c5;
            background: white;
            box-shadow: 0 0 0 3px rgba(35,135,197,0.10);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 110px;
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #a1adbb;
        }

        /* SUBMIT BUTTON */

        .submit-button {
            margin-top: 25px;
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 9px;
            background: #176fb5;
            color: white;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            transition: 0.2s;
        }

        .submit-button:hover {
            background: #12558d;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(23,111,181,0.2);
        }

        /* BOTTOM LINKS */

        .bottom-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 30px;
        }

        .bottom-links a {
            color: #176fb5;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
        }

        .bottom-links a:hover {
            text-decoration: underline;
        }

        /* FOOTER */

        footer {
            text-align: center;
            padding: 25px;
            color: #8995a8;
            font-size: 12px;
        }

        /* RESPONSIVE DESIGN */

        @media(max-width: 850px) {
            .facility-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media(max-width: 600px) {
            .facility-grid,
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full-width {
                grid-column: auto;
            }

            .page-header {
                padding: 28px 22px;
            }

            .page-header h1 {
                font-size: 24px;
            }

            .page-header::after {
                right: 10px;
                font-size: 90px;
            }

            .booking-section {
                padding: 23px 18px;
            }

            .navbar {
                padding: 17px 20px;
            }

            .brand {
                font-size: 15px;
            }

            .container {
                padding: 27px 15px;
            }
        }
    </style>

</head>

<body>

<nav class="navbar">

    <div class="brand">
        SMART <span>CAMPUS NAVIGATOR</span>
    </div>

    <a href="index.html" class="nav-link">
        ← Homepage
    </a>

</nav>

<main class="container">

    <section class="page-header">

        <div class="header-label">
            SMART CAMPUS NAVIGATOR
        </div>

        <h1>Facility Booking</h1>

        <p>
            Discover available campus facilities and reserve
            your preferred space. Submit a booking request
            and track its approval status.
        </p>

    </section>

    <?php if ($error): ?>

        <div class="alert alert-error" role="alert">
            ⚠ <?= e($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($success): ?>

        <div class="alert alert-success" role="status">
            ✓ <?= e($success) ?>
            <br>
            You can check your booking status under My Bookings.
        </div>

    <?php endif; ?>

    <!-- AVAILABLE FACILITIES -->

    <section>

        <div class="section-heading">

            <div class="small-heading">
                EXPLORE CAMPUS
            </div>

            <h2>Available Facilities</h2>

            <p>
                Browse the facilities currently available for student booking.
            </p>

        </div>

        <?php if (empty($facilities)): ?>

            <div class="alert alert-error">
                No available facilities at the moment.
            </div>

        <?php else: ?>

            <div class="facility-grid">

                <?php foreach ($facilities as $facility): ?>

                    <article class="facility-card">

                        <div class="facility-icon">

                            <?php
                            $type = strtolower($facility["facility_type"]);

                            if (str_contains($type, "sport")) {
                                echo "⚽";
                            } elseif (str_contains($type, "study") || str_contains($type, "seminar")) {
                                echo "📚";
                            } elseif (str_contains($type, "media")) {
                                echo "🎬";
                            } else {
                                echo "🏢";
                            }
                            ?>

                        </div>

                        <h3>
                            <?= e($facility["facility_name"]) ?>
                        </h3>

                        <div class="facility-type">
                            <?= e($facility["facility_type"]) ?>
                        </div>

                        <p class="facility-description">
                            <?= e($facility["description"]) ?>
                        </p>

                        <p class="facility-location">
                            📍 <?= e($facility["location_name"]) ?>
                        </p>

                        <span class="available-badge">
                            ✓ <?= e($facility["availability_status"]) ?>
                        </span>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <!-- BOOKING FORM -->

    <section class="booking-section">

        <div class="section-heading">

            <div class="small-heading">
                MAKE A RESERVATION
            </div>

            <h2>Submit Booking Request</h2>

            <p>
                Complete the information below to request a facility booking.
            </p>

        </div>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group full-width">

                    <label for="facility_id">
                        Select Facility
                    </label>

                    <select name="facility_id" id="facility_id" required>

                        <option value="">Choose a facility</option>

                        <?php foreach ($facilities as $facility): ?>

                            <option
                                value="<?= e($facility["facility_id"]) ?>"
                                <?= isset($_POST["facility_id"]) &&
                                    (string)$_POST["facility_id"] === (string)$facility["facility_id"]
                                    ? "selected"
                                    : "" ?>
                            >

                                <?= e($facility["facility_name"]) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="booking_date">
                        Booking Date
                    </label>

                    <input
                        type="date"
                        name="booking_date"
                        id="booking_date"
                        min="<?= date("Y-m-d") ?>"
                        value="<?= e($_POST["booking_date"] ?? "") ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="start_time">
                        Start Time
                    </label>

                    <input
                        type="time"
                        name="start_time"
                        id="start_time"
                        value="<?= e($_POST["start_time"] ?? "") ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="end_time">
                        End Time
                    </label>

                    <input
                        type="time"
                        name="end_time"
                        id="end_time"
                        value="<?= e($_POST["end_time"] ?? "") ?>"
                        required
                    >

                </div>

                <div class="form-group full-width">

                    <label for="purpose">
                        Booking Purpose
                    </label>

                    <textarea
                        name="purpose"
                        id="purpose"
                        maxlength="255"
                        placeholder="Explain why you need this facility..."
                        required
                    ><?= e($_POST["purpose"] ?? "") ?></textarea>

                </div>

            </div>

            <button type="submit" class="submit-button">
                Submit Booking Request →
            </button>

        </form>

    </section>

    <div class="bottom-links">

        <a href="index.html">
            ← Return to Homepage
        </a>

        <a href="my_bookings.php">
            View My Bookings →
        </a>

    </div>

</main>

<footer>
    &copy; <?= date("Y") ?> Smart Campus Navigator. All rights reserved.
</footer>

</body>
</html>
