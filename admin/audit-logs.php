<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

// Fetch all audit logs with user names
$sql = "SELECT l.*, u.full_name FROM Audit_Logs l JOIN Users u ON l.user_id = u.id ORDER BY l.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Audit Logs - MOSAIC</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f7f6; margin: 0; }
        .navbar { background-color: #1565c0; color: white; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 24px; }
        .navbar a { color: white; text-decoration: none; background-color: #c62828; padding: 10px 20px; border-radius: 5px; font-weight: bold; }
        
        /* Bell Icon Style */
        .notif-link { position: relative; display: inline-block; margin-right: 15px; text-decoration: none; color: white; font-size: 24px; }
        .notif-badge { position: absolute; top: -5px; right: -10px; background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; font-weight: bold; }

        .container { max-width: 1000px; margin: 40px auto; padding: 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #1565c0; text-decoration: none; font-weight: bold; }
        h2 { color: #1565c0; }
        table { width: 100%; border-collapse: collapse; background: white; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border-radius: 10px; overflow: hidden; }
        th, td { padding: 15px 20px; text-align: left; border-bottom: 1px solid #eee; font-size: 16px; }
        th { background-color: #e3f2fd; color: #0d47a1; font-weight: bold; }
        .empty-state { text-align: center; padding: 30px; color: #888; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>System Audit Logs</h2>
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
        <h2>Audit Trail (Read-Only)</h2>

        <table>
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>User</th>
                    <th>Action Performed</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($logs) > 0) {
                    foreach ($logs as $log) { ?>
                    <tr>
                        <td><?php echo date('M j, Y, g:i a', strtotime($log['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($log['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($log['action']); ?></td>
                    </tr>
                <?php } } else { ?>
                    <tr><td colspan="3" class="empty-state">No logs recorded yet.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</body>
</html>
