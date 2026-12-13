
<?php

require_once __DIR__ . '/../app/middleware/auth.php';
require_once __DIR__ . '/../app/config/DatabaseConnection.php';

$db = DatabaseConnection::connect();

$pesan = '';
$error = '';
$editData = null;

// ==========================================
// MENENTUKAN TANGGAL
// ==========================================

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');

$formatTanggal = DateTime::createFromFormat('!Y-m-d', $tanggal);

if (!$formatTanggal || $formatTanggal->format('Y-m-d') !== $tanggal) {
    $tanggal = date('Y-m-d');
}

// ==========================================
// PROSES SIMPAN DATA
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    // --------------------------------------
    // SIMPAN / EDIT PENERIMAAN
    // --------------------------------------

    if ($aksi === 'simpan') {

        $pencacahId = (int) ($_POST['pencacah_id'] ?? 0);

        $nilai = [
            'target' => $_POST['target'] ?? '',
            'tp' => $_POST['tp'] ?? '',
            'th' => $_POST['th'] ?? '',
            'tpr' => $_POST['tpr'] ?? '',
            'trk' => $_POST['trk'] ?? '',
            'ikt' => $_POST['ikt'] ?? '',
            'kbs' => $_POST['kbs'] ?? '',
            'htn' => $_POST['htn'] ?? '',
            'total_diserahkan_pml' => $_POST['total_diserahkan_pml'] ?? '',
            'total_diserahkan_ipds' => $_POST['total_diserahkan_ipds'] ?? ''
        ];

        $valid = true;

        foreach ($nilai as $jumlah) {
            if (
                filter_var($jumlah, FILTER_VALIDATE_INT) === false ||
                (int) $jumlah < 0
            ) {
                $valid = false;
                break;
            }
        }

        if ($pencacahId <= 0) {

            $error = 'Data pencacah tidak valid.';

        } elseif (!$valid) {

            $error = 'Semua jumlah harus berupa angka bulat dan tidak boleh negatif.';

        } else {

            try {

                // Memastikan pencacah terdaftar
                $stmt = $db->prepare("
                    SELECT id
                    FROM pencacah
                    WHERE id = ?
                ");

                $stmt->execute([$pencacahId]);

                if (!$stmt->fetch(PDO::FETCH_ASSOC)) {

                    $error = 'Data pencacah tidak ditemukan.';

                } else {

                    $target = (int) $nilai['target'];
                    $tp = (int) $nilai['tp'];
                    $th = (int) $nilai['th'];
                    $tpr = (int) $nilai['tpr'];
                    $trk = (int) $nilai['trk'];
                    $ikt = (int) $nilai['ikt'];
                    $kbs = (int) $nilai['kbs'];
                    $htn = (int) $nilai['htn'];

                    $totalPml = (int) $nilai['total_diserahkan_pml'];
                    $totalIpds = (int) $nilai['total_diserahkan_ipds'];

                    // Jumlah dokumen dihitung otomatis
                    $jumlahDokumen =
                        $tp + $th + $tpr + $trk + $ikt + $kbs + $htn;

                    $keterangan = trim($_POST['keterangan'] ?? '');

                    // Periksa apakah penerimaan untuk tanggal
                    // dan pencacah tersebut sudah tersedia
                    $stmt = $db->prepare("
                        SELECT id
                        FROM penerimaan
                        WHERE pencacah_id = ?
                        AND tanggal = ?
                        ORDER BY id ASC
                        LIMIT 1
                    ");

                    $stmt->execute([$pencacahId, $tanggal]);

                    $penerimaan = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($penerimaan) {

                        // Perbarui data yang sudah ada
                        $stmt = $db->prepare("
                            UPDATE penerimaan SET
                                target = ?,
                                tp = ?,
                                th = ?,
                                tpr = ?,
                                trk = ?,
                                ikt = ?,
                                kbs = ?,
                                htn = ?,
                                jumlah_dokumen = ?,
                                total_diserahkan_pml = ?,
                                total_diserahkan_ipds = ?,
                                keterangan = ?
                            WHERE id = ?
                        ");

                        $stmt->execute([
                            $target,
                            $tp,
                            $th,
                            $tpr,
                            $trk,
                            $ikt,
                            $kbs,
                            $htn,
                            $jumlahDokumen,
                            $totalPml,
                            $totalIpds,
                            $keterangan,
                            $penerimaan['id']
                        ]);

                    } else {

                        // Buat data penerimaan baru
                        $stmt = $db->prepare("
                            INSERT INTO penerimaan (
                                pencacah_id,
                                tanggal,
                                tp,
                                th,
                                tpr,
                                trk,
                                ikt,
                                kbs,
                                htn,
                                jumlah_dokumen,
                                target,
                                total_diserahkan_pml,
                                total_diserahkan_ipds,
                                keterangan
                            ) VALUES (
                                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                            )
                        ");

                        $stmt->execute([
                            $pencacahId,
                            $tanggal,
                            $tp,
                            $th,
                            $tpr,
                            $trk,
                            $ikt,
                            $kbs,
                            $htn,
                            $jumlahDokumen,
                            $target,
                            $totalPml,
                            $totalIpds,
                            $keterangan
                        ]);

                    }

                    header(
                        'Location: tanda-terima.php?tanggal=' .
                        urlencode($tanggal) .
                        '&pesan=berhasil'
                    );

                    exit;
                }

            } catch (PDOException $e) {

                $error = 'Gagal menyimpan data: ' . $e->getMessage();

            }
        }
    }

    // --------------------------------------
    // HAPUS PENERIMAAN
    // --------------------------------------

    elseif ($aksi === 'hapus') {

        $penerimaanId = (int) ($_POST['penerimaan_id'] ?? 0);

        try {

            $stmt = $db->prepare("
                DELETE FROM penerimaan
                WHERE id = ?
                AND tanggal = ?
            ");

            $stmt->execute([
                $penerimaanId,
                $tanggal
            ]);

            header(
                'Location: tanda-terima.php?tanggal=' .
                urlencode($tanggal) .
                '&pesan=terhapus'
            );

            exit;

        } catch (PDOException $e) {

            $error = 'Gagal menghapus data: ' . $e->getMessage();

        }
    }
}

// ==========================================
// NOTIFIKASI
// ==========================================

$notifikasi = $_GET['pesan'] ?? '';

if ($notifikasi === 'berhasil') {
    $pesan = 'Data tanda terima berhasil disimpan.';
} elseif ($notifikasi === 'terhapus') {
    $pesan = 'Data tanda terima berhasil dihapus.';
}

// ==========================================
// MENGAMBIL DATA UNTUK EDIT
// ==========================================

if (isset($_GET['edit'])) {

    $pencacahId = (int) $_GET['edit'];

    $stmt = $db->prepare("
        SELECT
            pc.id,
            pc.nama,
            pg.nama AS nama_pengawas,

            p.id AS penerimaan_id,
            COALESCE(p.target, 0) AS target,
            COALESCE(p.tp, 0) AS tp,
            COALESCE(p.th, 0) AS th,
            COALESCE(p.tpr, 0) AS tpr,
            COALESCE(p.trk, 0) AS trk,
            COALESCE(p.ikt, 0) AS ikt,
            COALESCE(p.kbs, 0) AS kbs,
            COALESCE(p.htn, 0) AS htn,
            COALESCE(p.total_diserahkan_pml, 0) AS total_diserahkan_pml,
            COALESCE(p.total_diserahkan_ipds, 0) AS total_diserahkan_ipds,
            COALESCE(p.keterangan, '') AS keterangan

        FROM pencacah pc

        LEFT JOIN pengawas pg
            ON pg.id = pc.pengawas_id

        LEFT JOIN penerimaan p
            ON p.pencacah_id = pc.id
            AND p.tanggal = ?

        WHERE pc.id = ?
    ");

    $stmt->execute([$tanggal, $pencacahId]);

    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ==========================================
// MENGAMBIL DATA PENGAWAS, PCL DAN PENERIMAAN
// ==========================================

$stmt = $db->prepare("
    SELECT
        pg.id AS pengawas_id,
        pg.nama AS nama_pengawas,

        pc.id AS pencacah_id,
        pc.nama AS nama_pencacah,

        p.id AS penerimaan_id,
        COALESCE(p.target, 0) AS target,
        COALESCE(p.tp, 0) AS tp,
        COALESCE(p.th, 0) AS th,
        COALESCE(p.tpr, 0) AS tpr,
        COALESCE(p.trk, 0) AS trk,
        COALESCE(p.ikt, 0) AS ikt,
        COALESCE(p.kbs, 0) AS kbs,
        COALESCE(p.htn, 0) AS htn,
        COALESCE(p.jumlah_dokumen, 0) AS jumlah_dokumen,
        COALESCE(p.total_diserahkan_pml, 0) AS total_diserahkan_pml,
        COALESCE(p.total_diserahkan_ipds, 0) AS total_diserahkan_ipds

    FROM pencacah pc

    LEFT JOIN pengawas pg
        ON pg.id = pc.pengawas_id

    LEFT JOIN penerimaan p
        ON p.pencacah_id = pc.id
        AND p.tanggal = ?

    ORDER BY
        pg.nama IS NULL ASC,
        pg.nama ASC,
        pc.nama ASC
");

$stmt->execute([$tanggal]);

$dataSemua = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// MENGELOMPOKKAN BERDASARKAN PENGAWAS
// ==========================================

$dataPengawas = [];

foreach ($dataSemua as $data) {

    $idPengawas = $data['pengawas_id'] ?? 'tanpa_pengawas';

    if (!isset($dataPengawas[$idPengawas])) {

        $dataPengawas[$idPengawas] = [
            'nama' => $data['nama_pengawas'] ?? 'Belum memiliki pengawas',
            'pencacah' => []
        ];
    }

    $dataPengawas[$idPengawas]['pencacah'][] = $data;
}

// ==========================================
// MENGHITUNG TOTAL
// ==========================================

$totalDokumen = 0;
$totalPencacah = 0;
$totalTarget = 0;
$totalDiserahkanPml = 0;
$totalDiserahkanIpds = 0;

foreach ($dataPengawas as $kelompok) {

    foreach ($kelompok['pencacah'] as $pcl) {

        $totalPencacah++;

        $totalDokumen += (int) $pcl['jumlah_dokumen'];
        $totalTarget += (int) $pcl['target'];

        $totalDiserahkanPml += (int) $pcl['total_diserahkan_pml'];
        $totalDiserahkanIpds += (int) $pcl['total_diserahkan_ipds'];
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

        <h4>Tanda Terima NTP</h4>

        <p class="text-muted">
            Kelola penerimaan dokumen NTP berdasarkan tanggal dan pencacah.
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

    <!-- PILIH TANGGAL -->

    <div class="content-card mb-4">

        <form method="GET">

            <div class="row align-items-end">

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Tanggal Penerimaan
                    </label>

                    <input
                        type="date"
                        name="tanggal"
                        class="form-control"
                        value="<?= e($tanggal) ?>"
                        required
                    >

                </div>

                <div class="col-md-3 mb-3">

                    <button type="submit" class="btn btn-primary">

                        <i class="bi bi-search me-1"></i>
                        Tampilkan Data

                    </button>

                </div>

            </div>

        </form>

    </div>

    <!-- RINGKASAN -->

    <div class="row mb-4">

        <div class="col-md-3 mb-3">

            <div class="content-card">

                <small class="text-muted">Total Pencacah</small>

                <h5 class="mt-2 mb-0">
                    <?= $totalPencacah ?> Orang
                </h5>

            </div>

        </div>

        <div class="col-md-3 mb-3">

            <div class="content-card">

                <small class="text-muted">Total Target</small>

                <h5 class="mt-2 mb-0">
                    <?= number_format($totalTarget) ?>
                </h5>

            </div>

        </div>

        <div class="col-md-3 mb-3">

            <div class="content-card">

                <small class="text-muted">Total Dokumen</small>

                <h5 class="mt-2 mb-0">
                    <?= number_format($totalDokumen) ?>
                </h5>

            </div>

        </div>

        <div class="col-md-3 mb-3">

            <div class="content-card">

                <small class="text-muted">Diserahkan ke PML</small>

                <h5 class="mt-2 mb-0">
                    <?= number_format($totalDiserahkanPml) ?>
                </h5>

            </div>

        </div>

    </div>

    <!-- FORM EDIT -->

    <?php if ($editData): ?>

        <div class="content-card mb-4">

            <h5 class="mb-3">
                Edit Tanda Terima
            </h5>

            <div class="mb-3">

                <strong>Pengawas:</strong>
                <?= e($editData['nama_pengawas'] ?? 'Belum memiliki pengawas') ?>

                <br>

                <strong>Pencacah:</strong>
                <?= e($editData['nama']) ?>

            </div>

            <form method="POST">

                <input type="hidden" name="aksi" value="simpan">

                <input
                    type="hidden"
                    name="pencacah_id"
                    value="<?= (int) $editData['id'] ?>"
                >

                <div class="row">

                    <?php

                    $kolom = [
                        'target' => 'Target',
                        'tp' => 'TP',
                        'th' => 'TH',
                        'tpr' => 'TPR',
                        'trk' => 'TRK',
                        'ikt' => 'IKT',
                        'kbs' => 'KBS',
                        'htn' => 'HTN',
                        'total_diserahkan_pml' => 'Total Diserahkan ke PML Kabupaten',
                        'total_diserahkan_ipds' => 'Total Diserahkan ke IPDS'
                    ];

                    foreach ($kolom as $key => $label):

                    ?>

                        <div class="col-md-3 col-6 mb-3">

                            <label class="form-label">
                                <?= e($label) ?>
                            </label>

                            <input
                                type="number"
                                name="<?= e($key) ?>"
                                class="form-control"
                                min="0"
                                step="1"
                                value="<?= (int) $editData[$key] ?>"
                                required
                            >

                        </div>

                    <?php endforeach; ?>

                    <div class="col-12 mb-3">

                        <label class="form-label">Keterangan</label>

                        <textarea
                            name="keterangan"
                            class="form-control"
                            rows="2"
                        ><?= e($editData['keterangan']) ?></textarea>

                    </div>

                </div>

                <button type="submit" class="btn btn-primary">

                    <i class="bi bi-save me-1"></i>
                    Simpan Perubahan

                </button>

                <a
                    href="tanda-terima.php?tanggal=<?= e($tanggal) ?>"
                    class="btn btn-secondary"
                >
                    Batal
                </a>

            </form>

        </div>

    <?php elseif (isset($_GET['edit'])): ?>

        <div class="alert alert-warning">
            Data pencacah tidak ditemukan.
        </div>

    <?php endif; ?>

<!-- TABEL TANDA TERIMA -->

<div class="content-card">

    <div class="d-flex justify-content-between align-items-center mb-3">

        <h5 class="mb-0">
            Daftar Tanda Terima
        </h5>

        <span class="badge text-bg-primary">
            <?= count($dataPengawas) ?> Pengawas
        </span>

    </div>

    <?php if (empty($dataPengawas)): ?>

        <div class="text-center text-muted py-5">

            <i class="bi bi-inbox fs-1"></i>

            <p class="mt-2">
                Belum ada data pencacah.
            </p>

            <small>
                Silakan tambahkan data pengawas dan pencacah terlebih dahulu.
            </small>

        </div>

    <?php else: ?>

        <?php foreach ($dataPengawas as $kelompok): ?>

            <?php
            // Inisialisasi subtotal untuk setiap pengawas
            $subtotal = [
                'target' => 0,
                'tp' => 0,
                'th' => 0,
                'tpr' => 0,
                'trk' => 0,
                'ikt' => 0,
                'kbs' => 0,
                'htn' => 0,
                'jumlah_dokumen' => 0,
                'total_diserahkan_pml' => 0,
                'total_diserahkan_ipds' => 0
            ];
            ?>

            <div class="pengawas-header mt-4">

                <i class="bi bi-person-badge me-2"></i>

                PENGAWAS:
                <?= e($kelompok['nama']) ?>

            </div>

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle table-rekap">

                    <thead>

                        <tr>
                            <th>No.</th>
                            <th>Nama PCL</th>
                            <th>Target</th>
                            <th>TP</th>
                            <th>TH</th>
                            <th>TPR</th>
                            <th>TRK</th>
                            <th>IKT</th>
                            <th>KBS</th>
                            <th>HTN</th>
                            <th>Jumlah</th>
                            <th>Diserahkan ke PML</th>
                            <th>Diserahkan ke IPDS</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($kelompok['pencacah'] as $i => $data): ?>

                            <?php
                            // Menghitung subtotal pengawas
                            foreach ($subtotal as $key => $value) {
                                $subtotal[$key] += (int) $data[$key];
                            }
                            ?>

                            <tr>

                                <td class="text-center">
                                    <?= $i + 1 ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= e($data['nama_pencacah']) ?>
                                    </strong>
                                </td>

                                <td class="text-center">
                                    <?= number_format((int) $data['target']) ?>
                                </td>

                                <td class="text-center">
                                    <?= number_format((int) $data['tp']) ?>
                                </td>

                                <td class="text-center">
                                    <?= number_format((int) $data['th']) ?>
                                </td>

                                <td class="text-center">
                                    <?= number_format((int) $data['tpr']) ?>
                                </td>

                                <td class="text-center">
                                    <?= number_format((int) $data['trk']) ?>
                                </td>

                                <td class="text-center">
                                    <?= number_format((int) $data['ikt']) ?>
                                </td>

                                <td class="text-center">
                                    <?= number_format((int) $data['kbs']) ?>
                                </td>

                                <td class="text-center">
                                    <?= number_format((int) $data['htn']) ?>
                                </td>

                                <td class="text-center">
                                    <strong>
                                        <?= number_format((int) $data['jumlah_dokumen']) ?>
                                    </strong>
                                </td>

                                <td class="text-center">
                                    <?= number_format((int) $data['total_diserahkan_pml']) ?>
                                </td>

                                <td class="text-center">
                                    <?= number_format((int) $data['total_diserahkan_ipds']) ?>
                                </td>

                                <td class="text-center">

                                    <a
                                        href="tanda-terima.php?tanggal=<?= e($tanggal) ?>&edit=<?= (int) $data['pencacah_id'] ?>"
                                        class="btn btn-sm btn-warning"
                                        title="Edit"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <?php if (!empty($data['penerimaan_id'])): ?>

                                        <form
                                            method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Yakin ingin menghapus data penerimaan ini?')"
                                        >

                                            <input
                                                type="hidden"
                                                name="aksi"
                                                value="hapus"
                                            >

                                            <input
                                                type="hidden"
                                                name="penerimaan_id"
                                                value="<?= (int) $data['penerimaan_id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-danger"
                                                title="Hapus"
                                            >
                                                <i class="bi bi-trash"></i>
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <button
                                            type="button"
                                            class="btn btn-sm btn-danger"
                                            disabled
                                            title="Belum ada data penerimaan"
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <!-- SUBTOTAL PENGAWAS -->

                        <tr class="subtotal">

                            <td colspan="2" class="text-end">
                                SUBTOTAL PENGAWAS
                            </td>

                            <td class="text-center">
                                <?= number_format($subtotal['target']) ?>
                            </td>

                            <td class="text-center">
                                <?= number_format($subtotal['tp']) ?>
                            </td>

                            <td class="text-center">
                                <?= number_format($subtotal['th']) ?>
                            </td>

                            <td class="text-center">
                                <?= number_format($subtotal['tpr']) ?>
                            </td>

                            <td class="text-center">
                                <?= number_format($subtotal['trk']) ?>
                            </td>

                            <td class="text-center">
                                <?= number_format($subtotal['ikt']) ?>
                            </td>

                            <td class="text-center">
                                <?= number_format($subtotal['kbs']) ?>
                            </td>

                            <td class="text-center">
                                <?= number_format($subtotal['htn']) ?>
                            </td>

                            <td class="text-center">
                                <?= number_format($subtotal['jumlah_dokumen']) ?>
                            </td>

                            <td class="text-center">
                                <?= number_format($subtotal['total_diserahkan_pml']) ?>
                            </td>

                            <td class="text-center">
                                <?= number_format($subtotal['total_diserahkan_ipds']) ?>
                            </td>

                            <td></td>

                        </tr>

                    </tbody>

                </table>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

</body>
</html>
