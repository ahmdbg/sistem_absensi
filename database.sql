-- database.sql
-- Database: sistem_absensi
-- --------------------------------------------------------

CREATE DATABASE IF NOT EXISTS sistem_absensi;
USE sistem_absensi;

-- 1. Table users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'pegawai') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Table jam_kerja
CREATE TABLE IF NOT EXISTS jam_kerja (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jam_masuk TIME NOT NULL,
    jam_pulang TIME NOT NULL,
    toleransi_keterlambatan INT NOT NULL -- dalam menit
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Table absensi
CREATE TABLE IF NOT EXISTS absensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    tanggal DATE NOT NULL,
    jam_absen_masuk TIME NULL,
    jam_absen_pulang TIME NULL,
    status_masuk ENUM('hadir', 'terlambat', 'alfa', 'izin') NOT NULL,
    status_pulang ENUM('tepat_waktu', 'pulang_cepat', 'belum_absen') DEFAULT 'belum_absen',
    alasan_pulang_cepat TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_date (user_id, tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Table pengajuan_izin
CREATE TABLE IF NOT EXISTS pengajuan_izin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    jenis_izin ENUM('sakit', 'cuti', 'keperluan_lain') NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    keterangan TEXT NOT NULL,
    status_approval ENUM('pending', 'disetujui', 'ditolak') DEFAULT 'pending',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Seed Data
-- --------------------------------------------------------

-- Jam Kerja default (08:00 - 16:00, toleransi 15 menit)
INSERT INTO jam_kerja (id, jam_masuk, jam_pulang, toleransi_keterlambatan) 
VALUES (1, '08:00:00', '16:00:00', 15)
ON DUPLICATE KEY UPDATE id=id;

-- Users
-- Gabungan data user dari database.sql dan users.sql
INSERT INTO users (id, nama_lengkap, email, password, role, created_at) VALUES
(1, 'ADMIN', 'admin@gmail.com', '$2y$10$fyuGvVwIXzrbeQ0y3uQldOHBO2xE/H4OGZUMm9rgzZeuD6d5BCqUq', 'admin', '2026-07-04 02:58:06'),
(2, 'Ahmad Hasan', 'aaahmaaad.hsn@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-06-29 06:45:33'),
(3, 'Alif Amtsal Absali', 'alifaa@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-06-29 13:43:48'),
(4, 'Hasna Nailah Salsabila', 'hasnaa@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-06-29 13:46:17'),
(5, 'Ahmad Fauzan', 'fauzan@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(6, 'Budi Santoso', 'budi@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(7, 'Citra Lestari', 'citra@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(8, 'Dewi Anggraini', 'dewi@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(9, 'Eko Prasetyo', 'eko@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(10, 'Fitri Handayani', 'fitri@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(11, 'Gilang Ramadhan', 'gilang@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(12, 'Hendra Wijaya', 'hendra@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(13, 'Indah Permata', 'indah@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(14, 'Joko Susilo', 'joko@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(15, 'Kusuma Wijaya', 'kusuma@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(16, 'Lina Suryani', 'lina@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(17, 'Mardi Gunawan', 'mardi@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(18, 'Natasya Putri', 'natasya@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(19, 'Oki Hermawan', 'oki@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06'),
(20, 'Putri Rahmawati', 'putri@gmail.com', '$2y$10$RL0dNV5XrQFdkC53xxdp/Ob3/3VFN.6BKBApVn969cql6nKgLiDWS', 'pegawai', '2026-07-04 02:58:06')
ON DUPLICATE KEY UPDATE email=email;
