
<?php
session_start();
require_once 'config/db.php';

$error = '';
$success = '';

$full_name = '';
$student_id = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (
        $full_name === '' ||
        $student_id === '' ||
        $email === '' ||
        $password === '' ||
        $confirm_password === ''
    ) {
        $error = 'Please complete all required fields.';

    } elseif (!preg_match("/^[a-zA-Z ]+$/", $full_name)) {
        $error = 'Please enter a valid full name using letters and spaces.';

    } elseif (strlen($student_id) > 30) {
        $error = 'Student ID must not exceed 30 characters.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';

    } elseif (strlen($email) > 150) {
        $error = 'Email address is too long.';

    } elseif (strlen($password) < 8) {
        $error = 'Password must contain at least 8 characters.';

    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';

    } else {

        try {
            $check = $pdo->prepare(
                "SELECT user_id FROM users
                 WHERE email = :email OR student_id = :student_id"
            );

            $check->execute([
                ':email' => $email,
                ':student_id' => $student_id
            ]);

            if ($check->fetch()) {

                $error = 'Email or student ID is already registered.';

            } else {

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $insert = $pdo->prepare(
                    "INSERT INTO users
                    (full_name, student_id, email, password, role, account_status)
                    VALUES
                    (:full_name, :student_id, :email, :password, 'student', 'active')"
                );

                $insert->execute([
                    ':full_name' => $full_name,
                    ':student_id' => $student_id,
                    ':email' => $email,
                    ':password' => $hashed_password
                ]);

                $success = 'Registration successful! You can now log in.';

                $full_name = '';
                $student_id = '';
                $email = '';
            }

        } catch (PDOException $e) {

            $error = 'Registration could not be completed. Please try again.';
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

    <title>Student Registration | MSU Campus Navigator</title>

    <link rel="stylesheet" href="css/auth.css">
</head>

<body class="auth-page">

    <main class="register-container">

        <div class="auth-brand">
            <div class="auth-brand-name">
                CAMPUS <strong>NAVIGATOR</strong>
            </div>

            <span class="auth-brand-tagline">
                MANAGEMENT AND SCIENCE UNIVERSITY
            </span>
        </div>

        <h1>Create Student Account</h1>

        <p>
            Register to access your MSU Campus Navigator account.
        </p>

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

        <form method="POST" action="register.php">

            <label for="full_name">Full Name</label>

            <input
                type="text"
                id="full_name"
                name="full_name"
                placeholder="Enter your full name"
                maxlength="100"
                autocomplete="name"
                value="<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label for="student_id">Student ID</label>

            <input
                type="text"
                id="student_id"
                name="student_id"
                placeholder="Enter your student ID"
                maxlength="30"
                autocomplete="off"
                value="<?= htmlspecialchars($student_id, ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label for="email">Email Address</label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email address"
                maxlength="150"
                autocomplete="email"
                value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Minimum 8 characters"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <label for="confirm_password">Confirm Password</label>

            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                placeholder="Re-enter your password"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <button type="submit">
                Create Student Account
            </button>

        </form>

        <p>
            Already have an account?
            <a href="login.php">Log In</a>
        </p>

        <p>
            <a href="index.html">← Back to Homepage</a>
        </p>

    </main>

</body>
</html>
