<?php
// includes/koneksi.php - koneksi PostgreSQL (PDO) + zona waktu
date_default_timezone_set('Asia/Jakarta');   // semua jam dihitung WIB

// const DB_HOST = '127.0.0.1';
// const DB_PORT = '5432';        // sesuaikan dengan port PostgreSQL di komputermu
// const DB_NAME = 'bookps';
// const DB_USER = 'postgres';
// const DB_PASS = 'postgres';

// function db(): PDO {
//     static $pdo = null;
//     if ($pdo === null) {
//         $pdo = new PDO(
//             'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME,
//             DB_USER,
//             DB_PASS,
//             [
//                 PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
//                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
//             ]
//         );
//         $adminId = isset($_SESSION['admin_id']) ? (string) (int) $_SESSION['admin_id'] : '';
//         $setAdmin = $pdo->prepare("SELECT set_config('app.admin_id', :admin_id, false)");
//         $setAdmin->execute([':admin_id' => $adminId]);
//     }
//     return $pdo;
// }

$config = require __DIR__ . '/config.php';
$sslmode = $_ENV['DB_SSLMODE'] ?? $_SERVER['DB_SSLMODE'] ?? getenv('DB_SSLMODE') ?: 'prefer';

try {
    $pdo = new PDO(
        "pgsql:host={$config['db_host']};port={$config['db_port']};dbname={$config['db_name']};sslmode={$sslmode}",
        $config['db_user'],
        $config['db_pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_PERSISTENT => true
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

function db(): PDO {
    global $pdo;
    return $pdo;
}