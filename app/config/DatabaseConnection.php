
<?php

class DatabaseConnection
{
    private static ?PDO $connection = null;

    public static function connect(): PDO
    {
        if (self::$connection === null) {
            $config = require __DIR__ . '/database.php';

            $dsn = "mysql:host={$config['host']};"
                 . "port={$config['port']};"
                 . "dbname={$config['dbname']};"
                 . "charset={$config['charset']}";

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_SSL_CA => $config['ssl_ca'],
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true
            ];

            self::$connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $options
            );
        }

        return self::$connection;
    }
}
