<?php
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

// Fetch all PENDING users (For the Officer Dashboard)
function getPendingUsers($pdo) {
    $sql = "SELECT u.*, r.name as role_name FROM Users u 
            JOIN Roles r ON u.role_id = r.id 
            WHERE u.account_status = 'Pending'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}
?>
