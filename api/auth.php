<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

// Ambil input JSON jika ada
$json_input = json_decode(file_get_contents('php://input'), true);
if ($json_input) {
    $_POST = array_merge($_POST, $json_input);
}
if (!$action && isset($_POST['action'])) {
    $action = $_POST['action'];
}

switch ($action) {
    case 'login':
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $expected_role = $_POST['expected_role'] ?? '';

        if (empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Email dan Password wajib diisi!']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($expected_role && $user['role'] !== $expected_role) {
                echo json_encode(['success' => false, 'message' => 'Akses ditolak: Akun Anda tidak sesuai dengan jenis login ini.']);
                exit;
            }

            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            echo json_encode(['success' => true, 'role' => $user['role']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Email atau Password salah!']);
        }
        break;

    case 'register':
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $konfirmasi = $_POST['konfirmasi'] ?? '';

        if (empty($nama) || empty($email) || empty($password) || empty($konfirmasi)) {
            echo json_encode(['success' => false, 'message' => 'Semua field wajib diisi!']);
            exit;
        }

        if ($password !== $konfirmasi) {
            echo json_encode(['success' => false, 'message' => 'Password dan Konfirmasi Password tidak cocok!']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id_user FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email sudah terdaftar!']);
            exit;
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $role = 'pendaftar';

        $insert = $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)");
        if ($insert->execute([$nama, $email, $hashedPassword, $role])) {
            echo json_encode(['success' => true, 'message' => 'Registrasi berhasil!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem.']);
        }
        break;

    case 'logout':
        session_unset();
        session_destroy();
        echo json_encode(['success' => true]);
        break;

    case 'session':
        if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
            echo json_encode([
                'success' => true,
                'user' => [
                    'id_user' => $_SESSION['user_id'],
                    'nama' => $_SESSION['nama'] ?? '',
                    'email' => $_SESSION['email'] ?? '',
                    'role' => $_SESSION['role']
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action not found']);
        break;
}
?>
