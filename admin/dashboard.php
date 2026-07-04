<?php

/**
 * File: admin/dashboard.php
 * Dashboard Utama Administrator
 */

require_once '../core/config.php';
require_once '../core/auth.php';

// Proteksi halaman: Wajib admin
require_admin('../');

$user = get_logged_user();
$tanggal_hari_ini = date('Y-m-d');

try {
    // 1. Hitung statistik kehadiran hari ini
    // Hadir
    $stmt_hadir = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE tanggal = :tanggal AND status_masuk = 'hadir'");
    $stmt_hadir->execute([':tanggal' => $tanggal_hari_ini]);
    $total_hadir = $stmt_hadir->fetchColumn();

    // Terlambat
    $stmt_lambat = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE tanggal = :tanggal AND status_masuk = 'terlambat'");
    $stmt_lambat->execute([':tanggal' => $tanggal_hari_ini]);
    $total_terlambat = $stmt_lambat->fetchColumn();

    // Izin
    $stmt_izin = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE tanggal = :tanggal AND status_masuk = 'izin'");
    $stmt_izin->execute([':tanggal' => $tanggal_hari_ini]);
    $total_izin = $stmt_izin->fetchColumn();

    // Belum Absen
    $stmt_belum = $pdo->prepare("
        SELECT COUNT(*) FROM users u 
        LEFT JOIN absensi a ON u.id = a.user_id AND a.tanggal = :tanggal 
        WHERE u.role = 'pegawai' AND a.id IS NULL
    ");
    $stmt_belum->execute([':tanggal' => $tanggal_hari_ini]);
    $total_belum_absen = $stmt_belum->fetchColumn();

    // 2. Ambil log detail kehadiran seluruh pegawai hari ini
    $stmt_logs = $pdo->prepare("
        SELECT u.id as user_id, u.nama_lengkap, u.email, 
               a.jam_absen_masuk, a.jam_absen_pulang, a.status_masuk, a.status_pulang, a.alasan_pulang_cepat 
        FROM users u
        LEFT JOIN absensi a ON u.id = a.user_id AND a.tanggal = :tanggal
        WHERE u.role = 'pegawai'
        ORDER BY u.nama_lengkap ASC
    ");
    $stmt_logs->execute([':tanggal' => $tanggal_hari_ini]);
    $logs_pegawai = $stmt_logs->fetchAll();

    // 3. Hitung jumlah pengajuan izin pending untuk badge di sidebar
    $stmt_pending = $pdo->query("SELECT COUNT(*) FROM pengajuan_izin WHERE status_approval = 'pending'");
    $pending_count = $stmt_pending->fetchColumn();
} catch (PDOException $e) {
    die("Terjadi kesalahan pengambilan data dashboard: " . $e->getMessage());
}

// Helper format tanggal Indonesia
function tgl_indonesia($tanggal)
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
    <!-- Auto Refresh 30 Detik -->
    <meta http-equiv="refresh" content="30">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Absensi - Admin Dashboard</title>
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
            <span class="font-bold text-sm tracking-wider">ADMIN ABSENSI</span>
        </div>
        <button id="mobileMenuBtn" class="text-slate-400 hover:text-white focus:outline-none">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </header>

    <!-- Sidebar Menu -->
    <aside id="sidebar" class="hidden md:flex flex-col w-full md:w-64 bg-slate-900 text-slate-300 min-h-screen border-r border-slate-800 shadow-xl shrink-0">
        <!-- Logo Header -->
        <div class="hidden md:flex items-center gap-3 px-6 py-5 border-b border-slate-800">
            <div class="p-1.5 bg-indigo-600 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <span class="font-bold text-white text-base leading-none block">PANEL ADMIN</span>
                <span class="text-[10px] text-slate-400 font-medium tracking-wide">SISTEM MONITORING</span>
            </div>
        </div>

        <!-- Profil Admin -->
        <div class="px-6 py-6 border-b border-slate-800 bg-slate-950/40">
            <p class="text-xs text-slate-500 font-medium uppercase tracking-wider">Administrator,</p>
            <h3 class="text-white font-bold mt-1 text-sm truncate"><?php echo htmlspecialchars($user['nama_lengkap']); ?></h3>
            <span class="inline-block text-[10px] bg-indigo-500/20 text-indigo-300 px-2 py-0.5 rounded font-semibold mt-1">Full Access</span>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-500/20 transition-all duration-150">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z" />
                </svg>
                Dashboard
            </a>
            <a href="persetujuan.php" class="flex items-center justify-between px-4 py-3 text-sm font-medium rounded-xl text-slate-400 hover:bg-slate-800 hover:text-white transition-all duration-150">
                <span class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Persetujuan Izin
                </span>
                <?php if ($pending_count > 0): ?>
                    <span class="px-2 py-0.5 bg-red-500 text-white text-[10px] font-extrabold rounded-full">
                        <?php echo $pending_count; ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="tambah_pegawai.php" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-xl text-slate-400 hover:bg-slate-800 hover:text-white transition-all duration-150">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                Tambah Pegawai
            </a>
            <a href="rekap.php" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-xl text-slate-400 hover:bg-slate-800 hover:text-white transition-all duration-150">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Rekap Kehadiran
            </a>
            <div class="p-4 border-t border-slate-800">
                <a href="../logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar?')" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-xl text-red-400 hover:bg-red-500/10 hover:text-red-300 transition-all duration-150">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Logout / Keluar
                </a>
            </div>
        </nav>

        <!-- Logout -->
    </aside>

    <!-- Main Content Panel -->
    <main class="flex-1 p-6 md:p-10">
        <!-- Top Row Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Dashboard Administrator</h1>
                <p class="text-slate-500 text-sm">Monitoring presensi kehadiran karyawan & guru sekolah secara langsung (Real-time).</p>
            </div>

            <div class="bg-white rounded-2xl px-5 py-3 shadow-sm border border-slate-100 flex items-center gap-3 text-xs font-semibold text-slate-600">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                </span>
                <span>Auto-refresh: Aktif (30s)</span>
                <span class="text-slate-300">|</span>
                <span class="text-slate-800"><?php echo tgl_indonesia($tanggal_hari_ini); ?></span>
            </div>
        </div>

        <!-- Statistik Cards Grid -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
            <!-- Card Hadir -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Hadir Tepat Waktu</p>
                    <h3 class="text-2xl font-extrabold text-emerald-600 mt-1"><?php echo $total_hadir; ?> <span class="text-xs text-slate-400 font-normal">pegawai</span></h3>
                </div>
                <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>

            <!-- Card Terlambat -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Terlambat Masuk</p>
                    <h3 class="text-2xl font-extrabold text-amber-600 mt-1"><?php echo $total_terlambat; ?> <span class="text-xs text-slate-400 font-normal">pegawai</span></h3>
                </div>
                <div class="p-3 bg-amber-50 text-amber-500 rounded-xl">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            </div>

            <!-- Card Izin -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Izin / Cuti</p>
                    <h3 class="text-2xl font-extrabold text-blue-600 mt-1"><?php echo $total_izin; ?> <span class="text-xs text-slate-400 font-normal">pegawai</span></h3>
                </div>
                <div class="p-3 bg-blue-50 text-blue-600 rounded-xl">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
            </div>

            <!-- Card Belum Absen -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Belum Presensi</p>
                    <h3 class="text-2xl font-extrabold text-rose-600 mt-1"><?php echo $total_belum_absen; ?> <span class="text-xs text-slate-400 font-normal">pegawai</span></h3>
                </div>
                <div class="p-3 bg-rose-50 text-rose-500 rounded-xl">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Today's Log Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-950 text-base">Monitoring Log Presensi Hari Ini</h3>
                    <p class="text-slate-400 text-xs mt-0.5">Daftar status kedatangan dan kepulangan seluruh karyawan/guru sekolah per hari ini.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100">
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Nama Pegawai / Guru</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Email</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Jam Masuk</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Jam Pulang</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Status Masuk</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Status Pulang</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Alasan Pulang Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($logs_pegawai)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-xs text-slate-400 font-medium">
                                    Belum ada data pegawai yang terdaftar.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs_pegawai as $row): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-6 py-4 text-xs font-bold text-slate-800">
                                        <?php echo htmlspecialchars($row['nama_lengkap']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-slate-500 font-medium">
                                        <?php echo htmlspecialchars($row['email']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-mono text-slate-700 font-semibold">
                                        <?php echo $row['jam_absen_masuk'] ? date('H:i:s', strtotime($row['jam_absen_masuk'])) : '-'; ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-mono text-slate-700 font-semibold">
                                        <?php echo $row['jam_absen_pulang'] ? date('H:i:s', strtotime($row['jam_absen_pulang'])) : '-'; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($row['status_masuk'] !== null): ?>
                                            <?php
                                            $sm = $row['status_masuk'];
                                            $badge = 'bg-gray-100 text-gray-700';
                                            if ($sm === 'hadir') $badge = 'bg-green-100 text-green-700';
                                            elseif ($sm === 'terlambat') $badge = 'bg-amber-100 text-amber-700';
                                            elseif ($sm === 'izin') $badge = 'bg-blue-100 text-blue-700';
                                            elseif ($sm === 'alfa') $badge = 'bg-red-100 text-red-700';
                                            ?>
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide <?php echo $badge; ?>">
                                                <?php echo htmlspecialchars($sm); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide bg-rose-50 text-rose-500 border border-rose-100 animate-pulse">
                                                Belum Masuk
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($row['status_masuk'] === 'izin'): ?>
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide bg-blue-50 text-blue-400">
                                                IZIN
                                            </span>
                                        <?php elseif ($row['status_pulang'] !== null): ?>
                                            <?php
                                            $sp = $row['status_pulang'];
                                            $badge = 'bg-gray-100 text-gray-700';
                                            if ($sp === 'tepat_waktu') $badge = 'bg-green-100 text-green-700';
                                            elseif ($sp === 'pulang_cepat') $badge = 'bg-red-100 text-red-700';
                                            elseif ($sp === 'belum_absen') $badge = 'bg-slate-100 text-slate-400';
                                            ?>
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide <?php echo $badge; ?>">
                                                <?php echo htmlspecialchars(str_replace('_', ' ', $sp)); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-xs text-slate-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-slate-500 max-w-xs break-words">
                                        <?php if (!empty($row['alasan_pulang_cepat'])): ?>
                                            <?php echo htmlspecialchars($row['alasan_pulang_cepat']); ?>
                                        <?php else: ?>
                                            <span class="text-slate-400">-</span>
                                        <?php endif; ?>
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