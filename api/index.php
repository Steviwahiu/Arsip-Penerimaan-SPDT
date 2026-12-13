
<?php

if (headers_sent($file, $line)) {
    error_log("OUTPUT SUDAH TERKIRIM DARI: {$file}, BARIS: {$line}");
} else {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Halaman awal
if ($requestUri === '/') {
    require dirname(__DIR__) . '/public/login.php';
    exit;
}

// Daftar halaman aplikasi
$allowedPages = [
    '/login.php',
    '/logout.php',
    '/dashboard.php',
    '/pengawas.php',
    '/pencacah.php',
    '/tanda-terima.php',
    '/rekapitulasi.php',
    '/export-rekapitulasi-excel.php',
    '/users-tambah.php',
    '/users-edit.php',
    '/users-status.php',
];

// Jalankan halaman jika diizinkan
if (in_array($requestUri, $allowedPages, true)) {
    require dirname(__DIR__) . '/public' . $requestUri;
    exit;
}

// Halaman tidak ditemukan
http_response_code(404);
echo 'Halaman tidak ditemukan.';
