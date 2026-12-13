<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3) { header("Location: president_dashboard.php"); exit(); }
if ($currentUser['role_id'] == 1 || $currentUser['role_id'] == 2) { header("Location: admin/index.php"); exit(); }

$pendingMembers = [];
if ($currentUser['role_id'] == 3) {
    $pres_sql = "SELECT association_id FROM Members WHERE user_id = ?";
    $pres_stmt = $pdo->prepare($pres_sql);
    $pres_stmt->execute([$_SESSION['user_id']]);
    $pres_data = $pres_stmt->fetch();
    if ($pres_data && $pres_data['association_id']) {
        $pendingMembers = getPendingUsersByAssociation($pdo, $pres_data['association_id']);
    }
}

$ann_sql = "SELECT a.*, u.full_name FROM Announcements a JOIN Users u ON a.author_user_id = u.id ORDER BY a.created_at DESC LIMIT 3";
$ann_stmt = $pdo->prepare($ann_sql);
$ann_stmt->execute();
$announcements = $ann_stmt->fetchAll();

$event_sql = "SELECT * FROM Calendar_Events ORDER BY event_date ASC LIMIT 3";
$event_stmt = $pdo->prepare($event_sql);
$event_stmt->execute();
$events = $event_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Home - MOSAIC</title>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js'></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        
        /* BALIK SA WHITE BG ANG BUONG PAGE */
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: #f4f4f4; margin: 0; color: #333;}
        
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

                /* HERO SECTION */
        .hero { position: relative; height: 400px; display: flex; flex-direction: column; justify-content: center; align-items: flex-start; padding-left: 10%; color: #333; background-image: url('new-bg.jpg'); background-size: cover; background-position: center center; }
        
        /* Adjusted H1 (Welcome,) */
        .hero h1 { 
            font-family: 'Oswald', sans-serif; 
            font-size: 90px; /* Increased from 80px */
            margin: 0; 
            color: #111; 
            font-weight: 700; /* Made bolder to match reference */
            line-height: 1; 
        }
        
        /* Adjusted H2 (Name) */
        .hero h2 { 
            font-family: 'Oswald', sans-serif; 
            font-size: 120px; /* Increased from 100px */
            margin: 0; 
            color: #003366; /* Note: Change to #003366 if you want the blue theme */
            font-weight: 700; 
            line-height: 1; 
        }

        .main-content { display: flex; gap: 20px; padding: 40px; max-width: 1200px; margin: auto; }
        
        /* MGA PUTING BOXES (Original White Background) */
        .left-col { flex: 2; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .left-col h3 { border-bottom: 2px solid #eee; padding-bottom: 10px; margin-top: 0; font-size: 22px; font-weight: 900;}
        .right-col { flex: 1; display: flex; flex-direction: column; gap: 20px; }
        .right-box { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .right-box h3 { border-bottom: 2px solid #eee; padding-bottom: 10px; margin-top: 0; font-size: 22px; font-weight: 900;}
        
        .upcoming-events { list-style: none; padding: 0; margin: 0;}
        .upcoming-events li { border-bottom: 1px solid #eee; padding: 10px 0; font-size: 14px; display: flex; gap: 15px;}
        .upcoming-events li strong { color: #003366; font-size: 18px;}

        .action-btn { display: block; width: 100%; text-align: center; padding: 15px; margin-bottom: 10px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 16px; transition: 0.2s; box-sizing: border-box; }
        .btn-submit { background-color: #003366; color: white; border: 2px solid #003366;}
        .btn-submit:hover { background-color: #002244; }
        .btn-secondary { background-color: white; color: #003366; border: 2px solid #003366;}
        .btn-secondary:hover { background-color: #f0f8ff; }

        .pending-section { max-width: 1200px; margin: 0 auto 40px auto; padding: 0 40px; }
        
        .pending-table { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .pending-table h3 { border-left: 4px solid #ad1457; padding-left: 10px; }
        .btn-approve { background-color: #155724; color: white; padding: 5px 10px; border: none; border-radius: 2px; cursor: pointer; }
        .btn-reject { background-color: #c62828; color: white; padding: 5px 10px; border: none; border-radius: 2px; cursor: pointer; }
        .announcement-img { max-width: 100%; height: auto; border-radius: 4px; margin-top: 10px;}
        .announcement-photos { margin-top: 15px; }
        .announcement-photos img { width: 100%; height: auto; border-radius: 8px; border: 1px solid #ddd; object-fit: cover; margin-bottom: 10px; }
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

    <div class="hero">
        <h1>Welcome,</h1>
        <h2><?php echo htmlspecialchars($currentUser['full_name']); ?>!</h2>
    </div>

    <div class="main-content">
        <div class="left-col">
            <h3>Announcements</h3>
            <?php if (count($announcements) > 0) {
                foreach ($announcements as $row) { ?>
                    <div style="margin-bottom: 15px; border-bottom: 1px dashed #eee; padding-bottom: 10px;">
                        <strong style="color: #003366; font-size: 18px;"><?php echo htmlspecialchars($row['title']); ?></strong><br>
                        <small style="color: #777;">Posted by <?php echo htmlspecialchars($row['full_name']); ?> on <?php echo date('M j, Y', strtotime($row['created_at'])); ?></small>
                        <p style="margin: 5px 0 0 0; font-size: 14px; line-height: 1.6;"><?php echo substr(htmlspecialchars($row['content']), 0, 200) . '...'; ?></p>
                        <?php if (!empty($row['image_path'])) { ?>
                            <img src="<?php echo htmlspecialchars($row['image_path']); ?>" style="width: 100%; max-width: 400px; border-radius: 8px; margin-top: 15px; display: block;">
                        <?php } ?>
                        <?php 
                            $photo_stmt = $pdo->prepare("SELECT file_name FROM announcement_photos WHERE announcement_id = ?");
                            $photo_stmt->execute([$row['id']]);
                            $photos = $photo_stmt->fetchAll(PDO::FETCH_COLUMN);
                            if (!empty($photos)) { 
                        ?>
                            <div class="announcement-photos">
                                <?php foreach ($photos as $photo) { ?>
                                    <img src="uploads/announcements/<?php echo rawurlencode(basename($photo)); ?>" alt="Announcement Photo" loading="lazy">
                                <?php } ?>
                            </div>
                        <?php } ?>                    
                    </div>
                <?php } } else { ?>
                    <p style="color: #666;">No announcements yet.</p>
            <?php } ?>
            <a href="announcements.php" style="color: #003366; font-weight: bold; text-decoration: none;">View All Announcements &rarr;</a>
        </div>

        <div class="right-col">
            <div class="right-box">
                <h3>Calendar</h3>
                <div id='calendar' style="font-size: 12px;"></div>
                <a href="calendar.php" style="color: #003366; font-weight: bold; text-decoration: none; font-size: 14px; display: block; margin-top: 15px;">View Full Calendar &rarr;</a>
            </div>

            <div class="right-box">
                <h3>Upcoming Events</h3>
                <ul class="upcoming-events">
                    <?php if (count($events) > 0) {
                        foreach ($events as $event) { ?>
                            <li>
                                <strong>DEC <?php echo date('j', strtotime($event['event_date'])); ?></strong> 
                                <span><?php echo htmlspecialchars($event['title']); ?></span>
                            </li>
                        <?php } } else { ?>
                            <li>No upcoming events.</li>
                    <?php } ?>
                </ul>
            </div>

            <div class="right-box">
                <h3>Quick Actions</h3>
                <a href="submit-request.php" class="action-btn btn-submit">Submit New Request</a>
                <?php if ($currentUser['role_id'] == 3) { ?>
                <a href="discussion.php" class="action-btn btn-secondary">Discussion Board</a>
                <?php } ?>
            </div>
        </div>
    </div>

    <?php if ($currentUser['role_id'] == 3) { ?>
        <div class="pending-section">
            <div class="pending-table">
                <h3>Pending Registrations in Your Barangay</h3>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8f9fa;">
                            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #eee;">Full Name</th>
                            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #eee;">Username</th>
                            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #eee;">PWD ID</th>
                            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #eee;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($pendingMembers) > 0) {
                            foreach ($pendingMembers as $row) { ?>
                                <tr>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($row['username']); ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($row['pwd_id_number'] ?? 'N/A'); ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                                        <form action="core/handleForms.php" method="POST" style="display:inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" name="approveBtn" class="btn-approve">Approve</button>
                                        </form>
                                        <form action="core/handleForms.php" method="POST" style="display:inline;" onsubmit="return confirm('Disapprove and delete this registration?');">
                                            <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" name="rejectBtn" class="btn-reject">Disapprove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php } } else { ?>
                                <tr><td colspan="4" style="padding: 10px; text-align: center;">No pending registrations in your barangay.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php } ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                height: 'auto',
                headerToolbar: { left: 'prev', center: 'title', right: 'next' },
                events: 'get-events.php',
                dayMaxEvents: 2,
                eventDisplay: 'block',
                eventContent: function(arg) {
                    return {
                        html: '<div style="text-align: center; font-size: 16px; color: #003366; font-weight: bold; cursor: pointer;">&#9733;</div>'
                    };
                },
                eventDidMount: function(info) {
                    if (info.event.extendedProps.tooltip) {
                        info.el.title = info.event.extendedProps.tooltip;
                    }
                }
            });
            calendar.render();
        });
    </script>
</body>
</html>
