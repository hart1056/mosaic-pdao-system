<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

// Handle Search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
if ($search) {
    $sql = "SELECT m.*, u.username, u.account_status, a.name as association_name 
            FROM Members m 
            JOIN Users u ON m.user_id = u.id 
            LEFT JOIN Associations a ON m.association_id = a.id
            WHERE m.full_name LIKE ? OR m.pwd_id_number LIKE ?
            ORDER BY m.full_name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$search%", "%$search%"]);
    $members = $stmt->fetchAll();
} else {
    $members = getAllMembers($pdo);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Member Registry - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; color: #333; }
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 4px solid #ad1457; }
        .navbar h2 { margin: 0; font-size: 20px; text-transform: uppercase; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 2px; font-size: 14px; font-weight: bold; }
        .container { padding: 30px; max-width: 1100px; margin: auto; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #0056b3; text-decoration: none; font-size: 14px; font-weight: bold; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; background-color: white; margin-bottom: 30px; border: 1px solid #ccc; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background-color: #e9ecef; color: #333; text-transform: uppercase; font-size: 12px; }
        .search-box { margin-bottom: 20px; display: flex; gap: 10px; }
        .search-box input { padding: 10px; border: 1px solid #aaa; border-radius: 2px; font-size: 14px; flex: 1; }
        .search-box button { background-color: #0056b3; color: white; padding: 10px 20px; border: none; border-radius: 2px; font-weight: bold; cursor: pointer; }
        .btn-edit { background-color: #f0ad4e; color: white; padding: 5px 10px; text-decoration: none; border-radius: 2px; font-size: 12px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>Member Registry</h2>
        <a href="../core/handleForms.php?logout=1">Logout</a>
    </div>

    <div class="container">
        <a href="index.php" class="back-link">&larr; Back to Dashboard</a>
        
        <form action="members.php" method="GET" class="search-box">
            <input type="text" name="search" placeholder="Search by Name or PWD ID..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit">Search</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>PWD ID</th>
                    <th>Barangay</th>
                    <th>Username</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($members as $row) { ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['pwd_id_number']); ?></td>
                    <td><?php echo htmlspecialchars($row['association_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                    <td><?php echo htmlspecialchars($row['account_status']); ?></td>
                    <td><a href="edit-member.php?id=<?php echo $row['id']; ?>" class="btn-edit">Edit</a></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</body>
</html>
