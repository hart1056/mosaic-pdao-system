
<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$currentUser = getUserByID($pdo, $_SESSION['user_id']);

if (!$currentUser || ($currentUser['role_id'] != 1 && $currentUser['role_id'] != 2)) {
    header("Location: ../index.php");
    exit();
}

// Role-specific theme and dashboard link
$isAdmin = ($currentUser['role_id'] == 1);

$themeClass = $isAdmin ? 'admin-theme' : 'officer-theme';
$dashboardLink = $isAdmin ? 'index.php' : 'officer_dashboard.php';

// Filter options
$statuses = [
    'Submitted',
    'For Assessment',
    'Approved',
    'Released',
    'Declined',
    'Cancelled'
];

$urgencies = [
    'Urgent',
    'Not Urgent'
];

$categories = [
    'Financial',
    'Transportation',
    'Educational',
    'Medical',
    'Others'
];

// Read selected filters
$selectedStatus = $_GET['status'] ?? '';
$selectedUrgency = $_GET['urgency'] ?? '';
$selectedCategory = $_GET['category'] ?? '';

// Validate filter values
if (!in_array($selectedStatus, $statuses, true)) {
    $selectedStatus = '';
}

if (!in_array($selectedUrgency, $urgencies, true)) {
    $selectedUrgency = '';
}

if (!in_array($selectedCategory, $categories, true)) {
    $selectedCategory = '';
}

// Fetch requests with selected filters
$sql = "SELECT r.*, m.full_name
        FROM Requests r
        JOIN Members m ON r.member_id = m.user_id";

$conditions = [];
$params = [];

if ($selectedStatus !== '') {
    $conditions[] = "r.status = ?";
    $params[] = $selectedStatus;
}

if ($selectedUrgency !== '') {
    $conditions[] = "r.urgency = ?";
    $params[] = $selectedUrgency;
}

