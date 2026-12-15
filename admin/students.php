
<?php
session_start();

require_once "../config/db.php";

// Check administrator login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php?type=admin");
    exit;
}

// Verify administrator account
$stmt = $pdo->prepare("
    SELECT user_id, full_name, role, account_status
    FROM users
    WHERE user_id = ?
");
$stmt->execute([$_SESSION["user_id"]]);
$admin = $stmt->fetch();

if (!$admin || $admin["role"] !== "admin" || $admin["account_status"] !== "active") {
    $_SESSION = [];
    session_destroy();
    header("Location: ../login.php?type=admin");
    exit;
}

// Search students
$search = trim($_GET["search"] ?? "");

$sql = "
    SELECT user_id, full_name, student_id, email,
           account_status, created_at
    FROM users
    WHERE role = 'student'
";

$params = [];

if ($search !== "") {
    $sql .= "
        AND (
            full_name LIKE ?
            OR student_id LIKE ?
            OR email LIKE ?
        )
    ";

    $keyword = "%" . $search . "%";
    $params = [$keyword, $keyword, $keyword];
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Student statistics
$totalStudents = (int) $pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'student'
")->fetchColumn();

$activeStudents = (int) $pdo->query("
    SELECT COUNT(*) FROM users
    WHERE role = 'student' AND account_status = 'active'
")->fetchColumn();

$disabledStudents = (int) $pdo->query("
    SELECT COUNT(*) FROM users
    WHERE role = 'student' AND account_status = 'disabled'
")->fetchColumn();

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management | Campus Navigator</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f3f6fb;
            color: #243047;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 255px;
            background: #101d35;
            color: white;
            padding: 30px 20px;
            flex-shrink: 0;
        }

        .brand {
            font-size: 21px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .brand span {
            color: #42c6e8;
        }

        .sidebar-subtitle {
            font-size: 12px;
            color: #aab8cf;
            margin-bottom: 38px;
        }

        .menu-title {
            font-size: 11px;
            color: #8495b0;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin: 25px 0 12px 10px;
        }

        .nav-link {
            display: block;
            text-decoration: none;
            color: #cbd5e4;
            padding: 13px 14px;
            border-radius: 9px;
            margin-bottom: 7px;
            font-size: 14px;
            transition: 0.2s;
        }

        .nav-link:hover,
        .nav-link.active {
            background: #203453;
            color: white;
        }

        .nav-link.active {
            border-left: 4px solid #42c6e8;
        }

        .main {
            flex: 1;
            min-width: 0;
            padding: 32px 38px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 32px;
        }

        .topbar h1 {
            font-size: 27px;
            color: #152744;
        }

        .topbar p {
            color: #8290a5;
            font-size: 13px;
            margin-top: 7px;
        }

        .admin-label {
            background: #e5f5fb;
            color: #087c9d;
            padding: 10px 16px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: bold;
        }

        .welcome {
            background: linear-gradient(120deg, #172d4d, #24527d);
            color: white;
            padding: 27px 30px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .welcome h2 {
            font-size: 21px;
            margin-bottom: 8px;
        }

        .welcome p {
            color: #d0deed;
            font-size: 13px;
            line-height: 1.6;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 13px;
            border: 1px solid #e9edf4;
            box-shadow: 0 4px 15px rgba(20, 40, 70, 0.04);
        }

        .stat-card p {
            color: #7d8ba0;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .stat-card h2 {
            font-size: 28px;
            color: #192c49;
        }

        .stat-card.total {
            border-top: 4px solid #3988d5;
        }

        .stat-card.active {
            border-top: 4px solid #20a779;
        }

        .stat-card.disabled {
            border-top: 4px solid #e19a48;
        }

        .content-card {
            background: white;
            border: 1px solid #e8edf4;
            border-radius: 14px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(20, 40, 70, 0.04);
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
        }

        .section-heading h2 {
            color: #192c49;
            font-size: 19px;
        }

        .section-heading p {
            color: #8793a6;
            font-size: 12px;
            margin-top: 6px;
        }

        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 22px;
        }

        .search-form input {
            flex: 1;
            min-width: 0;
            padding: 12px 15px;
            border: 1px solid #dce3ed;
            border-radius: 8px;
            outline: none;
            font-size: 13px;
        }

        .search-form input:focus {
            border-color: #328acb;
        }

        .search-btn,
        .reset-btn {
            border: none;
            border-radius: 8px;
            padding: 12px 19px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .search-btn {
            background: #1e4775;
            color: white;
        }

        .reset-btn {
            background: #edf1f6;
            color: #52647d;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th {
            text-align: left;
            background: #f5f7fb;
            color: #64738a;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px 13px;
        }

        td {
            padding: 16px 13px;
            border-bottom: 1px solid #edf0f5;
            font-size: 13px;
            color: #526078;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .student-name {
            color: #1d304e;
            font-weight: bold;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .status.active {
            background: #e2f6ed;
            color: #168456;
        }

        .status.disabled {
            background: #fff0e2;
            color: #c17428;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #8793a6;
        }

        .result-info {
            color: #8390a4;
            font-size: 12px;
            margin-top: 18px;
        }

        @media (max-width: 900px) {
            .sidebar {
                width: 210px;
            }

            .main {
                padding: 25px 20px;
            }
        }

        @media (max-width: 650px) {
            .layout {
                display: block;
            }

            .sidebar {
                width: 100%;
                padding: 20px;
            }

            .sidebar-subtitle {
                margin-bottom: 15px;
            }

            .menu-title {
                margin-top: 15px;
            }

            .main {
                padding: 22px 15px;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .section-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .search-form {
                flex-wrap: wrap;
            }

            .search-form input {
                flex-basis: 100%;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="brand">CAMPUS <span>NAVIGATOR</span></div>
        <p class="sidebar-subtitle">Administrator Control Panel</p>

        <div class="menu-title">Main Menu</div>

        <a href="dashboard.php" class="nav-link">Dashboard</a>
        <a href="students.php" class="nav-link active">Student Management</a>
        <a href="accounts.php" class="nav-link">Account Management</a>

        <div class="menu-title">Account</div>

        <a href="profile.php" class="nav-link">My Profile</a>
        <a href="change_password.php" class="nav-link">Change Password</a>
        <a href="../logout.php" class="nav-link">Logout</a>

    </aside>

    <main class="main">

        <div class="topbar">
            <div>
                <h1>Student Management</h1>
                <p>Manage and monitor registered student information.</p>
            </div>

            <div class="admin-label">
                ADMINISTRATOR
            </div>
        </div>

        <section class="welcome">
            <h2>Student Directory</h2>
            <p>
                View registered student accounts, search student information
                and monitor account registration status from one place.
            </p>
        </section>

        <section class="stats">

            <div class="stat-card total">
                <p>Total Students</p>
                <h2><?= $totalStudents ?></h2>
            </div>

            <div class="stat-card active">
                <p>Active Students</p>
                <h2><?= $activeStudents ?></h2>
            </div>

            <div class="stat-card disabled">
                <p>Disabled Students</p>
                <h2><?= $disabledStudents ?></h2>
            </div>

        </section>

        <section class="content-card">

            <div class="section-heading">
                <div>
                    <h2>Registered Students</h2>
                    <p>Student account records stored in the system.</p>
                </div>
            </div>

            <form method="GET" action="students.php" class="search-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Search by student name, ID or email..."
                    value="<?= e($search) ?>"
                >

                <button type="submit" class="search-btn">
                    Search
                </button>

                <a href="students.php" class="reset-btn">
                    Reset
                </a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Student Name</th>
                            <th>Student ID</th>
                            <th>Email Address</th>
                            <th>Account Status</th>
                            <th>Registration Date</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($students) > 0): ?>

                        <?php foreach ($students as $index => $student): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td class="student-name">
                                    <?= e($student["full_name"]) ?>
                                </td>

                                <td>
                                    <?= e($student["student_id"]) ?>
                                </td>

                                <td>
                                    <?= e($student["email"]) ?>
                                </td>

                                <td>
                                    <span class="status <?= e($student["account_status"]) ?>">
                                        <?= ucfirst(e($student["account_status"])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e(date("d M Y", strtotime($student["created_at"]))) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty">
                                No student accounts found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <p class="result-info">
                Showing <?= count($students) ?> student record(s).
            </p>

        </section>

    </main>

</div>

</body>
</html>