<?php
/**
 * File: index.php
 * Halaman Login Utama
 */
require_once 'core/auth.php';

// Jika user sudah login, langsung arahkan ke dashboard masing-masing
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: pegawai/dashboard.php");
    }
    exit;
}

$error_msg = '';
if (isset($_SESSION['login_error'])) {
    $error_msg = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Absensi Karyawan & Guru - Login</title>
    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.25);
        }
    </style>
</head>
<body class="bg-gradient-to-tr from-slate-900 via-slate-800 to-blue-900 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Logo / Title -->
        <div class="text-center mb-6">
            <div class="inline-flex p-3 bg-blue-600/20 text-blue-400 rounded-full mb-3 border border-blue-500/30">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-wide">SISTEM ABSENSI</h1>
            <p class="text-slate-300 text-sm mt-1">Portal Absensi Karyawan & Guru Sekolah</p>
        </div>

        <!-- Login Card -->
        <div class="glass-card rounded-2xl p-8 shadow-2xl">
            <h2 class="text-xl font-semibold text-slate-800 text-center mb-6">Masuk ke Akun Anda</h2>

            <!-- Error Notification -->
            <?php if (!empty($error_msg)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded mb-6 text-sm flex items-start gap-3 shadow-sm" role="alert">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        <span class="font-bold">Login Gagal:</span> <?php echo htmlspecialchars($error_msg); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form action="login_proses.php" method="POST" class="space-y-5">
                <div>
                    <label for="email" class="block text-xs font-medium uppercase tracking-wider text-slate-600 mb-1.5">Alamat Email</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.206" />
                            </svg>
                        </span>
                        <input type="email" id="email" name="email" required placeholder="nama@sekolah.sch.id" 
                            class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800 placeholder-slate-400 transition-colors">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium uppercase tracking-wider text-slate-600 mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </span>
                        <input type="password" id="password" name="password" required placeholder="••••••••" 
                            class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800 placeholder-slate-400 transition-colors">
                    </div>
                </div>

                <button type="submit" 
                    class="w-full py-3 px-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-medium rounded-xl shadow-lg hover:shadow-indigo-500/20 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-all duration-150 mt-2">
                    Masuk Sekarang
                </button>
            </form>
            
            <!-- Demo Information Box -->
            <div class="mt-8 border-t border-slate-200 pt-5 text-center">
                <span class="text-xs text-slate-500 block mb-2">Informasi Akun Demo (XAMPP / Local):</span>
                <div class="grid grid-cols-2 gap-2 text-[11px] text-slate-600">
                    <div class="bg-slate-100/65 rounded p-2 border border-slate-200">
                        <p class="font-bold text-slate-800">Admin</p>
                        <p>admin@absensi.com</p>
                        <p>admin123</p>
                    </div>
                    <div class="bg-slate-100/65 rounded p-2 border border-slate-200">
                        <p class="font-bold text-slate-800">Pegawai/Guru</p>
                        <p>budi@absensi.com</p>
                        <p>pegawai123</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-6 text-slate-400 text-xs">
            &copy; 2026 Sistem Absensi Kehadiran. All rights reserved.
        </div>
    </div>
</body>
</html>
