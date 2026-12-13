<?php
// proses-booking.php - menerima form booking (POST), memeriksa ulang di server,
// menyimpan ke database, lalu mengarahkan ke tiket.
require_once __DIR__ . '/includes/admin-auth.php';   // untuk session & cek admin
require_once __DIR__ . '/includes/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

function kembaliKeForm(string $bilik, string $error): void {
    header('Location: booking.php?bilik=' . urlencode($bilik) . '&error=' . $error);
    exit;
}

$namaBilik = trim($_POST['bilik'] ?? '');
$nama      = trim($_POST['nama'] ?? '');
$hp        = trim($_POST['hp'] ?? '');
$durasi    = (int) ($_POST['durasi'] ?? 0);
$jamTeks   = $_POST['jam'] ?? '';

// ---------- 1. Periksa isian ----------
$panjang = mb_strlen($nama);
if ($panjang < 3 || $panjang > 60)                 kembaliKeForm($namaBilik, 'data');
if (!preg_match('/^08[0-9]{8,11}$/', $hp))         kembaliKeForm($namaBilik, 'data');
if ($durasi < 1 || $durasi > 4)                    kembaliKeForm($namaBilik, 'data');
if (!preg_match('/^(\d{2})\.00$/', $jamTeks, $m))  kembaliKeForm($namaBilik, 'jam');

$mulai   = (int) $m[1];
$selesai = $mulai + $durasi;
// Pelanggan: mulai paling cepat jam berikutnya. Kasir (booking dari admin): boleh jam sekarang.
$awal    = max(JAM_BUKA, (int) date('G') + (kembali_ke_admin() ? 0 : 1));
if ($mulai < $awal || $selesai > JAM_TUTUP)        kembaliKeForm($namaBilik, 'jam');

$tanggal = date('Y-m-d');                          // booking HANYA hari ini (tanggal dari server)

// ---------- 2. Simpan (satu transaksi, bilik dikunci supaya tidak ada booking ganda) ----------
$pdo = db();
try {
    $pdo->beginTransaction();

    $st = $pdo->prepare(
        "SELECT id, price_per_hours FROM rooms
         WHERE room_name = :nama AND status = 'available' FOR UPDATE"
    );
    $st->execute([':nama' => $namaBilik]);
    $bilik = $st->fetch();
    if (!$bilik) {
        $pdo->rollBack();
        header('Location: index.php');
        exit;
    }

    // Bentrok kalau jamnya saling tumpang tindih dengan reservasi lain di bilik yang sama
    $st = $pdo->prepare(
        "SELECT 1 FROM bookings
         WHERE rooms_id = :id AND booking_date = :tgl AND status = 'booked'
           AND start_time < :selesai AND end_time > :mulai
         LIMIT 1"
    );
    $st->execute([':id' => $bilik['id'], ':tgl' => $tanggal, ':selesai' => $selesai, ':mulai' => $mulai]);
    if ($st->fetch()) {
        $pdo->rollBack();
        kembaliKeForm($namaBilik, 'bentrok');
    }

    $cek = $pdo->prepare('SELECT 1 FROM bookings WHERE booking_code = :kode');
    do {
        $kode = 'BPS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
        $cek->execute([':kode' => $kode]);
    } while ($cek->fetchColumn());

    $total = (int) $bilik['price_per_hours'] * $durasi;

    $st = $pdo->prepare('INSERT INTO customers (nama, no_telepon) VALUES (:nama, :hp) RETURNING id');
    $st->execute([
        ':nama' => $nama, ':hp' => $hp,
    ]);
    $customerId = (int) $st->fetchColumn();

    $st = $pdo->prepare(
        'INSERT INTO bookings (
            booking_code, customer_id, rooms_id, admin_id, booking_date,
            start_time, end_time, duration, total_price
         ) VALUES (:kode, :customer, :room, :admin, :tgl, :mulai, :selesai, :durasi, :total)'
    );
    $st->execute([
        ':kode' => $kode, ':customer' => $customerId, ':room' => $bilik['id'],
        ':admin' => kembali_ke_admin() ? ($_SESSION['admin_id'] ?? null) : null,
        ':tgl' => $tanggal, ':mulai' => $mulai, ':selesai' => $selesai,
        ':durasi' => $durasi, ':total' => $total,
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Booking gagal: ' . $e->getMessage());
    kembaliKeForm($namaBilik, 'server');
}

header('Location: konfirmasi.php?kode=' . urlencode($kode));
exit;