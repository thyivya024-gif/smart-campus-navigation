
<?php
session_start();

require_once "../config/db.php";

// Check administrator login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Verify administrator account
$stmt = $pdo->prepare("
    SELECT user_id, full_name, student_id, email, role,
           account_status, created_at
    FROM users
    WHERE user_id = ?
");
$stmt->execute([$_SESSION["user_id"]]);
$admin = $stmt->fetch();

if (!$admin || $admin["role"] !== "admin" ||
    $admin["account_status"] !== "active") {
    $_SESSION = [];
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// Create CSRF token
if (empty($_SESSION["admin_profile_csrf"])) {
    $_SESSION["admin_profile_csrf"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Process profile update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["admin_profile_csrf"], $token)) {
        $message = "Invalid request. Please refresh the page and try again.";
        $messageType = "error";

    } else {

        $fullName = trim($_POST["full_name"] ?? "");
        $email = trim($_POST["email"] ?? "");

        if (
            $fullName === "" ||
            !preg_match("/^[\p{L}][\p{L}\s'.-]*$/u", $fullName) ||
            mb_strlen($fullName) > 100
        ) {
            $message = "Please enter a valid full name.";
            $messageType = "error";

        } elseif (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 150
        ) {
            $message = "Please enter a valid email address.";
            $messageType = "error";

        } else {

            // Check whether another account uses this email
            $check = $pdo->prepare("
                SELECT user_id
                FROM users
                WHERE email = ? AND user_id != ?
            ");
            $check->execute([$email, $admin["user_id"]]);

            if ($check->fetch()) {
                $message = "This email address is already registered.";
                $messageType = "error";

            } else {

                $update = $pdo->prepare("
                    UPDATE users
                    SET full_name = ?, email = ?
                    WHERE user_id = ? AND role = 'admin'
                ");

                $update->execute([
                    $fullName,
                    $email,
                    $admin["user_id"]
                ]);

                // Refresh session details
                $_SESSION["full_name"] = $fullName;
                $_SESSION["email"] = $email;

                // Refresh profile information
                $admin["full_name"] = $fullName;
                $admin["email"] = $email;

                $message = "Administrator profile updated successfully!";
                $messageType = "success";

                // Renew CSRF token
                $_SESSION["admin_profile_csrf"] =
                    bin2hex(random_bytes(32));
            }
        }
    }
}

$initial = mb_strtoupper(mb_substr($admin["full_name"], 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrator Profile | Campus Navigator</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #26344a;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: #101d35;
            color: white;
            padding: 30px 20px;
            flex-shrink: 0;
        }

        .brand {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 40px;
            line-height: 1.4;
        }

        .brand span {
            color: #36c5e8;
        }

        .sidebar a {
            display: block;
            color: #cbd5e1;
            text-decoration: none;
            padding: 14px 15px;
            border-radius: 8px;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #203452;
            color: white;
        }

        .sidebar .logout {
            margin-top: 35px;
            color: #ffaaaa;
        }

        .main {
            flex: 1;
            padding: 35px;
            min-width: 0;
        }

        .topbar {
            margin-bottom: 30px;
        }

        .topbar h1 {
            font-size: 27px;
            color: #172944;
            margin-bottom: 8px;
        }

        .topbar p {
            color: #718096;
            font-size: 14px;
        }

        .profile-card {
            max-width: 850px;
            background: white;
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 5px 25px rgba(20, 40, 70, 0.06);
        }

        .profile-heading {
            display: flex;
            align-items: center;
            gap: 22px;
            padding-bottom: 28px;
            border-bottom: 1px solid #e8edf4;
            margin-bottom: 28px;
        }

        .avatar {
            width: 85px;
            height: 85px;
            border-radius: 50%;
            background: linear-gradient(135deg, #142b4c, #1686b5);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: bold;
            flex-shrink: 0;
        }

        .profile-heading h2 {
            color: #172944;
            font-size: 22px;
            margin-bottom: 7px;
        }

        .profile-heading p {
            color: #8290a3;
            font-size: 14px;
        }

        .section-title {
            font-size: 17px;
            margin-bottom: 22px;
            color: #172944;
        }

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        .detail {
            padding: 17px;
            background: #f7f9fc;
            border-radius: 10px;
            border: 1px solid #edf1f6;
            min-width: 0;
        }

        .detail label {
            display: block;
            color: #8390a2;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 9px;
        }

        .detail p {
            color: #253650;
            font-size: 15px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .status {
            color: #168653 !important;
        }

        .actions {
            margin-top: 28px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            border: none;
            border-radius: 8px;
            padding: 13px 21px;
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #176fa8;
            color: white;
        }

        .btn-primary:hover {
            background: #105985;
        }

        .btn-secondary {
            background: #e9eef5;
            color: #263c58;
        }

        .btn-secondary:hover {
            background: #dce4ee;
        }

        .message {
            padding: 14px 16px;
            border-radius: 8px;
            margin-bottom: 22px;
            font-size: 14px;
        }

        .success {
            background: #e8f7ef;
            color: #187344;
            border: 1px solid #bde7cd;
        }

        .error {
            background: #fff0f0;
            color: #b42323;
            border: 1px solid #f3c5c5;
        }

        .edit-form {
            display: none;
            margin-top: 28px;
            padding-top: 25px;
            border-top: 1px solid #e8edf4;
        }

        .edit-form.show {
            display: block;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            color: #40516a;
            margin-bottom: 9px;
        }

        .form-group input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #d8e0eb;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
        }

        .form-group input:focus {
            border-color: #1686b5;
            box-shadow: 0 0 0 3px rgba(22, 134, 181, 0.10);
        }

        .note {
            color: #8290a3;
            font-size: 12px;
            margin-top: 8px;
        }

        @media (max-width: 750px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .sidebar a {
                display: inline-block;
                margin-right: 5px;
            }

            .main {
                padding: 22px 15px;
            }

            .profile-card {
                padding: 22px;
            }

            .details-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="brand">
            CAMPUS<br>
            <span>NAVIGATOR</span>
        </div>

        <a href="dashboard.php">Dashboard</a>
        <a href="students.php">Student Records</a>
        <a href="accounts.php">Account Management</a>
        <a href="profile.php" class="active">My Profile</a>
        <a href="change_password.php">Change Password</a>
        <a href="../logout.php" class="logout">Logout</a>

    </aside>

    <main class="main">

        <div class="topbar">
            <h1>Administrator Profile</h1>
            <p>View and manage your administrator account information.</p>
        </div>

        <div class="profile-card">

            <?php if ($message !== ""): ?>
                <div class="message <?= e($messageType) ?>">
                    <?= e($message) ?>
                </div>
            <?php endif; ?>

            <div class="profile-heading">

                <div class="avatar">
                    <?= e($initial) ?>
                </div>

                <div>
                    <h2><?= e($admin["full_name"]) ?></h2>
                    <p>Campus System Administrator</p>
                </div>

            </div>

            <h3 class="section-title">Account Information</h3>

            <div class="details-grid">

                <div class="detail">
                    <label>Full Name</label>
                    <p><?= e($admin["full_name"]) ?></p>
                </div>

                <div class="detail">
                    <label>Email Address</label>
                    <p><?= e($admin["email"]) ?></p>
                </div>

                <div class="detail">
                    <label>Administrator ID</label>
                    <p><?= e($admin["student_id"]) ?></p>
                </div>

                <div class="detail">
                    <label>Account Role</label>
                    <p>Administrator</p>
                </div>

                <div class="detail">
                    <label>Account Status</label>
                    <p class="status"><?= e(ucfirst($admin["account_status"])) ?></p>
                </div>

                <div class="detail">
                    <label>Registration Date</label>
                    <p><?= e(date("d M Y", strtotime($admin["created_at"]))) ?></p>
                </div>

            </div>

            <div class="actions">

                <button type="button"
                        class="btn btn-primary"
                        id="editButton"
                        onclick="showEditForm()">
                    Edit Profile
                </button>

                <a href="change_password.php" class="btn btn-secondary">
                    Change Password
                </a>

            </div>

            <div class="edit-form" id="editForm">

                <h3 class="section-title">Edit Administrator Details</h3>

                <form method="POST" action="profile.php">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($_SESSION["admin_profile_csrf"]) ?>">

                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            maxlength="100"
                            value="<?= e($admin["full_name"]) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            maxlength="150"
                            value="<?= e($admin["email"]) ?>"
                            required
                        >
                    </div>

                    <p class="note">
                        Administrator ID and account role cannot be changed.
                    </p>

                    <div class="actions">

                        <button type="submit" class="btn btn-primary">
                            Save Changes
                        </button>

                        <button type="button"
                                class="btn btn-secondary"
                                onclick="hideEditForm()">
                            Cancel
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </main>

</div>

<script>
    function showEditForm() {
        document.getElementById("editForm").classList.add("show");
        document.getElementById("editButton").style.display = "none";
    }

    function hideEditForm() {
        document.getElementById("editForm").classList.remove("show");
        document.getElementById("editButton").style.display = "inline-block";
    }
</script>

</body>
</html>
