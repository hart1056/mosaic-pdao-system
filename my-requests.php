<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 1 || $currentUser['role_id'] == 2) { header("Location: admin/index.php"); exit(); }

// Fetch requests that are for this user OR filed by this user for a member
$sql = "SELECT r.*, mu.full_name AS member_name, su.full_name AS submitter_name
        FROM Requests r
        LEFT JOIN Users mu ON mu.id = r.member_id
        LEFT JOIN Users su ON su.id = r.submitted_by_user_id
        WHERE r.member_id = ? OR r.submitted_by_user_id = ?
        ORDER BY r.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$myRequests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Requests - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; color: #333; }
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 20px; font-weight: normal; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 3px; font-size: 14px; }
        
        .notif-link { position: relative; display: inline-block; margin-right: 15px; text-decoration: none; color: white; font-size: 24px; }
        .notif-badge { position: absolute; top: -5px; right: -10px; background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; font-weight: bold; }

        .container { max-width: 800px; margin: 30px auto; padding: 15px; }
        h2 { color: #333; font-size: 24px; margin-bottom: 20px; }
        .success-msg { background-color: #dff0d8; color: #3c763d; padding: 15px; border: 1px solid #d6e9c6; margin-bottom: 20px; text-align: center; }
        .request-card { background: #ffffff; border: 1px solid #ddd; border-radius: 4px; padding: 20px; margin-bottom: 20px; }
        .request-header { border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 15px; }
        .ref-num { color: #0056b3; font-weight: bold; font-size: 16px; }
        .request-header h3 { margin: 5px 0 0 0; font-size: 18px; color: #222; }
        .status-badge { background: #f8d7da; color: #842029; padding: 5px 10px; border-radius: 3px; font-size: 14px; font-weight: bold; display: inline-block; float: right; }
        .details p { font-size: 15px; color: #555; margin: 5px 0; }
        .officer-remarks { background-color: #fffff0; border: 1px solid #ffeb3b; padding: 15px; margin-top: 15px; font-size: 15px; }
        .decline-reason { background-color: #ffebee; border: 1px solid #c62828; padding: 15px; margin-top: 15px; font-size: 15px; }
        .timeline-container { margin-top: 20px; padding-top: 15px; border-top: 1px solid #eee; }
        .timeline-title { font-weight: bold; margin-bottom: 10px; font-size: 15px; color: #333; }
        .timeline { list-style: none; padding: 0; margin: 0; border-left: 2px solid #ccc; margin-left: 10px; }
        .timeline li { position: relative; padding-left: 20px; margin-bottom: 15px; font-size: 15px; }
        .timeline li::before { content: ''; position: absolute; left: -6px; top: 4px; width: 10px; height: 10px; border-radius: 50%; background-color: #0056b3; }
        .timeline li span.date { font-size: 12px; color: #777; display: block; margin-top: 2px; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #0056b3; text-decoration: none; font-size: 14px; }
        .btn-cancel { background-color: #d9534f; color: white; padding: 8px 15px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 13px; }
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
        <a href="index.php" class="back-link">&larr; Back to Dashboard</a>
        <h2>My Submitted Requests</h2>

        <?php if(isset($_GET['success']) && $_GET['success'] == 'request_submitted') { ?>
            <div class="success-msg">Your request has been submitted successfully!</div>
        <?php } ?>

        <?php if (count($myRequests) > 0) {
            foreach ($myRequests as $row) { 
                $history_sql = "SELECT * FROM Request_Status_History WHERE request_id = ? ORDER BY created_at ASC";
                $history_stmt = $pdo->prepare($history_sql);
                $history_stmt->execute([$row['id']]);
                $history = $history_stmt->fetchAll();
            ?>
            <div class="request-card">
                <div class="request-header">
                    <span class="status-badge"><?php echo htmlspecialchars($row['status']); ?></span>
                    <span class="ref-num"><?php echo htmlspecialchars($row['reference_number']); ?></span>
                    <h3><?php echo htmlspecialchars($row['subject']); ?></h3>
                </div>
                
                <div class="details">
                    <?php if ($row['member_id'] != $_SESSION['user_id']) { ?>
                        <p><strong>Filed for:</strong> <?php echo htmlspecialchars($row['member_name'] ?? 'Unknown'); ?></p>
                    <?php } elseif (!empty($row['submitted_by_user_id']) && $row['submitted_by_user_id'] != $_SESSION['user_id']) { ?>
                        <p><strong>Filed by:</strong> <?php echo htmlspecialchars($row['submitter_name'] ?? 'Unknown'); ?></p>
                    <?php } ?>
                    <p><strong>Category:</strong> <?php echo htmlspecialchars($row['category']); ?></p>
                    <p><strong>Description:</strong> <?php echo htmlspecialchars($row['description']); ?></p>
                    <p style="font-size: 13px; color: #888; margin-top: 10px;">Submitted on: <?php echo date('F j, Y, g:i a', strtotime($row['created_at'])); ?></p>
                </div>

                <?php if (!empty($row['officer_remarks'])) { ?>
                    <div class="officer-remarks">
                        <strong style="color: #d9534f;">Instructions from Officer:</strong><br>
                        <?php echo nl2br(htmlspecialchars($row['officer_remarks'])); ?>
                    </div>
                <?php } ?>

                <?php if ($row['status'] == 'Declined' && !empty($row['decline_reason'])) { ?>
                    <div class="decline-reason">
                        <strong style="color: #c62828;">Reason for Decline:</strong><br>
                        <span style="color: #c62828;"><?php echo nl2br(htmlspecialchars($row['decline_reason'])); ?></span>
                    </div>
                <?php } ?>

                <div class="timeline-container">
                    <div class="timeline-title">Request Progress Timeline</div>
                    <ul class="timeline">
                        <?php foreach ($history as $log) { ?>
                            <li>
                                <strong><?php echo htmlspecialchars($log['status']); ?></strong>
                                <span class="date"><?php echo date('F j, Y, g:i a', strtotime($log['created_at'])); ?></span>
                            </li>
                        <?php } ?>
                    </ul>
                </div>

                <!-- CANCEL REQUEST BUTTON -->
                <?php if ($row['status'] == 'Submitted' && $row['member_id'] == $_SESSION['user_id']) { ?>
                    <div style="margin-top: 20px; text-align: right;">
                        <form action="core/handleForms.php" method="POST" onsubmit="return confirm('Are you sure you want to cancel this request?');">
                            <input type="hidden" name="request_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="cancelRequestBtn" class="btn-cancel">Cancel Request</button>
                        </form>
                    </div>
                <?php } ?>
            </div>
        <?php } } else { ?>
            <p style="text-align: center; color: #666;">You have not submitted any requests yet.</p>
        <?php } ?>
    </div>
</body>
</html>
