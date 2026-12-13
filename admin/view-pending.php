<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

$user_id = isset($_GET['id']) ? $_GET['id'] : null;
if (!$user_id) { header("Location: officer_dashboard.php"); exit(); }

$sql = "SELECT u.*, r.name as role_name, m.pwd_id_number, m.contact_info, m.address, a.name as association_name 
        FROM Users u JOIN Roles r ON u.role_id = r.id 
        LEFT JOIN Members m ON u.id = m.user_id LEFT JOIN Associations a ON m.association_id = a.id
        WHERE u.id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) { header("Location: officer_dashboard.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Details - MOSAIC</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f6f9; margin: 0; color: #333;}
        .top-bar { background-color: #003366; color: white; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-family: 'Oswald', sans-serif; font-size: 24px; margin: 0; text-transform: uppercase; letter-spacing: 1px;}
        .top-actions { display: flex; gap: 15px; align-items: center; }
        .top-actions .icon { font-size: 20px; color: white; text-decoration: none; }
        .btn-logout { background-color: #c62828; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 13px;}
        
        .container { max-width: 700px; margin: 40px auto; padding: 0 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #003366; text-decoration: none; font-weight: bold; font-size: 14px; }
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-top: 5px solid #003366; }
        h2 { font-family: 'Oswald', sans-serif; font-size: 24px; color: #003366; margin-top: 0; margin-bottom: 20px; text-transform: uppercase;}
        
        .details p { font-size: 15px; color: #444; margin: 10px 0; border-bottom: 1px dashed #eee; padding-bottom: 10px; }
        .details strong { display: inline-block; width: 150px; color: #003366; }
        
        .action-buttons { display: flex; gap: 10px; margin-top: 20px; }
        .action-buttons form { flex: 1; margin: 0; }
        .btn { width: 100%; padding: 15px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: bold; text-transform: uppercase; color: white; }
        .btn-approve { background-color: #155724; }
        .btn-reject { background-color: #721c24; }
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
        <div class="card">
            <h2>Pending User Details</h2>
            <div class="details">
                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($user['full_name']); ?></p>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                <p><strong>Role:</strong> <?php echo htmlspecialchars($user['role_name']); ?></p>
                <p><strong>PWD ID:</strong> <?php echo htmlspecialchars($user['pwd_id_number'] ?? 'N/A'); ?></p>
                <p><strong>Barangay:</strong> <?php echo htmlspecialchars($user['association_name'] ?? 'N/A'); ?></p>
                <p><strong>Contact:</strong> <?php echo htmlspecialchars($user['contact_info'] ?? 'N/A'); ?></p>
                <p><strong>Address:</strong> <?php echo htmlspecialchars($user['address'] ?? 'N/A'); ?></p>
                <p><strong>Date Registered:</strong> <?php echo date('F j, Y, g:i a', strtotime($user['created_at'])); ?></p>
            </div>
            <div class="action-buttons">
                <form action="../core/handleForms.php" method="POST">
                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                    <button type="submit" name="approveBtn" class="btn btn-approve">Approve</button>
                </form>
                <form action="../core/handleForms.php" method="POST">
                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                    <button type="submit" name="rejectBtn" class="btn btn-reject">Reject</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
