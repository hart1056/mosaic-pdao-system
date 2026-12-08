<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

if (isset($_POST['createEventBtn'])) {
    $title = trim($_POST['title']);
    $event_date = $_POST['event_date'];
    $description = trim($_POST['description']);
    $created_by = $_SESSION['user_id'];

    $sql = "INSERT INTO Calendar_Events (title, event_date, description, created_by) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$title, $event_date, $description, $created_by]);
    header("Location: calendar.php?success=created");
    exit();
}

$sql = "SELECT * FROM Calendar_Events ORDER BY event_date ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Calendar - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; }
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 20px; font-weight: normal; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 3px; font-size: 14px; }
        .notif-link { position: relative; display: inline-block; margin-right: 15px; text-decoration: none; color: white; font-size: 24px; }
        .notif-badge { position: absolute; top: -5px; right: -10px; background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; font-weight: bold; }
        .container { max-width: 900px; margin: 30px auto; padding: 15px; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #0056b3; text-decoration: none; font-size: 14px; }
        h2 { color: #333; font-size: 22px; margin-bottom: 15px; }
        .form-box { background: #ffffff; padding: 20px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 30px; }
        .form-box label { font-weight: bold; display: block; margin-bottom: 5px; margin-top: 10px; font-size: 14px; }
        .form-box input, .form-box textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 3px; box-sizing: border-box; font-size: 14px; font-family: inherit; }
        .form-box button { background-color: #0056b3; color: white; padding: 10px 15px; border: none; border-radius: 3px; cursor: pointer; font-size: 14px; margin-top: 15px; }
        .event-card { background: #ffffff; padding: 20px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 15px; border-left: 4px solid #0056b3; }
        .event-date { font-weight: bold; color: #d9534f; font-size: 16px; }
        .event-title { font-size: 18px; margin: 5px 0; color: #333; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>Manage Calendar</h2>
        <div style="display: flex; align-items: center;">
            <a href="../notifications.php" class="notif-link">
                &#128276;
                <?php 
                    $unread = getUnreadNotificationCount($pdo, $_SESSION['user_id']);
                    if ($unread > 0) { echo "<span class='notif-badge'>$unread</span>"; }
                ?>
            </a>
            <a href="../core/handleForms.php?logout=1">Logout</a>
        </div>
    </div>

    <div class="container">
        <a href="index.php" class="back-link">&larr; Back to Dashboard</a>

        <div class="form-box">
            <h3>Add New Event</h3>
            <?php if(isset($_GET['success'])) { echo "<p style='color: green;'>Event created successfully!</p>"; } ?>
            <form action="calendar.php" method="POST">
                <label>Event Title</label>
                <input type="text" name="title" required>
                
                <label>Date</label>
                <input type="date" name="event_date" required>

                <label>Description</label>
                <textarea name="description" rows="3" required></textarea>

                <button type="submit" name="createEventBtn">Add Event</button>
            </form>
        </div>

        <h3>Upcoming Events</h3>
        <?php foreach ($events as $event) { ?>
            <div class="event-card" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <div class="event-date"><?php echo date('F j, Y', strtotime($event['event_date'])); ?></div>
                    <div class="event-title"><?php echo htmlspecialchars($event['title']); ?></div>
                    <div style="font-size: 14px; color: #555;"><?php echo htmlspecialchars($event['description']); ?></div>
                </div>
                <form action="../core/handleForms.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this event?');" style="margin:0;">
                    <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                    <button type="submit" name="deleteEventBtn" style="background-color: #d9534f; color: white; padding: 8px 15px; border: none; border-radius: 2px; font-size: 12px; cursor: pointer; font-weight: bold;">Delete</button>
                </form>
            </div>        <?php } ?>
    </div>
</body>
</html>
