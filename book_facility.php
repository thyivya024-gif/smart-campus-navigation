<?php
date_default_timezone_set("Asia/Kuala_Lumpur");
session_start();
require_once "config/db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    header("Location: login.php?type=student");
    exit;
}

$userId = (int)$_SESSION["user_id"];
$error = "";
$success = "";
$today = date("Y-m-d");

if (empty($_SESSION["booking_csrf"])) {
    $_SESSION["booking_csrf"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$facilityId = $_POST["facility_id"] ?? "";
$bookingDate = $_POST["booking_date"] ?? "";
$startTime = $_POST["start_time"] ?? "";
$endTime = $_POST["end_time"] ?? "";
$purpose = $_POST["purpose"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $facilityId = filter_var($facilityId, FILTER_VALIDATE_INT);
    $bookingDate = is_string($bookingDate) ? $bookingDate : "";
    $startTime = is_string($startTime) ? $startTime : "";
    $endTime = is_string($endTime) ? $endTime : "";
    $purpose = is_string($purpose) ? trim($purpose) : "";
    $token = $_POST["csrf_token"] ?? "";

    if (!is_string($token) || !hash_equals($_SESSION["booking_csrf"], $token)) {
        $error = "Invalid form submission. Please refresh and try again.";
    } elseif (!$facilityId || $facilityId < 1 || $bookingDate === "" || $startTime === "" || $endTime === "" || $purpose === "") {
        $error = "Please complete all booking details.";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $bookingDate) ||
        !checkdate((int)substr($bookingDate, 5, 2), (int)substr($bookingDate, 8, 2), (int)substr($bookingDate, 0, 4))) {
        $error = "Please enter a valid booking date.";
    } elseif ($bookingDate < $today) {
        $error = "Past dates are not allowed.";
    } elseif (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $startTime) ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $endTime) || $endTime <= $startTime) {
        $error = "Please enter valid times. End time must be later than start time.";
    } elseif ($bookingDate === $today && $startTime <= date("H:i")) {
        $error = "Please select a future booking time.";
    } elseif (strlen($purpose) > 255) {
        $error = "Booking purpose must not exceed 255 characters.";
    } else {
        try {
            $pdo->beginTransaction();

            // Lock the facility row. All booking creation/edit pages must do this
            // before checking availability to prevent simultaneous double-booking.
            $stmt = $pdo->prepare("SELECT facility_id, facility_name, availability_status FROM facilities WHERE facility_id = ? FOR UPDATE");
            $stmt->execute([$facilityId]);
            $facility = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$facility) {
                throw new RuntimeException("The selected facility does not exist.");
            }
            if ($facility["availability_status"] !== "Available") {
                throw new RuntimeException("This facility is currently unavailable. Please choose another facility.");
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
                          AND start_time < ?
                          AND end_time > ?
                        LIMIT 1
                    ");
                    $stmt->execute([$facilityId, $bookingDate, $room, $endTime, $startTime]);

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
                      AND start_time < ?
                      AND end_time > ?
                    LIMIT 1
                ");
                $stmt->execute([$facilityId, $bookingDate, $endTime, $startTime]);

                if ($stmt->fetch()) {
                    throw new RuntimeException("This facility is already booked during that time. Please choose a different date or time.");
                }
            }

            $stmt = $pdo->prepare("
                INSERT INTO bookings
                    (user_id, facility_id, booking_date, start_time, end_time, purpose, booking_status, assigned_room)
                VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?)
            ");
            $stmt->execute([$userId, $facilityId, $bookingDate, $startTime, $endTime, $purpose, $assignedRoom]);

            $pdo->commit();

            $_SESSION["booking_message"] = $isDiscussionRoom
                ? "Booking request submitted successfully. Your assigned Discussion Room is Room " . $assignedRoom . "."
                : "Booking request submitted successfully. Your booking status is Pending.";

            $_SESSION["booking_csrf"] = bin2hex(random_bytes(32));
            header("Location: my_bookings.php");
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $ex instanceof PDOException
                ? "Unable to submit your booking. Please try again."
                : $ex->getMessage();
        }
    }
}

