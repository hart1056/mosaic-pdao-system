<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

// Handle Filters
$where_clauses = [];
$params = [];

if (!empty($_GET['filter_status'])) {
    $where_clauses[] = "r.status = ?";
    $params[] = $_GET['filter_status'];
}
if (!empty($_GET['filter_urgency'])) {
    $where_clauses[] = "r.urgency = ?";
    $params[] = $_GET['filter_urgency'];
}
if (!empty($_GET['filter_category'])) {
    $where_clauses[] = "r.category = ?";
    $params[] = $_GET['filter_category'];
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

$sql = "SELECT r.*, u.full_name as member_name FROM Requests r JOIN Users u ON r.member_id = u.id $where_sql ORDER BY r.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allRequests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Officer Inbox - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; }
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 4px solid #ad1457; }
        .navbar h2 { margin: 0; font-size: 20px; text-transform: uppercase; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 2px; font-size: 14px; font-weight: bold; }
        
        .notif-link { position: relative; display: inline-block; margin-right: 15px; text-decoration: none; color: white; font-size: 20px; }
        .notif-badge { position: absolute; top: -5px; right: -10px; background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; font-weight: bold; }

        .container { max-width: 1100px; margin: 30px auto; padding: 15px; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #0056b3; text-decoration: none; font-size: 14px; font-weight: bold; text-transform: uppercase; }
        
        /* Filter Styles */
        .filter-box { background: white; padding: 15px; border: 1px solid #ccc; margin-bottom: 20px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .filter-box select { padding: 8px; border: 1px solid #aaa; border-radius: 2px; font-size: 14px; }
        .filter-box button { background-color: #0056b3; color: white; padding: 8px 15px; border: none; border-radius: 2px; font-weight: bold; cursor: pointer; }
        .filter-box a { color: #d9534f; text-decoration: none; font-size: 14px; font-weight: bold; margin-left: 10px; }

        table { width: 100%; border-collapse: collapse; background: white; border: 1px solid #ccc; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background-color: #e9ecef; color: #333; text-transform: uppercase; font-size: 12px; }
        .status-badge { background: #f8d7da; color: #842029; padding: 4px 8px; border: 1px solid #f5c2c7; border-radius: 2px; font-weight: bold; font-size: 12px; text-transform: uppercase; }
        .urgent-badge { background: #f0ad4e; color: white; padding: 4px 8px; border-radius: 2px; font-weight: bold; font-size: 12px; text-transform: uppercase; }
        .btn-view { background-color: #0056b3; color: white; padding: 6px 12px; text-decoration: none; border-radius: 2px; font-weight: bold; font-size: 12px; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>Officer Inbox</h2>
        <div style="display: flex; align-items: center;">
            <a href="../notifications.php" class="notif-link">
                &#128276;
                <?php 
                    $unread = getUnreadNotificationCount($pdo, $_SESSION['user_id']);
                    if ($unread > 0) { echo "<span class='notif-badge'>$unread</span>"; }
                ?>
            </a>
            <a href="../core/handleForms.php?logout=1">Logout</a>
        </div>
    </div>

    <div class="container">
        <a href="index.php" class="back-link">&larr; Back to Dashboard</a>
        <h2 style="color: #333; font-size: 22px; border-left: 4px solid #ad1457; padding-left: 10px;">All Assistance Requests</h2>

        <!-- FILTER FORM -->
        <form method="GET" action="requests.php" class="filter-box">
            <label><strong>Filter by:</strong></label>
            <select name="filter_status">
                <option value="">All Statuses</option>
                <option value="Submitted" <?php echo (isset($_GET['filter_status']) && $_GET['filter_status'] == 'Submitted') ? 'selected' : ''; ?>>Submitted</option>
                <option value="For Assessment" <?php echo (isset($_GET['filter_status']) && $_GET['filter_status'] == 'For Assessment') ? 'selected' : ''; ?>>For Assessment</option>
                <option value="Approved" <?php echo (isset($_GET['filter_status']) && $_GET['filter_status'] == 'Approved') ? 'selected' : ''; ?>>Approved</option>
                <option value="Declined" <?php echo (isset($_GET['filter_status']) && $_GET['filter_status'] == 'Declined') ? 'selected' : ''; ?>>Declined</option>
                <option value="Released" <?php echo (isset($_GET['filter_status']) && $_GET['filter_status'] == 'Released') ? 'selected' : ''; ?>>Released</option>
            </select>

            <select name="filter_urgency">
                <option value="">All Urgencies</option>
                <option value="Urgent" <?php echo (isset($_GET['filter_urgency']) && $_GET['filter_urgency'] == 'Urgent') ? 'selected' : ''; ?>>Urgent</option>
                <option value="Not Urgent" <?php echo (isset($_GET['filter_urgency']) && $_GET['filter_urgency'] == 'Not Urgent') ? 'selected' : ''; ?>>Not Urgent</option>
            </select>

            <select name="filter_category">
                <option value="">All Categories</option>
                <option value="Financial" <?php echo (isset($_GET['filter_category']) && $_GET['filter_category'] == 'Financial') ? 'selected' : ''; ?>>Financial</option>
                <option value="Medical" <?php echo (isset($_GET['filter_category']) && $_GET['filter_category'] == 'Medical') ? 'selected' : ''; ?>>Medical</option>
                <option value="Educational" <?php echo (isset($_GET['filter_category']) && $_GET['filter_category'] == 'Educational') ? 'selected' : ''; ?>>Educational</option>
                <option value="Transportation" <?php echo (isset($_GET['filter_category']) && $_GET['filter_category'] == 'Transportation') ? 'selected' : ''; ?>>Transportation</option>
            </select>

            <button type="submit">Apply Filter</button>
            <a href="requests.php">Clear Filters</a>
        </form>

        <table>
            <thead>
                <tr><th>Reference No.</th><th>Member Name</th><th>Category</th><th>Urgency</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php if (count($allRequests) > 0) {
                    foreach ($allRequests as $row) { ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($row['reference_number']); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['member_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['category']); ?></td>
                        <td>
                            <?php if ($row['urgency'] == 'Urgent') { ?>
                                <span class="urgent-badge">URGENT</span>
                            <?php } else { ?>
                                Normal
                            <?php } ?>
                        </td>
                        <td><span class="status-badge"><?php echo htmlspecialchars($row['status']); ?></span></td>
                        <td><a href="view-request.php?id=<?php echo $row['id']; ?>" class="btn-view">View</a></td>
                    </tr>
                <?php } } else { ?>
                    <tr><td colspan="6" style="text-align: center; padding: 20px;">No requests found.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</body>
</html>
