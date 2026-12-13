<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

$message = '';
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
    $message = "Password for <strong>" . htmlspecialchars($user['username']) . "</strong> has been reset to: <strong style='font-size: 20px; color: #c62828;'>" . $temp_password . "</strong>.";
}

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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f6f9; margin: 0; color: #333;}
        .top-bar { background-color: #003366; color: white; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-family: 'Oswald', sans-serif; font-size: 24px; margin: 0; text-transform: uppercase; letter-spacing: 1px;}
        .top-actions { display: flex; gap: 15px; align-items: center; }
        .top-actions .icon { font-size: 20px; color: white; text-decoration: none; }
        .btn-logout { background-color: #c62828; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 13px;}
        
        .container { max-width: 900px; margin: 40px auto; padding: 0 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #003366; text-decoration: none; font-weight: bold; font-size: 14px; }
        h2 { font-family: 'Oswald', sans-serif; font-size: 28px; color: #003366; margin-bottom: 20px; border-left: 5px solid #003366; padding-left: 15px; text-transform: uppercase;}
        
        .message-box { background-color: #dff0d8; color: #3c763d; padding: 20px; border: 1px solid #d6e9c6; margin-bottom: 20px; text-align: center; font-size: 16px; border-radius: 4px;}
        
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05);}
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background-color: #f8f9fa; color: #003366; text-transform: uppercase; font-size: 12px; font-weight: bold; letter-spacing: 0.5px;}
        tr:hover { background-color: #f8fbff; }
        .btn-reset { background-color: #c62828; color: white; padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="top-bar">
        <h1>Reset Passwords</h1>
        <div class="top-actions">
            <a href="../notifications.php" class="icon"><i class="fa-solid fa-bell"></i></a>
            <a href="../core/handleForms.php?logout=1" class="btn-logout">Logout</a>
        </div>
    </div>
    <div class="container">
        <a href="officer_dashboard.php" class="back-link">&larr; BACK TO DASHBOARD</a>
        <h2>Officer-Mediated Password Reset</h2>
        <?php if ($message) { echo "<div class='message-box'>$message</div>"; } ?>
        <table>
            <thead><tr><th>Full Name</th><th>Username</th><th>Role</th><th>Action</th></tr></thead>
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
