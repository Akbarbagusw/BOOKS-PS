<?php
// admin/struk.php - struk reservasi pelanggan (dibuka dari kartu di halaman Dipesan)
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

// Struk dibaca dari database memakai kode reservasi: struk.php?kode=BPS-20261201-A3F9C1
$kode = strtoupper(trim($_GET['kode'] ?? ''));
$r = null;
if (preg_match('/^BPS-\d{8}-[0-9A-F]{6,10}$/', $kode)) {
    $st = db()->prepare(
        'SELECT b.booking_code AS kode, b.booking_date AS tanggal,
                b.start_time AS jam_mulai, b.end_time AS jam_selesai,
                b.duration AS durasi, b.total_price AS total, b.status,
                b.created_at AS dibuat, c.nama, c.no_telepon AS hp,
                r.room_name AS bilik, r.ps_type AS konsol, r.price_per_hours AS tarif
         FROM bookings b
         JOIN rooms r ON r.id = b.rooms_id
         JOIN customers c ON c.id = b.customer_id
         WHERE b.booking_code = :kode'
    );
    $st->execute([':kode' => $kode]);
    $r = $st->fetch() ?: null;
}
if (!$r) {
    header('Location: dipesan.php');
    exit;
}

$nama_konsol = ['ps4' => 'PS 4 Slim (2 Stick)', 'ps5' => 'PS 5 Pro (2 Stick)'];
$label_status = ['booked' => 'Dipesan', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
$status_class = ['booked' => 'dipesan', 'completed' => 'selesai', 'cancelled' => 'batal'];
$pesan_info = ['dibatalkan' => 'Booking berhasil dibatalkan.'];
$pesan_error = [
    'csrf' => 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.',
    'tidakada' => 'Booking tidak ditemukan atau sudah tidak aktif.',
    'server' => 'Booking tidak dapat dibatalkan. Coba lagi sebentar lagi.',
];
$info = $pesan_info[$_GET['info'] ?? ''] ?? null;
$error = $pesan_error[$_GET['error'] ?? ''] ?? null;

$page_title = "Struk " . $r['kode'];
$nav_aktif  = "dipesan";
$body_class = "adm-dipesan adm-struk-halaman";
include __DIR__ . '/../includes/admin-header.php';
?>

        <section class="adm-judul">
            <p class="adm-chip-live"><span class="adm-titik-live" aria-hidden="true"></span>STRUK RESERVASI</p>
            <h1><?php echo h(namaPendek($r['bilik'])); ?> – <?php echo strtoupper(h($r['konsol'])); ?></h1>
            <p class="adm-judul-teks">Atas nama <?php echo h($r['nama']); ?></p>
        </section>

        <section class="adm-struk" aria-label="Struk reservasi">
            <div class="adm-struk-atas">
                <p class="adm-struk-merek">Neo Rental PS</p>
                <p class="adm-struk-sub">Struk Reservasi Pelanggan</p>
                <p class="adm-struk-kode">#<?php echo h($r['kode']); ?></p>
                <span class="adm-struk-status adm-struk-status-<?php echo h($status_class[$r['status']] ?? ''); ?>"><?php echo h($label_status[$r['status']] ?? $r['status']); ?></span>
            </div>

            <div class="adm-struk-garis" aria-hidden="true"></div>

            <dl class="adm-struk-rincian">
                <div><dt>Bilik</dt><dd><?php echo h($r['bilik']); ?></dd></div>
                <div><dt>Konsol</dt><dd><?php echo h($nama_konsol[$r['konsol']] ?? $r['konsol']); ?></dd></div>
                <div><dt>Tanggal</dt><dd><?php echo h(date('d-m-Y', strtotime($r['tanggal']))); ?></dd></div>
                <div><dt>Jam Main</dt><dd><?php echo kodeJam((int) $r['jam_mulai']); ?> - <?php echo kodeJam((int) $r['jam_selesai']); ?> WIB</dd></div>
                <div><dt>Durasi Main</dt><dd><?php echo (int) $r['durasi']; ?> Jam</dd></div>
                <div><dt>Tarif</dt><dd><?php echo h(formatRupiah((int) $r['tarif'])); ?>/jam</dd></div>
                <div><dt>Atas Nama</dt><dd><?php echo h($r['nama']); ?></dd></div>
                <div><dt>No. HP</dt><dd><?php echo h($r['hp']); ?></dd></div>
                <div><dt>Dipesan Pada</dt><dd><?php echo h(date('d-m-Y H:i', strtotime($r['dibuat']))); ?> WIB</dd></div>
            </dl>

            <div class="adm-struk-total">
                <div>
                    <p class="adm-struk-total-label">Total Biaya Rental</p>
                    <p class="adm-struk-total-ket">Bayar di Tempat (Kasir)</p>
                </div>
                <p class="adm-struk-total-angka"><?php echo h(formatRupiah((int) $r['total'])); ?></p>
            </div>
        </section>

        <?php if ($info): ?><div class="adm-notif-ok" role="status"><?php echo h($info); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="kotak-error" role="alert"><?php echo h($error); ?></div><?php endif; ?>
        <div class="adm-struk-aksi">
            <button type="button" class="adm-btn-booking" id="adm-btn-cetak">CETAK STRUK</button>
            <?php if ($r['status'] === 'booked'): ?>
            <form action="proses-batal.php" method="post" onsubmit="return confirm('Batalkan booking <?php echo h($r['kode']); ?>?');">
                <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
                <input type="hidden" name="kode" value="<?php echo h($r['kode']); ?>">
                <button type="submit" class="adm-btn-batal">Batalkan Booking</button>
            </form>
            <?php endif; ?>
            <a class="adm-kelola-kembali" href="dipesan.php">← Kembali ke Bilik Dipesan</a>
        </div>

<?php include __DIR__ . '/../includes/admin-nav.php'; ?>