<?php
/**
 * File: core/config.php
 * Konfigurasi Database & System Timezone
 */

// Set Timezone wajib Asia/Jakarta
date_default_timezone_set('Asia/Jakarta');

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'sistem_absensi';
$db_user = 'root';
$db_pass = ''; // Default XAMPP password kosong

try {
    // Koneksi menggunakan PDO
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Aktifkan error mode exception
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Migrasi sederhana untuk kolom alasan pulang cepat pada tabel absensi
    $stmt_check = $pdo->query("SHOW COLUMNS FROM absensi LIKE 'alasan_pulang_cepat'");
    if ($stmt_check->fetch() === false) {
        $pdo->exec("ALTER TABLE absensi ADD COLUMN alasan_pulang_cepat TEXT NULL AFTER status_pulang");
    }
} catch (PDOException $e) {
    // Jika koneksi gagal, hentikan proses dan tampilkan error
    die("Koneksi database gagal: " . $e->getMessage());
}
