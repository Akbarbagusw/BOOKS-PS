<?php
// admin/kelola.php - kelola satu sesi yang sedang berjalan: tambah waktu / hentikan sesi
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

$kode = trim($_GET['kode'] ?? '');
$pdo  = db();

$st = $pdo->prepare(
    "SELECT bk.id, bk.booking_code AS kode, bk.rooms_id AS bilik_id,
            c.nama AS pelanggan, bk.start_time AS jam_mulai, bk.end_time AS jam_selesai,
            bk.duration AS durasi, bk.total_price AS total,
            r.room_name AS bilik, r.ps_type AS konsol, r.price_per_hours AS tarif
     FROM bookings bk
     JOIN rooms r ON r.id = bk.rooms_id
     JOIN customers c ON c.id = bk.customer_id
     WHERE bk.booking_code = :kode AND bk.booking_date = :tgl AND bk.status = 'booked'"
);
$st->execute([':kode' => $kode, ':tgl' => date('Y-m-d')]);
$s = $st->fetch();

$jamNow = (int) date('G');
// hanya sesi yang SEDANG berjalan yang bisa dikelola
if (!$s || (int) $s['jam_mulai'] > $jamNow || (int) $s['jam_selesai'] <= $jamNow) {
    header('Location: dipakai.php?error=tidakada');
    exit;
}
$mulai   = (int) $s['jam_mulai'];
$selesai = (int) $s['jam_selesai'];
$durasi  = (int) $s['durasi'];
$tarif   = (int) $s['tarif'];

// Maksimal jam yang bisa ditambah: sampai jam tutup, sebelum booking berikutnya, dan total durasi maks 14 jam
$batas = JAM_TUTUP;
$st = $pdo->prepare(
    "SELECT MIN(start_time) FROM bookings
     WHERE rooms_id = :id AND booking_date = :tgl AND status = 'booked' AND id <> :rid AND start_time >= :selesai"
);
$st->execute([':id' => $s['bilik_id'], ':tgl' => date('Y-m-d'), ':rid' => $s['id'], ':selesai' => $selesai]);
$berikut = $st->fetchColumn();
if ($berikut !== null && $berikut !== false) $batas = min($batas, (int) $berikut);
$maks_tambah = max(0, min($batas - $selesai, 14 - $durasi, 4));   // tombol pilihan dibatasi 4 jam sekali tambah

$sisa_menit = max(0, $selesai * 60 - menitSekarang());
$sisa_teks  = $sisa_menit >= 60 ? floor($sisa_menit / 60) . 'j ' . ($sisa_menit % 60) . 'm' : $sisa_menit . 'm';

// Perkiraan biaya kalau dihentikan sekarang (dibulatkan ke atas per jam, minimal 1 jam)
$pakai_jam   = max(1, min($durasi, ceil((menitSekarang() - $mulai * 60) / 60)));
$biaya_henti = $pakai_jam * $tarif;

$pesan_error = [
    'csrf'    => 'Sesi form sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
    'jam'     => 'Jumlah jam tidak valid.',
    'tutup'   => 'Waktu tidak bisa ditambah melewati jam tutup.',
    'bentrok' => 'Waktu tidak bisa ditambah: bilik ini sudah dibooking pada jam berikutnya.',
    'maks'    => 'Total durasi satu sesi maksimal 14 jam.',
    'server'  => 'Terjadi gangguan. Coba lagi sebentar lagi.',
];
$error = $pesan_error[$_GET['error'] ?? ''] ?? null;

