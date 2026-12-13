<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] != 3) { header("Location: index.php"); exit(); }

$pres_sql = "SELECT association_id FROM Members WHERE user_id = ?";
$pres_stmt = $pdo->prepare($pres_sql);
$pres_stmt->execute([$_SESSION['user_id']]);
$pres_data = $pres_stmt->fetch();
$assoc_id = $pres_data ? $pres_data['association_id'] : null;

$members_sql = "SELECT m.*, u.account_status FROM Members m JOIN Users u ON m.user_id = u.id WHERE m.association_id = ? ORDER BY m.full_name ASC";
$members_stmt = $pdo->prepare($members_sql);
$members_stmt->execute([$assoc_id]);
$members = $members_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Association Members - MOSAIC</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f4f4; margin: 0; color: #333;}
        
        /* --- TOP NAV STYLES --- */
        .top-nav { display: flex; justify-content: space-between; align-items: center; padding: 15px 40px; background: white; border-bottom: 1px solid #ddd; }
        .logo-area { display: flex; align-items: center; gap: 10px; }
        .logo-icon { height: 50px; width: auto; }
        .logo-title { font-family: 'Oswald', sans-serif; font-size: 36px; font-weight: 700; color: #111; letter-spacing: 1px; line-height: 1; }
        .logo-subtitle { font-family: 'Oswald', sans-serif; font-size: 11px; color: #333; line-height: 1.2; border-left: 2px solid #003366; padding-left: 10px;}
        .nav-links { display: flex; align-items: center; gap: 15px; }
        .nav-links a { text-decoration: none; color: #333; font-weight: bold; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;}
        .nav-links a:hover { color: #003366; }
        .separator { border-left: 1px solid #ccc; height: 20px; }
        
        .dropdown-container { position: relative; display: inline-block; }
        .dropdown-content { display: none; position: absolute; right: 0; background-color: white; min-width: 180px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); border: 1px solid #ddd; z-index: 100; border-radius: 4px;}
        .dropdown-content a { color: #333; padding: 12px 16px; text-decoration: none; display: block; font-size: 14px; text-transform: none; letter-spacing: normal;}
        .dropdown-content a:hover { background-color: #f1f1f1; }
        .dropdown-container:hover .dropdown-content { display: block; }

        .notif-dropdown { position: relative; display: inline-block; margin-right: 5px;}
        .notif-btn { background: none; border: none; cursor: pointer; font-size: 22px; color: #003366; padding: 5px; position: relative; transition: color 0.3s;}
        .notif-btn:hover { color: #001a33; }
        .notif-badge { position: absolute; top: 0px; right: 0px; background: #c62828; color: white; border-radius: 50%; padding: 2px 5px; font-size: 10px; font-weight: bold; border: 2px solid white;}
        .notif-dropdown-content { visibility: hidden; opacity: 0; position: absolute; right: 0; top: 40px; background-color: white; min-width: 300px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); border: 1px solid #ddd; border-radius: 8px; z-index: 100; transition: visibility 0.2s, opacity 0.2s; }
        .notif-dropdown:hover .notif-dropdown-content { visibility: visible; opacity: 1; }
        .notif-header { padding: 15px; border-bottom: 1px solid #eee; font-family: 'Oswald', sans-serif; color: #003366; font-size: 16px; font-weight: bold; background-color: #f8f9fa; border-radius: 8px 8px 0 0;}
        .notif-item { padding: 12px 15px; border-bottom: 1px solid #f1f1f1; font-size: 13px; color: #333; text-decoration: none; display: block; line-height: 1.4;}
        .notif-item:hover { background-color: #f0f8ff; }
        .notif-time { display: block; font-size: 11px; color: #888; margin-top: 5px;}
        .notif-footer { padding: 12px; text-align: center; border-top: 1px solid #eee; background-color: #f8f9fa; border-radius: 0 0 8px 8px;}
        .notif-footer a { color: #003366; font-weight: bold; text-decoration: none; font-size: 13px; display: block;}
        .notif-footer a:hover { text-decoration: underline; }

        /* --- PAGE CONTENT STYLES --- */
        .container { max-width: 900px; margin: 40px auto; padding: 40px; background: white; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-top: 4px solid #003366;}
        h2 { font-family: 'Oswald', sans-serif; font-size: 28px; color: #003366; margin-top: 0; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 15px; text-transform: uppercase; letter-spacing: 1px;}
        
        table { width: 100%; border-collapse: collapse; background: white; margin-top: 10px;}
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 15px; }
        th { background: #f8f9fa; color: #003366; text-transform: uppercase; font-size: 13px; font-weight: bold; letter-spacing: 0.5px;}
        tr:hover { background-color: #fcfcfc; }
        
        .back-link { display: block; text-align: center; margin-top: 30px; color: #003366; text-decoration: none; font-weight: bold; font-size: 14px; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <!-- TOP NAVIGATION -->
    <div class="top-nav">
        <div class="logo-area">
            <img src="logo.jpg" class="logo-icon" alt="MOSAIC Logo" onerror="this.style.display='none'">
            <div class="logo-title">MOSAIC</div>
            <div class="logo-subtitle">Federation of Maasin City Persons<br>with Disability, Inc.</div>
        </div>
        <div class="nav-links">
            <div class="dropdown-container">
                <a href="my-requests.php">MY REQUESTS &#9662;</a>
                <div class="dropdown-content" style="left: 0; right: auto;">
                    <a href="my-requests.php">View My Requests</a>
                    <a href="submit-request.php">Submit New Request</a>
                </div>
            </div>
            <div class="separator"></div>
            <div class="notif-dropdown">
                <button class="notif-btn">
                    <i class="fa-solid fa-bell"></i>
                    <?php $unread = getUnreadNotificationCount($pdo, $_SESSION['user_id']); if ($unread > 0) echo "<span class='notif-badge'>$unread</span>"; ?>
                </button>
                <div class="notif-dropdown-content">
                    <div class="notif-header">Notifications</div>
                    <?php 
                        $notif_sql = "SELECT * FROM Notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 4";
                        $notif_stmt = $pdo->prepare($notif_sql);
                        $notif_stmt->execute([$_SESSION['user_id']]);
                        $recent_notifs = $notif_stmt->fetchAll();
                        if(count($recent_notifs) > 0) {
                            foreach($recent_notifs as $n) { ?>
                                <a href="notifications.php" class="notif-item">
                                    <?php echo htmlspecialchars($n['message']); ?>
                                    <span class="notif-time"><?php echo date('M j, g:i a', strtotime($n['created_at'])); ?></span>
                                </a>
                            <?php }
                        } else { ?>
                            <div class="notif-item" style="text-align:center; color:#888; padding: 20px;">No new notifications</div>
                        <?php } ?>
                    <div class="notif-footer">
                        <a href="notifications.php">View All Notifications &rarr;</a>
                    </div>
                </div>
            </div>
            <div class="separator"></div>
            <div class="dropdown-container">
                <a style="color: #333; text-decoration: none; font-weight: bold; text-transform: none;"><?php echo htmlspecialchars($currentUser['full_name']); ?> &#9662;</a>
                <div class="dropdown-content">
                    <a href="profile.php">My Profile</a>
                    <a href="core/handleForms.php?logout=1">Log Out</a>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT CONTAINER -->
    <div class="container">
        <h2>Members of Your Association</h2>
        <table>
            <thead>
                <tr><th>Full Name</th><th>PWD ID</th><th>Contact</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php foreach ($members as $m) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($m['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($m['pwd_id_number']); ?></td>
                    <td><?php echo htmlspecialchars($m['contact_info'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($m['account_status']); ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
        
        <a href="president_dashboard.php" class="back-link">&larr; Back to Dashboard</a>
    </div>
</body>
</html>
