
<?php

require_once __DIR__ . '/app/config/DatabaseConnection.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nama === '' || $username === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } else {
        try {
            $db = DatabaseConnection::connect();

            $stmt = $db->prepare(
                "SELECT id FROM users WHERE username = ?"
            );
            $stmt->execute([$username]);

            if ($stmt->fetch()) {
                $error = 'Username sudah digunakan.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $db->prepare(
                    "INSERT INTO users (nama, username, password, role)
                     VALUES (?, ?, ?, 'admin')"
                );

                $stmt->execute([$nama, $username, $hash]);

                $message = 'Akun Admin berhasil dibuat.';
            }

        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan database.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container d-flex justify-content-center align-items-center min-vh-100">

    <div class="card shadow-sm border-0 p-4" style="width: 420px;">

        <h4 class="text-center mb-3">Buat Akun Admin</h4>

        <?php if ($message): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($message) ?>
            </div>
            <a href="public/login.php" class="btn btn-primary w-100">
                Ke Halaman Login
            </a>
        <?php else: ?>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password"
                           class="form-control" minlength="8" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Buat Akun Admin
                </button>

            </form>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
