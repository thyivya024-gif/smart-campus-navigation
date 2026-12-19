
<?php
session_start();

require_once "../config/db.php";

// Check whether the user is logged in.
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Verify the administrator's account directly from the database.
$stmt = $pdo->prepare("
    SELECT user_id, full_name, student_id, email, role, account_status
    FROM users
    WHERE user_id = :user_id
    LIMIT 1
");

$stmt->execute([
    "user_id" => $_SESSION["user_id"]
]);

$admin = $stmt->fetch();

// Only active administrators can access this dashboard.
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

// Get dashboard statistics.
$totalStudents = $pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'student'
")->fetchColumn();

$activeStudents = $pdo->query("
    SELECT COUNT(*) FROM users
    WHERE role = 'student' AND account_status = 'active'
")->fetchColumn();

$disabledStudents = $pdo->query("
    SELECT COUNT(*) FROM users
    WHERE role = 'student' AND account_status = 'disabled'
")->fetchColumn();

$totalAdmins = $pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'admin'
")->fetchColumn();

// Get the latest registered accounts.
$recentStmt = $pdo->query("
    SELECT full_name, student_id, email, account_status, created_at
    FROM users
    WHERE role = 'student'
    ORDER BY created_at DESC
    LIMIT 5
");

$recentStudents = $recentStmt->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$adminInitial = strtoupper(substr($admin["full_name"], 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Smart Campus Navigator</title>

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

        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */

        .sidebar {
            width: 255px;
            background: #101d35;
            color: white;
            padding: 28px 18px;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 10px 32px;
            border-bottom: 1px solid rgba(255,255,255,0.12);
        }

        .brand-icon {
            width: 43px;
            height: 43px;
            background: #2387d9;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .brand h2 {
            font-size: 16px;
            letter-spacing: 0.3px;
        }

        .brand p {
            color: #9aabc5;
            font-size: 11px;
            margin-top: 4px;
        }

        .menu-title {
            color: #8193af;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.5px;
            padding: 28px 12px 12px;
        }

        .menu a {
            display: flex;
            align-items: center;
            gap: 13px;
            color: #b9c7dc;
            text-decoration: none;
            padding: 13px 14px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 6px;
            transition: 0.2s;
        }

        .menu a:hover,
        .menu a.active {
            background: #203957;
            color: white;
        }

        .menu a.active {
            border-left: 3px solid #36a3f7;
        }

        .menu-icon {
            width: 20px;
            text-align: center;
            font-size: 17px;
        }

        .sidebar-bottom {
            margin-top: auto;
            padding-top: 25px;
        }

        .admin-mini {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 15px 10px;
            border-top: 1px solid rgba(255,255,255,0.12);
        }

        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #2387d9;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
        }

        .admin-mini strong {
            font-size: 12px;
            display: block;
        }

        .admin-mini small {
            color: #9aabc5;
            font-size: 10px;
        }

        /* MAIN CONTENT */

        .main-content {
            flex: 1;
            min-width: 0;
        }

        .topbar {
            height: 82px;
            background: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 38px;
            border-bottom: 1px solid #e8edf4;
        }

        .topbar h1 {
            font-size: 21px;
            color: #172b49;
        }

        .topbar p {
            font-size: 12px;
            color: #8996a8;
            margin-top: 5px;
        }

        .top-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .admin-label {
            background: #eaf4ff;
            color: #1874bd;
            padding: 9px 15px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 700;
        }

        .content {
            padding: 35px 38px;
        }

        .welcome-section {
            background: linear-gradient(115deg, #142c4c, #1d5687);
            color: white;
            padding: 30px 32px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 30px;
            box-shadow: 0 8px 20px rgba(22, 59, 96, 0.12);
        }

        .welcome-section h2 {
            font-size: 23px;
            margin-bottom: 9px;
        }

        .welcome-section p {
            color: #d1e2f3;
            font-size: 13px;
            line-height: 1.6;
        }

        .welcome-icon {
            font-size: 48px;
            opacity: 0.9;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 17px;
        }

        .section-heading h3 {
            font-size: 16px;
            color: #20344f;
        }

        .section-heading span {
            font-size: 11px;
            color: #8b98a9;
        }

        /* STATISTICS */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 17px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            border: 1px solid #e9eef5;
            box-shadow: 0 3px 12px rgba(24, 48, 79, 0.03);
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 19px;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            font-size: 19px;
        }

        .blue {
            background: #e8f3ff;
            color: #2183d1;
        }

        .green {
            background: #e6f7ef;
            color: #219766;
        }

        .orange {
            background: #fff2e5;
            color: #e28b35;
        }

        .purple {
            background: #f0ebff;
            color: #7957cf;
        }

        .stat-number {
            font-size: 27px;
            font-weight: 750;
            color: #172b49;
        }

        .stat-label {
            color: #8592a4;
            font-size: 12px;
            margin-top: 5px;
        }

        /* TABLE */

        .table-card {
            background: white;
            border: 1px solid #e9eef5;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(24, 48, 79, 0.03);
        }

        .table-header {
            padding: 20px 22px;
            border-bottom: 1px solid #edf1f6;
        }

        .table-header h3 {
            font-size: 15px;
            color: #20344f;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 620px;
        }

        th {
            background: #f8fafd;
            color: #8290a3;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            text-align: left;
            padding: 15px 20px;
        }

        td {
            padding: 16px 20px;
            border-top: 1px solid #f0f3f7;
            font-size: 12px;
            color: #536176;
        }

        td strong {
            color: #253851;
            font-size: 12px;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .status.active {
            background: #e6f7ef;
            color: #218b5c;
        }

        .status.disabled {
            background: #fff0ed;
            color: #cf5c4c;
        }

        .empty-state {
            text-align: center;
            padding: 35px;
            color: #8a97a8;
        }

        .footer {
            text-align: center;
            color: #9aa5b4;
            font-size: 11px;
            padding: 25px 10px;
        }

        .logout-link {
            color: #ffb8b8 !important;
        }

        /* RESPONSIVE DESIGN */

        @media (max-width: 1050px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .dashboard {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 18px;
            }

            .brand {
                padding-bottom: 18px;
            }

            .menu-title {
                padding-top: 18px;
            }

            .menu {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 5px;
            }

            .menu a {
                margin: 0;
                font-size: 11px;
                padding: 11px 8px;
            }

            .sidebar-bottom {
                margin-top: 15px;
                padding-top: 10px;
            }

            .topbar {
                padding: 0 18px;
                height: 70px;
            }

            .topbar h1 {
                font-size: 17px;
            }

            .content {
                padding: 22px 15px;
            }

            .welcome-section {
                padding: 23px 20px;
            }

            .welcome-section h2 {
                font-size: 19px;
            }

            .welcome-icon {
                font-size: 35px;
            }

            .stats-grid {
                gap: 10px;
            }

            .stat-card {
                padding: 16px;
            }

            .stat-number {
                font-size: 23px;
            }
        }

        @media (max-width: 380px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="dashboard">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            <div class="brand-icon">⌖</div>
            <div>
                <h2>Campus Navigator</h2>
                <p>ADMINISTRATION PANEL</p>
            </div>
        </div>

        <div class="menu-title">MAIN MENU</div>

        <nav class="menu">

            <a href="dashboard.php" class="active">
                <span class="menu-icon">▦</span>
                Dashboard
            </a>

            <a href="students.php">
                <span class="menu-icon">♙</span>
                Student Management
            </a>

            <a href="accounts.php">
                <span class="menu-icon">⚙</span>
                Account Management
            </a>

            <a href="profile.php">
                <span class="menu-icon">◎</span>
                Admin Profile
            </a>

            <a href="manage_issues.php">
                <span class="menu-icon">⚠</span>
                Manage Campus Issues
            </a>

            <!-- KAUSALYA: FACILITY BOOKING MANAGEMENT -->
            <a href="manage_bookings.php">
                <span class="menu-icon">▣</span>
                Manage Facility Bookings
            </a>

            <a href="change_password.php">
                <span class="menu-icon">♧</span>
                Security Settings
            </a>

        </nav>

        <div class="sidebar-bottom">

            <div class="menu-title">ACCOUNT</div>

            <nav class="menu">
                <a href="../logout.php" class="logout-link">
                    <span class="menu-icon">⇥</span>
                    Logout
                </a>
            </nav>

            <div class="admin-mini">
                <div class="avatar">
                    <?= e($adminInitial) ?>
                </div>

                <div>
                    <strong><?= e($admin["full_name"]) ?></strong>
                    <small>Administrator</small>
                </div>
            </div>

        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="topbar">
            <div>
                <h1>Dashboard Overview</h1>
                <p>Manage and monitor your campus system.</p>
            </div>

            <div class="top-right">
                <span class="admin-label">ADMINISTRATOR</span>
            </div>
        </header>

        <div class="content">

            <section class="welcome-section">
                <div>
                    <h2>Welcome back, <?= e($admin["full_name"]) ?>!</h2>

                    <p>
                        Welcome to the Smart Campus Navigator administration
                        panel. Monitor student accounts and manage the system
                        from one centralised dashboard.
                    </p>
                </div>

                <div class="welcome-icon">⌖</div>
            </section>

            <div class="section-heading">
                <h3>System Statistics</h3>
                <span>Live database information</span>
            </div>

            <section class="stats-grid">

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon blue">♙</div>
                    </div>

                    <div class="stat-number">
                        <?= e($totalStudents) ?>
                    </div>

                    <div class="stat-label">Total Students</div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon green">✓</div>
                    </div>

                    <div class="stat-number">
                        <?= e($activeStudents) ?>
                    </div>

                    <div class="stat-label">Active Students</div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon orange">!</div>
                    </div>

                    <div class="stat-number">
                        <?= e($disabledStudents) ?>
                    </div>

                    <div class="stat-label">Disabled Accounts</div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon purple">♙</div>
                    </div>

                    <div class="stat-number">
                        <?= e($totalAdmins) ?>
                    </div>

                    <div class="stat-label">Administrator Accounts</div>
                </div>

            </section>

            <div class="section-heading">
                <h3>Recently Registered Students</h3>
                <span>Latest 5 registrations</span>
            </div>

            <section class="table-card">

                <div class="table-header">
                    <h3>Student Registration Activity</h3>
                </div>

                <div class="table-wrapper">

                    <table>
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Student ID</th>
                                <th>Email Address</th>
                                <th>Account Status</th>
                                <th>Registration Date</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($recentStudents) > 0): ?>

                                <?php foreach ($recentStudents as $student): ?>

                                    <tr>
                                        <td>
                                            <strong><?= e($student["full_name"]) ?></strong>
                                        </td>

                                        <td>
                                            <?= e($student["student_id"]) ?>
                                        </td>

                                        <td>
                                            <?= e($student["email"]) ?>
                                        </td>

                                        <td>
                                            <span class="status <?= e($student["account_status"]) ?>">
                                                <?= e(ucfirst($student["account_status"])) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= e(date("d M Y", strtotime($student["created_at"]))) ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="5" class="empty-state">
                                        No student registrations found.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>

            </section>

            <div class="footer">
                Smart Campus Navigator | Administration Panel
            </div>

        </div>

    </main>

</div>

</body>
</html>
