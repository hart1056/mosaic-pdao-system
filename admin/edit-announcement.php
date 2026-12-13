<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if (!in_array($currentUser['role_id'], [1, 2])) { header("Location: ../index.php"); exit(); }

$backUrl = ($currentUser['role_id'] == 2) ? 'officer_dashboard.php' : 'index.php';

// Theme per role: Admin (1) = blue, Assistant Officer (2) = orange
if ($currentUser['role_id'] == 1) {
    $themeColor = '#003366';
    $themeHover = '#002244';
} else {
    $themeColor = '#d35400';
    $themeHover = '#e67e22';
}

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM Announcements WHERE id = ?");
$stmt->execute([$id]);
$announcement = $stmt->fetch();
if (!$announcement) { header("Location: $backUrl"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Announcement - MOSAIC</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f4f4; margin: 0; color: #333; }
        .form-container { max-width: 700px; margin: 40px auto; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-top: 4px solid <?php echo $themeColor; ?>; }
        h2 { font-family: 'Oswald', sans-serif; font-size: 28px; color: <?php echo $themeColor; ?>; margin-top: 0; text-transform: uppercase; letter-spacing: 1px; }
        label { font-size: 14px; font-weight: bold; display: block; margin: 20px 0 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        input, textarea { width: 100%; padding: 14px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 15px; font-family: inherit; }
        input:focus, textarea:focus { border-color: <?php echo $themeColor; ?>; outline: none; }
        .save-btn { width: 100%; padding: 16px; background-color: <?php echo $themeColor; ?>; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold; margin-top: 25px; text-transform: uppercase; letter-spacing: 1px; }
        .save-btn:hover { background-color: <?php echo $themeHover; ?>; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: <?php echo $themeColor; ?>; text-decoration: none; font-weight: bold; font-size: 14px; }
        .note { font-size: 13px; color: #888; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Edit Announcement</h2>
        <form action="../core/handleForms.php" method="POST">
            <input type="hidden" name="announcement_id" value="<?php echo (int)$announcement['id']; ?>">

            <label>Title</label>
            <input type="text" name="title" maxlength="150" value="<?php echo htmlspecialchars($announcement['title']); ?>" required>

            <label>Content</label>
            <textarea name="content" rows="8" required><?php echo htmlspecialchars($announcement['content']); ?></textarea>

            <p class="note">Photos can't be changed here yet. Only the title and content are editable.</p>
            <button type="submit" name="updateAnnouncementBtn" class="save-btn">Save Changes</button>
        </form>
        <a href="<?php echo $backUrl; ?>" class="back-link">&larr; Cancel</a>
    </div>
</body>
</html>
