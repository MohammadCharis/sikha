<?php

declare(strict_types=1);
use Pdo\Mysql;

date_default_timezone_set('Asia/Jakarta');

if (! headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header('Permissions-Policy: camera=(self)');
    header('Cache-Control: no-store, max-age=0');
}

$host        = getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: '127.0.0.1');
$port        = getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: '3306');
$db          = getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'sikha_db');
$user        = getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root');
$passwordEnv = getenv('DB_PASSWORD');
if ($passwordEnv === false) {
    $passwordEnv = getenv('MYSQLPASSWORD');
}
$pass    = $passwordEnv === false ? '' : $passwordEnv;
$charset = 'utf8mb4';

$dsn     = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
// Remote MySQL hosts such as TiDB Cloud require a TLS connection and
// reject plain connections. Use the bundled ISRG Root X1 CA (the CA
// TiDB Cloud Starter uses, via Let's Encrypt) to verify the server.
// Local connections (127.0.0.1 / localhost) are left unchanged.
if ($host !== '127.0.0.1' && $host !== 'localhost' && $host !== '::1') {
    $caFile = __DIR__ . '/../certs/isrgrootx1.pem';
    if (is_file($caFile)) {
        // PHP 8.5 deprecates the PDO::MYSQL_ATTR_SSL_* constants; use the
        // Pdo\Mysql class constants there, and fall back on older PHP.
        if (class_exists(Mysql::class)) {
            $options[Mysql::ATTR_SSL_CA]                 = $caFile;
            $options[Mysql::ATTR_SSL_VERIFY_SERVER_CERT] = true;
        } else {
            $options[PDO::MYSQL_ATTR_SSL_CA]                 = $caFile;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
    }
}
if (getenv('VERCEL') === '1') {
    // Keep the TCP connection alive between warm serverless invocations.
    $options[PDO::ATTR_PERSISTENT] = true;
}

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('Koneksi database SIKHA gagal: ' . $e->getMessage());

    throw new RuntimeException('Koneksi database gagal. Periksa konfigurasi database.');
}
