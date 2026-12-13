<?php
require __DIR__ . '/../includes/admin-auth.php';
require_once __DIR__ . '/../includes/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$csrf = $_POST['csrf'] ?? null;
if (!is_string($csrf) || !hash_equals(csrf_token(), $csrf)) {
    header('Location: login.php?error=sesi');
    exit;
}

try {
    $st = db()->prepare('SELECT id, nama, username, password FROM admins WHERE username = :username');
    $st->execute([':username' => $username]);
    $admin = $st->fetch();
} catch (PDOException $e) {
    error_log('Login admin gagal mengakses database: ' . $e->getMessage());
    header('Location: login.php?error=server');
    exit;
}

if (!$admin || !password_verify($password, $admin['password'])) {
    usleep(500000);
    header('Location: login.php?error=login&username=' . urlencode($username));
    exit;
}

session_regenerate_id(true);
$_SESSION['admin_login'] = true;
$_SESSION['admin_id'] = (int) $admin['id'];
$_SESSION['admin_nama'] = $admin['nama'];
header('Location: index.php');
exit;
