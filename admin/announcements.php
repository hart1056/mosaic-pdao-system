<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

$sql = "SELECT a.*, u.full_name as author_name FROM Announcements a JOIN Users u ON a.author_user_id = u.id ORDER BY a.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$announcements = $stmt->fetchAll();

$assoc_sql = "SELECT * FROM Associations ORDER BY name ASC";
$assoc_stmt = $pdo->prepare($assoc_sql);
$assoc_stmt->execute();
$associations = $assoc_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Announcements - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; }
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 20px; font-weight: normal; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 3px; font-size: 14px; }
        
        /* Bell Icon Style */
        .notif-link { position: relative; display: inline-block; margin-right: 15px; text-decoration: none; color: white; font-size: 24px; }
        .notif-badge { position: absolute; top: -5px; right: -10px; background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; font-weight: bold; }

        .container { max-width: 900px; margin: 30px auto; padding: 15px; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #0056b3; text-decoration: none; font-size: 14px; }
        h2 { color: #333; font-size: 22px; margin-bottom: 15px; }
        
        .form-box { background: #ffffff; padding: 20px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 30px; }
        .form-box h3 { margin-top: 0; font-size: 18px; color: #333; }
        .form-box label { font-weight: bold; display: block; margin-bottom: 5px; margin-top: 10px; font-size: 14px; }
        .form-box input, .form-box select, .form-box textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 3px; box-sizing: border-box; font-size: 14px; font-family: inherit; }
        .form-box button { background-color: #0056b3; color: white; padding: 10px 15px; border: none; border-radius: 3px; cursor: pointer; font-size: 14px; margin-top: 15px; }
        
        .announcement-card { background: #ffffff; padding: 20px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 15px; }
        .announcement-header { border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 10px; }
        .announcement-header h3 { margin: 0 0 5px 0; color: #333; font-size: 18px; }
        .meta { font-size: 13px; color: #777; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>Manage Announcements</h2>
        <div style="display: flex; align-items: center;">
            <a href="../notifications.php" class="notif-link">
                &#128276;
                <?php 
                    $unread = getUnreadNotificationCount($pdo, $_SESSION['user_id']);
                    if ($unread > 0) { echo "<span class='notif-badge'>$unread</span>"; }
                ?>
            </a>
            <a href="../core/handleForms.php?logout=1">Logout</a>
        </div>
    </div>

    <div class="container">
        <a href="index.php" class="back-link">&larr; Back to Dashboard</a>

        <div class="form-box">
            <h3>Post a New Announcement</h3>
            <?php if(isset($_GET['success']) && $_GET['success'] == 'posted') { echo "<p style='color: green; font-size: 14px;'>Announcement posted successfully!</p>"; } ?>
            <form action="../core/handleForms.php" method="POST">
                <label>Title</label>
                <input type="text" name="title" required>
                
                <label>Content</label>
                <textarea name="content" rows="4" required></textarea>

                <label>Target Audience</label>
                <select name="target_association_id">
                    <option value="">All Associations (Federation-wide)</option>
                    <?php foreach ($associations as $assoc) { ?>
                        <option value="<?php echo $assoc['id']; ?>"><?php echo htmlspecialchars($assoc['name']); ?> only</option>
                    <?php } ?>
                </select>

                <button type="submit" name="createAnnouncementBtn">Publish Announcement</button>
            </form>
        </div>

        <h3 style="color: #333; font-size: 18px;">Recent Announcements</h3>
        <?php foreach ($announcements as $row) { ?>
            <div class="announcement-card">
                <div class="announcement-header">
                    <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                    <div class="meta">
                        Posted by: <?php echo htmlspecialchars($row['author_name']); ?> | 
                        Date: <?php echo date('F j, Y', strtotime($row['created_at'])); ?>
                    </div>
                </div>
                <div style="font-size: 14px; color: #444;">
                    <?php echo nl2br(htmlspecialchars($row['content'])); ?>
                </div>
            </div>
        <?php } ?>
    </div>
</body>
</html>
