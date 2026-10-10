<?php
session_save_path("/var/www/sessions/adhunter");
ini_set('session.gc_maxlifetime', 259200);
session_set_cookie_params(259200);
session_start();

$timeout_duration = 259200; // 24 hours

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: /login.php");
    exit();
}

if (isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > $timeout_duration) {
        session_unset();
        session_destroy();
        header("Location: /login.php?msg=timeout");
        exit();
    }
}

// Update last activity to extend session
$_SESSION['last_activity'] = time();
setcookie(session_name(), session_id(), time() + $timeout_duration, "/");
?>
