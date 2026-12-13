<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
$themeColor = isPresident($pdo, $_SESSION['user_id']) ? '#ad1457' : '#003366';
$themeBg = isPresident($pdo, $_SESSION['user_id']) ? '#fdf5f6' : '#f4f4f4';
if ($currentUser['role_id'] == 1 || $currentUser['role_id'] == 2) { header("Location: admin/index.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submit Request - MOSAIC</title>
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
        
        .dropdown-container { position: relative; display: inline-block; }
        .dropdown-content { display: none; position: absolute; right: 0; background-color: white; min-width: 180px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); border: 1px solid #ddd; z-index: 100; border-radius: 4px;}
        .dropdown-content a { color: #333; padding: 12px 16px; text-decoration: none; display: block; font-size: 14px; text-transform: none; letter-spacing: normal;}
        .dropdown-content a:hover { background-color: #f1f1f1; }
        .dropdown-container:hover .dropdown-content { display: block; }

        .notif-dropdown { position: relative; display: flex; align-items: center; margin-right: 5px; }
        .notif-btn { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; padding: 0; margin: 0; background: none; border: none; cursor: pointer; font-size: 22px; line-height: 1; color: #003366; position: relative; transition: color 0.3s; }
        .notif-btn:hover { color: #001a33; }
        .notif-badge { position: absolute; top: 2px; right: 2px; background: #c62828; color: white; border-radius: 50%; padding: 2px 5px; font-size: 10px; font-weight: bold; border: 2px solid white; line-height: 1; }
        .notif-dropdown-content { visibility: hidden; opacity: 0; position: absolute; right: 0; top: 100%; background-color: white; min-width: 300px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); border: 1px solid #ddd; border-radius: 8px; z-index: 100; transition: visibility 0.2s, opacity 0.2s; }
        .notif-dropdown:hover .notif-dropdown-content { visibility: visible; opacity: 1; }
        .notif-header { padding: 15px; border-bottom: 1px solid #eee; font-family: 'Oswald', sans-serif; color: #003366; font-size: 16px; font-weight: bold; background-color: #f8f9fa; border-radius: 8px 8px 0 0;}
        .notif-item { padding: 12px 15px; border-bottom: 1px solid #f1f1f1; font-size: 13px; color: #333; text-decoration: none; display: block; line-height: 1.4;}
        .notif-item:hover { background-color: #f0f8ff; }
        .notif-time { display: block; font-size: 11px; color: #888; margin-top: 5px;}
        .notif-footer { padding: 12px; text-align: center; border-top: 1px solid #eee; background-color: #f8f9fa; border-radius: 0 0 8px 8px;}
        .notif-footer a { color: #003366; font-weight: bold; text-decoration: none; font-size: 13px; display: block;}
        .notif-footer a:hover { text-decoration: underline; }

        .form-container { max-width: 700px; margin: 40px auto; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-top: 4px solid #003366; }
        h2 { font-family: 'Oswald', sans-serif; font-size: 28px; color: #003366; margin-top: 0; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 1px;}
        .subtitle { color: #666; font-size: 15px; margin-bottom: 30px; line-height: 1.5;}
        label { font-size: 14px; color: #333; font-weight: bold; display: block; margin-bottom: 8px; margin-top: 20px; text-transform: uppercase; letter-spacing: 0.5px;}
        input, select, textarea { width: 100%; padding: 15px; margin-bottom: 5px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 15px; font-family: inherit; transition: 0.3s;}
        input:focus, select:focus, textarea:focus { border-color: #003366; outline: none; box-shadow: 0 0 5px rgba(0,51,102,0.2);}
        button.submit-btn { width: 100%; padding: 18px; background-color: #003366; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold; margin-top: 30px; text-transform: uppercase; letter-spacing: 1px; transition: 0.2s;}
        button.submit-btn:hover { background-color: #002244; }
        .warning-box { background-color: #f8d7da; color: #842029; padding: 15px; border: 1px solid #f5c2c7; margin-bottom: 20px; text-align: center; font-weight: bold; border-radius: 4px; font-size: 14px;}
        .back-link { display: block; text-align: center; margin-top: 25px; color: #003366; text-decoration: none; font-weight: bold; font-size: 14px; }
        .back-link:hover { text-decoration: underline; }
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
            <div class="dropdown-container">
                <a href="my-requests.php">MY REQUESTS &#9662;</a>
                <div class="dropdown-content" style="left: 0; right: auto;">
                    <a href="my-requests.php">View My Requests</a>
                    <a href="submit-request.php">Submit New Request</a>
                </div>
            </div>
            <div class="separator"></div>
            <div class="notif-dropdown">
                <button type="button" class="notif-btn">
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

    <div class="form-container">
        <h2>Submit New Request</h2>
        <p class="subtitle">Please fill out all fields clearly to help us process your request faster.</p>
        
        <?php if(isset($_GET['error']) && $_GET['error'] == 'duplicate') { ?>
            <div class="warning-box">
                Warning: You already have a pending request for this category. Please wait for the officer to review it.
            </div>
        <?php } ?>

        <form action="core/handleForms.php" method="POST">
            <label>Request Category</label>
            <select name="category" required>
                <option value="">-- Select Category --</option>
                <option value="Financial">Financial Assistance</option>
                <option value="Medical">Medical Assistance</option>
                <option value="Educational">Educational Assistance</option>
                <option value="Transportation">Transportation Assistance</option>
                <option value="Others">Others (Please specify in description)</option>
            </select>

            <label>Subject</label>
            <input type="text" name="subject" placeholder="Short title of your request" required>

            <label>Description / Reason</label>
            <textarea name="description" rows="5" placeholder="Explain your need in detail..." required></textarea>

            <button type="submit" name="submitRequestBtn" class="submit-btn">Submit Request</button>
        </form>

        <a href="index.php" class="back-link">&larr; Back to Dashboard</a>
    </div>
</body>
</html>