$stmt = $pdo->query("
    SELECT f.facility_id, f.facility_name, f.facility_type, f.description,
           f.availability_status, l.location_name
    FROM facilities f
    INNER JOIN locations l ON l.location_id = f.location_id
    ORDER BY f.facility_name
");
$facilities = $stmt->fetchAll(PDO::FETCH_ASSOC);
$availableFacilities = array_values(array_filter($facilities, fn($f) => $f["availability_status"] === "Available"));
$totalFacilities = count($facilities);
$totalAvailable = count($availableFacilities);
$totalUnavailable = $totalFacilities - $totalAvailable;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book a Facility | Smart Campus Navigator</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--wine:#701d32;--deep:#2d0915;--gold:#d8bd86;--bg:#faf7f5;--text:#30232a}
body{font-family:"Segoe UI",Arial,sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
.navbar{background:var(--deep);border-bottom:3px solid var(--gold);padding:18px 7%;display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}
.brand{color:white;font-weight:800;font-size:19px}.brand span{color:var(--gold)}
.nav-links{display:flex;gap:10px;flex-wrap:wrap}.nav-link{color:white;text-decoration:none;padding:9px 12px;font-size:13px;border-radius:6px}.nav-link:hover,.active{background:var(--gold);color:var(--deep)}
.container{max-width:1200px;margin:auto;padding:35px 22px}
.hero{background:linear-gradient(120deg,var(--deep),var(--wine),#963c53);color:white;padding:42px;border-radius:15px;margin-bottom:25px}
.hero h1{font-size:32px;margin-bottom:10px}.hero p{line-height:1.7;color:#f0dfe4}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin:22px 0 35px}
.stat,.card,.booking{background:white;border:1px solid #eee3e5;border-radius:12px;padding:22px}
.stat strong{display:block;color:var(--wine);font-size:25px;margin-top:6px}
h2{color:var(--deep);margin-bottom:8px}.muted{color:#83747b;font-size:13px;line-height:1.6}
.facilities{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin:18px 0 35px}
.card h3{color:var(--wine);margin-bottom:8px}.card p{font-size:13px;line-height:1.6;color:#83747b;margin:8px 0}
.status{font-size:11px;font-weight:bold;color:#218653}
.booking{border-top:5px solid var(--wine);padding:30px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:20px}
.group{display:flex;flex-direction:column;gap:8px}.full{grid-column:1/-1}
label{font-size:13px;font-weight:700;color:var(--deep)}
input,select,textarea{width:100%;padding:13px;border:1px solid #e4d9dc;border-radius:7px;font:14px "Segoe UI",Arial;background:#fdfbfc}
textarea{min-height:100px;resize:vertical}
button{width:100%;padding:15px;margin-top:22px;border:0;border-radius:7px;background:var(--wine);color:white;font-weight:800;cursor:pointer}
button:disabled{background:#aaa;cursor:not-allowed}
.alert{padding:14px;border-radius:8px;margin:18px 0;font-size:13px;line-height:1.6}
.err{background:#fff0ee;color:#bd4439}.hint{font-size:11px;color:#83747b}
footer{text-align:center;background:var(--deep);color:#e7d5dc;padding:22px;border-top:3px solid var(--gold);font-size:12px}
@media(max-width:800px){.facilities{grid-template-columns:repeat(2,1fr)}}
@media(max-width:600px){.stats,.facilities,.grid{grid-template-columns:1fr}.full{grid-column:auto}.hero{padding:28px}.hero h1{font-size:26px}.booking{padding:20px}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">SMART <span>CAMPUS NAVIGATOR</span></div>
    <div class="nav-links">
        <a class="nav-link" href="index.html">Homepage</a>
        <a class="nav-link active" href="book_facility.php">Book a Facility</a>
        <a class="nav-link" href="my_bookings.php">My Bookings</a>
    </div>
</nav>
<main class="container">
    <section class="hero">
        <h1>Facility Booking</h1>
        <p>Explore campus facilities, check availability and submit your booking request.</p>
    </section>

    <?php if ($error): ?><div class="alert err" role="alert">⚠ <?= e($error) ?></div><?php endif; ?>

    <section class="stats">
        <div class="stat">TOTAL FACILITIES<strong><?= $totalFacilities ?></strong></div>
        <div class="stat">AVAILABLE<strong><?= $totalAvailable ?></strong></div>
        <div class="stat">UNAVAILABLE<strong><?= $totalUnavailable ?></strong></div>
    </section>

    <section>
        <h2>Campus Facilities</h2>
        <p class="muted">Check the current availability of each facility.</p>
        <div class="facilities">
        <?php foreach ($facilities as $f): ?>
            <article class="card">
                <h3><?= e($f["facility_name"]) ?></h3>
                <p><?= e($f["facility_type"]) ?></p>
                <p><?= e($f["description"]) ?></p>
                <p>📍 <?= e($f["location_name"]) ?></p>
                <span class="status" style="<?= $f["availability_status"] === "Available" ? "" : "color:#bd4439" ?>">
                    <?= e($f["availability_status"]) ?>
                </span>
            </article>
        <?php endforeach; ?>
        </div>
    </section>

    <section class="booking">
        <h2>Submit Booking Request</h2>
        <p class="muted">All requests are submitted with Pending status. Discussion Room bookings are automatically assigned Room A, B, C or D.</p>
        <form method="POST" action="book_facility.php">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION["booking_csrf"]) ?>">
            <div class="grid">
                <div class="group full">
                    <label for="facility_id">Select Facility *</label>
                    <select name="facility_id" id="facility_id" required>
                        <option value="">Choose a facility</option>
                        <?php foreach ($availableFacilities as $f): ?>
                            <option value="<?= (int)$f["facility_id"] ?>" <?= (string)$facilityId === (string)$f["facility_id"] ? "selected" : "" ?>>
                                <?= e($f["facility_name"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="group">
                    <label for="booking_date">Booking Date *</label>
                    <input type="date" id="booking_date" name="booking_date" min="<?= e($today) ?>" value="<?= e($bookingDate) ?>" required>
                </div>
                <div class="group">
                    <label for="start_time">Start Time *</label>
                    <input type="time" id="start_time" name="start_time" value="<?= e($startTime) ?>" required>
                </div>
                <div class="group">
                    <label for="end_time">End Time *</label>
                    <input type="time" id="end_time" name="end_time" value="<?= e($endTime) ?>" required>
                </div>
                <div class="group full">
                    <label for="purpose">Booking Purpose *</label>
                    <textarea id="purpose" name="purpose" maxlength="255" required><?= e($purpose) ?></textarea>
                    <span class="hint">Maximum 255 characters.</span>
                </div>
            </div>
            <button type="submit" <?= empty($availableFacilities) ? "disabled" : "" ?>>Submit Booking Request →</button>
        </form>
    </section>
    <p style="margin-top:22px"><a href="my_bookings.php" style="color:#701d32;font-weight:bold">View My Bookings →</a></p>
</main>
<footer>&copy; <?= date("Y") ?> Smart Campus Navigator. All rights reserved.</footer>
<script>
const dateInput=document.getElementById("booking_date");
const startInput=document.getElementById("start_time");
const endInput=document.getElementById("end_time");
function updateTimeLimits(){
    const now=new Date();
    const today=[now.getFullYear(),String(now.getMonth()+1).padStart(2,"0"),String(now.getDate()).padStart(2,"0")].join("-");
    if(dateInput.value===today){
        startInput.min=String(now.getHours()).padStart(2,"0")+":"+String(now.getMinutes()).padStart(2,"0");
    }else{startInput.removeAttribute("min");}
    endInput.min=startInput.value||"";
}
dateInput.addEventListener("change",updateTimeLimits);
startInput.addEventListener("change",()=>{updateTimeLimits();if(endInput.value&&endInput.value<=startInput.value)endInput.value="";});
updateTimeLimits();
</script>
</body>
</html>
