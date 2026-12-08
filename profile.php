<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 1 || $currentUser['role_id'] == 2) { header("Location: admin/index.php"); exit(); }

// Fetch full member profile
$sql = "SELECT m.*, u.username, u.account_status, a.name as association_name 
        FROM Members m 
        JOIN Users u ON m.user_id = u.id 
        LEFT JOIN Associations a ON m.association_id = a.id
        WHERE m.user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$profile = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; }
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 20px; font-weight: normal; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 3px; font-size: 14px; }
        .container { max-width: 700px; margin: 30px auto; padding: 15px; }
        .card { background: white; padding: 30px; border: 1px solid #ddd; border-radius: 4px; }
        h2 { color: #0056b3; margin-top: 0; }
        .details p { font-size: 15px; color: #444; margin: 10px 0; border-bottom: 1px dashed #eee; padding-bottom: 10px; }
        .details strong { display: inline-block; width: 180px; color: #0056b3; }
        .notice { background-color: #fffff0; border: 1px solid #ffeb3b; padding: 15px; margin-top: 20px; font-size: 14px; color: #666; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #0056b3; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>MOSAIC Platform</h2>
        <a href="core/handleForms.php?logout=1">Logout</a>
    </div>

    <div class="container">
        <a href="index.php" class="back-link">&larr; Back to Dashboard</a>
        <div class="card">
            <h2>My Profile</h2>
            <div class="details">
                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($profile['full_name']); ?></p>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($profile['username']); ?></p>
                <p><strong>PWD ID Number:</strong> <?php echo htmlspecialchars($profile['pwd_id_number']); ?></p>
                <p><strong>Barangay:</strong> <?php echo htmlspecialchars($profile['association_name'] ?? 'N/A'); ?></p>
                <p><strong>Contact Info:</strong> <?php echo htmlspecialchars($profile['contact_info'] ?? 'N/A'); ?></p>
                <p><strong>Address:</strong> <?php echo htmlspecialchars($profile['address'] ?? 'N/A'); ?></p>
                <p><strong>Account Status:</strong> <?php echo htmlspecialchars($profile['account_status']); ?></p>
            </div>
            <div class="notice">
                <strong>Note:</strong> Official records (Full Name, PWD ID Number, Barangay) cannot be edited here. Please contact a PDAO Officer or your Association President to request changes.
            </div>
        </div>
    </div>
</body>
</html>
