<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'pendaftar') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id_user = $_SESSION['user_id'];
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

$json_input = json_decode(file_get_contents('php://input'), true);
if ($json_input) {
    $_POST = array_merge($_POST, $json_input);
}
if (!$action && isset($_POST['action'])) {
    $action = $_POST['action'];
}

function getPendaftar($pdo, $id_user) {
    $stmt = $pdo->prepare("SELECT * FROM pendaftar WHERE id_user = ?");
    $stmt->execute([$id_user]);
    return $stmt->fetch();
}

switch ($action) {
    case 'dashboard_stats':
        $pendaftar = getPendaftar($pdo, $id_user);
        $status_berkas = 'Belum Upload';
        $status_seleksi = 'Menunggu';
        $berkas_data = null;
        $hasil_data = null;
        $orang_tua = null;
        $alamat = null;

        if ($pendaftar) {
            $id_pendaftar = $pendaftar['id_pendaftar'];
            
            $stmtBerkas = $pdo->prepare("SELECT * FROM berkas WHERE id_pendaftar = ?");
            $stmtBerkas->execute([$id_pendaftar]);
            $berkas_data = $stmtBerkas->fetch();
            if ($berkas_data) {
                $status_berkas = $berkas_data['status_verifikasi'];
            }

            $stmtHasil = $pdo->prepare("SELECT * FROM hasil_seleksi WHERE id_pendaftar = ?");
            $stmtHasil->execute([$id_pendaftar]);
            $hasil_data = $stmtHasil->fetch();
            if ($hasil_data) {
                $status_seleksi = $hasil_data['status'];
            }

            $stmtOrtu = $pdo->prepare("SELECT * FROM orang_tua WHERE id_pendaftar = ?");
            $stmtOrtu->execute([$id_pendaftar]);
            $orang_tua = $stmtOrtu->fetch();

            $stmtAlamat = $pdo->prepare("SELECT * FROM alamat WHERE id_pendaftar = ?");
            $stmtAlamat->execute([$id_pendaftar]);
            $alamat = $stmtAlamat->fetch();
        }

        echo json_encode([
            'success' => true,
            'pendaftar' => $pendaftar,
            'orang_tua' => $orang_tua,
            'alamat' => $alamat,
            'berkas' => $berkas_data,
            'hasil' => $hasil_data,
            'status_berkas' => $status_berkas,
            'status_seleksi' => $status_seleksi
        ]);
        break;

    case 'submit_formulir':
        $pendaftar = getPendaftar($pdo, $id_user);
        if ($pendaftar) {
            echo json_encode(['success' => false, 'message' => 'Anda sudah mengisi formulir.']);
            exit;
        }

        try {
            $pdo->beginTransaction();
            
            $stmtPendaftar = $pdo->prepare("INSERT INTO pendaftar 
                (id_user, nisn, nik, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, agama, anak_ke, jumlah_saudara, asal_tk) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtPendaftar->execute([
                $id_user, $_POST['nisn']??'', $_POST['nik']??'', $_POST['nama_lengkap']??'', $_POST['jenis_kelamin']??'', $_POST['tempat_lahir']??'', 
                $_POST['tanggal_lahir']??'', $_POST['agama']??'', $_POST['anak_ke']??0, $_POST['jumlah_saudara']??0, $_POST['asal_tk']??''
            ]);
            $id_pendaftar = $pdo->lastInsertId();

            $stmtOrangTua = $pdo->prepare("INSERT INTO orang_tua 
                (id_pendaftar, nama_ayah, pekerjaan_ayah, nama_ibu, pekerjaan_ibu, no_hp, email_orangtua) 
                VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmtOrangTua->execute([
                $id_pendaftar, $_POST['nama_ayah']??'', $_POST['pekerjaan_ayah']??'', $_POST['nama_ibu']??'', 
                $_POST['pekerjaan_ibu']??'', $_POST['no_hp']??'', $_POST['email_orangtua']??''
            ]);

            $stmtAlamat = $pdo->prepare("INSERT INTO alamat 
                (id_pendaftar, alamat, rt, rw, desa, kecamatan, kabupaten, provinsi, kode_pos) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtAlamat->execute([
                $id_pendaftar, $_POST['alamat']??'', $_POST['rt']??'', $_POST['rw']??'', $_POST['desa']??'', 
                $_POST['kecamatan']??'', $_POST['kabupaten']??'', $_POST['provinsi']??'', $_POST['kode_pos']??''
            ]);

            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Formulir berhasil disimpan!']);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()]);
        }
        break;

    case 'upload_berkas':
        $pendaftar = getPendaftar($pdo, $id_user);
        if (!$pendaftar) {
            echo json_encode(['success' => false, 'message' => 'Isi formulir terlebih dahulu.']);
            exit;
        }

        $id_pendaftar = $pendaftar['id_pendaftar'];
        $stmtBerkas = $pdo->prepare("SELECT id_berkas FROM berkas WHERE id_pendaftar = ?");
        $stmtBerkas->execute([$id_pendaftar]);
        if ($stmtBerkas->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Berkas sudah pernah diupload.']);
            exit;
        }

        $upload_dir = '../uploads/';
        $allowed_doc = ['pdf', 'jpg', 'jpeg', 'png'];
        $allowed_img = ['jpg', 'jpeg', 'png'];
        $max_size = 2097152;

        function validateFile($file, $allowed_exts, $max_size) {
            if ($file['error'] !== UPLOAD_ERR_OK) return false;
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed_exts)) return false;
            if ($file['size'] > $max_size) return false;
            return true;
        }

        if (!isset($_FILES['akta_lahir']) || !isset($_FILES['kartu_keluarga']) || !isset($_FILES['foto'])) {
            echo json_encode(['success' => false, 'message' => 'Berkas tidak lengkap.']);
            exit;
        }

        if (!validateFile($_FILES['akta_lahir'], $allowed_doc, $max_size) ||
            !validateFile($_FILES['kartu_keluarga'], $allowed_doc, $max_size) ||
            !validateFile($_FILES['foto'], $allowed_img, $max_size)) {
            echo json_encode(['success' => false, 'message' => 'Format atau ukuran file tidak valid. Maks 2MB.']);
            exit;
        }

        $akta_name = uniqid('akta_') . '.' . strtolower(pathinfo($_FILES['akta_lahir']['name'], PATHINFO_EXTENSION));
        $kk_name = uniqid('kk_') . '.' . strtolower(pathinfo($_FILES['kartu_keluarga']['name'], PATHINFO_EXTENSION));
        $foto_name = uniqid('foto_') . '.' . strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

        if (
            move_uploaded_file($_FILES['akta_lahir']['tmp_name'], $upload_dir . $akta_name) &&
            move_uploaded_file($_FILES['kartu_keluarga']['tmp_name'], $upload_dir . $kk_name) &&
            move_uploaded_file($_FILES['foto']['tmp_name'], $upload_dir . $foto_name)
        ) {
            $stmt = $pdo->prepare("INSERT INTO berkas (id_pendaftar, akta_lahir, kartu_keluarga, foto, status_verifikasi) VALUES (?, ?, ?, ?, 'Menunggu')");
            $stmt->execute([$id_pendaftar, $akta_name, $kk_name, $foto_name]);
            echo json_encode(['success' => true, 'message' => 'Berkas berhasil diupload!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal memindahkan file.']);
        }
        break;

    case 'get_pengumuman':
        $stmt = $pdo->query("SELECT * FROM pengumuman ORDER BY tanggal_publish DESC");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action not found']);
}
?>
