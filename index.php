<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 1 || $currentUser['role_id'] == 2) { header("Location: admin/index.php"); exit(); }

// Check if the user is a President and get their pending users
$pendingMembers = [];
if ($currentUser['role_id'] == 3) {
    // Get the association of the President from the Members table
    $pres_sql = "SELECT association_id FROM Members WHERE user_id = ?";
    $pres_stmt = $pdo->prepare($pres_sql);
    $pres_stmt->execute([$_SESSION['user_id']]);
    $pres_data = $pres_stmt->fetch();
    
    if ($pres_data && $pres_data['association_id']) {
        $pendingMembers = getPendingUsersByAssociation($pdo, $pres_data['association_id']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Home - MOSAIC</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f7f6; margin: 0; }
        .navbar { background-color: #ad1457; color: white; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 24px; }
        .navbar a { color: white; text-decoration: none; background-color: #880e4f; padding: 10px 20px; border-radius: 5px; font-weight: bold; }
        
        .notif-link { position: relative; display: inline-block; margin-right: 15px; text-decoration: none; color: white; font-size: 24px; }
        .notif-badge { position: absolute; top: -5px; right: -10px; background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; font-weight: bold; }

        .container { padding: 40px 20px; text-align: center; max-width: 900px; margin: auto; }
        h1 { font-size: 36px; color: #333; }
        .role { font-size: 20px; color: #1565c0; font-weight: bold; margin-bottom: 40px; }
        
        .action-grid { display: flex; justify-content: center; gap: 20px; flex-wrap: wrap; margin-bottom: 40px; }
        .card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.08); width: 220px; text-decoration: none; color: #333; border-bottom: 4px solid #1565c0; transition: transform 0.2s; }
        .card:hover { transform: translateY(-5px); }
        .card h3 { color: #1565c0; font-size: 20px; margin-top: 0; }
        .card p { color: #666; font-size: 15px; }
        
        /* Table Styles for Pending Members */
        .pending-section { text-align: left; margin-top: 40px; background: white; padding: 20px; border-radius: 8px; border: 1px solid #ddd; }
        .pending-section h3 { border-left: 4px solid #ad1457; padding-left: 10px; color: #333; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background-color: #f8f9fa; text-align: left; }
        .btn-approve { background-color: #155724; color: white; padding: 5px 10px; border: none; border-radius: 2px; cursor: pointer; }
        .btn-reject { background-color: #c62828; color: white; padding: 5px 10px; border: none; border-radius: 2px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>MOSAIC Platform</h2>
        <div style="display: flex; align-items: center;">
            <a href="notifications.php" class="notif-link">
                &#128276;
                <?php 
                    $unread = getUnreadNotificationCount($pdo, $_SESSION['user_id']);
                    if ($unread > 0) { echo "<span class='notif-badge'>$unread</span>"; }
                ?>
            </a>
            <a href="core/handleForms.php?logout=1">Logout</a>
        </div>
    </div>
    <div class="container">
        <h1>Welcome, <?php echo htmlspecialchars($currentUser['full_name']); ?>!</h1>
        <p class="role">Role: <?php echo htmlspecialchars($currentUser['role_name']); ?></p>
        
        <div class="action-grid">
            <a href="submit-request.php" class="card">
                <h3>Submit Request</h3>
                <p>Apply for assistance.</p>
            </a>
            <a href="my-requests.php" class="card">
                <h3>My Requests</h3>
                <p>Track your status.</p>
            </a>
            <a href="announcements.php" class="card">
                <h3>Announcements</h3>
                <p>Read latest news.</p>
            </a>
            <a href="calendar.php" class="card">
                <h3>Calendar</h3>
                <p>View upcoming events.</p>
            </a>
            <!-- FEATURE 4: MY PROFILE CARD -->
            <a href="profile.php" class="card">
                <h3>My Profile</h3>
                <p>View your personal information.</p>
            </a>
            <?php if($currentUser['role_id'] == 3) { ?>
            <a href="discussion.php" class="card">
                <h3>Discussion Board</h3>
                <p>Talk with the officers and other presidents.</p>
            </a>
            <?php } ?>
        </div>

        <?php if($currentUser['role_id'] == 3) { ?>
            <div class="pending-section">
                <h3>Pending Registrations in Your Barangay</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>PWD ID</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($pendingMembers) > 0) {
                            foreach ($pendingMembers as $row) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                <td><?php echo htmlspecialchars($row['pwd_id_number'] ?? 'N/A'); ?></td>
                                <td>
                                    <form action="core/handleForms.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="approveBtn" class="btn-approve">Approve</button>
                                    </form>
                                    <form action="core/handleForms.php" method="POST" style="display:inline;" onsubmit="return confirm('Disapprove and delete this registration?');">
                                        <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="rejectBtn" class="btn-reject">Disapprove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } } else { ?>
                            <tr><td colspan="4" style="text-align: center;">No pending registrations in your barangay.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
</body>
</html>
