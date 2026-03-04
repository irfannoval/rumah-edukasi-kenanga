-- Database: rumah_edukasi
-- Sistem Informasi Rumah Edukasi Kenanga Indramayu

CREATE DATABASE IF NOT EXISTS rumah_edukasi;
USE rumah_edukasi;

-- Table: users (untuk semua role: admin, pengajar, peserta)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    no_hp VARCHAR(15),
    alamat TEXT,
    role ENUM('admin', 'pengajar', 'peserta') NOT NULL DEFAULT 'peserta',
    foto_profil VARCHAR(255),
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table: kegiatan
CREATE TABLE kegiatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kegiatan VARCHAR(200) NOT NULL,
    deskripsi TEXT,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    waktu_mulai TIME NOT NULL,
    waktu_selesai TIME NOT NULL,
    lokasi VARCHAR(255),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    radius_meter INT DEFAULT 100,
    batas_terlambat INT DEFAULT 15 COMMENT 'Batas keterlambatan dalam menit',
    pengajar_id INT,
    status ENUM('aktif', 'selesai', 'dibatalkan') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pengajar_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Table: pendaftaran_peserta
CREATE TABLE pendaftaran_peserta (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kegiatan_id INT NOT NULL,
    peserta_id INT NOT NULL,
    tanggal_daftar TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status_pendaftaran ENUM('pending', 'diterima', 'ditolak') DEFAULT 'pending',
    catatan TEXT,
    FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE CASCADE,
    FOREIGN KEY (peserta_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_pendaftaran (kegiatan_id, peserta_id)
);

-- Table: absensi
CREATE TABLE absensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kegiatan_id INT NOT NULL,
    peserta_id INT NOT NULL,
    tanggal_absen DATE NOT NULL,
    waktu_absen TIME NOT NULL,
    foto_absen VARCHAR(255) NOT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    jarak_meter DECIMAL(10, 2),
    status_kehadiran ENUM('Hadir', 'Terlambat', 'Alpha') DEFAULT 'Hadir',
    catatan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE CASCADE,
    FOREIGN KEY (peserta_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_absensi (kegiatan_id, peserta_id, tanggal_absen)
);

-- Table: materi
CREATE TABLE materi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kegiatan_id INT NOT NULL,
    judul_materi VARCHAR(200) NOT NULL,
    deskripsi TEXT,
    file_path VARCHAR(255) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    pengajar_id INT,
    tanggal_upload TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE CASCADE,
    FOREIGN KEY (pengajar_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Table: notifikasi
CREATE TABLE notifikasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    judul VARCHAR(200) NOT NULL,
    pesan TEXT NOT NULL,
    tipe ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert default admin
INSERT INTO users (username, password, nama_lengkap, email, no_hp, role, status) 
VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
 'Administrator', 'admin@rumahedukasi.id', '081234567890', 'admin', 'aktif');
-- Password default: password

-- Insert sample pengajar
INSERT INTO users (username, password, nama_lengkap, email, no_hp, role, status) 
VALUES 
('pengajar1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
 'Budi Santoso', 'budi@rumahedukasi.id', '081234567891', 'pengajar', 'aktif');

-- Insert sample peserta
INSERT INTO users (username, password, nama_lengkap, email, no_hp, role, status) 
VALUES 
('peserta1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
 'Ahmad Rizki', 'ahmad@email.com', '081234567892', 'peserta', 'aktif');

-- Insert sample kegiatan
INSERT INTO kegiatan (nama_kegiatan, deskripsi, tanggal_mulai, tanggal_selesai, 
                      waktu_mulai, waktu_selesai, lokasi, latitude, longitude, 
                      radius_meter, batas_terlambat, pengajar_id, status) 
VALUES 
('Pelatihan Digital Marketing untuk UMKM', 
 'Pelatihan komprehensif tentang strategi digital marketing untuk meningkatkan penjualan UMKM',
 '2026-02-10', '2026-02-28', '09:00:00', '12:00:00',
 'Rumah Edukasi Kenanga, Indramayu',
 -6.326440, 108.324130, 100, 15, 2, 'aktif');
