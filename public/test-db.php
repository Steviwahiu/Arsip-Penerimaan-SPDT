<?php

require_once __DIR__ . '/../app/config/DatabaseConnection.php';

try {

    $db = DatabaseConnection::connect();

    echo "Koneksi database berhasil!";

} catch (PDOException $e) {

    echo "Koneksi gagal: " . $e->getMessage();

}