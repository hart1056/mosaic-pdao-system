<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] != 1 && $currentUser['role_id'] != 2) { header("Location: ../index.php"); exit(); }

// Kunin lahat ng announcements
$sql = "SELECT a.*, u.full_name AS author_name FROM Announcements a JOIN Users u ON a.author_user_id = u.id ORDER BY a.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$assoc_sql = "SELECT * FROM Associations ORDER BY name ASC";
$assoc_stmt = $pdo->prepare($assoc_sql);
$assoc_stmt->execute();
$associations = $assoc_stmt->fetchAll(PDO::FETCH_ASSOC);

$photo_stmt = $pdo->prepare("SELECT file_name FROM announcement_photos WHERE announcement_id = ?");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Announcements - MOSAIC</title>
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
        
        .form-box { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; border-left: 4px solid #003366;}
        .form-box h3 { margin-top: 0; font-size: 18px; text-transform: uppercase; color: #003366; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 15px; font-family: 'Oswald', sans-serif;}
        .form-box label { font-weight: bold; display: block; margin-bottom: 8px; margin-top: 15px; font-size: 14px; color: #333;}
        .form-box input, .form-box select, .form-box textarea { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 15px; font-family: inherit;}
        .form-box button { background-color: #003366; color: white; padding: 12px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 15px; margin-top: 20px; font-weight: bold; text-transform: uppercase;}
        .file-note { color: #777; font-size: 12px; margin-top: 5px;}

        .announcement-card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; border-left: 4px solid #003366;}
        .announcement-header { border-bottom: 1px solid #eee; padding-bottom: 15px; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: start; gap: 10px;}
        .announcement-header h3 { margin: 0 0 5px; color: #003366; font-size: 22px; font-family: 'Oswald', sans-serif;}
        .meta { font-size: 13px; color: #777; }
        .announcement-content { font-size: 15px; color: #444; line-height: 1.6; }
        .announcement-photos { display: flex; flex-wrap: wrap; gap: 15px; margin-top: 15px; }
        .announcement-photos img { width: 200px; height: 160px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd; }
        .delete-btn { background-color: #c62828; color: white; padding: 8px 15px; border: none; border-radius: 4px; font-size: 13px; cursor: pointer; font-weight: bold; }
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
            <a href="index.php">HOME</a>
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
            <div class="separator"></div>
            <div class="dropdown-container">
                <a style="color: #333; text-decoration: none; font-weight: bold; text-transform: none;"><?php echo htmlspecialchars($currentUser['full_name']); ?> &#9662;</a>
                <div class="dropdown-content">
                    <a href="../profile.php">My Profile</a>
                    <a href="../core/handleForms.php?logout=1">Log Out</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <a href="index.php" style="display: inline-block; margin-bottom: 20px; color: #003366; text-decoration: none; font-weight: bold; font-size: 14px;">&larr; Back to Dashboard</a>
        <h2>Manage Announcements</h2>

        <!-- FORM BOX -->
        <div class="form-box">
            <h3>Post a New Announcement</h3>
            <?php if (isset($_GET['success']) && $_GET['success'] == 'posted') { echo "<p style='color:green; font-size:14px; font-weight:bold;'>Announcement posted successfully!</p>"; } ?>
            
            <form action="../core/handleForms.php" method="POST" enctype="multipart/form-data">
                <label>Title</label>
                <input type="text" name="title" required>

                <label>Content</label>
                <textarea name="content" rows="4" required></textarea>

                <label>Target Audience</label>
                <select name="target_association_id">
                    <option value="">All Associations (Federation-wide)</option>
                    <?php foreach ($associations as $assoc) { ?>
                        <option value="<?php echo (int)$assoc['id']; ?>"><?php echo htmlspecialchars($assoc['name']); ?> only</option>
                    <?php } ?>
                </select>
                                <label>Event Date (Optional - para lumabas sa Calendar)</label>
                <input type="date" name="event_date" style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 15px; margin-bottom: 15px;">

                <label>Attach Photos (Optional)</label>
                <input type="file" name="announcement_photos[]" accept="image/jpeg,image/png,image/webp" multiple>
                <p class="file-note">You may select multiple JPG, PNG, or WEBP images.</p>

                <button type="submit" name="createAnnouncementBtn">Publish Announcement</button>
            </form>
        </div>

        <h3 style="font-family: 'Oswald', sans-serif; font-size: 22px; color: #333; border-left: 4px solid #ad1457; padding-left: 10px; text-transform: uppercase;">Recent Announcements</h3>

        <?php foreach ($announcements as $row) { ?>
            <div class="announcement-card">
                <div class="announcement-header">
                    <div>
                        <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                        <div class="meta">
                            Posted by: <?php echo htmlspecialchars($row['author_name']); ?> | 
                            Date: <?php echo date('F j, Y', strtotime($row['created_at'])); ?>
                        </div>
                    </div>
                    <form action="../core/handleForms.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this announcement?');" style="margin:0;">
                        <input type="hidden" name="announcement_id" value="<?php echo (int)$row['id']; ?>">
                        <button type="submit" name="deleteAnnouncementBtn" class="delete-btn">Delete</button>
                    </form>
                </div>

                <div class="announcement-content">
                    <?php echo nl2br(htmlspecialchars($row['content'])); ?>
                </div>

                <?php
                $photo_stmt->execute([$row['id']]);
                $photos = $photo_stmt->fetchAll(PDO::FETCH_COLUMN);
                ?>

                <?php if (!empty($photos)) { ?>
                    <div class="announcement-photos">
                        <?php foreach ($photos as $photo) { ?>
                            <img src="../uploads/announcements/<?php echo rawurlencode(basename($photo)); ?>" alt="Announcement Photo" loading="lazy">
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</body>
</html>
