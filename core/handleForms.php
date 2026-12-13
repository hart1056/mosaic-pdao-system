<?php
session_start();
require_once 'dbConfig.php';
require_once 'models.php';

// ==========================================
// 1. HANDLE LOGIN (With Hashing & Rate-Limiting)
// ==========================================
if (isset($_POST['loginBtn'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!isset($_SESSION['login_attempts'])) { $_SESSION['login_attempts'] = 0; }
    if ($_SESSION['login_attempts'] >= 5) {
        header("Location: ../login.php?error=locked"); exit();
    }

    $sql = "SELECT * FROM Users WHERE username = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && ($password === $user['password'] || password_verify($password, $user['password']))) {
        if ($user['is_suspended'] == 1) { header("Location: ../login.php?error=suspended"); exit(); }
        if ($user['account_status'] == 'Pending') { header("Location: ../login.php?error=pending"); exit(); }

        $_SESSION['login_attempts'] = 0;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['full_name'] = $user['full_name'];

        logAction($pdo, $user['id'], "User logged in");

        if ($user['role_id'] == 1) { 
            // PDAO Admin
            header("Location: ../admin/index.php"); 
        } elseif ($user['role_id'] == 2) {
            // PDAO Assistant/Officer
            header("Location: ../admin/officer_dashboard.php");
        } elseif ($user['role_id'] == 3) {
            // President
            header("Location: ../president_dashboard.php");
        } else { 
            // Regular Member
            header("Location: ../index.php"); 
        }
        exit();    } else {
        $_SESSION['login_attempts']++;
        header("Location: ../login.php?error=wrong"); exit();
    }
}

// ==========================================
// 2. HANDLE LOGOUT
// ==========================================
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: ../login.php");
    exit();
}

// ==========================================
// 3. HANDLE REGISTRATION (With Hashing)
// ==========================================
if (isset($_POST['registerBtn'])) {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $pwd_id = trim($_POST['pwd_id_number']);
    $assoc_id = $_POST['association_id'];

    $check_sql = "SELECT id FROM Users WHERE username = ?";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$username]);
    if ($check_stmt->rowCount() > 0) { header("Location: ../register.php?error=username_taken"); exit(); }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $sql = "INSERT INTO Users (role_id, username, password, full_name, pwd_id_number, account_status) VALUES (4, ?, ?, ?, ?, 'Pending')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username, $hashed_password, $full_name, $pwd_id]);
    $new_user_id = $pdo->lastInsertId();

       // Kunin ang pangalan ng Barangay para gawing default address
    $assoc_name_sql = "SELECT name FROM Associations WHERE id = ?";
    $assoc_name_stmt = $pdo->prepare($assoc_name_sql);
    $assoc_name_stmt->execute([$assoc_id]);
    $assoc_data = $assoc_name_stmt->fetch();
    $assoc_name = $assoc_data ? $assoc_data['name'] : 'Maasin City';
    $default_address = $assoc_name . ', Maasin City, Southern Leyte';

    $sql_member = "INSERT INTO Members (user_id, full_name, pwd_id_number, association_id, contact_info, address) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt_member = $pdo->prepare($sql_member);
    $stmt_member->execute([$new_user_id, $full_name, $pwd_id, $assoc_id, 'Not provided', $default_address]);

    // Notify all officers of a new registration
    $officers = $pdo->query("SELECT id FROM Users WHERE role_id IN (1, 2)")->fetchAll();
    foreach ($officers as $officer) {
        createNotification($pdo, $officer['id'], "New registration pending approval: " . $full_name);
    }

    header("Location: ../login.php?registered=pending");
    exit();
}

// ==========================================
// 4. HANDLE ACCOUNT APPROVAL
// ==========================================
if (isset($_POST['approveBtn'])) {
    $user_id = $_POST['user_id'];

    // Officers: any pending member. President: own barangay only.
    if (!canManageRegistration($pdo, $user_id)) {
        http_response_code(403);
        exit('Not allowed.');
    }
    
    $sql = "UPDATE Users SET account_status = 'Active' WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    
    logAction($pdo, $_SESSION['user_id'], "Approved registration for User ID: " . $user_id);
    createNotification($pdo, $user_id, "Your account has been approved! You can now log in.");

    if ($_SESSION['role_id'] == 1 || $_SESSION['role_id'] == 2) {
        header("Location: ../admin/index.php");
    } else {
        header("Location: ../index.php");
    }
    exit();
}

