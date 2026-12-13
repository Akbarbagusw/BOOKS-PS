<?php
// admin/proses-mulai.php - tombol "MULAI SEKARANG" di admin/tersedia.php
// Membuat sesi yang jam mulainya JAM SEKARANG (walk-in). Setelah tersimpan,
// bilik otomatis tampil di halaman Dipakai dan hilang dari Tersedia.
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: tersedia.php');
    exit;
}

function kembaliKeTersedia(string $error): void {
    header('Location: tersedia.php?error=' . $error);
    exit;
}

// ---------- 1. Periksa isian ----------
if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) kembaliKeTersedia('csrf');

$namaBilik = trim($_POST['bilik'] ?? '');
$nama      = trim($_POST['nama'] ?? '');
$durasi    = (int) ($_POST['durasi'] ?? 0);

if (mb_strlen($nama) > 60)      kembaliKeTersedia('nama');
if ($nama === '')               $nama = 'Walk-in';          // nama pelanggan opsional
if ($durasi < 1 || $durasi > 4) kembaliKeTersedia('durasi');

$mulai   = (int) date('G');                                  // mulai = jam sekarang (WIB)
$selesai = $mulai + $durasi;
if ($mulai < JAM_BUKA || $selesai > JAM_TUTUP) kembaliKeTersedia('jam');

$tanggal = date('Y-m-d');

// ---------- 2. Simpan (satu transaksi, bilik dikunci supaya tidak bentrok) ----------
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
        kembaliKeTersedia('bilik');
    }

    // Bentrok kalau jamnya tumpang tindih dengan reservasi lain di bilik yang sama
    $st = $pdo->prepare(
        "SELECT 1 FROM bookings
         WHERE rooms_id = :id AND booking_date = :tgl AND status = 'booked'
           AND start_time < :selesai AND end_time > :mulai
         LIMIT 1"
    );
    $st->execute([':id' => $bilik['id'], ':tgl' => $tanggal, ':selesai' => $selesai, ':mulai' => $mulai]);
    if ($st->fetch()) {
        $pdo->rollBack();
        kembaliKeTersedia('bentrok');
    }

    $cek = $pdo->prepare('SELECT 1 FROM bookings WHERE booking_code = :kode');
    do {
        $kode = 'BPS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
        $cek->execute([':kode' => $kode]);
    } while ($cek->fetchColumn());

    $total = (int) $bilik['price_per_hours'] * $durasi;

    $st = $pdo->prepare('INSERT INTO customers (nama, no_telepon) VALUES (:nama, :hp) RETURNING id');
    $st->execute([
        ':nama' => $nama, ':hp' => '-',
    ]);
    $customerId = (int) $st->fetchColumn();

    $st = $pdo->prepare(
        "INSERT INTO bookings (
            booking_code, customer_id, rooms_id, admin_id, booking_type, booking_date,
            start_time, end_time, duration, total_price
         ) VALUES (:kode, :customer, :room, :admin, 'walk_in', :tgl, :mulai, :selesai, :durasi, :total)"
    );
    $st->execute([
        ':kode' => $kode, ':customer' => $customerId, ':room' => $bilik['id'],
        ':admin' => $_SESSION['admin_id'] ?? null,
        ':tgl' => $tanggal, ':mulai' => $mulai, ':selesai' => $selesai,
        ':durasi' => $durasi, ':total' => $total,
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Mulai sekarang gagal: ' . $e->getMessage());
    kembaliKeTersedia('server');
}

header('Location: dipakai.php');
exit;