<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
if ($currentUser['role_id'] == 3 || $currentUser['role_id'] == 4) { header("Location: ../index.php"); exit(); }

$request_id = isset($_GET['id']) ? $_GET['id'] : null;
if (!$request_id) { header("Location: requests.php"); exit(); }

$sql = "SELECT r.*, u.full_name as member_name FROM Requests r JOIN Users u ON r.member_id = u.id WHERE r.id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$request_id]);
$request = $stmt->fetch();
if (!$request) { header("Location: requests.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Request - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; }
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 4px solid #ad1457; }
        .navbar h2 { margin: 0; font-size: 20px; font-weight: normal; text-transform: uppercase; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 2px; font-size: 14px; font-weight: bold; }
        
        .notif-link { position: relative; display: inline-block; margin-right: 15px; text-decoration: none; color: white; font-size: 20px; }
        .notif-badge { position: absolute; top: -5px; right: -10px; background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; font-weight: bold; }

        .container { max-width: 800px; margin: 30px auto; padding: 15px; }
        .card { background: white; padding: 30px; border: 1px solid #ccc; border-top: 5px solid #0056b3; }
        h2 { color: #333; margin-top: 0; font-size: 24px; }
        .details p { font-size: 15px; color: #444; margin: 10px 0; line-height: 1.5; }
        
        .status-badge { background: #f8d7da; color: #842029; padding: 6px 12px; border: 1px solid #f5c2c7; border-radius: 2px; font-weight: bold; display: inline-block; margin-bottom: 20px; font-size: 14px; text-transform: uppercase;}
        
        .action-area { margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; }
        .action-area h3 { color: #333; font-size: 16px; text-transform: uppercase; border-left: 3px solid #ad1457; padding-left: 10px; }
        .btn { padding: 10px 15px; border: none; border-radius: 2px; font-size: 14px; font-weight: bold; cursor: pointer; margin-right: 10px; margin-bottom: 10px; color: white; text-transform: uppercase; }
        .btn-assess { background-color: #0056b3; }
        .btn-approve { background-color: #155724; }
        .btn-decline { background-color: #721c24; }
        .btn-release { background-color: #0056b3; }
        .btn-urgent { background-color: #f0ad4e; }
        
        .remarks-box { margin-top: 30px; padding-top: 20px; border-top: 1px dashed #ccc; }
        .remarks-box textarea { width: 100%; padding: 12px; border: 1px solid #aaa; border-radius: 2px; font-size: 15px; font-family: inherit; box-sizing: border-box; }
        .btn-save { background-color: #0056b3; color: white; padding: 10px 15px; border: none; border-radius: 2px; cursor: pointer; font-weight: bold; font-size: 14px; margin-top: 10px; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>Request Details</h2>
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
        <a href="requests.php" style="color: #0056b3; text-decoration: none; font-size: 14px; font-weight: bold; text-transform: uppercase;">&larr; Back to Inbox</a>
        <br><br>

        <div class="card">
            <h2>Request: <?php echo htmlspecialchars($request['reference_number']); ?></h2>
            <span class="status-badge">Status: <?php echo htmlspecialchars($request['status']); ?></span>
            
            <div class="details">
                <p><strong>Member Name:</strong> <?php echo htmlspecialchars($request['member_name']); ?></p>                <p><strong>Category:</strong> <?php echo htmlspecialchars($request['category']); ?> 
                    <?php if ($request['category'] == 'Others') { ?>
                        <span style="color: #d9534f; font-weight: bold;">(Custom Request)</span>
                    <?php } ?>
                </p>
                <p><strong>Subject:</strong> <?php echo htmlspecialchars($request['subject']); ?></p>
                <p><strong>Description:</strong> <?php echo htmlspecialchars($request['description']); ?></p>
                <p style="font-size: 13px; color: #888;">Submitted on: <?php echo date('F j, Y, g:i a', strtotime($request['created_at'])); ?></p>
            </div>

            <div class="action-area">
                <h3>Update Status</h3>
                
                <?php if ($request['status'] == 'Submitted') { ?>
                    <form action="../core/handleForms.php" method="POST" style="margin:0;">
                        <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                        <button type="submit" name="updateStatusBtn" value="For Assessment" class="btn btn-assess">Mark for Assessment</button>
                    </form>
                
                <?php } elseif ($request['status'] == 'For Assessment') { ?>
                    <form action="../core/handleForms.php" method="POST" style="margin:0; display:inline-block;">
                        <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                        <button type="submit" name="updateStatusBtn" value="Approved" class="btn btn-approve">Approve</button>
                    </form>

                    <button type="button" onclick="document.getElementById('declineBox').style.display='block'" class="btn btn-decline">Decline</button>

                    <div id="declineBox" style="display:none; background: #f8d7da; padding: 20px; border: 1px solid #f5c6cb; margin-top: 15px;">
                        <form action="../core/handleForms.php" method="POST" style="margin:0;">
                            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                            <label style="font-weight:bold; color: #721c24; font-size: 14px;">Reason for Decline:</label><br>
                            <textarea name="decline_reason" rows="3" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 2px; margin-top: 8px; font-family: inherit; box-sizing: border-box;"></textarea>
                            <br>
                            <button type="submit" name="updateStatusBtn" value="Declined" class="btn btn-decline" style="margin-top: 10px;">Confirm Decline</button>
                        </form>
                    </div>

                <?php } elseif ($request['status'] == 'Approved') { ?>
                    <form action="../core/handleForms.php" method="POST" style="margin:0;">
                        <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                        <button type="submit" name="updateStatusBtn" value="Released" class="btn btn-release">Mark as Released</button>
                    </form>
                <?php } else { ?>
                    <p style="color: #666; font-weight: bold;">No further actions available.</p>
                <?php } ?>

                <!-- MARK AS URGENT SECTION -->
                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                    <h3 style="color: #333; font-size: 16px; text-transform: uppercase; border-left: 3px solid #ad1457; padding-left: 10px;">Urgency Level</h3>
                    <p style="font-size: 15px; color: #555;">Current Urgency: <strong><?php echo htmlspecialchars($request['urgency'] ?? 'Not Urgent'); ?></strong></p>
                    
                    <?php if (($request['urgency'] ?? 'Not Urgent') == 'Not Urgent') { ?>
                        <form action="../core/handleForms.php" method="POST" style="margin:0;">
                            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                            <button type="submit" name="markUrgentBtn" class="btn btn-urgent">Mark as Urgent</button>
                        </form>
                    <?php } else { ?>
                        <span style="color: #d9534f; font-weight: bold; font-size: 16px;">This request is marked as URGENT</span>
                    <?php } ?>
                </div>

                <div class="remarks-box">
                    <h3 style="color: #333; font-size: 16px;">Instructions for Member</h3>
                    <form action="../core/handleForms.php" method="POST">
                        <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                        <textarea name="officer_remarks" rows="3" placeholder="Enter instructions or requirements..."><?php echo htmlspecialchars($request['officer_remarks'] ?? ''); ?></textarea>
                        <button type="submit" name="saveRemarksBtn" class="btn-save">Save Instructions</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
