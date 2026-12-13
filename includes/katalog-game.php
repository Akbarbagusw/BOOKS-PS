<?php
// includes/katalog-game.php - Katalog Game PS5 (Spotlight FC 26) & PS4 (Spotlight FC 25 Shattered Frame)
// Opsional: $game_konsol_filter ('ps4' | 'ps5' | null), $base (dari header.php)

$__filter_konsol = $game_konsol_filter ?? null;
$__daftar_game   = ambilDaftarGame($__filter_konsol);

$__spotlight = [];
$__lainnya   = [];
foreach ($__daftar_game as $g) {
    $featured = ($g['is_featured'] === true || $g['is_featured'] === 't' || $g['is_featured'] === '1' || $g['is_featured'] === 1);
    if ($featured) {
        $__spotlight[] = $g;
    } else {
        $__lainnya[] = $g;
    }
}

$__tema_fallback = ['fb-biru', 'fb-indigo', 'fb-navy', 'fb-cyan', 'fb-slate'];
?>
        <!-- ===== Koleksi Game Tersedia ===== -->
        <section class="katalog-game" id="katalog-game" aria-labelledby="judul-katalog-game">
            <div class="katalog-game-atas">
                <div class="katalog-game-heading">
                    <h2 class="katalog-game-judul" id="judul-katalog-game">Koleksi Game Tersedia</h2>
                    <p class="katalog-game-sub">
                        <?php if ($__filter_konsol === 'ps4'): ?>
                            <?php echo count($__daftar_game); ?> game PS 4 siap dimainkan di bilik
                        <?php elseif ($__filter_konsol === 'ps5'): ?>
                            <?php echo count($__daftar_game); ?> game PS 5 siap dimainkan di bilik
                        <?php else: ?>
                            Pilihan game multiplayer &amp; favorit PS 4 &amp; PS 5 di Neo Rental PS
                        <?php endif; ?>
                    </p>
                </div>

                <?php if ($__filter_konsol === null): ?>
                <div class="game-filter" role="tablist" aria-label="Filter game berdasarkan konsol">
                    <button type="button" class="aktif" data-filter="semua" role="tab" aria-selected="true">Semua Game</button>
                    <button type="button" data-filter="ps4" role="tab" aria-selected="false">PS 4</button>
                    <button type="button" data-filter="ps5" role="tab" aria-selected="false">PS 5</button>
                </div>
                <?php endif; ?>
            </div>

            <!-- ===== Bagian 1: Kartu Spotlight Eksklusif ===== -->
            <?php if ($__spotlight): ?>
            <div class="game-spotlight-wrap" id="game-spotlight-wrap">
                <?php foreach ($__spotlight as $sp):
                    $sp_konsol    = $sp['konsol'] === 'ps4' ? 'ps4' : 'ps5';
                    $sp_badge     = $sp_konsol === 'ps4' ? 'PS 4' : 'PS 5';
                    $sp_hero_file = !empty($sp['gambar_banner']) ? basename($sp['gambar_banner']) : '';
                    $sp_hero_ada  = $sp_hero_file !== '' && is_file(__DIR__ . '/../assets/img/games/' . $sp_hero_file);
                    $sp_img_file  = !empty($sp['gambar']) ? basename($sp['gambar']) : '';
                    $sp_img_ada   = $sp_img_file !== '' && is_file(__DIR__ . '/../assets/img/games/' . $sp_img_file);
                ?>

                <?php if ($sp_konsol === 'ps4'):
                    // Spotlight khusus PS4: Split 2 kolom + shattered frame + intro & 3 bullet list
                    $bagian_teks = array_values(array_filter(array_map('trim', explode('||', $sp['deskripsi']))));
                    $intro_teks  = $bagian_teks[0] ?? '';
                    $poin_fitur  = array_slice($bagian_teks, 1);
                    // Utamakan fc25-hero.jpg, fallback ke fc25.jpg bila banner tidak ada
                    $sp4_src = $sp_hero_ada ? $sp_hero_file : ($sp_img_ada ? $sp_img_file : '');
                ?>
                <article class="game-spotlight game-spotlight-ps4" data-konsol="ps4">
                    <div class="game-sp4-visual">
                        <?php if ($sp4_src !== ''): ?>
                        <img src="<?php echo $base; ?>assets/img/games/<?php echo h($sp4_src); ?>"
                             alt="<?php echo h($sp['judul']); ?>" loading="lazy">
                        <?php else: ?>
                        <div class="game-sp4-fallback" aria-hidden="true">
                            <svg class="game-sp4-svg" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="60" cy="60" r="46" stroke="currentColor" stroke-opacity="0.2" stroke-width="1.5" stroke-dasharray="5 5"/>
                                <path d="M36 44C28 44 23 50 21 59L17 78C15 86 21 91 27 89C31 87 35 82 38 78C40 75 43 74 47 74H73C77 74 80 75 82 78C85 82 89 87 93 89C99 91 105 86 103 78L99 59C97 50 92 44 84 44C78 44 74 47 68 47H52C46 47 42 44 36 44Z" fill="currentColor" fill-opacity="0.16" stroke="currentColor" stroke-opacity="0.6" stroke-width="2.2"/>
                                <path d="M34 55V65M29 60H39" stroke="currentColor" stroke-opacity="0.8" stroke-width="2.5" stroke-linecap="round"/>
                                <circle cx="84" cy="56" r="2.2" fill="currentColor" fill-opacity="0.85"/>
                                <circle cx="89" cy="61" r="2.2" fill="currentColor" fill-opacity="0.85"/>
                                <circle cx="84" cy="66" r="2.2" fill="currentColor" fill-opacity="0.85"/>
                                <circle cx="79" cy="61" r="2.2" fill="currentColor" fill-opacity="0.85"/>
                            </svg>
                            <span class="game-fb-tag">PlayStation 4 Spotlight</span>
                            <span class="game-sp4-fb-judul"><?php echo h($sp['judul']); ?></span>
                        </div>
                        <?php endif; ?>
                        <span class="game-badge"><?php echo h($sp_badge); ?></span>
                    </div>

                    <div class="game-sp4-konten">
                        <h3 class="game-sp4-judul"><?php echo h($sp['judul']); ?></h3>
                        <p class="game-pemain"><?php echo h($sp['info_pemain']); ?></p>
                        <?php if ($intro_teks !== ''): ?>
                        <p class="game-deskripsi"><?php echo h($intro_teks); ?></p>
                        <?php endif; ?>
                        <?php if ($poin_fitur): ?>
                        <ul class="game-sp4-list">
                            <?php foreach ($poin_fitur as $poin): ?>
                            <li><?php echo h($poin); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>

                        <?php
                        $sp4_sub1_ada = is_file(__DIR__ . '/../assets/img/games/fc25-sub-1.jpg');
                        $sp4_sub2_ada = is_file(__DIR__ . '/../assets/img/games/fc25-sub-2.jpg');
                        if ($sp4_sub1_ada || $sp4_sub2_ada):
                        ?>
                        <div class="game-sp4-extras">
                            <?php if ($sp4_sub1_ada): ?>
                            <figure class="game-sp4-extra-card">
                                <div class="game-sp4-extra-img">
                                    <img src="<?php echo $base; ?>assets/img/games/fc25-sub-1.jpg" alt="<?php echo h($sp['judul']); ?> preview 1" loading="lazy">
                                </div>
                            </figure>
                            <?php endif; ?>

                            <?php if ($sp4_sub2_ada): ?>
                            <figure class="game-sp4-extra-card">
                                <div class="game-sp4-extra-img">
                                    <img src="<?php echo $base; ?>assets/img/games/fc25-sub-2.jpg" alt="<?php echo h($sp['judul']); ?> preview 2" loading="lazy">
                                </div>
                            </figure>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </article>

                <?php else: // Spotlight PS5 (EA SPORTS FC 26) tetap utuh ?>
                <article class="game-spotlight" data-konsol="ps5">
                    <div class="game-spotlight-banner">
                        <?php if ($sp_hero_ada): ?>
                        <img src="<?php echo $base; ?>assets/img/games/<?php echo h($sp_hero_file); ?>"
                             alt="Banner <?php echo h($sp['judul']); ?>" loading="lazy">
                        <?php else: ?>
                        <div class="game-spotlight-hero-fallback" aria-hidden="true">
                            <span class="game-spotlight-hero-label">PLAYSTATION 5 SPOTLIGHT</span>
                        </div>
                        <?php endif; ?>
                        <span class="game-badge"><?php echo h($sp_badge); ?></span>
                    </div>

                    <div class="game-spotlight-konten">
                        <div class="game-spotlight-thumb">
                            <?php if ($sp_img_ada): ?>
                            <img src="<?php echo $base; ?>assets/img/games/<?php echo h($sp_img_file); ?>"
                                 alt="<?php echo h($sp['judul']); ?>" loading="lazy">
                            <?php else: ?>
                            <div class="game-banner-fallback fb-navy" aria-hidden="true">
                                <span class="game-fb-tag">Featured Game</span>
                                <span class="game-fb-judul"><?php echo h($sp['judul']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="game-spotlight-teks">
                            <h3 class="game-spotlight-judul"><?php echo h($sp['judul']); ?></h3>
                            <p class="game-pemain"><?php echo h($sp['info_pemain']); ?></p>
                            <p class="game-deskripsi"><?php echo h($sp['deskripsi']); ?></p>
                        </div>
                    </div>
                </article>
                <?php endif; ?>

                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- ===== Bagian 2: Grid Game Lainnya (PS5 & PS4) ===== -->
            <?php if ($__lainnya): ?>
            <div class="game-grid" id="game-grid">
                <?php foreach ($__lainnya as $idx => $g):
                    $img_file  = !empty($g['gambar']) ? basename($g['gambar']) : '';
                    $img_ada   = $img_file !== '' && is_file(__DIR__ . '/../assets/img/games/' . $img_file);
                    $badge_txt = $g['konsol'] === 'ps4' ? 'PS 4' : 'PS 5';
                    $fb_kelas  = $__tema_fallback[$idx % count($__tema_fallback)];
                ?>
                <article class="game-card" data-konsol="<?php echo h($g['konsol']); ?>">
                    <div class="game-banner">
                        <?php if ($img_ada): ?>
                        <img src="<?php echo $base; ?>assets/img/games/<?php echo h($img_file); ?>"
                             alt="<?php echo h($g['judul']); ?>" loading="lazy">
                        <?php else: ?>
                        <div class="game-banner-fallback <?php echo h($fb_kelas); ?>" aria-hidden="true">
                            <span class="game-fb-tag"><?php echo $g['konsol'] === 'ps4' ? 'PlayStation 4' : 'PlayStation 5'; ?></span>
                            <span class="game-fb-judul"><?php echo h($g['judul']); ?></span>
                        </div>
                        <?php endif; ?>
                        <span class="game-badge"><?php echo h($badge_txt); ?></span>
                    </div>

                    <div class="game-body">
                        <h3 class="game-judul"><?php echo h($g['judul']); ?></h3>
                        <p class="game-pemain"><?php echo h($g['info_pemain']); ?></p>
                        <p class="game-deskripsi"><?php echo h($g['deskripsi']); ?></p>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- ===== Empty State (cadangan jika kategori kosong) ===== -->
            <div class="game-empty" id="game-kosong"<?php echo $__daftar_game ? ' hidden' : ''; ?>>
                <span class="game-empty-ikon" aria-hidden="true">
                    <img src="<?php echo $base; ?>assets/img/controller-ps4.svg" alt="" width="40" height="40">
                </span>
                <h3 class="game-empty-judul" id="game-empty-judul">Belum Ada Game Tersedia</h3>
                <p class="game-empty-teks" id="game-empty-teks">
                    Belum ada game yang terdaftar untuk kategori ini.
                </p>
            </div>
        </section>
