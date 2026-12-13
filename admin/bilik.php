<?php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

$page_title = 'Kelola Bilik';
$nav_aktif = 'bilik';
$body_class = 'adm-kelola-bilik';
$bilikList = ambilBilik(db(), null, null, true);
$statusLabel = ['available' => 'Tersedia', 'inactive' => 'Nonaktif'];
$info = ($_GET['info'] ?? '') === 'tersimpan' ? 'Data bilik berhasil disimpan.' : null;
include __DIR__ . '/../includes/admin-header.php';
?>

        <section class="adm-judul">
            <p class="adm-chip-live"><span class="adm-titik-live" aria-hidden="true"></span>MANAJEMEN BILIK</p>
            <h1>Kelola Bilik</h1>
            <p class="adm-judul-teks">Atur detail, tarif, kapasitas, dan status operasional bilik.</p>
        </section>

        <div class="adm-room-actions">
            <p class="adm-room-count"><?php echo count($bilikList); ?> bilik terdaftar</p>
            <a class="adm-room-add" href="edit-bilik.php">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Tambah Bilik
            </a>
        </div>
        <?php if ($info): ?><div class="adm-notif-ok" role="status"><?php echo h($info); ?></div><?php endif; ?>

        <section class="adm-daftar adm-room-list" aria-label="Daftar bilik">
            <?php foreach ($bilikList as $b): ?>
            <article class="adm-kartu adm-room-card">
                <div class="adm-kartu-isi">
                    <span class="adm-kartu-ikon">
                        <img src="<?php echo $base; ?>assets/img/controller-<?php echo h($b['konsol']); ?>.svg" alt="" width="24" height="24">
                    </span>
                    <div class="adm-kartu-info">
                        <h2 class="adm-kartu-nama">
                            <?php echo h($b['nama']); ?>
                            <span class="adm-tag adm-tag-<?php echo h($b['konsol']); ?>"><?php echo h(LABEL_KONSOL[$b['konsol']] ?? strtoupper($b['konsol'])); ?></span>
                        </h2>
                        <p class="adm-room-meta">
                            <span class="adm-room-status status-<?php echo h($b['status']); ?>"><?php echo h($statusLabel[$b['status']] ?? $b['status']); ?></span>
                            <span>Kapasitas <?php echo (int) $b['capacity']; ?> orang</span>
                        </p>
                    </div>
                    <div class="adm-kartu-kanan">
                        <span class="adm-kartu-tarif"><?php echo h(formatRupiah((int) $b['tarif'])); ?>/jam</span>
                    </div>
                </div>
                <div class="adm-room-card-bottom">
                    <p class="adm-room-description"><?php echo h($b['description'] ?: 'Belum ada deskripsi bilik.'); ?></p>
                    <a class="adm-gigi" href="edit-bilik.php?id=<?php echo (int) $b['id']; ?>" aria-label="Edit <?php echo h($b['nama']); ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg>
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
            <?php if (!$bilikList): ?><p class="adm-kosong">Belum ada bilik. Tambahkan bilik pertama untuk mulai menerima booking.</p><?php endif; ?>
        </section>

<?php include __DIR__ . '/../includes/admin-nav.php'; ?>
