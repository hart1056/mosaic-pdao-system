<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id = $_SESSION['user_id'];

// Mark all as read when viewing the page
$pdo->prepare("UPDATE Notifications SET is_read = 1 WHERE user_id = ?")->execute([$user_id]);

// Fetch notifications
$sql = "SELECT * FROM Notifications WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; }
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 20px; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 3px; font-size: 14px; }
        .container { max-width: 800px; margin: 30px auto; padding: 15px; }
        .notif-card { background: white; padding: 15px; border: 1px solid #ddd; margin-bottom: 10px; border-radius: 4px; }
        .notif-card.unread { background: #e3f2fd; border-left: 4px solid #0056b3; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>Notifications</h2>
        <a href="<?php echo ($_SESSION['role_id'] == 1 || $_SESSION['role_id'] == 2) ? 'admin/index.php' : 'index.php'; ?>">Back</a>
    </div>
    <div class="container">
        <?php foreach ($notifications as $notif) { ?>
            <div class="notif-card <?php echo $notif['is_read'] ? '' : 'unread'; ?>">
                <p style="margin: 0; font-size: 15px;"><?php echo htmlspecialchars($notif['message']); ?></p>
                <small style="color: #777;"><?php echo date('M j, Y, g:i a', strtotime($notif['created_at'])); ?></small>
            </div>
        <?php } ?>
        <?php if (count($notifications) == 0) { echo "<p style='text-align:center;'>No notifications yet.</p>"; } ?>
    </div>
</body>
</html>
