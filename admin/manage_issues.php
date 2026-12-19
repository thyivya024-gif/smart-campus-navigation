
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/db.php";

// Check administrator login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Verify active admin account
$stmt = $pdo->prepare("
    SELECT role, account_status
    FROM users
    WHERE user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();

if (
    !$admin ||
    $admin['account_status'] !== 'active' ||
    $admin['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Update report status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Invalid request. Please try again.";
    } else {

        $issue_id = filter_var(
            $_POST['issue_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $newStatus = $_POST['issue_status'] ?? '';

        $allowedStatuses = [
            'Pending',
            'In Progress',
            'Resolved'
        ];

        if (!$issue_id || !in_array($newStatus, $allowedStatuses, true)) {
            $error = "Invalid report or status.";
        } else {

            $stmt = $pdo->prepare("
                UPDATE campus_issues
                SET issue_status = ?
                WHERE issue_id = ?
            ");

            $stmt->execute([$newStatus, $issue_id]);

            if ($stmt->rowCount() > 0) {
                $message = "Report status updated successfully!";
            } else {
                $check = $pdo->prepare("
                    SELECT issue_id, issue_status
                    FROM campus_issues
                    WHERE issue_id = ?
                ");
                $check->execute([$issue_id]);
                $existing = $check->fetch();

                if (!$existing) {
                    $error = "Report not found.";
                } else {
                    $message = "Report status is already " . $newStatus . ".";
                }
            }
        }
    }
}

// Retrieve all campus issue reports
$stmt = $pdo->query("
    SELECT
        campus_issues.*,
        users.full_name,
        users.student_id,
        locations.location_name
    FROM campus_issues
    INNER JOIN users
        ON campus_issues.user_id = users.user_id
    INNER JOIN locations
        ON campus_issues.location_id = locations.location_id
    ORDER BY campus_issues.reported_date DESC
");

$issues = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Campus Issues</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1000px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        h1 {
            color: #263b63;
            text-align: center;
        }

        .issue-card {
            border: 1px solid #ddd;
            padding: 20px;
            margin-top: 20px;
            border-radius: 8px;
        }

        label {
            font-weight: bold;
        }

        select {
            padding: 9px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        button {
            padding: 10px 15px;
            background: #263b63;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        button:hover {
            background: #1b2c4c;
        }

        .message {
            color: green;
            background: #e8f7ec;
            padding: 12px;
            border-radius: 6px;
        }

        .error {
            color: #b00020;
            background: #fdebed;
            padding: 12px;
            border-radius: 6px;
        }

        .issue-image {
            max-width: 250px;
            max-height: 200px;
            display: block;
            margin-top: 12px;
            border-radius: 8px;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #666;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #263b63;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Manage Campus Issues</h1>

    <p>View student reports and update their status.</p>

    <?php if ($message): ?>
        <p class="message">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <?php if (count($issues) > 0): ?>

        <?php foreach ($issues as $issue): ?>

            <div class="issue-card">

                <h3>
                    Report #<?= htmlspecialchars((string)$issue['issue_id']) ?>
                </h3>

                <p>
                    <strong>Student:</strong>
                    <?= htmlspecialchars($issue['full_name']) ?>
                </p>

                <p>
                    <strong>Student ID:</strong>
                    <?= htmlspecialchars($issue['student_id'] ?? 'Not available') ?>
                </p>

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
                    <strong>Reported Date:</strong>
                    <?= htmlspecialchars($issue['reported_date']) ?>
                </p>

                <?php if (!empty($issue['issue_image'])): ?>

                    <img
                        class="issue-image"
                        src="../<?= htmlspecialchars($issue['issue_image']) ?>"
                        alt="Reported issue image"
                    >

                <?php endif; ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="issue_id"
                        value="<?= htmlspecialchars((string)$issue['issue_id']) ?>"
                    >

                    <label>Update Status:</label>

                    <select name="issue_status">

                        <option value="Pending"
                            <?= $issue['issue_status'] === 'Pending' ? 'selected' : '' ?>>
                            Pending
                        </option>

                        <option value="In Progress"
                            <?= $issue['issue_status'] === 'In Progress' ? 'selected' : '' ?>>
                            In Progress
                        </option>

                        <option value="Resolved"
                            <?= $issue['issue_status'] === 'Resolved' ? 'selected' : '' ?>>
                            Resolved
                        </option>

                    </select>

                    <button type="submit">Update Status</button>

                </form>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty">
            <h3>No campus issues reported yet.</h3>
        </div>

    <?php endif; ?>

    <a class="back-link" href="dashboard.php">
        Back to Admin Dashboard
    </a>

</div>

</body>
</html>
