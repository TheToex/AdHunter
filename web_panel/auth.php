<?php
ini_set('session.gc_maxlifetime', 86400);
session_set_cookie_params(86400);
session_start();

$timeout_duration = 86400; // 24 hours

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
