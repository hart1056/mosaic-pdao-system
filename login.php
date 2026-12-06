<?php
session_start();
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role_id'] == 1 || $_SESSION['role_id'] == 2) {
        header("Location: admin/index.php");
    } else {
        header("Location: index.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - MOSAIC PDAO</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: linear-gradient(135deg, #e3f2fd 0%, #fce4ec 100%); display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: #ffffff; padding: 50px 40px; border-radius: 15px; box-shadow: 0 8px 20px rgba(0,0,0,0.1); width: 100%; max-width: 400px; border-top: 6px solid #1565c0; }
        h2 { text-align: center; color: #1565c0; font-size: 28px; margin-bottom: 30px; margin-top: 0; }
        label { font-size: 18px; color: #333; font-weight: bold; display: block; margin-bottom: 8px; }
        input { width: 100%; padding: 15px; margin-bottom: 20px; border: 2px solid #b0bec5; border-radius: 8px; box-sizing: border-box; font-size: 18px; }
        input:focus { border-color: #1565c0; outline: none; }
        button { width: 100%; padding: 18px; background-color: #1565c0; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 20px; font-weight: bold; }
        button:hover { background-color: #0d47a1; }
        .error { color: #c62828; background-color: #ffebee; padding: 15px; border-radius: 8px; text-align: center; font-size: 16px; margin-bottom: 20px; font-weight: bold; }
        .success { color: #2e7d32; background-color: #e8f5e9; padding: 15px; border-radius: 8px; text-align: center; font-size: 16px; margin-bottom: 20px; font-weight: bold; }
        .link { text-align: center; margin-top: 25px; display: block; font-size: 16px; color: #ad1457; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>MOSAIC Login</h2>
        
        <?php 
        if(isset($_GET['error'])) { 
            if ($_GET['error'] == 'suspended') { echo "<div class='error'>Your account is suspended.</div>"; }
            elseif ($_GET['error'] == 'pending') { echo "<div class='error'>Your account is pending approval.</div>"; }
            elseif ($_GET['error'] == 'locked') { echo "<div class='error'>Too many failed attempts. Please wait and try again later.</div>"; }
            else { echo "<div class='error'>Incorrect username or password.</div>"; }
        } 
        if(isset($_GET['registered']) && $_GET['registered'] == 'pending') {
            echo "<div class='success'>Registration successful! Your account is pending approval.</div>";
        }
        ?>
        
        <form action="core/handleForms.php" method="POST">
            <label>Username</label>
            <input type="text" name="username" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <button type="submit" name="loginBtn">Sign In</button>
        </form>
        <a href="register.php" class="link">Need an account? Register here.</a>
    </div>
</body>
</html>
