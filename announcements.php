
<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$currentUser = getUserByID($pdo, $_SESSION['user_id']);

if (!$currentUser) {
    header("Location: login.php");
    exit();
}

// Only association members can access this page
if (in_array((int)$currentUser['role_id'], [1, 2], true)) {
    header("Location: admin/index.php");
    exit();
}

// Get association ID from Members table
$assoc_stmt = $pdo->prepare(
    "SELECT association_id FROM Members WHERE user_id = ?"
);
$assoc_stmt->execute([$_SESSION['user_id']]);
$assoc_id = $assoc_stmt->fetchColumn();

// Get announcements for this association and federation-wide posts
$sql = "SELECT a.*, u.full_name AS author_name
        FROM Announcements a
        JOIN Users u ON a.author_user_id = u.id
        WHERE a.target_association_id IS NULL
           OR a.target_association_id = ?
        ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$assoc_id ?: null]);
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get photos for each announcement
$photo_stmt = $pdo->prepare(
    "SELECT file_name
     FROM announcement_photos
     WHERE announcement_id = ?"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - MOSAIC</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
        }

        .navbar {
            background-color: #0056b3;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar h2 {
            margin: 0;
            font-size: 20px;
            font-weight: normal;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            background-color: #d9534f;
            padding: 8px 15px;
            border-radius: 3px;
            font-size: 14px;
        }

        .notif-link {
            position: relative;
            display: inline-block;
            margin-right: 15px;
            color: white;
            font-size: 24px;
            text-decoration: none;
        }

        .notif-badge {
            position: absolute;
            top: -5px;
            right: -10px;
            background: red;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            font-weight: bold;
        }

        .container {
            max-width: 900px;
            margin: 30px auto;
            padding: 15px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 15px;
            color: #0056b3;
            text-decoration: none;
            font-size: 14px;
        }

        .announcement-card {
            background: white;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 15px;
        }

        .announcement-header {
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }

        .announcement-header h3 {
            margin: 0 0 5px;
            color: #333;
            font-size: 18px;
        }

        .meta {
            font-size: 13px;
            color: #777;
        }

        .announcement-content {
            font-size: 14px;
            color: #444;
            line-height: 1.5;
        }

        .announcement-photos {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }

        .announcement-photos img {
            width: 180px;
            height: 150px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid #ddd;
        }

        @media (max-width: 600px) {
            .container {
                padding: 10px;
            }

            .announcement-photos img {
                width: calc(50% - 5px);
                height: 130px;
            }
        }
    </style>
</head>

<body>

<div class="navbar">
    <h2>MOSAIC Platform</h2>

    <div style="display:flex; align-items:center;">
        <a href="notifications.php" class="notif-link">
            &#128276;
            <?php
            $unread = getUnreadNotificationCount(
                $pdo,
                $_SESSION['user_id']
            );

            if ($unread > 0) {
                echo "<span class='notif-badge'>" .
                     (int)$unread . "</span>";
            }
            ?>
        </a>

        <a href="core/handleForms.php?logout=1">Logout</a>
    </div>
</div>

<div class="container">

    <a href="index.php" class="back-link">
        &larr; Back to Dashboard
    </a>

    <h2>Latest Announcements</h2>

    <?php if (!empty($announcements)) { ?>

        <?php foreach ($announcements as $row) { ?>

            <div class="announcement-card">

                <div class="announcement-header">
                    <h3>
                        <?php echo htmlspecialchars($row['title']); ?>
                    </h3>

                    <div class="meta">
                        Posted by:
                        <?php echo htmlspecialchars($row['author_name']); ?>

                        |

                        Date:
                        <?php echo date(
                            'F j, Y',
                            strtotime($row['created_at'])
                        ); ?>
                    </div>
                </div>

                <div class="announcement-content">
                    <?php
                    echo nl2br(htmlspecialchars($row['content']));
                    ?>
                </div>

                <?php
                $photo_stmt->execute([$row['id']]);
                $photos = $photo_stmt->fetchAll(PDO::FETCH_COLUMN);
                ?>

                <?php if (!empty($photos)) { ?>

                    <div class="announcement-photos">

                        <?php foreach ($photos as $photo) { ?>

                            <img
                                src="uploads/announcements/<?php
                                    echo rawurlencode(basename($photo));
                                ?>"
                                alt="Announcement Photo"
                                loading="lazy"
                            >

                        <?php } ?>

                    </div>

                <?php } ?>

            </div>

        <?php } ?>

    <?php } else { ?>

        <p style="text-align:center; color:#666; font-size:14px;">
            No announcements available at the moment.
        </p>

    <?php } ?>

</div>

</body>
</html>
