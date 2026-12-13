<?php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

$hariIni = date('Y-m-d');
$dari = is_string($_GET['dari'] ?? null) ? $_GET['dari'] : $hariIni;
$sampai = is_string($_GET['sampai'] ?? null) ? $_GET['sampai'] : $hariIni;
$formatTanggal = static function ($tanggal): bool {
    if (!is_string($tanggal)) return false;
    $hasil = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
    return $hasil !== false && $hasil->format('Y-m-d') === $tanggal;
};
$error = null;
$ringkasan = ['total' => 0, 'booked' => 0, 'completed' => 0, 'cancelled' => 0, 'pendapatan' => 0];
$rekapHarian = [];

if (!$formatTanggal($dari) || !$formatTanggal($sampai)) {
    $error = 'Tanggal tidak valid. Pilih tanggal awal dan akhir yang benar.';
} elseif ($dari > $sampai) {
    $error = 'Tanggal awal tidak boleh melewati tanggal akhir.';
} else {
    $pdo = db();
    $st = $pdo->prepare(
        "SELECT COUNT(*)::INTEGER AS total,
                COUNT(*) FILTER (WHERE status = 'booked')::INTEGER AS booked,
                COUNT(*) FILTER (WHERE status = 'completed')::INTEGER AS completed,
                COUNT(*) FILTER (WHERE status = 'cancelled')::INTEGER AS cancelled,
                COALESCE(SUM(total_price) FILTER (WHERE status = 'completed'), 0)::BIGINT AS pendapatan
         FROM bookings
         WHERE booking_date BETWEEN CAST(:dari AS DATE) AND CAST(:sampai AS DATE)"
    );
    $st->execute([':dari' => $dari, ':sampai' => $sampai]);
    $ringkasan = $st->fetch();

    $st = $pdo->prepare(
        "SELECT tanggal::DATE AS tanggal,
                COUNT(b.id)::INTEGER AS total,
                COUNT(b.id) FILTER (WHERE b.status = 'booked')::INTEGER AS booked,
                COUNT(b.id) FILTER (WHERE b.status = 'completed')::INTEGER AS completed,
                COUNT(b.id) FILTER (WHERE b.status = 'cancelled')::INTEGER AS cancelled,
                COALESCE(SUM(b.total_price) FILTER (WHERE b.status = 'completed'), 0)::BIGINT AS pendapatan
         FROM generate_series(
             CAST(:dari AS DATE),
             CAST(:sampai AS DATE),
             INTERVAL '1 day'
         ) AS kalender(tanggal)
         LEFT JOIN bookings b ON b.booking_date = kalender.tanggal::DATE
         GROUP BY kalender.tanggal
         ORDER BY kalender.tanggal DESC"
    );
    $st->execute([':dari' => $dari, ':sampai' => $sampai]);
    $rekapHarian = $st->fetchAll();
}

$page_title = 'Rekap Data';
$nav_aktif = 'rekap';
$body_class = 'adm-rekap';
include __DIR__ . '/../includes/admin-header.php';
?>

        <section class="adm-judul">
            <p class="adm-chip-live"><span class="adm-titik-live" aria-hidden="true"></span>LAPORAN BOOKING</p>
            <h1>Rekap Data</h1>
            <p class="adm-judul-teks">Lihat jumlah booking dan pendapatan berdasarkan tanggal atau rentang tanggal.</p>
        </section>

        <form class="adm-rekap-filter" method="get" action="rekap.php">
            <div class="adm-rekap-field">
                <label for="rekap-dari">Dari tanggal</label>
                <input id="rekap-dari" type="date" name="dari" value="<?php echo h($dari); ?>" required>
            </div>
            <div class="adm-rekap-field">
                <label for="rekap-sampai">Sampai tanggal</label>
                <input id="rekap-sampai" type="date" name="sampai" value="<?php echo h($sampai); ?>" required>
            </div>
            <button type="submit" class="adm-btn-booking">Tampilkan Rekap</button>
        </form>

        <?php if ($error): ?>
        <div class="kotak-error" role="alert"><?php echo h($error); ?></div>
        <?php else: ?>
        <p class="adm-rekap-periode">
            Periode <?php echo h(date('d-m-Y', strtotime($dari))); ?>
            <?php if ($dari !== $sampai): ?> sampai <?php echo h(date('d-m-Y', strtotime($sampai))); ?><?php endif; ?>
        </p>
        <section class="adm-rekap-ringkasan" aria-label="Ringkasan periode">
            <article class="adm-rekap-stat">
                <span>Total booking</span>
                <strong><?php echo (int) $ringkasan['total']; ?></strong>
            </article>
            <article class="adm-rekap-stat">
                <span>Selesai</span>
                <strong><?php echo (int) $ringkasan['completed']; ?></strong>
            </article>
            <article class="adm-rekap-stat">
                <span>Dipesan</span>
                <strong><?php echo (int) $ringkasan['booked']; ?></strong>
            </article>
            <article class="adm-rekap-stat">
                <span>Dibatalkan</span>
                <strong><?php echo (int) $ringkasan['cancelled']; ?></strong>
            </article>
            <article class="adm-rekap-stat adm-rekap-pendapatan">
                <span>Total Pendapatan</span>
                <strong><?php echo h(formatRupiah((int) $ringkasan['pendapatan'])); ?></strong>
            </article>
        </section>

        <section class="adm-rekap-tabel-wadah" aria-label="Rekap per tanggal">
            <h2>Rincian per tanggal</h2>
            <div class="adm-rekap-tabel-scroll">
                <table class="adm-rekap-tabel">
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Total</th>
                            <th scope="col">Selesai</th>
                            <th scope="col">Dipesan</th>
                            <th scope="col">Batal</th>
                            <th scope="col">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rekapHarian as $baris): ?>
                        <tr>
                            <th scope="row"><?php echo h(date('d-m-Y', strtotime($baris['tanggal']))); ?></th>
                            <td><?php echo (int) $baris['total']; ?></td>
                            <td><?php echo (int) $baris['completed']; ?></td>
                            <td><?php echo (int) $baris['booked']; ?></td>
                            <td><?php echo (int) $baris['cancelled']; ?></td>
                            <td><?php echo h(formatRupiah((int) $baris['pendapatan'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>

<?php include __DIR__ . '/../includes/admin-nav.php'; ?>
