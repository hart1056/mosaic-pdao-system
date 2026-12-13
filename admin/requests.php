<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] != 1 && $currentUser['role_id'] != 2) { header("Location: ../index.php"); exit(); }

// Fetch all requests (Gamit ang tamang column names)
$sql = "SELECT r.*, m.full_name FROM Requests r JOIN Members m ON r.member_id = m.user_id ORDER BY r.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Officer Inbox - MOSAIC</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f6f9; margin: 0; color: #333;}
        
        /* TOP BLUE BAR */
        .top-bar { background-color: #003366; color: white; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-family: 'Oswald', sans-serif; font-size: 24px; margin: 0; text-transform: uppercase; letter-spacing: 1px;}
        .top-actions { display: flex; gap: 15px; align-items: center; }
        .top-actions .icon { font-size: 20px; color: white; text-decoration: none; }
        .btn-logout { background-color: #c62828; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 13px;}

        .container { max-width: 1100px; margin: 40px auto; padding: 0 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #003366; text-decoration: none; font-weight: bold; font-size: 14px; }
        .back-link:hover { text-decoration: underline; }
        
        .page-title { font-family: 'Oswald', sans-serif; font-size: 28px; color: #003366; margin-bottom: 20px; border-left: 5px solid #003366; padding-left: 15px;}
        
        /* FILTER BOX */
        .filter-box { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        .filter-box label { font-weight: bold; font-size: 14px; color: #333; }
        .filter-box select { padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        .btn-filter { background-color: #003366; color: white; padding: 9px 20px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; transition: 0.2s;}
        .btn-filter:hover { background-color: #002244; }
        .btn-clear { color: #c62828; text-decoration: none; font-size: 14px; font-weight: bold; }

        /* TABLE STYLES */
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05);}
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background-color: #f8f9fa; color: #003366; text-transform: uppercase; font-size: 12px; font-weight: bold; letter-spacing: 0.5px;}
        tr:hover { background-color: #f8fbff; }
        
        /* STATUS BADGES */
        .badge { padding: 5px 10px; border-radius: 4px; font-size: 11px; font-weight: bold; text-transform: uppercase; }
        .badge-pending { background-color: #fff3cd; color: #856404; }
        .badge-urgent { background-color: #ffe5b4; color: #d35400; }
        .badge-cancelled { background-color: #f8d7da; color: #721c24; }
        .badge-released { background-color: #f8d7da; color: #721c24; }
        .badge-declined { background-color: #f8d7da; color: #721c24; }
        
        .btn-view { background-color: #003366; color: white; padding: 6px 12px; text-decoration: none; border-radius: 4px; font-size: 12px; font-weight: bold; transition: 0.2s; }
        .btn-view:hover { background-color: #002244; }

    </style>
</head>
<body>
    <!-- TOP BLUE NAVIGATION -->
    <div class="top-bar">
        <h1>Officer Inbox</h1>
        <div class="top-actions">
            <a href="../notifications.php" class="icon"><i class="fa-solid fa-bell"></i></a>
            <a href="../core/handleForms.php?logout=1" class="btn-logout">Logout</a>
        </div>
    </div>

    <div class="container">
        <a href="officer_dashboard.php" class="back-link">&larr; BACK TO DASHBOARD</a>
        
        <h2 class="page-title">All Assistance Requests</h2>

        <!-- FILTERS -->
        <div class="filter-box">
            <label>Filter by:</label>
            <select><option>All Statuses</option></select>
            <select><option>All Urgencies</option></select>
            <select><option>All Categories</option></select>
            <button class="btn-filter">Apply Filter</button>
            <a href="#" class="btn-clear">Clear Filters</a>
        </div>

        <!-- REQUESTS TABLE -->
        <table>
            <thead>
                <tr>
                    <th>Reference No.</th>
                    <th>Member Name</th>
                    <th>Category</th>
                    <th>Urgency</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($requests) > 0) {
                    foreach($requests as $row) { 
                        // Logic para sa badge class
                        $statusClass = 'badge-pending';
                        if(strtoupper($row['status']) == 'CANCELLED') $statusClass = 'badge-cancelled';
                        if(strtoupper($row['status']) == 'RELEASED') $statusClass = 'badge-released';
                        if(strtoupper($row['status']) == 'DECLINED') $statusClass = 'badge-declined';
                ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($row['reference_number'] ?? 'REQ-0000'); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['category']); ?></td>
                        <td>
                            <?php if(strtoupper($row['urgency']) == 'URGENT') { ?>
                                <span class="badge badge-urgent">URGENT</span>
                            <?php } else { echo htmlspecialchars($row['urgency']); } ?>
                        </td>
                        <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                        <td><a href="view-request.php?id=<?php echo $row['id']; ?>" class="btn-view">VIEW</a></td>
                    </tr>
                <?php } } else { ?>
                    <tr><td colspan="6" style="text-align:center; padding: 30px; color: #777;">No requests found.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</body>
</html>
