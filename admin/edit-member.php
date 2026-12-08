<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

$member_id = isset($_GET['id']) ? $_GET['id'] : null;
if (!$member_id) { header("Location: members.php"); exit(); }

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Member - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; }
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 4px solid #ad1457; }
        .navbar h2 { margin: 0; font-size: 20px; text-transform: uppercase; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 2px; font-size: 14px; font-weight: bold; }
        .container { max-width: 600px; margin: 30px auto; padding: 15px; }
        .card { background: white; padding: 30px; border: 1px solid #ccc; border-top: 5px solid #0056b3; }
        h2 { color: #333; margin-top: 0; }
        label { display: block; margin-top: 15px; margin-bottom: 5px; font-weight: bold; color: #333; font-size: 14px;}
        input, select { width: 100%; padding: 10px; border: 1px solid #aaa; border-radius: 2px; font-size: 14px; box-sizing: border-box; }
        button { background-color: #0056b3; color: white; padding: 12px 20px; border: none; border-radius: 2px; font-weight: bold; cursor: pointer; margin-top: 20px; width: 100%; text-transform: uppercase;}
    </style>
</head>
<body>
    <div class="navbar">
        <h2>Edit Member Record</h2>
        <a href="../core/handleForms.php?logout=1">Logout</a>
    </div>

    <div class="container">
        <div class="card">
            <h2>Update Details</h2>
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

                <button type="submit" name="updateMemberBtn">Save Changes</button>
            </form>
            <br>
            <a href="members.php" style="display:block; text-align:center; color:#0056b3; font-size:14px; font-weight:bold;">Cancel</a>
        </div>
    </div>
</body>
</html>
