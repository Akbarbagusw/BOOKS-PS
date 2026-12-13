<?php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dipesan.php');
    exit;
}

$kode = strtoupper(trim($_POST['kode'] ?? ''));
$csrf = $_POST['csrf'] ?? null;
if (!is_string($csrf) || !hash_equals(csrf_token(), $csrf)) {
    header('Location: struk.php?kode=' . urlencode($kode) . '&error=csrf');
    exit;
}
if (!preg_match('/^BPS-\d{8}-[0-9A-F]{6,10}$/', $kode)) {
    header('Location: dipesan.php');
    exit;
}

$pdo = db();
try {
    $pdo->beginTransaction();
    $st = $pdo->prepare(
        "SELECT id, status FROM bookings
         WHERE booking_code = :code FOR UPDATE"
    );
    $st->execute([':code' => $kode]);
    $booking = $st->fetch();
    if (!$booking || $booking['status'] !== 'booked') {
        $pdo->rollBack();
        header('Location: struk.php?kode=' . urlencode($kode) . '&error=tidakada');
        exit;
    }

    $st = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = :id");
    $st->execute([':id' => $booking['id']]);
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Membatalkan booking gagal: ' . $e->getMessage());
    header('Location: struk.php?kode=' . urlencode($kode) . '&error=server');
    exit;
}

header('Location: struk.php?kode=' . urlencode($kode) . '&info=dibatalkan');
exit;