// ==========================================
// 5. HANDLE CREATING ASSISTANT
// ==========================================
if (isset($_POST['createAssistantBtn'])) {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $check_sql = "SELECT id FROM Users WHERE username = ?";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$username]);
    if ($check_stmt->rowCount() > 0) { header("Location: ../admin/index.php?error=username_taken"); exit(); }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO Users (role_id, username, password, full_name, account_status) VALUES (2, ?, ?, ?, 'Active')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username, $hashed_password, $full_name]);
    logAction($pdo, $_SESSION['user_id'], "Created Assistant account: " . $username);
    header("Location: ../admin/index.php?success=assistant_created"); exit();
}

// ==========================================
// 6. HANDLE SUBMIT REQUEST (With Duplicate Check)
// ==========================================
if (isset($_POST['submitRequestBtn'])) {
    if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
    $member_id = $_SESSION['user_id'];

    // President may file for an active member of their own barangay
    if ($_SESSION['role_id'] == 3 && !empty($_POST['submit_for_member_id'])) {
        $assoc = getAssociationId($pdo, $_SESSION['user_id']);
        $allowed = $assoc ? array_column(getActiveMembersByAssociation($pdo, $assoc), 'id') : [];
        if (!in_array($_POST['submit_for_member_id'], $allowed)) {
            http_response_code(403);
            exit('Not allowed.');
        }
        $member_id = $_POST['submit_for_member_id'];
    }

    $category = trim($_POST['category']);
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $reference_number = "REQ-2026-" . rand(1000, 9999);

    // Check for duplicate pending request under the same category
    $check_dup = "SELECT id FROM Requests WHERE member_id = ? AND category = ? AND status IN ('Submitted', 'For Assessment')";
    $dup_stmt = $pdo->prepare($check_dup);
    $dup_stmt->execute([$member_id, $category]);
    if ($dup_stmt->rowCount() > 0) {
        header("Location: ../submit-request.php?error=duplicate");
        exit();
    }

    $sql = "INSERT INTO Requests (reference_number, member_id, submitted_by_user_id, category, subject, description, status) VALUES (?, ?, ?, ?, ?, ?, 'Submitted')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$reference_number, $member_id, $_SESSION['user_id'], $category, $subject, $description]);
    $new_request_id = $pdo->lastInsertId();

    $history_sql = "INSERT INTO Request_Status_History (request_id, status, changed_by_user_id) VALUES (?, 'Submitted', ?)";
    $history_stmt = $pdo->prepare($history_sql);
    $history_stmt->execute([$new_request_id, $_SESSION['user_id']]);

    // Notify all officers of new request
    $officers = $pdo->query("SELECT id FROM Users WHERE role_id IN (1, 2)")->fetchAll();
    foreach ($officers as $officer) {
        createNotification($pdo, $officer['id'], "New request submitted: " . $reference_number);
    }

    header("Location: ../my-requests.php?success=request_submitted");
    exit();
}

// ==========================================
// 7. HANDLE STATUS UPDATES & DECLINE REASON
// ==========================================
if (isset($_POST['updateStatusBtn'])) {
    $request_id = $_POST['request_id'];
    $new_status = $_POST['updateStatusBtn']; 
    $officer_id = $_SESSION['user_id'];

    $sql = "UPDATE Requests SET status = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$new_status, $request_id]);

    if ($new_status == 'Declined' && !empty($_POST['decline_reason'])) {
        $reason = trim($_POST['decline_reason']);
        $reason_sql = "UPDATE Requests SET decline_reason = ? WHERE id = ?";
        $reason_stmt = $pdo->prepare($reason_sql);
        $reason_stmt->execute([$reason, $request_id]);
    }

    $history_sql = "INSERT INTO Request_Status_History (request_id, status, changed_by_user_id) VALUES (?, ?, ?)";
    $history_stmt = $pdo->prepare($history_sql);
    $history_stmt->execute([$request_id, $new_status, $officer_id]);

    logAction($pdo, $officer_id, "Updated Request #$request_id to $new_status");

    $req_sql = "SELECT member_id FROM Requests WHERE id = ?";
    $req_stmt = $pdo->prepare($req_sql);
    $req_stmt->execute([$request_id]);
    $req_data = $req_stmt->fetch();
    if ($req_data) {
        createNotification($pdo, $req_data['member_id'], "Your request #$request_id status is now: $new_status");
    }

    header("Location: ../admin/view-request.php?id=" . $request_id);
    exit();
}

