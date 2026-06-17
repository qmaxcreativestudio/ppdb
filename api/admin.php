<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');
$json_input = json_decode(file_get_contents('php://input'), true);
if ($json_input) $_POST = array_merge($_POST, $json_input);
if (!$action && isset($_POST['action'])) $action = $_POST['action'];

switch ($action) {
    case 'dashboard_stats':
        $total = $pdo->query("SELECT COUNT(*) FROM pendaftar")->fetchColumn();
        $menunggu = $pdo->query("SELECT COUNT(*) FROM berkas WHERE status_verifikasi = 'Menunggu'")->fetchColumn();
        $diterima = $pdo->query("SELECT COUNT(*) FROM berkas WHERE status_verifikasi = 'Terverifikasi'")->fetchColumn();
        $ditolak = $pdo->query("SELECT COUNT(*) FROM berkas WHERE status_verifikasi = 'Ditolak'")->fetchColumn();
        $lulus = $pdo->query("SELECT COUNT(*) FROM hasil_seleksi WHERE status = 'Lulus'")->fetchColumn();
        $recent = $pdo->query("SELECT p.nama_lengkap, p.created_at FROM pendaftar p ORDER BY p.created_at DESC LIMIT 5")->fetchAll();
        
        echo json_encode(['success' => true, 'data' => [
            'total' => $total, 'menunggu' => $menunggu, 'diterima' => $diterima, 
            'ditolak' => $ditolak, 'lulus' => $lulus, 'recent' => $recent
        ]]);
        break;

    case 'get_pendaftar':
        $stmt = $pdo->query("SELECT p.id_pendaftar, p.nama_lengkap, p.nisn, u.email, p.created_at, b.status_verifikasi, h.status AS status_seleksi FROM pendaftar p JOIN users u ON p.id_user = u.id_user LEFT JOIN berkas b ON p.id_pendaftar = b.id_pendaftar LEFT JOIN hasil_seleksi h ON p.id_pendaftar = h.id_pendaftar ORDER BY p.created_at DESC");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    case 'get_pendaftar_detail':
        $id = $_GET['id'] ?? 0;
        $p = $pdo->prepare("SELECT p.*, u.email FROM pendaftar p JOIN users u ON p.id_user = u.id_user WHERE p.id_pendaftar = ?");
        $p->execute([$id]); $pendaftar = $p->fetch();

        $o = $pdo->prepare("SELECT * FROM orang_tua WHERE id_pendaftar = ?");
        $o->execute([$id]); $orang_tua = $o->fetch();

        $a = $pdo->prepare("SELECT * FROM alamat WHERE id_pendaftar = ?");
        $a->execute([$id]); $alamat = $a->fetch();

        $b = $pdo->prepare("SELECT * FROM berkas WHERE id_pendaftar = ?");
        $b->execute([$id]); $berkas = $b->fetch();

        $h = $pdo->prepare("SELECT * FROM hasil_seleksi WHERE id_pendaftar = ?");
        $h->execute([$id]); $hasil = $h->fetch();

        echo json_encode(['success' => true, 'data' => [
            'pendaftar' => $pendaftar, 'orang_tua' => $orang_tua, 'alamat' => $alamat, 'berkas' => $berkas, 'hasil' => $hasil
        ]]);
        break;

    case 'delete_pendaftar':
        try {
            $pdo->beginTransaction();
            $id = $_POST['id'];

            // 1. Dapatkan informasi id_user dan file berkas terlebih dahulu
            $u = $pdo->prepare("SELECT id_user FROM pendaftar WHERE id_pendaftar = ?");
            $u->execute([$id]);
            $id_user = $u->fetchColumn();

            $b = $pdo->prepare("SELECT akta_lahir, kartu_keluarga, foto FROM berkas WHERE id_pendaftar = ?");
            $b->execute([$id]);
            $berkas = $b->fetch();

            // 2. Hapus data utama (ini akan otomatis menghapus tabel relasi seperti alamat, orangtua, hasil karena ON DELETE CASCADE)
            $stmt = $pdo->prepare("DELETE FROM pendaftar WHERE id_pendaftar = ?");
            $stmt->execute([$id]);

            // 3. Hapus akun user pendaftar terkait
            if ($id_user) {
                $delUser = $pdo->prepare("DELETE FROM users WHERE id_user = ? AND role = 'pendaftar'");
                $delUser->execute([$id_user]);
            }

            $pdo->commit();

            // 4. Hapus file fisik dari server
            if ($berkas) {
                if ($berkas['akta_lahir'] && file_exists('../uploads/' . $berkas['akta_lahir'])) unlink('../uploads/' . $berkas['akta_lahir']);
                if ($berkas['kartu_keluarga'] && file_exists('../uploads/' . $berkas['kartu_keluarga'])) unlink('../uploads/' . $berkas['kartu_keluarga']);
                if ($berkas['foto'] && file_exists('../uploads/' . $berkas['foto'])) unlink('../uploads/' . $berkas['foto']);
            }

            echo json_encode(['success' => true, 'message' => 'Seluruh data dan akun berhasil dihapus permanen']);
        } catch(Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'update_pendaftar':
        try {
            $pdo->beginTransaction();
            $id = $_POST['id_pendaftar'];
            $pdo->prepare("UPDATE pendaftar SET nisn=?, nik=?, nama_lengkap=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, agama=?, anak_ke=?, jumlah_saudara=?, asal_tk=? WHERE id_pendaftar=?")
                ->execute([$_POST['nisn'], $_POST['nik'], $_POST['nama_lengkap'], $_POST['jenis_kelamin'], $_POST['tempat_lahir'], $_POST['tanggal_lahir'], $_POST['agama'], $_POST['anak_ke'], $_POST['jumlah_saudara'], $_POST['asal_tk'], $id]);

            $pdo->prepare("UPDATE orang_tua SET nama_ayah=?, pekerjaan_ayah=?, nama_ibu=?, pekerjaan_ibu=?, no_hp=?, email_orangtua=? WHERE id_pendaftar=?")
                ->execute([$_POST['nama_ayah'], $_POST['pekerjaan_ayah'], $_POST['nama_ibu'], $_POST['pekerjaan_ibu'], $_POST['no_hp'], $_POST['email_orangtua'], $id]);

            $pdo->prepare("UPDATE alamat SET alamat=?, rt=?, rw=?, desa=?, kecamatan=?, kabupaten=?, provinsi=?, kode_pos=? WHERE id_pendaftar=?")
                ->execute([$_POST['alamat'], $_POST['rt'], $_POST['rw'], $_POST['desa'], $_POST['kecamatan'], $_POST['kabupaten'], $_POST['provinsi'], $_POST['kode_pos'], $id]);
            
            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch(Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'get_berkas':
        if(isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT b.*, p.nama_lengkap FROM berkas b JOIN pendaftar p ON b.id_pendaftar = p.id_pendaftar WHERE b.id_berkas = ?");
            $stmt->execute([$_GET['id']]);
            echo json_encode(['success' => true, 'data' => $stmt->fetch()]);
        } else {
            $stmt = $pdo->query("SELECT b.*, p.nama_lengkap, p.nisn FROM berkas b JOIN pendaftar p ON b.id_pendaftar = p.id_pendaftar ORDER BY b.upload_date DESC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        }
        break;

    case 'verifikasi_berkas':
        try {
            $stmt = $pdo->prepare("UPDATE berkas SET status_verifikasi = ?, catatan_admin = ? WHERE id_berkas = ?");
            $stmt->execute([$_POST['status_verifikasi'], $_POST['catatan_admin'], $_POST['id_berkas']]);
            echo json_encode(['success' => true]);
        } catch(Exception $e) {
            echo json_encode(['success' => false]);
        }
        break;

    case 'get_pengumuman':
        if(isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT * FROM pengumuman WHERE id_pengumuman = ?");
            $stmt->execute([$_GET['id']]);
            echo json_encode(['success' => true, 'data' => $stmt->fetch()]);
        } else {
            $stmt = $pdo->query("SELECT * FROM pengumuman ORDER BY tanggal_publish DESC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        }
        break;

    case 'save_pengumuman':
        try {
            if(isset($_POST['id_pengumuman']) && $_POST['id_pengumuman'] > 0) {
                $stmt = $pdo->prepare("UPDATE pengumuman SET judul=?, isi_pengumuman=? WHERE id_pengumuman=?");
                $stmt->execute([$_POST['judul'], $_POST['isi_pengumuman'], $_POST['id_pengumuman']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO pengumuman (judul, isi_pengumuman) VALUES (?, ?)");
                $stmt->execute([$_POST['judul'], $_POST['isi_pengumuman']]);
            }
            echo json_encode(['success' => true]);
        } catch(Exception $e) {
            echo json_encode(['success' => false]);
        }
        break;

    case 'delete_pengumuman':
        $pdo->prepare("DELETE FROM pengumuman WHERE id_pengumuman=?")->execute([$_POST['id']]);
        echo json_encode(['success' => true]);
        break;

    case 'get_hasil':
        if(isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT p.id_pendaftar, p.nama_lengkap, h.status, h.keterangan FROM pendaftar p LEFT JOIN hasil_seleksi h ON p.id_pendaftar = h.id_pendaftar WHERE p.id_pendaftar = ?");
            $stmt->execute([$_GET['id']]);
            echo json_encode(['success' => true, 'data' => $stmt->fetch()]);
        } else {
            $stmt = $pdo->query("SELECT p.id_pendaftar, p.nama_lengkap, p.nisn, h.status FROM pendaftar p LEFT JOIN hasil_seleksi h ON p.id_pendaftar = h.id_pendaftar ORDER BY p.nama_lengkap ASC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        }
        break;

    case 'save_hasil':
        try {
            $id = $_POST['id_pendaftar'];
            $cek = $pdo->prepare("SELECT id_hasil FROM hasil_seleksi WHERE id_pendaftar = ?");
            $cek->execute([$id]);
            if($cek->fetch()) {
                $pdo->prepare("UPDATE hasil_seleksi SET status=?, keterangan=?, tanggal_pengumuman=? WHERE id_pendaftar=?")
                    ->execute([$_POST['status'], $_POST['keterangan'], date('Y-m-d'), $id]);
            } else {
                $pdo->prepare("INSERT INTO hasil_seleksi (id_pendaftar, status, keterangan, tanggal_pengumuman) VALUES (?, ?, ?, ?)")
                    ->execute([$id, $_POST['status'], $_POST['keterangan'], date('Y-m-d')]);
            }
            echo json_encode(['success' => true]);
        } catch(Exception $e) {
            echo json_encode(['success' => false]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action not found']);
}
?>
