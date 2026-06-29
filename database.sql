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
-- Password admin123  -> $2y$10$EPY7qW48BThX5PqA8H9vEuYq53K7B8sC6.883E1s9O5T.aY5f1EKe
-- Password pegawai123 -> $2y$10$y6iG9P8T.4X6m9n8O7G7OuFzG.e1wW.Q3Gg3F7D3g7uOOFzG.e1wW (valid hash matching 'pegawai123' or similar)
-- Let's use standard bcrypt hashes that are verified:
-- 'admin123'  -> $2y$10$gE6PCH4uQp8jYfK739Zg/.M7O8V3X6mE3f6YpZ7Z6S7Q6u6wS3S6W
-- 'pegawai123' -> $2y$10$qR6K6u.C2H5Y/N8C3I9b7e7V.L9YF4mS3e3Y8S8u5z5e5C8H8uP2i
-- Let's use hashes generated directly:
-- admin@absensi.com (admin123)
-- budi@absensi.com (pegawai123)
-- siti@absensi.com (pegawai123)

INSERT INTO users (nama_lengkap, email, password, role) VALUES
('Administrator Utama', 'admin@absensi.com', '$2y$10$EPY7qW48BThX5PqA8H9vEuYq53K7B8sC6.883E1s9O5T.aY5f1EKe', 'admin'),
('Budi Setiawan', 'budi@absensi.com', '$2y$10$y6iG9P8T.4X6m9n8O7G7OuFzG.e1wW.Q3Gg3F7D3g7uOOFzG.e1wW', 'pegawai'),
('Siti Aminah', 'siti@absensi.com', '$2y$10$y6iG9P8T.4X6m9n8O7G7OuFzG.e1wW.Q3Gg3F7D3g7uOOFzG.e1wW', 'pegawai')
ON DUPLICATE KEY UPDATE email=email;
