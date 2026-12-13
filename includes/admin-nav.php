<?php
$nav_aktif = $nav_aktif ?? '';

$__menu = [
    'tersedia' => ['Tersedia', 'tersedia.php', '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>'],
    'home'     => ['Home',     'index.php',    '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>'],
    'bilik'    => ['Bilik',    'bilik.php',    '<path d="M3 21V7l9-4 9 4v14"/><path d="M9 21v-6h6v6"/><path d="M3 10h18"/>'],
    'game'     => ['Game',     'game.php',     '<rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 12h4M8 10v4M15 11h.01M18 13h.01"/>'],
    'dipesan'  => ['Dipesan',  'dipesan.php',  '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'],
    'dipakai'  => ['Dipakai',  'dipakai.php',  '<circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>'],
    'cari'     => ['Cari',     'cari.php',     '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>'],
    'rekap'    => ['Rekap',    'rekap.php',    '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-5 5"/>'],
];
?>
    </main>

    <nav class="adm-nav" aria-label="Menu admin">
        <div class="adm-nav-isi">
            <?php foreach ($__menu as $kode => [$label, $file, $ikon]): ?>
            <a href="<?php echo $base; ?>admin/<?php echo $file; ?>" class="adm-nav-item<?php echo $kode === $nav_aktif ? ' aktif' : ''; ?>"<?php echo $kode === $nav_aktif ? ' aria-current="page"' : ''; ?>>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $ikon; ?></svg>
                <span><?php echo $label; ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </nav>

    <script src="<?php echo $base; ?>assets/js/admin.js"></script>
</body>
</html>