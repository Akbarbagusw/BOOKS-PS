<?php
// admin/game.php - Manajemen Daftar Game (judul, konsol, info_pemain, deskripsi, gambar, urutan)
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

$page_title = "Kelola Game";
$nav_aktif  = "game";
$body_class = "adm-dipesan adm-game-halaman";
include __DIR__ . '/../includes/admin-header.php';

$daftar_game = ambilDaftarGame(null);

// Mode edit jika ada ?edit=<id>
$edit_id   = (int) ($_GET['edit'] ?? 0);
$game_edit = null;
if ($edit_id > 0) {
    foreach ($daftar_game as $g) {
        if ((int) $g['id'] === $edit_id) {
            $game_edit = $g;
            break;
        }
    }
}

$opsi_konsol = [
    'ps5' => 'PS 5',
    'ps4' => 'PS 4',
];

$pesan_info = [
    'tambah' => 'Game baru berhasil ditambahkan ke katalog.',
    'edit'   => 'Data game berhasil diperbarui.',
    'hapus'  => 'Game berhasil dihapus dari katalog.',
];
$pesan_error = [
    'csrf'     => 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.',
    'data'     => 'Periksa kembali isian judul, konsol, info pemain, deskripsi, dan urutan.',
    'ukuran'   => 'Ukuran file gambar maksimal 2 MB.',
    'format'   => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
    'upload'   => 'Gagal mengunggah gambar game ke server.',
    'tidakada' => 'Data game yang dipilih tidak ditemukan.',
    'server'   => 'Terjadi gangguan pada database. Pastikan database/game.sql sudah dijalankan.',
];

$info  = $pesan_info[$_GET['info'] ?? ''] ?? null;
$error = $pesan_error[$_GET['error'] ?? ''] ?? null;

