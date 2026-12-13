
<?php

return [
    'host'     => getenv('DB_HOST') ?: 'gateway01.ap-southeast-1.prod.aws.tidbcloud.com',
    'port'     => getenv('DB_PORT') ?: '4000',
    'dbname'   => getenv('DB_NAME') ?: 'tanda_terima_ntp',
    'username' => getenv('DB_USER') ?: '3SwfTNNTXkoxhRe.root',
    'password' => getenv('DB_PASS') ?: 'GH5ev2UknCb8gBRb',
    'charset'  => 'utf8mb4',

    // Sertifikat CA TiDB untuk koneksi TLS
    'ssl_ca'   => getenv('DB_SSL_CA') ?: __DIR__ . '/../../ca.pem'
];
