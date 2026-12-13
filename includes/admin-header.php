<?php
// includes/admin-header.php
// Cara pakai di setiap halaman admin (sebelum include):
//   $page_title = "Bilik Tersedia";   // teks di tab browser
//   include __DIR__ . '/../includes/admin-header.php';
// Tutup halaman dengan includes/admin-nav.php (nav bawah + penutup HTML).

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
    <title>Neo Rental PS Admin<?php echo isset($page_title) ? ' | ' . htmlspecialchars($page_title) : ''; ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $base; ?>assets/css/style.css?v=<?php echo @filemtime($__root . '/assets/css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo $base; ?>assets/css/admin.css?v=<?php echo @filemtime($__root . '/assets/css/admin.css'); ?>">
</head>
<body class="adm<?php echo !empty($body_class) ? ' ' . htmlspecialchars($body_class) : ''; ?>">

    <header class="adm-topbar">
        <div class="adm-topbar-isi">
            <a class="adm-brand" href="<?php echo $base; ?>admin/index.php">
                <span class="adm-logo">
                    <img src="<?php echo $base; ?>assets/img/controller-ps4.svg" alt="" width="20" height="20">
                </span>
                <span>
                    <span class="adm-brand-nama">Neo Rental PS</span>
                    <span class="adm-brand-sub">ADMIN DASHBOARD</span>
                </span>
            </a>
            <div class="adm-topbar-aksi">
                <!-- <button type="button" class="adm-ikon-btn" aria-label="Notifikasi">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                    <span class="adm-notif-titik" aria-hidden="true"></span>
                </button> -->
            <a class="adm-avatar" href="logout.php" title="Keluar" aria-label="Keluar dari admin">
                <img src="<?php echo $base; ?>assets/img/orang.svg" alt="" width="18" height="18">
            </a>
            <span class="adm-admin-info">
                <span class="adm-admin-nama"><?php echo htmlspecialchars($_SESSION['admin_nama'] ?? 'Admin'); ?></span>
                <span class="adm-admin-peran">Superadmin</span>
            </span>
            </div>
        </div>
    </header>

    <main class="adm-konten">