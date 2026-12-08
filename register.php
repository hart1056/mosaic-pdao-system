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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register - MOSAIC PDAO</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px;
               font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
               background: #b03a6b url('assets/register-bg.png') center / 100% 100% no-repeat fixed; }
        .panel { width: 100%; max-width: 480px; background: #fff; border-radius: 24px; padding: 24px 36px;
                 box-shadow: 0 20px 60px rgba(0,0,0,0.55), 0 0 0 6px rgba(255,255,255,0.35); }
        .content { width: 100%; }
        .logo { display: block; width: 90px; margin: 0 auto 6px; }
        h2 { text-align: center; color: #ad1457; font-size: 30px; margin: 0 0 18px; }
        label { display: block; font-size: 15px; font-weight: 600; color: #333; margin-bottom: 5px; }
        input, select { width: 100%; padding: 11px 14px; margin-bottom: 12px; border: 2px solid #b0bec5; border-radius: 10px; font-size: 16px; font-family: inherit; background: #fff; }
        input:focus, select:focus { border-color: #ad1457; outline: none; }
        button { width: 100%; padding: 14px; margin-top: 6px; background: #ad1457; color: #fff; border: none; border-radius: 10px; font-size: 18px; font-weight: 700; font-family: inherit; cursor: pointer; }
        button:hover { background: #880e4f; }
        .error { background: #ffebee; color: #c62828; padding: 10px; border-radius: 8px; text-align: center; font-weight: 600; margin-bottom: 12px; }
        .link { display: block; text-align: center; margin-top: 14px; color: #1565c0; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
    <div class="panel">
        <div class="content">
            <img src="assets/logo.png" alt="MOSAIC logo" class="logo">
            <h2>Create an Account</h2>

            <?php if (isset($_GET['error']) && $_GET['error'] == 'username_taken') { ?>
                <div class="error">Username is already taken.</div>
            <?php } ?>

            <form action="core/handleForms.php" method="POST">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" required>

                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>

                <label for="pwd_id_number">PWD ID Number</label>
                <input type="text" id="pwd_id_number" name="pwd_id_number" required>

                <label for="association_id">Barangay Association</label>
                <select id="association_id" name="association_id" required>
                    <option value="">-- Select your Barangay --</option>
                    <?php foreach ($associations as $assoc) { ?>
                        <option value="<?php echo $assoc['id']; ?>"><?php echo htmlspecialchars($assoc['name']); ?></option>
                    <?php } ?>
                </select>

                <button type="submit" name="registerBtn">Register Account</button>
            </form>

            <a href="login.php" class="link">Already have an account? Log in here.</a>
        </div>
    </div>
</body>
</html>
