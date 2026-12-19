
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

$message = "";
$error = "";

$locations = $pdo->query("
    SELECT location_id, location_name
    FROM locations
    ORDER BY location_name
")->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category = trim($_POST['issue_category'] ?? '');
    $location_id = filter_var(
        $_POST['location_id'] ?? '',
        FILTER_VALIDATE_INT
    );
    $description = trim($_POST['issue_description'] ?? '');

    $allowedCategories = [
        'Maintenance',
        'Cleanliness',
        'Electrical problems',
        'Damaged facilities',
        'Safety concerns',
        'Other'
    ];

    if (
        !in_array($category, $allowedCategories, true) ||
        !$location_id ||
        $description === ''
    ) {
        $error = "Please complete all required fields.";
    } else {

        $check = $pdo->prepare("
            SELECT location_id FROM locations
            WHERE location_id = ?
        ");
        $check->execute([$location_id]);

        if (!$check->fetch()) {
            $error = "Please select a valid campus location.";
        } else {

            $imagePath = null;

            if (
                isset($_FILES['issue_image']) &&
                $_FILES['issue_image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['issue_image']['error'] !== UPLOAD_ERR_OK) {
                    $error = "There was a problem uploading your image.";
                } elseif ($_FILES['issue_image']['size'] > 2 * 1024 * 1024) {
                    $error = "Image must be smaller than 2 MB.";
                } else {

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                    $mimeType = $fileInfo->file($_FILES['issue_image']['tmp_name']);

                    if (!isset($allowedTypes[$mimeType])) {
                        $error = "Only JPG, PNG and WEBP images are allowed.";
                    } else {

                        $uploadDirectory = __DIR__ . "/uploads/issues/";

                        if (!is_dir($uploadDirectory)) {
                            mkdir($uploadDirectory, 0755, true);
                        }

                        $fileName = bin2hex(random_bytes(16))
                            . "." . $allowedTypes[$mimeType];

                        if (move_uploaded_file(
                            $_FILES['issue_image']['tmp_name'],
                            $uploadDirectory . $fileName
                        )) {
                            $imagePath = "uploads/issues/" . $fileName;
                        } else {
                            $error = "Unable to save the uploaded image.";
                        }
                    }
                }
            }

            if ($error === "") {
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO campus_issues
                        (user_id, location_id, issue_category,
                         issue_description, issue_image)
                        VALUES (?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $_SESSION['user_id'],
                        $location_id,
                        $category,
                        $description,
                        $imagePath
                    ]);

                    $message = "Your issue has been reported successfully!";

                } catch (PDOException $e) {
                    if ($imagePath && file_exists(__DIR__ . "/" . $imagePath)) {
                        unlink(__DIR__ . "/" . $imagePath);
                    }
                    $error = "Unable to submit your report. Please try again.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Report an Issue | MSU Campus Navigator</title>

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
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}

.hero {
    background: linear-gradient(120deg, #701d32, #421321);
    color: white;
    padding: 55px 20px;
    text-align: center;
}

.eyebrow {
    color: #e8c98d;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 2px;
}

.hero h1 {
    font-size: 32px;
    margin: 12px 0;
}

.hero p {
    color: #f0dfe3;
    font-size: 14px;
}

.container {
    max-width: 720px;
    margin: -25px auto 50px;
    padding: 0 20px;
    position: relative;
}

.form-card {
    background: white;
    padding: 35px;
    border-radius: 13px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.07);
}

.form-card h2 {
    color: #701d32;
    font-size: 21px;
    margin-top: 0;
}

.intro {
    color: #777;
    font-size: 13px;
    margin-bottom: 25px;
}

label {
    display: block;
    margin: 20px 0 8px;
    font-size: 13px;
    font-weight: 650;
    color: #49323a;
}

input, select, textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #ded8d8;
    border-radius: 7px;
    font: inherit;
    font-size: 13px;
    background: #fff;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #701d32;
    box-shadow: 0 0 0 3px rgba(112,29,50,0.08);
}

textarea {
    resize: vertical;
}

small {
    display: block;
    color: #888;
    margin-top: 7px;
    font-size: 11px;
}

.submit-btn {
    width: 100%;
    margin-top: 25px;
    padding: 14px;
    border: none;
    border-radius: 7px;
    background: #701d32;
    color: white;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
}

.submit-btn:hover {
    background: #501425;
}

.message, .error {
    padding: 13px;
    border-radius: 7px;
    font-size: 13px;
}

.message {
    background: #e9f5ed;
    color: #267347;
}

.error {
    background: #fceaea;
    color: #a32c2c;
}

.back-link {
    display: block;
    text-align: center;
    margin-top: 22px;
    color: #701d32;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}

footer {
    text-align: center;
    color: #999;
    font-size: 11px;
    padding: 25px;
}

@media(max-width: 600px) {
    .form-card {
        padding: 23px 18px;
    }

    .hero h1 {
        font-size: 25px;
    }

    .topbar {
        padding: 15px 20px;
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
    <h1>Report a Campus Issue</h1>
    <p>Help us make MSU a better place for everyone.</p>
</section>

<main class="container">
    <div class="form-card">

        <h2>Issue Details</h2>
        <p class="intro">
            Please provide accurate information about the issue you discovered.
        </p>

        <?php if ($message): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <label>Issue Category *</label>
            <select name="issue_category" required>
                <option value="">Select a category</option>
                <?php foreach ([
                    'Maintenance',
                    'Cleanliness',
                    'Electrical problems',
                    'Damaged facilities',
                    'Safety concerns',
                    'Other'
                ] as $categoryOption): ?>
                    <option value="<?= htmlspecialchars($categoryOption) ?>"
                        <?= (($_POST['issue_category'] ?? '') === $categoryOption) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($categoryOption) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Campus Location *</label>
            <select name="location_id" required>
                <option value="">Select a location</option>
                <?php foreach ($locations as $location): ?>
                    <option value="<?= htmlspecialchars($location['location_id']) ?>"
                        <?= (($_POST['location_id'] ?? '') == $location['location_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($location['location_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Issue Description *</label>
            <textarea
                name="issue_description"
                rows="5"
                placeholder="Describe the issue and where it occurred..."
                required
            ><?= htmlspecialchars($_POST['issue_description'] ?? '') ?></textarea>

            <label>Upload Image (Optional)</label>
            <input
                type="file"
                name="issue_image"
                accept=".jpg,.jpeg,.png,.webp"
            >
            <small>Accepted formats: JPG, PNG and WEBP. Maximum size: 2 MB.</small>

            <button type="submit" class="submit-btn">
                Submit Issue Report →
            </button>

        </form>

        <a href="my_issues.php" class="back-link">
            View My Previous Reports →
        </a>

    </div>
</main>

<footer>
    MSU Campus Navigator | Shah Alam, Malaysia
</footer>

</body>
</html>
