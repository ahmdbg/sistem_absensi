<?php
/**
 * File: pegawai/absen_pulang.php
 * Proses Pencatatan Absen Pulang Pegawai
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
        // 1. Ambil data jam kerja khususnya jam pulang
        $stmt_jk = $pdo->query("SELECT jam_pulang FROM jam_kerja LIMIT 1");
        $jk = $stmt_jk->fetch();

        if (!$jk) {
            $_SESSION['flash_msg'] = [
                'type' => 'error',
                'text' => 'Pengaturan jam kerja tidak ditemukan.'
            ];
            header("Location: dashboard.php");
            exit;
        }

        // 2. Kalkulasi ketepatan waktu pulang
        $jam_pulang_timestamp = strtotime($jk['jam_pulang']);
        $jam_absen_timestamp = strtotime($jam_absen);

        // Jika jam absen pulang kurang dari jam pulang terjadwal, maka berstatus pulang cepat
        $status_pulang = 'tepat_waktu';
        $alasan_pulang_cepat = null;
        if ($jam_absen_timestamp < $jam_pulang_timestamp) {
            $status_pulang = 'pulang_cepat';
            $alasan_pulang_cepat = trim($_POST['alasan_pulang_cepat'] ?? '');
            if ($alasan_pulang_cepat === '') {
                $_SESSION['flash_msg'] = [
                    'type' => 'error',
                    'text' => 'Alasan pulang cepat wajib diisi ketika Anda memilih pulang sebelum jam kerja berakhir.'
                ];
                header("Location: dashboard.php");
                exit;
            }
        }

        // 3. Pastikan sudah absen masuk hari ini dan belum absen pulang
        $stmt_cek = $pdo->prepare("SELECT id, jam_absen_masuk, jam_absen_pulang FROM absensi WHERE user_id = :user_id AND tanggal = :tanggal LIMIT 1");
        $stmt_cek->execute([
            ':user_id' => $user_id,
            ':tanggal' => $tanggal_hari_ini
        ]);
        $existing = $stmt_cek->fetch();

        if (!$existing) {
            $_SESSION['flash_msg'] = [
                'type' => 'error',
                'text' => 'Anda tidak bisa absen pulang karena belum melakukan absen masuk hari ini.'
            ];
        } elseif ($existing['jam_absen_pulang'] !== null) {
            $_SESSION['flash_msg'] = [
                'type' => 'error',
                'text' => 'Anda sudah merekam absen pulang hari ini.'
            ];
        } else {
            // 4. Lakukan pembaruan (UPDATE) kolom pulang
            $stmt_update = $pdo->prepare("
                UPDATE absensi 
                SET jam_absen_pulang = :jam_absen, status_pulang = :status_pulang, alasan_pulang_cepat = :alasan_pulang_cepat
                WHERE id = :id
            ");
            $stmt_update->execute([
                ':jam_absen' => $jam_absen,
                ':status_pulang' => $status_pulang,
                ':alasan_pulang_cepat' => $alasan_pulang_cepat,
                ':id' => $existing['id']
            ]);

            $_SESSION['flash_msg'] = [
                'type' => 'success',
                'text' => 'Absen pulang berhasil disimpan pada pukul ' . date('H:i', strtotime($jam_absen)) . ' WIB. Status: ' . strtoupper(str_replace('_', ' ', $status_pulang))
            ];
        }
    } catch (PDOException $e) {
        $_SESSION['flash_msg'] = [
            'type' => 'error',
            'text' => 'Terjadi kesalahan database: ' . $e->getMessage()
        ];
    }
} else {
    $_SESSION['flash_msg'] = [
        'type' => 'error',
        'text' => 'Akses langsung ditolak.'
    ];
}

header("Location: dashboard.php");
exit;
