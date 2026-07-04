<?php

/**
 * File: admin/rekap.php
 * Laporan Rekapitulasi Presensi Bulanan Pegawai
 */

require_once '../core/config.php';
require_once '../core/auth.php';

// Proteksi halaman: Wajib admin
require_admin('../');

$user = get_logged_user();

// Tentukan filter Bulan & Tahun (Default ke bulan & tahun sekarang)
$filter_bulan = isset($_GET['bulan']) ? str_pad($_GET['bulan'], 2, '0', STR_PAD_LEFT) : date('m');
$filter_tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');
$bulan_tahun = "$filter_tahun-$filter_bulan";

$rekap_data = [];

try {
    // 1. Jalankan query agregasi bulanan untuk setiap pegawai (LEFT JOIN agar pegawai tanpa absen tetap muncul)
    $stmt_rekap = $pdo->prepare("
        SELECT u.id as user_id, u.nama_lengkap, u.email,
               COALESCE(SUM(CASE WHEN a.status_masuk = 'hadir' THEN 1 ELSE 0 END), 0) AS total_hadir,
               COALESCE(SUM(CASE WHEN a.status_masuk = 'terlambat' THEN 1 ELSE 0 END), 0) AS total_terlambat,
               COALESCE(SUM(CASE WHEN a.status_masuk = 'izin' THEN 1 ELSE 0 END), 0) AS total_izin,
               COALESCE(SUM(CASE WHEN a.status_masuk = 'alfa' THEN 1 ELSE 0 END), 0) AS total_alfa
        FROM users u
        LEFT JOIN absensi a ON u.id = a.user_id AND DATE_FORMAT(a.tanggal, '%Y-%m') = :bulan_tahun
        WHERE u.role = 'pegawai'
        GROUP BY u.id, u.nama_lengkap, u.email
        ORDER BY u.nama_lengkap ASC
    ");
    $stmt_rekap->execute([':bulan_tahun' => $bulan_tahun]);
    $rekap_data = $stmt_rekap->fetchAll();

    // 2. Hitung jumlah pengajuan izin pending untuk badge di sidebar
    $stmt_pending = $pdo->query("SELECT COUNT(*) FROM pengajuan_izin WHERE status_approval = 'pending'");
    $pending_count = $stmt_pending->fetchColumn();
} catch (PDOException $e) {
    die("Gagal mengompilasi rekapitulasi kehadiran: " . $e->getMessage());
}

// Nama bulan Indonesia
$nama_bulan_id = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Absensi - Rekapitulasi Bulanan</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* CSS Khusus untuk Mode Cetak Print */
        @media print {
            body {
                background: white !important;
                color: black !important;
            }

            aside,
            #mobile-header,
            #filter-card,
            #print-btn,
            #mobileMenuBtn {
                display: none !important;
            }

            main {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }

            .no-print {
                display: none !important;
            }

            .print-border {
                border: 1px solid #cbd5e1 !important;
            }

            .print-header {
                display: block !important;
                text-align: center;
                margin-bottom: 2rem;
            }
        }
    </style>
</head>