if ($selectedCategory !== '') {
    $conditions[] = "r.category = ?";
    $params[] = $selectedCategory;
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY r.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Requests - MOSAIC</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&display=swap');

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            background: #f5f6f8;
            margin: 0;
            color: #333;
        }

        /* ADMIN THEME */
        .admin-theme {
            --main-color: #003366;
            --hover-color: #00264d;
            --light-color: #edf2f7;
            --border-color: #dce3eb;
        }

        /* OFFICER THEME */
        .officer-theme {
            --main-color: #d97706;
            --hover-color: #b85f05;
            --light-color: #fff7ed;
            --border-color: #ead8c3;
        }

        /* TOP NAVIGATION */
        .top-bar {
            background: #ffffff;
            color: #222;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e5e7eb;
        }

        .top-bar h1 {
            font-family: 'Oswald', sans-serif;
            font-size: 23px;
            font-weight: 600;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #263445;
            border-left: 4px solid var(--main-color);
            padding-left: 13px;
        }

        .top-actions {
            display: flex;
            gap: 18px;
            align-items: center;
        }

        .top-actions .icon {
            font-size: 19px;
            color: #555;
            text-decoration: none;
            transition: color 0.2s;
        }

        .top-actions .icon:hover {
            color: var(--main-color);
        }

        /* LOGOUT */
        .btn-logout {
            background: #f3f4f6;
            color: #555;
            padding: 9px 16px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            font-size: 13px;
            transition: 0.2s;
        }

        .btn-logout:hover {
            background: #e5e7eb;
            color: #222;
        }

        /* MAIN CONTAINER */
        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }

        /* BACK LINK */
        .back-link {
            display: inline-block;
            margin-bottom: 25px;
            color: #526171;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: color 0.2s;
        }

        .back-link:hover {
            color: var(--main-color);
        }

        /* PAGE TITLE */
        .page-title {
            font-family: 'Oswald', sans-serif;
            font-size: 27px;
            font-weight: 600;
            color: #263445;
            margin-bottom: 22px;
            border-left: 4px solid var(--main-color);
            padding-left: 14px;
        }

        /* FILTER FORM */
        .filter-box {
            background: #ffffff;
            padding: 20px;
            border: 1px solid #e8eaed;
            border-radius: 7px;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.025);
        }

        .filter-box label {
            font-weight: 600;
            font-size: 14px;
            color: #444;
        }

        .filter-box select {
            padding: 10px 12px;
            border: 1px solid #d5d9df;
            border-radius: 5px;
            font-size: 13px;
            background: #fff;
            color: #333;
            min-width: 140px;
            cursor: pointer;
        }

        .filter-box select:focus {
            outline: none;
            border-color: var(--main-color);
        }

        /* APPLY FILTER */
        .btn-filter {
            background: var(--main-color);
            color: #fff;
            padding: 10px 18px;
            border: none;
            border-radius: 5px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-filter:hover {
            background: var(--hover-color);
        }

        /* CLEAR FILTERS */
        .btn-clear {
            color: #777;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .btn-clear:hover {
            color: #c0392b;
        }

        /* REQUESTS TABLE */
        .table-wrapper {
            overflow-x: auto;
            background: #ffffff;
            border: 1px solid #e8eaed;
            border-radius: 7px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.025);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
        }

        th,
        td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #edf0f2;
            font-size: 14px;
        }

        th {
            background: #f8f9fb;
            color: #596575;
            text-transform: uppercase;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        td {
            color: #444;
        }

        td strong {
            color: #263445;
        }

        tbody tr {
            transition: background 0.15s;
        }

        tbody tr:hover {
            background: #fafbfc;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        /* STATUS BADGES */
        .badge {
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge-urgent {
            background: #fff0d5;
            color: #b85f05;
        }

        .badge-cancelled,
        .badge-released,
        .badge-declined {
            background: #f8dfe1;
            color: #842029;
        }

        .badge-approved {
            background: #dcefe5;
            color: #146c43;
        }

        /* VIEW BUTTON */
        .btn-view {
            background: var(--main-color);
            color: #fff;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            transition: background 0.2s;
        }

        .btn-view:hover {
            background: var(--hover-color);
        }

        /* EMPTY TABLE MESSAGE */
        .empty-message {
            text-align: center;
            padding: 35px;
            color: #777;
            font-size: 14px;
        }

        /* RESPONSIVE */
        @media (max-width: 700px) {
            .top-bar {
                padding: 15px 20px;
            }

            .container {
                margin: 25px auto;
            }

            .filter-box {
                align-items: stretch;
                flex-direction: column;
            }

            .filter-box select,
            .btn-filter {
                width: 100%;
            }

            th,
            td {
                padding: 12px 10px;
            }

            .page-title {
                font-size: 24px;
            }
        }
    </style>
</head>

<body class="<?php echo $themeClass; ?>">

    <div class="top-bar">
        <h1><?php echo $isAdmin ? 'Admin Track Requests' : 'Officer Inbox'; ?></h1>

        <div class="top-actions">
            <a href="../notifications.php" class="icon" title="Notifications">
                <i class="fa-solid fa-bell"></i>
            </a>

            <a href="../core/handleForms.php?logout=1" class="btn-logout">
                Logout
            </a>
        </div>
    </div>

    <div class="container">

        <a href="<?php echo htmlspecialchars($dashboardLink); ?>" class="back-link">
            &larr; BACK TO DASHBOARD
        </a>

        <h2 class="page-title">All Assistance Requests</h2>

        <!-- FILTERS -->
        <form method="GET" action="requests.php" class="filter-box">

            <label for="status">Filter by:</label>

            <select name="status" id="status">
                <option value="">All Statuses</option>

                <?php foreach ($statuses as $status) { ?>
                    <option value="<?php echo htmlspecialchars($status); ?>"
                        <?php echo ($selectedStatus === $status) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($status); ?>
                    </option>
                <?php } ?>
            </select>

            <select name="urgency" id="urgency">
                <option value="">All Urgencies</option>

                <?php foreach ($urgencies as $urgency) { ?>
                    <option value="<?php echo htmlspecialchars($urgency); ?>"
                        <?php echo ($selectedUrgency === $urgency) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($urgency); ?>
                    </option>
                <?php } ?>
            </select>

            <select name="category" id="category">
                <option value="">All Categories</option>

                <?php foreach ($categories as $category) { ?>
                    <option value="<?php echo htmlspecialchars($category); ?>"
                        <?php echo ($selectedCategory === $category) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category); ?>
                    </option>
                <?php } ?>
            </select>

            <button type="submit" class="btn-filter">Apply Filter</button>

            <a href="requests.php" class="btn-clear">Clear Filters</a>

        </form>

        <!-- REQUESTS TABLE -->
        <div class="table-wrapper">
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

                    <?php if (count($requests) > 0) { ?>

                        <?php foreach ($requests as $row) {

                            $statusClass = 'badge-pending';

                            switch (strtolower($row['status'])) {
                                case 'cancelled':
                                    $statusClass = 'badge-cancelled';
                                    break;
                                case 'released':
                                    $statusClass = 'badge-released';
                                    break;
                                case 'declined':
                                    $statusClass = 'badge-declined';
                                    break;
                                case 'approved':
                                    $statusClass = 'badge-approved';
                                    break;
                            }
                        ?>

                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['reference_number'] ?? 'REQ-0000'); ?></strong>
                                </td>

                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>

                                <td><?php echo htmlspecialchars($row['category']); ?></td>

                                <td>
                                    <?php if (strtoupper($row['urgency']) === 'URGENT') { ?>
                                        <span class="badge badge-urgent">URGENT</span>
                                    <?php } else { ?>
                                        <?php echo htmlspecialchars($row['urgency']); ?>
                                    <?php } ?>
                                </td>

                                <td>
                                    <span class="badge <?php echo $statusClass; ?>">
                                        <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>

                                <td>
                                    <a href="view-request.php?id=<?php echo (int)$row['id']; ?>" class="btn-view">
                                        VIEW
                                    </a>
                                </td>
                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="6" class="empty-message">
                                No requests found matching your selected filters.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>
            </table>
        </div>

    </div>

</body>
</html>