// ==========================================
// 8. HANDLE SAVING OFFICER REMARKS
// ==========================================
if (isset($_POST['saveRemarksBtn'])) {
    $request_id = $_POST['request_id'];
    $remarks = trim($_POST['officer_remarks']);
    $sql = "UPDATE Requests SET officer_remarks = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$remarks, $request_id]);
    header("Location: ../admin/view-request.php?id=" . $request_id);
    exit();
}


// ==========================================
// 9. HANDLE CREATING ANNOUNCEMENT WITH MULTIPLE PHOTOS
// ==========================================
if (isset($_POST['createAnnouncementBtn'])) {

    // Check login
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit();
    }

    // Verify authorized role from database
    $role_stmt = $pdo->prepare(
        "SELECT role_id FROM Users WHERE id = ?"
    );
    $role_stmt->execute([$_SESSION['user_id']]);
    $role_id = $role_stmt->fetchColumn();

    // Only PDAO Officer and PDAO Assistant
    if (!in_array((int)$role_id, [1, 2], true)) {
        http_response_code(403);
        exit('Not allowed.');
    }

    $author_id = $_SESSION['user_id'];
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    $target_id = !empty($_POST['target_association_id'])
        ? $_POST['target_association_id']
        : null;

    if ($title === '' || $content === '') {
        header("Location: ../admin/announcements.php?error=empty_fields");
        exit();
    }

    // Upload folder
    $upload_dir = dirname(__DIR__) . '/uploads/announcements/';

    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            header("Location: ../admin/announcements.php?error=upload_folder");
            exit();
        }
    }

    if (!is_writable($upload_dir)) {
        header("Location: ../admin/announcements.php?error=upload_folder");
        exit();
    }

    // Allowed image types
    $allowed_types = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    $max_file_size = 5 * 1024 * 1024;
    $max_files = 20;

    $valid_photos = [];
    $saved_files = [];

    // Process selected photos
    if (isset($_FILES['announcement_photos'])) {

        $files = $_FILES['announcement_photos'];

        if (
            !isset($files['name'], $files['tmp_name'],
                   $files['error'], $files['size']) ||
            !is_array($files['name'])
        ) {
            header("Location: ../admin/announcements.php?error=invalid_upload");
            exit();
        }

        $total_files = count($files['name']);

        if ($total_files > $max_files) {
            header("Location: ../admin/announcements.php?error=too_many_photos");
            exit();
        }

        for ($i = 0; $i < $total_files; $i++) {

            // Skip empty file selection
            if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                header("Location: ../admin/announcements.php?error=upload_failed");
                exit();
            }

            $tmp_name = $files['tmp_name'][$i];

            if (!is_uploaded_file($tmp_name)) {
                header("Location: ../admin/announcements.php?error=invalid_upload");
                exit();
            }

            if ($files['size'][$i] > $max_file_size) {
                header("Location: ../admin/announcements.php?error=file_too_large");
                exit();
            }

            // Check actual file type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);

            if ($finfo === false) {
                header("Location: ../admin/announcements.php?error=upload_failed");
                exit();
            }

            $mime_type = finfo_file($finfo, $tmp_name);
            finfo_close($finfo);

            if (!isset($allowed_types[$mime_type])) {
                header("Location: ../admin/announcements.php?error=invalid_image");
                exit();
            }

            // Verify image
            $image_info = getimagesize($tmp_name);

            if (
                $image_info === false ||
                $image_info['mime'] !== $mime_type
            ) {
                header("Location: ../admin/announcements.php?error=invalid_image");
                exit();
            }

            // Generate unique filename
            $new_filename = bin2hex(random_bytes(16))
                          . '.' . $allowed_types[$mime_type];

            $valid_photos[] = [
                'tmp_name' => $tmp_name,
                'file_name' => $new_filename
            ];
        }
    }

    try {

        // Start transaction
        $pdo->beginTransaction();

        // Insert announcement
        $sql = "INSERT INTO Announcements
                (author_user_id, title, content, target_association_id)
                VALUES (?, ?, ?, ?)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $author_id,
            $title,
            $content,
            $target_id
        ]);

        // Get newly created announcement ID
        $announcement_id = $pdo->lastInsertId();

        // AUTO-INSERT SA CALENDAR KUNG MAY EVENT DATE
        if (!empty($_POST['event_date'])) {
            $event_date = $_POST['event_date'];
            $cal_sql = "INSERT INTO Calendar_Events (title, event_date, description, announcement_id) VALUES (?, ?, ?, ?)";
            $cal_stmt = $pdo->prepare($cal_sql);
            $cal_stmt->execute([$title, $event_date, $content, $announcement_id]);
        }

        // Prepare photo database insertion
        $photo_sql = "INSERT INTO announcement_photos
                      (announcement_id, file_name)
                      VALUES (?, ?)";

        $photo_stmt = $pdo->prepare($photo_sql);

        // Save each selected photo
        foreach ($valid_photos as $photo) {

            $destination = $upload_dir . $photo['file_name'];

            // Move photo to upload folder
            if (!move_uploaded_file(
                $photo['tmp_name'],
                $destination
            )) {
                throw new Exception("Failed to move uploaded photo.");
            }

            $saved_files[] = $destination;

            // Save photo filename in database
            $photo_stmt->execute([
                $announcement_id,
                $photo['file_name']
            ]);
        }

        // Commit announcement and photo records
        $pdo->commit();

    } catch (Throwable $e) {

        // Rollback database changes
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Delete uploaded files if saving failed
        foreach ($saved_files as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }

        error_log("Announcement upload error: " . $e->getMessage());

        header("Location: ../admin/announcements.php?error=upload_failed");
        exit();
    }

    // Audit log (after successful database commit)
    try {
        logAction(
            $pdo,
            $author_id,
            "Posted Announcement: " . $title
        );
    } catch (Throwable $e) {
        error_log("Announcement audit log error: " . $e->getMessage());
    }

    // Notifications (after successful database commit)
    try {

        $users = $pdo->query(
            "SELECT id FROM Users WHERE role_id = 4"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($users as $u) {

            createNotification(
                $pdo,
                $u['id'],
                "New Announcement: " . $title
            );
        }

    } catch (Throwable $e) {
        error_log("Announcement notification error: " . $e->getMessage());
    }

    // Redirect after successful posting
    header("Location: ../admin/announcements.php?success=posted");
    exit();
}

