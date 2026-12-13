<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

$member_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($member_id <= 0) { header("Location: members.php"); exit(); }

// Handle Form Submit
if (isset($_POST['updateMemberBtn'])) {
    $full_name = trim($_POST['full_name']);
    $pwd_id = trim($_POST['pwd_id_number']);
    $assoc_id = $_POST['association_id'];

    $sql = "UPDATE Members SET full_name = ?, pwd_id_number = ?, association_id = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$full_name, $pwd_id, $assoc_id, $member_id]);
    header("Location: members.php?success=updated");
    exit();
}

$member = getMemberByID($pdo, $member_id);
if (!$member) { header("Location: members.php"); exit(); }

$assoc_sql = "SELECT * FROM Associations ORDER BY name ASC";
$assoc_stmt = $pdo->prepare($assoc_sql);
$assoc_stmt->execute();
$associations = $assoc_stmt->fetchAll();

// Theme per role: Admin (1) = blue, Assistant Officer (2) = orange
if ($currentUser['role_id'] == 2) {
    $themeColor = '#d35400';
    $themeHover = '#e67e22';
    $homeUrl = 'officer_dashboard.php';
} else {
    $themeColor = '#003366';
    $themeHover = '#002244';
    $homeUrl = 'index.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Member - MOSAIC</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f4f4; margin: 0; color: #333; }

        .top-nav { display: flex; justify-content: space-between; align-items: center; height: 80px; box-sizing: border-box; padding: 0 40px; background: white; border-bottom: 1px solid #ddd; }
        .logo-area { display: flex; align-items: center; gap: 10px; }
        .logo-icon { height: 50px; width: auto; }
        .logo-title { font-family: 'Oswald', sans-serif; font-size: 36px; font-weight: 700; color: #111; letter-spacing: 1px; line-height: 1; }
        .logo-subtitle { font-family: 'Oswald', sans-serif; font-size: 11px; color: #333; line-height: 1.2; border-left: 2px solid <?php echo $themeColor; ?>; padding-left: 10px; }
        .nav-links { display: flex; align-items: center; gap: 15px; }
        .nav-links a { text-decoration: none; color: #333; font-weight: bold; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; }
        .nav-links a:hover { color: <?php echo $themeColor; ?>; }
        .separator { border-left: 1px solid #ccc; height: 20px; }
        .nav-links a.notif-link { position: relative; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; font-size: 22px; color: #111; }
        .nav-links a.notif-link:hover { color: #555; }
        .notif-badge { position: absolute; top: 2px; right: 2px; background: #c62828; color: white; border-radius: 50%; padding: 2px 5px; font-size: 10px; font-weight: bold; border: 2px solid white; line-height: 1; }

        .form-container { max-width: 700px; margin: 40px auto; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-top: 4px solid <?php echo $themeColor; ?>; }
        h2 { font-family: 'Oswald', sans-serif; font-size: 28px; color: <?php echo $themeColor; ?>; margin-top: 0; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 1px; }
        .subtitle { color: #666; font-size: 15px; margin-bottom: 30px; line-height: 1.5; }
        label { font-size: 14px; color: #333; font-weight: bold; display: block; margin-bottom: 8px; margin-top: 20px; text-transform: uppercase; letter-spacing: 0.5px; }
        input, select { width: 100%; padding: 15px; margin-bottom: 5px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 15px; font-family: inherit; background: #fff; transition: 0.3s; }
        input:focus, select:focus { border-color: <?php echo $themeColor; ?>; outline: none; box-shadow: 0 0 5px rgba(0,0,0,0.15); }
        .save-btn { width: 100%; padding: 18px; background-color: <?php echo $themeColor; ?>; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold; margin-top: 30px; text-transform: uppercase; letter-spacing: 1px; transition: 0.2s; }
        .save-btn:hover { background-color: <?php echo $themeHover; ?>; }
        .back-link { display: block; text-align: center; margin-top: 25px; color: <?php echo $themeColor; ?>; text-decoration: none; font-weight: bold; font-size: 14px; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="top-nav">
        <div class="logo-area">
            <img src="../logo.jpg" class="logo-icon" alt="MOSAIC Logo" onerror="this.style.display='none'">
            <div class="logo-title">MOSAIC</div>
            <div class="logo-subtitle">Federation of Maasin City Persons<br>with Disability, Inc.</div>
        </div>
        <div class="nav-links">
            <a href="<?php echo $homeUrl; ?>">HOME</a>
            <div class="separator"></div>
            <a href="../notifications.php" class="notif-link" title="Notifications">
                <i class="fa-solid fa-bell"></i>
                <?php $unread = getUnreadNotificationCount($pdo, $_SESSION['user_id']); if ($unread > 0) echo "<span class='notif-badge'>$unread</span>"; ?>
            </a>
        </div>
    </div>

    <div class="form-container">
        <h2>Edit Member Record</h2>
        <p class="subtitle">Update the member's details below.</p>

        <form action="edit-member.php?id=<?php echo $member_id; ?>" method="POST">
            <label>Full Name</label>
            <input type="text" name="full_name" value="<?php echo htmlspecialchars($member['full_name']); ?>" required>

            <label>PWD ID Number</label>
            <input type="text" name="pwd_id_number" value="<?php echo htmlspecialchars($member['pwd_id_number']); ?>" required>

            <label>Barangay Association</label>
            <select name="association_id" required>
                <?php foreach ($associations as $assoc) { ?>
                    <option value="<?php echo $assoc['id']; ?>" <?php echo ($member['association_id'] == $assoc['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($assoc['name']); ?></option>
                <?php } ?>
            </select>

            <button type="submit" name="updateMemberBtn" class="save-btn">Save Changes</button>
        </form>

        <a href="members.php" class="back-link">&larr; Back to Manage Users</a>
    </div>
</body>
</html>
