<?php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

$page_title = "Bilik Dipesan";
$nav_aktif  = "dipesan";
$body_class = "adm-dipesan";   // tema tampilan khusus halaman ini (lihat bagian akhir admin.css)
$auto_refresh = 30;   // muat ulang otomatis tiap 30 detik (butuh baris meta di admin-header.php)
include __DIR__ . '/../includes/admin-header.php';

// Data dari database: reservasi hari ini yang BELUM mulai (urut jam mulai).
// Begitu jam mulainya tiba, sesi pindah otomatis ke halaman Dipakai.
$jamSekarang = (int) date('G');
$sesi = [];
foreach (ambilSesiHariIni(db()) as $s) {
    if ($s['jam_mulai'] <= $jamSekarang) continue;
    $sesi[] = [
        'kode'      => $s['kode'],
        'bilik'     => namaPendek($s['bilik']),
        'konsol'    => $s['konsol'],
        'pelanggan' => $s['pelanggan'],
        'mulai'     => $s['jam_mulai'],
        'selesai'   => $s['jam_selesai'],
    ];
}

$label_konsol = ['ps4' => 'PS4', 'ps5' => 'PS5 Pro'];
$jam = fn($h) => str_pad($h, 2, '0', STR_PAD_LEFT) . '.00';
$jumlah = count($sesi);
?>

        <!-- ===== Judul halaman ===== -->
        <section class="adm-judul">
            <p class="adm-chip-live"><span class="adm-titik-live" aria-hidden="true"></span>JADWAL RESERVASI</p>
            <h1>Dipesan</h1>
            <p class="adm-judul-teks"><?php echo $jumlah; ?> sesi terjadwal untuk hari ini</p>
        </section>

        <!-- ===== Filter konsol ===== -->
        <nav class="adm-filter" aria-label="Filter konsol">
            <button type="button" class="aktif" data-filter="semua">Semua PS</button>
            <button type="button" data-filter="ps4">PS 4</button>
            <button type="button" data-filter="ps5">PS 5</button>
        </nav>

        <!-- ===== Daftar sesi ===== -->
        <section class="adm-sesi-wadah" aria-label="Daftar sesi dipesan">
            <div class="adm-sesi-daftar">
                <?php foreach ($sesi as $s): $durasi = $s['selesai'] - $s['mulai']; ?>
                <a class="adm-sesi adm-sesi-link" href="struk.php?kode=<?php echo urlencode($s['kode']); ?>" data-konsol="<?php echo $s['konsol']; ?>" aria-label="Lihat struk <?php echo htmlspecialchars($s['bilik']); ?> atas nama <?php echo htmlspecialchars($s['pelanggan']); ?>">
                    <span class="adm-kartu-ikon">
                        <img src="<?php echo $base; ?>assets/img/controller-<?php echo h($s['konsol']); ?>.svg" alt="" width="22" height="22">
                    </span>
                    <div class="adm-sesi-info">
                        <h2 class="adm-kartu-nama">
                            <?php echo htmlspecialchars($s['bilik']); ?>
                            <span class="adm-tag adm-tag-<?php echo $s['konsol']; ?>"><?php echo $label_konsol[$s['konsol']]; ?></span>
                        </h2>
                        <p class="adm-sesi-nama">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span class="adm-sesi-pelanggan"><?php echo htmlspecialchars($s['pelanggan']); ?></span>
                            <span class="adm-sesi-jenis">(Booking)</span>
                        </p>
                    </div>
                    <div class="adm-kartu-kanan">
                        <span class="adm-sesi-jam"><?php echo $jam($s['mulai']); ?> – <?php echo $jam($s['selesai']); ?></span>
                        <span class="adm-kartu-stik"><?php echo $durasi; ?> Jam Sesi</span>
                    </div>
                </a>
                <?php endforeach; ?>
                <p class="adm-kosong" id="adm-kosong"<?php echo $sesi ? ' hidden' : ''; ?>>Tidak ada sesi untuk kategori ini.</p>
            </div>

            <div class="adm-sesi-info-bar">
                <span class="adm-sesi-berikut">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <?php if ($sesi): ?>
                    <span>Sesi berikutnya dimulai pada <strong><?php echo $jam($sesi[0]['mulai']); ?></strong></span>
                    <?php else: ?>
                    <span>Belum ada sesi terjadwal</span>
                    <?php endif; ?>
                </span>
                <span class="adm-sync">Live Sync</span>
            </div>
        </section>

<?php include __DIR__ . '/../includes/admin-nav.php'; ?>