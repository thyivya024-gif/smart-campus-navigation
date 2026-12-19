
<?php
session_start();

require_once "../config/db.php";

// Check whether the user is logged in.
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Verify administrator account.
$stmt = $pdo->prepare("
    SELECT user_id, full_name, role, account_status
    FROM users
    WHERE user_id = :user_id
    LIMIT 1
");

$stmt->execute([
    "user_id" => $_SESSION["user_id"]
]);

$admin = $stmt->fetch();

// Only active administrators can access this page.
if (
    !$admin ||
    $admin["role"] !== "admin" ||
    $admin["account_status"] !== "active"
) {
    $_SESSION = [];
    session_destroy();

    header("Location: ../login.php");
    exit;
}

// Create CSRF token.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";

// Process booking approval or rejection.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";
    $bookingId = filter_input(INPUT_POST, "booking_id", FILTER_VALIDATE_INT);
    $newStatus = $_POST["booking_status"] ?? "";

    if (
        !hash_equals($_SESSION["csrf_token"], $token) ||
        !$bookingId ||
        !in_array($newStatus, ["Approved", "Rejected"], true)
    ) {
        $message = "Invalid request. Please try again.";

    } else {

        $updateStmt = $pdo->prepare("
            UPDATE bookings
            SET booking_status = :status
            WHERE booking_id = :booking_id
            AND booking_status = 'Pending'
        ");

        $updateStmt->execute([
            "status" => $newStatus,
            "booking_id" => $bookingId
        ]);

        if ($updateStmt->rowCount() > 0) {
            $message = "Booking successfully " . strtolower($newStatus) . ".";
        } else {
            $message = "This booking is no longer pending or could not be updated.";
        }
    }
}

// Retrieve all bookings with student and facility information.
$bookingStmt = $pdo->query("
    SELECT
        b.booking_id,
        b.booking_date,
        b.start_time,
        b.end_time,
        b.purpose,
        b.booking_status,
        b.assigned_room,
        u.full_name,
        u.student_id,
        f.facility_name
    FROM bookings b
    INNER JOIN users u
        ON b.user_id = u.user_id
    INNER JOIN facilities f
        ON b.facility_id = f.facility_id
    ORDER BY b.created_at DESC
");

$bookings = $bookingStmt->fetchAll();

// Dashboard statistics.
$totalBookings = count($bookings);

$pendingBookings = 0;
$approvedBookings = 0;
$rejectedBookings = 0;

foreach ($bookings as $booking) {
    if ($booking["booking_status"] === "Pending") {
        $pendingBookings++;
    } elseif ($booking["booking_status"] === "Approved") {
        $approvedBookings++;
    } elseif ($booking["booking_status"] === "Rejected") {
        $rejectedBookings++;
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Facility Bookings | Smart Campus Navigator</title>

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
        }

        .page {
            max-width: 1450px;
            margin: auto;
            padding: 35px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 28px;
        }

        .header h1 {
            color: #172b49;
            font-size: 25px;
        }

        .header p {
            color: #8996a8;
            font-size: 13px;
            margin-top: 6px;
        }

        .back-link {
            text-decoration: none;
            background: #203957;
            color: white;
            padding: 11px 17px;
            border-radius: 8px;
            font-size: 12px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            border: 1px solid #e9eef5;
            border-radius: 12px;
            padding: 22px;
        }

        .stat-card h2 {
            font-size: 27px;
            color: #172b49;
            margin-bottom: 7px;
        }

        .stat-card p {
            font-size: 12px;
            color: #8996a8;
        }

        .message {
            background: #e8f3ff;
            color: #1874bd;
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .table-card {
            background: white;
            border: 1px solid #e9eef5;
            border-radius: 12px;
            overflow: hidden;
        }

        .table-heading {
            padding: 22px;
            border-bottom: 1px solid #edf1f6;
        }

        .table-heading h2 {
            font-size: 16px;
            color: #20344f;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1050px;
            border-collapse: collapse;
        }

        th {
            background: #f8fafd;
            color: #8290a3;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: left;
            padding: 15px;
        }

        td {
            padding: 16px 15px;
            border-top: 1px solid #f0f3f7;
            font-size: 12px;
            color: #536176;
            vertical-align: middle;
        }

        td strong {
            color: #253851;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .Pending {
            background: #fff2e5;
            color: #d17a24;
        }

        .Approved {
            background: #e6f7ef;
            color: #218b5c;
        }

        .Rejected {
            background: #fff0ed;
            color: #cf5c4c;
        }

        .Cancelled {
            background: #edf0f5;
            color: #68778c;
        }

        .action-form {
            display: flex;
            gap: 6px;
        }

        .action-form button {
            border: none;
            border-radius: 6px;
            padding: 8px 10px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
        }

        .approve {
            background: #e6f7ef;
            color: #218b5c;
        }

        .reject {
            background: #fff0ed;
            color: #cf5c4c;
        }

        .no-action {
            color: #8996a8;
            font-size: 11px;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #8996a8;
        }

        .footer {
            text-align: center;
            padding: 25px;
            color: #9aa5b4;
            font-size: 11px;
        }

        @media (max-width: 800px) {
            .page {
                padding: 20px 12px;
            }

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .header {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<div class="page">

    <header class="header">
        <div>
            <h1>Manage Facility Bookings</h1>
            <p>View, monitor and manage student facility reservations.</p>
        </div>

        <a href="dashboard.php" class="back-link">
            Back to Dashboard
        </a>
    </header>

    <section class="stats">

        <div class="stat-card">
            <h2><?= e($totalBookings) ?></h2>
            <p>Total Bookings</p>
        </div>

        <div class="stat-card">
            <h2><?= e($pendingBookings) ?></h2>
            <p>Pending Bookings</p>
        </div>

        <div class="stat-card">
            <h2><?= e($approvedBookings) ?></h2>
            <p>Approved Bookings</p>
        </div>

        <div class="stat-card">
            <h2><?= e($rejectedBookings) ?></h2>
            <p>Rejected Bookings</p>
        </div>

    </section>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <section class="table-card">

        <div class="table-heading">
            <h2>Student Facility Reservations</h2>
        </div>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Student</th>
                        <th>Facility</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Assigned Room</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($bookings) > 0): ?>

                        <?php foreach ($bookings as $booking): ?>

                            <tr>
                                <td>
                                    #<?= e($booking["booking_id"]) ?>
                                </td>

                                <td>
                                    <strong><?= e($booking["full_name"]) ?></strong><br>
                                    <?= e($booking["student_id"]) ?>
                                </td>

                                <td>
                                    <?= e($booking["facility_name"]) ?>
                                </td>

                                <td>
                                    <?= e(date("d M Y", strtotime($booking["booking_date"]))) ?>
                                </td>

                                <td>
                                    <?= e(date("h:i A", strtotime($booking["start_time"]))) ?>
                                    -
                                    <?= e(date("h:i A", strtotime($booking["end_time"]))) ?>
                                </td>

                                <td>
                                    <?= e($booking["purpose"]) ?>
                                </td>

                                <td>
                                    <?= e($booking["assigned_room"] ?: "Not assigned") ?>
                                </td>

                                <td>
                                    <span class="status <?= e($booking["booking_status"]) ?>">
                                        <?= e($booking["booking_status"]) ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if ($booking["booking_status"] === "Pending"): ?>

                                        <form method="POST" class="action-form">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION["csrf_token"]) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="booking_id"
                                                value="<?= e($booking["booking_id"]) ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="booking_status"
                                                value="Approved"
                                                class="approve"
                                            >
                                                Approve
                                            </button>

                                            <button
                                                type="submit"
                                                name="booking_status"
                                                value="Rejected"
                                                class="reject"
                                            >
                                                Reject
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="no-action">No action</span>

                                    <?php endif; ?>

                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="empty">
                                No facility bookings found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>

    <footer class="footer">
        Smart Campus Navigator | Administration Panel
    </footer>

</div>

</body>
</html>
