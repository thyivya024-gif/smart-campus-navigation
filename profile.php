
<?php
session_start();
require_once 'config/db.php';

// Only logged-in users can access this page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$error = '';
$success = '';

// Get the latest account information from the database
try {
    $query = $pdo->prepare(
        "SELECT user_id, full_name, student_id, email, role, account_status
         FROM users
         WHERE user_id = :user_id
         LIMIT 1"
    );

    $query->execute([
        ':user_id' => $_SESSION['user_id']
    ]);

    $user = $query->fetch();

    if (!$user || $user['account_status'] !== 'active') {
        $_SESSION = [];
        session_destroy();

        header("Location: login.php");
        exit;
    }

} catch (PDOException $e) {
    die("Unable to load your account information.");
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {

        $error = 'Invalid request. Please refresh the page and try again.';

    } elseif ($full_name === '' || $email === '') {

        $error = 'Please complete all required fields.';

    } elseif (!preg_match("/^[\p{L}][\p{L}\s'.-]*$/u", $full_name)) {

        $error = 'Please enter a valid full name.';

    } elseif (strlen($full_name) > 100) {

        $error = 'Full name must not exceed 100 characters.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = 'Please enter a valid email address.';

    } elseif (strlen($email) > 150) {

        $error = 'Email address is too long.';

    } else {

        try {
            // Check whether another account already uses this email
            $check = $pdo->prepare(
                "SELECT user_id FROM users
                 WHERE email = :email AND user_id != :user_id"
            );

            $check->execute([
                ':email' => $email,
                ':user_id' => $_SESSION['user_id']
            ]);

            if ($check->fetch()) {

                $error = 'This email address is already registered.';

            } else {

                // Update the student's profile
                $update = $pdo->prepare(
                    "UPDATE users
                     SET full_name = :full_name,
                         email = :email
                     WHERE user_id = :user_id"
                );

                $update->execute([
                    ':full_name' => $full_name,
                    ':email' => $email,
                    ':user_id' => $_SESSION['user_id']
                ]);

                // Update session information
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;

                // Refresh user information
                $user['full_name'] = $full_name;
                $user['email'] = $email;

                $success = 'Your profile has been updated successfully.';
            }

        } catch (PDOException $e) {

            $error = 'Unable to update your profile. Please try again.';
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

    <title>My Profile | MSU Campus Navigator</title>

    <link rel="stylesheet" href="css/auth.css">

    <style>
        .profile-container {
            max-width: 540px;
        }

        .profile-heading {
            text-align: center;
            margin-bottom: 25px;
        }

        .profile-icon {
            width: 76px;
            height: 76px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #f4e9ec;
            color: #701d32;
            font-size: 30px;
            font-weight: 700;
        }

        .profile-heading h1 {
            margin-bottom: 8px;
        }

        .profile-heading p {
            margin-bottom: 0;
        }

        .profile-details {
            margin-bottom: 24px;
            padding: 17px;
            background: #faf7f7;
            border: 1px solid #eee4e5;
            border-radius: 11px;
        }

        .profile-detail {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid #eee4e5;
            font-size: 13px;
        }

        .profile-detail:last-child {
            border-bottom: none;
        }

        .profile-detail span:first-child {
            color: #81747a;
            font-weight: 600;
        }

        .profile-detail span:last-child {
            color: #49373e;
            font-weight: 600;
            text-align: right;
            overflow-wrap: anywhere;
        }

        .profile-section-title {
            margin: 25px 0 12px;
            color: #701d32;
            font-size: 16px;
        }

        .profile-links {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 23px;
            font-size: 13px;
        }

        .profile-links a {
            text-decoration: none;
        }

        .profile-links a:hover {
            text-decoration: underline;
        }

        @media (max-width: 520px) {
            .profile-container {
                padding: 32px 23px;
            }

            .profile-detail {
                align-items: flex-start;
                flex-direction: column;
                gap: 5px;
            }

            .profile-detail span:last-child {
                text-align: left;
            }
        }
    </style>
</head>

<body class="auth-page">

    <main class="register-container profile-container">

        <div class="auth-brand">
            <div class="auth-brand-name">
                CAMPUS <strong>NAVIGATOR</strong>
            </div>

            <span class="auth-brand-tagline">
                MANAGEMENT AND SCIENCE UNIVERSITY
            </span>
        </div>

        <div class="profile-heading">

            <div class="profile-icon">
                <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
            </div>

            <h1>My Profile</h1>

            <p>
                View and manage your student account information.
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

        <h2 class="profile-section-title">Account Information</h2>

        <div class="profile-details">

            <div class="profile-detail">
                <span>Student ID</span>
                <span>
                    <?= htmlspecialchars($user['student_id'], ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

            <div class="profile-detail">
                <span>Account Role</span>
                <span>
                    <?= htmlspecialchars(ucfirst($user['role']), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

            <div class="profile-detail">
                <span>Account Status</span>
                <span>
                    <?= htmlspecialchars(ucfirst($user['account_status']), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

        </div>

        <h2 class="profile-section-title">Update Personal Details</h2>

        <form method="POST" action="profile.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <label for="full_name">Full Name</label>

            <input
                type="text"
                id="full_name"
                name="full_name"
                maxlength="100"
                autocomplete="name"
                value="<?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label for="email">Email Address</label>

            <input
                type="email"
                id="email"
                name="email"
                maxlength="150"
                autocomplete="email"
                value="<?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label for="student_id">Student ID</label>

            <input
                type="text"
                id="student_id"
                value="<?= htmlspecialchars($user['student_id'], ENT_QUOTES, 'UTF-8') ?>"
                disabled
            >

            <button type="submit">
                Update Profile
            </button>

        </form>

        <div class="profile-links">

            <a href="change_password.php">
                Change Password
            </a>

            <a href="logout.php">
                Log Out
            </a>

        </div>

        <p>
            <a href="index.html">← Back to Homepage</a>
        </p>

    </main>

</body>
</html>
