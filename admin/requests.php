<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

$sql = "SELECT r.*, u.full_name as member_name FROM Requests r JOIN Users u ON r.member_id = u.id ORDER BY r.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$allRequests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Officer Inbox - MOSAIC</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f7f6; margin: 0; }
        .navbar { background-color: #1565c0; color: white; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 24px; }
        .navbar a { color: white; text-decoration: none; background-color: #c62828; padding: 10px 20px; border-radius: 5px; font-weight: bold; }
        .container { max-width: 1000px; margin: 40px auto; padding: 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #1565c0; text-decoration: none; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; background: white; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border-radius: 10px; overflow: hidden; }
        th, td { padding: 15px 20px; text-align: left; border-bottom: 1px solid #eee; font-size: 16px; }
        th { background-color: #e3f2fd; color: #0d47a1; font-weight: bold; }
        .status-badge { background: #fff3e0; color: #e65100; padding: 5px 10px; border-radius: 15px; font-weight: bold; font-size: 14px; }
        .btn-view { background-color: #1565c0; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 14px; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>MOSAIC: Officer Inbox</h2>
        <a href="../core/handleForms.php?logout=1">Logout</a>
    </div>

    <div class="container">
        <a href="index.php" class="back-link">&larr; Back to Dashboard</a>
        <h2 style="color: #1565c0;">All Assistance Requests</h2>

        <table>
            <thead>
                <tr><th>Reference No.</th><th>Member Name</th><th>Category</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($allRequests as $row) { ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($row['reference_number']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['member_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['category']); ?></td>
                    <td><span class="status-badge"><?php echo htmlspecialchars($row['status']); ?></span></td>
                    <td><a href="view-request.php?id=<?php echo $row['id']; ?>" class="btn-view">View Details</a></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</body>
</html>
