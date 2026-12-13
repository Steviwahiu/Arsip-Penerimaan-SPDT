
<?php

require_once __DIR__ . '/../app/middleware/auth.php';
require_once __DIR__ . '/../app/config/DatabaseConnection.php';

$db = DatabaseConnection::connect();

$error = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    redirect('users.php');
}

// Ambil data pengguna
$stmt = $db->prepare("
    SELECT id, nama, username
    FROM users
    WHERE id = :id
    LIMIT 1
");

$stmt->execute(['id' => $id]);

$user = $stmt->fetch();

if (!$user) {
    redirect('users.php');
}

$nama = $user['nama'];
$username = $user['username'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    if ($nama === '' || $username === '') {

        $error = 'Nama dan username wajib diisi.';

    } elseif ($password !== '' && strlen($password) < 8) {

        $error = 'Password baru minimal harus 8 karakter.';

    } elseif ($password !== '' && $password !== $konfirmasi_password) {

        $error = 'Konfirmasi password tidak sesuai.';

    } else {

        // Periksa apakah username digunakan akun lain
        $cek = $db->prepare("
            SELECT id
            FROM users
            WHERE username = :username
            AND id != :id
            LIMIT 1
        ");

        $cek->execute([
            'username' => $username,
            'id' => $id
        ]);

        if ($cek->fetch()) {

            $error = 'Username sudah digunakan oleh pengguna lain.';

        } else {

            if ($password !== '') {

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $update = $db->prepare("
                    UPDATE users
                    SET nama = :nama,
                        username = :username,
                        password = :password,
                        updated_at = NOW()
                    WHERE id = :id
                ");

                $update->execute([
                    'nama' => $nama,
                    'username' => $username,
                    'password' => $passwordHash,
                    'id' => $id
                ]);

            } else {

                $update = $db->prepare("
                    UPDATE users
                    SET nama = :nama,
                        username = :username,
                        updated_at = NOW()
                    WHERE id = :id
                ");

                $update->execute([
                    'nama' => $nama,
                    'username' => $username,
                    'id' => $id
                ]);
            }

            // Perbarui sesi jika akun yang diedit sedang login
            if ((int) $_SESSION['user']['id'] === (int) $id) {
                $_SESSION['user']['nama'] = $nama;
                $_SESSION['user']['username'] = $username;
            }

            redirect('users.php');
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Tanda Terima NTP</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            background: #f4f7fb;
            font-family: Arial, sans-serif;
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
            background: #123b69;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 18px;
            color: white;
        }

        .brand {
            font-size: 19px;
            font-weight: bold;
            padding: 10px;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: #dce8f7;
            text-decoration: none;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #245b91;
            color: white;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .content-card {
            background: white;
            border: none;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }
        /* HEADER PENGAWAS */
        .pengawas-header {
            background: #eaf1fa;
            color: #123b69;
            padding: 12px 15px;
            font-weight: bold;
            font-size: 13px;
            border: 1px solid #dee2e6;
            border-bottom: none;
            border-radius: 8px 8px 0 0;
        }

        /* TABEL TANDA TERIMA */
        .table-rekap {
            font-size: 12px;
            white-space: nowrap;
            margin-bottom: 25px;
        }

        .table-rekap th {
            background: #f8f9fa;
            font-weight: 600;
            text-align: center;
            vertical-align: middle;
            padding: 10px 8px;
        }

        .table-rekap td {
            padding: 8px;
            vertical-align: middle;
        }

        .table-rekap tbody tr:hover {
            background: #f5f8fc;
        }

        /* SUBTOTAL PENGAWAS */
        .subtotal td {
            background: #f0f4fa !important;
            font-weight: bold;
            color: #123b69;
            border-top: 2px solid #cbd5e1;
        }

        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<?php require __DIR__ . '/../views/layouts/sidebar.php'; ?>

<div class="main-content">

    <div class="mb-4">
        <h3 class="fw-bold mb-1">Edit Pengguna</h3>
        <p class="text-muted mb-0">
            Perbarui informasi akun pengguna.
        </p>
    </div>

    <div class="card shadow-sm">

        <div class="card-body p-4">

            <h5 class="fw-semibold mb-4">Formulir Edit Pengguna</h5>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Lengkap</label>
                    <input
                        type="text"
                        name="nama"
                        class="form-control"
                        value="<?= e($nama) ?>"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Username</label>
                    <input
                        type="text"
                        name="username"
                        class="form-control"
                        value="<?= e($username) ?>"
                        required
                    >
                </div>

                <hr class="my-4">

                <h6 class="fw-semibold mb-3">Ganti Password (Opsional)</h6>

                <div class="mb-3">
                    <label class="form-label">Password Baru</label>
                    <input
                        type="password"
                        name="password"
                        class="form-control"
                        minlength="8"
                        placeholder="Kosongkan jika tidak ingin mengubah password"
                    >
                </div>

                <div class="mb-4">
                    <label class="form-label">Konfirmasi Password Baru</label>
                    <input
                        type="password"
                        name="konfirmasi_password"
                        class="form-control"
                        minlength="8"
                        placeholder="Ulangi password baru"
                    >
                </div>

                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-1"></i>
                    Jika password dikosongkan, password lama tidak akan berubah.
                </div>

                <div class="d-flex gap-2">

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Simpan Perubahan
                    </button>

                    <a href="users.php" class="btn btn-secondary">
                        Kembali
                    </a>

                </div>

            </form>

        </div>

    </div>

</div>

</body>
</html>