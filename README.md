# Sistem PPDB Online SDN CIPEUNDEUY 01

Sistem Penerimaan Peserta Didik Baru (PPDB) Online berbasis Web untuk SDN CIPEUNDEUY 01. Dibangun dengan HTML, CSS (Bootstrap 5), Vanilla Javascript untuk frontend, dan PHP + MySQL untuk API backend.

## Fitur Utama
- **Pendaftaran Siswa Baru:** Alur pendaftaran mandiri oleh wali murid.
- **Formulir Biodata:** Pengisian data siswa, orang tua, dan alamat lengkap.
- **Upload Berkas:** Pengunggahan dokumen pendaftaran (Kartu Keluarga, Akta Kelahiran, Pas Foto) dengan batasan format dan ukuran (Maks 2MB).
- **Dashboard Pendaftar & Admin:** Pendaftar dapat memantau status seleksi, sedangkan Admin dapat memverifikasi berkas pendaftar dan mencetak kelulusan.
- **Sistem Pengumuman:** Admin dapat memberikan pengumuman yang dapat dilihat langsung oleh seluruh pendaftar.

## Prasyarat Server (Environment)
Pastikan Anda sudah menginstal aplikasi server lokal seperti **XAMPP**, **WAMP**, atau **MAMP**.
- PHP minimal versi 7.4 (Disarankan versi 8+)
- MySQL / MariaDB
- Ekstensi PHP yang aktif: `pdo_mysql`, `session`, `json`

## Cara Instalasi & Setup Sistem

### 1. Menyiapkan Folder Proyek
1. Clone repository ini atau *copy* folder proyek (misalnya dengan nama folder `ppdb`).
2. Pindahkan atau paste folder tersebut ke dalam direktori server lokal Anda:
   - Jika menggunakan **XAMPP**: Pindahkan ke dalam folder `htdocs/` (Misalnya: `C:\xampp\htdocs\ppdb` atau `/Applications/XAMPP/xamppfiles/htdocs/ppdb`).
   - Jika menggunakan **MAMP**: Pindahkan ke dalam folder `htdocs/`.

### 2. Konfigurasi Database
1. Buka aplikasi XAMPP/MAMP Control Panel, lalu jalankan **Apache** dan **MySQL**.
2. Buka browser dan akses **phpMyAdmin** melalui URL: `http://localhost/phpmyadmin`
3. Buat database baru dengan nama yang sama seperti di sistem, yaitu: **`ppdb_sdn_cipeundeuy`**
4. Pilih database `ppdb_sdn_cipeundeuy` yang baru saja dibuat, lalu klik menu **Import**.
5. Pilih file **`database.sql`** yang ada di dalam folder proyek ini, kemudian klik **Go / Import** untuk mengunggah seluruh struktur tabel dan data bawaan.

### 3. Konfigurasi Koneksi PHP (Opsional)
Secara bawaan, sistem menggunakan username `root` dan password kosong (standar XAMPP). Jika Anda menggunakan password pada database MySQL Anda, sesuaikan pengaturannya:
1. Buka file `config/database.php` menggunakan teks editor (VS Code, Sublime, Notepad, dsb).
2. Ubah variabel berikut jika diperlukan:
   ```php
   $host = 'localhost';
   $dbname = 'ppdb_sdn_cipeundeuy';
   $username = 'root'; // Ubah sesuai konfigurasi MySQL Anda
   $password = '';     // Ubah sesuai konfigurasi MySQL Anda
   ```

### 4. Menjalankan Aplikasi
Buka browser dan ketikkan alamat berikut:
- **`http://localhost/ppdb/`**

### Akses Login Default
**Admin Portal** (`http://localhost/ppdb/auth/login_admin.html`)
- **Email:** `admin@sdncipeundeuy01.sch.id`
- **Password:** `admin123`

Untuk **Pendaftar**, Anda dapat melakukan registrasi akun baru langsung melalui halaman pendaftaran.

---

## Tentang Folder Penting
- `/admin` : Berisi halaman-halaman (UI) khusus untuk pengurus admin PPDB.
- `/pendaftar` : Halaman interaktif (UI) untuk pendaftar melengkapi data dan upload berkas.
- `/api` : Kumpulan *script* backend PHP yang menangani *logic*, database, dan proses server.
- `/uploads` : Tempat di mana semua berkas gambar/pdf yang diunggah pendaftar akan tersimpan. Pastikan folder ini memiliki izin tulis (*write permission*).

## Dukungan & Keamanan
Aplikasi ini menggunakan prepared statement PDO untuk mencegah serangan SQL Injection dan proses *hashing* otomatis pada *password* pengguna (menggunakan `password_hash()` BCRYPT bawaan PHP) demi keamanan data.
