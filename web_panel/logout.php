<?php
session_save_path("/var/www/sessions/adhunter");
session_start();
session_unset();
session_destroy();
header("Location: login.php");
exit;
