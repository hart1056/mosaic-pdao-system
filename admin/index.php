<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);

// I-redirect ang Assistant (Role 2) sa sarili niyang dashboard
if ($currentUser['role_id'] == 2) { header("Location: officer_dashboard.php"); exit(); }

// I-block ang President (3) at Member (4)
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

$allUsers = getAllUsers($pdo, $_SESSION['user_id']);
$pendingUsers = getPendingUsers($pdo);

// Pinned announcements first
$ann_sql = "SELECT a.*, u.full_name FROM Announcements a JOIN Users u ON a.author_user_id = u.id ORDER BY a.is_pinned DESC, a.created_at DESC LIMIT 3";
$ann_stmt = $pdo->prepare($ann_sql);
$ann_stmt->execute();
$announcements = $ann_stmt->fetchAll();

$event_sql = "SELECT * FROM Calendar_Events ORDER BY event_date ASC LIMIT 3";
$event_stmt = $pdo->prepare($event_sql);
$event_stmt->execute();
$events = $event_stmt->fetchAll();

$photo_stmt = $pdo->prepare("SELECT file_name FROM announcement_photos WHERE announcement_id = ?");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PDAO Admin Dashboard - MOSAIC</title>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js'></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        
        /* MAS PROFESSIONAL NA LIGHT BLUE THEME */
        :root { --admin-dark: #003366; --admin-light: #2980b9; }

        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f4f4; margin: 0; color: #333;}
        
        .top-nav { display: flex; justify-content: space-between; align-items: center; padding: 15px 40px; background: white; border-bottom: 1px solid #ddd; position: relative; z-index: 1000; }
        .logo-area { display: flex; align-items: center; gap: 10px; }
        .logo-icon { height: 50px; width: auto; }
        .logo-title { font-family: 'Oswald', sans-serif; font-size: 36px; font-weight: 700; color: #111; letter-spacing: 1px; line-height: 1; }
        .logo-subtitle { font-family: 'Oswald', sans-serif; font-size: 11px; color: #333; line-height: 1.2; border-left: 2px solid var(--admin-dark); padding-left: 10px;}
        
        .nav-links { display: flex; align-items: center; gap: 20px; }
        .nav-links a { text-decoration: none; color: #333; font-weight: bold; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;}
        .nav-links a:hover { color: var(--admin-dark); }
        
        .nav-icon { color: black; font-size: 24px; text-decoration: none; padding: 5px; transition: 0.2s; }
        .nav-icon:hover { color: #555; }

        .dropdown-container { position: relative; display: inline-block; }
        .dropdown-content { display: none; position: absolute; right: 0; top: 100%; background-color: white; min-width: 220px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); border: 1px solid #ddd; z-index: 1001; border-radius: 4px; padding-top: 5px; margin-top: 0;}
        .dropdown-content a { color: #333; padding: 12px 16px; text-decoration: none; display: block; font-size: 14px; text-transform: none; letter-spacing: normal; font-weight: bold; border-bottom: 1px solid #eee;}
        .dropdown-content a:last-child { border-bottom: none; }
        .dropdown-content a:hover { background-color: #f0f8ff; color: var(--admin-dark); }
        .dropdown-container:hover .dropdown-content { display: block; }

        .notif-dropdown { position: relative; display: inline-block; }
        .notif-btn { background: none; border: none; cursor: pointer; font-size: 22px; color: black; padding: 5px; position: relative;}
        .notif-badge { position: absolute; top: 0px; right: 0px; background: #c62828; color: white; border-radius: 50%; padding: 2px 5px; font-size: 10px; font-weight: bold; border: 2px solid white;}
        .notif-dropdown-content { visibility: hidden; opacity: 0; position: absolute; right: 0; top: 100%; background-color: white; min-width: 300px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); border: 1px solid #ddd; border-radius: 8px; z-index: 1001; transition: visibility 0.2s, opacity 0.2s; padding-top: 5px; margin-top: 0;}
        .notif-dropdown:hover .notif-dropdown-content { visibility: visible; opacity: 1; }
        .notif-header { padding: 15px; border-bottom: 1px solid #eee; font-family: 'Oswald', sans-serif; color: var(--admin-dark); font-size: 16px; font-weight: bold; background-color: #f8f9fa; border-radius: 8px 8px 0 0;}
        .notif-item { padding: 12px 15px; border-bottom: 1px solid #f1f1f1; font-size: 13px; color: #333; text-decoration: none; display: block; line-height: 1.4;}
        .notif-item:hover { background-color: #f0f8ff; }
        .notif-time { display: block; font-size: 11px; color: #888; margin-top: 5px;}
        .notif-footer { padding: 12px; text-align: center; border-top: 1px solid #eee; background-color: #f8f9fa; border-radius: 0 0 8px 8px;}
        .notif-footer a { color: var(--admin-dark); font-weight: bold; text-decoration: none; font-size: 13px; display: block;}

        .hero { position: relative; height: 350px; display: flex; flex-direction: column; justify-content: center; align-items: flex-start; padding-left: 10%; color: #333; background-image: url('../new-bg.jpg'); background-size: cover; background-position: center center; z-index: 1; }
        .hero h1 { font-family: 'Oswald', sans-serif; font-size: 80px; margin: 0; color: #111; font-weight: 700; line-height: 1; }
        .hero h2 { font-family: 'Oswald', sans-serif; font-size: 100px; margin: 0; color: var(--admin-light); font-weight: 700; line-height: 1; }

        .dashboard-container { display: flex; gap: 30px; padding: 40px; max-width: 1200px; margin: auto; }
        .left-col { flex: 2; display: flex; flex-direction: column; gap: 30px; }
        .right-col { flex: 1; display: flex; flex-direction: column; gap: 30px; }
        
        .content-box { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .section-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 20px; }
        .section-header h3 { font-family: 'Oswald', sans-serif; font-size: 24px; margin: 0; font-weight: 700; text-transform: uppercase; color: var(--admin-dark); }
        
        .announcement-item { margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px dashed #eee; position: relative; }
        .announcement-item:last-child { border-bottom: none; }
        .announcement-title { color: var(--admin-light); font-size: 20px; font-weight: bold; margin-bottom: 5px; font-family: 'Oswald', sans-serif;}
        .announcement-meta { font-size: 13px; color: #888; margin-bottom: 15px; }
        .announcement-content { font-size: 15px; line-height: 1.6; color: #444; }
        
        .announcement-img { 
            width: 100%; 
            height: auto; 
            max-height: 500px; 
            object-fit: cover; 
            object-position: center; 
            border-radius: 8px; 
            margin-top: 15px; 
            display: block; 
            border: 1px solid #eee;
        }
        
        .announcement-photos { 
            margin-top: 15px; 
            display: flex; 
            flex-wrap: wrap; 
            gap: 10px; 
        }
        .announcement-photos img { 
            width: 100%; 
            height: auto; 
            max-height: 400px; 
            object-fit: cover; 
            border-radius: 8px; 
            border: 1px solid #ddd; 
        }

        /* KEBAB MENU (click to open) */
        .kebab-wrap { position: absolute; top: 0; right: 0; }
        .kebab-menu { background: none; border: none; cursor: pointer; color: #888; font-size: 20px; padding: 4px 12px; }
        .kebab-menu:hover { color: #333; }
        .kebab-dropdown { display: none; position: absolute; right: 0; top: 100%; background: white; border: 1px solid #ddd; box-shadow: 0 4px 8px rgba(0,0,0,0.1); border-radius: 4px; z-index: 20; min-width: 130px; }
        .kebab-wrap.open .kebab-dropdown { display: block; }
        .kebab-dropdown form { margin: 0; }
        .kebab-dropdown a, .kebab-dropdown button { display: block; width: 100%; box-sizing: border-box; text-align: left; padding: 10px 15px; background: none; border: none; border-bottom: 1px solid #eee; font-family: inherit; font-size: 14px; color: #333; cursor: pointer; text-decoration: none; }
        .kebab-dropdown a:hover, .kebab-dropdown button:hover { background: #f0f0f0; }
        .kebab-dropdown form:last-child button { border-bottom: none; }

        .right-box h3 { font-family: 'Oswald', sans-serif; font-size: 20px; margin-top: 0; margin-bottom: 20px; font-weight: 700; border-bottom: 2px solid #eee; padding-bottom: 10px; text-transform: uppercase; color: var(--admin-dark);}
        .upcoming-events { list-style: none; padding: 0; margin: 0;}
        .upcoming-events li { border-bottom: 1px solid #eee; padding: 15px 0; font-size: 14px; display: flex; gap: 15px; align-items: flex-start;}
        .upcoming-events li:last-child { border-bottom: none; }
        .event-date { font-family: 'Oswald', sans-serif; font-size: 16px; color: var(--admin-dark); font-weight: bold; text-align: center; min-width: 50px;}
        .event-date span { display: block; font-size: 12px; color: #888; font-weight: normal; text-transform: uppercase;}
        .event-details { font-size: 14px; font-weight: bold; color: #333; }
        .event-time { font-size: 13px; color: #666; font-weight: normal; display: block; margin-top: 3px;}

        .view-all-link { display: inline-block; margin-top: 20px; color: var(--admin-dark); font-weight: bold; text-decoration: none; font-size: 14px; }
        .view-all-link:hover { text-decoration: underline; }

        /* MANAGE USERS FORM (WALANG VERTICAL LINE) */
        .manage-users-box { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .manage-users-box h3 { color: var(--admin-dark); font-family: 'Oswald', sans-serif; margin-top: 0; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 10px; text-transform: uppercase; font-size: 20px;}
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: bold; font-size: 14px; margin-bottom: 5px; color: #333;}
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; box-sizing: border-box;}
        .btn-create { background-color: var(--admin-dark); color: white; padding: 10px 20px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; transition: 0.2s; width: 100%;}
        .btn-create:hover { background-color: #002244; }

        /* PROFILE POPUP */
        .profile-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); z-index: 2000; align-items: center; justify-content: center; }
        .profile-overlay.show { display: flex; }
        .profile-box { background: white; width: 380px; max-width: 90%; border-radius: 6px; border: 1px solid #ddd; box-shadow: 0 6px 20px rgba(0,0,0,0.15); }
        .profile-head { display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; border-bottom: 1px solid #eee; }
        .profile-head h3 { margin: 0; font-family: 'Oswald', sans-serif; font-size: 18px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #333; }
        .profile-close { background: none; border: none; font-size: 22px; line-height: 1; color: #888; cursor: pointer; padding: 0; }
        .profile-close:hover { color: #333; }
        .profile-body { padding: 8px 20px 16px; }
        .profile-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f1f1f1; font-size: 14px; }
        .profile-row:last-child { border-bottom: none; }
        .profile-row span { color: #777; }
        .profile-row strong { color: #222; font-weight: 600; text-align: right; }
    </style>
</head>
<body>
    <div class="top-nav">
        <div class="logo-area">
            <img src="../logo.jpg" class="logo-icon" alt="MOSAIC Logo" onerror="this.style.display='none'">
            <div class="logo-title">MOSAIC</div>
            <div class="logo-subtitle">Federation of Maasin City Persons<br>with Disability, Inc.</div>
        </div>
        
        <div class="nav-links">
            <a href="requests.php">TRACK REQUESTS</a>
            <a href="../discussion.php" class="nav-icon" title="Discussion Board"><i class="fa-regular fa-comments"></i></a>
            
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
                                <a href="../notifications.php" class="notif-item">
                                    <?php echo htmlspecialchars($n['message']); ?>
                                    <span class="notif-time"><?php echo date('M j, g:i a', strtotime($n['created_at'])); ?></span>
                                </a>
                            <?php }
                        } else { ?>
                            <div class="notif-item" style="text-align:center; color:#888; padding: 20px;">No new notifications</div>
                        <?php } ?>
                    <div class="notif-footer">
                        <a href="../notifications.php">View All Notifications &rarr;</a>
                    </div>
                </div>
            </div>
            
            <div class="dropdown-container" style="display: flex; align-items: center; gap: 8px;">
                <a style="color: #333; text-decoration: none; font-weight: bold; text-transform: uppercase;">PDAO ADMIN</a>
                <i class="fa-solid fa-bars" style="font-size: 20px; cursor: pointer;"></i>
                <div class="dropdown-content">
                    <a href="audit-logs.php">Audit Logs</a>
                    <a href="members.php">Manage Users</a>
                    <a href="pending-list.php">Registration Requests</a>
                    <a href="reset-password.php">Reset Password</a>
                    <a href="#" id="openProfile">My Profile</a>
                    <a href="../core/handleForms.php?logout=1" style="border-top: 2px solid #eee; color: #c62828;">Log Out</a>
                </div>
            </div>
        </div>
    </div>

    <div class="hero">
        <h1>Welcome,</h1>
        <h2>PDAO Admin!</h2>
    </div>

    <div class="dashboard-container">
        <div class="left-col">
            <div class="content-box">
                <div class="section-header">
                    <h3>Announcements <i class="fa-solid fa-chevron-right" style="font-size: 14px;"></i></h3>
                </div>
                
                <?php if (count($announcements) > 0) {
                    foreach ($announcements as $row) { 
                        $photo_stmt->execute([$row['id']]);
                        $photos = $photo_stmt->fetchAll(PDO::FETCH_COLUMN);
                    ?>
                        <div class="announcement-item">
                            <div class="kebab-wrap">
                                <button type="button" class="kebab-menu" aria-label="Options"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                                <div class="kebab-dropdown">
                                    <form action="../core/handleForms.php" method="POST">
                                        <input type="hidden" name="announcement_id" value="<?php echo (int)$row['id']; ?>">
                                        <button type="submit" name="pinAnnouncementBtn"><?php echo !empty($row['is_pinned']) ? 'Unpin' : 'Pin'; ?></button>
                                    </form>
                                    <a href="edit-announcement.php?id=<?php echo (int)$row['id']; ?>">Edit</a>
                                    <form action="../core/handleForms.php" method="POST" onsubmit="return confirm('Delete this announcement? This cannot be undone.');">
                                        <input type="hidden" name="announcement_id" value="<?php echo (int)$row['id']; ?>">
                                        <button type="submit" name="deleteAnnouncementBtn" style="color:#c62828;">Delete</button>
                                    </form>
                                </div>
                            </div>

                            <div class="announcement-title">
                                <?php if (!empty($row['is_pinned'])) { ?><i class="fa-solid fa-thumbtack" style="font-size:14px;"></i> <?php } ?>
                                <?php echo htmlspecialchars($row['title']); ?>
                            </div>
                            <div class="announcement-meta">Posted by <?php echo htmlspecialchars($row['full_name']); ?> on <?php echo date('M j, Y', strtotime($row['created_at'])); ?></div>
                            <div class="announcement-content">
                                <?php echo nl2br(htmlspecialchars(substr($row['content'], 0, 250))) . '...'; ?>
                            </div>
                            
                            <?php if (!empty($row['image_path'])) { ?>
                                <img src="../<?php echo htmlspecialchars($row['image_path']); ?>" class="announcement-img" alt="Announcement Image">
                            <?php } ?>
                            
                            <?php if (!empty($photos)) { ?>
                                <div class="announcement-photos">
                                    <?php foreach ($photos as $photo) { ?>
                                        <img src="../uploads/announcements/<?php echo rawurlencode(basename($photo)); ?>" alt="Announcement Photo" loading="lazy">
                                    <?php } ?>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } } else { ?>
                        <p style="color: #666;">No announcements yet.</p>
                <?php } ?>
                <a href="announcements.php" class="view-all-link">View All Announcements &rarr;</a>
            </div>

            <!-- ADMIN EXCLUSIVE: CREATE ASSISTANT -->
            <div class="manage-users-box">
                <h3>Create PDAO Assistant Account</h3>
                <?php if(isset($_GET['success']) && $_GET['success'] == 'assistant_created') { echo "<p style='color: green; font-weight: bold;'>Assistant account created successfully!</p>"; } ?>
                <form action="../core/handleForms.php" method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>
                    <button type="submit" name="createAssistantBtn" class="btn-create">Create Assistant Account</button>
                </form>
            </div>
        </div>

        <div class="right-col">
            <div class="content-box right-box">
                <h3>Calendar</h3>
                <div id='calendar' style="font-size: 12px;"></div>
                <a href="calendar.php" class="view-all-link">View Full Calendar &rarr;</a>
            </div>

            <div class="content-box right-box">
                <h3>Upcoming Events</h3>
                <ul class="upcoming-events">
                    <?php if (count($events) > 0) {
                        foreach ($events as $event) { ?>
                            <li>
                                <div class="event-date">
                                    <?php echo strtoupper(date('M', strtotime($event['event_date']))); ?>
                                    <span><?php echo date('j', strtotime($event['event_date'])); ?></span>
                                </div>
                                <div class="event-details">
                                    <?php echo htmlspecialchars($event['title']); ?>
                                    <span class="event-time"><?php echo date('g:i a', strtotime($event['event_date'])); ?></span>
                                </div>
                            </li>
                        <?php } } else { ?>
                            <li>No upcoming events.</li>
                    <?php } ?>
                </ul>
            </div>
        </div>
    </div>

    
<!-- PROFILE POPUP -->
<div class="profile-overlay" id="profileModal">
    <div class="profile-box">

        <div class="profile-head">
            <h3>My Profile</h3>
            <button type="button" class="profile-close" id="closeProfile" aria-label="Close">
                &times;
            </button>
        </div>

        <div class="profile-body">

            <div class="profile-row">
                <span>Name</span>
                <strong>
                    <?php echo htmlspecialchars($currentUser['full_name']); ?>
                </strong>
            </div>

            <div class="profile-row">
                <span>Role</span>
                <strong>
                    <?php echo htmlspecialchars($currentUser['role_name']); ?>
                </strong>
            </div>

            <div class="profile-row">
                <span>Username</span>
                <strong>
                    <?php echo htmlspecialchars($currentUser['username']); ?>
                </strong>
            </div>

            <div class="profile-row">
                <span>Account Status</span>
                <strong>
                    <?php echo htmlspecialchars($currentUser['account_status']); ?>
                </strong>
            </div>

            <div class="profile-row">
                <span>Account Created</span>
                <strong>
                    <?php echo date('M j, Y', strtotime($currentUser['created_at'])); ?>
                </strong>
            </div>

        </div>

    </div>
</div>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                height: 'auto',
                headerToolbar: { left: 'prev', center: 'title', right: 'next' },
                events: '../get-events.php',
                eventColor: '#003366',
                eventTextColor: 'white',
                dayMaxEvents: 2
           
        });
        calendar.render();
    });

    // Kebab menu: click to open / click elsewhere to close
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.kebab-menu');

        document.querySelectorAll('.kebab-wrap.open').forEach(function (w) {
            if (!btn || w !== btn.parentElement) {
                w.classList.remove('open');
            }
        });

        if (btn) {
            btn.parentElement.classList.toggle('open');
        }
    });

    // Profile popup
    var profileModal = document.getElementById('profileModal');
    var openProfile = document.getElementById('openProfile');
    var closeProfile = document.getElementById('closeProfile');

    if (profileModal && openProfile && closeProfile) {

        openProfile.addEventListener('click', function (e) {
            e.preventDefault();
            profileModal.classList.add('show');
        });

        closeProfile.addEventListener('click', function () {
            profileModal.classList.remove('show');
        });

        profileModal.addEventListener('click', function (e) {
            if (e.target === profileModal) {
                profileModal.classList.remove('show');
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                profileModal.classList.remove('show');
            }
        });
    }

</script>

<!-- PROFILE POPUP -->
<div class="profile-overlay" id="profileModal">
    <div class="profile-box">

        <div class="profile-head">
            <h3>My Profile</h3>
            <button type="button" class="profile-close" id="closeProfile" aria-label="Close">
                &times;
            </button>
        </div>

        <div class="profile-body">

            <div class="profile-row">
                <span>Name</span>
                <strong><?php echo htmlspecialchars($currentUser['full_name']); ?></strong>
            </div>

            <div class="profile-row">
                <span>Role</span>
                <strong><?php echo htmlspecialchars($currentUser['role_name']); ?></strong>
            </div>

            <div class="profile-row">
                <span>Username</span>
                <strong><?php echo htmlspecialchars($currentUser['username']); ?></strong>
            </div>

            <div class="profile-row">
                <span>Account Status</span>
                <strong><?php echo htmlspecialchars($currentUser['account_status']); ?></strong>
            </div>

            <div class="profile-row">
                <span>Account Created</span>
                <strong><?php echo date('M j, Y', strtotime($currentUser['created_at'])); ?></strong>
            </div>

        </div>
    </div>
</div>