// ==========================================
// 10. HANDLE ACCOUNT REJECTION
// ==========================================
if (isset($_POST['rejectBtn'])) {
    $user_id = $_POST['user_id'];

    // Officers: any pending member. President: own barangay only.
    if (!canManageRegistration($pdo, $user_id)) {
        http_response_code(403);
        exit('Not allowed.');
    }
    
    $sql = "SELECT full_name, username FROM Users WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if ($user) {
        $del_member = "DELETE FROM Members WHERE user_id = ?";
        $stmt_m = $pdo->prepare($del_member);
        $stmt_m->execute([$user_id]);

        $del_user = "DELETE FROM Users WHERE id = ?";
        $stmt_u = $pdo->prepare($del_user);
        $stmt_u->execute([$user_id]);

        logAction($pdo, $_SESSION['user_id'], "Rejected and deleted registration for: " . $user['username']);
    }

    if ($_SESSION['role_id'] == 1 || $_SESSION['role_id'] == 2) {
        header("Location: ../admin/index.php");
    } else {
        header("Location: ../index.php");
    }
    exit();
}

// ==========================================
// 11. HANDLE CANCEL REQUEST
// ==========================================
if (isset($_POST['cancelRequestBtn'])) {
    $request_id = $_POST['request_id'];
    $member_id = $_SESSION['user_id'];

    $check_sql = "SELECT id FROM Requests WHERE id = ? AND member_id = ? AND status = 'Submitted'";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$request_id, $member_id]);

    if ($check_stmt->rowCount() > 0) {
        $sql = "UPDATE Requests SET status = 'Cancelled' WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$request_id]);

        $history_sql = "INSERT INTO Request_Status_History (request_id, status, changed_by_user_id) VALUES (?, 'Cancelled', ?)";
        $history_stmt = $pdo->prepare($history_sql);
        $history_stmt->execute([$request_id, $member_id]);

        logAction($pdo, $member_id, "Cancelled Request #$request_id");
    }

    header("Location: ../my-requests.php");
    exit();
}

