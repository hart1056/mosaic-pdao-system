
<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$currentUser = getUserByID($pdo, $_SESSION['user_id']);

// Only PDAO Officer and PDAO Assistant
if (!in_array($currentUser['role_id'], [1, 2])) {
    header("Location: ../index.php");
    exit();
}

// Get all announcements
$sql = "SELECT a.*, u.full_name AS author_name
        FROM Announcements a
        JOIN Users u ON a.author_user_id = u.id
        ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get associations
$assoc_sql = "SELECT * FROM Associations ORDER BY name ASC";
$assoc_stmt = $pdo->prepare($assoc_sql);
$assoc_stmt->execute();
$associations = $assoc_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get photos for each announcement
$photo_stmt = $pdo->prepare(
    "SELECT file_name FROM announcement_photos
     WHERE announcement_id = ?"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Announcements - MOSAIC</title>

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
            text-decoration: none;
            color: white;
            font-size: 24px;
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

        .form-box,
        .announcement-card {
            background: white;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .form-box h3 {
            margin-top: 0;
            font-size: 18px;
            color: #333;
        }

        .form-box label {
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
            margin-top: 10px;
            font-size: 14px;
        }

        .form-box input,
        .form-box select,
        .form-box textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 3px;
            box-sizing: border-box;
            font-size: 14px;
            font-family: inherit;
        }

        .form-box button {
            background-color: #0056b3;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
            margin-top: 15px;
        }

        .announcement-header {
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: start;
            gap: 10px;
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

        .delete-btn {
            background-color: #d9534f;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 2px;
            font-size: 12px;
            cursor: pointer;
            font-weight: bold;
        }

        .file-note {
            color: #777;
            font-size: 12px;
            margin-top: 5px;
        }
    </style>
</head>

<body>

<div class="navbar">
    <h2>Manage Announcements</h2>

    <div style="display:flex; align-items:center;">
        <a href="../notifications.php" class="notif-link">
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

        <a href="../core/handleForms.php?logout=1">Logout</a>
    </div>
</div>

<div class="container">

    <a href="index.php" class="back-link">
        &larr; Back to Dashboard
    </a>

    <div class="form-box">

        <h3>Post a New Announcement</h3>

        <?php if (isset($_GET['success']) && $_GET['success'] == 'posted') { ?>
            <p style="color:green; font-size:14px;">
                Announcement posted successfully!
            </p>
        <?php } ?>

        <?php if (isset($_GET['error'])) { ?>
            <p style="color:red; font-size:14px;">
                <?php echo htmlspecialchars($_GET['error']); ?>
            </p>
        <?php } ?>

        <form action="../core/handleForms.php"
              method="POST"
              enctype="multipart/form-data">

            <label>Title</label>
            <input type="text" name="title" required>

            <label>Content</label>
            <textarea name="content" rows="4" required></textarea>

            <label>Target Audience</label>

            <select name="target_association_id">
                <option value="">
                    All Associations (Federation-wide)
                </option>

                <?php foreach ($associations as $assoc) { ?>
                    <option value="<?php echo (int)$assoc['id']; ?>">
                        <?php echo htmlspecialchars($assoc['name']); ?> only
                    </option>
                <?php } ?>
            </select>

            <label>Attach Photos (Optional)</label>

            <input type="file"
                   name="announcement_photos[]"
                   accept="image/jpeg,image/png,image/webp"
                   multiple>

            <p class="file-note">
                You may select multiple JPG, PNG, or WEBP images.
            </p>

            <button type="submit" name="createAnnouncementBtn">
                Publish Announcement
            </button>

        </form>
    </div>

    <h3 style="color:#333; font-size:18px;">
        Recent Announcements
    </h3>

    <?php foreach ($announcements as $row) { ?>

        <div class="announcement-card">

            <div class="announcement-header">

                <div>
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

                <form action="../core/handleForms.php"
                      method="POST"
                      onsubmit="return confirm('Are you sure you want to delete this announcement?');"
                      style="margin:0;">

                    <input type="hidden"
                           name="announcement_id"
                           value="<?php echo (int)$row['id']; ?>">

                    <button type="submit"
                            name="deleteAnnouncementBtn"
                            class="delete-btn">
                        Delete
                    </button>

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

                        <img src="../uploads/announcements/<?php echo rawurlencode(basename($photo)); ?>"
                             alt="Announcement Photo"
                             loading="lazy">

                    <?php } ?>

                </div>

            <?php } ?>

        </div>

    <?php } ?>

</div>

</body>
</html>
