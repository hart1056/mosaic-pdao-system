<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

$message = '';

// Handle Password Reset
if (isset($_POST['resetPasswordBtn'])) {
    $user_id = $_POST['user_id'];
    $temp_password = 'TEMP-' . rand(1000, 9999);
    $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);

    $sql = "UPDATE Users SET password = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hashed_password, $user_id]);

    $user_sql = "SELECT full_name, username FROM Users WHERE id = ?";
    $user_stmt = $pdo->prepare($user_sql);
    $user_stmt->execute([$user_id]);
    $user = $user_stmt->fetch();

    logAction($pdo, $_SESSION['user_id'], "Reset password for user: " . $user['username']);

    $message = "Password for <strong>" . htmlspecialchars($user['username']) . "</strong> has been reset to: <strong style='font-size: 20px; color: #d9534f;'>" . $temp_password . "</strong>. Please relay this to the member.";
}

// Fetch all active users
$sql = "SELECT u.*, r.name as role_name FROM Users u JOIN Roles r ON u.role_id = r.id WHERE u.account_status = 'Active' ORDER BY u.full_name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; }
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 4px solid #ad1457; }
        .navbar h2 { margin: 0; font-size: 20px; text-transform: uppercase; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 2px; font-size: 14px; font-weight: bold; }
        .container { max-width: 900px; margin: 30px auto; padding: 15px; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #0056b3; text-decoration: none; font-size: 14px; font-weight: bold; text-transform: uppercase; }
        .message-box { background-color: #dff0d8; color: #3c763d; padding: 20px; border: 1px solid #d6e9c6; margin-bottom: 20px; text-align: center; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; background: white; border: 1px solid #ccc; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background-color: #e9ecef; color: #333; text-transform: uppercase; font-size: 12px; }
        .btn-reset { background-color: #d9534f; color: white; padding: 6px 12px; border: none; border-radius: 2px; cursor: pointer; font-size: 12px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>Reset Passwords</h2>
        <a href="../core/handleForms.php?logout=1">Logout</a>
    </div>

    <div class="container">
        <a href="index.php" class="back-link">&larr; Back to Dashboard</a>
        <h2 style="color: #333; font-size: 22px; border-left: 4px solid #ad1457; padding-left: 10px;">Officer-Mediated Password Reset</h2>

        <?php if ($message) { echo "<div class='message-box'>$message</div>"; } ?>

        <table>
            <thead>
                <tr><th>Full Name</th><th>Username</th><th>Role</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $row) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                    <td><?php echo htmlspecialchars($row['role_name']); ?></td>
                    <td>
                        <form action="reset-password.php" method="POST" style="margin:0;" onsubmit="return confirm('Reset password for <?php echo htmlspecialchars($row['username']); ?>?');">
                            <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="resetPasswordBtn" class="btn-reset">Reset Password</button>
                        </form>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</body>
</html>
