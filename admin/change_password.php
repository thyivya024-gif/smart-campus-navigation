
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
    SELECT user_id, full_name, password, role, account_status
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

// Generate CSRF token
if (empty($_SESSION["admin_password_csrf"])) {
    $_SESSION["admin_password_csrf"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Process password change
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["admin_password_csrf"], $token)) {

        $message = "Invalid request. Please refresh the page and try again.";
        $messageType = "error";

    } else {

        $currentPassword = $_POST["current_password"] ?? "";
        $newPassword = $_POST["new_password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if ($currentPassword === "" ||
            $newPassword === "" ||
            $confirmPassword === "") {

            $message = "Please complete all password fields.";
            $messageType = "error";

        } elseif (!password_verify($currentPassword, $admin["password"])) {

            $message = "Your current password is incorrect.";
            $messageType = "error";

        } elseif (strlen($newPassword) < 8) {

            $message = "Your new password must contain at least 8 characters.";
            $messageType = "error";

        } elseif ($newPassword !== $confirmPassword) {

            $message = "The new passwords do not match.";
            $messageType = "error";

        } elseif (password_verify($newPassword, $admin["password"])) {

            $message = "Your new password must be different from your current password.";
            $messageType = "error";

        } else {

            // Hash and update new password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            $update = $pdo->prepare("
                UPDATE users
                SET password = ?
                WHERE user_id = ? AND role = 'admin'
            ");

            $update->execute([
                $hashedPassword,
                $admin["user_id"]
            ]);

            $message = "Administrator password changed successfully!";
            $messageType = "success";

            // Clear password fields and renew token
            $_POST = [];

            $_SESSION["admin_password_csrf"] =
                bin2hex(random_bytes(32));
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Password | Campus Navigator</title>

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

        .password-card {
            max-width: 700px;
            background: white;
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 5px 25px rgba(20, 40, 70, 0.06);
        }

        .card-icon {
            width: 58px;
            height: 58px;
            border-radius: 14px;
            background: #e8f4fb;
            color: #176fa8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            margin-bottom: 20px;
        }

        .password-card h2 {
            color: #172944;
            font-size: 21px;
            margin-bottom: 9px;
        }

        .description {
            color: #8290a3;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 27px;
        }

        .form-group {
            margin-bottom: 22px;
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
            padding: 14px;
            border: 1px solid #d8e0eb;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
        }

        .form-group input:focus {
            border-color: #1686b5;
            box-shadow: 0 0 0 3px rgba(22, 134, 181, 0.10);
        }

        .password-note {
            background: #f3f8fc;
            border-left: 4px solid #1686b5;
            padding: 16px;
            border-radius: 7px;
            margin-bottom: 25px;
            color: #53677f;
            font-size: 13px;
            line-height: 1.7;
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

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 14px 22px;
            border: none;
            border-radius: 8px;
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

            .password-card {
                padding: 23px;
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
        <a href="profile.php">My Profile</a>
        <a href="change_password.php" class="active">Change Password</a>
        <a href="../logout.php" class="logout">Logout</a>

    </aside>

    <main class="main">

        <div class="topbar">
            <h1>Change Password</h1>
            <p>Update your administrator account password securely.</p>
        </div>

        <div class="password-card">

            <div class="card-icon">🔒</div>

            <h2>Update Your Password</h2>

            <p class="description">
                For security purposes, enter your current password
                before creating a new password for your administrator account.
            </p>

            <?php if ($message !== ""): ?>

                <div class="message <?= e($messageType) ?>">
                    <?= e($message) ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="change_password.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION["admin_password_csrf"]) ?>"
                >

                <div class="form-group">

                    <label for="current_password">Current Password</label>

                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        placeholder="Enter your current password"
                        autocomplete="current-password"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="new_password">New Password</label>

                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        placeholder="Enter your new password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="confirm_password">Confirm New Password</label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Confirm your new password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                </div>

                <div class="password-note">
                    <strong>Password Requirements</strong><br>
                    • Minimum 8 characters.<br>
                    • New password must differ from the current password.<br>
                    • Both new password fields must match.
                </div>

                <div class="actions">

                    <button type="submit" class="btn btn-primary">
                        Update Password
                    </button>

                    <a href="profile.php" class="btn btn-secondary">
                        Back to Profile
                    </a>

                </div>

            </form>

        </div>

    </main>

</div>

</body>
</html>