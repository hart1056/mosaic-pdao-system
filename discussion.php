<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$currentUser = getUserByID($pdo, $_SESSION['user_id']);

// Access control: Deny regular members (role_id 4)
if ($currentUser['role_id'] == 4) {
    header("Location: index.php");
    exit();
}

/**
 * Requests this user is allowed to attach to a discussion post.
 * - PDAO Officer / Assistant Officer: any request
 * - Association President: own requests + requests of members in own barangay
 */
function getAttachableRequests($pdo, $currentUser) {
    $roleId = (int)$currentUser['role_id'];

    if ($roleId === 1 || $roleId === 2) {
        $stmt = $pdo->query("SELECT id, reference_number, category, subject, status
                             FROM Requests ORDER BY created_at DESC LIMIT 100");
        return $stmt->fetchAll();
    }

    if ($roleId === 3) {
        $sql = "SELECT r.id, r.reference_number, r.category, r.subject, r.status
                FROM Requests r
                LEFT JOIN Members m ON m.user_id = r.member_id
                WHERE r.submitted_by_user_id = :uid
                   OR m.association_id = (SELECT association_id FROM Members WHERE user_id = :uid2)
                ORDER BY r.created_at DESC LIMIT 100";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid' => $currentUser['id'], ':uid2' => $currentUser['id']]);
        return $stmt->fetchAll();
    }

    return [];
}

$attachableRequests = getAttachableRequests($pdo, $currentUser);

// Handle New Post submission
if (isset($_POST['createPostBtn'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $author_id = $_SESSION['user_id'];

    $sql = "INSERT INTO Discussion_Posts (author_user_id, title, content)
            VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$author_id, $title, $content]);
    $new_post_id = (int)$pdo->lastInsertId();

    // Optional: attach a request ticket (only if the user is allowed to)
    $attach_id = (int)($_POST['request_id'] ?? 0);
    if ($attach_id > 0) {
        foreach ($attachableRequests as $ar) {
            if ((int)$ar['id'] === $attach_id) {
                $att = $pdo->prepare("INSERT INTO Discussion_Ticket_Attachments (post_id, request_id, attached_by_user_id) VALUES (?, ?, ?)");
                $att->execute([$new_post_id, $attach_id, $author_id]);
                break;
            }
        }
    }

    header("Location: discussion.php?success=posted");
    exit();
}

// Handle Reply submission
if (isset($_POST['replyBtn'])) {
    $post_id = (int)$_POST['post_id'];
    $content = trim($_POST['reply_content']);
    $author_id = $_SESSION['user_id'];

    $sql = "INSERT INTO Discussion_Replies (post_id, author_user_id, content)
            VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$post_id, $author_id, $content]);

    header("Location: discussion.php");
    exit();
}

// Fetch all discussion posts.
// Pinned posts appear first, followed by newest discussions.
$sql = "SELECT p.*, u.full_name, r.name AS role_name
        FROM Discussion_Posts p
        JOIN Users u ON p.author_user_id = u.id
        JOIN Roles r ON u.role_id = r.id
        ORDER BY p.is_pinned DESC, p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$posts = $stmt->fetchAll();

