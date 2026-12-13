
<?php

$currentPage = basename($_SERVER['PHP_SELF']);

$menus = [
    [
        'label' => 'MENU UTAMA',
        'items' => [
            ['title' => 'Dashboard', 'icon' => 'bi-grid', 'url' => 'dashboard.php']
        ]
    ],
    [
        'label' => 'MANAJEMEN DATA',
        'items' => [
            ['title' => 'Data Pengawas', 'icon' => 'bi-people', 'url' => 'pengawas.php'],
            ['title' => 'Data Pencacah', 'icon' => 'bi-person-lines-fill', 'url' => 'pencacah.php']
        ]
    ],
    [
        'label' => 'DOKUMEN NTP',
        'items' => [
            ['title' => 'Tanda Terima', 'icon' => 'bi-file-earmark-plus', 'url' => 'tanda-terima.php'],
            ['title' => 'Rekapitulasi', 'icon' => 'bi-clipboard-data', 'url' => 'rekapitulasi.php'],
        ]
    ],
    [
        'label' => 'PENGELOLAAN AKUN',
        'items' => [
            ['title' => 'Users', 'icon' => 'bi-person-gear', 'url' => 'users.php']
        ]
    ]
];

?>

<div class="sidebar">

    <div class="brand">
        <i class="bi bi-file-earmark-check"></i>
        NTP DOCUMENT
    </div>

    <?php foreach ($menus as $menu): ?>

        <small class="text-uppercase text-white-50 px-3 mt-4 d-block">
            <?= htmlspecialchars($menu['label']) ?>
        </small>

        <?php foreach ($menu['items'] as $item): ?>

            <a href="<?= $item['url'] ?>"
               class="<?= $currentPage === $item['url'] ? 'active' : '' ?>">

                <i class="bi <?= $item['icon'] ?> me-2"></i>
                <?= htmlspecialchars($item['title']) ?>

            </a>

        <?php endforeach; ?>

    <?php endforeach; ?>

    <hr class="border-light">

    <a href="logout.php">
        <i class="bi bi-box-arrow-right me-2"></i>
        Keluar
    </a>

</div>
