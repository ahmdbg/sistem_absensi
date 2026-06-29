<?php
/**
 * File: admin/proses_persetujuan.php
 * Memproses Tindakan Persetujuan / Penolakan Izin Pegawai
 */

require_once '../core/config.php';
require_once '../core/auth.php';

// Pastikan hanya diakses admin
require_admin('../');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $action = isset($_POST['action']) ? trim($_POST['action']) : '';

    if ($id <= 0 || !in_array($action, ['setujui', 'tolak'])) {
        $_SESSION['flash_msg'] = [
            'type' => 'error',
            'text' => 'Parameter tindakan tidak valid.'
        ];
        header("Location: persetujuan.php");
        exit;
    }

    try {
        // Mulai database transaction untuk menjamin data integratif (atomic)
        $pdo->beginTransaction();

        // 1. Ambil detail pengajuan izin untuk validasi
        $stmt_get = $pdo->prepare("SELECT user_id, tanggal_mulai, tanggal_selesai, status_approval FROM pengajuan_izin WHERE id = :id LIMIT 1");
        $stmt_get->execute([':id' => $id]);
        $izin = $stmt_get->fetch();

        if (!$izin) {
            $pdo->rollBack();
            $_SESSION['flash_msg'] = [
                'type' => 'error',
                'text' => 'Data pengajuan izin tidak ditemukan.'
            ];
            header("Location: persetujuan.php");
            exit;
        }

        if ($izin['status_approval'] !== 'pending') {
            $pdo->rollBack();
            $_SESSION['flash_msg'] = [
                'type' => 'error',
                'text' => 'Pengajuan izin ini sudah pernah diproses sebelumnya.'
            ];
            header("Location: persetujuan.php");
            exit;
        }

        if ($action === 'setujui') {
            // 2. Update status pengajuan izin jadi 'disetujui'
            $stmt_update = $pdo->prepare("UPDATE pengajuan_izin SET status_approval = 'disetujui' WHERE id = :id");
            $stmt_update->execute([':id' => $id]);

            // 3. Buat otomatis data absensi kosong/izin untuk rentang tanggal tersebut
            $start = new DateTime($izin['tanggal_mulai']);
            $end = new DateTime($izin['tanggal_selesai']);
            $end->modify('+1 day'); // Menginklusifkan tanggal selesai

            $interval = new DateInterval('P1D');
            $period = new DatePeriod($start, $interval, $end);

            $stmt_absensi = $pdo->prepare("
                INSERT INTO absensi (user_id, tanggal, jam_absen_masuk, jam_absen_pulang, status_masuk, status_pulang) 
                VALUES (:user_id, :tanggal, NULL, NULL, 'izin', 'belum_absen')
                ON DUPLICATE KEY UPDATE status_masuk = 'izin'
            ");

            foreach ($period as $date) {
                $tanggal_izin = $date->format('Y-m-d');
                $stmt_absensi->execute([
                    ':user_id' => $izin['user_id'],
                    ':tanggal' => $tanggal_izin
                ]);
            }

            // Commit perubahan jika sukses
            $pdo->commit();
            $_SESSION['flash_msg'] = [
                'type' => 'success',
                'text' => 'Pengajuan izin berhasil DISETUJUI dan sistem telah otomatis membuat log absensi izin pegawai.'
            ];

        } else {
            // Jika ditolak, cukup update status saja
            $stmt_update = $pdo->prepare("UPDATE pengajuan_izin SET status_approval = 'ditolak' WHERE id = :id");
            $stmt_update->execute([':id' => $id]);

            $pdo->commit();
            $_SESSION['flash_msg'] = [
                'type' => 'success',
                'text' => 'Pengajuan izin telah berhasil DITOLAK.'
            ];
        }

    } catch (Exception $e) {
        // Rollback jika ada kegagalan query
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_msg'] = [
            'type' => 'error',
            'text' => 'Gagal memproses persetujuan: ' . $e->getMessage()
        ];
    }
} else {
    $_SESSION['flash_msg'] = [
        'type' => 'error',
        'text' => 'Metode akses tidak sah.'
    ];
}

header("Location: persetujuan.php");
exit;
