<?php
/**
 * File: logout.php
 * Logout Pengguna, membersihkan semua session
 */

require_once 'core/auth.php';

// Bersihkan seluruh data session
$_SESSION = [];

// Jika menggunakan cookie session, hapus cookie tersebut
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Hancurkan session
session_destroy();

// Redirect ke halaman login utama
header("Location: index.php");
exit;
