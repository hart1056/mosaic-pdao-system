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
        body { font-family: Arial, sans-serif; background-color: #f8f9fa; margin: 0; }
        
        /* Blue Navbar */
        .navbar { background-color: #0d6efd; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 20px; font-weight: normal; }
        .navbar a { color: white; text-decoration: none; background-color: #dc3545; padding: 8px 15px; border-radius: 3px; font-size: 14px; }
        
        .container { padding: 30px; max-width: 1000px; margin: auto; }
        
        /* Action Buttons */
        .action-bar { margin-bottom: 30px; display: flex; gap: 15px; }
        
        /* Light Pink Button */
        .btn-pink { background-color: #f8d7da; color: #842029; padding: 12px 20px; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 16px; border: 1px solid #f5c2c7; }
        .btn-pink:hover { background-color: #f1aeb5; }
        
        /* Standard Blue Button */
        .btn-blue { background-color: #0d6efd; color: white; padding: 12px 20px; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 16px; }
        .btn-blue:hover { background-color: #0b5ed7; }
        
        /* Simple Table */
        table { width: 100%; border-collapse: collapse; background-color: white; margin-bottom: 30px; border: 1px solid #dee2e6; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-size: 15px; }
        th { background-color: #e9ecef; color: #333; font-weight: bold; }
        
        /* Forms */
        .form-box { background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 4px; margin-bottom: 30px; }
        .form-box h3 { margin-top: 0; font-size: 18px; color: #333; }
        .form-box input { padding: 8px 10px; border: 1px solid #ccc; border-radius: 3px; font-size: 14px; margin-right: 10px; }
        .form-box button { background-color: #0d6efd; color: white; padding: 8px 15px; border: none; border-radius: 3px; font-weight: bold; cursor: pointer; font-size: 14px; }
        
        /* Status Colors */
        .status-active { color: #198754; font-weight: bold; }
        .status-suspended { color: #dc3545; font-weight: bold; }
        
        h3 { color: #333; font-size: 20px; margin-bottom: 15px; }
        .btn-approve { background-color: #198754; color: white; padding: 6px 12px; border: none; border-radius: 3px; cursor: pointer; font-size: 13px; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>MOSAIC: PDAO Dashboard</h2>
        <a href="../core/handleForms.php?logout=1">Logout</a>
    </div>

    <div class="container">
        <!-- ACTION BUTTONS -->
        <div class="action-bar">
            <a href="announcements.php" class="btn-pink">Manage Announcements</a>
            <a href="requests.php" class="btn-blue">View All Requests Inbox</a>
        </div>

        <!-- CREATE ASSISTANT FORM -->
        <div class="form-box">
            <h3>Create PDAO Assistant Account</h3>
            <?php if(isset($_GET['success']) && $_GET['success'] == 'assistant_created') { echo "<p style='color: green; font-size: 14px;'>Assistant account created successfully!</p>"; } ?>
            <form action="../core/handleForms.php" method="POST" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <input type="text" name="full_name" placeholder="Full Name" required style="flex: 1;">
                <input type="text" name="username" placeholder="Username" required style="flex: 1;">
                <input type="password" name="password" placeholder="Password" required style="flex: 1;">
                <button type="submit" name="createAssistantBtn">Create Account</button>
            </form>
        </div>

        <!-- PENDING REGISTRATIONS -->
        <h3 style="color: #dc3545;">Pending Registrations</h3>
        <table>
            <thead><tr><th>Full Name</th><th>Username</th><th>Role</th><th>Action</th></tr></thead>
            <tbody>
                <?php if (count($pendingUsers) > 0) {
                    foreach ($pendingUsers as $row) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo htmlspecialchars($row['role_name']); ?></td>
                        <td>
                            <form action="../core/handleForms.php" method="POST" style="margin:0;">
                                <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                <button type="submit" name="approveBtn" class="btn-approve">Approve</button>
                            </form>
                        </td>
                    </tr>
                <?php } } else { ?>
                    <tr><td colspan="4" style="text-align: center; color: #777;">No pending registrations.</td></tr>
                <?php } ?>
            </tbody>
        </table>

        <!-- ACTIVE USERS -->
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
