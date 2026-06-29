<?php
/**
 * File: pegawai/absen_masuk.php
 * Proses Pencatatan Absen Masuk Pegawai
 */

require_once '../core/config.php';
require_once '../core/auth.php';

// Pastikan hanya diakses pegawai
require_pegawai('../');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $tanggal_hari_ini = date('Y-m-d');
    $jam_absen = date('H:i:s');

    try {
        // 1. Ambil aturan jam kerja dan toleransi
        $stmt_jk = $pdo->query("SELECT jam_masuk, toleransi_keterlambatan FROM jam_kerja LIMIT 1");
        $jk = $stmt_jk->fetch();

        if (!$jk) {
            $_SESSION['flash_msg'] = [
                'type' => 'error',
                'text' => 'Pengaturan jam kerja tidak ditemukan di database.'
            ];
            header("Location: dashboard.php");
            exit;
        }

        // 2. Kalkulasi ketepatan waktu masuk
        $jam_masuk_timestamp = strtotime($jk['jam_masuk']);
        $toleransi_detik = (int)$jk['toleransi_keterlambatan'] * 60;
        $batas_masuk_timestamp = $jam_masuk_timestamp + $toleransi_detik;
        $jam_absen_timestamp = strtotime($jam_absen);

        // Jika jam absen melebihi jam masuk ditambah toleransi, maka berstatus terlambat
        $status_masuk = 'hadir';
        if ($jam_absen_timestamp > $batas_masuk_timestamp) {
            $status_masuk = 'terlambat';
        }

        // 3. Pastikan belum ada absensi atau izin untuk hari ini
        $stmt_cek = $pdo->prepare("SELECT id, status_masuk FROM absensi WHERE user_id = :user_id AND tanggal = :tanggal LIMIT 1");
        $stmt_cek->execute([
            ':user_id' => $user_id,
            ':tanggal' => $tanggal_hari_ini
        ]);
        $existing = $stmt_cek->fetch();

        if ($existing) {
            if ($existing['status_masuk'] === 'izin') {
                $_SESSION['flash_msg'] = [
                    'type' => 'error',
                    'text' => 'Hari ini Anda telah disetujui izin/cuti. Tidak perlu absen masuk.'
                ];
            } else {
                $_SESSION['flash_msg'] = [
                    'type' => 'error',
                    'text' => 'Anda sudah merekam absen masuk untuk hari ini.'
                ];
            }
        } else {
            // 4. Lakukan penyimpanan absensi masuk
            $stmt_insert = $pdo->prepare("
                INSERT INTO absensi (user_id, tanggal, jam_absen_masuk, status_masuk, status_pulang) 
                VALUES (:user_id, :tanggal, :jam_absen, :status_masuk, 'belum_absen')
            ");
            $stmt_insert->execute([
                ':user_id' => $user_id,
                ':tanggal' => $tanggal_hari_ini,
                ':jam_absen' => $jam_absen,
                ':status_masuk' => $status_masuk
            ]);

            $_SESSION['flash_msg'] = [
                'type' => 'success',
                'text' => 'Absen masuk berhasil disimpan pada pukul ' . date('H:i', strtotime($jam_absen)) . ' WIB. Status: ' . strtoupper($status_masuk)
            ];
        }
    } catch (PDOException $e) {
        $_SESSION['flash_msg'] = [
            'type' => 'error',
            'text' => 'Sistem database bermasalah: ' . $e->getMessage()
        ];
    }
} else {
    $_SESSION['flash_msg'] = [
        'type' => 'error',
        'text' => 'Akses langsung tidak diizinkan.'
    ];
}

header("Location: dashboard.php");
exit;
