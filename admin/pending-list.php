<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] != 1 && $currentUser['role_id'] != 2) { header("Location: ../index.php"); exit(); }

$pendingUsers = getPendingUsers($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registration Requests - MOSAIC</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f6f9; margin: 0; color: #333;}
        .top-bar { background-color: #003366; color: white; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-family: 'Oswald', sans-serif; font-size: 24px; margin: 0; text-transform: uppercase; letter-spacing: 1px;}
        .top-actions { display: flex; gap: 15px; align-items: center; }
        .top-actions .icon { font-size: 20px; color: white; text-decoration: none; }
        .btn-logout { background-color: #c62828; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 13px;}
        
        .container { max-width: 1000px; margin: 40px auto; padding: 0 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #003366; text-decoration: none; font-weight: bold; font-size: 14px; }
        h2 { font-family: 'Oswald', sans-serif; font-size: 28px; color: #003366; margin-bottom: 20px; border-left: 5px solid #003366; padding-left: 15px; text-transform: uppercase;}
        
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05);}
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background-color: #f8f9fa; color: #003366; text-transform: uppercase; font-size: 12px; font-weight: bold; letter-spacing: 0.5px;}
        tr:hover { background-color: #f8fbff; }
        .btn-view { background-color: #003366; color: white; padding: 6px 12px; text-decoration: none; border-radius: 4px; font-size: 12px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="top-bar">
        <h1>Registration Requests</h1>
        <div class="top-actions">
            <a href="../notifications.php" class="icon"><i class="fa-solid fa-bell"></i></a>
            <a href="../core/handleForms.php?logout=1" class="btn-logout">Logout</a>
        </div>
    </div>
    <div class="container">
        <a href="officer_dashboard.php" class="back-link">&larr; BACK TO DASHBOARD</a>
        <h2>Pending Registrations</h2>
        <table>
            <thead>
                <tr><th>Full Name</th><th>Username</th><th>PWD ID</th><th>Barangay</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php if (count($pendingUsers) > 0) {
                    foreach ($pendingUsers as $row) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo htmlspecialchars($row['pwd_id_number'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($row['association_name'] ?? 'N/A'); ?></td>
                        <td><a href="view-pending.php?id=<?php echo $row['id']; ?>" class="btn-view">View Details</a></td>
                    </tr>
                <?php } } else { ?>
                    <tr><td colspan="5" style="text-align:center; padding: 30px; color: #777;">No pending registrations.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</body>
</html>
