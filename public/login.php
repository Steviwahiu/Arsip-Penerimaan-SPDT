<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../app/config/DatabaseConnection.php';
require_once __DIR__ . '/../app/helpers/functions.php';


if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $db = DatabaseConnection::connect();

    $stmt = $db->prepare(
        "SELECT * FROM users WHERE username = :username LIMIT 1"
    );

    $stmt->execute([
        'username' => $username
    ]);

    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {

        // Periksa status akun
        if ($user['status'] !== 'aktif') {

            $error = 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.';

        } else {

            session_regenerate_id(true);

            $_SESSION['user'] = [
                'id' => $user['id'],
                'nama' => $user['nama'],
                'username' => $user['username'],
                'role' => 'admin'
            ];

            redirect('dashboard.php');
        }

    } else {

        $error = 'Username atau password salah.';

    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Tanda Terima NTP</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container d-flex justify-content-center align-items-center min-vh-100">

    <div class="card shadow-sm border-0 p-4" style="width: 400px;">

        <h4 class="text-center mb-2">Tanda Terima NTP</h4>
        <p class="text-center text-muted">Silakan login untuk melanjutkan</p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Login
            </button>

        </form>

    </div>

</div>

</body>
</html>