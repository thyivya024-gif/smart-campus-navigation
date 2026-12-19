
<?php
session_start();

require_once "config/db.php";

// Redirect users who are already logged in.
if (isset($_SESSION["user_id"])) {
    if (($_SESSION["role"] ?? "") === "admin") {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$error = "";
$loginInput = "";
$portal = $_GET["type"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $portal = $_POST["portal"] ?? "";
}

if (!in_array($portal, ["student", "admin"], true)) {
    $portal = "";
}

// Create CSRF token.
if (empty($_SESSION["login_csrf"])) {
    $_SESSION["login_csrf"] = bin2hex(random_bytes(32));
}

// Process login.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $loginInput = trim($_POST["login"] ?? "");
    $password = $_POST["password"] ?? "";
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["login_csrf"], $submittedToken)) {
        $error = "Invalid form submission. Please refresh and try again.";

    } elseif ($portal === "") {
        $error = "Please select a valid login portal.";

    } elseif ($loginInput === "" || $password === "") {
        $error = "Please enter both your login ID and password.";

    } else {

        try {
            $stmt = $pdo->prepare("
                SELECT
                    user_id,
                    full_name,
                    student_id,
                    email,
                    password,
                    role,
                    account_status
                FROM users
                WHERE email = :email
                   OR student_id = :student_id
                LIMIT 1
            ");

            $stmt->execute([
                "email" => $loginInput,
                "student_id" => $loginInput
            ]);

            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user["password"])) {

                $error = "Invalid login ID or password.";

            } elseif (
                ($portal === "admin" && $user["role"] !== "admin") ||
                ($portal === "student" && $user["role"] !== "student")
            ) {

                $error = "These login details do not match the selected portal.";

            } elseif ($user["account_status"] !== "active") {

                $error = "Your account has been disabled. Please contact the administrator.";

            } else {

                // Regenerate session ID after successful authentication.
                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["student_id"] = $user["student_id"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];
                $_SESSION["account_status"] = $user["account_status"];

                // Generate a fresh login token.
                unset($_SESSION["login_csrf"]);

                if ($user["role"] === "admin") {
                    header("Location: admin/dashboard.php");
                    exit;
                }

                // Redirect students to the correct homepage.
                header("Location: index.php");
                exit;
            }

        } catch (PDOException $e) {
            $error = "Unable to process your login. Please try again.";
        }
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$isAdmin = ($portal === "admin");

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= $isAdmin ? "Administrator Login" : "Login" ?>
        | Smart Campus Navigator
    </title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
            background: <?= $isAdmin
                ? "linear-gradient(135deg, #101d35, #1d4770)"
                : "linear-gradient(135deg, #f8edf0, #f5f0e8)" ?>;
            color: #263449;
        }

        .page-container {
            width: 100%;
            max-width: 980px;
        }

        .brand-heading {
            text-align: center;
            margin-bottom: 30px;
        }

        .brand-icon {
            width: 58px;
            height: 58px;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 13px;
            border-radius: 16px;
            background: <?= $isAdmin ? "#2387d9" : "#701d32" ?>;
            color: white;
            font-size: 29px;
        }

        .brand-heading h1 {
            color: <?= $isAdmin ? "#ffffff" : "#701d32" ?>;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .brand-heading p {
            color: <?= $isAdmin ? "#c7d8eb" : "#81747a" ?>;
            font-size: 13px;
        }

        /* PORTAL SELECTION */

        .portal-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
        }

        .portal-card {
            background: white;
            border-radius: 17px;
            padding: 35px 30px;
            text-align: center;
            text-decoration: none;
            transition: 0.25s;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid #e9edf3;
        }

        .portal-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 17px 35px rgba(0, 0, 0, 0.13);
        }

        .portal-icon {
            width: 68px;
            height: 68px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 19px;
            font-size: 31px;
        }

        .student-icon {
            background: #f8e9ee;
            color: #701d32;
        }

        .admin-icon {
            background: #e8f3ff;
            color: #176fb5;
        }

        .portal-card h2 {
            font-size: 21px;
            margin-bottom: 10px;
        }

        .student-title {
            color: #701d32;
        }

        .admin-title {
            color: #163b63;
        }

        .portal-card p {
            color: #7c8797;
            font-size: 13px;
            line-height: 1.7;
            min-height: 44px;
            margin-bottom: 22px;
        }

        .portal-button {
            display: block;
            width: 100%;
            padding: 13px;
            border-radius: 9px;
            color: white;
            font-weight: 700;
            font-size: 13px;
        }

        .student-button {
            background: #701d32;
        }

        .admin-button {
            background: #176fb5;
        }

        /* LOGIN FORM */

        .login-card {
            max-width: 470px;
            margin: 0 auto;
            background: white;
            padding: 38px;
            border-radius: 18px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.13);
        }

        .login-top {
            text-align: center;
            margin-bottom: 27px;
        }

        .login-top .portal-icon {
            margin-bottom: 14px;
        }

        .login-top h2 {
            color: <?= $isAdmin ? "#163b63" : "#701d32" ?>;
            font-size: 23px;
            margin-bottom: 7px;
        }

        .login-top p {
            color: #8792a2;
            font-size: 12px;
        }

        .role-label {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.8px;
            margin-top: 13px;
            background: <?= $isAdmin ? "#e8f3ff" : "#f8e9ee" ?>;
            color: <?= $isAdmin ? "#176fb5" : "#701d32" ?>;
        }

        .form-group {
            margin-bottom: 19px;
        }

        .form-group label {
            display: block;
            color: #344258;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .form-group input {
            width: 100%;
            padding: 14px;
            border: 1px solid #dce2ea;
            border-radius: 9px;
            outline: none;
            font-size: 13px;
            transition: 0.2s;
        }

        .form-group input:focus {
            border-color: <?= $isAdmin ? "#2387d9" : "#701d32" ?>;
            box-shadow: 0 0 0 3px <?= $isAdmin
                ? "rgba(35,135,217,0.10)"
                : "rgba(112,29,50,0.09)" ?>;
        }

        .submit-button {
            width: 100%;
            border: none;
            border-radius: 9px;
            padding: 14px;
            color: white;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            background: <?= $isAdmin ? "#176fb5" : "#701d32" ?>;
            transition: 0.2s;
        }

        .submit-button:hover {
            background: <?= $isAdmin ? "#10558d" : "#541426" ?>;
            transform: translateY(-1px);
        }

        .error-message {
            background: #fff0f0;
            border: 1px solid #f0cccc;
            color: #b52b36;
            border-radius: 8px;
            padding: 12px;
            font-size: 12px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 21px;
            color: <?= $isAdmin ? "#176fb5" : "#701d32" ?>;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .form-note {
            margin-top: 21px;
            padding: 12px;
            border-radius: 8px;
            background: <?= $isAdmin ? "#eef6fd" : "#faf4f5" ?>;
            color: #69788a;
            font-size: 11px;
            line-height: 1.6;
            text-align: center;
        }

        .bottom-link {
            text-align: center;
            margin-top: 25px;
            color: <?= $isAdmin ? "#d4e2f1" : "#82747a" ?>;
            font-size: 12px;
        }

        .bottom-link a {
            color: inherit;
            font-weight: 700;
            text-decoration: none;
        }

        @media (max-width: 650px) {
            .portal-grid {
                grid-template-columns: 1fr;
            }

            .brand-heading h1 {
                font-size: 22px;
            }

            .portal-card {
                padding: 28px 22px;
            }

            .login-card {
                padding: 28px 22px;
            }
        }
    </style>
</head>

<body>

<div class="page-container">

    <header class="brand-heading">

        <div class="brand-icon">⌖</div>

        <h1>Smart Campus Navigator</h1>

        <p>
            <?= $portal === ""
                ? "Choose your portal to continue."
                : ($isAdmin
                    ? "Secure access for campus administrators."
                    : "Sign in to explore your campus.") ?>
        </p>

    </header>

    <?php if ($portal === ""): ?>

        <!-- PORTAL SELECTION -->

        <section class="portal-grid">

            <a href="login.php?type=student" class="portal-card">

                <div class="portal-icon student-icon">♙</div>

                <h2 class="student-title">Student Portal</h2>

                <p>
                    Access campus navigation, explore locations
                    and manage your student account.
                </p>

                <span class="portal-button student-button">
                    Student Login →
                </span>

            </a>

            <a href="login.php?type=admin" class="portal-card">

                <div class="portal-icon admin-icon">♜</div>

                <h2 class="admin-title">Administrator Portal</h2>

                <p>
                    Access the administration dashboard and
                    manage student accounts and system activities.
                </p>

                <span class="portal-button admin-button">
                    Administrator Login →
                </span>

            </a>

        </section>

    <?php else: ?>

        <!-- STUDENT OR ADMIN LOGIN FORM -->

        <section class="login-card">

            <div class="login-top">

                <div class="portal-icon <?= $isAdmin ? "admin-icon" : "student-icon" ?>">
                    <?= $isAdmin ? "♜" : "♙" ?>
                </div>

                <h2>
                    <?= $isAdmin ? "Administrator Sign In" : "Student Sign In" ?>
                </h2>

                <p>
                    <?= $isAdmin
                        ? "Enter your administrator credentials to continue."
                        : "Enter your student credentials to access your account." ?>
                </p>

                <span class="role-label">
                    <?= $isAdmin ? "ADMINISTRATOR ACCESS" : "STUDENT ACCESS" ?>
                </span>

            </div>

            <?php if ($error !== ""): ?>
                <div class="error-message">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">

                <input
                    type="hidden"
                    name="portal"
                    value="<?= e($portal) ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION["login_csrf"]) ?>"
                >

                <div class="form-group">

                    <label for="login">
                        <?= $isAdmin
                            ? "Staff ID or Administrator Email"
                            : "Student ID or Student Email" ?>
                    </label>

                    <input
                        type="text"
                        id="login"
                        name="login"
                        placeholder="<?= $isAdmin
                            ? "Enter your staff ID or email"
                            : "Enter your student ID or email" ?>"
                        value="<?= e($loginInput) ?>"
                        required
                        autocomplete="username"
                    >

                </div>

                <div class="form-group">

                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >

                </div>

                <button type="submit" class="submit-button">
                    <?= $isAdmin ? "Access Admin Dashboard" : "Sign In to Student Portal" ?>
                </button>

            </form>

            <?php if (!$isAdmin): ?>

                <div class="form-note">
                    New student? Create an account to access
                    the Smart Campus Navigator.
                    <br><br>
                    <a href="register.php" style="color:#701d32;font-weight:700;">
                        Register Here
                    </a>
                </div>

            <?php else: ?>

                <div class="form-note">
                    This portal is restricted to authorised
                    campus administrators.
                </div>

            <?php endif; ?>

            <a href="login.php" class="back-link">
                ← Back to portal selection
            </a>

        </section>

    <?php endif; ?>

    <div class="bottom-link">
        <a href="index.php">← Return to Campus Homepage</a>
    </div>

</div>

</body>
</html>
