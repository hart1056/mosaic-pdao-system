<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

$allUsers = getAllUsers($pdo, $_SESSION['user_id']);
$pendingUsers = getPendingUsers($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PDAO Dashboard - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; color: #333; }
        
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 4px solid #ad1457; }
        .navbar h2 { margin: 0; font-size: 20px; font-weight: normal; text-transform: uppercase; letter-spacing: 1px; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 2px; font-size: 14px; font-weight: bold; }
        
        .notif-link { position: relative; display: inline-block; margin-right: 15px; text-decoration: none; color: white; font-size: 20px; }
        .notif-badge { position: absolute; top: -5px; right: -10px; background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; font-weight: bold; }

        .container { padding: 30px; max-width: 1100px; margin: auto; }
        
        .action-bar { margin-bottom: 30px; display: flex; gap: 10px; flex-wrap: wrap; }
        .btn-pink { background-color: #f8d7da; color: #842029; padding: 10px 20px; text-decoration: none; border: 1px solid #f5c2c7; border-radius: 2px; font-weight: bold; font-size: 14px; text-transform: uppercase; }
        .btn-blue { background-color: #0056b3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 2px; font-weight: bold; font-size: 14px; text-transform: uppercase; }
        
        table { width: 100%; border-collapse: collapse; background-color: white; margin-bottom: 30px; border: 1px solid #ccc; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background-color: #e9ecef; color: #333; text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px; }
        
        .form-box { background: white; padding: 20px; border: 1px solid #ccc; margin-bottom: 30px; }
        .form-box h3 { margin-top: 0; font-size: 16px; text-transform: uppercase; color: #0056b3; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 15px;}
        .form-box input { padding: 10px; border: 1px solid #aaa; border-radius: 2px; font-size: 14px; margin-right: 10px; }
        .form-box button { background-color: #0056b3; color: white; padding: 10px 15px; border: none; border-radius: 2px; font-weight: bold; cursor: pointer; text-transform: uppercase; font-size: 12px; }
        
        .status-active { color: #155724; font-weight: bold; }
        .status-suspended { color: #721c24; font-weight: bold; }
        
        h3 { color: #333; font-size: 18px; margin-bottom: 15px; text-transform: uppercase; border-left: 4px solid #ad1457; padding-left: 10px; }
        .btn-approve { background-color: #155724; color: white; padding: 6px 12px; border: none; border-radius: 2px; cursor: pointer; font-size: 12px; font-weight: bold; }
        
        /* Container for side-by-side buttons */
        .action-buttons { display: flex; gap: 5px; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>MOSAIC: PDAO Dashboard</h2>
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
        <div class="action-bar">
            <a href="announcements.php" class="btn-pink">Announcements</a>
            <a href="audit-logs.php" class="btn-pink">Audit Logs</a>
            <a href="calendar.php" class="btn-pink">Calendar</a>
            <a href="requests.php" class="btn-blue">Requests Inbox</a>
            <a href="../discussion.php" class="btn-blue">Discussion Board</a>
            <a href="members.php" class="btn-blue">Member Registry</a>
            <a href="reset-password.php" class="btn-pink">Reset Passwords</a>
        </div>

        <div class="form-box">
            <h3>Create Assistant Account</h3>
            <?php if(isset($_GET['success']) && $_GET['success'] == 'assistant_created') { echo "<p style='color: green; font-size: 14px; font-weight:bold;'>Assistant account created!</p>"; } ?>
            <form action="../core/handleForms.php" method="POST" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <input type="text" name="full_name" placeholder="Full Name" required style="flex: 1;">
                <input type="text" name="username" placeholder="Username" required style="flex: 1;">
                <input type="password" name="password" placeholder="Password" required style="flex: 1;">
                <button type="submit" name="createAssistantBtn">Create</button>
            </form>
        </div>

        <h3>Pending Registrations</h3>
        <table>
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($pendingUsers) > 0) {
                    foreach ($pendingUsers as $row) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td>
                            <a href="view-pending.php?id=<?php echo $row['id']; ?>" style="background-color: #0056b3; color: white; padding: 6px 12px; text-decoration: none; border-radius: 2px; font-size: 12px; font-weight: bold;">View Details</a>
                        </td>                    </tr>
                <?php } } else { ?>
                    <tr><td colspan="3" style="text-align: center; color: #777;">No pending registrations.</td></tr>
                <?php } ?>
            </tbody>
        </table>

        <h3>Active Users</h3>
        <table>
            <thead><tr><th>ID</th><th>Full Name</th><th>Role</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($allUsers as $row) { ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['role_name']); ?></td>
                    <td><?php echo ($row['is_suspended'] == 0) ? "<span class='status-active'>Active</span>" : "<span class='status-suspended'>Suspended</span>"; ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</body>
</html>
