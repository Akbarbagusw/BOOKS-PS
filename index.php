<?php
require_once __DIR__ . '/includes/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

$page_title    = "Daftar Bilik";
$page_subtitle = "Daftar Bilik";
$body_class    = "plg-home";   // tema tampilan baru (lihat bagian akhir style.css)
$tampil_label  = true;

$daftar = ambilBilik(db(), null);
$siap   = count(array_filter($daftar, fn($b) => !$b['dipakai_sekarang']));

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/hero.php';
?>

        <!-- ===== Kategori konsol ===== -->
        <section class="kategori" aria-labelledby="judul-kategori">
            <div class="kategori-atas">
                <h2 id="judul-kategori">Kategori Konsol</h2>
                <p class="siap"><span class="titik-siap" aria-hidden="true"></span><?php echo $siap; ?> Bilik Siap Pakai</p>
            </div>

            <nav class="filter-konsol" aria-label="Filter konsol">
                <a href="<?php echo $base; ?>index.php" class="aktif" aria-current="page">Semua PS</a>
                <a href="<?php echo $base; ?>ps4.php">PS 4</a>
                <a href="<?php echo $base; ?>ps5.php">PS 5</a>
                <a href="#katalog-game">Koleksi Game</a>
            </nav>
        </section>

        <!-- ===== Daftar bilik (dari database) ===== -->
        <section class="daftar-bilik" id="daftar-bilik" aria-label="Daftar bilik">
<?php foreach ($daftar as $b): ?>
<?php include __DIR__ . '/includes/kartu-bilik.php'; ?>
<?php endforeach; ?>
        </section>

<?php
$game_konsol_filter = null;
include __DIR__ . '/includes/katalog-game.php';
?>

<?php include __DIR__ . '/includes/footer.php'; ?>