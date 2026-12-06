<?php
session_start();
require_once 'dbConfig.php';
require_once 'models.php';

// ==========================================
// HELPER FUNCTIONS (Audit Log & Notifications)
// ==========================================
function logAction($pdo, $user_id, $action) {
    $sql = "INSERT INTO Audit_Logs (user_id, action) VALUES (?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $action]);
}

function createNotification($pdo, $user_id, $message) {
    $sql = "INSERT INTO Notifications (user_id, message) VALUES (?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $message]);
}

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

        if ($user['role_id'] == 1 || $user['role_id'] == 2) { header("Location: ../admin/index.php"); } 
        else { header("Location: ../index.php"); }
        exit();
    } else {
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

    $sql_member = "INSERT INTO Members (user_id, full_name, pwd_id_number, association_id) VALUES (?, ?, ?, ?)";
    $stmt_member = $pdo->prepare($sql_member);
    $stmt_member->execute([$new_user_id, $full_name, $pwd_id, $assoc_id]);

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
    $sql = "UPDATE Users SET account_status = 'Active' WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    logAction($pdo, $_SESSION['user_id'], "Approved registration for User ID: " . $user_id);
    
    // Notify the approved user
    createNotification($pdo, $user_id, "Your account has been approved! You can now log in.");

    header("Location: ../admin/index.php"); exit();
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
// 6. HANDLE SUBMIT REQUEST
// ==========================================
if (isset($_POST['submitRequestBtn'])) {
    $member_id = $_SESSION['user_id'];
    $category = trim($_POST['category']);
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $reference_number = "REQ-2026-" . rand(1000, 9999);

    $sql = "INSERT INTO Requests (reference_number, member_id, submitted_by_user_id, category, subject, description, status) VALUES (?, ?, ?, ?, ?, ?, 'Submitted')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$reference_number, $member_id, $member_id, $category, $subject, $description]);
    $new_request_id = $pdo->lastInsertId();

    $history_sql = "INSERT INTO Request_Status_History (request_id, status, changed_by_user_id) VALUES (?, 'Submitted', ?)";
    $history_stmt = $pdo->prepare($history_sql);
    $history_stmt->execute([$new_request_id, $member_id]);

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

    // Notify the member about status change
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
// 9. HANDLE CREATING ANNOUNCEMENT
// ==========================================
if (isset($_POST['createAnnouncementBtn'])) {
    $author_id = $_SESSION['user_id'];
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $target_id = !empty($_POST['target_association_id']) ? $_POST['target_association_id'] : NULL;

    $sql = "INSERT INTO Announcements (author_user_id, title, content, target_association_id) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$author_id, $title, $content, $target_id]);
    logAction($pdo, $author_id, "Posted Announcement: " . $title);
    
    // Notify users (simplified: notify all members if all, or specific)
    $users = $pdo->query("SELECT id FROM Users WHERE role_id = 4")->fetchAll();
    foreach($users as $u) {
        createNotification($pdo, $u['id'], "New Announcement: " . $title);
    }

    header("Location: ../admin/announcements.php?success=posted");
    exit();
}
?>
