CREATE DATABASE IF NOT EXISTS ppdb_sdn_cipeundeuy;
USE ppdb_sdn_cipeundeuy;

CREATE TABLE IF NOT EXISTS users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'pendaftar') NOT NULL DEFAULT 'pendaftar',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS pendaftar (
    id_pendaftar INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    nisn VARCHAR(20) DEFAULT NULL,
    nik VARCHAR(20) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('Laki-laki', 'Perempuan') NOT NULL,
    tempat_lahir VARCHAR(50) NOT NULL,
    tanggal_lahir DATE NOT NULL,
    agama VARCHAR(20) NOT NULL,
    anak_ke INT NOT NULL,
    jumlah_saudara INT NOT NULL,
    asal_tk VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS orang_tua (
    id_orangtua INT AUTO_INCREMENT PRIMARY KEY,
    id_pendaftar INT NOT NULL,
    nama_ayah VARCHAR(100) NOT NULL,
    pekerjaan_ayah VARCHAR(50) NOT NULL,
    nama_ibu VARCHAR(100) NOT NULL,
    pekerjaan_ibu VARCHAR(50) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    email_orangtua VARCHAR(100) DEFAULT NULL,
    FOREIGN KEY (id_pendaftar) REFERENCES pendaftar(id_pendaftar) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS alamat (
    id_alamat INT AUTO_INCREMENT PRIMARY KEY,
    id_pendaftar INT NOT NULL,
    alamat TEXT NOT NULL,
    rt VARCHAR(5) NOT NULL,
    rw VARCHAR(5) NOT NULL,
    desa VARCHAR(50) NOT NULL,
    kecamatan VARCHAR(50) NOT NULL,
    kabupaten VARCHAR(50) NOT NULL,
    provinsi VARCHAR(50) NOT NULL,
    kode_pos VARCHAR(10) NOT NULL,
    FOREIGN KEY (id_pendaftar) REFERENCES pendaftar(id_pendaftar) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS berkas (
    id_berkas INT AUTO_INCREMENT PRIMARY KEY,
    id_pendaftar INT NOT NULL,
    akta_lahir VARCHAR(255) NOT NULL,
    kartu_keluarga VARCHAR(255) NOT NULL,
    foto VARCHAR(255) NOT NULL,
    status_verifikasi ENUM('Menunggu', 'Terverifikasi', 'Ditolak') DEFAULT 'Menunggu',
    catatan_admin TEXT DEFAULT NULL,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pendaftar) REFERENCES pendaftar(id_pendaftar) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS pengumuman (
    id_pengumuman INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(255) NOT NULL,
    isi_pengumuman TEXT NOT NULL,
    tanggal_publish TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS hasil_seleksi (
    id_hasil INT AUTO_INCREMENT PRIMARY KEY,
    id_pendaftar INT NOT NULL,
    status ENUM('Lulus', 'Tidak Lulus', 'Menunggu') DEFAULT 'Menunggu',
    keterangan TEXT DEFAULT NULL,
    tanggal_pengumuman DATE DEFAULT NULL,
    FOREIGN KEY (id_pendaftar) REFERENCES pendaftar(id_pendaftar) ON DELETE CASCADE
);

-- Insert Default Admin
INSERT INTO users (nama, email, password, role) VALUES 
('Admin PPDB', 'admin@sdncipeundeuy01.sch.id', '$2y$12$0DiTN64eaVZKwrDsZrRjv.73NnJvzi2GoBvvkFHPTZ6hAqtZqcZx6', 'admin');
-- Password: admin123
