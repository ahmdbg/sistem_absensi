<?php
/**
 * File: admin/tambah_pegawai.php
 * Form penambahan pegawai/guru baru ke sistem absensi
 */

require_once '../core/config.php';
require_once '../core/auth.php';

// Proteksi halaman: Wajib admin
require_admin('../');

$user = get_logged_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'pegawai';

    if ($nama_lengkap === '' || $email === '' || $password === '') {
        $_SESSION['flash_msg'] = [
            'type' => 'error',
            'text' => 'Nama lengkap, email, dan password wajib diisi.'
        ];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash_msg'] = [
            'type' => 'error',
            'text' => 'Format email tidak valid.'
        ];
    } elseif (strlen($password) < 6) {
        $_SESSION['flash_msg'] = [
            'type' => 'error',
            'text' => 'Password minimal 6 karakter.'
        ];
    } elseif (!in_array($role, ['pegawai', 'admin'], true)) {
        $_SESSION['flash_msg'] = [
            'type' => 'error',
            'text' => 'Peran akun tidak valid.'
        ];
    } else {
        try {
            $stmt_check = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $stmt_check->execute([':email' => $email]);

            if ($stmt_check->fetch()) {
                $_SESSION['flash_msg'] = [
                    'type' => 'error',
                    'text' => 'Email sudah terdaftar. Gunakan email lain.'
                ];
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt_insert = $pdo->prepare(
                    "INSERT INTO users (nama_lengkap, email, password, role) VALUES (:nama_lengkap, :email, :password, :role)"
                );
                $stmt_insert->execute([
                    ':nama_lengkap' => $nama_lengkap,
                    ':email' => $email,
                    ':password' => $hashed_password,
                    ':role' => $role,
                ]);

                $_SESSION['flash_msg'] = [
                    'type' => 'success',
                    'text' => 'Akun ' . htmlspecialchars($nama_lengkap) . ' berhasil ditambahkan.'
                ];
            }
        } catch (PDOException $e) {
            $_SESSION['flash_msg'] = [
                'type' => 'error',
                'text' => 'Gagal menambahkan akun: ' . $e->getMessage()
            ];
        }
    }

    header('Location: tambah_pegawai.php');
    exit;
}

try {
    $stmt_pending = $pdo->query("SELECT COUNT(*) FROM pengajuan_izin WHERE status_approval = 'pending'");
    $pending_count = $stmt_pending->fetchColumn();
} catch (PDOException $e) {
    $pending_count = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Absensi - Tambah Pegawai</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 font-sans min-h-screen text-slate-800 flex flex-col md:flex-row">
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

    <aside id="sidebar" class="hidden md:flex flex-col w-full md:w-64 bg-slate-900 text-slate-300 min-h-screen border-r border-slate-800 shadow-xl shrink-0">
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

        <div class="px-6 py-6 border-b border-slate-800 bg-slate-950/40">
            <p class="text-xs text-slate-500 font-medium uppercase tracking-wider">Administrator,</p>
            <h3 class="text-white font-bold mt-1 text-sm truncate"><?php echo htmlspecialchars($user['nama_lengkap']); ?></h3>
            <span class="inline-block text-[10px] bg-indigo-500/20 text-indigo-300 px-2 py-0.5 rounded font-semibold mt-1">Full Access</span>
        </div>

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
            <a href="tambah_pegawai.php" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-500/20 transition-all duration-150">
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

    <main class="flex-1 p-6 md:p-10">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Tambah Pegawai / Guru Baru</h1>
            <p class="text-slate-500 text-sm">Daftarkan akun baru untuk pegawai atau guru agar bisa login ke sistem absensi.</p>
        </div>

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
                    <?php echo htmlspecialchars($_SESSION['flash_msg']['text']); unset($_SESSION['flash_msg']); ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 max-w-2xl">
            <form action="tambah_pegawai.php" method="POST" class="space-y-5">
                <div>
                    <label for="nama_lengkap" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-slate-800 text-sm">
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Email</label>
                    <input type="email" id="email" name="email" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-slate-800 text-sm">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Password</label>
                    <input type="password" id="password" name="password" required minlength="6" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-slate-800 text-sm">
                    <p class="text-xs text-slate-400 mt-1">Password minimal 6 karakter.</p>
                </div>

                <div>
                    <label for="role" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Peran</label>
                    <select id="role" name="role" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-slate-800 text-sm">
                        <option value="pegawai">Pegawai / Guru</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>

                <button type="submit" class="w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-lg shadow-indigo-500/15 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all text-sm">
                    Simpan Akun Baru
                </button>
            </form>
        </div>
    </main>

    <script>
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
