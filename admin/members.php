<?php
session_start();
require_once '../core/dbConfig.php';
require_once '../core/models.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$currentUser = getUserByID($pdo, $_SESSION['user_id']);
// Payagan ang Admin (1) at Assistant (2)
if ($currentUser['role_id'] != 1 && $currentUser['role_id'] != 2) { header("Location: ../index.php"); exit(); }

// Check kung Admin para sa special buttons
$isAdmin = ($currentUser['role_id'] == 1);

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
if ($search) {
    $sql = "SELECT m.id, m.full_name, m.pwd_id_number, u.id as user_id, u.username, u.account_status, u.is_suspended, u.role_id, r.name as role_name, a.name as association_name 
            FROM Members m 
            JOIN Users u ON m.user_id = u.id 
            LEFT JOIN Roles r ON u.role_id = r.id
            LEFT JOIN Associations a ON m.association_id = a.id 
            WHERE m.full_name LIKE ? OR m.pwd_id_number LIKE ? 
            ORDER BY m.full_name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$search%", "%$search%"]);
    $members = $stmt->fetchAll();
} else {
    $sql = "SELECT m.id, m.full_name, m.pwd_id_number, u.id as user_id, u.username, u.account_status, u.is_suspended, u.role_id, r.name as role_name, a.name as association_name 
            FROM Members m 
            JOIN Users u ON m.user_id = u.id 
            LEFT JOIN Roles r ON u.role_id = r.id
            LEFT JOIN Associations a ON m.association_id = a.id 
            ORDER BY m.full_name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $members = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users - MOSAIC</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&display=swap');
        :root { --admin-dark: #003366; --admin-light: #2980b9; }
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f4f6f9; margin: 0; color: #333;}
        
        .top-bar { background-color: var(--admin-dark); color: white; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-family: 'Oswald', sans-serif; font-size: 24px; margin: 0; text-transform: uppercase; letter-spacing: 1px;}
        .top-actions { display: flex; gap: 15px; align-items: center; }
        .top-actions .icon { font-size: 20px; color: white; text-decoration: none; }
        .btn-logout { background-color: #c62828; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 13px;}

        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: var(--admin-dark); text-decoration: none; font-weight: bold; font-size: 14px; }
        h2 { font-family: 'Oswald', sans-serif; font-size: 28px; color: var(--admin-dark); margin-bottom: 20px; border-left: 5px solid var(--admin-dark); padding-left: 15px; text-transform: uppercase;}
        
        .create-box { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 30px; border-top: 4px solid var(--admin-light); }
        .create-box h3 { font-family: 'Oswald', sans-serif; font-size: 20px; color: var(--admin-dark); margin-top: 0; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px;}
        .form-row { display: flex; gap: 15px; flex-wrap: wrap; }
        .form-group { flex: 1; min-width: 200px; margin-bottom: 15px; }
        .form-group label { display: block; font-weight: bold; font-size: 14px; margin-bottom: 5px; color: #333;}
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; box-sizing: border-box;}
        .btn-create { background-color: var(--admin-dark); color: white; padding: 10px 20px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; transition: 0.2s; margin-top: 5px;}
        .btn-create:hover { background-color: #002244; }

        .filter-box { background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; display: flex; gap: 10px; }
        .filter-box input { flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        .btn-filter { background-color: var(--admin-dark); color: white; padding: 10px 20px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }

        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05);}
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background-color: #f8f9fa; color: var(--admin-dark); text-transform: uppercase; font-size: 12px; font-weight: bold; letter-spacing: 0.5px;}
        tr:hover { background-color: #f8fbff; }
        
        .status-active { color: #155724; font-weight: bold; }
        .status-suspended { color: #c62828; font-weight: bold; }
        
        /* ROLE BADGES */
        .role-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: bold; text-transform: uppercase; display: inline-block; }
        .role-admin { background-color: #003366; color: white; }
        .role-assistant { background-color: #2980b9; color: white; }
        .role-president { background-color: #d35400; color: white; }
        .role-member { background-color: #7f8c8d; color: white; }
        
        /* BUTTONS */
        .btn-suspend { background-color: #c62828; color: white; padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: bold; border:none; cursor:pointer; }
        .btn-unsuspend { background-color: #155724; color: white; padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: bold; border:none; cursor:pointer;}
        .btn-delete { background-color: #7f0000; color: white; padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: bold; border:none; cursor:pointer; margin-left: 5px;}
        .btn-edit { background-color: #f0ad4e; color: white; padding: 6px 12px; text-decoration: none; border-radius: 4px; font-size: 12px; font-weight: bold; display:inline-block; margin-left: 5px;}
    </style>
</head>
<body>
    <div class="top-bar">
        <h1>Manage Users</h1>
        <div class="top-actions">
            <a href="../notifications.php" class="icon"><i class="fa-solid fa-bell"></i></a>
            <a href="../core/handleForms.php?logout=1" class="btn-logout">Logout</a>
        </div>
    </div>

    <div class="container">
        <?php 
            $back_link = ($isAdmin) ? 'index.php' : 'officer_dashboard.php';
        ?>
        <a href="<?php echo $back_link; ?>" class="back-link">&larr; BACK TO DASHBOARD</a>
        <h2>User Management</h2>
        
        <!-- CREATE ASSISTANT FORM (ADMIN ONLY) -->
        <?php if ($isAdmin) { ?>
        <div class="create-box">
            <h3>Create PDAO Assistant Account</h3>
            <?php if(isset($_GET['success']) && $_GET['success'] == 'assistant_created') { echo "<p style='color: green; font-weight: bold;'>Assistant account created successfully!</p>"; } ?>
            <form action="../core/handleForms.php" method="POST" class="form-row">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div style="display:flex; align-items:flex-end; margin-bottom:15px;">
                    <button type="submit" name="createAssistantBtn" class="btn-create">Create Account</button>
                </div>
            </form>
        </div>
        <?php } ?>

        <!-- SEARCH -->
        <div class="filter-box">
            <form action="members.php" method="GET" style="display:flex; gap:10px; width:100%;">
                <input type="text" name="search" placeholder="Search by Name or PWD ID..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn-filter">Search</button>
            </form>
        </div>

        <!-- USER TABLE -->
        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Full Name</th><th>Username</th><th>Role</th><th>Barangay</th><th>Status</th>
                    <?php if ($isAdmin) { ?><th>Action</th><?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($members as $row) { 
                    $roleClass = 'role-member';
                    if ($row['role_id'] == 1) $roleClass = 'role-admin';
                    elseif ($row['role_id'] == 2) $roleClass = 'role-assistant';
                    elseif ($row['role_id'] == 3) $roleClass = 'role-president';
                ?>
                <tr>
                    <td><?php echo $row['user_id']; ?></td>
                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                    <td><span class="role-badge <?php echo $roleClass; ?>"><?php echo htmlspecialchars($row['role_name']); ?></span></td>
                    <td><?php echo htmlspecialchars($row['association_name'] ?? 'N/A'); ?></td>
                    <td>
                        <?php if ($row['is_suspended'] == 1) { ?>
                            <span class="status-suspended">Suspended</span>
                        <?php } else { ?>
                            <span class="status-active">Active</span>
                        <?php } ?>
                    </td>
                    <?php if ($isAdmin) { ?>
                    <td>
                        <!-- SUSPEND / UNSUSPEND (ADMIN ONLY) -->
                        <form action="../core/handleForms.php" method="POST" style="display:inline;">
                            <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                            <?php if ($row['is_suspended'] == 1) { ?>
                                <button type="submit" name="unsuspendBtn" class="btn-unsuspend">Unsuspend</button>
                            <?php } else { ?>
                                <button type="submit" name="suspendBtn" class="btn-suspend">Suspend</button>
                            <?php } ?>
                        </form>
                        
                        <!-- DELETE (ADMIN ONLY) -->
                        <form action="../core/handleForms.php" method="POST" style="display:inline;" onsubmit="return confirm('PERMANENTLY delete this user? This cannot be undone.');">
                            <input type="hidden" name="delete_user_id" value="<?php echo $row['user_id']; ?>">
                            <button type="submit" name="deleteUserBtn" class="btn-delete">Delete</button>
                        </form>

                        <a href="edit-member.php?id=<?php echo $row['id']; ?>" class="btn-edit">Edit</a>
                    </td>
                    <?php } ?>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</body>
</html>
