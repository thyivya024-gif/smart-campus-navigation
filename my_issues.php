
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT role, account_status
    FROM users
    WHERE user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || $user['account_status'] !== 'active') {
    session_destroy();
    header("Location: login.php");
    exit;
}

if ($user['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        campus_issues.issue_id,
        campus_issues.issue_category,
        campus_issues.issue_description,
        campus_issues.issue_image,
        campus_issues.issue_status,
        campus_issues.reported_date,
        locations.location_name
    FROM campus_issues
    INNER JOIN locations
        ON campus_issues.location_id = locations.location_id
    WHERE campus_issues.user_id = ?
    ORDER BY campus_issues.reported_date DESC
");

$stmt->execute([$_SESSION['user_id']]);
$issues = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Issue Reports | MSU Campus Navigator</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: "Segoe UI", Arial, sans-serif;
    background: #f8f6f3;
    color: #343434;
}

.topbar {
    background: white;
    padding: 18px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #eee;
}

.brand {
    color: #701d32;
    font-size: 19px;
    font-weight: 700;
    text-decoration: none;
    letter-spacing: 1px;
}

.brand span {
    color: #b28a45;
}

.nav-link {
    color: #701d32;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.hero {
    background: linear-gradient(120deg, #701d32, #421321);
    color: white;
    padding: 50px 20px;
    text-align: center;
}

.eyebrow {
    color: #e8c98d;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 2px;
}

.hero h1 {
    font-size: 31px;
    margin: 12px 0;
}

.hero p {
    color: #f0dfe3;
    font-size: 14px;
}

.container {
    max-width: 900px;
    margin: -20px auto 50px;
    padding: 0 20px;
    position: relative;
}

.reports-panel {
    background: white;
    padding: 30px;
    border-radius: 13px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.07);
}

.reports-panel h2 {
    color: #701d32;
    font-size: 21px;
    margin-top: 0;
}

.intro {
    color: #888;
    font-size: 13px;
    margin-bottom: 25px;
}

.issue-card {
    border: 1px solid #eee3e5;
    border-left: 4px solid #701d32;
    border-radius: 9px;
    padding: 23px;
    margin-top: 18px;
    background: #fff;
}

.issue-card h3 {
    color: #701d32;
    margin-top: 0;
}

.issue-card p {
    font-size: 13px;
    line-height: 1.7;
    color: #666;
}

.issue-card strong {
    color: #45333a;
}

.status {
    display: inline-block;
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.Pending {
    background: #fff3d8;
    color: #91651b;
}

.In-Progress {
    background: #e5efff;
    color: #315b9a;
}

.Resolved {
    background: #e4f4e9;
    color: #287448;
}

.issue-image {
    display: block;
    max-width: 260px;
    max-height: 210px;
    width: auto;
    height: auto;
    object-fit: cover;
    border-radius: 8px;
    margin-top: 12px;
}

.empty {
    text-align: center;
    padding: 45px 15px;
    color: #888;
    background: #faf8f7;
    border-radius: 9px;
}

.empty h3 {
    color: #701d32;
}

.button {
    display: inline-block;
    margin-top: 23px;
    margin-right: 8px;
    padding: 12px 18px;
    background: #701d32;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
}

.button:hover {
    background: #501425;
}

.button-secondary {
    background: #f5edf0;
    color: #701d32;
}

.button-secondary:hover {
    background: #eadce1;
}

footer {
    text-align: center;
    color: #999;
    font-size: 11px;
    padding: 25px;
}

@media(max-width: 600px) {
    .reports-panel {
        padding: 20px 15px;
    }

    .hero h1 {
        font-size: 25px;
    }

    .topbar {
        padding: 15px 20px;
    }

    .button {
        margin-bottom: 8px;
    }
}
</style>
</head>

<body>

<header class="topbar">
    <a href="index.php" class="brand">
        MSU <span>CAMPUS NAVIGATOR</span>
    </a>
    <a href="index.php" class="nav-link">← Back to Home</a>
</header>

<section class="hero">
    <div class="eyebrow">STUDENT SUPPORT SERVICES</div>
    <h1>My Issue Reports</h1>
    <p>Keep track of the campus issues you have reported.</p>
</section>

<main class="container">

    <div class="reports-panel">

        <h2>Your Submitted Reports</h2>
        <p class="intro">
            Check the latest updates and progress of your campus issue reports.
        </p>

        <?php if (count($issues) > 0): ?>

            <?php foreach ($issues as $issue): ?>

                <?php
                    $statusClass = str_replace(
                        ' ',
                        '-',
                        $issue['issue_status']
                    );
                ?>

                <article class="issue-card">

                    <h3>
                        Report #<?= htmlspecialchars((string)$issue['issue_id']) ?>
                    </h3>

                    <p>
                        <strong>Category:</strong>
                        <?= htmlspecialchars($issue['issue_category']) ?>
                    </p>

                    <p>
                        <strong>Location:</strong>
                        <?= htmlspecialchars($issue['location_name']) ?>
                    </p>

                    <p>
                        <strong>Description:</strong><br>
                        <?= nl2br(htmlspecialchars($issue['issue_description'])) ?>
                    </p>

                    <p>
                        <strong>Status:</strong>
                        <span class="status <?= htmlspecialchars($statusClass) ?>">
                            <?= htmlspecialchars($issue['issue_status']) ?>
                        </span>
                    </p>

                    <p>
                        <strong>Reported Date:</strong>
                        <?= htmlspecialchars($issue['reported_date']) ?>
                    </p>

                    <?php if (!empty($issue['issue_image'])): ?>
                        <img
                            class="issue-image"
                            src="<?= htmlspecialchars($issue['issue_image']) ?>"
                            alt="Uploaded campus issue"
                        >
                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                <h3>No issue reports yet.</h3>
                <p>Your submitted reports will appear here.</p>
            </div>

        <?php endif; ?>

        <a class="button" href="report_issue.php">
            + Report Another Issue
        </a>

        <a class="button button-secondary" href="index.php">
            Back to Homepage
        </a>

    </div>

</main>

<footer>
    MSU Campus Navigator | Shah Alam, Malaysia
</footer>

</body>
</html>
