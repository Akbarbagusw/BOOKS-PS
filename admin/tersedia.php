<?php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

$page_title = "Bilik Tersedia";
$nav_aktif  = "tersedia";
$body_class = "adm-tersedia";   // tema tampilan khusus halaman ini (lihat bagian akhir admin.css)
$auto_refresh = 30;   // muat ulang otomatis tiap 30 detik (butuh baris meta di admin-header.php)
include __DIR__ . '/../includes/admin-header.php';

// Data dari database: bilik yang SAAT INI tidak sedang dipakai
$bilik_tersedia = [];
foreach (ambilBilik(db()) as $b) {
    if (statusBilik($b) === 'dipakai') continue;
    $info = infoBilik($b);
    // durasi maksimal "Mulai Sekarang": maks 4 jam, tidak melewati jam tutup / booking berikutnya
    $batas = JAM_TUTUP;
    if ($b['jadwal']) $batas = min($batas, $b['jadwal'][0][0]);
    $maks  = (int) date('G') < JAM_BUKA ? 0 : max(0, min(4, $batas - (int) date('G')));
    $bilik_tersedia[] = [
        'nama'   => namaPendek($b['nama']),
        'kode'   => $b['nama'],                     // contoh "Bilik 01" (dipakai di link booking)
        'konsol' => $b['konsol'],
        'tarif'  => (int) $b['tarif'],
        'stik'   => $info['stik'],
        'jumlah' => $info['jumlah'],
        'tag'    => $info['tag'],
        'berikut' => $b['jadwal'] ? kodeJam($b['jadwal'][0][0]) : '',   // jam booking berikutnya (kalau ada)
        'maks'   => $maks,
    ];
}

$jumlah    = count($bilik_tersedia);
$tarif_min = $bilik_tersedia ? min(array_column($bilik_tersedia, 'tarif')) : 0;