// ==========================================
// 12. HANDLE MARK AS URGENT
// ==========================================
if (isset($_POST['markUrgentBtn'])) {
    $request_id = $_POST['request_id'];
    $officer_id = $_SESSION['user_id'];

    $sql = "UPDATE Requests SET urgency = 'Urgent' WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$request_id]);

    logAction($pdo, $officer_id, "Marked Request #$request_id as Urgent");

    $req_sql = "SELECT member_id FROM Requests WHERE id = ?";
    $req_stmt = $pdo->prepare($req_sql);
    $req_stmt->execute([$request_id]);
    $req_data = $req_stmt->fetch();
    if ($req_data) {
        createNotification($pdo, $req_data['member_id'], "Your request #$request_id has been marked as URGENT.");
    }

    header("Location: ../admin/view-request.php?id=" . $request_id);
    exit();
}


// ==========================================
// 13. HANDLE DELETE ANNOUNCEMENT WITH PHOTOS
// ==========================================
if (isset($_POST['deleteAnnouncementBtn'])) {

    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit();
    }

    // Verify authorized role
    $role_stmt = $pdo->prepare(
        "SELECT role_id FROM Users WHERE id = ?"
    );
    $role_stmt->execute([$_SESSION['user_id']]);
    $role_id = $role_stmt->fetchColumn();

    if (!in_array((int)$role_id, [1, 2], true)) {
        http_response_code(403);
        exit('Not allowed.');
    }

    $announcement_id = (int)($_POST['announcement_id'] ?? 0);
    $officer_id = $_SESSION['user_id'];

    if ($announcement_id <= 0) {
        header("Location: ../admin/announcements.php");
        exit();
    }

    // Get announcement title
    $get_title = "SELECT title FROM Announcements WHERE id = ?";
    $title_stmt = $pdo->prepare($get_title);
    $title_stmt->execute([$announcement_id]);
    $ann_data = $title_stmt->fetch();

    if (!$ann_data) {
        header("Location: ../admin/announcements.php");
        exit();
    }

    $title = $ann_data['title'];

    // Get associated photo filenames
    $photo_sql = "SELECT file_name
                  FROM announcement_photos
                  WHERE announcement_id = ?";

    $photo_stmt = $pdo->prepare($photo_sql);
    $photo_stmt->execute([$announcement_id]);
    $photos = $photo_stmt->fetchAll(PDO::FETCH_COLUMN);

    try {

        // Delete announcement
        // ON DELETE CASCADE removes photo records automatically
        $sql = "DELETE FROM Announcements WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$announcement_id]);

        // Delete actual image files
        $upload_dir = dirname(__DIR__) . '/uploads/announcements/';

        foreach ($photos as $photo) {

            // Prevent directory traversal
            $safe_filename = basename($photo);
            $file_path = $upload_dir . $safe_filename;

            if (is_file($file_path)) {
                unlink($file_path);
            }
        }

        // Keep existing audit log
        logAction(
            $pdo,
            $officer_id,
            "Deleted Announcement: " . $title
        );

        header("Location: ../admin/announcements.php?success=deleted");
        exit();

    } catch (Exception $e) {

        error_log("Announcement deletion error: " . $e->getMessage());

        header("Location: ../admin/announcements.php?error=delete_failed");
        exit();
    }
}


