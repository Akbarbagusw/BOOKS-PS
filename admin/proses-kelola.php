<?php
// admin/proses-kelola.php - proses tombol "Tambah Waktu" dan "Hentikan Sesi" dari admin/kelola.php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dipakai.php');
    exit;
}

$kode = trim($_POST['kode'] ?? '');
$aksi = $_POST['aksi'] ?? '';

function kembali(string $kode, string $error): void {
    header('Location: kelola.php?kode=' . urlencode($kode) . '&error=' . $error);
    exit;
}

if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) kembali($kode, 'csrf');
if (!in_array($aksi, ['tambah', 'hentikan'], true)) kembali($kode, 'server');

$tambah = (int) ($_POST['jam'] ?? 0);
if ($aksi === 'tambah' && ($tambah < 1 || $tambah > 4)) kembali($kode, 'jam');

$tanggal = date('Y-m-d');
$pdo = db();
try {
    $pdo->beginTransaction();

    // Kunci reservasi + bilik-nya supaya tidak bentrok dengan booking yang masuk bersamaan
    $st = $pdo->prepare(
        "SELECT bk.id, bk.rooms_id AS bilik_id, bk.start_time AS jam_mulai,
                bk.end_time AS jam_selesai, bk.duration AS durasi, r.price_per_hours AS tarif
         FROM bookings bk JOIN rooms r ON r.id = bk.rooms_id
         WHERE bk.booking_code = :kode AND bk.booking_date = :tgl AND bk.status = 'booked'
         FOR UPDATE OF bk, r"
    );
    $st->execute([':kode' => $kode, ':tgl' => $tanggal]);
    $r = $st->fetch();

    $jamNow = (int) date('G');
    if (!$r || (int) $r['jam_mulai'] > $jamNow || (int) $r['jam_selesai'] <= $jamNow) {
        $pdo->rollBack();
        header('Location: dipakai.php?error=tidakada');
        exit;
    }

    $mulai   = (int) $r['jam_mulai'];
    $selesai = (int) $r['jam_selesai'];
    $tarif   = (int) $r['tarif'];

    if ($aksi === 'tambah') {
        $baru   = $selesai + $tambah;
        $durasi = $baru - $mulai;

        if ($baru > JAM_TUTUP) { $pdo->rollBack(); kembali($kode, 'tutup'); }
        if ($durasi > 14)      { $pdo->rollBack(); kembali($kode, 'maks'); }

        // Jam tambahan tidak boleh menabrak reservasi lain di bilik yang sama
        $st = $pdo->prepare(
            "SELECT 1 FROM bookings
             WHERE rooms_id = :bid AND booking_date = :tgl AND status = 'booked' AND id <> :rid
               AND start_time < :baru AND end_time > :selesai
             LIMIT 1"
        );
        $st->execute([':bid' => $r['bilik_id'], ':tgl' => $tanggal, ':rid' => $r['id'], ':baru' => $baru, ':selesai' => $selesai]);
        if ($st->fetch()) { $pdo->rollBack(); kembali($kode, 'bentrok'); }

        $st = $pdo->prepare('UPDATE bookings SET end_time = :baru, duration = :durasi, total_price = :total WHERE id = :id');
        $st->execute([':baru' => $baru, ':durasi' => $durasi, ':total' => $durasi * $tarif, ':id' => $r['id']]);
        $pdo->commit();

        header('Location: dipakai.php?info=ditambah');
        exit;
    }

    // ---- hentikan: jam selesai = jam sekarang dibulatkan ke atas, minimal 1 jam, tidak lebih dari jadwal awal ----
    $akhir  = $jamNow + ((int) date('i') > 0 ? 1 : 0);
    $akhir  = min($selesai, max($mulai + 1, $akhir));
    $durasi = $akhir - $mulai;

    $st = $pdo->prepare(
        "UPDATE bookings SET end_time = :akhir, duration = :durasi, total_price = :total, status = 'completed' WHERE id = :id"
    );
    $st->execute([':akhir' => $akhir, ':durasi' => $durasi, ':total' => $durasi * $tarif, ':id' => $r['id']]);
    $pdo->commit();

    header('Location: dipakai.php?info=dihentikan');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Kelola sesi gagal: ' . $e->getMessage());
    kembali($kode, 'server');
}