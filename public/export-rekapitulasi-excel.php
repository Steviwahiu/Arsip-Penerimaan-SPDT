
<?php

require_once __DIR__ . '/../app/middleware/auth.php';
require_once __DIR__ . '/../app/config/DatabaseConnection.php';

$db = DatabaseConnection::connect();

// ==========================================
// VALIDASI TANGGAL
// ==========================================

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');

$formatTanggal = DateTime::createFromFormat('!Y-m-d', $tanggal);

if (!$formatTanggal || $formatTanggal->format('Y-m-d') !== $tanggal) {
    $tanggal = date('Y-m-d');
}

// ==========================================
// MENGAMBIL DATA
// ==========================================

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

// ==========================================
// KELOMPOKKAN BERDASARKAN PENGAWAS
// ==========================================

$dataPengawas = [];

$total = [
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
];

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

    $jumlahDokumen =
        (int) $data['tp'] +
        (int) $data['th'] +
        (int) $data['tpr'] +
        (int) $data['trk'] +
        (int) $data['ikt'] +
        (int) $data['kbs'] +
        (int) $data['htn'];

    $nilai = [
        'target' => (int) $data['target'],
        'tp' => (int) $data['tp'],
        'th' => (int) $data['th'],
        'tpr' => (int) $data['tpr'],
        'trk' => (int) $data['trk'],
        'ikt' => (int) $data['ikt'],
        'kbs' => (int) $data['kbs'],
        'htn' => (int) $data['htn'],
        'jumlah_dokumen' => $jumlahDokumen,
        'pml' => (int) $data['total_diserahkan_pml'],
        'ipds' => (int) $data['total_diserahkan_ipds']
    ];

    foreach ($nilai as $key => $value) {
        $dataPengawas[$idPengawas]['total'][$key] += $value;
        $total[$key] += $value;
    }
}

// ==========================================
// PERSIAPAN FILE EXCEL
// ==========================================

$namaFile = 'Rekapitulasi_NTP_' . $tanggal . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $namaFile . '"');
header('Cache-Control: max-age=0');

echo "\xEF\xBB\xBF";

function excelText($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function excelNumber($value)
{
    return number_format((int) $value, 0, ',', '.');
}

?>

<html>
<head>
    <meta charset="UTF-8">

    <style>
        table {
            border-collapse: collapse;
            font-family: Arial, sans-serif;
        }

        th, td {
            border: 1px solid #000000;
            padding: 6px;
        }

        th {
            background-color: #dce6f1;
            font-weight: bold;
            text-align: center;
        }

        .judul {
            font-size: 16px;
            font-weight: bold;
        }

        .pengawas {
            background-color: #eaf1f8;
            color: #123b69;
            font-weight: bold;
        }

        .subtotal {
            background-color: #eaf1f8;
            font-weight: bold;
        }

        .grand-total {
            background-color: #123b69;
            color: #ffffff;
            font-weight: bold;
        }

        .angka {
            text-align: center;
        }
    </style>
</head>

<body>

<table>

    <tr>
        <td colspan="13" class="judul">
            REKAPITULASI PENERIMAAN DOKUMEN NTP
        </td>
    </tr>

    <tr>
        <td colspan="13">
            Tanggal:
            <?= date('d-m-Y', strtotime($tanggal)) ?>
        </td>
    </tr>

    <tr>
        <td colspan="13"></td>
    </tr>

    <?php if (empty($dataPengawas)): ?>

        <tr>
            <td colspan="13">
                Belum ada data pencacah.
            </td>
        </tr>

    <?php else: ?>

        <?php foreach ($dataPengawas as $kelompok): ?>

            <tr>
                <td colspan="13" class="pengawas">
                    PENGAWAS: <?= excelText($kelompok['nama']) ?>
                </td>
            </tr>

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

            <?php foreach ($kelompok['pencacah'] as $i => $data): ?>

                <tr>

                    <td class="angka"><?= $i + 1 ?></td>

                    <td><?= excelText($data['nama_pencacah']) ?></td>

                    <td class="angka"><?= excelNumber($data['target']) ?></td>
                    <td class="angka"><?= excelNumber($data['tp']) ?></td>
                    <td class="angka"><?= excelNumber($data['th']) ?></td>
                    <td class="angka"><?= excelNumber($data['tpr']) ?></td>
                    <td class="angka"><?= excelNumber($data['trk']) ?></td>
                    <td class="angka"><?= excelNumber($data['ikt']) ?></td>
                    <td class="angka"><?= excelNumber($data['kbs']) ?></td>
                    <td class="angka"><?= excelNumber($data['htn']) ?></td>
                    <td class="angka"><?= excelNumber($data['jumlah_dokumen']) ?></td>
                    <td class="angka"><?= excelNumber($data['total_diserahkan_pml']) ?></td>
                    <td class="angka"><?= excelNumber($data['total_diserahkan_ipds']) ?></td>

                </tr>

            <?php endforeach; ?>

            <tr class="subtotal">

                <td colspan="2">SUBTOTAL PENGAWAS</td>

                <td class="angka"><?= excelNumber($kelompok['total']['target']) ?></td>
                <td class="angka"><?= excelNumber($kelompok['total']['tp']) ?></td>
                <td class="angka"><?= excelNumber($kelompok['total']['th']) ?></td>
                <td class="angka"><?= excelNumber($kelompok['total']['tpr']) ?></td>
                <td class="angka"><?= excelNumber($kelompok['total']['trk']) ?></td>
                <td class="angka"><?= excelNumber($kelompok['total']['ikt']) ?></td>
                <td class="angka"><?= excelNumber($kelompok['total']['kbs']) ?></td>
                <td class="angka"><?= excelNumber($kelompok['total']['htn']) ?></td>
                <td class="angka"><?= excelNumber($kelompok['total']['jumlah_dokumen']) ?></td>
                <td class="angka"><?= excelNumber($kelompok['total']['pml']) ?></td>
                <td class="angka"><?= excelNumber($kelompok['total']['ipds']) ?></td>

            </tr>

            <tr>
                <td colspan="13"></td>
            </tr>

        <?php endforeach; ?>

        <tr class="grand-total">

            <td colspan="2">TOTAL KESELURUHAN</td>

            <td class="angka"><?= excelNumber($total['target']) ?></td>
            <td class="angka"><?= excelNumber($total['tp']) ?></td>
            <td class="angka"><?= excelNumber($total['th']) ?></td>
            <td class="angka"><?= excelNumber($total['tpr']) ?></td>
            <td class="angka"><?= excelNumber($total['trk']) ?></td>
            <td class="angka"><?= excelNumber($total['ikt']) ?></td>
            <td class="angka"><?= excelNumber($total['kbs']) ?></td>
            <td class="angka"><?= excelNumber($total['htn']) ?></td>
            <td class="angka"><?= excelNumber($total['jumlah_dokumen']) ?></td>
            <td class="angka"><?= excelNumber($total['pml']) ?></td>
            <td class="angka"><?= excelNumber($total['ipds']) ?></td>

        </tr>

    <?php endif; ?>

</table>

</body>
</html>