<body class="bg-slate-50 font-sans min-h-screen text-slate-800 flex flex-col md:flex-row">

    <!-- Mobile Header -->
    <header id="mobile-header" class="md:hidden bg-slate-900 text-white flex items-center justify-between px-6 py-4 border-b border-slate-800">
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
            <a href="rekap.php" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-500/20 transition-all duration-150">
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

        <!-- Header Cop Surat (Hanya Tampil Saat Dicetak Print) -->
        <div class="hidden print:block text-center border-b-2 border-slate-900 pb-5 mb-8">
            <h1 class="text-xl font-bold uppercase tracking-wider">YAYASAN PENDIDIKAN NASIONAL</h1>
            <h2 class="text-2xl font-black uppercase tracking-widest mt-1">SISTEM LAPORAN KEHADIRAN GURU & STAF</h2>
            <p class="text-xs text-slate-500 mt-1">Alamat: Jl. Raya Pendidikan No. 123, Jakarta - Telp: 021-1234567</p>
        </div>

        <!-- Normal Page Header (Hidden on print) -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8 no-print">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Rekapitulasi Presensi</h1>
                <p class="text-slate-500 text-sm">Lihat, filter, dan cetak akumulasi kinerja kehadiran karyawan dan guru.</p>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 no-print">
                <a href="export_rekap_excel.php?bulan=<?php echo $filter_bulan; ?>&tahun=<?php echo $filter_tahun; ?>"
                   class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-500/10 flex items-center justify-center gap-2 transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Export Excel
                </a>

                <button id="print-btn" onclick="window.print()" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/10 flex items-center justify-center gap-2 transition-all cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak Laporan (Print)
                </button>
            </div>
        </div>

        <!-- Filter Form Card (Hidden on print) -->
        <div id="filter-card" class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 mb-8 no-print">
            <h3 class="font-bold text-slate-900 text-sm mb-4">Saring Laporan Bulanan</h3>
            <form action="rekap.php" method="GET" class="flex flex-col sm:flex-row items-end gap-4">
                <div class="w-full sm:w-48">
                    <label for="bulan" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Pilih Bulan</label>
                    <select id="bulan" name="bulan" required
                        class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-slate-800 text-sm">
                        <?php foreach ($nama_bulan_id as $m_num => $m_name): ?>
                            <option value="<?php echo $m_num; ?>" <?php echo $filter_bulan === $m_num ? 'selected' : ''; ?>><?php echo $m_name; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="w-full sm:w-40">
                    <label for="tahun" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Pilih Tahun</label>
                    <select id="tahun" name="tahun" required
                        class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-slate-800 text-sm">
                        <?php
                        $thn_sekarang = (int)date('Y');
                        for ($t = $thn_sekarang - 3; $t <= $thn_sekarang; $t++):
                        ?>
                            <option value="<?php echo $t; ?>" <?php echo $filter_tahun === $t ? 'selected' : ''; ?>><?php echo $t; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold text-sm rounded-xl shadow-md transition-colors cursor-pointer">
                    Terapkan Filter
                </button>
            </form>
        </div>

        <!-- Print-specific report header (Shown on print only) -->
        <div class="hidden print:block text-center mb-6">
            <h3 class="text-lg font-bold">LAPORAN REKAPITULASI KEHADIRAN BULANAN</h3>
            <p class="text-sm font-semibold mt-1">Periode: <?php echo strtoupper($nama_bulan_id[$filter_bulan]); ?> <?php echo $filter_tahun; ?></p>
        </div>

        <!-- Summary Statistics Table / Sheet -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden print:shadow-none print:border-none">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between no-print">
                <div>
                    <h3 class="font-bold text-slate-950 text-base">Akumulasi Kehadiran Bulanan Pegawai</h3>
                    <p class="text-slate-400 text-xs mt-0.5">Menghitung jumlah total jam kedatangan per kategori pada bulan <?php echo $nama_bulan_id[$filter_bulan]; ?> <?php echo $filter_tahun; ?>.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse print-border">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-6 py-4 text-[11px] font-extrabold uppercase tracking-wider text-slate-500 print-border">Nama Lengkap Karyawan/Guru</th>
                            <th class="px-6 py-4 text-[11px] font-extrabold uppercase tracking-wider text-slate-500 print-border text-center">Email</th>
                            <th class="px-6 py-4 text-[11px] font-extrabold uppercase tracking-wider text-slate-500 print-border text-center text-emerald-600">Hadir</th>
                            <th class="px-6 py-4 text-[11px] font-extrabold uppercase tracking-wider text-slate-500 print-border text-center text-amber-500">Terlambat</th>
                            <th class="px-6 py-4 text-[11px] font-extrabold uppercase tracking-wider text-slate-500 print-border text-center text-blue-600">Izin/Cuti</th>
                            <th class="px-6 py-4 text-[11px] font-extrabold uppercase tracking-wider text-slate-500 print-border text-center text-rose-600">Alfa (Tanpa Alasan)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 print-border">
                        <?php if (empty($rekap_data)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-xs text-slate-400 font-semibold print-border">
                                    Tidak ada data pegawai yang terdaftar.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rekap_data as $row): ?>
                                <tr class="hover:bg-slate-50/30 transition-colors">
                                    <td class="px-6 py-4 text-xs font-bold text-slate-800 print-border">
                                        <?php echo htmlspecialchars($row['nama_lengkap']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-slate-500 print-border text-center">
                                        <?php echo htmlspecialchars($row['email']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-extrabold text-emerald-600 print-border text-center bg-emerald-50/20">
                                        <?php echo $row['total_hadir']; ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-extrabold text-amber-600 print-border text-center bg-amber-50/20">
                                        <?php echo $row['total_terlambat']; ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-extrabold text-blue-600 print-border text-center bg-blue-50/20">
                                        <?php echo $row['total_izin']; ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-extrabold text-rose-600 print-border text-center bg-rose-50/20">
                                        <?php echo $row['total_alfa']; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Signature Block (Shown on print only) -->
        <div class="hidden print:flex justify-end mt-16 text-xs text-slate-800">
            <div class="text-center w-64">
                <p>Jakarta, <?php echo date('d') . ' ' . $nama_bulan_id[date('m')] . ' ' . date('Y'); ?></p>
                <p class="mt-1">Kepala Sekolah / Pimpinan,</p>
                <div class="h-20"></div> <!-- Ruang tanda tangan -->
                <p class="font-bold underline"><?php echo htmlspecialchars($user['nama_lengkap']); ?></p>
                <p class="text-slate-400 mt-0.5">NIP. 19820412 201004 1 002</p>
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