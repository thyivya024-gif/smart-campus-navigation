
<?php
session_start();
require_once 'config/db.php';

// Protect the page from unauthorised access
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$error = '';
$success = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check that the account is still active
$checkUser = $pdo->prepare(
    "SELECT password, account_status
     FROM users
     WHERE user_id = :user_id
     LIMIT 1"
);

$checkUser->execute([
    ':user_id' => $_SESSION['user_id']
]);

$user = $checkUser->fetch();

if (!$user || $user['account_status'] !== 'active') {
    $_SESSION = [];
    session_destroy();

    header("Location: login.php");
    exit;
}

// Process password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {

        $error = 'Invalid request. Please refresh the page and try again.';

    } elseif (
        $current_password === '' ||
        $new_password === '' ||
        $confirm_password === ''
    ) {

        $error = 'Please complete all required fields.';

    } elseif (!password_verify($current_password, $user['password'])) {

        $error = 'Your current password is incorrect.';

    } elseif (strlen($new_password) < 8) {

        $error = 'New password must contain at least 8 characters.';

    } elseif ($new_password !== $confirm_password) {

        $error = 'New passwords do not match.';

    } elseif ($current_password === $new_password) {

        $error = 'Your new password must be different from your current password.';

    } else {

        try {
            // Hash the new password securely
            $hashed_password = password_hash(
                $new_password,
                PASSWORD_DEFAULT
            );

            // Update the password in the database
            $update = $pdo->prepare(
                "UPDATE users
                 SET password = :password
                 WHERE user_id = :user_id"
            );

            $update->execute([
                ':password' => $hashed_password,
                ':user_id' => $_SESSION['user_id']
            ]);

            $success = 'Your password has been changed successfully.';

            // Clear password fields after successful update
            $_POST = [];

            // Refresh the token after a successful password change
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        } catch (PDOException $e) {

            $error = 'Unable to change your password. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#701d32">

    <title>Change Password | MSU Campus Navigator</title>

    <link rel="stylesheet" href="css/auth.css">

    <style>
        .password-container {
            max-width: 480px;
        }

        .password-heading {
            text-align: center;
            margin-bottom: 28px;
        }

        .password-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 17px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #f4e9ec;
            color: #701d32;
            font-size: 29px;
        }

        .password-heading h1 {
            margin-bottom: 9px;
        }

        .password-heading p {
            margin-bottom: 0;
        }

        .password-note {
            padding: 14px 16px;
            margin: 20px 0;
            border-radius: 9px;
            background: #faf7f7;
            border: 1px solid #eee4e5;
            color: #75656b;
            font-size: 12px;
            line-height: 1.7;
        }

        .password-links {
            text-align: center;
            margin-top: 24px;
            font-size: 13px;
        }

        @media (max-width: 520px) {
            .password-container {
                padding: 32px 23px;
            }
        }
    </style>
</head>

<body class="auth-page">

    <main class="register-container password-container">

        <div class="auth-brand">
            <div class="auth-brand-name">
                CAMPUS <strong>NAVIGATOR</strong>
            </div>

            <span class="auth-brand-tagline">
                MANAGEMENT AND SCIENCE UNIVERSITY
            </span>
        </div>

        <div class="password-heading">

            <div class="password-icon">
                &#128274;
            </div>

            <h1>Change Password</h1>

            <p>
                Update your password to keep your account secure.
            </p>

        </div>

        <?php if ($error !== ''): ?>

            <div class="error-message" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>

        <?php if ($success !== ''): ?>

            <div class="success-message" role="status">
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>

        <div class="password-note">
            <strong>Password requirements</strong><br>
            • Enter your current password correctly.<br>
            • Your new password must contain at least 8 characters.<br>
            • Confirm your new password before submitting.
        </div>

        <form method="POST" action="change_password.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <label for="current_password">Current Password</label>

            <input
                type="password"
                id="current_password"
                name="current_password"
                placeholder="Enter your current password"
                autocomplete="current-password"
                required
            >

            <label for="new_password">New Password</label>

            <input
                type="password"
                id="new_password"
                name="new_password"
                placeholder="Minimum 8 characters"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <label for="confirm_password">Confirm New Password</label>

            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                placeholder="Re-enter your new password"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <button type="submit">
                Update Password
            </button>

        </form>

        <div class="password-links">
            <a href="profile.php">← Back to My Profile</a>
        </div>

    </main>

</body>
</html>
