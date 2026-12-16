<?php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

$hariIni = date('Y-m-d');
$dari = is_string($_GET['dari'] ?? null) ? $_GET['dari'] : $hariIni;
$sampai = is_string($_GET['sampai'] ?? null) ? $_GET['sampai'] : $hariIni;
$error = validasiRentangTanggal($dari, $sampai);
$ringkasan = ['total' => 0, 'booked' => 0, 'completed' => 0, 'cancelled' => 0, 'pendapatan' => 0];
$rekapHarian = [];

if ($error === null) {
    [$ringkasan, $rekapHarian] = ambilRekapPeriode(db(), $dari, $sampai);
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
            <div class="adm-rekap-aksi">
                <button type="submit" class="adm-btn-booking">Tampilkan Rekap</button>
                <button type="submit" class="adm-btn-pdf" formaction="rekap_pdf.php" formtarget="_blank">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M12 18v-6"/><path d="m9 15 3 3 3-3"/></svg>
                    Ekspor PDF
                </button>
            </div>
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
