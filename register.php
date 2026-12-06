<?php
session_start();
require_once 'core/dbConfig.php';

$assoc_sql = "SELECT * FROM Associations ORDER BY name ASC";
$assoc_stmt = $pdo->prepare($assoc_sql);
$assoc_stmt->execute();
$associations = $assoc_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - MOSAIC PDAO</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: linear-gradient(135deg, #e3f2fd 0%, #fce4ec 100%); display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 20px; }
        .register-box { background: #ffffff; padding: 40px; border-radius: 15px; box-shadow: 0 8px 20px rgba(0,0,0,0.1); width: 100%; max-width: 450px; border-top: 6px solid #ad1457; }
        h2 { text-align: center; color: #ad1457; font-size: 26px; margin-bottom: 20px; margin-top: 0; }
        label { font-size: 16px; color: #333; font-weight: bold; display: block; margin-bottom: 5px; }
        input, select { width: 100%; padding: 12px; margin-bottom: 15px; border: 2px solid #b0bec5; border-radius: 8px; box-sizing: border-box; font-size: 16px; }
        input:focus, select:focus { border-color: #ad1457; outline: none; }
        button { width: 100%; padding: 15px; background-color: #ad1457; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 18px; font-weight: bold; }
        button:hover { background-color: #880e4f; }
        .error { color: #c62828; background-color: #ffebee; padding: 15px; border-radius: 8px; text-align: center; font-size: 16px; margin-bottom: 20px; font-weight: bold; }
        .link { text-align: center; margin-top: 20px; display: block; font-size: 16px; color: #1565c0; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <div class="register-box">
        <h2>Create an Account</h2>
        
        <?php if(isset($_GET['error']) && $_GET['error'] == 'username_taken') { echo "<div class='error'>Username is already taken.</div>"; } ?>
        
        <form action="core/handleForms.php" method="POST">
            <label>Full Name</label>
            <input type="text" name="full_name" required>
            <label>Username</label>
            <input type="text" name="username" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <label>PWD ID Number</label>
            <input type="text" name="pwd_id_number" required>
            <label>Barangay Association</label>
            <select name="association_id" required>
                <option value="">-- Select your Barangay --</option>
                <?php foreach ($associations as $assoc) { ?>
                    <option value="<?php echo $assoc['id']; ?>"><?php echo htmlspecialchars($assoc['name']); ?></option>
                <?php } ?>
            </select>
            <button type="submit" name="registerBtn">Register Account</button>
        </form>
        <a href="login.php" class="link">Already have an account? Log in here.</a>
    </div>
</body>
</html>
