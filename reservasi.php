<?php
require_once __DIR__ . '/includes/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

// Bilik yang dipilih harus ada di database; kalau tidak, kembali ke daftar bilik
$bilik = ambilBilik(db(), null, $_GET['bilik'] ?? '')[0] ?? null;
if (!$bilik) {
    header('Location: index.php');
    exit;
}
$tersedia = !$bilik['dipakai_sekarang'];

$page_title     = "Form Reservasi";
$tombol_kembali = "index.php";      // tombol panah kiri di header
include __DIR__ . '/includes/header.php';
?>

        <div class="reservasi" id="halaman-reservasi"
             data-bilik="<?php echo h($bilik['nama']); ?>"
             data-konsol="<?php echo h($bilik['konsol']); ?>"
             data-tarif="<?php echo (int) $bilik['tarif']; ?>">

            <!-- ===== Kartu utama bilik ===== -->
            <section class="kartu">
                <div class="reservasi-atas">
                    <span class="chip-konsol">
                        <img src="<?php echo $base; ?>assets/img/controller-<?php echo h($bilik['konsol']); ?>.svg" alt="" width="16" height="16">
                        <span id="label-konsol"><?php echo h(LABEL_KONSOL[$bilik['konsol']] ?? strtoupper($bilik['konsol'])); ?></span>
                    </span>
                    <span class="status<?php echo $tersedia ? '' : ' penuh'; ?>"><span class="titik" aria-hidden="true"></span><?php echo $tersedia ? 'Tersedia Sekarang' : 'Tidak Tersedia Sekarang'; ?></span>
                </div>

                <div class="foto-bilik">
                    <img id="gambar-konsol" src="<?php echo $base; ?>assets/img/controller-<?php echo h($bilik['konsol']); ?>.svg" alt="Controller <?php echo h($bilik['konsol']); ?>" width="96" height="96">
                    <p id="caption-konsol"><?php echo $bilik['konsol'] === 'ps5' ? 'DualSense Compatible' : 'DualShock 4 Compatible'; ?></p>
                </div>

                <div class="info-harga">
                    <div>
                        <p class="label-kecil">Nomor Bilik</p>
                        <p class="nomor-bilik" id="nomor-bilik"><?php echo h($bilik['nama']); ?></p>
                    </div>
                    <div class="kanan">
                        <p class="label-kecil">Tarif Sewa</p>
                        <p class="harga-biru"><span id="tarif-bilik"><?php echo h(formatRupiah((int) $bilik['tarif'])); ?></span> <span class="per-jam">/ jam</span></p>
                    </div>
                </div>
                <?php if ($bilik['jadwal']): ?>
                <p class="jadwal-terisi">Terisi hari ini: <?php echo h(teksJadwal($bilik['jadwal'])); ?></p>
                <?php endif; ?>
            </section>

            <!-- ===== Deskripsi ===== -->
            <section class="kartu">
                <h2 class="judul-kartu">
                    <span class="ikon-kotak"><img src="<?php echo $base; ?>assets/img/info.svg" alt="" width="18" height="18"></span>
                    Deskripsi Bilik
                </h2>
                <p class="isi-kartu"><?php echo h($bilik['description'] !== '' ? $bilik['description'] : 'Deskripsi bilik belum tersedia.'); ?></p>
            </section>

            <section class="kartu">
                <h2 class="judul-kartu">
                    <span class="ikon-kotak"><img src="<?php echo $base; ?>assets/img/controller-<?php echo h($bilik['konsol']); ?>.svg" alt="" width="18" height="18"></span>
                    Daftar Game
                </h2>
                <?php if (!empty($bilik['games'])): ?>
                <ul class="reservasi-games">
                    <?php foreach ($bilik['games'] as $judul_game): ?>
                    <li><?php echo h($judul_game); ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p class="isi-kartu">Belum ada game yang terdaftar untuk bilik ini.</p>
                <?php endif; ?>
            </section>

            <!-- ===== Kategori ===== -->
            <section class="kartu">
                <h2 class="judul-kartu">
                    <span class="ikon-kotak"><img src="<?php echo $base; ?>assets/img/kategori.svg" alt="" width="18" height="18"></span>
                    Kategori Bilik
                </h2>
                <div class="chip-daftar">
                    <span class="chip"><img src="<?php echo $base; ?>assets/img/bintang.svg" alt="" width="16" height="16">Reguler VIP Room</span>
                    <span class="chip"><img src="<?php echo $base; ?>assets/img/pengguna.svg" alt="" width="16" height="16">Kapasitas <?php echo (int) $bilik['capacity']; ?> Orang</span>
                    <span class="chip"><img src="<?php echo $base; ?>assets/img/controller-<?php echo h($bilik['konsol']); ?>.svg" alt="" width="16" height="16"><span id="stik-konsol"><?php echo h((NAMA_STIK[$bilik['konsol']] ?? '') . ' Wireless'); ?></span></span>
                </div>
            </section>

        </div>

        <!-- ===== Bar bawah: total + tombol lanjut ===== -->
        <div class="bar-bawah">
            <div class="bar-bawah-isi">
                <div>
                    <p class="label-kecil">Total per jam</p>
                    <p class="harga-biru" id="tarif-total"><?php echo h(formatRupiah((int) $bilik['tarif'])); ?></p>
                </div>
                <a class="btn-lanjut" id="btn-lanjut" href="<?php echo $base; ?>booking.php">
                    Lanjut Booking
                    <img src="<?php echo $base; ?>assets/img/panah-kanan.svg" alt="" width="18" height="18">
                </a>
            </div>
        </div>

<?php include __DIR__ . '/includes/footer.php'; ?>