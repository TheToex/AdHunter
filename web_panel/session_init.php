<?php
/**
 * AdHunter Safe Session Initializer
 * Ensures the session save path exists, is writable, and starts the session safely without throwing header-blocking errors.
 */

if (session_status() === PHP_SESSION_NONE) {
    // List candidate session directories in order of preference
    $candidate_dirs = [
        '/var/www/sessions/adhunter',
        __DIR__ . '/../sessions/adhunter',
        __DIR__ . '/sessions/adhunter',
        sys_get_temp_dir() . '/adhunter_sessions'
    ];

    $chosen_dir = null;
    foreach ($candidate_dirs as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        if (is_dir($dir) && is_writable($dir)) {
            $chosen_dir = $dir;
            break;
        }
    }

    if ($chosen_dir) {
        @chmod($chosen_dir, 0777);
        session_save_path($chosen_dir);
    }

    ini_set('session.gc_maxlifetime', 259200);
    session_set_cookie_params([
        'lifetime' => 259200,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    @session_start();
}
