<?php
session_start();

$messages = [
    'wrong'     => 'Wrong username or password.',
    'pending'   => 'Your account is still pending approval.',
    'suspended' => 'Your account is suspended.',
    'locked'    => 'Too many failed attempts. Login is locked.',
];
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - MOSAIC PDAO</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
               background: #1d4f86 url('assets/Background.png') left top / 100% 100% no-repeat fixed;
               display: flex; }
        .brand { flex: 1; }
        .logo { display: block; width: 170px; margin: 0 auto 12px; }
        .panel { width: 40%; margin: 20px; background: #fff; border-radius: 24px; padding: 40px;
                 display: flex; flex-direction: column; justify-content: center; align-items: center; }
        .content { width: 100%; max-width: 500px; flex: 1; display: flex; flex-direction: column; }
        .header { padding-top: 20px; }            /* distance of logo from the top */
        .form-area { margin-top: 45px; }          /* space between title and form */
        h2 { text-align: center; color: #1565c0; font-size: 36px; margin: 0; }
        label { display: block; font-size: 18px; font-weight: 600; color: #333; margin-bottom: 8px; }
        input { width: 100%; padding: 18px; margin-bottom: 22px; border: 2px solid #b0bec5; border-radius: 10px; font-size: 18px; font-family: inherit; }
        input:focus { border-color: #1565c0; outline: none; }
        button { width: 100%; padding: 19px; font-family: inherit; background: #1565c0; color: #fff; border: none; border-radius: 10px; font-size: 20px; font-weight: 700; cursor: pointer; }
        button:hover { background: #0d47a1; }
        .msg { padding: 12px; border-radius: 8px; text-align: center; font-weight: bold; margin-bottom: 20px; }
        .error { background: #ffebee; color: #c62828; }
        .success { background: #e8f5e9; color: #2e7d32; }
        .link { font-size: 17px; display: block; text-align: center; margin-top: 24px; color: #ad1457; font-weight: bold; text-decoration: none; }

        @media (max-width: 800px) {
            body { flex-direction: column; }
            .brand { flex: none; height: 140px; }
            .panel { width: auto; padding: 30px 20px; }
        }
    </style>
</head>
<body>
    <div class="brand"></div> <!-- logo and title are part of the background -->

    <div class="panel">
        <div class="content">
            <div class="header">
            <img src="assets/logo.png" alt="MOSAIC logo" class="logo">
            <h2>MOSAIC Login</h2>
            </div>

            <div class="form-area">

            <?php if (isset($messages[$error])) { ?>
                <div class="msg error"><?php echo $messages[$error]; ?></div>
            <?php } ?>

            <?php if (($_GET['registered'] ?? '') === 'pending') { ?>
                <div class="msg success">Registration sent. Please wait for approval.</div>
            <?php } ?>

            <form action="core/handleForms.php" method="POST">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>

                <button type="submit" name="loginBtn">Sign In</button>
            </form>

            <a href="register.php" class="link">Need an account? Register here.</a>
            </div>
        </div>
    </div>
</body>
</html>
