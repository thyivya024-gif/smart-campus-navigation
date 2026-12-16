
<?php
session_start();
require_once "config/db.php";

// Only logged-in students can edit bookings.
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    header("Location: login.php?type=student");
    exit;
}

$user_id = $_SESSION["user_id"];

$booking_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$booking_id) {
    die("Invalid booking ID.");
}

$error = "";
$success = "";

// Retrieve the student's pending booking.
$stmt = $pdo->prepare("
    SELECT
        b.booking_id,
        b.facility_id,
        b.booking_date,
        b.start_time,
        b.end_time,
        b.purpose,
        b.booking_status,
        f.facility_name
    FROM bookings b
    INNER JOIN facilities f
        ON b.facility_id = f.facility_id
    WHERE b.booking_id = ?
    AND b.user_id = ?
    AND b.booking_status = 'Pending'
");

$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch();

if (!$booking) {
    die("Booking not found or it can no longer be edited.");
}

// Handle form submission.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        empty($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $error = "Invalid request. Please try again.";

    } else {

        $facility_id = filter_input(INPUT_POST, "facility_id", FILTER_VALIDATE_INT);
        $booking_date = $_POST["booking_date"] ?? "";
        $start_time = $_POST["start_time"] ?? "";
        $end_time = $_POST["end_time"] ?? "";
        $purpose = trim($_POST["purpose"] ?? "");

        if (
            !$facility_id ||
            !$booking_date ||
            !$start_time ||
            !$end_time ||
            $purpose === ""
        ) {
            $error = "Please complete all booking details.";

        } elseif (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_date) ||
            !checkdate(
                (int)substr($booking_date, 5, 2),
                (int)substr($booking_date, 8, 2),
                (int)substr($booking_date, 0, 4)
            )
        ) {
            $error = "Please enter a valid booking date.";

        } elseif ($booking_date < date("Y-m-d")) {
            $error = "Past dates are not allowed.";

        } elseif (
            !preg_match('/^\d{2}:\d{2}$/', $start_time) ||
            !preg_match('/^\d{2}:\d{2}$/', $end_time) ||
            $start_time >= $end_time
        ) {
            $error = "End time must be later than start time.";

        } elseif (strlen($purpose) > 255) {
            $error = "Booking purpose must not exceed 255 characters.";

        } else {

            try {
                $pdo->beginTransaction();

                // Lock and verify the booking.
                $stmt = $pdo->prepare("
                    SELECT booking_id
                    FROM bookings
                    WHERE booking_id = ?
                    AND user_id = ?
                    AND booking_status = 'Pending'
                    FOR UPDATE
                ");

                $stmt->execute([$booking_id, $user_id]);

                if (!$stmt->fetch()) {
                    throw new Exception("This booking can no longer be edited.");
                }

                // Check facility availability.
                $stmt = $pdo->prepare("
                    SELECT facility_id
                    FROM facilities
                    WHERE facility_id = ?
                    AND availability_status = 'Available'
                    FOR UPDATE
                ");

                $stmt->execute([$facility_id]);

                if (!$stmt->fetch()) {
                    throw new Exception("The selected facility is unavailable.");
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
                    throw new Exception(
                        "This facility already has an approved booking during that time."
                    );
                }

                // Update the booking.
                $stmt = $pdo->prepare("
                    UPDATE bookings
                    SET
                        facility_id = ?,
                        booking_date = ?,
                        start_time = ?,
                        end_time = ?,
                        purpose = ?
                    WHERE booking_id = ?
                    AND user_id = ?
                    AND booking_status = 'Pending'
                ");

                $stmt->execute([
                    $facility_id,
                    $booking_date,
                    $start_time,
                    $end_time,
                    $purpose,
                    $booking_id,
                    $user_id
                ]);

                $pdo->commit();

                $_SESSION["booking_message"] =
                    "Your booking has been updated successfully.";

                header("Location: my_bookings.php");
                exit;

            } catch (Exception $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = $e instanceof PDOException
                    ? "Unable to update your booking. Please try again."
                    : $e->getMessage();
            }
        }
    }
}

// Retrieve available facilities.
$stmt = $pdo->query("
    SELECT facility_id, facility_name
    FROM facilities
    WHERE availability_status = 'Available'
    ORDER BY facility_name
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

    <title>Edit Booking | Smart Campus Navigator</title>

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
        }

        .brand {
            color: white;
            font-size: 20px;
            font-weight: 800;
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

        .container {
            max-width: 750px;
            margin: auto;
            padding: 45px 22px;
        }

        .header {
            background: linear-gradient(120deg, #142c4c, #24527d);
            padding: 32px;
            border-radius: 14px;
            color: white;
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 27px;
            margin-bottom: 10px;
        }

        .header p {
            color: #d1e2f3;
            font-size: 14px;
            line-height: 1.6;
        }

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 13px;
            border: 1px solid #e5eaf1;
            box-shadow: 0 5px 18px rgba(20,40,70,0.05);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #293b55;
            margin-bottom: 9px;
        }

        input, select, textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid #dce3ec;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            color: #293b55;
            background: #fff;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #278acb;
            box-shadow: 0 0 0 3px rgba(39,138,203,0.12);
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .time-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .notice {
            background: #fff5e6;
            color: #9a671d;
            padding: 13px;
            border-radius: 8px;
            font-size: 12px;
            line-height: 1.6;
            margin-bottom: 22px;
        }

        .alert {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.6;
        }

        .error {
            background: #fff0ed;
            color: #c94f43;
        }

        .buttons {
            display: flex;
            gap: 12px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 13px 20px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            text-align: center;
        }

        .save {
            background: #1e629c;
            color: white;
            flex: 1;
        }

        .save:hover {
            background: #174b78;
        }

        .back {
            background: #edf2f8;
            color: #40546c;
        }

        .back:hover {
            background: #dfe8f2;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #8995a8;
            font-size: 12px;
        }

        @media(max-width: 500px) {
            .time-grid {
                grid-template-columns: 1fr;
            }

            .form-card {
                padding: 22px;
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

    <a href="index.html" class="nav-link">Homepage</a>
</nav>

<main class="container">

    <section class="header">
        <h1>Edit Booking</h1>
        <p>Update your pending facility booking request.</p>
    </section>

    <section class="form-card">

        <div class="notice">
            Your booking is currently Pending. You can update its
            facility, date, time and purpose. Your changes will remain
            pending until the administrator reviews the request.
        </div>

        <?php if ($error): ?>
            <div class="alert error" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION["csrf_token"]) ?>"
            >

            <div class="form-group">
                <label for="facility_id">Select Facility</label>

                <select name="facility_id" id="facility_id" required>
                    <?php foreach ($facilities as $facility): ?>
                        <option
                            value="<?= e($facility["facility_id"]) ?>"
                            <?= (int)$booking["facility_id"] === (int)$facility["facility_id"] ? "selected" : "" ?>
                        >
                            <?= e($facility["facility_name"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="booking_date">Booking Date</label>

                <input
                    type="date"
                    name="booking_date"
                    id="booking_date"
                    min="<?= date("Y-m-d") ?>"
                    value="<?= e($booking["booking_date"]) ?>"
                    required
                >
            </div>

            <div class="time-grid">

                <div class="form-group">
                    <label for="start_time">Start Time</label>

                    <input
                        type="time"
                        name="start_time"
                        id="start_time"
                        value="<?= e(substr($booking["start_time"], 0, 5)) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="end_time">End Time</label>

                    <input
                        type="time"
                        name="end_time"
                        id="end_time"
                        value="<?= e(substr($booking["end_time"], 0, 5)) ?>"
                        required
                    >
                </div>

            </div>

            <div class="form-group">
                <label for="purpose">Booking Purpose</label>

                <textarea
                    name="purpose"
                    id="purpose"
                    maxlength="255"
                    required
                ><?= e($booking["purpose"]) ?></textarea>
            </div>

            <div class="buttons">

                <button type="submit" class="btn save">
                    Save Changes
                </button>

                <a href="my_bookings.php" class="btn back">
                    Cancel
                </a>

            </div>

        </form>

    </section>

</main>

<footer>
    &copy; <?= date("Y") ?> Smart Campus Navigator. All rights reserved.
</footer>

</body>
</html>
