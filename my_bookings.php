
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
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Bookings | Smart Campus Navigator</title>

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

        .navbar {
            background: #142c4c;
            padding: 19px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .brand {
            color: white;
            font-size: 20px;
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

        .container {
            max-width: 1100px;
            margin: auto;
            padding: 45px 22px;
        }

        .page-header {
            background: linear-gradient(120deg, #142c4c, #24527d);
            padding: 35px;
            border-radius: 15px;
            color: white;
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .page-header p {
            color: #d1e2f3;
            font-size: 14px;
            line-height: 1.6;
        }

        .booking-count {
            display: inline-block;
            margin-top: 17px;
            padding: 8px 14px;
            background: rgba(255,255,255,0.13);
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .alert {
            padding: 15px 18px;
            border-radius: 9px;
            margin-bottom: 22px;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.6;
        }

        .alert-success {
            background: #e3f7ed;
            color: #188653;
            border: 1px solid #b9e8ce;
        }

        .alert-error {
            background: #fff0ed;
            color: #c94f43;
            border: 1px solid #f3c8c2;
        }

        .booking-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
        }

        .booking-card {
            background: white;
            border: 1px solid #e5eaf1;
            border-radius: 13px;
            padding: 25px;
            box-shadow: 0 5px 18px rgba(20,40,70,0.04);
            transition: 0.2s;
        }

        .booking-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 22px rgba(20,40,70,0.08);
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            padding-bottom: 18px;
            border-bottom: 1px solid #edf0f5;
            margin-bottom: 18px;
        }

        .facility-name {
            font-size: 19px;
            color: #172f50;
            font-weight: 700;
        }

        .booking-id {
            color: #8491a4;
            font-size: 11px;
            margin-top: 6px;
        }

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 800;
        }

        .approved {
            background: #e3f7ed;
            color: #188653;
        }

        .pending {
            background: #fff2df;
            color: #bd7922;
        }

        .rejected {
            background: #fff0ed;
            color: #c94f43;
        }

        .cancelled,
        .unknown {
            background: #edf0f4;
            color: #657184;
        }

        .details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px 12px;
        }

        .detail-item {
            min-width: 0;
        }

        .detail-label {
            display: block;
            color: #8995a8;
            font-size: 11px;
            margin-bottom: 7px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
        }

        .detail-value {
            color: #293b55;
            font-size: 13px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .purpose {
            grid-column: 1 / -1;
            padding: 13px;
            background: #f5f8fc;
            border-radius: 8px;
        }

        .booking-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid #edf0f5;
        }

        .action-button {
            display: inline-block;
            padding: 11px 15px;
            border-radius: 7px;
            text-decoration: none;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            transition: 0.2s;
        }

        /* EDIT BUTTON */

        .edit-button {
            background: #e5f2fc;
            color: #176fb5;
        }

        .edit-button:hover {
            background: #d0e8fa;
        }

        /* CANCEL BUTTON */

        .cancel-button {
            background: #fff0ee;
            color: #bd4439;
        }

        .cancel-button:hover {
            background: #ffded9;
        }

        .empty-state {
            background: white;
            padding: 55px 25px;
            text-align: center;
            border-radius: 13px;
            border: 1px solid #e5eaf1;
        }

        .empty-state h2 {
            color: #172f50;
            font-size: 21px;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #8491a4;
            font-size: 13px;
            margin-bottom: 22px;
            line-height: 1.7;
        }

        .button {
            display: inline-block;
            padding: 12px 20px;
            background: #1e4775;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            transition: 0.2s;
        }

        .button:hover {
            background: #153454;
        }

        .footer-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 32px;
        }

        .back-link {
            color: #1e629c;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #8995a8;
            font-size: 12px;
        }

        @media(max-width: 750px) {
            .booking-list {
                grid-template-columns: 1fr;
            }

            .page-header {
                padding: 27px 22px;
            }

            .page-header h1 {
                font-size: 23px;
            }
        }

        @media(max-width: 450px) {
            .navbar {
                padding: 17px 20px;
            }

            .brand {
                font-size: 16px;
            }

            .details {
                grid-template-columns: 1fr;
            }

            .purpose {
                grid-column: auto;
            }

            .container {
                padding: 25px 14px;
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
        Homepage
    </a>

</nav>

<main class="container">

    <section class="page-header">

        <h1>My Facility Bookings</h1>

        <p>
            Track your facility booking requests and check
            their latest approval status.
        </p>

        <span class="booking-count">
            Total Bookings: <?= count($bookings) ?>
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

    <?php if (empty($bookings)): ?>

        <section class="empty-state">

            <h2>No Bookings Yet</h2>

            <p>
                You have not submitted any facility booking
                requests. Explore the available campus facilities
                and make your first booking.
            </p>

            <a href="book_facility.php" class="button">
                Book a Facility
            </a>

        </section>

    <?php else: ?>

        <section class="booking-list">

            <?php foreach ($bookings as $booking): ?>

                <article class="booking-card">

                    <div class="card-top">

                        <div>

                            <h2 class="facility-name">
                                <?= e($booking["facility_name"]) ?>
                            </h2>

                            <p class="booking-id">
                                Booking ID: #<?= e($booking["booking_id"]) ?>
                            </p>

                        </div>

                        <span class="status <?= e(statusClass($booking["booking_status"])) ?>">
                            <?= e($booking["booking_status"]) ?>
                        </span>

                    </div>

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
                                onsubmit="return confirm('Are you sure you want to cancel this booking?');"
                            >

                                <input type="hidden" name="action" value="cancel">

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

        </section>

    <?php endif; ?>

    <!-- FOOTER LINKS -->

    <div class="footer-links">

        <a href="book_facility.php" class="back-link">
            ← Back to Facility Booking
        </a>

        <a href="index.html" class="back-link">
            Return to Homepage →
        </a>

    </div>

</main>

<footer>
    &copy; <?= date("Y") ?> Smart Campus Navigator. All rights reserved.
</footer>

</body>
</html>
