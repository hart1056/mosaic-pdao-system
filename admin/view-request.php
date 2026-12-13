
<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$currentUser = getUserByID($pdo, $_SESSION['user_id']);

if (!$currentUser || $currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) {
    header("Location: ../index.php");
    exit();
}

// Role-specific theme
$isAdmin = ($currentUser['role_id'] == 1);

$themeClass = $isAdmin ? 'admin-theme' : 'officer-theme';
$dashboardLink = $isAdmin ? 'index.php' : 'officer_dashboard.php';

// Get request ID
$request_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$request_id) {
    header("Location: requests.php");
    exit();
}

// Fetch request details
$sql = "SELECT r.*, u.full_name AS member_name
        FROM Requests r
        JOIN Users u ON r.member_id = u.id
        WHERE r.id = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$request_id]);
$request = $stmt->fetch();

if (!$request) {
    header("Location: requests.php");
    exit();
}

// Notification count
$unread = getUnreadNotificationCount($pdo, $_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Request - MOSAIC</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            background: #f5f6f8;
            margin: 0;
            color: #343a40;
        }

        /* THEME COLORS */
        .admin-theme {
            --main-color: #003366;
            --hover-color: #00264d;
            --nav-color: #17324d;
            --light-color: #edf2f7;
            --border-color: #d6e0eb;
        }

        .officer-theme {
            --main-color: #d97706;
            --hover-color: #b85f05;
            --nav-color: #263746;
            --light-color: #fff5e8;
            --border-color: #f0d6b8;
        }

        /* NAVIGATION */
        .navbar {
            background: var(--nav-color);
            color: white;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            min-height: 65px;
        }

        .navbar h2 {
            margin: 0;
            font-size: 21px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: white;
        }

        .navbar-actions {
            display: flex;
            align-items: center;
        }

        .navbar .logout-link {
            color: white;
            text-decoration: none;
            background: #c62828;
            padding: 9px 17px;
            border-radius: 5px;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }

        .navbar .logout-link:hover {
            background: #a51e1e;
        }

        .notif-link {
            position: relative;
            display: inline-block;
            margin-right: 22px;
            text-decoration: none;
            color: white;
            font-size: 19px;
        }

        .notif-badge {
            position: absolute;
            top: -7px;
            right: -10px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 10px;
            font-weight: bold;
        }

        /* MAIN CONTAINER */
        .container {
            max-width: 850px;
            margin: 38px auto;
            padding: 0 20px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 22px;
            color: var(--main-color);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        /* REQUEST CARD */
        .card {
            background: white;
            padding: 32px;
            border: 1px solid #e5e7eb;
            border-top: 3px solid var(--main-color);
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        }

        .card > h2 {
            color: #263238;
            margin: 0 0 18px;
            font-size: 25px;
            font-weight: 700;
        }

        /* STATUS */
        .status-badge {
            background: var(--light-color);
            color: var(--main-color);
            padding: 7px 12px;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            font-weight: 700;
            display: inline-block;
            margin-bottom: 20px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        /* REQUEST DETAILS */
        .details {
            padding: 10px 0 20px;
        }

        .details p {
            font-size: 15px;
            color: #555;
            margin: 14px 0;
            line-height: 1.7;
        }

        .details strong {
            color: #303942;
        }

        .custom-request {
            color: #b45309;
            font-weight: 600;
        }

        .submitted-date {
            font-size: 13px;
            color: #89919a;
        }

        /* ACTION SECTIONS */
        .action-area {
            margin-top: 20px;
            padding-top: 22px;
            border-top: 1px solid #e9ecef;
        }

        .action-area h3,
        .remarks-box h3 {
            color: #303942;
            font-size: 17px;
            font-weight: 700;
            border-left: 3px solid var(--main-color);
            padding-left: 11px;
            margin: 0 0 17px;
        }

        /* BUTTONS */
        .btn {
            padding: 10px 17px;
            border: none;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            margin-right: 8px;
            margin-bottom: 10px;
            color: white;
            text-transform: uppercase;
            transition: 0.2s;
        }

        .btn-assess,
        .btn-release {
            background: var(--main-color);
        }

        .btn-assess:hover,
        .btn-release:hover {
            background: var(--hover-color);
        }

        .btn-approve {
            background: #198754;
        }

        .btn-approve:hover {
            background: #146c43;
        }

        .btn-decline {
            background: #c62828;
        }

        .btn-decline:hover {
            background: #a51e1e;
        }

        .btn-urgent {
            background: #d99a28;
        }

        .btn-urgent:hover {
            background: #bd821c;
        }

        /* DECLINE BOX */
        #declineBox {
            display: none;
            background: #f8f9fa;
            padding: 20px;
            border: 1px solid #e1e5e9;
            border-radius: 6px;
            margin-top: 15px;
        }

        #declineBox label {
            color: #343a40;
            font-size: 14px;
        }

        #declineBox textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            margin-top: 8px;
            font-family: inherit;
            font-size: 14px;
            resize: vertical;
        }

        #declineBox textarea:focus {
            outline: none;
            border-color: var(--main-color);
        }

        /* URGENCY SECTION */
        .urgency-section {
            margin-top: 20px;
            padding-top: 22px;
            border-top: 1px solid #e9ecef;
        }

        .urgency-section p {
            font-size: 14px;
            color: #555;
            margin-bottom: 15px;
        }

        .urgent-message {
            color: #b45309;
            font-weight: 600;
            font-size: 14px;
        }

        /* REMARKS */
        .remarks-box {
            margin-top: 25px;
            padding-top: 22px;
            border-top: 1px solid #e9ecef;
        }

        .remarks-box textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
            resize: vertical;
            min-height: 100px;
            outline: none;
        }

        .remarks-box textarea:focus {
            border-color: var(--main-color);
            box-shadow: 0 0 0 2px rgba(217, 119, 6, 0.10);
        }

        .btn-save {
            background: var(--main-color);
            color: white;
            padding: 11px 18px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 700;
            font-size: 12px;
            margin-top: 12px;
            text-transform: uppercase;
            transition: 0.2s;
        }

        .btn-save:hover {
            background: var(--hover-color);
        }

        .no-actions {
            color: #737b84;
            font-size: 14px;
            font-weight: 600;
        }

        /* MOBILE */
        @media (max-width: 600px) {
            .navbar {
                padding: 15px 20px;
            }

            .navbar h2 {
                font-size: 18px;
            }

            .container {
                margin: 25px auto;
            }

            .card {
                padding: 21px;
            }

            .card > h2 {
                font-size: 21px;
            }

            .btn {
                margin-right: 4px;
            }
        }
    </style>
