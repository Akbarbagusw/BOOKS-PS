<?php
// includes/header.php
// Cara pakai di setiap halaman (sebelum memanggil file ini):
//   $page_title    = "Daftar Bilik";   // teks di tab browser
//   $page_subtitle = "Daftar Bilik";   // teks kecil di bawah nama brand (boleh dikosongkan)
//   $tombol_kembali = "index.php";     // (opsional) kalau diisi, header berubah jadi mode kembali
//   $body_class = "plg-home";          // (opsional) tema tampilan khusus halaman (lihat bagian akhir style.css)
//   include __DIR__ . '/includes/header.php';

// $base = awalan path ke root proyek, supaya link CSS/JS/gambar tetap benar
// walau halaman berada di subfolder (contoh: halaman di folder "bilik/" -> "../")
$__root = dirname(__DIR__);
$__dir  = dirname($_SERVER['SCRIPT_FILENAME']);
$__rel  = ltrim(str_replace('\\', '/', substr($__dir, strlen($__root))), '/');
$base   = $__rel === '' ? '' : str_repeat('../', substr_count($__rel, '/') + 1);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Neo Rental PS<?php echo isset($page_title) ? ' | ' . htmlspecialchars($page_title) : ''; ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $base; ?>assets/css/style.css?v=<?php echo @filemtime($__root . '/assets/css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo $base; ?>assets/css/game.css?v=<?php echo @filemtime($__root . '/assets/css/game.css'); ?>">
</head>
<body<?php echo !empty($body_class) ? ' class="' . htmlspecialchars($body_class) . '"' : ''; ?>>

<?php if (!empty($tombol_kembali)): ?>
    <!-- Mode halaman dalam: tombol kembali + judul di tengah.
         Aktifkan dengan mengisi $tombol_kembali = "index.php"; sebelum include header -->
    <header class="topbar">
        <div class="topbar-isi topbar-form">
            <a class="btn-kembali" href="<?php echo $base . $tombol_kembali; ?>" aria-label="Kembali">
                <img src="<?php echo $base; ?>assets/img/panah-kiri.svg" alt="" width="22" height="22">
            </a>
            <h1 class="judul-form"><?php echo htmlspecialchars($page_title); ?></h1>
            <span class="penyeimbang" aria-hidden="true"></span>
        </div>
    </header>
<?php else: ?>
    <!-- Mode beranda: nama brand + lonceng -->
    <header class="topbar">
        <div class="topbar-isi">
            <div class="brand-grup">
                <a class="brand" href="<?php echo $base; ?>index.php">Neo Rental PS</a>
                <?php if (!empty($page_subtitle)): ?>
                    <p class="subjudul"><?php echo htmlspecialchars($page_subtitle); ?></p>
                <?php endif; ?>
            </div>
            <!-- <button type="button" class="btn-notif" aria-label="Notifikasi">
                <img src="<?php echo $base; ?>assets/img/lonceng.svg" alt="" width="22" height="22">
            </button> -->
        </div>
    </header>
<?php endif; ?>

    <main class="konten">