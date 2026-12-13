<?php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

$page_title = "Beranda";
$nav_aktif  = "home";
$body_class = "adm-home";   // tema tampilan khusus halaman ini (lihat bagian akhir admin.css)
$auto_refresh = 30;   // muat ulang otomatis tiap 30 detik (butuh baris meta di admin-header.php)
include __DIR__ . '/../includes/admin-header.php';

// Data dari database. status: tersedia | dipakai | dipesan
//   dipakai  = sedang dimainkan sekarang
//   dipesan  = belum dipakai, tapi sudah ada reservasi nanti hari ini
//   tersedia = tidak ada reservasi tersisa hari ini
$semua_bilik = [];
foreach (ambilBilik(db(), null, null, true) as $b) {
    $status = statusBilik($b);
    $semua_bilik[] = [
        'id'     => (int) $b['id'],
        'nama'   => namaPendek($b['nama']),
        'konsol' => $b['konsol'],
        'tarif'  => (int) $b['tarif'],
        'status' => $status,
    ];
}

$total    = count($semua_bilik);
$terisi   = count(array_filter($semua_bilik, fn($b) => $b['status'] === 'dipakai'));   // sedang dipakai sekarang
$tersedia = count(array_filter($semua_bilik, fn($b) => in_array($b['status'], ['tersedia', 'dipesan'], true)));
$label_status = [
    'tersedia' => 'Tersedia',
    'dipakai' => 'Dipakai',
    'dipesan' => 'Dipesan',
    'inactive' => 'Nonaktif',
];

?>

        <!-- ===== Info stasiun ===== -->
        <section class="adm-stasiun">
            <span class="adm-stasiun-ikon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l1-5h16l1 5"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/></svg>
            </span>
            <div class="adm-stasiun-isi">
                <h1 class="adm-stasiun-nama">Neo PlayStation Lounge</h1>
                <p class="adm-stasiun-alamat">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    Jl. Puncak Borobudur No. Kav.19
                </p>
            </div>
            <span class="adm-live">Live</span>
        </section>

        <!-- ===== Statistik ===== -->
        <section class="adm-statistik" aria-label="Statistik bilik">
            <div class="adm-stat">
                <p class="adm-label-kecil">Total Bilik</p>
                <p class="adm-stat-angka biru"><?php echo $total; ?></p>
            </div>
            <div class="adm-stat">
                <p class="adm-label-kecil">Tersedia</p>
                <p class="adm-stat-angka hijau"><?php echo $tersedia; ?></p>
            </div>
            <div class="adm-stat">
                <p class="adm-label-kecil">Terisi</p>
                <p class="adm-stat-angka redup"><?php echo $terisi; ?></p>
            </div>
        </section>

        <!-- ===== Filter konsol ===== -->
        <nav class="adm-filter kiri" aria-label="Filter konsol">
            <button type="button" class="aktif" data-filter="semua">Semua PS</button>
            <button type="button" data-filter="ps4">PS 4</button>
            <button type="button" data-filter="ps5">PS 5</button>
        </nav>

        <!-- ===== Grid bilik ===== -->
        <section class="adm-grid" aria-label="Semua bilik">
            <?php foreach ($semua_bilik as $b): ?>
            <article class="adm-bilik" data-konsol="<?php echo $b['konsol']; ?>">
                <div class="adm-bilik-atas">
                    <h2><?php echo htmlspecialchars($b['nama']); ?></h2>
                    <span class="adm-lampu <?php echo h($b['status']); ?>" title="<?php echo h($label_status[$b['status']] ?? ucfirst($b['status'])); ?>"></span>
                </div>
                <div class="adm-bilik-gambar">
                    <img src="<?php echo $base; ?>assets/img/controller-<?php echo h($b['konsol']); ?>.svg" alt="" width="24" height="24">
                </div>
                <p class="adm-bilik-konsol"><?php echo strtoupper($b['konsol']); ?></p>
                <p class="adm-bilik-status <?php echo $b['status']; ?>">(<?php echo $label_status[$b['status']]; ?>)</p>
                <div class="adm-bilik-bawah">
                    <span class="adm-bilik-tarif">Rp <?php echo $b['tarif'] / 1000; ?>k/jam</span>
                    <a class="adm-gigi" href="edit-bilik.php?id=<?php echo $b['id']; ?>" aria-label="Atur <?php echo htmlspecialchars($b['nama']); ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
            <p class="adm-kosong" id="adm-kosong"<?php echo $semua_bilik ? ' hidden' : ''; ?>>Tidak ada bilik untuk kategori ini.</p>
        </section>

        <!-- ===== Tips pengelola ===== -->
        <aside class="adm-tips">
            <span class="adm-tips-ikon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18h6M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2V17h6v-.3c0-.8.4-1.5 1-2A7 7 0 0 0 12 2z"/></svg>
            </span>
            <div>
                <h2>Tips Pengelola</h2>
                <p>Tekan tombol roda gigi pada bilik untuk mengatur tarif per jam, nama stasiun, atau menandai unit dalam perbaikan.</p>
            </div>
        </aside>

<?php include __DIR__ . '/../includes/admin-nav.php'; ?>