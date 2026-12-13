
<?php

require_once __DIR__ . '/../app/middleware/auth.php';
require_once __DIR__ . '/../app/config/DatabaseConnection.php';

$db = DatabaseConnection::connect();

// Pastikan permintaan menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('users.php');
}

// Validasi token keamanan
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    die('Permintaan tidak valid. Silakan kembali dan coba lagi.');
}

// Validasi ID pengguna
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    redirect('users.php');
}

// Cegah pengguna menonaktifkan akunnya sendiri
if (
    (int) $id === (int) $_SESSION['user']['id']
) {
    $_SESSION['users_error'] = 'Anda tidak dapat mengubah status akun sendiri.';
    redirect('users.php');
}

// Ambil status akun
$stmt = $db->prepare("
    SELECT id, status
    FROM users
    WHERE id = :id
    LIMIT 1
");

$stmt->execute(['id' => $id]);

$user = $stmt->fetch();

if (!$user) {
    $_SESSION['users_error'] = 'Pengguna tidak ditemukan.';
    redirect('users.php');
}

// Balik status akun
$statusBaru = $user['status'] === 'aktif'
    ? 'nonaktif'
    : 'aktif';

$update = $db->prepare("
    UPDATE users
    SET status = :status,
        updated_at = NOW()
    WHERE id = :id
");

$update->execute([
    'status' => $statusBaru,
    'id' => $id
]);

$_SESSION['users_success'] = $statusBaru === 'aktif'
    ? 'Akun berhasil diaktifkan.'
    : 'Akun berhasil dinonaktifkan.';

redirect('users.php');