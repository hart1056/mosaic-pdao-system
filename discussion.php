<?php
session_start();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);

// Security: Only Officers (1,2) and Presidents (3) can access
if ($currentUser['role_id'] == 4) { header("Location: index.php"); exit(); }

// Handle New Post
if (isset($_POST['createPostBtn'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $author_id = $_SESSION['user_id'];

    $sql = "INSERT INTO Discussion_Posts (author_user_id, title, content) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$author_id, $title, $content]);
    header("Location: discussion.php?success=posted");
    exit();
}

// Handle Reply
if (isset($_POST['replyBtn'])) {
    $post_id = $_POST['post_id'];
    $content = trim($_POST['reply_content']);
    $author_id = $_SESSION['user_id'];

    $sql = "INSERT INTO Discussion_Replies (post_id, author_user_id, content) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$post_id, $author_id, $content]);
    header("Location: discussion.php");
    exit();
}

// Fetch all posts
$sql = "SELECT p.*, u.full_name, r.name as role_name FROM Discussion_Posts p 
        JOIN Users u ON p.author_user_id = u.id 
        JOIN Roles r ON u.role_id = r.id
        ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$posts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Discussion Board - MOSAIC</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; }
        .navbar { background-color: #0056b3; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; font-size: 20px; font-weight: normal; }
        .navbar a { color: white; text-decoration: none; background-color: #d9534f; padding: 8px 15px; border-radius: 3px; font-size: 14px; }
        .notif-link { position: relative; display: inline-block; margin-right: 15px; text-decoration: none; color: white; font-size: 24px; }
        .notif-badge { position: absolute; top: -5px; right: -10px; background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; font-weight: bold; }
        
        .container { max-width: 900px; margin: 30px auto; padding: 15px; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #0056b3; text-decoration: none; font-size: 14px; }
        
        .form-box { background: #ffffff; padding: 20px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 30px; }
        .form-box input, .form-box textarea { width: 100%; padding: 10px; margin-bottom: 10px; border: 1px solid #ccc; border-radius: 3px; font-family: inherit; box-sizing: border-box; }
        .form-box button { background-color: #0056b3; color: white; padding: 10px 15px; border: none; border-radius: 3px; cursor: pointer; font-weight: bold; }
        
        .post-card { background: #ffffff; padding: 20px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 20px; }
        .post-header { border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 15px; }
        .post-title { font-size: 18px; color: #0056b3; margin: 0 0 5px 0; }
        .post-meta { font-size: 13px; color: #777; }
        
        .reply-section { margin-top: 15px; padding-top: 15px; border-top: 1px dashed #ccc; }
        .reply-card { background: #f9f9f9; padding: 10px 15px; margin-bottom: 10px; font-size: 14px; border: 1px solid #ddd; border-radius: 2px; }
        .reply-meta { font-size: 12px; color: #888; margin-bottom: 5px; display: block;}
        
        .reply-form { margin-top: 15px; display: flex; gap: 10px; }
        .reply-form input { flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 3px; }
        .reply-form button { background-color: #198754; color: white; border: none; padding: 10px 15px; border-radius: 3px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>Discussion Board</h2>
        <div style="display: flex; align-items: center;">
            <a href="notifications.php" class="notif-link">
                &#128276;
                <?php 
                    $unread = getUnreadNotificationCount($pdo, $_SESSION['user_id']);
                    if ($unread > 0) { echo "<span class='notif-badge'>$unread</span>"; }
                ?>
            </a>
            <a href="<?php echo ($currentUser['role_id'] == 1 || $currentUser['role_id'] == 2) ? 'admin/index.php' : 'index.php'; ?>">Back</a>
        </div>
    </div>

    <div class="container">
        <a href="<?php echo ($currentUser['role_id'] == 1 || $currentUser['role_id'] == 2) ? 'admin/index.php' : 'index.php'; ?>" class="back-link">&larr; Back to Dashboard</a>

        <div class="form-box">
            <h3>Start a New Discussion</h3>
            <?php if(isset($_GET['success'])) { echo "<p style='color: green; font-size: 14px;'>Post created successfully!</p>"; } ?>
            <form action="discussion.php" method="POST">
                <input type="text" name="title" placeholder="Topic Title" required>
                <textarea name="content" rows="3" placeholder="What do you want to discuss?" required></textarea>
                <button type="submit" name="createPostBtn">Post to Board</button>
            </form>
        </div>

        <h3>Recent Discussions</h3>
        <?php foreach ($posts as $post) { ?>
            <div class="post-card">
                <div class="post-header">
                    <h3 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h3>
                    <div class="post-meta">Posted by: <?php echo htmlspecialchars($post['full_name']); ?> (<?php echo htmlspecialchars($post['role_name']); ?>) | <?php echo date('M j, Y, g:i a', strtotime($post['created_at'])); ?></div>
                </div>
                        <?php if ($currentUser['role_id'] == 1 || $currentUser['role_id'] == 2) { ?>
                <form action="core/handleForms.php" method="POST" onsubmit="return confirm('Delete this post?');" style="float: right; margin-top: 10px;">
                    <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                    <button type="submit" name="deletePostBtn" style="background-color: #d9534f; color: white; padding: 5px 10px; border: none; border-radius: 2px; font-size: 12px; cursor: pointer;">Delete</button>
                </form>
                <?php } ?>
                <div><?php echo nl2br(htmlspecialchars($post['content'])); ?></div>

                <div class="reply-section">
                    <?php 
                        // Fetch replies for this post
                        $reply_sql = "SELECT r.*, u.full_name, ro.name as role_name FROM Discussion_Replies r 
                                      JOIN Users u ON r.author_user_id = u.id 
                                      JOIN Roles ro ON u.role_id = ro.id
                                      WHERE r.post_id = ? ORDER BY r.created_at ASC";
                        $reply_stmt = $pdo->prepare($reply_sql);
                        $reply_stmt->execute([$post['id']]);
                        $replies = $reply_stmt->fetchAll();
                        
                        foreach($replies as $reply) { 
                    ?>
                        <div class="reply-card">
                            <span class="reply-meta"><strong><?php echo htmlspecialchars($reply['full_name']); ?></strong> (<?php echo htmlspecialchars($reply['role_name']); ?>) - <?php echo date('M j, g:i a', strtotime($reply['created_at'])); ?></span>
                            <?php echo nl2br(htmlspecialchars($reply['content'])); ?>
                        </div>
                    <?php } ?>

                    <!-- Reply Form -->
                    <form action="discussion.php" method="POST" class="reply-form">
                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                        <input type="text" name="reply_content" placeholder="Write a reply..." required>
                        <button type="submit" name="replyBtn">Reply</button>
                    </form>
                </div>
            </div>
        <?php } ?>
    </div>
</body>
</html>
