<?php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$room = null;
if ($id !== null && $id !== false) {
    $st = db()->prepare('SELECT id, room_name, ps_type, description, price_per_hours, capacity, status FROM rooms WHERE id = :id');
    $st->execute([':id' => $id]);
    $room = $st->fetch();
    if (!$room) {
        header('Location: bilik.php');
        exit;
    }
}

$gameList = db()->query('SELECT id, judul, konsol FROM game ORDER BY konsol, judul')->fetchAll();
$selectedGameIds = [];
if ($room) {
    $st = db()->prepare('SELECT game_id FROM room_games WHERE room_id = :room_id');
    $st->execute([':room_id' => (int) $room['id']]);
    $selectedGameIds = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

$errors = [
    'data' => 'Periksa kembali nama, jenis konsol, tarif, kapasitas, status, dan daftar game bilik.',
    'games' => 'Pilih setidaknya satu game yang sesuai dengan konsol bilik.',
    'tarif' => 'Tarif minimal Rp 1.000 dan harus kelipatan Rp 1.000.',
    'duplicate' => 'Nama bilik sudah digunakan.',
    'csrf' => 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.',
    'server' => 'Perubahan tidak dapat disimpan. Coba lagi sebentar lagi.',
];
$error = $errors[$_GET['error'] ?? ''] ?? null;
$page_title = $room ? 'Edit Bilik' : 'Tambah Bilik';
$nav_aktif = 'bilik';
$body_class = 'adm-kelola-bilik';
include __DIR__ . '/../includes/admin-header.php';
?>

        <section class="adm-judul">
            <p class="adm-chip-live"><span class="adm-titik-live" aria-hidden="true"></span><?php echo $room ? 'EDIT BILIK' : 'BILIK BARU'; ?></p>
            <h1><?php echo $room ? 'Edit Bilik' : 'Tambah Bilik'; ?></h1>
            <p class="adm-judul-teks">Lengkapi detail bilik dan pilih apakah bilik aktif atau nonaktif.</p>
        </section>

        <?php if ($error): ?><div class="kotak-error" role="alert"><?php echo h($error); ?></div><?php endif; ?>

        <form class="adm-room-form adm-kartu" action="proses-bilik.php" method="post">
            <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
            <input type="hidden" name="id" value="<?php echo (int) ($room['id'] ?? 0); ?>">

            <label for="room_name">Nama bilik</label>
            <input id="room_name" name="room_name" type="text" maxlength="50" required value="<?php echo h($room['room_name'] ?? ''); ?>">

            <label for="ps_type">Jenis konsol</label>
            <select id="ps_type" name="ps_type" required>
                <option value="ps4"<?php echo ($room['ps_type'] ?? '') === 'ps4' ? ' selected' : ''; ?>>PS 4</option>
                <option value="ps5"<?php echo ($room['ps_type'] ?? '') === 'ps5' ? ' selected' : ''; ?>>PS 5</option>
            </select>

            <label for="game-search">Pilih game untuk bilik ini</label>
            <input id="game-search" type="search" placeholder="Cari nama game..." autocomplete="off" aria-label="Cari game di katalog">
            <div class="adm-room-game-actions">
                <button type="button" id="select-visible-games">Pilih semua yang terlihat</button>
                <button type="button" id="clear-visible-games">Hapus pilihan terlihat</button>
            </div>
            <p class="adm-room-hint" id="game-ids-hint">Centang game untuk menambahkannya ke daftar bilik. Pilihan dibatasi sesuai konsol yang dipilih.</p>
            <div class="adm-room-game-list" id="game-list" aria-describedby="game-ids-hint">
                <?php foreach ($gameList as $game): ?>
                <label class="adm-room-game-item"
                       data-konsol="<?php echo h($game['konsol']); ?>"
                       data-judul="<?php echo h(mb_strtolower($game['judul'], 'UTF-8')); ?>">
                    <input type="checkbox" name="game_ids[]" value="<?php echo (int) $game['id']; ?>"
                           <?php echo in_array((int) $game['id'], $selectedGameIds, true) ? ' checked' : ''; ?>>
                    <span><?php echo h($game['judul']); ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <p class="adm-room-game-count" id="game-selection-count" role="status" aria-live="polite"></p>
            <p class="adm-room-hint">Perlu menambahkan judul game baru? <a href="game.php" target="_blank" rel="noopener">Kelola katalog game</a>, lalu muat ulang form bilik ini.</p>

            <label for="description">Deskripsi bilik</label>
            <textarea id="description" name="description" maxlength="1000" rows="4" placeholder="Contoh: Bilik privat dengan sofa gaming dan AC"><?php echo h($room['description'] ?? ''); ?></textarea>

            <label for="price_per_hours">Tarif per jam (rupiah)</label>
            <input id="price_per_hours" name="price_per_hours" type="number" min="1000" step="1000" required value="<?php echo (int) ($room['price_per_hours'] ?? 10000); ?>">
            <p class="adm-room-hint">Minimal Rp 1.000, kelipatan Rp 1.000. Contoh: Rp 9.000.</p>

            <label for="capacity">Kapasitas orang</label>
            <input id="capacity" name="capacity" type="number" min="1" max="20" required value="<?php echo (int) ($room['capacity'] ?? 4); ?>">

            <label for="status">Status bilik</label>
            <select id="status" name="status" required>
                <option value="available"<?php echo ($room['status'] ?? 'available') === 'available' ? ' selected' : ''; ?>>Tersedia</option>
                <option value="inactive"<?php echo ($room['status'] ?? '') === 'inactive' ? ' selected' : ''; ?>>Nonaktif</option>
            </select>

            <button type="submit" class="adm-btn-booking"><?php echo $room ? 'Simpan Perubahan' : 'Tambah Bilik'; ?></button>
            <a class="adm-room-cancel" href="bilik.php">Kembali</a>
        </form>

        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const consoleSelect = document.getElementById('ps_type');
            const gameList = document.getElementById('game-list');
            const search = document.getElementById('game-search');
            const count = document.getElementById('game-selection-count');
            const selectVisible = document.getElementById('select-visible-games');
            const clearVisible = document.getElementById('clear-visible-games');
            if (!consoleSelect || !gameList || !search || !count) return;

            function updateGameList() {
                const query = search.value.trim().toLocaleLowerCase();
                let visible = 0;
                let selected = 0;
                const rows = gameList.querySelectorAll('.adm-room-game-item');

                rows.forEach(function (row) {
                    const compatible = row.dataset.konsol === consoleSelect.value;
                    const matches = compatible && row.dataset.judul.includes(query);
                    const checkbox = row.querySelector('input[type="checkbox"]');
                    row.hidden = !matches;
                    checkbox.disabled = !compatible;
                    if (!compatible) checkbox.checked = false;
                    if (matches) visible++;
                    if (checkbox.checked) selected++;
                });

                count.textContent = selected + ' game dipilih · ' + visible + ' ditampilkan';
                if (selectVisible) selectVisible.disabled = visible === 0;
                if (clearVisible) clearVisible.disabled = visible === 0;
            }

            consoleSelect.addEventListener('change', updateGameList);
            search.addEventListener('input', updateGameList);
            gameList.addEventListener('change', updateGameList);
            if (selectVisible) {
                selectVisible.addEventListener('click', function () {
                    gameList.querySelectorAll('.adm-room-game-item:not([hidden]) input[type="checkbox"]').forEach(function (checkbox) {
                        checkbox.checked = true;
                    });
                    updateGameList();
                });
            }
            if (clearVisible) {
                clearVisible.addEventListener('click', function () {
                    gameList.querySelectorAll('.adm-room-game-item:not([hidden]) input[type="checkbox"]').forEach(function (checkbox) {
                        checkbox.checked = false;
                    });
                    updateGameList();
                });
            }
            updateGameList();
        });
        </script>

<?php include __DIR__ . '/../includes/admin-nav.php'; ?>