// Attached request tickets per post
$att_stmt = $pdo->prepare("SELECT a.request_id, r.reference_number, r.category, r.subject, r.status
                           FROM Discussion_Ticket_Attachments a
                           JOIN Requests r ON a.request_id = r.id
                           WHERE a.post_id = ?");

$isModerator = in_array((int)$currentUser['role_id'], [1, 2], true);

$dashboardLink = (
    $currentUser['role_id'] == 1 || $currentUser['role_id'] == 2
) ? 'admin/index.php' : (
    $currentUser['role_id'] == 3 ? 'president_dashboard.php' : 'index.php'
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Discussion Board - MOSAIC</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');

        * { box-sizing: border-box; }

        body { font-family: Arial, Helvetica, sans-serif; background: #f5f6f8; margin: 0; color: #333; }

        /* NAVIGATION */
        .top-nav { display: flex; justify-content: space-between; align-items: center; padding: 15px 40px; background: #fff; border-bottom: 1px solid #ddd; }
        .logo-area { display: flex; align-items: center; gap: 10px; }
        .logo-icon { height: 50px; width: auto; }
        .logo-title { font-family: 'Oswald', sans-serif; font-size: 36px; font-weight: 700; color: #111; letter-spacing: 1px; line-height: 1; }
        .logo-subtitle { font-family: 'Oswald', sans-serif; font-size: 11px; color: #333; line-height: 1.2; border-left: 2px solid #003366; padding-left: 10px; }
        .nav-links { display: flex; align-items: center; gap: 15px; }
        .nav-links a { text-decoration: none; color: #333; font-weight: bold; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; }
        .nav-links a:hover { color: #003366; }
        .separator { border-left: 1px solid #ccc; height: 20px; }
        .nav-icon { color: #222; font-size: 23px; text-decoration: none; padding: 5px; }
        .nav-icon:hover { color: #003366; }
        .dropdown-container { position: relative; display: inline-block; }
        .dropdown-content { display: none; position: absolute; right: 0; background: #fff; min-width: 180px; box-shadow: 0 4px 10px rgba(0,0,0,0.10); border: 1px solid #ddd; z-index: 100; border-radius: 4px; }
        .dropdown-content a { color: #333; padding: 12px 16px; text-decoration: none; display: block; font-size: 14px; text-transform: none; letter-spacing: normal; font-weight: normal; }
        .dropdown-content a:hover { background: #f4f6f8; }
        .dropdown-container:hover .dropdown-content { display: block; }

        /* MAIN CONTENT */
        .container { max-width: 900px; margin: 30px auto; padding: 15px; }
        .back-link { display: inline-block; margin-bottom: 18px; color: #003366; text-decoration: none; font-weight: bold; font-size: 14px; }
        .back-link:hover { text-decoration: underline; }
        .page-heading { margin: 0 0 20px; font-size: 23px; color: #222; }
        .section-heading { font-size: 19px; margin: 28px 0 15px; color: #222; }

        /* CREATE DISCUSSION */
        .form-box { background: #fff; padding: 22px; border: 1px solid #ddd; border-radius: 5px; margin-bottom: 28px; }
        .form-box h3 { margin: 0 0 18px; font-size: 18px; color: #333; }
        .form-box input, .form-box textarea, .form-box select { width: 100%; padding: 11px; margin-bottom: 12px; border: 1px solid #ccc; border-radius: 4px; font-family: inherit; font-size: 14px; background: #fff; }
        .form-box input:focus, .form-box textarea:focus, .form-box select:focus, .reply-form input:focus { outline: none; border-color: #003366; }
        .form-box textarea { resize: vertical; }
        .form-box button { background: #003366; color: #fff; padding: 10px 17px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .form-box button:hover { background: #00264d; }
        .attach-label { display: block; font-size: 13px; font-weight: bold; color: #444; margin: 2px 0 6px; }
        .attach-hint { font-size: 12px; color: #888; margin: -6px 0 14px; }
        .success-message { color: #198754; font-size: 14px; margin-bottom: 15px; }

        /* ATTACHED REQUEST TICKET */
        .ticket-card { display: flex; justify-content: space-between; align-items: center; gap: 12px; background: #f4f7fb; border: 1px solid #d5e0ec; border-left: 4px solid #003366; border-radius: 4px; padding: 10px 14px; margin-top: 14px; font-size: 13px; }
        .ticket-label { font-size: 11px; color: #777; text-transform: uppercase; letter-spacing: 0.5px; display: block; margin-bottom: 3px; }
        .ticket-ref { font-weight: bold; color: #003366; }
        .ticket-sub { color: #444; display: block; margin-top: 2px; }
        .ticket-status { background: #e1e8f0; color: #003366; padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; white-space: nowrap; }
        .ticket-link { color: #003366; font-weight: bold; text-decoration: none; font-size: 12px; white-space: nowrap; }
        .ticket-link:hover { text-decoration: underline; }

        /* DISCUSSION POSTS */
        .post-card { background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px; margin-bottom: 18px; }
        .post-card.pinned-post { border-left: 4px solid #003366; }
        .post-header { border-bottom: 1px solid #eee; padding-bottom: 12px; margin-bottom: 14px; }
        .post-title { font-size: 18px; color: #003366; margin: 0 0 7px; display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
        .post-meta { font-size: 12px; color: #777; line-height: 1.5; }
        .post-content { font-size: 14px; line-height: 1.6; white-space: normal; overflow-wrap: anywhere; }
        .pinned-label { display: inline-flex; align-items: center; gap: 5px; background: #eaf0f6; color: #003366; padding: 4px 8px; border-radius: 3px; font-size: 10px; font-weight: bold; letter-spacing: 0.4px; }

        /* POST ACTIONS */
        .post-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 12px; }
        .post-actions form { margin: 0; }
        .pin-btn, .delete-btn { padding: 7px 12px; border: none; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; }
        .pin-btn { background: #eaf0f6; color: #003366; }
        .pin-btn:hover { background: #d9e4ef; }
        .delete-btn { background: #d9534f; color: #fff; }
        .delete-btn:hover { background: #c9302c; }

        /* REPLIES */
        .reply-section { margin-top: 18px; padding-top: 15px; border-top: 1px solid #eee; }
        .reply-heading { font-size: 14px; font-weight: bold; margin: 0 0 12px; color: #444; }
        .reply-card { background: #f8f9fa; padding: 12px 14px; margin-bottom: 10px; font-size: 13px; border: 1px solid #e5e5e5; border-radius: 4px; line-height: 1.5; overflow-wrap: anywhere; }
        .reply-meta { font-size: 11px; color: #777; margin-bottom: 6px; display: block; }
        .reply-form { margin-top: 14px; display: flex; gap: 8px; }
        .reply-form input { flex: 1; min-width: 0; padding: 10px; border: 1px solid #ccc; border-radius: 4px; font-family: inherit; font-size: 13px; }
        .reply-form button { background: #198754; color: #fff; border: none; padding: 10px 16px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .reply-form button:hover { background: #157347; }

        .empty-state { background: #fff; border: 1px solid #ddd; border-radius: 5px; padding: 25px; text-align: center; color: #777; font-size: 14px; }

        /* SMALL SCREENS */
        @media (max-width: 650px) {
            .top-nav { padding: 12px 15px; flex-wrap: wrap; gap: 12px; }
            .logo-icon { height: 38px; }
            .logo-title { font-size: 27px; }
            .logo-subtitle { font-size: 9px; }
            .nav-links { gap: 9px; }
            .nav-links a { font-size: 11px; }
            .container { margin: 15px auto; padding: 12px; }
            .form-box, .post-card { padding: 15px; }
            .reply-form { flex-wrap: wrap; }
            .reply-form button { width: 100%; }
            .ticket-card { flex-wrap: wrap; }
        }
    </style>
</head>

<body>

    <!-- NAVIGATION -->
    <div class="top-nav">

        <div class="logo-area">
            <img src="logo.jpg" class="logo-icon" alt="MOSAIC Logo" onerror="this.style.display='none'">
            <div class="logo-title">MOSAIC</div>
            <div class="logo-subtitle">
                Federation of Maasin City Persons<br>
                with Disability, Inc.
            </div>
        </div>

        <div class="nav-links">

            <a href="<?php echo htmlspecialchars($dashboardLink); ?>">HOME</a>

            <div class="separator"></div>

            <a href="discussion.php" class="nav-icon" title="Discussion Board">
                <i class="fa-regular fa-comments"></i>
            </a>

            <div class="separator"></div>

            <div class="dropdown-container">
                <a style="color:#333; text-decoration:none; font-weight:bold; text-transform:none;">
                    <?php echo htmlspecialchars($currentUser['full_name']); ?> &#9662;
                </a>
                <div class="dropdown-content">
                    <a href="profile.php">My Profile</a>
                    <a href="core/handleForms.php?logout=1">Log Out</a>
                </div>
            </div>

        </div>
    </div>


    <!-- MAIN CONTENT -->
    <div class="container">

        <a href="<?php echo htmlspecialchars($dashboardLink); ?>" class="back-link">&larr; Back to Dashboard</a>

        <h2 class="page-heading">Discussion Board</h2>

        <!-- CREATE NEW DISCUSSION -->
        <div class="form-box">

            <h3>Start a New Discussion</h3>

            <?php if (isset($_GET['success']) && $_GET['success'] == 'posted') { ?>
                <p class="success-message">Discussion posted successfully.</p>
            <?php } ?>

            <form action="discussion.php" method="POST">

                <input type="text" name="title" placeholder="Topic Title" maxlength="150" required>

                <textarea name="content" rows="3" placeholder="What would you like to discuss?" required></textarea>

                <?php if (count($attachableRequests) > 0) { ?>
                    <label class="attach-label" for="request_id">
                        <i class="fa-solid fa-paperclip"></i> Attach Request Ticket (optional)
                    </label>
                    <select name="request_id" id="request_id">
                        <option value="">-- No attachment --</option>
                        <?php foreach ($attachableRequests as $ar) { ?>
                            <option value="<?php echo (int)$ar['id']; ?>">
                                <?php echo htmlspecialchars($ar['reference_number'] . ' | ' . $ar['category'] . ' | ' . $ar['subject'] . ' (' . $ar['status'] . ')'); ?>
                            </option>
                        <?php } ?>
                    </select>
                    <p class="attach-hint">Only the reference number, category, subject, and status are shown in the post.</p>
                <?php } ?>

                <button type="submit" name="createPostBtn">Post to Board</button>

            </form>

        </div>


        <!-- RECENT DISCUSSIONS -->
        <h3 class="section-heading">Recent Discussions</h3>

        <?php if (count($posts) > 0) { ?>

            <?php foreach ($posts as $post) { ?>

                <div class="post-card <?php echo $post['is_pinned'] ? 'pinned-post' : ''; ?>">

                    <div class="post-header">

                        <h3 class="post-title">
                            <?php echo htmlspecialchars($post['title']); ?>

                            <?php if ($post['is_pinned']) { ?>
                                <span class="pinned-label">
                                    <i class="fa-solid fa-thumbtack"></i> PINNED
                                </span>
                            <?php } ?>
                        </h3>

                        <div class="post-meta">
                            Posted by: <?php echo htmlspecialchars($post['full_name']); ?>
                            (<?php echo htmlspecialchars($post['role_name']); ?>)
                            | <?php echo date('M j, Y, g:i a', strtotime($post['created_at'])); ?>
                        </div>

                    </div>


                    <!-- PIN AND DELETE BUTTONS -->
                    <?php if ($isModerator) { ?>

                        <div class="post-actions">

                            <form action="core/handleForms.php" method="POST">
                                <input type="hidden" name="post_id" value="<?php echo (int)$post['id']; ?>">
                                <button type="submit" name="pinDiscussionBtn" class="pin-btn">
                                    <?php echo $post['is_pinned'] ? 'Unpin' : 'Pin'; ?>
                                </button>
                            </form>

                            <form action="core/handleForms.php" method="POST"
                                  onsubmit="return confirm('Are you sure you want to delete this discussion?');">
                                <input type="hidden" name="post_id" value="<?php echo (int)$post['id']; ?>">
                                <button type="submit" name="deletePostBtn" class="delete-btn">Delete</button>
                            </form>

                        </div>

                    <?php } ?>


                    <!-- POST CONTENT -->
                    <div class="post-content">
                        <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                    </div>


                    <!-- ATTACHED REQUEST TICKET -->
                    <?php
                        $att_stmt->execute([$post['id']]);
                        $attachments = $att_stmt->fetchAll();
                        foreach ($attachments as $att) { ?>
                            <div class="ticket-card">
                                <div>
                                    <span class="ticket-label"><i class="fa-solid fa-paperclip"></i> Attached Request Ticket</span>
                                    <span class="ticket-ref"><?php echo htmlspecialchars($att['reference_number']); ?></span>
                                    <span class="ticket-sub">
                                        <?php echo htmlspecialchars($att['category']); ?> &ndash; <?php echo htmlspecialchars($att['subject']); ?>
                                    </span>
                                </div>
                                <div style="display:flex; align-items:center; gap:12px;">
                                    <span class="ticket-status"><?php echo htmlspecialchars($att['status']); ?></span>
                                    <?php if ($isModerator) { ?>
                                        <a class="ticket-link" href="admin/view-request.php?id=<?php echo (int)$att['request_id']; ?>">View</a>
                                    <?php } ?>
                                </div>
                            </div>
                    <?php } ?>


                    <!-- REPLIES -->
                    <div class="reply-section">

                        <p class="reply-heading">Replies</p>

                        <?php
                        $reply_sql = "SELECT r.*, u.full_name, ro.name AS role_name
                                      FROM Discussion_Replies r
                                      JOIN Users u ON r.author_user_id = u.id
                                      JOIN Roles ro ON u.role_id = ro.id
                                      WHERE r.post_id = ?
                                      ORDER BY r.created_at ASC";

                        $reply_stmt = $pdo->prepare($reply_sql);
                        $reply_stmt->execute([$post['id']]);
                        $replies = $reply_stmt->fetchAll();
                        ?>

                        <?php if (count($replies) > 0) { ?>

                            <?php foreach ($replies as $reply) { ?>
                                <div class="reply-card">
                                    <span class="reply-meta">
                                        <strong><?php echo htmlspecialchars($reply['full_name']); ?></strong>
                                        (<?php echo htmlspecialchars($reply['role_name']); ?>)
                                        - <?php echo date('M j, g:i a', strtotime($reply['created_at'])); ?>
                                    </span>
                                    <?php echo nl2br(htmlspecialchars($reply['content'])); ?>
                                </div>
                            <?php } ?>

                        <?php } else { ?>

                            <div style="font-size:13px; color:#888; margin-bottom:10px;">No replies yet.</div>

                        <?php } ?>


                        <!-- REPLY FORM -->
                        <form action="discussion.php" method="POST" class="reply-form">

                            <input type="hidden" name="post_id" value="<?php echo (int)$post['id']; ?>">

                            <input type="text" name="reply_content" placeholder="Write a reply..." required>

                            <button type="submit" name="replyBtn">Reply</button>

                        </form>

                    </div>

                </div>

            <?php } ?>

        <?php } else { ?>

            <div class="empty-state">No discussions have been posted yet.</div>

        <?php } ?>

    </div>

</body>
</html>
