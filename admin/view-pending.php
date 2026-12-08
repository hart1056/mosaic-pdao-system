<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

$user_id = isset($_GET['id']) ? $_GET['id'] : null;
if (!$user_id) { header("Location: index.php"); exit(); }

// Kunin lahat ng details ng user at member
$sql = "SELECT u.*, r.name as role_name, m.pwd_id_number, m.contact_info, m.address, a.name as association_name 
        FROM Users u 
        JOIN Roles r ON u.role_id = r.id 
        LEFT JOIN Members m ON u.id = m.user_id
        LEFT JOIN Associations a ON m.association_id = a.id
        WHERE u.id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) { header("Location: index.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Pending User - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; }
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 4px solid #ad1457; }
        .navbar h2 { margin: 0; font-size: 20px; font-weight: normal; text-transform: uppercase; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 2px; font-size: 14px; font-weight: bold; }
        .container { max-width: 700px; margin: 30px auto; padding: 15px; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #0056b3; text-decoration: none; font-size: 14px; font-weight: bold; text-transform: uppercase; }
        .card { background: white; padding: 30px; border: 1px solid #ccc; border-top: 5px solid #0056b3; }
        h2 { color: #333; margin-top: 0; font-size: 22px; }
        .details p { font-size: 15px; color: #444; margin: 10px 0; border-bottom: 1px dashed #eee; padding-bottom: 10px; }
        .details strong { display: inline-block; width: 150px; color: #0056b3; }
        
        /* Button Container */
        .action-buttons { display: flex; gap: 10px; margin-top: 20px; }
        .action-buttons form { flex: 1; margin: 0; }
        
        /* Uniform Button Styles */
        .btn { width: 100%; padding: 15px 20px; border: none; border-radius: 2px; cursor: pointer; font-size: 14px; font-weight: bold; text-transform: uppercase; color: white; }
        .btn-approve { background-color: #155724; }
        .btn-reject { background-color: #721c24; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>Pending User Details</h2>
        <a href="../core/handleForms.php?logout=1">Logout</a>
    </div>

    <div class="container">
        <a href="index.php" class="back-link">&larr; Back to Dashboard</a>

        <div class="card">
            <h2>Application Details</h2>
            <div class="details">
                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($user['full_name']); ?></p>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                <p><strong>Role:</strong> <?php echo htmlspecialchars($user['role_name']); ?></p>
                <p><strong>PWD ID Number:</strong> <?php echo htmlspecialchars($user['pwd_id_number'] ?? 'N/A'); ?></p>
                <p><strong>Barangay:</strong> <?php echo htmlspecialchars($user['association_name'] ?? 'N/A'); ?></p>
                <p><strong>Contact Info:</strong> <?php echo htmlspecialchars($user['contact_info'] ?? 'N/A'); ?></p>
                <p><strong>Address:</strong> <?php echo htmlspecialchars($user['address'] ?? 'N/A'); ?></p>
                <p><strong>Date Registered:</strong> <?php echo date('F j, Y, g:i a', strtotime($user['created_at'])); ?></p>
            </div>

            <div class="action-buttons">
                <form action="../core/handleForms.php" method="POST">
                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                    <button type="submit" name="approveBtn" class="btn btn-approve">Approve Account</button>
                </form>

                <form action="../core/handleForms.php" method="POST">
                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                    <button type="submit" name="rejectBtn" class="btn btn-reject">Reject Account</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
