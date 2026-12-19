
<?php
session_start();
require_once "config/db.php";

// Only logged-in students can view their bookings.
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    header("Location: login.php?type=student");
    exit;
}

$user_id = $_SESSION["user_id"];
$error = "";
$message = "";

// Generate CSRF token.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Escape output to prevent XSS.
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Assign CSS classes according to booking status.
function statusClass($status) {
    switch ($status) {
        case "Approved":
            return "approved";
        case "Pending":
            return "pending";
        case "Rejected":
            return "rejected";
        case "Cancelled":
            return "cancelled";
        default:
            return "unknown";
    }
}

// Handle booking cancellation.
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "cancel"
) {
    $booking_id = filter_input(INPUT_POST, "booking_id", FILTER_VALIDATE_INT);
    $token = $_POST["csrf_token"] ?? "";

    if (
        !$booking_id ||
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $error = "Invalid request. Please try again.";
    } else {
        $stmt = $pdo->prepare("
            UPDATE bookings
            SET booking_status = 'Cancelled'
            WHERE booking_id = ?
            AND user_id = ?
            AND booking_status = 'Pending'
        ");

        $stmt->execute([$booking_id, $user_id]);

        if ($stmt->rowCount() > 0) {
            $message = "Your booking has been cancelled successfully.";
        } else {
            $error = "Unable to cancel this booking. Only your own pending bookings can be cancelled.";
        }
    }
}

// Retrieve only the logged-in student's bookings.
$stmt = $pdo->prepare("
    SELECT
        b.booking_id,
        f.facility_name,
        b.booking_date,
        b.start_time,
        b.end_time,
        b.purpose,
        b.booking_status,
        b.created_at
    FROM bookings b
    INNER JOIN facilities f
        ON b.facility_id = f.facility_id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");

$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#142c4c">

    <title>My Bookings | Smart Campus Navigator</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --navy: #142c4c;
            --navy-dark: #0c1e36;
            --blue: #245b8b;
            --blue-main: #176fb5;
            --blue-light: #e9f4fc;
            --cyan: #42c6e8;
            --cyan-light: #e5f8fc;
            --background: #f3f6fb;
            --white: #ffffff;
            --text: #263449;
            --muted: #8491a4;
            --border: #e1e8f0;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: var(--background);
            color: var(--text);
            min-height: 100vh;
        }

        /* NAVIGATION */

        .navbar {
            background: var(--navy);
            padding: 18px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            box-shadow: 0 3px 12px rgba(20, 44, 76, 0.12);
        }

        .brand {
            color: white;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        .brand span {
            color: var(--cyan);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 25px;
            flex-wrap: wrap;
        }

        .nav-link {
            color: #ffffff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }

        .nav-link:hover,
        .nav-link.active {
            color: var(--cyan);
        }

        /* MAIN CONTAINER */

        .container {
            max-width: 1150px;
            margin: auto;
            padding: 40px 22px;
        }

        /* PAGE HEADER */

        .page-header {
            background: linear-gradient(
                120deg,
                var(--navy),
                var(--blue)
            );
            padding: 38px;
            border-radius: 17px;
            color: white;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 9px 24px rgba(20, 44, 76, 0.12);
        }

        .page-header::after {
            content: "▤";
            position: absolute;
            right: 45px;
            top: 0;
            font-size: 125px;
            font-weight: 800;
            color: rgba(255, 255, 255, 0.07);
        }

        .header-label {
            color: var(--cyan);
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
            max-width: 600px;
            position: relative;
            z-index: 1;
        }

        .booking-count {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 20px;
            padding: 9px 16px;
            background: rgba(255, 255, 255, 0.13);
            border: 1px solid rgba(255, 255, 255, 0.17);
            border-radius: 25px;
            font-size: 12px;
            font-weight: 700;
            position: relative;
            z-index: 1;
        }

        /* NOTIFICATIONS */

        .alert {
            padding: 16px 19px;
            border-radius: 10px;
            margin-bottom: 23px;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.7;
        }

        .alert-success {
            background: #e5f7ed;
            color: #187b4b;
            border: 1px solid #b9e8ce;
        }

        .alert-error {
            background: var(--blue-light);
            color: var(--navy);
            border: 1px solid #b9d9ef;
        }

        /* SECTION HEADING */

        .section-heading {
            margin-bottom: 23px;
        }

        .small-heading {
            color: var(--blue-main);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.5px;
            margin-bottom: 8px;
        }

        .section-heading h2 {
            color: var(--navy);
            font-size: 23px;
            margin-bottom: 7px;
        }

        .section-heading p {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.6;
        }

        /* BOOKING LIST */

        .booking-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
        }

        .booking-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 18px rgba(20, 40, 70, 0.04);
            transition: 0.25s;
        }

        .booking-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 11px 26px rgba(20, 40, 70, 0.09);
            border-color: #b9d9ef;
        }

        /* CARD TOP */

        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            padding-bottom: 18px;
            border-bottom: 1px solid #edf0f5;
            margin-bottom: 20px;
        }

        .facility-name {
            font-size: 18px;
            color: var(--navy);
            font-weight: 750;
            line-height: 1.4;
        }

        .booking-id {
            color: var(--muted);
            font-size: 11px;
            margin-top: 7px;
        }

        /* STATUS BADGES */

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 800;
            white-space: nowrap;
        }

        .approved {
            background: #e3f7ed;
            color: #188653;
        }

        .pending {
            background: #fff2df;
            color: #a86b18;
        }

        .rejected {
            background: #edf2f8;
            color: #52677f;
        }

        .cancelled,
        .unknown {
            background: #edf0f4;
            color: #657184;
        }

        /* BOOKING DETAILS */

        .details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px 13px;
        }

        .detail-item {
            min-width: 0;
        }

        .detail-label {
            display: block;
            color: #8995a8;
            font-size: 10px;
            margin-bottom: 7px;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            font-weight: 800;
        }

        .detail-value {
            color: #293b55;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .purpose {
            grid-column: 1 / -1;
            padding: 15px;
            background: #f1f7fc;
            border: 1px solid #e3edf6;
            border-radius: 9px;
        }

        /* BOOKING ACTIONS */

        .booking-actions {
            display: flex;
            gap: 11px;
            flex-wrap: wrap;
            margin-top: 23px;
            padding-top: 19px;
            border-top: 1px solid #edf0f5;
        }

        .action-button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 7px;
            padding: 11px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-family: inherit;
            font-size: 12px;
            font-weight: 750;
            border: 1px solid transparent;
            cursor: pointer;
            transition: 0.2s;
        }

        /* EDIT BUTTON */

        .edit-button {
            background: var(--blue-main);
            color: white;
            border-color: var(--blue-main);
        }

        .edit-button:hover {
            background: var(--navy);
            border-color: var(--navy);
            transform: translateY(-2px);
            box-shadow: 0 5px 12px rgba(23, 111, 181, 0.17);
        }

        /* CANCEL BUTTON */

        .cancel-button {
            background: var(--cyan-light);
            color: var(--navy);
            border-color: #c8eaf3;
        }

        .cancel-button:hover {
            background: #cceff7;
            border-color: var(--cyan);
            transform: translateY(-2px);
        }

        .booking-actions form {
            margin: 0;
        }

        /* EMPTY STATE */

        .empty-state {
            background: white;
            padding: 60px 25px;
            text-align: center;
            border-radius: 15px;
            border: 1px solid var(--border);
            box-shadow: 0 5px 18px rgba(20, 40, 70, 0.04);
        }

        .empty-icon {
            width: 75px;
            height: 75px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            border-radius: 20px;
            background: var(--blue-light);
            color: var(--blue-main);
            font-size: 34px;
        }

        .empty-state h2 {
            color: var(--navy);
            font-size: 22px;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: var(--muted);
            font-size: 13px;
            margin: 0 auto 24px;
            line-height: 1.8;
            max-width: 440px;
        }

        /* PRIMARY BUTTON */

        .button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            padding: 13px 21px;
            background: var(--blue-main);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 750;
            transition: 0.2s;
        }

        .button:hover {
            background: var(--navy);
            transform: translateY(-2px);
        }

        /* FOOTER LINKS */

        .footer-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 32px;
            padding-top: 22px;
            border-top: 1px solid var(--border);
        }

        .back-link {
            color: var(--blue-main);
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            transition: 0.2s;
        }

        .back-link:hover {
            color: var(--navy);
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
            .booking-list {
                grid-template-columns: 1fr;
            }

            .container {
                max-width: 750px;
            }
        }

        @media(max-width: 600px) {
            .navbar {
                justify-content: center;
                padding: 17px 20px;
            }

            .nav-links {
                width: 100%;
                justify-content: center;
                gap: 17px;
            }

            .nav-link {
                font-size: 12px;
            }

            .brand {
                font-size: 16px;
            }

            .page-header {
                padding: 28px 22px;
            }

            .page-header h1 {
                font-size: 25px;
            }

            .page-header::after {
                right: 10px;
                font-size: 90px;
            }

            .container {
                padding: 27px 15px;
            }

            .booking-card {
                padding: 21px;
            }
        }

        @media(max-width: 450px) {
            .details {
                grid-template-columns: 1fr;
            }

            .purpose {
                grid-column: auto;
            }

            .booking-actions {
                flex-direction: column;
            }

            .booking-actions form {
                width: 100%;
            }

            .action-button {
                width: 100%;
            }

            .footer-links {
                flex-direction: column;
                align-items: flex-start;
            }
        }

    </style>