$jumlah_semua = count($daftar_game);
?>

        <style>
            @media (max-width: 639px) {
                .adm-game-halaman .adm-nav-isi { justify-content: flex-start; overflow-x: auto; }
                .adm-game-halaman .adm-nav-item { flex: 0 0 4.2rem; }
            }
            .adm-game-halaman .adm-konten { max-width: 72rem; }
            .adm-game-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 1.25rem;
                align-items: start;
            }
            @media (min-width: 860px) {
                .adm-game-grid {
                    grid-template-columns: 24rem minmax(0, 1fr);
                }
            }
            .adm-game-panel {
                padding: 1.25rem;
                border-radius: 24px;
                background: #fff;
                border: 1px solid #f0f2fa;
                box-shadow: 0 6px 24px rgba(40, 56, 130, 0.07);
            }
            .adm-game-panel-judul {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 0.75rem;
                margin-bottom: 1rem;
            }
            .adm-game-panel-judul h2 {
                font-size: 1.05rem;
                font-weight: 800;
                color: var(--teks);
            }
            .adm-game-batal {
                font-size: 0.78rem;
                font-weight: 700;
                color: #c62828;
            }
            .adm-game-form { display: grid; gap: 0.85rem; }
            .adm-game-field label {
                display: block;
                margin-bottom: 0.35rem;
                font-size: 0.78rem;
                font-weight: 700;
                color: var(--teks);
            }
            .adm-game-input,
            .adm-game-select,
            .adm-game-textarea {
                width: 100%;
                padding: 0.75rem 0.9rem;
                border: 1px solid #dfe4f3;
                border-radius: 12px;
                background: #f8f9fd;
                font: inherit;
                font-size: 0.88rem;
                color: var(--teks);
            }
            .adm-game-textarea {
                min-height: 5.5rem;
                resize: vertical;
                line-height: 1.45;
            }
            .adm-game-select {
                padding-right: 2.2rem;
                background: #f8f9fd url("../assets/img/chevron-bawah.svg") no-repeat right 0.75rem center / 0.9rem;
                -webkit-appearance: none;
                appearance: none;
            }
            .adm-game-input:focus,
            .adm-game-select:focus,
            .adm-game-textarea:focus {
                outline: 2px solid var(--biru);
                outline-offset: 1px;
                background-color: #fff;
            }
            .adm-game-dua {
                display: grid;
                grid-template-columns: 1fr 6.5rem;
                gap: 0.7rem;
            }
            .adm-game-file {
                width: 100%;
                padding: 0.6rem;
                border: 1px dashed #cfd6ec;
                border-radius: 12px;
                background: #f8f9fd;
                font: inherit;
                font-size: 0.8rem;
                color: var(--teks-redup);
            }
            .adm-game-bantuan {
                margin-top: 0.3rem;
                font-size: 0.72rem;
                color: var(--teks-redup);
            }
            .adm-game-preview {
                display: flex;
                align-items: center;
                gap: 0.75rem;
                padding: 0.6rem;
                border-radius: 12px;
                background: #f3f6fe;
                border: 1px solid #dfe6fb;
            }
            .adm-game-preview img {
                width: 80px;
                height: 45px;
                object-fit: cover;
                border-radius: 8px;
                flex-shrink: 0;
            }
            .adm-game-hapus-cover {
                display: inline-flex;
                align-items: center;
                gap: 0.35rem;
                margin-top: 0.25rem;
                font-size: 0.74rem;
                font-weight: 600;
                color: #b42318;
            }
            .adm-game-submit {
                margin-top: 0.25rem;
                padding: 0.9rem;
                border: 0;
                border-radius: 12px;
                background: var(--biru);
                color: #fff;
                font: inherit;
                font-size: 0.85rem;
                font-weight: 800;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                box-shadow: 0 6px 16px rgba(58, 99, 224, 0.28);
            }
            .adm-game-submit:hover { background: var(--biru-gelap); }

            /* Tabel Daftar Game */
            .adm-game-tabel-wrap {
                overflow-x: auto;
                margin-top: 0.5rem;
            }
            .adm-game-tabel {
                width: 100%;
                border-collapse: collapse;
                font-size: 0.84rem;
            }
            .adm-game-tabel th {
                padding: 0.7rem 0.6rem;
                border-bottom: 1px solid #e6e9f5;
                text-align: left;
                font-size: 0.7rem;
                font-weight: 700;
                letter-spacing: 0.05em;
                text-transform: uppercase;
                color: #7c849d;
            }
            .adm-game-tabel td {
                padding: 0.75rem 0.6rem;
                border-bottom: 1px solid #f1f3fa;
                vertical-align: middle;
            }
            .adm-game-tabel tr:last-child td { border-bottom: 0; }
            .adm-game-thumb {
                width: 84px;
                height: 48px;
                border-radius: 8px;
                overflow: hidden;
                background: linear-gradient(135deg, #0f172a, #1d45bd);
                display: grid;
                place-items: center;
                color: #fff;
                font-size: 0.68rem;
                font-weight: 800;
                flex-shrink: 0;
            }
            .adm-game-thumb img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
            }
            .adm-game-judul-sel {
                font-weight: 700;
                color: var(--teks);
                line-height: 1.3;
            }
            .adm-game-sub-sel {
                margin-top: 0.15rem;
                font-size: 0.74rem;
                font-weight: 600;
                color: var(--teks-redup);
            }
            .adm-game-urutan {
                font-weight: 700;
                color: var(--teks-redup);
                text-align: center;
            }
            .adm-game-check {
                display: inline-flex;
                align-items: center;
                gap: 0.45rem;
                font-size: 0.8rem;
                font-weight: 700;
                color: var(--teks);
                cursor: pointer;
            }
            .adm-tag-spotlight {
                background: #fff1f2;
                border: 1px solid #fecdd3;
                color: #be123c;
            }
            .adm-game-aksi {
                display: flex;
                align-items: center;
                gap: 0.4rem;
            }
            .adm-btn-aksi {
                padding: 0.4rem 0.7rem;
                border-radius: 8px;
                border: 1px solid #dfe4f3;
                background: #fff;
                font: inherit;
                font-size: 0.75rem;
                font-weight: 700;
                color: var(--biru);
                cursor: pointer;
            }
            .adm-btn-aksi:hover { background: var(--biru-muda); }
            .adm-btn-aksi.hapus {
                border-color: #f6cfcf;
                background: #fff5f5;
                color: #c62828;
            }
            .adm-btn-aksi.hapus:hover { background: #fde8e8; }
        </style>

        <section class="adm-judul">
            <p class="adm-chip-live"><span class="adm-titik-live" aria-hidden="true"></span>KATALOG GAME RENTAL</p>
            <h1>Kelola Game</h1>
            <p class="adm-judul-teks">Kelola daftar game PS 4 &amp; PS 5 yang tampil di halaman pelanggan (<?php echo $jumlah_semua; ?> game terdaftar).</p>
        </section>

        <?php if ($info): ?><div class="adm-notif-ok" role="status"><?php echo h($info); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="kotak-error" role="alert" style="margin-bottom:1rem;"><?php echo h($error); ?></div><?php endif; ?>

        <div class="adm-game-grid">
            <!-- ===== Form Tambah / Edit Game ===== -->
            <section class="adm-game-panel" aria-labelledby="judul-form-game">
                <div class="adm-game-panel-judul">
                    <h2 id="judul-form-game"><?php echo $game_edit ? 'Edit Game' : 'Tambah Game Baru'; ?></h2>
                    <?php if ($game_edit): ?>
                    <a class="adm-game-batal" href="game.php">Batal Edit</a>
                    <?php endif; ?>
                </div>

                <form class="adm-game-form" action="proses-game.php" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
                    <input type="hidden" name="aksi" value="<?php echo $game_edit ? 'edit' : 'tambah'; ?>">
                    <?php if ($game_edit): ?>
                    <input type="hidden" name="id" value="<?php echo (int) $game_edit['id']; ?>">
                    <?php endif; ?>

                    <div class="adm-game-field">
                        <label for="game-judul">Judul Game</label>
                        <input type="text" id="game-judul" name="judul" class="adm-game-input"
                               required maxlength="120" placeholder="Contoh: EA SPORTS FC 26"
                               value="<?php echo h($game_edit['judul'] ?? ''); ?>">
                    </div>

                    <div class="adm-game-dua">
                        <div class="adm-game-field">
                            <label for="game-konsol">Konsol</label>
                            <select id="game-konsol" name="konsol" class="adm-game-select" required>
                                <?php $konsol_val = $game_edit['konsol'] ?? 'ps5'; ?>
                                <?php foreach ($opsi_konsol as $k => $lbl): ?>
                                <option value="<?php echo $k; ?>"<?php echo $konsol_val === $k ? ' selected' : ''; ?>><?php echo h($lbl); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="adm-game-field">
                            <label for="game-urutan">Urutan</label>
                            <input type="number" id="game-urutan" name="urutan" class="adm-game-input"
                                   min="0" max="999" value="<?php echo (int) ($game_edit['urutan'] ?? ($jumlah_semua + 1)); ?>">
                        </div>
                    </div>

                    <div class="adm-game-field">
                        <label for="game-pemain">Info Pemain &amp; Mode</label>
                        <input type="text" id="game-pemain" name="info_pemain" class="adm-game-input"
                               required maxlength="80" placeholder="2-4 players | Local competitive and co-op"
                               value="<?php echo h($game_edit['info_pemain'] ?? ''); ?>">
                    </div>

                    <div class="adm-game-field">
                        <label for="game-deskripsi">Deskripsi Singkat</label>
                        <textarea id="game-deskripsi" name="deskripsi" class="adm-game-textarea"
                                  required placeholder="Tulis deskripsi singkat game (2-3 baris)..."><?php echo h($game_edit['deskripsi'] ?? ''); ?></textarea>
                    </div>

                    <div class="adm-game-field">
                        <?php
                        $is_feat_checked = !empty($game_edit) && ($game_edit['is_featured'] === true || $game_edit['is_featured'] === 't' || $game_edit['is_featured'] === '1' || $game_edit['is_featured'] === 1);
                        ?>
                        <label class="adm-game-check">
                            <input type="checkbox" name="is_featured" value="1"<?php echo $is_feat_checked ? ' checked' : ''; ?>>
                            Jadikan Spotlight Utama (tampil besar di atas)
                        </label>
                    </div>

                    <div class="adm-game-field">
                        <label for="game-gambar">Gambar Thumbnail 16:9 (Opsional)</label>
                        <input type="file" id="game-gambar" name="gambar" class="adm-game-file"
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <p class="adm-game-bantuan">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB. Disimpan ke <code>assets/img/games/</code>.</p>
                    </div>

                    <div class="adm-game-field">
                        <label for="game-banner">Banner Hero Spotlight (Khusus Featured, Opsional)</label>
                        <input type="file" id="game-banner" name="gambar_banner" class="adm-game-file"
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <p class="adm-game-bantuan">Contoh: <code>fc26-hero.jpg</code>. Maksimal 2 MB.</p>
                    </div>

                    <?php if ($game_edit && !empty($game_edit['gambar'])):
                        $edit_img = basename($game_edit['gambar']);
                        $edit_img_ada = is_file(__DIR__ . '/../assets/img/games/' . $edit_img);
                    ?>
                    <div class="adm-game-preview">
                        <?php if ($edit_img_ada): ?>
                        <img src="<?php echo $base; ?>assets/img/games/<?php echo h($edit_img); ?>" alt="Banner saat ini">
                        <?php endif; ?>
                        <div>
                            <p style="font-size:0.74rem;font-weight:700;word-break:break-all;"><?php echo h($edit_img); ?></p>
                            <label class="adm-game-hapus-cover">
                                <input type="checkbox" name="hapus_gambar" value="1">
                                Kosongkan nama/file gambar
                            </label>
                        </div>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="adm-game-submit">
                        <?php echo $game_edit ? 'Simpan Perubahan' : 'Tambah Game'; ?>
                    </button>
                </form>
            </section>

            <!-- ===== Tabel Daftar Game ===== -->
            <section class="adm-game-panel" aria-labelledby="judul-daftar-game">
                <div class="adm-game-panel-judul">
                    <h2 id="judul-daftar-game">Daftar Game Terdaftar</h2>
                    <span class="adm-sync"><?php echo $jumlah_semua; ?> Total</span>
                </div>

                <?php if (!$daftar_game): ?>
                <p class="adm-kosong">Belum ada game di katalog. Tambahkan lewat form di samping atau jalankan <code>database/game.sql</code>.</p>
                <?php else: ?>
                <div class="adm-game-tabel-wrap">
                    <table class="adm-game-tabel">
                        <thead>
                            <tr>
                                <th>Banner</th>
                                <th>Game &amp; Info</th>
                                <th>Konsol</th>
                                <th style="text-align:center;">Urut</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftar_game as $g):
                                $img_file    = !empty($g['gambar']) ? basename($g['gambar']) : '';
                                $img_ada     = $img_file !== '' && is_file(__DIR__ . '/../assets/img/games/' . $img_file);
                                $tag_cls     = 'adm-tag-' . $g['konsol'];
                                $is_featured = ($g['is_featured'] === true || $g['is_featured'] === 't' || $g['is_featured'] === '1' || $g['is_featured'] === 1);
                            ?>
                            <tr>
                                <td>
                                    <div class="adm-game-thumb">
                                        <?php if ($img_ada): ?>
                                        <img src="<?php echo $base; ?>assets/img/games/<?php echo h($img_file); ?>" alt="<?php echo h($g['judul']); ?>">
                                        <?php else: ?>
                                        <span><?php echo h(strtoupper(mb_substr($g['judul'], 0, 3))); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="adm-game-judul-sel"><?php echo h($g['judul']); ?></div>
                                    <div class="adm-game-sub-sel"><?php echo h($g['info_pemain']); ?></div>
                                </td>
                                <td>
                                    <span class="adm-tag <?php echo h($tag_cls); ?>"><?php echo h($opsi_konsol[$g['konsol']] ?? $g['konsol']); ?></span>
                                    <?php if ($is_featured): ?>
                                    <span class="adm-tag adm-tag-spotlight">Spotlight</span>
                                    <?php endif; ?>
                                </td>
                                <td class="adm-game-urutan"><?php echo (int) $g['urutan']; ?></td>
                                <td>
                                    <div class="adm-game-aksi">
                                        <a class="adm-btn-aksi" href="game.php?edit=<?php echo (int) $g['id']; ?>">Edit</a>
                                        <form action="proses-game.php" method="post"
                                              onsubmit="return confirm(<?php echo h(json_encode('Hapus game ' . $g['judul'] . ' dari katalog?')); ?>);">
                                            <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?php echo (int) $g['id']; ?>">
                                            <button type="submit" class="adm-btn-aksi hapus">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </section>
        </div>

<?php include __DIR__ . '/../includes/admin-nav.php'; ?>
