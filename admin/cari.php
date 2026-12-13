<?php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

$term = trim($_GET['q'] ?? '');
$term = mb_substr($term, 0, 100);
$hasil = [];
$statusLabel = ['booked' => 'Dipesan', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
if ($term !== '') {
    $st = db()->prepare(
        "SELECT b.booking_code, b.booking_date, b.start_time, b.end_time, b.status,
                b.total_price, c.nama AS pelanggan, c.no_telepon, r.room_name, r.ps_type
         FROM bookings b
         JOIN customers c ON c.id = b.customer_id
         JOIN rooms r ON r.id = b.rooms_id
         WHERE b.search_vector @@ websearch_to_tsquery('simple', :booking_term)
            OR c.search_vector @@ websearch_to_tsquery('simple', :customer_term)
         ORDER BY b.booking_date DESC, b.start_time DESC
         LIMIT 100"
    );
    $st->execute([':booking_term' => $term, ':customer_term' => $term]);
    $hasil = $st->fetchAll();
}

$page_title = 'Cari Booking';
$nav_aktif = 'cari';
$body_class = 'adm-cari';
include __DIR__ . '/../includes/admin-header.php';
?>

        <section class="adm-judul">
            <p class="adm-chip-live"><span class="adm-titik-live" aria-hidden="true"></span>PENCARIAN</p>
            <h1>Cari Booking</h1>
            <p class="adm-judul-teks">Cari riwayat dengan kode booking, nama pelanggan, atau nomor telepon.</p>
        </section>

        <form class="adm-search-form" method="get" action="cari.php">
            <input type="search" name="q" value="<?php echo h($term); ?>" maxlength="100" placeholder="Kode, nama, atau nomor telepon" aria-label="Kata pencarian">
            <button type="submit" class="adm-btn-booking">Cari</button>
        </form>

        <?php if ($term !== ''): ?>
        <p class="adm-search-meta"><?php echo count($hasil); ?> hasil ditemukan<?php echo count($hasil) === 100 ? ' (maksimum 100 hasil)' : ''; ?>.</p>
        <section class="adm-daftar" aria-label="Hasil pencarian">
            <?php foreach ($hasil as $r): ?>
            <a class="adm-kartu adm-sesi-link" href="struk.php?kode=<?php echo urlencode($r['booking_code']); ?>">
                <div class="adm-kartu-isi">
                    <span class="adm-kartu-ikon" aria-hidden="true">
                        <img src="<?php echo $base; ?>assets/img/controller-<?php echo h($r['ps_type']); ?>.svg" alt="" width="24" height="24">
                    </span>
                    <div class="adm-kartu-info">
                        <h2 class="adm-kartu-nama">
                            <?php echo h($r['room_name']); ?> · <?php echo h($r['booking_code']); ?>
                            <span class="adm-tag adm-tag-<?php echo h($r['ps_type']); ?>"><?php echo h(LABEL_KONSOL[$r['ps_type']] ?? strtoupper($r['ps_type'])); ?></span>
                        </h2>
                        <p class="adm-kartu-status"><?php echo h($r['pelanggan']); ?> · <?php echo h($r['no_telepon']); ?></p>
                    </div>
                    <div class="adm-kartu-kanan">
                        <span class="adm-kartu-tarif"><?php echo h($statusLabel[$r['status']] ?? $r['status']); ?></span>
                        <span class="adm-kartu-stik"><?php echo h(date('d-m-Y', strtotime($r['booking_date']))); ?> · <?php echo kodeJam((int) $r['start_time']); ?>–<?php echo kodeJam((int) $r['end_time']); ?></span>
                        <span class="adm-kartu-stik"><?php echo h(formatRupiah((int) $r['total_price'])); ?></span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
            <?php if (!$hasil): ?><p class="adm-kosong">Tidak ada booking yang cocok dengan pencarian.</p><?php endif; ?>
        </section>
        <?php endif; ?>

<?php include __DIR__ . '/../includes/admin-nav.php'; ?>
