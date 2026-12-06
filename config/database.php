<?php


date_default_timezone_set('Asia/Jakarta');


$db_host    = 'localhost';
$db_name    = 'expirealert';
$db_user    = 'root';
$db_pass    = '';
$db_charset = 'utf8mb4';



$app_debug  = true;

$dsn = "mysql:host={$db_host};dbname={$db_name};charset={$db_charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);


    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {

    error_log('[ExpireAlert] Koneksi database gagal: ' . $e->getMessage());

    http_response_code(500);
    echo '<h3>Koneksi ke database gagal.</h3>';
    if ($app_debug) {
        echo '<p>Detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    } else {
        echo '<p>Silakan hubungi administrator.</p>';
    }
    exit;
}
