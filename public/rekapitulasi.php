
<?php

require_once __DIR__ . '/../app/middleware/auth.php';
require_once __DIR__ . '/../app/config/DatabaseConnection.php';

$db = DatabaseConnection::connect();

$error = '';

/* ==========================================
   VALIDASI TANGGAL
========================================== */

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');

$formatTanggal = DateTime::createFromFormat('!Y-m-d', $tanggal);

if (!$formatTanggal || $formatTanggal->format('Y-m-d') !== $tanggal) {
    $tanggal = date('Y-m-d');
}

/* ==========================================
   MENGAMBIL DATA REKAPITULASI
========================================== */

$dataPengawas = [];

$totalPencacah = 0;
$totalTarget = 0;
$totalTP = 0;
$totalTH = 0;
$totalTPR = 0;
$totalTRK = 0;
$totalIKT = 0;
$totalKBS = 0;
$totalHTN = 0;
$totalDokumen = 0;
$totalPml = 0;
$totalIpds = 0;

try {

    $stmt = $db->prepare("
        SELECT
            pg.id AS pengawas_id,
            pg.nama AS nama_pengawas,

            pc.id AS pencacah_id,
            pc.nama AS nama_pencacah,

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

    /* ======================================
       KELOMPOKKAN BERDASARKAN PENGAWAS
    ====================================== */

    foreach ($dataSemua as $data) {

        $idPengawas = $data['pengawas_id'] ?? 'tanpa_pengawas';

        if (!isset($dataPengawas[$idPengawas])) {

            $dataPengawas[$idPengawas] = [
                'nama' => $data['nama_pengawas'] ?? 'Belum memiliki pengawas',
                'pencacah' => [],
                'total' => [
                    'target' => 0,
                    'tp' => 0,
                    'th' => 0,
                    'tpr' => 0,
                    'trk' => 0,
                    'ikt' => 0,
                    'kbs' => 0,
                    'htn' => 0,
                    'jumlah_dokumen' => 0,
                    'pml' => 0,
                    'ipds' => 0
                ]
            ];
        }

        $dataPengawas[$idPengawas]['pencacah'][] = $data;

        $totalBaris =
            (int) $data['tp'] +
            (int) $data['th'] +
            (int) $data['tpr'] +
            (int) $data['trk'] +
            (int) $data['ikt'] +
            (int) $data['kbs'] +
            (int) $data['htn'];

        // Subtotal pengawas
        $dataPengawas[$idPengawas]['total']['target'] += (int) $data['target'];
        $dataPengawas[$idPengawas]['total']['tp'] += (int) $data['tp'];
        $dataPengawas[$idPengawas]['total']['th'] += (int) $data['th'];
        $dataPengawas[$idPengawas]['total']['tpr'] += (int) $data['tpr'];
        $dataPengawas[$idPengawas]['total']['trk'] += (int) $data['trk'];
        $dataPengawas[$idPengawas]['total']['ikt'] += (int) $data['ikt'];
        $dataPengawas[$idPengawas]['total']['kbs'] += (int) $data['kbs'];
        $dataPengawas[$idPengawas]['total']['htn'] += (int) $data['htn'];
        $dataPengawas[$idPengawas]['total']['jumlah_dokumen'] += $totalBaris;
        $dataPengawas[$idPengawas]['total']['pml'] += (int) $data['total_diserahkan_pml'];
        $dataPengawas[$idPengawas]['total']['ipds'] += (int) $data['total_diserahkan_ipds'];

        // Total keseluruhan
        $totalPencacah++;
        $totalTarget += (int) $data['target'];

        $totalTP += (int) $data['tp'];
        $totalTH += (int) $data['th'];
        $totalTPR += (int) $data['tpr'];
        $totalTRK += (int) $data['trk'];
        $totalIKT += (int) $data['ikt'];
        $totalKBS += (int) $data['kbs'];
        $totalHTN += (int) $data['htn'];

        $totalDokumen += $totalBaris;

        $totalPml += (int) $data['total_diserahkan_pml'];
        $totalIpds += (int) $data['total_diserahkan_ipds'];
    }

} catch (PDOException $e) {

    $error = 'Gagal mengambil data rekapitulasi: ' . $e->getMessage();

}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Rekapitulasi NTP</title>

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

        .pengawas-header {
            background: #eaf1f8;
            padding: 12px 15px;
            font-weight: bold;
            color: #123b69;
            border-radius: 6px 6px 0 0;
        }

        .subtotal {
            background: #eaf1f8 !important;
            font-weight: bold;
        }

        .grand-total {
            background: #123b69 !important;
            color: white !important;
            font-weight: bold;
        }

        .grand-total td {
            background: #123b69 !important;
            color: white !important;
        }

        .table th,
        .table td {
            vertical-align: middle;
            text-align: center;
            white-space: nowrap;
        }

        .table td:nth-child(2),
        .table th:nth-child(2) {
            text-align: left;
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

        /* ======================================
           PENGATURAN CETAK
        ====================================== */

        @media print {

            @page {
                size: landscape;
                margin: 10mm;
            }

            body {
                background: white !important;
                font-family: Arial, sans-serif;
            }

            /* Sembunyikan bagian yang tidak dicetak */
            .sidebar,
            .no-print,
            .page-heading,
            .filter-card,
            .summary-section,
            .rekap-badge {
                display: none !important;
            }

            /* Hilangkan jarak sidebar */
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            /* Hilangkan dekorasi kartu */
            .content-card {
                background: white !important;
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
            }

            /* Tanggal tetap ditampilkan */
            .print-date {
                display: block !important;
                margin-bottom: 15px !important;
                color: black !important;
            }

            .print-date h5 {
                font-size: 15px;
                font-weight: bold;
                margin-bottom: 5px;
            }

            /* Tabel */
            .table-responsive {
                overflow: visible !important;
            }

            .table {
                width: 100% !important;
                font-size: 9px !important;
                border-collapse: collapse !important;
            }

            .table th,
            .table td {
                padding: 5px 4px !important;
                white-space: nowrap !important;
                border: 1px solid #555 !important;
            }

            .table thead {
                display: table-header-group;
            }

            .table tr {
                page-break-inside: avoid;
            }

            .pengawas-header {
                background: #eaf1f8 !important;
                color: black !important;
                border: 1px solid #555 !important;
                page-break-after: avoid;
            }

            .subtotal td {
                background: #eaf1f8 !important;
                color: black !important;
                font-weight: bold !important;
            }

            .grand-total td {
                background: #123b69 !important;
                color: white !important;
                font-weight: bold !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .table-responsive {
                page-break-inside: auto;
            }

            .content-card h5 {
                color: black !important;
            }
        }

    </style>
</head>

<body>

<?php require __DIR__ . '/../views/layouts/sidebar.php'; ?>

<div class="main-content">

    <!-- JUDUL HALAMAN -->

    <div class="mb-4 page-heading">

        <h4>Rekapitulasi NTP</h4>

        <p class="text-muted">
            Rekapitulasi penerimaan dokumen NTP berdasarkan tanggal.
        </p>

    </div>

    <!-- ERROR -->

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <!-- FILTER TANGGAL -->

    <div class="content-card filter-card mb-4 no-print">

        <form method="GET">

            <div class="row align-items-end">

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Tanggal Rekapitulasi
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
                        Tampilkan Rekap

                    </button>

                </div>

                <!-- TOMBOL CETAK PDF -->

                <div class="col-md-2 mb-3 no-print">

                    <button
                        type="button"
                        onclick="window.print()"
                        class="btn btn-danger"
                    >

                        <i class="bi bi-file-earmark-pdf me-1"></i>
                        Cetak PDF

                    </button>

                </div>

                <!-- TOMBOL EXPORT EXCEL -->

                <div class="col-md-3 mb-3 no-print">

                    <a
                        href="export-rekapitulasi-excel.php?tanggal=<?= e($tanggal) ?>"
                        class="btn btn-success"
                    >

                        <i class="bi bi-file-earmark-excel me-1"></i>
                        Export Excel

                    </a>

                </div>

            </div>

        </form>

    </div>

    <!-- INFORMASI TANGGAL -->

    <div class="mb-3 print-date">

        <h5>
            Rekapitulasi Tanggal:
            <?= date('d-m-Y', strtotime($tanggal)) ?>
        </h5>

    </div>

    <!-- RINGKASAN -->

    <div class="row mb-4 summary-section">

        <div class="col-md-3 mb-3">

            <div class="summary-card">

                <small class="text-muted">Total Pencacah</small>

                <h4 class="mt-2 mb-0">
                    <?= number_format($totalPencacah) ?>
                </h4>

                <small class="text-muted">Orang</small>

            </div>

        </div>

        <div class="col-md-3 mb-3">

            <div class="summary-card">

                <small class="text-muted">Total Target</small>

                <h4 class="mt-2 mb-0">
                    <?= number_format($totalTarget) ?>
                </h4>

                <small class="text-muted">Dokumen</small>

            </div>

        </div>

        <div class="col-md-3 mb-3">

            <div class="summary-card">

                <small class="text-muted">Total Dokumen</small>

                <h4 class="mt-2 mb-0">
                    <?= number_format($totalDokumen) ?>
                </h4>

                <small class="text-muted">Dokumen diterima</small>

            </div>

        </div>

        <div class="col-md-3 mb-3">

            <div class="summary-card">

                <small class="text-muted">Diserahkan ke PML</small>

                <h4 class="mt-2 mb-0">
                    <?= number_format($totalPml) ?>
                </h4>

                <small class="text-muted">Dokumen</small>

            </div>

        </div>

    </div>

    <!-- TABEL REKAPITULASI -->

    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center mb-3">

            <h5 class="mb-0">
                Rincian Rekapitulasi
            </h5>

            <span class="badge text-bg-primary rekap-badge">
                <?= count($dataPengawas) ?> Pengawas
            </span>

        </div>

        <?php if (empty($dataPengawas)): ?>

            <div class="text-center text-muted py-5">

                <i class="bi bi-inbox fs-1"></i>

                <p class="mt-2">
                    Belum ada data pencacah.
                </p>

            </div>

        <?php else: ?>

            <?php foreach ($dataPengawas as $kelompok): ?>

                <div class="pengawas-header mt-4 mb-0">

                    <i class="bi bi-person-badge me-2"></i>

                    PENGAWAS:
                    <?= e($kelompok['nama']) ?>

                </div>

                <div class="table-responsive">

                    <table class="table table-bordered table-hover mb-0">

                        <thead class="table-light">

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
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($kelompok['pencacah'] as $i => $data): ?>

                                <tr>

                                    <td><?= $i + 1 ?></td>

                                    <td>
                                        <strong>
                                            <?= e($data['nama_pencacah']) ?>
                                        </strong>
                                    </td>

                                    <td><?= (int) $data['target'] ?></td>
                                    <td><?= (int) $data['tp'] ?></td>
                                    <td><?= (int) $data['th'] ?></td>
                                    <td><?= (int) $data['tpr'] ?></td>
                                    <td><?= (int) $data['trk'] ?></td>
                                    <td><?= (int) $data['ikt'] ?></td>
                                    <td><?= (int) $data['kbs'] ?></td>
                                    <td><?= (int) $data['htn'] ?></td>

                                    <td>
                                        <strong>
                                            <?= (int) $data['jumlah_dokumen'] ?>
                                        </strong>
                                    </td>

                                    <td><?= (int) $data['total_diserahkan_pml'] ?></td>
                                    <td><?= (int) $data['total_diserahkan_ipds'] ?></td>

                                </tr>

                            <?php endforeach; ?>

                            <!-- SUBTOTAL PENGAWAS -->

                            <tr class="subtotal">

                                <td colspan="2" class="text-end">
                                    SUBTOTAL PENGAWAS
                                </td>

                                <td><?= number_format($kelompok['total']['target']) ?></td>
                                <td><?= number_format($kelompok['total']['tp']) ?></td>
                                <td><?= number_format($kelompok['total']['th']) ?></td>
                                <td><?= number_format($kelompok['total']['tpr']) ?></td>
                                <td><?= number_format($kelompok['total']['trk']) ?></td>
                                <td><?= number_format($kelompok['total']['ikt']) ?></td>
                                <td><?= number_format($kelompok['total']['kbs']) ?></td>
                                <td><?= number_format($kelompok['total']['htn']) ?></td>
                                <td><?= number_format($kelompok['total']['jumlah_dokumen']) ?></td>
                                <td><?= number_format($kelompok['total']['pml']) ?></td>
                                <td><?= number_format($kelompok['total']['ipds']) ?></td>

                            </tr>

                        </tbody>

                    </table>

                </div>

            <?php endforeach; ?>

            <!-- TOTAL KESELURUHAN -->

            <div class="table-responsive mt-4">

                <table class="table table-bordered">

                    <tbody>

                        <tr class="grand-total">

                            <td colspan="2" class="text-end">
                                TOTAL KESELURUHAN
                            </td>

                            <td><?= number_format($totalTarget) ?></td>
                            <td><?= number_format($totalTP) ?></td>
                            <td><?= number_format($totalTH) ?></td>
                            <td><?= number_format($totalTPR) ?></td>
                            <td><?= number_format($totalTRK) ?></td>
                            <td><?= number_format($totalIKT) ?></td>
                            <td><?= number_format($totalKBS) ?></td>
                            <td><?= number_format($totalHTN) ?></td>
                            <td><?= number_format($totalDokumen) ?></td>
                            <td><?= number_format($totalPml) ?></td>
                            <td><?= number_format($totalIpds) ?></td>

                        </tr>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
