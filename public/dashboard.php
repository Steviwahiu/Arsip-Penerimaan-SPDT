
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../app/middleware/auth.php';
require_once __DIR__ . '/../app/config/DatabaseConnection.php';

$db = DatabaseConnection::connect();

$user = $_SESSION['user'];

// Mengambil jumlah data
$totalPengawas = $db->query(
    "SELECT COUNT(*) FROM pengawas"
)->fetchColumn();

$totalPencacah = $db->query(
    "SELECT COUNT(*) FROM pencacah"
)->fetchColumn();

$totalPenerimaan = $db->query(
    "SELECT COUNT(*) FROM penerimaan"
)->fetchColumn();

$totalDokumen = $db->query(
    "SELECT COALESCE(SUM(jumlah_dokumen), 0) FROM penerimaan"
)->fetchColumn();

// Mengambil 5 aktivitas penerimaan terakhir
$stmt = $db->query("
    SELECT
        p.id,
        p.tanggal,
        p.jumlah_dokumen,
        c.nama AS nama_pencacah,
        pg.nama AS nama_pengawas
    FROM penerimaan p
    JOIN pencacah c ON p.pencacah_id = c.id
    LEFT JOIN pengawas pg ON c.pengawas_id = pg.id
    ORDER BY p.tanggal DESC, p.id DESC
    LIMIT 5
");

$aktivitas = $stmt->fetchAll();

function formatTanggal($tanggal)
{
    return date('d-m-Y', strtotime($tanggal));
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Dashboard - Tanda Terima NTP</title>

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

        .sidebar a.active,
        .sidebar a:hover {
            background: #245b91;
            color: white;
        }

        .sidebar .menu-disabled {
            display: block;
            color: #a9bfd8;
            padding: 12px 15px;
            margin-bottom: 8px;
            opacity: 0.65;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            background: white;
            padding: 18px 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .stat-card {
            background: white;
            border: none;
            border-radius: 12px;
            padding: 22px;
            height: 100%;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            background: #e8f1fb;
            color: #18558f;
        }

        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #183b60;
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

            .brand {
                margin-bottom: 10px;
            }
        }
    </style>
</head>

<body>

<?php require __DIR__ . '/../views/layouts/sidebar.php'; ?>

<!-- MAIN CONTENT -->
<div class="main-content">

    <div class="topbar">

        <div>
            <h5 class="mb-1">Dashboard</h5>
            <small class="text-muted">
                Sistem Informasi Tanda Terima Dokumen NTP
            </small>
        </div>

        <div class="text-end">
            <strong><?= e($user['nama']) ?></strong>
            <br>
            <small class="text-muted">
                <?= e(ucfirst($user['role'])) ?>
            </small>
        </div>

    </div>

    <h4 class="mb-2">Selamat Datang, <?= e($user['nama']) ?>!</h4>

    <p class="text-muted mb-4">
        Berikut ringkasan data administrasi dokumen NTP.
    </p>

    <!-- STATISTIK -->
    <div class="row g-4 mb-4">

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon mb-3">
                    <i class="bi bi-people"></i>
                </div>

                <div class="text-muted">Total Pengawas</div>
                <div class="stat-number">
                    <?= number_format($totalPengawas) ?>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon mb-3">
                    <i class="bi bi-person-badge"></i>
                </div>

                <div class="text-muted">Total Pencacah</div>
                <div class="stat-number">
                    <?= number_format($totalPencacah) ?>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon mb-3">
                    <i class="bi bi-file-earmark-check"></i>
                </div>

                <div class="text-muted">Total Penerimaan</div>
                <div class="stat-number">
                    <?= number_format($totalPenerimaan) ?>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon mb-3">
                    <i class="bi bi-files"></i>
                </div>

                <div class="text-muted">Total Dokumen</div>
                <div class="stat-number">
                    <?= number_format($totalDokumen) ?>
                </div>
            </div>
        </div>

    </div>

    <!-- AKTIVITAS TERAKHIR -->
    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>
                <h5 class="mb-1">Penerimaan Dokumen Terakhir</h5>
                <small class="text-muted">
                    Lima data penerimaan terbaru
                </small>
            </div>

            <span class="badge text-bg-primary">
                NTP
            </span>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Tanggal</th>
                        <th>Pencacah</th>
                        <th>Pengawas</th>
                        <th>Jumlah Dokumen</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($aktivitas)): ?>

                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Belum ada data penerimaan dokumen.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($aktivitas as $i => $data): ?>

                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td>
                                    <?= formatTanggal($data['tanggal']) ?>
                                </td>

                                <td><?= e($data['nama_pencacah']) ?></td>

                                <td>
                                    <?= e($data['nama_pengawas'] ?? '-') ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= number_format($data['jumlah_dokumen']) ?>
                                    </strong>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <div class="text-center text-muted mt-4">
        <small>
            Sistem Informasi Tanda Terima Dokumen NTP
        </small>
    </div>

</div>

</body>
</html>
