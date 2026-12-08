<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 1 || $currentUser['role_id'] == 2) { header("Location: admin/index.php"); exit(); }

// Presidents can file for active members of their own barangay
$myMembers = [];
if ($currentUser['role_id'] == 3) {
    $assoc_id = getAssociationId($pdo, $_SESSION['user_id']);
    if ($assoc_id) { $myMembers = getActiveMembersByAssociation($pdo, $assoc_id); }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submit Request - MOSAIC</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f7f6; margin: 0; }
        .navbar { background-color: #ad1457; color: white; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 24px; }
        .navbar a { color: white; text-decoration: none; background-color: #880e4f; padding: 10px 20px; border-radius: 5px; font-weight: bold; }
        
        .notif-link { position: relative; display: inline-block; margin-right: 15px; text-decoration: none; color: white; font-size: 24px; }
        .notif-badge { position: absolute; top: -5px; right: -10px; background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; font-weight: bold; }

        .container { max-width: 600px; margin: 40px auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h2 { color: #1565c0; text-align: center; }
        label { font-size: 18px; color: #333; font-weight: bold; display: block; margin-top: 20px; margin-bottom: 8px; }
        input, select, textarea { width: 100%; padding: 15px; margin-bottom: 10px; border: 2px solid #b0bec5; border-radius: 8px; box-sizing: border-box; font-size: 18px; font-family: inherit; }
        input:focus, select:focus, textarea:focus { border-color: #ad1457; outline: none; }
        button { width: 100%; padding: 18px; background-color: #ad1457; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 20px; font-weight: bold; margin-top: 20px; }
        button:hover { background-color: #880e4f; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: #1565c0; text-decoration: none; font-weight: bold; font-size: 16px; }
        .warning-box { background-color: #f8d7da; color: #842029; padding: 15px; border: 1px solid #f5c2c7; margin-bottom: 20px; text-align: center; font-weight: bold; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>MOSAIC Platform</h2>
        <div style="display: flex; align-items: center;">
            <a href="notifications.php" class="notif-link">
                &#128276;
                <?php 
                    $unread = getUnreadNotificationCount($pdo, $_SESSION['user_id']);
                    if ($unread > 0) { echo "<span class='notif-badge'>$unread</span>"; }
                ?>
            </a>
            <a href="core/handleForms.php?logout=1">Logout</a>
        </div>
    </div>

    <div class="container">
        <h2>Submit New Request</h2>
        
        <?php if(isset($_GET['error']) && $_GET['error'] == 'duplicate') { ?>
            <div class="warning-box">
                Warning: There is already a pending request for this category. Please wait for the officer to review it.
            </div>
        <?php } ?>

        <p style="text-align: center; color: #666; font-size: 16px;">Please fill out all fields clearly to help us process your request faster.</p>
        
        <form action="core/handleForms.php" method="POST">
            <?php if ($currentUser['role_id'] == 3) { ?>
                <label>Submit for</label>
                <select name="submit_for_member_id">
                    <option value="">Myself</option>
                    <?php foreach ($myMembers as $m) { ?>
                        <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['full_name']); ?></option>
                    <?php } ?>
                </select>
            <?php } ?>

            <label>Request Category</label>
            <select name="category" required>
                <option value="">-- Select Category --</option>
                <option value="Financial">Financial Assistance</option>
                <option value="Medical">Medical Assistance</option>
                <option value="Educational">Educational Assistance</option>
                <option value="Transportation">Transportation Assistance</option>
            </select>

            <label>Subject</label>
            <input type="text" name="subject" placeholder="Short title of your request" required>

            <label>Description / Reason</label>
            <textarea name="description" rows="5" placeholder="Explain your need in detail..." required></textarea>

            <button type="submit" name="submitRequestBtn">Submit Request</button>
        </form>

        <a href="index.php" class="back-link">&larr; Back to Dashboard</a>
    </div>
</body>
</html>
