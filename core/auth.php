<?php
/**
 * File: core/auth.php
 * Autentikasi & Otorisasi Pengguna Berbasis Session
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Cek apakah user sudah login, jika belum redirect ke index.php
 * Parameter $path_to_root digunakan untuk menyesuaikan tingkat folder (default '../' jika dipanggil dari subfolder)
 */
function require_login($path_to_root = '../') {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . $path_to_root . "index.php");
        exit;
    }
}

/**
 * Proteksi halaman khusus Admin
 */
function require_admin($path_to_root = '../') {
    require_login($path_to_root);
    if ($_SESSION['role'] !== 'admin') {
        // Jika bukan admin, tendang ke dashboard pegawai
        header("Location: " . $path_to_root . "pegawai/dashboard.php");
        exit;
    }
}

/**
 * Proteksi halaman khusus Pegawai / Guru
 */
function require_pegawai($path_to_root = '../') {
    require_login($path_to_root);
    if ($_SESSION['role'] !== 'pegawai') {
        // Jika bukan pegawai, tendang ke dashboard admin
        header("Location: " . $path_to_root . "admin/dashboard.php");
        exit;
    }
}

/**
 * Mendapatkan detail session user yang login
 */
function get_logged_user() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'nama_lengkap' => $_SESSION['nama_lengkap'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? null,
    ];
}
