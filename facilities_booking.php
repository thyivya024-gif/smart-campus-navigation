
<?php
session_start();

// Only logged-in students can access facility bookings.
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "student"
) {
    header("Location: login.php?type=student");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Facilities Booking | Smart Campus Navigator</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: #f5f3f2;
            color: #293449;
            min-height: 100vh;
        }

        .navbar {
            background: #701d32;
            padding: 19px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand {
            color: white;
            font-size: 19px;
            font-weight: 800;
        }

        .brand span {
            color: #e8c58c;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .container {
            max-width: 1050px;
            margin: auto;
            padding: 55px 22px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 42px;
        }

        .eyebrow {
            color: #a77a53;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2px;
            margin-bottom: 13px;
        }

        .page-header h1 {
            color: #701d32;
            font-size: 34px;
            margin-bottom: 13px;
        }

        .page-header p {
            color: #7c8491;
            font-size: 14px;
            line-height: 1.7;
        }

        .booking-options {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 25px;
        }

        .booking-card {
            background: white;
            border: 1px solid #eadfe1;
            border-radius: 15px;
            padding: 35px;
            text-decoration: none;
            color: inherit;
            box-shadow: 0 5px 20px rgba(60, 20, 30, 0.05);
            transition: 0.25s;
        }

        .booking-card:hover {
            transform: translateY(-5px);
            border-color: #b78a70;
            box-shadow: 0 12px 28px rgba(60, 20, 30, 0.10);
        }

        .booking-icon {
            width: 62px;
            height: 62px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f7e9eb;
            color: #701d32;
            border-radius: 13px;
            font-size: 27px;
            margin-bottom: 24px;
        }

        .booking-card h2 {
            color: #701d32;
            font-size: 21px;
            margin-bottom: 13px;
        }

        .booking-card p {
            color: #7c8491;
            font-size: 13px;
            line-height: 1.8;
            min-height: 70px;
        }

        .card-link {
            display: inline-block;
            margin-top: 22px;
            color: #701d32;
            font-size: 13px;
            font-weight: 800;
        }

        .footer-links {
            display: flex;
            justify-content: space-between;
            margin-top: 38px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .back-link {
            color: #701d32;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #92929a;
            font-size: 12px;
        }

        @media(max-width: 650px) {
            .booking-options {
                grid-template-columns: 1fr;
            }

            .page-header h1 {
                font-size: 27px;
            }

            .container {
                padding: 35px 18px;
            }

            .booking-card {
                padding: 27px;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="brand">
            SMART <span>CAMPUS NAVIGATOR</span>
        </div>

        <!-- Corrected homepage link -->
        <a href="index.php" class="nav-link">
            Homepage
        </a>
    </nav>

    <main class="container">

        <section class="page-header">

            <p class="eyebrow">STUDENT SERVICES</p>

            <h1>Facilities Booking</h1>

            <p>
                Manage your campus facility reservations in one place.
                Choose an option below to continue.
            </p>

        </section>

        <section class="booking-options">

            <!-- BOOK A FACILITY -->

            <a href="book_facility.php" class="booking-card">

                <div class="booking-icon">📅</div>

                <h2>Book a Facility</h2>

                <p>
                    Explore the available campus facilities, check
                    their details and submit a new facility booking.
                </p>

                <span class="card-link">
                    Explore Facilities →
                </span>

            </a>

            <!-- MY BOOKINGS -->

            <a href="my_bookings.php" class="booking-card">

                <div class="booking-icon">📋</div>

                <h2>My Bookings</h2>

                <p>
                    View your previous and current bookings, check
                    approval statuses, edit pending bookings and
                    cancel bookings when necessary.
                </p>

                <span class="card-link">
                    View My Bookings →
                </span>

            </a>

        </section>

        <div class="footer-links">

            <!-- Corrected homepage link -->
            <a href="index.php" class="back-link">
                ← Return to Homepage
            </a>

            <a href="book_facility.php" class="back-link">
                Book a Facility →
            </a>

        </div>

    </main>

    <footer>
        &copy; <?= date("Y") ?> Smart Campus Navigator.
        All rights reserved.
    </footer>

</body>
</html>
