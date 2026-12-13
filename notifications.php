<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);

$user_id = $_SESSION['user_id'];
$pdo->prepare("UPDATE Notifications SET is_read = 1 WHERE user_id = ?")->execute([$user_id]);

$sql = "SELECT * FROM Notifications WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

// PDAO side only (role 1 = PDAO Officer, role 2 = Assistant Officer): HOME and bell only.
// President (3) and Member (4) keep their original navbar.
$isAdminSide = in_array($currentUser['role_id'], [1, 2]);
if ($currentUser['role_id'] == 2)     { $homeUrl = 'admin/officer_dashboard.php'; }
elseif ($currentUser['role_id'] == 1) { $homeUrl = 'admin/index.php'; }
else                                  { $homeUrl = 'index.php'; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications - MOSAIC</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f4f4; margin: 0; color: #333;}
        
        .top-nav { display: flex; justify-content: space-between; align-items: center; height: 80px; box-sizing: border-box; padding: 0 40px; background: white; border-bottom: 1px solid #ddd; }
        .logo-area { display: flex; align-items: center; gap: 10px; }
        .logo-icon { height: 50px; width: auto; }
        .logo-title { font-family: 'Oswald', sans-serif; font-size: 36px; font-weight: 700; color: #111; letter-spacing: 1px; line-height: 1; }
        .logo-subtitle { font-family: 'Oswald', sans-serif; font-size: 11px; color: #333; line-height: 1.2; border-left: 2px solid #003366; padding-left: 10px;}
        .nav-links { display: flex; align-items: center; gap: 15px; }
        .nav-links a { text-decoration: none; color: #333; font-weight: bold; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;}
        .nav-links a:hover { color: #003366; }
        .separator { border-left: 1px solid #ccc; height: 20px; }

        .nav-links a.notif-link { position: relative; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; font-size: 22px; color: #003366; }
        .nav-links a.notif-link:hover { color: #001a33; }
        .notif-badge { position: absolute; top: 2px; right: 2px; background: #c62828; color: white; border-radius: 50%; padding: 2px 5px; font-size: 10px; font-weight: bold; border: 2px solid white; line-height: 1; }

        .profile-dropdown { position: relative; display: inline-block; cursor: pointer; }
        .dropdown-content { display: none; position: absolute; right: 0; background-color: white; min-width: 150px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); border: 1px solid #ddd; z-index: 1; }
        .dropdown-content a { color: #333; padding: 12px 16px; text-decoration: none; display: block; font-size: 14px; text-transform: none; letter-spacing: normal;}
        .dropdown-content a:hover { background-color: #f1f1f1; }
        .profile-dropdown:hover .dropdown-content { display: block; }

        .container { max-width: 800px; margin: 40px auto; padding: 20px; }
        h2 { font-family: 'Oswald', sans-serif; font-size: 28px; color: #003366; margin-bottom: 20px; border-bottom: 2px solid #003366; padding-bottom: 10px;}
        
        .notif-card { background: white; padding: 20px 25px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 15px; border-left: 4px solid #ccc; transition: 0.2s;}
        .notif-card.unread { border-left: 4px solid #003366; background-color: #f0f8ff;}
        
        .notif-message { font-size: 15px; color: #333; margin: 0 0 8px 0; font-weight: bold;}
        .notif-card-time { font-size: 13px; color: #888; }
        
        .back-link { display: inline-block; margin-bottom: 20px; color: #003366; text-decoration: none; font-weight: bold; font-size: 14px; }
    </style>
</head>
<body>
    <div class="top-nav">
        <div class="logo-area">
            <img src="logo.jpg" class="logo-icon" alt="MOSAIC Logo" onerror="this.style.display='none'">
            <div class="logo-title">MOSAIC</div>
            <div class="logo-subtitle">Federation of Maasin City Persons<br>with Disability, Inc.</div>
        </div>
        <div class="nav-links">
            <a href="<?php echo $homeUrl; ?>">HOME</a>
            <div class="separator"></div>
            <a href="notifications.php" class="notif-link" title="Notifications">
                <i class="fa-solid fa-bell"></i>
                <?php $unread = getUnreadNotificationCount($pdo, $_SESSION['user_id']); if ($unread > 0) echo "<span class='notif-badge'>$unread</span>"; ?>
            </a>
            <?php if (!$isAdminSide) { ?>
            <div class="separator"></div>
            <div class="profile-dropdown">
                <a style="color: #333; text-decoration: none; font-weight: bold; text-transform: none;"><?php echo htmlspecialchars($currentUser['full_name'] ?? 'User'); ?> &#9662;</a>
                <div class="dropdown-content">
                    <a href="profile.php">My Profile</a>
                    <a href="core/handleForms.php?logout=1">Log Out</a>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>

    <div class="container">
        <a href="<?php echo $homeUrl; ?>" class="back-link">&larr; Back to Dashboard</a>
        <h2>Notifications</h2>

        <?php if (count($notifications) > 0) {
            foreach ($notifications as $notif) { ?>
                <div class="notif-card <?php echo $notif['is_read'] ? '' : 'unread'; ?>">
                    <p class="notif-message"><?php echo htmlspecialchars($notif['message']); ?></p>
                    <small class="notif-card-time"><?php echo date('F j, Y, g:i a', strtotime($notif['created_at'])); ?></small>
                </div>
            <?php } } else { ?>
                <p style="text-align: center; color: #666;">No notifications yet.</p>
            <?php } ?>
    </div>
</body>
</html>
