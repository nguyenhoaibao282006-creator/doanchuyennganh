<?php
/**
 * inc/db.php — Kết nối CSDL MySQL qua PDO đọc cấu hình từ biến môi trường (.env hoặc Render)
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $host = $_ENV['DB_HOST'] ?? getenv('DB_HOST');
        $port = $_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '3306';
        $name = $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE');
        $user = $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME');
        $pass = $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: '';

        $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $ssl = $_ENV['DB_SSL'] ?? getenv('DB_SSL');
        if ($ssl === 'true') {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }

        $pdo = new PDO($dsn, $user, $pass, $options);
    }
    return $pdo;
}
