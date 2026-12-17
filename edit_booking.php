<?php
date_default_timezone_set("Asia/Kuala_Lumpur");
session_start();
require_once "config/db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    header("Location: login.php?type=student");
    exit;
}

$userId = (int)$_SESSION["user_id"];
$bookingId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$bookingId) {
    die("Invalid booking ID.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$stmt = $pdo->prepare("
    SELECT b.booking_id, b.facility_id, b.booking_date, b.start_time,
           b.end_time, b.purpose, b.assigned_room, f.facility_name
    FROM bookings b
    INNER JOIN facilities f ON f.facility_id = b.facility_id
    WHERE b.booking_id = ? AND b.user_id = ? AND b.booking_status = 'Pending'
");
$stmt->execute([$bookingId, $userId]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$booking) {
    die("Booking not found or it can no longer be edited.");
}

$error = "";
$formFacility = (string)$booking["facility_id"];
$formDate = $booking["booking_date"];
$formStart = substr($booking["start_time"], 0, 5);
$formEnd = substr($booking["end_time"], 0, 5);
$formPurpose = $booking["purpose"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $postedFacility = filter_var($_POST["facility_id"] ?? "", FILTER_VALIDATE_INT);
    $postedDate = $_POST["booking_date"] ?? "";
    $postedStart = $_POST["start_time"] ?? "";
    $postedEnd = $_POST["end_time"] ?? "";
    $postedPurpose = $_POST["purpose"] ?? "";

    $postedDate = is_string($postedDate) ? $postedDate : "";
    $postedStart = is_string($postedStart) ? $postedStart : "";
    $postedEnd = is_string($postedEnd) ? $postedEnd : "";
    $postedPurpose = is_string($postedPurpose) ? trim($postedPurpose) : "";

    $formFacility = $postedFacility ? (string)$postedFacility : $formFacility;
    $formDate = $postedDate;
    $formStart = $postedStart;
    $formEnd = $postedEnd;
    $formPurpose = $postedPurpose;

    if (!is_string($token) || !hash_equals($_SESSION["csrf_token"], $token)) {
        $error = "Invalid request. Please refresh the page and try again.";
    } elseif (!$postedFacility || $postedFacility < 1 || $postedDate === "" || $postedStart === "" || $postedEnd === "" || $postedPurpose === "") {
        $error = "Please complete all booking details.";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $postedDate) ||
        !checkdate((int)substr($postedDate, 5, 2), (int)substr($postedDate, 8, 2), (int)substr($postedDate, 0, 4))) {
        $error = "Please enter a valid booking date.";
    } elseif ($postedDate < date("Y-m-d")) {
        $error = "Past dates are not allowed.";
    } elseif (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $postedStart) ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $postedEnd) || $postedEnd <= $postedStart) {
        $error = "Please enter valid times. End time must be later than start time.";
    } elseif ($postedDate === date("Y-m-d") && $postedStart <= date("H:i")) {
        $error = "Please select a future booking time.";
    } elseif (strlen($postedPurpose) > 255) {
        $error = "Booking purpose must not exceed 255 characters.";
    } else {
        try {
            $pdo->beginTransaction();

            // Lock this pending booking and confirm that it still belongs to the student.
            $stmt = $pdo->prepare("
                SELECT facility_id
                FROM bookings
                WHERE booking_id = ? AND user_id = ? AND booking_status = 'Pending'
                FOR UPDATE
            ");
            $stmt->execute([$bookingId, $userId]);
            $current = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$current) {
                throw new RuntimeException("This booking can no longer be edited.");
            }

            // Lock old and new facility rows in ascending order to serialize availability checks.
            $facilityIds = array_values(array_unique([(int)$current["facility_id"], (int)$postedFacility]));
            sort($facilityIds);
            $lockedFacilities = [];
            $lockStmt = $pdo->prepare("
                SELECT facility_id, facility_name, availability_status
                FROM facilities
                WHERE facility_id = ?
                FOR UPDATE
            ");
            foreach ($facilityIds as $id) {
                $lockStmt->execute([$id]);
                $row = $lockStmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $lockedFacilities[(int)$row["facility_id"]] = $row;
                }
            }

            $facility = $lockedFacilities[(int)$postedFacility] ?? null;
            if (!$facility) {
                throw new RuntimeException("The selected facility does not exist.");
            }
            if ($facility["availability_status"] !== "Available") {
                throw new RuntimeException("The selected facility is currently unavailable. Please choose another facility.");
            }

            $isDiscussionRoom = strtolower(trim($facility["facility_name"])) === "discussion room";
            $assignedRoom = null;

            if ($isDiscussionRoom) {
                foreach (["A", "B", "C", "D"] as $room) {
                    $stmt = $pdo->prepare("
                        SELECT booking_id
                        FROM bookings
                        WHERE facility_id = ?
                          AND booking_date = ?
                          AND booking_status IN ('Pending', 'Approved')
                          AND (assigned_room = ? OR assigned_room IS NULL)
                          AND booking_id <> ?
                          AND start_time < ?
                          AND end_time > ?
                        LIMIT 1
                    ");
                    $stmt->execute([$postedFacility, $postedDate, $room, $bookingId, $postedEnd, $postedStart]);
                    if (!$stmt->fetch()) {
                        $assignedRoom = $room;
                        break;
                    }
                }
                if ($assignedRoom === null) {
                    throw new RuntimeException("All Discussion Rooms (A, B, C and D) are occupied during that time. Please choose another date or time.");
                }
            } else {
                $stmt = $pdo->prepare("
                    SELECT booking_id
                    FROM bookings
                    WHERE facility_id = ?
                      AND booking_date = ?
                      AND booking_status IN ('Pending', 'Approved')
                      AND booking_id <> ?
                      AND start_time < ?
                      AND end_time > ?
                    LIMIT 1
                ");
                $stmt->execute([$postedFacility, $postedDate, $bookingId, $postedEnd, $postedStart]);
                if ($stmt->fetch()) {
                    throw new RuntimeException("This facility is already booked during that time. Please choose a different date or time.");
                }
            }

            $stmt = $pdo->prepare("
                UPDATE bookings
                SET facility_id = ?, booking_date = ?, start_time = ?, end_time = ?,
                    purpose = ?, assigned_room = ?
                WHERE booking_id = ? AND user_id = ? AND booking_status = 'Pending'
            ");
            $stmt->execute([$postedFacility, $postedDate, $postedStart, $postedEnd, $postedPurpose, $assignedRoom, $bookingId, $userId]);

            $pdo->commit();

            $_SESSION["booking_message"] = $isDiscussionRoom
                ? "Booking updated successfully. Your assigned Discussion Room is Room " . $assignedRoom . "."
                : "Your booking has been updated successfully.";

            header("Location: my_bookings.php");
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $ex instanceof PDOException
                ? "Unable to update your booking. Please try again."
                : $ex->getMessage();
        }
    }
}

$stmt = $pdo->prepare("
    SELECT facility_id, facility_name
    FROM facilities
    WHERE availability_status = 'Available' OR facility_id = ?
    ORDER BY facility_name
");
$stmt->execute([(int)$booking["facility_id"]]);
$facilities = $stmt->fetchAll(PDO::FETCH_ASSOC);

$isSelectedDiscussion = false;
foreach ($facilities as $f) {
    if ((int)$f["facility_id"] === (int)$formFacility &&
        strtolower(trim($f["facility_name"])) === "discussion room") {
        $isSelectedDiscussion = true;
        break;
    }
}

$availableRooms = [];
if ($isSelectedDiscussion && $formDate && $formStart && $formEnd && $formEnd > $formStart) {
    foreach (["A", "B", "C", "D"] as $room) {
        $stmt = $pdo->prepare("
            SELECT booking_id
            FROM bookings
            WHERE facility_id = ? AND booking_date = ?
              AND booking_status IN ('Pending', 'Approved')
              AND (assigned_room = ? OR assigned_room IS NULL)
              AND booking_id <> ?
              AND start_time < ? AND end_time > ?
            LIMIT 1
        ");
        $stmt->execute([(int)$formFacility, $formDate, $room, $bookingId, $formEnd, $formStart]);
        if (!$stmt->fetch()) {
            $availableRooms[] = $room;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Booking | Smart Campus Navigator</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--wine:#701d32;--deep:#2d0915;--gold:#d8bd86;--bg:#faf7f5}
body{font-family:"Segoe UI",Arial,sans-serif;background:var(--bg);color:#30232a;min-height:100vh}
.navbar{background:var(--deep);border-bottom:3px solid var(--gold);padding:18px 7%;display:flex;justify-content:space-between;align-items:center}
.brand{color:white;font-weight:800}.brand span{color:var(--gold)}
.nav-link{color:white;text-decoration:none;font-size:13px}
.container{max-width:760px;margin:auto;padding:40px 20px}
.hero{background:linear-gradient(120deg,var(--deep),var(--wine));color:white;padding:30px;border-radius:13px;margin-bottom:22px}
.hero h1{margin-bottom:8px}.hero p{color:#f0dfe4;font-size:13px}
.panel{background:white;border:1px solid #eee3e5;border-radius:13px;padding:30px}
.notice,.room-info,.room-error,.alert{padding:14px;border-radius:8px;margin-bottom:18px;font-size:13px;line-height:1.6}
.notice{background:#fff5e6;color:#94651e}.room-info{background:#e6f5ec;color:#187b4b}.room-error,.alert{background:#fff0ee;color:#bd4439}
.group{margin-bottom:18px}label{display:block;font-size:13px;font-weight:700;margin-bottom:8px;color:var(--deep)}
input,select,textarea{width:100%;padding:13px;border:1px solid #ddd;border-radius:7px;font:14px "Segoe UI",Arial;background:#fdfbfc}
textarea{min-height:100px;resize:vertical}
.times{display:grid;grid-template-columns:1fr 1fr;gap:15px}
.buttons{display:flex;gap:12px;margin-top:22px}
.btn{padding:13px 20px;border:0;border-radius:7px;text-decoration:none;font-weight:700;font-size:13px;text-align:center;cursor:pointer}
.save{background:var(--wine);color:white;flex:1}.back{background:#edf2f8;color:#40546c}
footer{text-align:center;padding:24px;color:#83747b;font-size:12px}
@media(max-width:520px){.panel{padding:20px}.times{grid-template-columns:1fr}.buttons{flex-direction:column}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">SMART <span>CAMPUS NAVIGATOR</span></div>
    <a class="nav-link" href="index.html">Homepage</a>
</nav>
<main class="container">
    <section class="hero">
        <h1>Edit Booking</h1>
        <p>Update your pending facility booking request.</p>
    </section>
    <section class="panel">
        <div class="notice"><strong>Booking Information</strong><br>Your booking is Pending. Changes remain Pending until reviewed by an administrator.</div>
        <?php if ($error): ?><div class="alert" role="alert">⚠ <?= e($error) ?></div><?php endif; ?>

        <form method="POST" action="edit_booking.php?id=<?= (int)$bookingId ?>">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">

            <div class="group">
                <label for="facility_id">Select Facility</label>
                <select name="facility_id" id="facility_id" required>
                    <?php foreach ($facilities as $f): ?>
                        <option value="<?= (int)$f["facility_id"] ?>" <?= (int)$formFacility === (int)$f["facility_id"] ? "selected" : "" ?>>
                            <?= e($f["facility_name"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="group">
                <label for="booking_date">Booking Date</label>
                <input type="date" name="booking_date" id="booking_date" min="<?= date("Y-m-d") ?>" value="<?= e($formDate) ?>" required>
            </div>

            <div class="times">
                <div class="group">
                    <label for="start_time">Start Time</label>
                    <input type="time" name="start_time" id="start_time" value="<?= e($formStart) ?>" required>
                </div>
                <div class="group">
                    <label for="end_time">End Time</label>
                    <input type="time" name="end_time" id="end_time" value="<?= e($formEnd) ?>" required>
                </div>
            </div>

            <?php if ($isSelectedDiscussion): ?>
                <?php if ($availableRooms): ?>
                    <div class="room-info"><strong>Available Discussion Rooms:</strong><br>
                        <?= e(implode(" | ", array_map(fn($r) => "Room " . $r, $availableRooms))) ?><br>
                        The system will automatically assign an available room when you save.
                    </div>
                <?php else: ?>
                    <div class="room-error"><strong>No rooms available.</strong><br>All Discussion Rooms (A, B, C and D) are occupied during this time. Choose another date or time.</div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="group">
                <label for="purpose">Booking Purpose</label>
                <textarea name="purpose" id="purpose" maxlength="255" required><?= e($formPurpose) ?></textarea>
            </div>

            <div class="buttons">
                <button type="submit" class="btn save">Save Changes</button>
                <a href="my_bookings.php" class="btn back">Cancel</a>
            </div>
        </form>
    </section>
</main>
<footer>&copy; <?= date("Y") ?> Smart Campus Navigator. All rights reserved.</footer>
<script>
const dateInput=document.getElementById("booking_date");
const startInput=document.getElementById("start_time");
const endInput=document.getElementById("end_time");
function updateLimits(){
    const n=new Date();
    const today=[n.getFullYear(),String(n.getMonth()+1).padStart(2,"0"),String(n.getDate()).padStart(2,"0")].join("-");
    if(dateInput.value===today){
        startInput.min=String(n.getHours()).padStart(2,"0")+":"+String(n.getMinutes()).padStart(2,"0");
    }else{startInput.removeAttribute("min");}
    endInput.min=startInput.value||"";
}
dateInput.addEventListener("change",updateLimits);
startInput.addEventListener("change",()=>{updateLimits();if(endInput.value&&endInput.value<=startInput.value)endInput.value="";});
updateLimits();
</script>
</body>
</html>
