
<?php

require_once __DIR__ . '/../app/middleware/auth.php';
require_once __DIR__ . '/../app/config/DatabaseConnection.php';

$db = DatabaseConnection::connect();

$pesan = '';
$error = '';
$editData = null;

// PROSES TAMBAH DAN EDIT DATA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');
    $pengawas_id = (int) ($_POST['pengawas_id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if ($nama === '') {

        $error = 'Nama pencacah wajib diisi.';

    } elseif ($pengawas_id <= 0) {

        $error = 'Pengawas wajib dipilih.';

    } else {

        try {

            if ($aksi === 'tambah') {

                $stmt = $db->prepare(
                    "INSERT INTO pencacah (nama, pengawas_id)
                     VALUES (?, ?)"
                );

                $stmt->execute([$nama, $pengawas_id]);

                $pesan = 'Data pencacah berhasil ditambahkan.';

            } elseif ($aksi === 'edit') {

                $id = (int) ($_POST['id'] ?? 0);

                $stmt = $db->prepare(
                    "UPDATE pencacah
                     SET nama = ?, pengawas_id = ?
                     WHERE id = ?"
                );

                $stmt->execute([$nama, $pengawas_id, $id]);

                $pesan = 'Data pencacah berhasil diperbarui.';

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
            "DELETE FROM pencacah WHERE id = ?"
        );

        $stmt->execute([$id]);

        $pesan = 'Data pencacah berhasil dihapus.';

    } catch (PDOException $e) {

        $error = 'Data pencacah gagal dihapus.';

    }
}

// MENGAMBIL DATA UNTUK EDIT
if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $stmt = $db->prepare(
        "SELECT * FROM pencacah WHERE id = ?"
    );

    $stmt->execute([$id]);

    $editData = $stmt->fetch();

}

// MENGAMBIL DATA PENGAWAS UNTUK DROPDOWN
$stmt = $db->query("
    SELECT id, nama
    FROM pengawas
    ORDER BY nama ASC
");

$dataPengawas = $stmt->fetchAll();

// MENGAMBIL SELURUH DATA PENCACAH
$stmt = $db->query("
    SELECT
        pc.id,
        pc.nama,
        pc.pengawas_id,
        pc.created_at,
        pg.nama AS nama_pengawas
    FROM pencacah pc
    LEFT JOIN pengawas pg ON pg.id = pc.pengawas_id
    ORDER BY pc.nama ASC
");

$dataPencacah = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Data Pencacah - Tanda Terima NTP</title>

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

        <h4>Data Pencacah</h4>

        <p class="text-muted">
            Kelola data pencacah dan pengawas dokumen NTP.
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
            <?= $editData ? 'Edit Pencacah' : 'Tambah Pencacah' ?>
        </h5>

        <form method="POST">

            <input
                type="hidden"
                name="aksi"
                value="<?= $editData ? 'edit' : 'tambah' ?>"
            >

            <?php if ($editData): ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) $editData['id'] ?>"
                >

            <?php endif; ?>

            <div class="row align-items-end">

                <!-- NAMA PENCACAH -->
                <div class="col-md-5 mb-3">

                    <label class="form-label">
                        Nama Pencacah
                    </label>

                    <input
                        type="text"
                        name="nama"
                        class="form-control"
                        placeholder="Masukkan nama pencacah"
                        value="<?= e($editData['nama'] ?? '') ?>"
                        required
                    >

                </div>

                <!-- PENGAWAS -->
                <div class="col-md-5 mb-3">

                    <label class="form-label">
                        Pengawas
                    </label>

                    <select
                        name="pengawas_id"
                        class="form-select"
                        required
                    >

                        <option value="">
                            Pilih Pengawas
                        </option>

                        <?php foreach ($dataPengawas as $pengawas): ?>

                            <option
                                value="<?= (int) $pengawas['id'] ?>"
                                <?= (
                                    isset($editData['pengawas_id']) &&
                                    $editData['pengawas_id'] == $pengawas['id']
                                ) ? 'selected' : '' ?>
                            >

                                <?= e($pengawas['nama']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- TOMBOL -->
                <div class="col-md-2 mb-3">

                    <button type="submit" class="btn btn-primary">

                        <i class="bi bi-save me-1"></i>

                        <?= $editData ? 'Simpan' : 'Tambah' ?>

                    </button>

                    <?php if ($editData): ?>

                        <a href="pencacah.php" class="btn btn-secondary mt-2">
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

            <h5>Daftar Pencacah</h5>

            <span class="badge text-bg-primary">
                Total: <?= count($dataPencacah) ?> Pencacah
            </span>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">

                    <tr>

                        <th>No.</th>

                        <th>Nama Pencacah</th>

                        <th>Nama Pengawas</th>

                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (empty($dataPencacah)): ?>

                        <tr>

                            <td colspan="4" class="text-center text-muted py-4">

                                Belum ada data pencacah.

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($dataPencacah as $i => $data): ?>

                            <tr>

                                <td>
                                    <?= $i + 1 ?>
                                </td>

                                <td>
                                    <strong><?= e($data['nama']) ?></strong>
                                </td>

                                <td>

                                    <?php if ($data['nama_pengawas']): ?>

                                        <?= e($data['nama_pengawas']) ?>

                                    <?php else: ?>

                                        <span class="text-muted">
                                            Belum ditentukan
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <a
                                        href="pencacah.php?edit=<?= (int) $data['id'] ?>"
                                        class="btn btn-sm btn-warning"
                                    >

                                        <i class="bi bi-pencil"></i>

                                    </a>

                                    <a
                                        href="pencacah.php?hapus=<?= (int) $data['id'] ?>"
                                        class="btn btn-sm btn-danger"
                                        onclick="return confirm('Yakin ingin menghapus pencacah ini?')"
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