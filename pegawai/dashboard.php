<?php

/**
 * File: pegawai/dashboard.php
 * Dashboard Utama untuk Pegawai / Guru
 */

require_once '../core/config.php';
require_once '../core/auth.php';

// Proteksi halaman: Wajib pegawai (lewat session)
require_pegawai('../');

$user = get_logged_user();
$user_id = $user['id'];
$hari_ini = date('Y-m-d');

// 1. Ambil data jam kerja dari database
try {
    $stmt_jk = $pdo->query("SELECT * FROM jam_kerja LIMIT 1");
    $jam_kerja = $stmt_jk->fetch();
} catch (PDOException $e) {
    die("Gagal mengambil konfigurasi jam kerja: " . $e->getMessage());
}

// 2. Cek status absensi hari ini
$absen_hari_ini = null;
try {
    $stmt_absen = $pdo->prepare("SELECT * FROM absensi WHERE user_id = :user_id AND tanggal = :tanggal LIMIT 1");
    $stmt_absen->execute([
        ':user_id' => $user_id,
        ':tanggal' => $hari_ini
    ]);
    $absen_hari_ini = $stmt_absen->fetch();
} catch (PDOException $e) {
    die("Gagal memproses pengecekan absensi: " . $e->getMessage());
}

// 3. Ambil riwayat absensi bulan berjalan
$riwayat_absen = [];
try {
    $bulan_berjalan = date('Y-m');
    $stmt_riwayat = $pdo->prepare("
        SELECT * FROM absensi 
        WHERE user_id = :user_id AND DATE_FORMAT(tanggal, '%Y-%m') = :bulan 
        ORDER BY tanggal DESC
    ");
    $stmt_riwayat->execute([
        ':user_id' => $user_id,
        ':bulan' => $bulan_berjalan
    ]);
    $riwayat_absen = $stmt_riwayat->fetchAll();
} catch (PDOException $e) {
    die("Gagal mengambil riwayat absensi: " . $e->getMessage());
}

// Helper untuk format tanggal Indonesia
function tanggal_indonesia($tanggal)
{
    $hari = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];
    $bulan = [
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    ];
    $timestamp = strtotime($tanggal);
    $hari_en = date('l', $timestamp);
    $hari_id = $hari[$hari_en] ?? $hari_en;
    $tgl = date('d', $timestamp);
    $bln = (int)date('m', $timestamp);
    $thn = date('Y', $timestamp);
    return "$hari_id, $tgl {$bulan[$bln]} $thn";
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Absensi - Dashboard Pegawai</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans min-h-screen text-slate-800 flex flex-col md:flex-row">

    <!-- Mobile Header -->
    <header class="md:hidden bg-slate-900 text-white flex items-center justify-between px-6 py-4 border-b border-slate-800">
        <div class="flex items-center gap-2">
            <span class="text-blue-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
            <span class="font-bold text-sm tracking-wider">PORTAL ABSENSI</span>
        </div>
        <button id="mobileMenuBtn" class="text-slate-400 hover:text-white focus:outline-none">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </header>

    <!-- Sidebar Menu (Desktop & Mobile) -->
    <aside id="sidebar" class="hidden md:flex flex-col w-full md:w-64 bg-slate-900 text-slate-300 min-h-screen border-r border-slate-800 shadow-xl shrink-0">
        <!-- Logo Header -->
        <div class="hidden md:flex items-center gap-3 px-6 py-5 border-b border-slate-800">
            <div class="p-1.5 bg-blue-600 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <span class="font-bold text-white text-base leading-none block">PORTAL ABSENSI</span>
                <span class="text-[10px] text-slate-400 font-medium tracking-wide">ROLE: PEGAWAI / GURU</span>
            </div>
        </div>

        <!-- Profil Singkat -->
        <div class="px-6 py-6 border-b border-slate-800 bg-slate-950/40">
            <p class="text-xs text-slate-500 font-medium uppercase tracking-wider">Selamat Datang,</p>
            <h3 class="text-white font-bold mt-1 text-sm truncate"><?php echo htmlspecialchars($user['nama_lengkap']); ?></h3>
            <p class="text-xs text-slate-400 truncate mt-0.5"><?php echo htmlspecialchars($user['email']); ?></p>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold rounded-xl bg-blue-600 text-white shadow-lg shadow-blue-500/20 transition-all duration-150">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                Dashboard
            </a>
            <a href="izin.php" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-xl text-slate-400 hover:bg-slate-800 hover:text-white transition-all duration-150">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Pengajuan Izin
            </a>
            <!-- Logout Area -->
            <div class="p-4 border-t border-slate-800">
                <a href="../logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar?')" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-xl text-red-400 hover:bg-red-500/10 hover:text-red-300 transition-all duration-150">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Logout / Keluar
                </a>
            </div>
        </nav>

    </aside>

    <!-- Main Content Panel -->
    <main class="flex-1 p-6 md:p-10">
        <!-- Breadcrumb / Header Row -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Dashboard Presensi</h1>
                <p class="text-slate-500 text-sm">Selamat bekerja! Pantau status kehadiran Anda di sini.</p>
            </div>
            <!-- Live Date & Clock Card -->
            <div class="bg-white rounded-2xl px-6 py-4 shadow-sm border border-slate-100 flex items-center gap-4">
                <div class="p-3 bg-blue-50 text-blue-600 rounded-xl">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <div>
                    <p class="text-[11px] text-slate-400 uppercase tracking-wider font-semibold">Waktu (Asia/Jakarta)</p>
                    <p class="text-slate-800 font-bold text-sm leading-none mt-1"><?php echo tanggal_indonesia($hari_ini); ?></p>
                    <p id="live-clock" class="text-blue-600 font-extrabold text-lg mt-1 tracking-wider">00:00:00</p>
                </div>
            </div>
        </div>

        <!-- Flash Message Notification -->
        <?php if (isset($_SESSION['flash_msg'])): ?>
            <div class="mb-6 p-4 rounded-xl shadow-sm flex items-start gap-3 border <?php echo $_SESSION['flash_msg']['type'] === 'success' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800'; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                    <?php if ($_SESSION['flash_msg']['type'] === 'success'): ?>
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    <?php else: ?>
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                    <?php endif; ?>
                </svg>
                <div>
                    <span class="font-bold"><?php echo $_SESSION['flash_msg']['type'] === 'success' ? 'Berhasil:' : 'Gagal:'; ?></span>
                    <?php
                    echo htmlspecialchars($_SESSION['flash_msg']['text']);
                    unset($_SESSION['flash_msg']);
                    ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Attendance Actions Box -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Absen Action Card -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 flex flex-col justify-between">
                <div>
                    <span class="px-2.5 py-1 bg-slate-100 text-slate-600 rounded-md text-xs font-semibold uppercase tracking-wider">Jam Kerja Berlaku</span>
                    <h2 class="text-xl font-extrabold text-slate-900 mt-2">
                        <?php echo date('H:i', strtotime($jam_kerja['jam_masuk'])); ?> - <?php echo date('H:i', strtotime($jam_kerja['jam_pulang'])); ?> WIB
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">Batas toleransi keterlambatan masuk: <strong class="text-red-500"><?php echo $jam_kerja['toleransi_keterlambatan']; ?> menit</strong></p>
                </div>

                <div class="mt-8 border-t border-slate-100 pt-6">
                    <?php if (!$absen_hari_ini): ?>
                        <!-- Belum Absen Masuk -->
                        <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-xl p-4 mb-4 text-xs">
                            <span class="font-bold">Info:</span> Anda belum melakukan presensi masuk hari ini. Silakan tekan tombol di bawah sebelum jam masuk berakhir.
                        </div>
                        <form action="absen_masuk.php" method="POST">
                            <button type="submit" class="w-full py-3.5 px-4 bg-gradient-to-r from-emerald-600 to-green-600 hover:from-emerald-700 hover:to-green-700 text-white font-bold rounded-xl shadow-lg shadow-emerald-500/15 focus:outline-none focus:ring-2 focus:ring-emerald-500 transition-all text-center block">
                                Lakukan Absen Masuk
                            </button>
                        </form>
                    <?php elseif ($absen_hari_ini['jam_absen_pulang'] === null && $absen_hari_ini['status_masuk'] !== 'izin'): ?>
                        <!-- Sudah Absen Masuk, Belum Absen Pulang -->
                        <div class="bg-blue-50 border border-blue-200 text-blue-800 rounded-xl p-4 mb-4 text-xs">
                            <span class="font-bold">Info:</span> Absen masuk tercatat pukul <strong><?php echo $absen_hari_ini['jam_absen_masuk']; ?></strong> (<?php echo strtoupper($absen_hari_ini['status_masuk']); ?>). Silakan lakukan absen pulang setelah jam kerja berakhir.
                        </div>
                        <?php
                        $current_time = strtotime(date('H:i:s'));
                        $scheduled_pulang_time = strtotime($jam_kerja['jam_pulang']);
                        $show_reason_form = $current_time < $scheduled_pulang_time;
                        ?>
                        <form action="absen_pulang.php" method="POST" class="space-y-3">
                            <?php if ($show_reason_form): ?>
                                <div>
                                    <label for="alasan_pulang_cepat" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Alasan Pulang Cepat</label>
                                    <textarea id="alasan_pulang_cepat" name="alasan_pulang_cepat" rows="3" required placeholder="Tuliskan alasan Anda pulang cepat..." class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800 placeholder-slate-400 text-sm"></textarea>
                                </div>
                            <?php endif; ?>
                            <button type="submit" class="w-full py-3.5 px-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold rounded-xl shadow-lg shadow-blue-500/15 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all text-center block">
                                Lakukan Absen Pulang
                            </button>
                        </form>
                    <?php else: ?>
                        <!-- Sudah Lengkap / Hari Ini Izin -->
                        <div class="bg-slate-100 border border-slate-200 text-slate-700 rounded-xl p-5 text-center">
                            <div class="inline-flex p-2 bg-green-100 text-green-600 rounded-full mb-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <h4 class="font-bold text-slate-800 text-sm">Aktivitas Presensi Selesai</h4>
                            <?php if ($absen_hari_ini && $absen_hari_ini['status_masuk'] === 'izin'): ?>
                                <p class="text-xs text-slate-500 mt-1">Anda tercatat sedang mengambil <strong>IZIN / CUTI</strong> hari ini.</p>
                            <?php else: ?>
                                <p class="text-xs text-slate-500 mt-1">Presensi Masuk: <strong><?php echo ($absen_hari_ini && !empty($absen_hari_ini['jam_absen_masuk'])) ? $absen_hari_ini['jam_absen_masuk'] : '-'; ?></strong> | Pulang: <strong><?php echo ($absen_hari_ini && !empty($absen_hari_ini['jam_absen_pulang'])) ? $absen_hari_ini['jam_absen_pulang'] : '-'; ?></strong></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Status Quick Summary -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 flex flex-col justify-between">
                <div>
                    <span class="px-2.5 py-1 bg-slate-100 text-slate-600 rounded-md text-xs font-semibold uppercase tracking-wider">Status Kehadiran Hari Ini</span>

                    <div class="grid grid-cols-2 gap-4 mt-5">
                        <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                            <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Absen Masuk</p>
                            <p class="text-sm font-extrabold text-slate-800 mt-1">
                                <?php echo ($absen_hari_ini && !empty($absen_hari_ini['jam_absen_masuk'])) ? date('H:i', strtotime($absen_hari_ini['jam_absen_masuk'])) . ' WIB' : '--:--'; ?>
                            </p>
                            <?php if ($absen_hari_ini && !empty($absen_hari_ini['status_masuk'])): ?>
                                <span class="inline-block text-[10px] font-bold mt-1.5 px-2 py-0.5 rounded <?php echo $absen_hari_ini['status_masuk'] === 'hadir' ? 'bg-green-100 text-green-700' : ($absen_hari_ini['status_masuk'] === 'terlambat' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700'); ?>">
                                    <?php echo strtoupper($absen_hari_ini['status_masuk']); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                            <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Absen Pulang</p>
                            <p class="text-sm font-extrabold text-slate-800 mt-1">
                                <?php echo ($absen_hari_ini && !empty($absen_hari_ini['jam_absen_pulang'])) ? date('H:i', strtotime($absen_hari_ini['jam_absen_pulang'])) . ' WIB' : '--:--'; ?>
                            </p>
                            <?php if ($absen_hari_ini && !empty($absen_hari_ini['jam_absen_pulang']) && !empty($absen_hari_ini['status_pulang'])): ?>
                                <span class="inline-block text-[10px] font-bold mt-1.5 px-2 py-0.5 rounded <?php echo $absen_hari_ini['status_pulang'] === 'tepat_waktu' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                    <?php echo strtoupper(str_replace('_', ' ', $absen_hari_ini['status_pulang'])); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="mt-6 text-xs text-slate-400 flex items-center gap-1.5 justify-center bg-slate-50 py-3 rounded-xl border border-slate-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Aplikasi mencatat koordinat waktu secara akurat.
                </div>
            </div>
        </div>

        <!-- Monthly Attendance History -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-950 text-base">Riwayat Kehadiran Bulan Ini</h3>
                    <p class="text-slate-400 text-xs mt-0.5">Daftar presensi Anda pada periode <?php echo date('F Y'); ?></p>
                </div>
                <span class="px-3 py-1 bg-blue-50 text-blue-700 rounded-full text-xs font-bold border border-blue-100">
                    <?php echo count($riwayat_absen); ?> Catatan
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100">
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Tanggal</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Jam Masuk</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Jam Pulang</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Status Masuk</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Status Pulang</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($riwayat_absen)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-xs text-slate-400 font-medium">
                                    Belum ada data kehadiran pada bulan berjalan ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($riwayat_absen as $row): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-6 py-4 text-xs font-semibold text-slate-700">
                                        <?php echo tanggal_indonesia($row['tanggal']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-mono text-slate-600 font-medium">
                                        <?php echo $row['jam_absen_masuk'] ? date('H:i:s', strtotime($row['jam_absen_masuk'])) : '-'; ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-mono text-slate-600 font-medium">
                                        <?php echo $row['jam_absen_pulang'] ? date('H:i:s', strtotime($row['jam_absen_pulang'])) : '-'; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php
                                        $sm = $row['status_masuk'];
                                        $badge_class = 'bg-gray-100 text-gray-700';
                                        if ($sm === 'hadir') $badge_class = 'bg-green-100 text-green-700';
                                        elseif ($sm === 'terlambat') $badge_class = 'bg-amber-100 text-amber-700';
                                        elseif ($sm === 'izin') $badge_class = 'bg-blue-100 text-blue-700';
                                        elseif ($sm === 'alfa') $badge_class = 'bg-red-100 text-red-700';
                                        ?>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($sm); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php
                                        $sp = $row['status_pulang'];
                                        $badge_class = 'bg-gray-100 text-gray-700';
                                        if ($sp === 'tepat_waktu') $badge_class = 'bg-green-100 text-green-700';
                                        elseif ($sp === 'pulang_cepat') $badge_class = 'bg-red-100 text-red-700';
                                        elseif ($sp === 'belum_absen') $badge_class = 'bg-slate-100 text-slate-400';
                                        ?>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars(str_replace('_', ' ', $sp)); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        // JS Digital Clock
        function updateClock() {
            const clockEl = document.getElementById('live-clock');
            if (clockEl) {
                const now = new Date();
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const seconds = String(now.getSeconds()).padStart(2, '0');
                clockEl.textContent = `${hours}:${minutes}:${seconds} WIB`;
            }
        }
        setInterval(updateClock, 1000);
        updateClock(); // Initial run

        // Mobile Menu Toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('sidebar');
        if (mobileMenuBtn && sidebar) {
            mobileMenuBtn.addEventListener('click', () => {
                sidebar.classList.toggle('hidden');
                sidebar.classList.toggle('flex');
            });
        }
    </script>
</body>

</html>