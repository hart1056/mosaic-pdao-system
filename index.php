<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 1 || $currentUser['role_id'] == 2) { header("Location: admin/index.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Home - MOSAIC</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f7f6; margin: 0; }
        .navbar { background-color: #ad1457; color: white; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 24px; }
        .navbar a { color: white; text-decoration: none; background-color: #880e4f; padding: 10px 20px; border-radius: 5px; font-weight: bold; }
        
        .notif-link { position: relative; display: inline-block; margin-right: 15px; text-decoration: none; color: white; font-size: 24px; }
        .notif-badge { position: absolute; top: -5px; right: -10px; background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; font-weight: bold; }

        .container { padding: 60px 20px; text-align: center; max-width: 900px; margin: auto; }
        h1 { font-size: 36px; color: #333; }
        .role { font-size: 20px; color: #1565c0; font-weight: bold; margin-bottom: 40px; }
        .action-grid { display: flex; justify-content: center; gap: 30px; flex-wrap: wrap; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 6px 15px rgba(0,0,0,0.08); width: 250px; text-decoration: none; color: #333; border-bottom: 5px solid #1565c0; transition: transform 0.2s; }
        .card:hover { transform: translateY(-5px); }
        .card h3 { color: #1565c0; font-size: 22px; margin-top: 0; }
        .card p { color: #666; font-size: 16px; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>MOSAIC Platform</h2>
        <div style="display: flex; align-items: center;">
            <a href="notifications.php" class="notif-link">
                &#128276;
                <?php 
                    $unread = getUnreadNotificationCount($pdo, $_SESSION['user_id']);
                    if ($unread > 0) { echo "<span class='notif-badge'>$unread</span>"; }
                ?>
            </a>
            <a href="core/handleForms.php?logout=1">Logout</a>
        </div>
    </div>
    <div class="container">
        <h1>Welcome, <?php echo htmlspecialchars($currentUser['full_name']); ?>!</h1>
        <p class="role">Role: <?php echo htmlspecialchars($currentUser['role_name']); ?></p>
        
        <div class="action-grid">
            <a href="submit-request.php" class="card">
                <h3>Submit Request</h3>
                <p>Apply for assistance.</p>
            </a>
            <a href="my-requests.php" class="card">
                <h3>My Requests</h3>
                <p>Track your status.</p>
            </a>
            <a href="announcements.php" class="card">
                <h3>Announcements</h3>
                <p>Read latest news.</p>
            </a>
            <a href="calendar.php" class="card">
                <h3>Calendar</h3>
                <p>View upcoming events.</p>
            </a>
            <?php if($currentUser['role_id'] == 3) { ?>
            <a href="discussion.php" class="card">
                <h3>Discussion Board</h3>
                <p>Talk with the officers and other presidents.</p>
            </a>
            <?php } ?>
        </div>
    </div>
</body>
</html>