// ==========================================
// 14. HANDLE DELETE CALENDAR EVENT
// ==========================================
if (isset($_POST['deleteEventBtn'])) {
    $event_id = $_POST['event_id'];
    $officer_id = $_SESSION['user_id'];

    $get_title = "SELECT title FROM Calendar_Events WHERE id = ?";
    $title_stmt = $pdo->prepare($get_title);
    $title_stmt->execute([$event_id]);
    $event_data = $title_stmt->fetch();
    $title = $event_data ? $event_data['title'] : 'Unknown';

    $sql = "DELETE FROM Calendar_Events WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$event_id]);

    logAction($pdo, $officer_id, "Deleted Calendar Event: " . $title);

    header("Location: ../admin/calendar.php?success=deleted");
    exit();
}

// ==========================================
// 15. HANDLE PIN / UNPIN DISCUSSION POST
// ==========================================
if (isset($_POST['pinDiscussionBtn'])) {

    if (
        !isset($_SESSION['user_id']) ||
        !in_array((int)$_SESSION['role_id'], [1, 2], true)
    ) {
        http_response_code(403);
        exit('Not allowed.');
    }

    $post_id = (int)($_POST['post_id'] ?? 0);

    $get_post = $pdo->prepare(
        "SELECT title, is_pinned FROM Discussion_Posts WHERE id = ?"
    );
    $get_post->execute([$post_id]);
    $post = $get_post->fetch();

    if ($post) {
        $new_status = $post['is_pinned'] ? 0 : 1;

        $update = $pdo->prepare(
            "UPDATE Discussion_Posts SET is_pinned = ? WHERE id = ?"
        );
        $update->execute([$new_status, $post_id]);

        $action = $new_status ? "Pinned" : "Unpinned";

        logAction(
            $pdo,
            $_SESSION['user_id'],
            "$action Discussion Post: " . $post['title']
        );
    }

    header("Location: ../discussion.php");
    exit();
}
// ==========================================
// 16. HANDLE DELETE DISCUSSION POST
// ==========================================
if (isset($_POST['deletePostBtn'])) {

    if (
        !isset($_SESSION['user_id']) ||
        !in_array((int)$_SESSION['role_id'], [1, 2], true)
    ) {
        http_response_code(403);
        exit('Not allowed.');
    }

    $post_id = (int)($_POST['post_id'] ?? 0);

    $get_title = $pdo->prepare(
        "SELECT title FROM Discussion_Posts WHERE id = ?"
    );
    $get_title->execute([$post_id]);
    $post_data = $get_title->fetch();

    if ($post_data) {
        $sql = "DELETE FROM Discussion_Posts WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$post_id]);

        logAction(
            $pdo,
            $_SESSION['user_id'],
            "Deleted Discussion Post: " . $post_data['title']
        );
    }

    header("Location: ../discussion.php");
    exit();
}
// ==========================================
// 17. HANDLE SUSPEND / UNSUSPEND USER
// ==========================================
if (isset($_POST['suspendBtn'])) {
    $user_id = $_POST['user_id'];
    $sql = "UPDATE Users SET is_suspended = 1 WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    logAction($pdo, $_SESSION['user_id'], "Suspended User ID: " . $user_id);
    header("Location: ../admin/members.php?success=suspended");
    exit();
}

if (isset($_POST['unsuspendBtn'])) {
    $user_id = $_POST['user_id'];
    $sql = "UPDATE Users SET is_suspended = 0 WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    logAction($pdo, $_SESSION['user_id'], "Unsuspended User ID: " . $user_id);
    header("Location: ../admin/members.php?success=unsuspended");
    exit();
}