</head>

<body>

<!-- NAVIGATION -->

<nav class="navbar">

    <div class="brand">
        SMART <span>CAMPUS NAVIGATOR</span>
    </div>

    <div class="nav-links">

        <!-- Corrected homepage link -->
        <a href="index.php" class="nav-link">
            Homepage
        </a>

        <a href="book_facility.php" class="nav-link">
            Book a Facility
        </a>

        <a href="my_bookings.php" class="nav-link active">
            My Bookings
        </a>

    </div>

</nav>

<main class="container">

    <!-- PAGE HEADER -->

    <section class="page-header">

        <div class="header-label">
            STUDENT DASHBOARD
        </div>

        <h1>My Facility Bookings</h1>

        <p>
            Manage your facility reservations, track booking requests
            and check the latest approval status of your bookings.
        </p>

        <span class="booking-count">
            ▣ Total Bookings: <?= count($bookings) ?>
        </span>

    </section>

    <!-- NOTIFICATIONS -->

    <?php if ($message): ?>

        <div class="alert alert-success" role="status">
            ✓ <?= e($message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert alert-error" role="alert">
            ⚠ <?= e($error) ?>
        </div>

    <?php endif; ?>

    <!-- BOOKING LIST -->

    <section>

        <div class="section-heading">

            <div class="small-heading">
                YOUR RESERVATIONS
            </div>

            <h2>Booking History</h2>

            <p>
                View your booking details and manage pending requests.
            </p>

        </div>

        <?php if (empty($bookings)): ?>

            <section class="empty-state">

                <div class="empty-icon">
                    ▤
                </div>

                <h2>No Bookings Yet</h2>

                <p>
                    You have not submitted any facility booking requests.
                    Explore the available campus facilities and make
                    your first booking.
                </p>

                <a href="book_facility.php" class="button">
                    + Book a Facility
                </a>

            </section>

        <?php else: ?>

            <div class="booking-list">

                <?php foreach ($bookings as $booking): ?>

                    <article class="booking-card">

                        <!-- CARD TOP -->

                        <div class="card-top">

                            <div>

                                <h2 class="facility-name">
                                    <?= e($booking["facility_name"]) ?>
                                </h2>

                                <p class="booking-id">
                                    Booking ID: #<?= (int)$booking["booking_id"] ?>
                                </p>

                            </div>

                            <span class="status <?= e(statusClass($booking["booking_status"])) ?>">
                                <?= e($booking["booking_status"]) ?>
                            </span>

                        </div>

                        <!-- BOOKING DETAILS -->

                        <div class="details">

                            <div class="detail-item">

                                <span class="detail-label">
                                    Booking Date
                                </span>

                                <span class="detail-value">
                                    <?= e(date("d M Y", strtotime($booking["booking_date"]))) ?>
                                </span>

                            </div>

                            <div class="detail-item">

                                <span class="detail-label">
                                    Start Time
                                </span>

                                <span class="detail-value">
                                    <?= e(date("h:i A", strtotime($booking["start_time"]))) ?>
                                </span>

                            </div>

                            <div class="detail-item">

                                <span class="detail-label">
                                    End Time
                                </span>

                                <span class="detail-value">
                                    <?= e(date("h:i A", strtotime($booking["end_time"]))) ?>
                                </span>

                            </div>

                            <div class="detail-item">

                                <span class="detail-label">
                                    Submitted On
                                </span>

                                <span class="detail-value">
                                    <?= e(date("d M Y", strtotime($booking["created_at"]))) ?>
                                </span>

                            </div>

                            <div class="detail-item purpose">

                                <span class="detail-label">
                                    Booking Purpose
                                </span>

                                <span class="detail-value">
                                    <?= e($booking["purpose"]) ?>
                                </span>

                            </div>

                        </div>

                        <!-- ACTIONS FOR PENDING BOOKINGS ONLY -->

                        <?php if ($booking["booking_status"] === "Pending"): ?>

                            <div class="booking-actions">

                                <!-- EDIT BOOKING -->

                                <a
                                    href="edit_booking.php?id=<?= (int)$booking["booking_id"] ?>"
                                    class="action-button edit-button"
                                >
                                    ✎ Edit Booking
                                </a>

                                <!-- CANCEL BOOKING -->

                                <form
                                    method="POST"
                                    action="my_bookings.php"
                                    onsubmit="return confirm('Are you sure you want to cancel this booking?');"
                                >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="cancel"
                                    >

                                    <input
                                        type="hidden"
                                        name="booking_id"
                                        value="<?= (int)$booking["booking_id"] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($_SESSION["csrf_token"]) ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="action-button cancel-button"
                                    >
                                        ✕ Cancel Booking
                                    </button>

                                </form>

                            </div>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <!-- FOOTER LINKS -->

    <div class="footer-links">

        <a href="book_facility.php" class="back-link">
            ← Back to Facility Booking
        </a>

        <!-- Corrected homepage link -->
        <a href="index.php" class="back-link">
            Return to Homepage →
        </a>

    </div>

</main>

<footer>
    &copy; <?= date("Y") ?> Smart Campus Navigator. All rights reserved.
</footer>

</body>
</html>
