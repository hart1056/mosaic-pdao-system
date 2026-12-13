<?php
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
// Fetch a specific user's details along with their role name
function getUserByID($pdo, $user_id) {
    $sql = "SELECT u.*, r.name as role_name FROM Users u 
            JOIN Roles r ON u.role_id = r.id 
            WHERE u.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

// Fetch all active users from the database (excluding the currently logged-in user)
function getAllUsers($pdo, $current_user_id) {
    $sql = "SELECT u.*, r.name as role_name FROM Users u 
            JOIN Roles r ON u.role_id = r.id 
            WHERE u.id != ? AND u.account_status = 'Active'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$current_user_id]);
    return $stmt->fetchAll();
}

// Fetch all PENDING users with their Member details (PWD ID and Barangay) - For Admin
function getPendingUsers($pdo) {
    $sql = "SELECT u.*, r.name as role_name, m.pwd_id_number, a.name as association_name 
            FROM Users u 
            JOIN Roles r ON u.role_id = r.id 
            LEFT JOIN Members m ON u.id = m.user_id
            LEFT JOIN Associations a ON m.association_id = a.id
            WHERE u.account_status = 'Pending'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Fetch PENDING users for a specific Association - For Association Presidents
function getPendingUsersByAssociation($pdo, $association_id) {
    $sql = "SELECT u.*, r.name as role_name, m.pwd_id_number, a.name as association_name 
            FROM Users u 
            JOIN Roles r ON u.role_id = r.id 
            JOIN Members m ON u.id = m.user_id
            JOIN Associations a ON m.association_id = a.id
            WHERE u.account_status = 'Pending' AND m.association_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$association_id]);
    return $stmt->fetchAll();
}

// Count unread notifications for the bell icon
function getUnreadNotificationCount($pdo, $user_id) {
    $sql = "SELECT COUNT(*) as count FROM Notifications WHERE user_id = ? AND is_read = 0";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    return $result['count'];
}
// Fetch all members with their user and association info
function getAllMembers($pdo) {
    $sql = "SELECT m.*, u.username, u.account_status, a.name as association_name 
            FROM Members m 
            JOIN Users u ON m.user_id = u.id 
            LEFT JOIN Associations a ON m.association_id = a.id
            ORDER BY m.full_name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Fetch a single member by member ID
function getMemberByID($pdo, $member_id) {
    $sql = "SELECT m.*, u.username, u.account_status, a.name as association_name 
            FROM Members m 
            JOIN Users u ON m.user_id = u.id 
            LEFT JOIN Associations a ON m.association_id = a.id
            WHERE m.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$member_id]);
    return $stmt->fetch();
}

// Get the barangay (association) of a user
function getAssociationId($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT association_id FROM Members WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

function canManageRegistration($pdo, $target_id) {
    $role = $_SESSION['role_id'] ?? 0;
    if (!in_array($role, [1, 2, 3])) return false;

    $stmt = $pdo->prepare("SELECT id FROM Users WHERE id = ? AND role_id = 4 AND account_status = 'Pending'");
    $stmt->execute([$target_id]);
    if (!$stmt->fetch()) return false;

    if ($role != 3) return true;
    $mine = getAssociationId($pdo, $_SESSION['user_id']);
    return $mine && $mine == getAssociationId($pdo, $target_id);
}

// Active members of a barangay (for the President's dropdown)
function getActiveMembersByAssociation($pdo, $association_id) {
    $stmt = $pdo->prepare("SELECT u.id, m.full_name FROM Users u
        JOIN Members m ON m.user_id = u.id
        WHERE m.association_id = ? AND u.role_id = 4 AND u.account_status = 'Active'
        ORDER BY m.full_name");
    $stmt->execute([$association_id]);
    return $stmt->fetchAll();
}
// Helper para malaman kung President ba ang naka-login
function isPresident($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT role_id FROM Users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn() == 3;
}

function getAllMembersByAssociation($pdo, $association_id) {
    $sql = "SELECT m.*, u.username, u.account_status 
            FROM Members m 
            JOIN Users u ON m.user_id = u.id 
            WHERE m.association_id = ? 
            ORDER BY m.full_name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$association_id]);
    return $stmt->fetchAll();
}
// Get only pending members of a specific association
function getPendingMembersByAssociation($pdo, $association_id) {
    $sql = "SELECT m.*, u.username, u.account_status
            FROM Members m
            JOIN Users u ON m.user_id = u.id
            WHERE m.association_id = ?
            AND u.account_status = 'Pending'
            ORDER BY m.full_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$association_id]);

    return $stmt->fetchAll();
}
?>