// ==========================================
// 18. HANDLE DELETE USER (Permanent)
// ==========================================
if (isset($_POST['deleteUserBtn'])) {
    $user_id = $_POST['delete_user_id'];
    
    // Kunin muna ang pangalan para sa logs
    $stmt_name = $pdo->prepare("SELECT username FROM Users WHERE id = ?");
    $stmt_name->execute([$user_id]);
    $user_data = $stmt_name->fetch();
    $username = $user_data ? $user_data['username'] : 'Unknown';

    // Delete sa Members table (kung may record)
    $del_member = "DELETE FROM Members WHERE user_id = ?";
    $stmt_m = $pdo->prepare($del_member);
    $stmt_m->execute([$user_id]);

    // Delete sa Users table
    $del_user = "DELETE FROM Users WHERE id = ?";
    $stmt_u = $pdo->prepare($del_user);
    $stmt_u->execute([$user_id]);

    logAction($pdo, $_SESSION['user_id'], "Permanently deleted user: " . $username);
    header("Location: ../admin/members.php?success=deleted");
    exit();
}
// ==========================================
// 19. PIN / UNPIN ANNOUNCEMENT
// ==========================================
if (isset($_POST['pinAnnouncementBtn'])) {
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 2])) {
        http_response_code(403); exit("Not allowed.");
    }
    $id = (int) $_POST['announcement_id'];
    $pdo->prepare("UPDATE Announcements SET is_pinned = 1 - is_pinned WHERE id = ?")->execute([$id]);
    logAction($pdo, $_SESSION['user_id'], "Toggled pin on Announcement #" . $id);
    header("Location: " . ($_SESSION['role_id'] == 2 ? "../admin/officer_dashboard.php" : "../admin/index.php"));
    exit();
}

// ==========================================
// 20. DELETE ANNOUNCEMENT
// ==========================================
if (isset($_POST['deleteAnnouncementBtn'])) {
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 2])) {
        http_response_code(403); exit("Not allowed.");
    }
    $id = (int) $_POST['announcement_id'];
    $pdo->prepare("DELETE FROM announcement_photos WHERE announcement_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM Announcements WHERE id = ?")->execute([$id]);
    logAction($pdo, $_SESSION['user_id'], "Deleted Announcement #" . $id);
    header("Location: " . ($_SESSION['role_id'] == 2 ? "../admin/officer_dashboard.php" : "../admin/index.php"));
    exit();
}

// ==========================================
// 21. EDIT ANNOUNCEMENT (title & content)
// ==========================================
if (isset($_POST['updateAnnouncementBtn'])) {
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 2])) {
        http_response_code(403); exit("Not allowed.");
    }
    $id = (int) $_POST['announcement_id'];
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $pdo->prepare("UPDATE Announcements SET title = ?, content = ? WHERE id = ?")->execute([$title, $content, $id]);
    logAction($pdo, $_SESSION['user_id'], "Edited Announcement #" . $id);
    header("Location: " . ($_SESSION['role_id'] == 2 ? "../admin/officer_dashboard.php" : "../admin/index.php"));
    exit();
}
// ==========================================
// 22. PIN / UNPIN DISCUSSION POST (PDAO Officer & Assistant only)
// ==========================================
if (isset($_POST['pinDiscussionBtn'])) {
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 2])) {
        http_response_code(403); exit("Not allowed.");
    }
    $post_id = (int) $_POST['post_id'];
    $pdo->prepare("UPDATE Discussion_Posts SET is_pinned = IF(is_pinned = 1, 0, 1) WHERE id = ?")->execute([$post_id]);
    logAction($pdo, $_SESSION['user_id'], "Toggled pin on Discussion Post #" . $post_id);
    header("Location: ../discussion.php");
    exit();
}

// ==========================================
// 23. DELETE DISCUSSION POST (PDAO Officer & Assistant only)
// ==========================================
if (isset($_POST['deletePostBtn'])) {
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 2])) {
        http_response_code(403); exit("Not allowed.");
    }
    $post_id = (int) $_POST['post_id'];
    // replies and ticket attachments are removed automatically (ON DELETE CASCADE)
    $pdo->prepare("DELETE FROM Discussion_Posts WHERE id = ?")->execute([$post_id]);
    logAction($pdo, $_SESSION['user_id'], "Deleted Discussion Post #" . $post_id);
    header("Location: ../discussion.php");
    exit();
}
?>
