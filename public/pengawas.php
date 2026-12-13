
<?php

require_once __DIR__ . '/../app/middleware/auth.php';
require_once __DIR__ . '/../app/config/DatabaseConnection.php';

$db = DatabaseConnection::connect();

$pesan = '';
$error = '';
$editData = null;

// PROSES TAMBAH DATA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');
    $aksi = $_POST['aksi'] ?? '';

    if ($nama === '') {
        $error = 'Nama pengawas wajib diisi.';
    } else {

        try {

            if ($aksi === 'tambah') {

                $stmt = $db->prepare(
                    "INSERT INTO pengawas (nama) VALUES (?)"
                );

                $stmt->execute([$nama]);

                $pesan = 'Data pengawas berhasil ditambahkan.';

            } elseif ($aksi === 'edit') {

                $id = (int) ($_POST['id'] ?? 0);

                $stmt = $db->prepare(
                    "UPDATE pengawas SET nama = ? WHERE id = ?"
                );

                $stmt->execute([$nama, $id]);

                $pesan = 'Data pengawas berhasil diperbarui.';

            }

        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan saat menyimpan data.';
        }
    }
}

// PROSES HAPUS DATA
if (isset($_GET['hapus'])) {

    $id = (int) $_GET['hapus'];

    try {

        $stmt = $db->prepare(
            "DELETE FROM pengawas WHERE id = ?"
        );

        $stmt->execute([$id]);

        $pesan = 'Data pengawas berhasil dihapus.';

    } catch (PDOException $e) {

        $error = 'Data pengawas gagal dihapus.';

    }
}

// MENGAMBIL DATA UNTUK EDIT
if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $stmt = $db->prepare(
        "SELECT * FROM pengawas WHERE id = ?"
    );

    $stmt->execute([$id]);

    $editData = $stmt->fetch();

}

// MENGAMBIL SELURUH DATA
$stmt = $db->query("
    SELECT
        pg.id,
        pg.nama,
        pg.created_at,
        COUNT(pc.id) AS jumlah_pencacah
    FROM pengawas pg
    LEFT JOIN pencacah pc ON pc.pengawas_id = pg.id
    GROUP BY pg.id, pg.nama, pg.created_at
    ORDER BY pg.nama ASC
");

$dataPengawas = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Data Pengawas - Tanda Terima NTP</title>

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

<!-- KONTEN -->
<div class="main-content">

    <div class="mb-4">
        <h4>Data Pengawas</h4>
        <p class="text-muted">
            Kelola data pengawas dokumen NTP.
        </p>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-success">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <!-- FORM -->
    <div class="content-card mb-4">

        <h5 class="mb-3">
            <?= $editData ? 'Edit Pengawas' : 'Tambah Pengawas' ?>
        </h5>

        <form method="POST">

            <input type="hidden" name="aksi"
                   value="<?= $editData ? 'edit' : 'tambah' ?>">

            <?php if ($editData): ?>
                <input type="hidden" name="id"
                       value="<?= (int) $editData['id'] ?>">
            <?php endif; ?>

            <div class="row align-items-end">

                <div class="col-md-8 mb-3">
                    <label class="form-label">Nama Pengawas</label>

                    <input
                        type="text"
                        name="nama"
                        class="form-control"
                        placeholder="Masukkan nama pengawas"
                        value="<?= e($editData['nama'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="col-md-4 mb-3">

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>

                        <?= $editData ? 'Simpan Perubahan' : 'Tambah Data' ?>
                    </button>

                    <?php if ($editData): ?>
                        <a href="pengawas.php" class="btn btn-secondary">
                            Batal
                        </a>
                    <?php endif; ?>

                </div>

            </div>

        </form>

    </div>

    <!-- TABEL DATA -->
    <div class="content-card">

        <div class="d-flex justify-content-between mb-3">

            <h5>Daftar Pengawas</h5>

            <span class="badge text-bg-primary">
                Total: <?= count($dataPengawas) ?> Pengawas
            </span>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Nama Pengawas</th>
                        <th>Jumlah Pencacah</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($dataPengawas)): ?>

                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                Belum ada data pengawas.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($dataPengawas as $i => $data): ?>

                            <tr>

                                <td><?= $i + 1 ?></td>

                                <td>
                                    <strong><?= e($data['nama']) ?></strong>
                                </td>

                                <td>
                                    <?= (int) $data['jumlah_pencacah'] ?> orang
                                </td>

                                <td>

                                    <a
                                        href="pengawas.php?edit=<?= (int) $data['id'] ?>"
                                        class="btn btn-sm btn-warning"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <a
                                        href="pengawas.php?hapus=<?= (int) $data['id'] ?>"
                                        class="btn btn-sm btn-danger"
                                        onclick="return confirm('Yakin ingin menghapus pengawas ini?')"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
