<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
$themeColor = isPresident($pdo, $_SESSION['user_id']) ? '#ad1457' : '#003366';
$themeBg = isPresident($pdo, $_SESSION['user_id']) ? '#fdf5f6' : '#f4f4f4';
if ($currentUser['role_id'] == 1 || $currentUser['role_id'] == 2) { header("Location: admin/index.php"); exit(); }

$sql = "SELECT * FROM Requests WHERE member_id = ? ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$myRequests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Requests - MOSAIC</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f4f4; margin: 0; color: #333;}
        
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

        .container { max-width: 900px; margin: 40px auto; padding: 20px; }
        h2 { font-family: 'Oswald', sans-serif; font-size: 28px; color: #003366; margin-bottom: 20px; border-bottom: 2px solid #003366; padding-bottom: 10px;}
        .request-card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 25px; border-top: 4px solid #003366;}
        .request-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; }
        .ref-num { font-family: 'Oswald', sans-serif; font-size: 20px; color: #003366; font-weight: bold; }
        .subject { font-size: 18px; font-weight: bold; margin-top: 5px; color: #111;}
        .status-badge { background: #e2e8f0; color: #003366; padding: 5px 12px; border-radius: 20px; font-weight: bold; font-size: 13px; text-transform: uppercase;}
        .details p { margin: 8px 0; font-size: 15px; color: #444;}
        .details strong { color: #333; }
        .officer-remarks { background-color: #fffff0; border: 1px solid #ffeb3b; padding: 15px; margin-top: 15px; border-radius: 4px; font-size: 14px; }
        .decline-reason { background-color: #ffebee; border: 1px solid #c62828; padding: 15px; margin-top: 15px; border-radius: 4px; font-size: 14px; }
        .timeline-container { margin-top: 25px; padding-top: 20px; border-top: 1px dashed #ccc; }
        .timeline-title { font-family: 'Oswald', sans-serif; font-weight: bold; margin-bottom: 15px; font-size: 16px; color: #003366; text-transform: uppercase;}
        .timeline { list-style: none; padding: 0; margin: 0; border-left: 2px solid #ddd; margin-left: 10px; }
        .timeline li { position: relative; padding-left: 25px; margin-bottom: 15px; font-size: 14px; }
        .timeline li::before { content: ''; position: absolute; left: -6px; top: 4px; width: 10px; height: 10px; border-radius: 50%; background-color: #003366; }
        .timeline li span.date { font-size: 12px; color: #888; display: block; margin-top: 2px; }
        .btn-cancel { background-color: #c62828; color: white; padding: 10px 20px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 14px; transition: 0.2s;}
        .btn-cancel:hover { background-color: #b71c1c; }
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

    <div class="container">
        <a href="index.php" class="back-link">&larr; Back to Dashboard</a>
        <h2>My Submitted Requests</h2>

        <?php if (count($myRequests) > 0) {
            foreach ($myRequests as $row) { 
                $history_sql = "SELECT * FROM Request_Status_History WHERE request_id = ? ORDER BY created_at ASC";
                $history_stmt = $pdo->prepare($history_sql);
                $history_stmt->execute([$row['id']]);
                $history = $history_stmt->fetchAll();
            ?>
            <div class="request-card">
                <div class="request-header">
                    <div>
                        <div class="ref-num"><?php echo htmlspecialchars($row['reference_number']); ?></div>
                        <div class="subject"><?php echo htmlspecialchars($row['subject']); ?></div>
                    </div>
                    <span class="status-badge"><?php echo htmlspecialchars($row['status']); ?></span>
                </div>
                
                <div class="details">
                    <p><strong>Category:</strong> <?php echo htmlspecialchars($row['category']); ?></p>
                    <p><strong>Description:</strong> <?php echo htmlspecialchars($row['description']); ?></p>
                    <p style="font-size: 13px; color: #888;">Submitted on: <?php echo date('F j, Y, g:i a', strtotime($row['created_at'])); ?></p>
                </div>

                <?php if (!empty($row['officer_remarks'])) { ?>
                    <div class="officer-remarks">
                        <strong style="color: #856404;">Instructions from Officer:</strong><br>
                        <?php echo nl2br(htmlspecialchars($row['officer_remarks'])); ?>
                    </div>
                <?php } ?>

                <?php if ($row['status'] == 'Declined' && !empty($row['decline_reason'])) { ?>
                    <div class="decline-reason">
                        <strong style="color: #721c24;">Reason for Decline:</strong><br>
                        <span style="color: #721c24;"><?php echo nl2br(htmlspecialchars($row['decline_reason'])); ?></span>
                    </div>
                <?php } ?>

                <div class="timeline-container">
                    <div class="timeline-title">Request Progress Timeline</div>
                    <ul class="timeline">
                        <?php foreach ($history as $log) { ?>
                            <li>
                                <strong><?php echo htmlspecialchars($log['status']); ?></strong>
                                <span class="date"><?php echo date('F j, Y, g:i a', strtotime($log['created_at'])); ?></span>
                            </li>
                        <?php } ?>
                    </ul>
                </div>

                <?php if ($row['status'] == 'Submitted') { ?>
                    <div style="margin-top: 20px; text-align: right;">
                        <form action="core/handleForms.php" method="POST" onsubmit="return confirm('Are you sure you want to cancel this request?');">
                            <input type="hidden" name="request_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="cancelRequestBtn" class="btn-cancel">Cancel Request</button>
                        </form>
                    </div>
                <?php } ?>
            </div>
        <?php } } else { ?>
            <p style="text-align: center; color: #666;">You have not submitted any requests yet.</p>
        <?php } ?>
    </div>
</body>
</html>
