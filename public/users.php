
<?php

require_once __DIR__ . '/../app/middleware/auth.php';
require_once __DIR__ . '/../app/config/DatabaseConnection.php';

$db = DatabaseConnection::connect();
// Buat token keamanan
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Ambil pesan notifikasi
$success = $_SESSION['users_success'] ?? '';
$error = $_SESSION['users_error'] ?? '';

unset($_SESSION['users_success'], $_SESSION['users_error']);

// Ambil seluruh data pengguna
$stmt = $db->query("
    SELECT id, nama, username, status, created_at
    FROM users
    ORDER BY id DESC
");

$users = $stmt->fetchAll();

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
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= e($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= e($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">

        <div>
            <h3 class="fw-bold mb-1">Manajemen Users</h3>
            <p class="text-muted mb-0">
                Kelola akun pengguna aplikasi Tanda Terima NTP.
            </p>
        </div>

        <a href="users-tambah.php" class="btn btn-primary mt-3 mt-md-0">
            <i class="bi bi-person-plus me-1"></i>
            Tambah Pengguna
        </a>

    </div>

    <div class="card shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <h5 class="fw-semibold mb-0">Daftar Pengguna</h5>

                <span class="badge bg-primary">
                    <?= count($users) ?> Pengguna
                </span>

            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Status</th>
                            <th>Tanggal Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($users) > 0): ?>

                            <?php foreach ($users as $index => $user): ?>

                                <tr>

                                    <td><?= $index + 1 ?></td>

                                    <td class="fw-semibold">
                                        <?= e($user['nama']) ?>
                                    </td>

                                    <td>
                                        <?= e($user['username']) ?>
                                    </td>

                                    <td>
                                        <?php if ($user['status'] === 'aktif'): ?>
                                            <span class="badge bg-success">
                                                Aktif
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                Nonaktif
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?= date('d-m-Y', strtotime($user['created_at'])) ?>
                                    </td>

                                    <td>
                                        <a
                                            href="users-edit.php?id=<?= (int) $user['id'] ?>"
                                            class="btn btn-sm btn-warning"
                                            title="Edit pengguna"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <?php if ((int) $user['id'] !== (int) $_SESSION['user']['id']): ?>

                                            <form
                                                method="POST"
                                                action="users-status.php"
                                                class="d-inline"
                                                onsubmit="return confirm('Apakah Anda yakin ingin mengubah status akun ini?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $user['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e($_SESSION['csrf_token']) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm <?= $user['status'] === 'aktif' ? 'btn-danger' : 'btn-success' ?>"
                                                    title="<?= $user['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?> pengguna"
                                                >
                                                    <i class="bi <?= $user['status'] === 'aktif' ? 'bi-person-x' : 'bi-person-check' ?>"></i>
                                                </button>
                                            </form>

                                        <?php endif; ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Belum ada pengguna.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

</body>
</html>