<?php
/**
 * File: pegawai/proses_izin.php
 * Memproses Pengajuan Izin Baru dari Pegawai
 */

require_once '../core/config.php';
require_once '../core/auth.php';

// Pastikan hanya diakses pegawai
require_pegawai('../');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $jenis_izin = isset($_POST['jenis_izin']) ? trim($_POST['jenis_izin']) : '';
    $tanggal_mulai = isset($_POST['tanggal_mulai']) ? trim($_POST['tanggal_mulai']) : '';
    $tanggal_selesai = isset($_POST['tanggal_selesai']) ? trim($_POST['tanggal_selesai']) : '';
    $keterangan = isset($_POST['keterangan']) ? trim($_POST['keterangan']) : '';

    // Validasi parameter
    if (empty($jenis_izin) || empty($tanggal_mulai) || empty($tanggal_selesai) || empty($keterangan)) {
        $_SESSION['flash_msg'] = [
            'type' => 'error',
            'text' => 'Seluruh kolom formulir pengajuan izin wajib diisi.'
        ];
        header("Location: izin.php");
        exit;
    }

    // Validasi rentang tanggal
    if (strtotime($tanggal_selesai) < strtotime($tanggal_mulai)) {
        $_SESSION['flash_msg'] = [
            'type' => 'error',
            'text' => 'Tanggal selesai tidak boleh mendahului tanggal mulai.'
        ];
        header("Location: izin.php");
        exit;
    }

    try {
        // Simpan ke tabel pengajuan_izin dengan status_approval = 'pending'
        $stmt = $pdo->prepare("
            INSERT INTO pengajuan_izin (user_id, jenis_izin, tanggal_mulai, tanggal_selesai, keterangan, status_approval) 
            VALUES (:user_id, :jenis_izin, :tanggal_mulai, :tanggal_selesai, :keterangan, 'pending')
        ");
        $stmt->execute([
            ':user_id' => $user_id,
            ':jenis_izin' => $jenis_izin,
            ':tanggal_mulai' => $tanggal_mulai,
            ':tanggal_selesai' => $tanggal_selesai,
            ':keterangan' => $keterangan
        ]);

        $_SESSION['flash_msg'] = [
            'type' => 'success',
            'text' => 'Pengajuan izin berhasil dikirim. Silakan tunggu konfirmasi admin.'
        ];
    } catch (PDOException $e) {
        $_SESSION['flash_msg'] = [
            'type' => 'error',
            'text' => 'Gagal memproses pengajuan izin: ' . $e->getMessage()
        ];
    }
} else {
    $_SESSION['flash_msg'] = [
        'type' => 'error',
        'text' => 'Akses langsung tidak diperbolehkan.'
    ];
}

header("Location: izin.php");
exit;
