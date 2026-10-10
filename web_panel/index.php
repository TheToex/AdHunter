<?php
session_save_path("/var/www/sessions/adhunter");
ini_set('session.gc_maxlifetime', 259200);
session_set_cookie_params(259200);
session_start();
if (isset($_SESSION["logged_in"]) && $_SESSION["logged_in"] === true) {
    header("Location: /dashboard/index.php");
} else {
    header("Location: /login.php");
}
exit();
?>