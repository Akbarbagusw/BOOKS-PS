<?php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

$page_title = "Bilik Terpakai";
$nav_aktif  = "dipakai";
$body_class = "adm-dipakai";   // tema tampilan khusus halaman ini (lihat bagian akhir admin.css)
$auto_refresh = 30;   // muat ulang otomatis tiap 30 detik (butuh baris meta di admin-header.php)
include __DIR__ . '/../includes/admin-header.php';

$pdo = db();
$total_bilik = count(ambilBilik($pdo));

// Data dari database: reservasi yang jam sekarangnya masuk ke jadwal (sesi berjalan)
$jamSekarang = (int) date('G');
$menitNow    = menitSekarang();
$dipakai = [];
foreach (ambilSesiHariIni($pdo) as $s) {
    if ($s['jam_mulai'] > $jamSekarang) continue;      // belum mulai -> halaman Dipesan
    preg_match('/\d+/', $s['bilik'], $m);
    $dipakai[] = [
        'kode'       => $s['kode'],
        'nomor'      => (int) $m[0],
        'konsol'     => $s['konsol'],
        'tag'        => $s['konsol'] === 'ps5' ? 'PRO' : '',
        'mulai'      => kodeJam($s['jam_mulai']),
        'selesai'    => kodeJam($s['jam_selesai']),
        'sisa_menit' => max(0, $s['jam_selesai'] * 60 - $menitNow),
    ];
}
usort($dipakai, fn($a, $b) => $a['sisa_menit'] <=> $b['sisa_menit']);   // yang paling cepat habis di atas

function format_sisa($menit) {
    if ($menit >= 60) return floor($menit / 60) . 'j ' . ($menit % 60) . 'm';
    return $menit . 'm';
}

$jumlah_semua = count($dipakai);
$jumlah_ps4   = count(array_filter($dipakai, fn($d) => $d['konsol'] === 'ps4'));
$jumlah_ps5   = count(array_filter($dipakai, fn($d) => $d['konsol'] === 'ps5'));
$siap         = $total_bilik - $jumlah_semua;
$persen       = $total_bilik > 0 ? round($jumlah_semua / $total_bilik * 100) : 0;

$pesan_info = [
    'ditambah'  => 'Waktu sesi berhasil ditambah.',
    'dihentikan' => 'Sesi berhasil dihentikan. Bilik sudah tersedia lagi.',
];
$pesan_error = [
    'csrf'    => 'Sesi form sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
    'tidakada' => 'Sesi tidak ditemukan atau sudah berakhir.',
];
$info  = $pesan_info[$_GET['info'] ?? ''] ?? null;
$error = $pesan_error[$_GET['error'] ?? ''] ?? null;
?>

        <!-- ===== Judul halaman ===== -->
        <section class="adm-judul">
            <p class="adm-chip-live"><span class="adm-titik-live" aria-hidden="true"></span>LIVE MONITORING</p>
            <h1>Bilik Terpakai</h1>
            <p class="adm-judul-teks">Pantau durasi rental bilik yang sedang aktif</p>
        </section>

        <?php if ($info): ?><div class="adm-notif-ok" role="status"><?php echo htmlspecialchars($info); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="kotak-error" role="alert"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <!-- ===== Filter konsol (dengan jumlah) ===== -->
        <nav class="adm-filter" aria-label="Filter konsol">
            <button type="button" class="aktif" data-filter="semua">Semua PS <span class="adm-jml"><?php echo $jumlah_semua; ?></span></button>
            <button type="button" data-filter="ps4">PS 4 <span class="adm-jml"><?php echo $jumlah_ps4; ?></span></button>
            <button type="button" data-filter="ps5">PS 5 <span class="adm-jml"><?php echo $jumlah_ps5; ?></span></button>
        </nav>

        <!-- ===== Daftar bilik terpakai ===== -->
        <section class="adm-daftar" aria-label="Daftar bilik terpakai">
            <?php foreach ($dipakai as $d):
                $mendesak = $d['sisa_menit'] <= 10;
                $nama = 'Bilik ' . $d['nomor'];
            ?>
            <article class="adm-kartu" data-konsol="<?php echo $d['konsol']; ?>">
                <div class="adm-kartu-isi">
                    <span class="adm-kartu-ikon">
                        <img src="<?php echo $base; ?>assets/img/controller-<?php echo h($d['konsol']); ?>.svg" alt="" width="22" height="22">
                    </span>
                    <div class="adm-kartu-info">
                        <h2 class="adm-kartu-nama">
                            <?php echo $nama; ?> – <?php echo strtoupper($d['konsol']); ?>
                            <?php if ($d['tag'] !== ''): ?><span class="adm-tag"><?php echo htmlspecialchars($d['tag']); ?></span><?php endif; ?>
                        </h2>
                        <p class="adm-kartu-jam">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <?php echo $d['mulai']; ?> - <?php echo $d['selesai']; ?>
                        </p>
                    </div>
                    <div class="adm-kartu-kanan">
                        <span class="adm-sisa<?php echo $mendesak ? ' mendesak' : ''; ?>">
                            <?php if ($mendesak): ?><span class="adm-titik-merah" aria-hidden="true"></span><?php endif; ?>
                            Sisa <?php echo format_sisa($d['sisa_menit']); ?>
                        </span>
                        <span class="adm-kartu-stik">Meja #<?php echo str_pad($d['nomor'], 2, '0', STR_PAD_LEFT); ?></span>
                    </div>
                </div>
                <a class="adm-btn-booking" href="kelola.php?kode=<?php echo urlencode($d['kode']); ?>" aria-label="Kelola <?php echo $nama; ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                    KELOLA
                </a>
            </article>
            <?php endforeach; ?>
            <p class="adm-kosong" id="adm-kosong"<?php echo $dipakai ? ' hidden' : ''; ?>>Tidak ada bilik terpakai untuk kategori ini.</p>
        </section>

        <!-- ===== Okupansi ===== -->
        <section class="adm-okupansi" aria-label="Okupansi">
            <span class="adm-okupansi-ikon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="12" width="4" height="9" rx="1"/><rect x="10" y="7" width="4" height="14" rx="1"/><rect x="17" y="3" width="4" height="18" rx="1"/></svg>
            </span>
            <div class="adm-okupansi-isi">
                <h2>Total Okupansi: <?php echo $jumlah_semua; ?>/<?php echo $total_bilik; ?></h2>
                <p><?php echo $siap; ?> Bilik Siap Disewakan</p>
            </div>
            <div class="adm-okupansi-bar">
                <div class="adm-bar" role="progressbar" aria-valuenow="<?php echo $persen; ?>" aria-valuemin="0" aria-valuemax="100">
                    <span style="width: <?php echo $persen; ?>%"></span>
                </div>
                <div class="adm-bar-label">
                    <span>Terpakai (<?php echo $persen; ?>%)</span>
                    <span>Tersedia: <?php echo $siap; ?> Unit</span>
                </div>
            </div>
        </section>

<?php include __DIR__ . '/../includes/admin-nav.php'; ?>