</head>

<body class="<?php echo $themeClass; ?>">

    <!-- TOP NAVIGATION -->
    <div class="navbar">

        <h2>Request Details</h2>

        <div class="navbar-actions">

            <a href="../notifications.php" class="notif-link" title="Notifications">
                <i class="fa-solid fa-bell"></i>

                <?php if ($unread > 0) { ?>
                    <span class="notif-badge">
                        <?php echo (int)$unread; ?>
                    </span>
                <?php } ?>
            </a>

            <a href="../core/handleForms.php?logout=1" class="logout-link">
                Logout
            </a>

        </div>
    </div>

    <div class="container">

        <a href="requests.php" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Inbox
        </a>

        <div class="card">

            <h2>
                Request: <?php echo htmlspecialchars($request['reference_number'] ?? 'REQ-0000'); ?>
            </h2>

            <span class="status-badge">
                Status: <?php echo htmlspecialchars($request['status']); ?>
            </span>

            <!-- REQUEST DETAILS -->
            <div class="details">

                <p>
                    <strong>Member Name:</strong>
                    <?php echo htmlspecialchars($request['member_name']); ?>
                </p>

                <p>
                    <strong>Category:</strong>
                    <?php echo htmlspecialchars($request['category']); ?>

                    <?php if ($request['category'] == 'Others') { ?>
                        <span class="custom-request">
                            (Custom Request)
                        </span>
                    <?php } ?>
                </p>

                <p>
                    <strong>Subject:</strong>
                    <?php echo htmlspecialchars($request['subject']); ?>
                </p>

                <p>
                    <strong>Description:</strong>
                    <?php echo htmlspecialchars($request['description']); ?>
                </p>

                <p class="submitted-date">
                    Submitted on:
                    <?php echo date('F j, Y, g:i a', strtotime($request['created_at'])); ?>
                </p>

            </div>

            <!-- REQUEST ACTIONS -->
            <div class="action-area">

                <h3>Update Status</h3>

                <?php if ($request['status'] == 'Submitted') { ?>

                    <form action="../core/handleForms.php" method="POST" style="margin:0;">

                        <input type="hidden" name="request_id" value="<?php echo (int)$request['id']; ?>">

                        <button type="submit" name="updateStatusBtn"
                            value="For Assessment" class="btn btn-assess">
                            Mark for Assessment
                        </button>

                    </form>

                <?php } elseif ($request['status'] == 'For Assessment') { ?>

                    <form action="../core/handleForms.php" method="POST"
                        style="margin:0; display:inline-block;">

                        <input type="hidden" name="request_id" value="<?php echo (int)$request['id']; ?>">

                        <button type="submit" name="updateStatusBtn"
                            value="Approved" class="btn btn-approve">
                            Approve
                        </button>

                    </form>

                    <button type="button"
                        onclick="document.getElementById('declineBox').style.display='block'"
                        class="btn btn-decline">
                        Decline
                    </button>

                    <div id="declineBox">

                        <form action="../core/handleForms.php" method="POST" style="margin:0;">

                            <input type="hidden" name="request_id" value="<?php echo (int)$request['id']; ?>">

                            <label style="font-weight:600;">
                                Reason for Decline:
                            </label>

                            <br>

                            <textarea name="decline_reason" rows="3" required></textarea>

                            <br>

                            <button type="submit" name="updateStatusBtn"
                                value="Declined" class="btn btn-decline"
                                style="margin-top:10px;">
                                Confirm Decline
                            </button>

                        </form>

                    </div>

                <?php } elseif ($request['status'] == 'Approved') { ?>

                    <form action="../core/handleForms.php" method="POST" style="margin:0;">

                        <input type="hidden" name="request_id" value="<?php echo (int)$request['id']; ?>">

                        <button type="submit" name="updateStatusBtn"
                            value="Released" class="btn btn-release">
                            Mark as Released
                        </button>

                    </form>

                <?php } else { ?>

                    <p class="no-actions">
                        No further actions available.
                    </p>

                <?php } ?>

                <!-- URGENCY LEVEL -->
                <div class="urgency-section">

                    <h3>Urgency Level</h3>

                    <p>
                        Current Urgency:
                        <strong>
                            <?php echo htmlspecialchars($request['urgency'] ?? 'Not Urgent'); ?>
                        </strong>
                    </p>

                    <?php if (($request['urgency'] ?? 'Not Urgent') == 'Not Urgent') { ?>

                        <form action="../core/handleForms.php" method="POST" style="margin:0;">

                            <input type="hidden" name="request_id" value="<?php echo (int)$request['id']; ?>">

                            <button type="submit" name="markUrgentBtn" class="btn btn-urgent">
                                Mark as Urgent
                            </button>

                        </form>

                    <?php } else { ?>

                        <span class="urgent-message">
                            This request is marked as URGENT
                        </span>

                    <?php } ?>

                </div>

                <!-- INSTRUCTIONS FOR MEMBER -->
                <div class="remarks-box">

                    <h3>Instructions for Member</h3>

                    <form action="../core/handleForms.php" method="POST">

                        <input type="hidden" name="request_id" value="<?php echo (int)$request['id']; ?>">

                        <textarea name="officer_remarks" rows="3"
                            placeholder="Enter instructions or requirements..."><?php echo htmlspecialchars($request['officer_remarks'] ?? ''); ?></textarea>

                        <button type="submit" name="saveRemarksBtn" class="btn-save">
                            Save Instructions
                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</body>
</html>
