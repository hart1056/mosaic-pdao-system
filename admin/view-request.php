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
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f7f6; margin: 0; }
        .navbar { background-color: #1565c0; color: white; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 24px; }
        .navbar a { color: white; text-decoration: none; background-color: #c62828; padding: 10px 20px; border-radius: 5px; font-weight: bold; }
        .container { max-width: 800px; margin: 40px auto; padding: 20px; }
        .card { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h2 { color: #1565c0; margin-top: 0; }
        .details p { font-size: 18px; color: #444; margin: 10px 0; line-height: 1.5; }
        .status-badge { background: #fff3e0; color: #e65100; padding: 8px 15px; border-radius: 20px; font-weight: bold; display: inline-block; margin-bottom: 20px; font-size: 16px;}
        
        .action-area { margin-top: 30px; padding-top: 20px; border-top: 2px solid #eee; }
        .action-area h3 { color: #333; }
        .btn { padding: 12px 20px; border: none; border-radius: 5px; font-size: 16px; font-weight: bold; cursor: pointer; margin-right: 10px; margin-bottom: 10px; color: white; }
        .btn-assess { background-color: #f57c00; }
        .btn-approve { background-color: #2e7d32; }
        .btn-decline { background-color: #c62828; }
        .btn-release { background-color: #1565c0; }
        
        .remarks-box { margin-top: 30px; padding-top: 20px; border-top: 2px dashed #ccc; }
        .remarks-box textarea { width: 100%; padding: 15px; border: 2px solid #b0bec5; border-radius: 8px; font-size: 16px; font-family: inherit; box-sizing: border-box; }
        .btn-save { background-color: #1565c0; color: white; padding: 12px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 16px; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>Request Details</h2>
        <a href="../core/handleForms.php?logout=1">Logout</a>
    </div>

    <div class="container">
        <a href="requests.php" style="color: #1565c0; text-decoration: none; font-weight: bold;">&larr; Back to Inbox</a>
        <br><br>

        <div class="card">
            <h2>Request: <?php echo htmlspecialchars($request['reference_number']); ?></h2>
            <span class="status-badge">Current Status: <?php echo htmlspecialchars($request['status']); ?></span>
            
            <div class="details">
                <p><strong>Member Name:</strong> <?php echo htmlspecialchars($request['member_name']); ?></p>
                <p><strong>Category:</strong> <?php echo htmlspecialchars($request['category']); ?></p>
                <p><strong>Subject:</strong> <?php echo htmlspecialchars($request['subject']); ?></p>
                <p><strong>Description:</strong> <?php echo htmlspecialchars($request['description']); ?></p>
                <p style="font-size: 14px; color: #888;">Submitted on: <?php echo date('F j, Y, g:i a', strtotime($request['created_at'])); ?></p>
            </div>

            <div class="action-area">
                <h3>Update Status</h3>
                <form action="../core/handleForms.php" method="POST">
                    <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                    <?php if ($request['status'] == 'Submitted') { ?>
                        <button type="submit" name="updateStatusBtn" value="For Assessment" class="btn btn-assess">Mark for Assessment</button>
                    <?php } elseif ($request['status'] == 'For Assessment') { ?>
                        <button type="submit" name="updateStatusBtn" value="Approved" class="btn btn-approve">Approve Request</button>
                        <button type="submit" name="updateStatusBtn" value="Declined" class="btn btn-decline">Decline Request</button>
                    <?php } elseif ($request['status'] == 'Approved') { ?>
                        <button type="submit" name="updateStatusBtn" value="Released" class="btn btn-release">Mark as Released</button>
                    <?php } else { ?>
                        <p>No further actions available. This request is <?php echo $request['status']; ?>.</p>
                    <?php } ?>
                </form>

                <div class="remarks-box">
                    <h3 style="color: #1565c0;">Instructions for the Member</h3>
                    <form action="../core/handleForms.php" method="POST">
                        <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                        <textarea name="officer_remarks" rows="4" placeholder="Enter instructions or requirements..."><?php echo htmlspecialchars($request['officer_remarks'] ?? ''); ?></textarea>
                        <button type="submit" name="saveRemarksBtn" class="btn-save">Save Instructions</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