$page_title = "Kelola " . namaPendek($s['bilik']);
$nav_aktif  = "dipakai";
$body_class = "adm-dipakai adm-kelola";
include __DIR__ . '/../includes/admin-header.php';   // ini juga mengisi variabel $base
?>

        <!-- Tampilan baru halaman Kelola Sesi. CSS disematkan di sini supaya cukup mengganti 1 file ini. -->
        <style>
            body.adm-kelola { background: #f7f8fc; }
            body.adm-kelola .adm-konten { max-width: 29rem; padding-top: 1.6rem; }

            /* ---------- Judul ---------- */
            body.adm-kelola .adm-judul { margin-bottom: 1.3rem; }
            body.adm-kelola .adm-chip-live {
                background: #fff; border: 1px solid #e4e8f5; color: var(--teks);
                font-size: 0.68rem; font-weight: 700; letter-spacing: 0.06em; box-shadow: none;
            }
            body.adm-kelola .adm-titik-live { background: var(--teks); }
            body.adm-kelola .adm-judul h1 { font-size: 2rem; letter-spacing: -0.04em; color: var(--teks); }
            body.adm-kelola .adm-judul-teks { margin-top: 0.35rem; max-width: none; font-size: 0.78rem; color: #7b829a; }
            body.adm-kelola .adm-judul-teks strong { color: var(--teks); font-weight: 700; }
            body.adm-kelola .adm-kode {
                display: inline-block; padding: 0.1rem 0.4rem; border: 1px solid #e4e8f5; border-radius: 6px;
                background: #f3f5fb; color: #4a5270;
                font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 0.68rem;
            }

            /* ---------- Kartu umum ---------- */
            body.adm-kelola .adm-kartu {
                margin-bottom: 1rem; padding: 1.4rem; border-radius: 20px;
                background: #fff; border: 1px solid #eceff8; box-shadow: 0 1px 3px rgba(40, 56, 130, 0.05);
            }
            body.adm-kelola .adm-kartu:hover { transform: none; box-shadow: 0 1px 3px rgba(40, 56, 130, 0.05); }

            /* ---------- Info sesi (sisa waktu + rincian) ---------- */
            body.adm-kelola .adm-kelola-info { padding: 0; overflow: hidden; }
            body.adm-kelola .adm-kelola-sisa {
                display: flex; flex-direction: column; align-items: center; gap: 0.3rem;
                padding: 1.3rem 1rem 1.4rem; border: 0; border-bottom: 1px solid #eceff8; border-radius: 0;
                background: #f8f9fc; color: var(--teks);
            }
            body.adm-kelola .adm-label-kecil {
                font-size: 0.66rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: var(--teks);
            }
            body.adm-kelola .adm-kelola-sisa strong { font-size: 3rem; font-weight: 800; line-height: 1.1; letter-spacing: -0.05em; }
            body.adm-kelola .adm-kelola-sisa.mendesak { background: #f8f9fc; border-color: #eceff8; color: var(--teks); }
            body.adm-kelola .adm-kelola-rincian {
                display: grid; grid-template-columns: 1fr 1fr; gap: 1.1rem 1.5rem; margin: 0; padding: 1.3rem 1.4rem 1.4rem;
            }
            body.adm-kelola .adm-kelola-rincian dt { font-size: 0.68rem; color: #8a91a8; }
            body.adm-kelola .adm-kelola-rincian dd { margin: 0.25rem 0 0; font-size: 0.92rem; font-weight: 700; color: var(--teks); }

            /* ---------- Kartu aksi (tambah waktu / hentikan sesi) ---------- */
            body.adm-kelola .adm-kelola-aksi h2 { margin: 0 0 0.9rem; font-size: 1rem; font-weight: 700; letter-spacing: -0.01em; }
            body.adm-kelola .adm-kelola-aksi .adm-mulai-info {
                margin: -0.4rem 0 1rem; font-size: 0.78rem; line-height: 1.55; color: #6b7390;
            }
            body.adm-kelola .adm-kelola-aksi .adm-mulai-info strong { color: var(--teks); font-weight: 700; }
            body.adm-kelola .adm-kelola-form { display: grid; gap: 0.75rem; margin-top: 0; }
            body.adm-kelola .adm-pilih-durasi {
                width: 100%; padding: 0.8rem 2.2rem 0.8rem 0.9rem; border: 1px solid #d9deee; border-radius: 12px;
                background: #f8f9fc url("<?php echo $base; ?>assets/img/chevron-bawah.svg") no-repeat right 0.8rem center / 0.9rem;
                -webkit-appearance: none; appearance: none;
                font: inherit; font-size: 0.85rem; font-weight: 500; color: var(--teks);
            }
            body.adm-kelola .adm-pilih-durasi:focus { outline: 2px solid var(--biru); outline-offset: 1px; }
            body.adm-kelola .adm-btn-booking,
            body.adm-kelola .adm-btn-henti {
                display: block; width: 100%; margin: 0; padding: 0.85rem; border: 0; border-radius: 10px;
                font: inherit; font-size: 0.74rem; font-weight: 700; letter-spacing: 0.08em; text-align: center; color: #fff; cursor: pointer;
                transition: background-color 0.15s, transform 0.1s;
            }
            body.adm-kelola .adm-btn-booking { background: var(--biru); box-shadow: 0 4px 10px rgba(58, 99, 224, 0.28); }
            body.adm-kelola .adm-btn-booking:hover { background: var(--biru-gelap); }
            body.adm-kelola .adm-btn-henti { background: #d04343; box-shadow: 0 4px 10px rgba(208, 67, 67, 0.25); }
            body.adm-kelola .adm-btn-henti:hover { background: #b83636; }
            body.adm-kelola .adm-btn-booking:active,
            body.adm-kelola .adm-btn-henti:active { transform: translateY(1px); }

            /* ---------- Tombol kembali ---------- */
            body.adm-kelola .adm-kelola-kembali {
                display: block; width: fit-content; margin: 1.3rem auto 0; padding: 0.6rem 1.2rem;
                border: 1px solid #dfe3f0; border-radius: 10px; background: #fff;
                font-size: 0.8rem; font-weight: 600; color: var(--teks); text-align: center;
                transition: background-color 0.15s;
            }
            body.adm-kelola .adm-kelola-kembali:hover { background: #f3f5fb; }
        </style>

        <section class="adm-judul">
            <p class="adm-chip-live"><span class="adm-titik-live" aria-hidden="true"></span>KELOLA SESI</p>
            <h1><?php echo h(namaPendek($s['bilik'])); ?> – <?php echo strtoupper(h($s['konsol'])); ?></h1>
            <p class="adm-judul-teks">Pelanggan: <strong><?php echo h($s['pelanggan']); ?></strong> · Kode <code class="adm-kode"><?php echo h($s['kode']); ?></code></p>
        </section>

        <?php if ($error): ?><div class="kotak-error" role="alert"><?php echo h($error); ?></div><?php endif; ?>

        <!-- ===== Info sesi ===== -->
        <section class="adm-kartu adm-kelola-info" aria-label="Info sesi">
            <div class="adm-kelola-sisa<?php echo $sisa_menit <= 10 ? ' mendesak' : ''; ?>">
                <span class="adm-label-kecil">Sisa waktu</span>
                <strong id="sisa-waktu" data-selesai="<?php echo $selesai * 60; ?>"><?php echo $sisa_teks; ?></strong>
            </div>
            <dl class="adm-kelola-rincian">
                <div><dt>Jam sesi</dt><dd><?php echo kodeJam($mulai); ?> – <?php echo kodeJam($selesai); ?></dd></div>
                <div><dt>Durasi</dt><dd><?php echo $durasi; ?> jam</dd></div>
                <div><dt>Tarif</dt><dd><?php echo formatRupiah($tarif); ?>/jam</dd></div>
                <div><dt>Total sekarang</dt><dd><?php echo formatRupiah((int) $s['total']); ?></dd></div>
            </dl>
        </section>

        <!-- ===== Tambah waktu ===== -->
        <section class="adm-kartu adm-kelola-aksi" aria-label="Tambah waktu">
            <h2>Tambah Waktu</h2>
            <?php if ($maks_tambah < 1): ?>
            <p class="adm-mulai-info" style="margin-top:0;margin-bottom:0;">Waktu tidak bisa ditambah (sudah jam tutup atau ada booking di jam berikutnya).</p>
            <?php else: ?>
            <form action="proses-kelola.php" method="post" class="adm-kelola-form">
                <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
                <input type="hidden" name="kode" value="<?php echo h($s['kode']); ?>">
                <input type="hidden" name="aksi" value="tambah">
                <select class="adm-pilih-durasi" name="jam" aria-label="Tambah berapa jam">
                    <?php for ($j = 1; $j <= $maks_tambah; $j++): ?>
                    <option value="<?php echo $j; ?>">+ <?php echo $j; ?> Jam (<?php echo formatRupiah($j * $tarif); ?>)</option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="adm-btn-booking">TAMBAH WAKTU</button>
            </form>
            <?php endif; ?>
        </section>

        <!-- ===== Hentikan sesi ===== -->
        <section class="adm-kartu adm-kelola-aksi" aria-label="Hentikan sesi">
            <h2>Hentikan Sesi</h2>
            <p class="adm-mulai-info">Sesi berhenti sekarang dan bilik langsung tersedia lagi. Tagihan dihitung <?php echo $pakai_jam; ?> jam = <strong><?php echo formatRupiah($biaya_henti); ?></strong> (dibulatkan ke atas per jam).</p>
            <form action="proses-kelola.php" method="post" class="adm-kelola-form"
                  onsubmit="return confirm('Hentikan sesi <?php echo h(namaPendek($s['bilik'])); ?> sekarang?');">
                <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
                <input type="hidden" name="kode" value="<?php echo h($s['kode']); ?>">
                <input type="hidden" name="aksi" value="hentikan">
                <button type="submit" class="adm-btn-henti">HENTIKAN SESI</button>
            </form>
        </section>

        <a class="adm-kelola-kembali" href="dipakai.php">Kembali ke Bilik Terpakai</a>

        <script>
        // hitung mundur sisa waktu tiap detik (tampilan saja; waktu asli tetap dari server)
        (function () {
            var el = document.getElementById('sisa-waktu');
            if (!el) return;
            var akhir = parseInt(el.dataset.selesai, 10);
            function tick() {
                var n = new Date(), now = n.getHours() * 60 + n.getMinutes() + n.getSeconds() / 60;
                var m = Math.max(0, Math.ceil(akhir - now));
                el.textContent = m >= 60 ? Math.floor(m / 60) + 'j ' + (m % 60) + 'm' : m + 'm';
            }
            tick(); setInterval(tick, 1000);
        })();
        </script>

<?php include __DIR__ . '/../includes/admin-nav.php'; ?>