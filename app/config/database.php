
<?php

return [
    'host'     => getenv('DB_HOST') ?: 'localhost',
    'port'     => getenv('DB_PORT') ?: '4000',
    'dbname'   => getenv('DB_NAME') ?: 'tanda_terima_ntp',
    'username' => getenv('DB_USER') ?: '',
    'password' => getenv('DB_PASS') ?: '',
    'charset'  => 'utf8mb4',

    // Sertifikat CA TiDB untuk koneksi TLS
    'ssl_ca'   => getenv('DB_SSL_CA') ?: __DIR__ . '/../../ca.pem'
];
