<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

// Fetch Logs
$sql = "SELECT a.*, u.full_name FROM Audit_Logs a JOIN Users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Audit Logs - MOSAIC</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f6f9; margin: 0; color: #333;}
        .top-bar { background-color: #003366; color: white; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-family: 'Oswald', sans-serif; font-size: 24px; margin: 0; text-transform: uppercase; letter-spacing: 1px;}
        .top-actions { display: flex; gap: 15px; align-items: center; }
        .top-actions .icon { font-size: 20px; color: white; text-decoration: none; }
        .btn-logout { background-color: #c62828; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 13px;}
        .container { max-width: 1100px; margin: 40px auto; padding: 0 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #003366; text-decoration: none; font-weight: bold; font-size: 14px; }
        h2 { font-family: 'Oswald', sans-serif; font-size: 28px; color: #003366; margin-bottom: 20px; border-left: 5px solid #003366; padding-left: 15px; text-transform: uppercase;}
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05);}
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background-color: #f8f9fa; color: #003366; text-transform: uppercase; font-size: 12px; font-weight: bold; letter-spacing: 0.5px;}
        tr:hover { background-color: #f8fbff; }
    </style>
</head>
<body>
    <div class="top-bar">
        <h1>Audit Trail</h1>
        <div class="top-actions">
            <a href="../notifications.php" class="icon"><i class="fa-solid fa-bell"></i></a>
            <a href="../core/handleForms.php?logout=1" class="btn-logout">Logout</a>
        </div>
    </div>
    <div class="container">
        <a href="officer_dashboard.php" class="back-link">&larr; BACK TO DASHBOARD</a>
        <h2>System Audit Logs</h2>
        <table>
            <thead>
                <tr><th>Date & Time</th><th>User</th><th>Action Performed</th></tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $row) { ?>
                <tr>
                    <td><?php echo date('M j, Y, g:i a', strtotime($row['created_at'])); ?></td>
                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['action']); ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</body>
</html>
