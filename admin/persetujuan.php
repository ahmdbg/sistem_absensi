<?php

/**
 * File: admin/persetujuan.php
 * Halaman Persetujuan Izin / Cuti Karyawan
 */

require_once '../core/config.php';
require_once '../core/auth.php';

// Proteksi halaman: Wajib admin
require_admin('../');

$user = get_logged_user();

try {
    // 1. Ambil data pengajuan izin status 'pending'
    $stmt_pending = $pdo->query("
        SELECT p.id, p.jenis_izin, p.tanggal_mulai, p.tanggal_selesai, p.keterangan, p.status_approval, 
               u.nama_lengkap, u.email 
        FROM pengajuan_izin p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.status_approval = 'pending' 
        ORDER BY p.id ASC
    ");
    $daftar_pending = $stmt_pending->fetchAll();

    // 2. Hitung jumlah pengajuan izin pending untuk badge di sidebar
    $pending_count = count($daftar_pending);

    // 3. Ambil riwayat izin yang sudah di-proses (disetujui/ditolak)
    $stmt_processed = $pdo->query("
        SELECT p.id, p.jenis_izin, p.tanggal_mulai, p.tanggal_selesai, p.keterangan, p.status_approval, 
               u.nama_lengkap, u.email 
        FROM pengajuan_izin p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.status_approval IN ('disetujui', 'ditolak') 
        ORDER BY p.id DESC LIMIT 15
    ");
    $daftar_riwayat = $stmt_processed->fetchAll();
} catch (PDOException $e) {
    die("Gagal mengambil data pengajuan izin: " . $e->getMessage());
}

// Helper format tanggal Indonesia
function tgl_indonesia($tanggal)
{
    $bulan = [
        1 => 'Jan',
        'Feb',
        'Mar',
        'Apr',
        'Mei',
        'Jun',
        'Jul',
        'Agu',
        'Sep',
        'Okt',
        'Nov',
        'Des'
    ];
    $timestamp = strtotime($tanggal);
    $tgl = date('d', $timestamp);
    $bln = (int)date('m', $timestamp);
    $thn = date('Y', $timestamp);
    return "$tgl {$bulan[$bln]} $thn";
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Absensi - Persetujuan Izin</title>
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
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-xl text-slate-400 hover:bg-slate-800 hover:text-white transition-all duration-150">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z" />
                </svg>
                Dashboard
            </a>
            <a href="persetujuan.php" class="flex items-center justify-between px-4 py-3 text-sm font-semibold rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-500/20 transition-all duration-150">
                <span class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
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
            <!-- Logout -->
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
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Persetujuan Pengajuan Izin</h1>
            <p class="text-slate-500 text-sm">Validasi pengajuan dispensasi ketidakhadiran (Cuti, Sakit, atau Keperluan Lain) pegawai.</p>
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

        <!-- Pending Applications Section -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden mb-10">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-950 text-base">Menunggu Persetujuan Anda</h3>
                    <p class="text-slate-400 text-xs mt-0.5">Daftar pengajuan baru yang membutuhkan aksi segera.</p>
                </div>
                <span class="px-2.5 py-1 bg-amber-50 text-amber-700 text-xs font-bold border border-amber-100 rounded-full">
                    <?php echo $pending_count; ?> Tertunda
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100">
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Pegawai</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Jenis Izin</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Rentang Tanggal</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Alasan / Keterangan</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400 text-center">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($daftar_pending)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-xs text-slate-400 font-semibold">
                                    Bersih! Tidak ada pengajuan izin yang tertunda saat ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftar_pending as $row): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="text-xs font-bold text-slate-800"><?php echo htmlspecialchars($row['nama_lengkap']); ?></div>
                                        <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($row['email']); ?></div>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-bold uppercase tracking-wide text-slate-700">
                                        <?php echo str_replace('_', ' ', $row['jenis_izin']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-medium text-slate-600">
                                        <?php if ($row['tanggal_mulai'] === $row['tanggal_selesai']): ?>
                                            <?php echo tgl_indonesia($row['tanggal_mulai']); ?>
                                        <?php else: ?>
                                            <?php echo tgl_indonesia($row['tanggal_mulai']); ?> - <?php echo tgl_indonesia($row['tanggal_selesai']); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-slate-500 max-w-xs break-words">
                                        <?php echo htmlspecialchars($row['keterangan']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="inline-flex gap-2">
                                            <!-- Button Setujui -->
                                            <form action="proses_persetujuan.php" method="POST" onsubmit="return confirm('Setujui pengajuan izin ini?')">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <input type="hidden" name="action" value="setujui">
                                                <button type="submit" class="px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white font-bold text-[10px] uppercase rounded-lg shadow-sm transition-colors">
                                                    Setujui
                                                </button>
                                            </form>
                                            <!-- Button Tolak -->
                                            <form action="proses_persetujuan.php" method="POST" onsubmit="return confirm('Tolak pengajuan izin ini?')">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <input type="hidden" name="action" value="tolak">
                                                <button type="submit" class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white font-bold text-[10px] uppercase rounded-lg shadow-sm transition-colors">
                                                    Tolak
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Historical Processed Applications -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100">
                <h3 class="font-bold text-slate-950 text-base">Riwayat Penanganan Terakhir</h3>
                <p class="text-slate-400 text-xs mt-0.5">Daftar pengajuan izin/cuti yang telah selesai diproses.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100">
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Pegawai</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Jenis Izin</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Rentang Tanggal</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Alasan</th>
                            <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-400">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($daftar_riwayat)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-xs text-slate-400 font-medium">
                                    Belum ada pengajuan izin yang diproses sebelumnya.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftar_riwayat as $row): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-6 py-4 text-xs font-bold text-slate-700">
                                        <?php echo htmlspecialchars($row['nama_lengkap']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">
                                        <?php echo str_replace('_', ' ', $row['jenis_izin']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-slate-600 font-medium">
                                        <?php echo tgl_indonesia($row['tanggal_mulai']); ?> - <?php echo tgl_indonesia($row['tanggal_selesai']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-slate-400 max-w-xs truncate" title="<?php echo htmlspecialchars($row['keterangan']); ?>">
                                        <?php echo htmlspecialchars($row['keterangan']); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($row['status_approval'] === 'disetujui'): ?>
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-green-100 text-green-700">
                                                Disetujui
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-red-100 text-red-700">
                                                Ditolak
                                            </span>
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