$pesan_error = [
    'csrf'    => 'Sesi form sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
    'nama'    => 'Nama pelanggan terlalu panjang (maksimal 60 karakter).',
    'durasi'  => 'Durasi tidak valid.',
    'jam'     => 'Saat ini di luar jam operasional, atau waktu tidak cukup untuk durasi itu.',
    'bilik'   => 'Bilik tidak ditemukan.',
    'bentrok' => 'Bilik ini sudah dipesan pada jam tersebut. Pilih durasi lebih singkat atau bilik lain.',
    'server'  => 'Terjadi gangguan saat memulai sesi. Coba lagi sebentar lagi.',
];
$error = $pesan_error[$_GET['error'] ?? ''] ?? null;
?>

        <!-- ===== Judul halaman ===== -->
        <section class="adm-judul">
            <p class="adm-chip-live"><span class="adm-titik-live" aria-hidden="true"></span>LIVE STATION MONITOR</p>
            <h1>Bilik Tersedia</h1>
            <p class="adm-judul-teks">Kelola dan pilih bilik santai yang siap dimainkan langsung oleh pelanggan.</p>
        </section>

        <?php if ($error): ?>
        <div class="kotak-error" role="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- ===== Filter konsol ===== -->
        <nav class="adm-filter" aria-label="Filter konsol">
            <button type="button" class="aktif" data-filter="semua">Semua PS</button>
            <button type="button" data-filter="ps4">PS 4</button>
            <button type="button" data-filter="ps5">PS 5</button>
        </nav>

        <!-- ===== Ringkasan ===== -->
        <section class="adm-ringkas" aria-label="Ringkasan">
            <div class="adm-ringkas-item">
                <span class="adm-ringkas-ikon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 12h.01M10 12h.01M14 12h4"/></svg>
                </span>
                <div>
                    <p class="adm-label-kecil">Siap Dipakai</p>
                    <p class="adm-ringkas-nilai" id="jumlah-siap"><?php echo $jumlah; ?> Bilik</p>
                </div>
            </div>
            <div class="adm-ringkas-item">
                <span class="adm-ringkas-ikon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                </span>
                <div>
                    <p class="adm-label-kecil">Tarif Mulai</p>
                    <p class="adm-ringkas-nilai"><?php echo $tarif_min / 1000; ?>k<span class="adm-per-jam">/jam</span></p>
                </div>
            </div>
        </section>

        <!-- ===== Daftar bilik tersedia ===== -->
        <section class="adm-daftar" aria-label="Daftar bilik tersedia">
            <?php foreach ($bilik_tersedia as $b): ?>
            <article class="adm-kartu" data-konsol="<?php echo $b['konsol']; ?>">
                <div class="adm-kartu-isi">
                    <span class="adm-kartu-ikon">
                        <img src="<?php echo $base; ?>assets/img/controller-<?php echo h($b['konsol']); ?>.svg" alt="" width="22" height="22">
                    </span>
                    <div class="adm-kartu-info">
                        <h2 class="adm-kartu-nama">
                            <?php echo htmlspecialchars($b['nama']); ?> – <?php echo strtoupper($b['konsol']); ?>
                            <?php if ($b['tag'] !== ''): ?><span class="adm-tag"><?php echo htmlspecialchars($b['tag']); ?></span><?php endif; ?>
                        </h2>
                        <p class="adm-kartu-status"><span class="adm-titik" aria-hidden="true"></span>Siap untuk digunakan<?php if ($b['berikut'] !== ''): ?> · booking <?php echo $b['berikut']; ?><?php endif; ?></p>
                    </div>
                    <div class="adm-kartu-kanan">
                        <span class="adm-kartu-stik"><?php echo htmlspecialchars($b['stik']); ?> x<?php echo $b['jumlah']; ?></span>
                        <span class="adm-kartu-tarif">Rp <?php echo $b['tarif'] / 1000; ?>k</span>
                    </div>
                </div>

                <!-- Mulai Sekarang: sesi langsung jalan dari jam sekarang (diproses admin/proses-mulai.php) -->
                <form class="adm-mulai" action="<?php echo $base; ?>admin/proses-mulai.php" method="post">
                    <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
                    <input type="hidden" name="bilik" value="<?php echo htmlspecialchars($b['kode']); ?>">
                    <input type="text" class="adm-input-nama" name="nama" maxlength="60" autocomplete="off"
                           placeholder="Nama pelanggan (opsional)" aria-label="Nama pelanggan (opsional)"<?php echo $b['maks'] < 1 ? ' disabled' : ''; ?>>
                    <div class="adm-mulai-baris">
                        <select class="adm-pilih-durasi" name="durasi" aria-label="Durasi"<?php echo $b['maks'] < 1 ? ' disabled' : ''; ?>>
                            <?php if ($b['maks'] < 1): ?>
                            <option value="">-</option>
                            <?php else: for ($d = 1; $d <= $b['maks']; $d++): ?>
                            <option value="<?php echo $d; ?>"><?php echo $d; ?> Jam</option>
                            <?php endfor; endif; ?>
                        </select>
                        <button type="submit" class="adm-btn-mulai"<?php echo $b['maks'] < 1 ? ' disabled' : ''; ?>>Mulai Sekarang</button>
                    </div>
                    <?php if ($b['maks'] < 1): ?>
                    <p class="adm-mulai-info">Belum bisa mulai sekarang (di luar jam buka atau ada booking di jam berikutnya).</p>
                    <?php endif; ?>
                </form>

                <a class="adm-btn-booking"
                   href="<?php echo $base; ?>booking.php?bilik=<?php echo urlencode($b['kode']); ?>&amp;konsol=<?php echo $b['konsol']; ?>&amp;tarif=<?php echo $b['tarif']; ?>">
                    BOOKING
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </article>
            <?php endforeach; ?>

            <p class="adm-kosong" id="adm-kosong"<?php echo $bilik_tersedia ? ' hidden' : ''; ?>>Tidak ada bilik tersedia untuk kategori ini.</p>
        </section>

<?php include __DIR__ . '/../includes/admin-nav.php'; ?>