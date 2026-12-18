<?php
/**
 * inc/db.php — Kết nối CSDL MySQL qua PDO đọc cấu hình từ biến môi trường (.env hoặc Render)
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $layEnv = static fn(string $k, string $macDinh = ''): string =>
            (string) ($_ENV[$k] ?? $_SERVER[$k] ?? (getenv($k) !== false ? getenv($k) : $macDinh));

        $host = $layEnv('DB_HOST', 'localhost');
        $port = $layEnv('DB_PORT', '3306') ?: '3306';
        $name = $layEnv('DB_DATABASE');
        $user = $layEnv('DB_USERNAME');
        $pass = $layEnv('DB_PASSWORD');

        $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $ssl = $layEnv('DB_SSL');
        if ($ssl === 'true') {
            $caFile = '/etc/ssl/certs/ca-certificates.crt';
            if (is_file($caFile)) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $caFile;
            }
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }

        $pdo = new PDO($dsn, $user, $pass, $options);
    }
    return $pdo;
}
