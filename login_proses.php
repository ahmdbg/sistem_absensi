<?php
/**
 * File: login_proses.php
 * Proses Verifikasi Login Pengguna
 */

require_once 'core/config.php';
require_once 'core/auth.php';

// Pastikan request menggunakan method POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($email) || empty($password)) {
        $_SESSION['login_error'] = 'Email dan password tidak boleh kosong.';
        header("Location: index.php");
        exit;
    }

    try {
        // Ambil data user berdasarkan email (Menggunakan Prepared Statements)
        $stmt = $pdo->prepare("SELECT id, nama_lengkap, email, password, role FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // Verifikasi keberadaan user dan password_verify()
        if ($user && password_verify($password, $user['password'])) {
            // Regenerate session ID demi keamanan (mencegah Session Fixation)
            session_regenerate_id(true);

            // Simpan data login ke session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Redirect sesuai role
            if ($user['role'] === 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: pegawai/dashboard.php");
            }
            exit;
        } else {
            // Password salah atau user tidak terdaftar
            $_SESSION['login_error'] = 'Kredensial login Anda salah. Silakan coba lagi.';
            header("Location: index.php");
            exit;
        }
    } catch (PDOException $e) {
        // Log error di server, tampilkan pesan aman ke user
        $_SESSION['login_error'] = 'Terjadi kesalahan sistem. Silakan coba beberapa saat lagi.';
        header("Location: index.php");
        exit;
    }
} else {
    // Jika diakses langsung tanpa POST, kembalikan ke login
    header("Location: index.php");
    exit;
}
