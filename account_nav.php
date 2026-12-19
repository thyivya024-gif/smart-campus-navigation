
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/db.php";

if (!isset($_SESSION['user_id'])) {
    echo '
        <div class="account-nav">
            <a href="login.php" class="account-link">Login</a>
            <a href="register.php" class="account-link account-register">Register</a>
        </div>
    ';
    exit;
}

$stmt = $pdo->prepare("
    SELECT user_id, full_name, role, account_status
    FROM users
    WHERE user_id = ?
    LIMIT 1
");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || $user['account_status'] !== 'active') {
    $_SESSION = [];
    session_destroy();

    echo '
        <div class="account-nav">
            <a href="login.php" class="account-link">Login</a>
            <a href="register.php" class="account-link account-register">Register</a>
        </div>
    ';
    exit;
}

$safeName = htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8');

if ($user['role'] === 'admin') {
    echo '
        <div class="account-nav">
            <span class="account-greeting">Hello, ' . $safeName . '</span>
            <a href="admin/dashboard.php" class="account-link">Admin Dashboard</a>
            <a href="logout.php" class="account-link account-logout">Logout</a>
        </div>
    ';
} else {
    echo '
        <div class="account-nav">
            <span class="account-greeting">Hello, ' . $safeName . '</span>
          <a href="profile.php" class="account-link">My Profile</a>
<a href="report_issue.php" class="account-link">Report an Issue</a>
<a href="my_issues.php" class="account-link">My Issue Reports</a>
<a href="logout.php" class="account-link account-logout">Logout</a> 
        </div>
    ';
}
?>
