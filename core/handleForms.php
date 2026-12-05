<?php
// Start the session to manage user login states
session_start();
require_once 'dbConfig.php';
require_once 'models.php';

// ==========================================
// 1. HANDLE LOGIN
// ==========================================
if (isset($_POST['loginBtn'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Find the user by username
    $sql = "SELECT * FROM Users WHERE username = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // Check if user exists and password matches
    if ($user && $password === $user['password']) {
        
        // Check if suspended
        if ($user['is_suspended'] == 1) {
            header("Location: ../login.php?error=suspended");
            exit();
        }

        // Check if pending
        if ($user['account_status'] == 'Pending') {
            header("Location: ../login.php?error=pending");
            exit();
        }

        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['full_name'] = $user['full_name'];

        // Redirect based on user role
        if ($user['role_id'] == 1 || $user['role_id'] == 2) {
            header("Location: ../admin/index.php"); // Officers
        } else {
            header("Location: ../index.php"); // Members/Presidents
        }
        exit();
    } else {
        // Redirect back with an error if login fails
        header("Location: ../login.php?error=wrong");
        exit();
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
// 3. HANDLE REGISTRATION
// ==========================================
if (isset($_POST['registerBtn'])) {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $pwd_id = trim($_POST['pwd_id_number']);
    $assoc_id = $_POST['association_id'];

    // Check if username already exists
    $check_sql = "SELECT id FROM Users WHERE username = ?";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$username]);
    
    if ($check_stmt->rowCount() > 0) {
        header("Location: ../register.php?error=username_taken");
        exit();
    }

    $role_id = 4; // Default Member
    $account_status = 'Pending';

    // 1. Insert into Users table
    $sql = "INSERT INTO Users (role_id, username, password, full_name, pwd_id_number, account_status) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$role_id, $username, $password, $full_name, $pwd_id, $account_status]);
    
    $new_user_id = $pdo->lastInsertId();

    // 2. Insert into Members table
    $sql_member = "INSERT INTO Members (user_id, full_name, pwd_id_number, association_id) 
                   VALUES (?, ?, ?, ?)";
    $stmt_member = $pdo->prepare($sql_member);
    $stmt_member->execute([$new_user_id, $full_name, $pwd_id, $assoc_id]);

    header("Location: ../login.php?registered=pending");
    exit();
}

// ==========================================
// 4. HANDLE ACCOUNT APPROVAL (Admin)
// ==========================================
if (isset($_POST['approveBtn'])) {
    $user_id = $_POST['user_id'];
    
    $sql = "UPDATE Users SET account_status = 'Active' WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);

    header("Location: ../admin/index.php");
    exit();
}

// ==========================================
// 5. HANDLE CREATING ASSISTANT ACCOUNT
// ==========================================
if (isset($_POST['createAssistantBtn'])) {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Check if username exists
    $check_sql = "SELECT id FROM Users WHERE username = ?";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$username]);
    
    if ($check_stmt->rowCount() > 0) {
        header("Location: ../admin/index.php?error=username_taken");
        exit();
    }

    // Role 2 = PDAO Assistant Officer
    $role_id = 2; 
    // Automatically Active since the Officer created it
    $account_status = 'Active';

    $sql = "INSERT INTO Users (role_id, username, password, full_name, account_status) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$role_id, $username, $password, $full_name, $account_status]);

    header("Location: ../admin/index.php?success=assistant_created");
    exit();
}
// ==========================================
// 6. HANDLE SUBMIT REQUEST (Member Side)
// ==========================================
if (isset($_POST['submitRequestBtn'])) {
    $member_id = $_SESSION['user_id']; // The member who is currently logged in
    $category = trim($_POST['category']);
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $status = 'Submitted';
    
    // Generate a unique reference number (e.g., REQ-2026-1234)
    $reference_number = "REQ-2026-" . rand(1000, 9999);

    // 1. Insert the request into the database
    $sql = "INSERT INTO Requests (reference_number, member_id, submitted_by_user_id, category, subject, description, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$reference_number, $member_id, $member_id, $category, $subject, $description, $status]);
    
    // 2. Get the newly created Request ID
    $new_request_id = $pdo->lastInsertId();

    // 3. Log the action into Request_Status_History (For the timeline)
    $history_sql = "INSERT INTO Request_Status_History (request_id, status, changed_by_user_id) 
                    VALUES (?, ?, ?)";
    $history_stmt = $pdo->prepare($history_sql);
    $history_stmt->execute([$new_request_id, $status, $member_id]);

    // Redirect to a success page or the my-requests page
    header("Location: ../my-requests.php?success=request_submitted");
    exit();
}
// ==========================================
// 7. HANDLE STATUS UPDATES (Officer Side)
// ==========================================
if (isset($_POST['updateStatusBtn'])) {
    $request_id = $_POST['request_id'];
    $new_status = $_POST['updateStatusBtn']; // Value from the button
    $officer_id = $_SESSION['user_id'];

    // 1. Update the main Requests table
    $sql = "UPDATE Requests SET status = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$new_status, $request_id]);

    // 2. Log the action into Request_Status_History for the timeline
    $history_sql = "INSERT INTO Request_Status_History (request_id, status, changed_by_user_id) 
                    VALUES (?, ?, ?)";
    $history_stmt = $pdo->prepare($history_sql);
    $history_stmt->execute([$request_id, $new_status, $officer_id]);

    // Redirect back to the same request view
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

    // Redirect back to the request view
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

    $sql = "INSERT INTO Announcements (author_user_id, title, content, target_association_id) 
            VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$author_id, $title, $content, $target_id]);

    header("Location: ../admin/announcements.php?success=posted");
    exit();
}
?>
