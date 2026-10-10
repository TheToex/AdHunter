<?php
session_save_path("/var/www/sessions/adhunter");
ini_set('session.gc_maxlifetime', 259200);
session_set_cookie_params(259200);
session_start();

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: /dashboard/index.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    require 'db.php';
    
    $stmt = $pdo->prepare('SELECT id, password FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['logged_in'] = true;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $username;
        $_SESSION['last_activity'] = time();
        setcookie(session_name(), session_id(), time() + 259200, "/");
        header("Location: /dashboard/index.php");
        exit();
    } else {
        $error = "نام کاربری یا رمز عبور اشتباه است!";
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"/>
    <title>Simorix AdHunter</title>
    <link rel="stylesheet" href="dashboard/assets/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-logo">
                <img src="dashboard/assets/logo.svg" width="100" height="100" alt="Logo" style="filter: drop-shadow(0 0 10px rgba(0,240,255,0.5));">
            </div>
            <h2 class="noselect" style="font-family: 'Courier New', Courier, monospace; letter-spacing: 1px; margin-bottom: 35px; font-weight: bold; font-size: 22px;">SIMORIX ADHUNTER</h2>
            <?php if($error): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
            <?php if(isset($_GET['msg']) && $_GET['msg']=='timeout'): ?><div class="error">به دلیل عدم فعالیت، نشست شما پایان یافت. لطفا مجددا وارد شوید.</div><?php endif; ?>
            <form method="POST">
                <input type="text" name="username" placeholder="نام کاربری" required>
                <input type="password" name="password" placeholder="رمز عبور" required>
                <button type="submit">ورود به سیستم</button>
            </form>
        </div>
    </div>
</body>
</html>
