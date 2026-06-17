<?php
$host = 'localhost';
$dbname = 'ppdb_sdn_cipeundeuy';
$username = 'root'; // Sesuaikan jika menggunakan username lain
$password = ''; // Sesuaikan jika menggunakan password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Koneksi ke database gagal: " . $e->getMessage());
}
?>
