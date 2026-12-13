<?php
// admin/proses-game.php - handler POST CRUD katalog game (Spotlight + PS5/PS4)
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: game.php');
    exit;
}

function kembaliKeGame(string $query): void {
    header('Location: game.php?' . $query);
    exit;
}

$csrf = $_POST['csrf'] ?? null;
if (!is_string($csrf) || !hash_equals(csrf_token(), $csrf)) {
    kembaliKeGame('error=csrf');
}

$aksi = $_POST['aksi'] ?? '';
$id   = (int) ($_POST['id'] ?? 0);

const GAME_IMG_DIR = __DIR__ . '/../assets/img/games/';
const GAME_MAX_SIZE = 2 * 1024 * 1024; // 2 MB

function hapusFileGambarGame(?string $namaFile): void {
    if ($namaFile === null || $namaFile === '') return;
    $aman = basename($namaFile);
    if ($aman === '' || $aman === '.gitkeep') return;
    $path = GAME_IMG_DIR . $aman;
    if (is_file($path) && !@unlink($path)) {
        error_log('Menghapus gambar game gagal: ' . $path);
    }
}

/**
 * Validasi dan simpan file gambar ke assets/img/games/.
 */
function prosesUploadGambarGame(string $field, string $redirectEdit): ?string {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        kembaliKeGame($redirectEdit . 'error=upload');
    }
    if ($file['size'] > GAME_MAX_SIZE) {
        kembaliKeGame($redirectEdit . 'error=ukuran');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $izinkanExt = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $izinkanExt, true)) {
        kembaliKeGame($redirectEdit . 'error=format');
    }

    $mimeMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) finfo_close($finfo);

    if (!isset($mimeMap[$mime])) {
        kembaliKeGame($redirectEdit . 'error=format');
    }

    if (!is_dir(GAME_IMG_DIR) && !mkdir(GAME_IMG_DIR, 0755, true)) {
        kembaliKeGame($redirectEdit . 'error=upload');
    }

    $prefix   = $field === 'gambar_banner' ? 'banner-' : 'game-';
    $namaBaru = $prefix . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $mimeMap[$mime];
    if (!move_uploaded_file($file['tmp_name'], GAME_IMG_DIR . $namaBaru)) {
        kembaliKeGame($redirectEdit . 'error=upload');
    }

    return $namaBaru;
}

$pdo = db();

// ---------- HAPUS ----------
if ($aksi === 'hapus') {
    if ($id <= 0) kembaliKeGame('error=tidakada');

    try {
        $st = $pdo->prepare('SELECT gambar, gambar_banner FROM game WHERE id = :id');
        $st->execute([':id' => $id]);
        $row = $st->fetch();
        if (!$row) kembaliKeGame('error=tidakada');

        $del = $pdo->prepare('DELETE FROM game WHERE id = :id');
        $del->execute([':id' => $id]);

        hapusFileGambarGame($row['gambar'] ?? null);
        hapusFileGambarGame($row['gambar_banner'] ?? null);
        kembaliKeGame('info=hapus');
    } catch (Throwable $e) {
        error_log('Hapus game gagal: ' . $e->getMessage());
        kembaliKeGame('error=server');
    }
}

// ---------- TAMBAH / EDIT ----------
if (!in_array($aksi, ['tambah', 'edit'], true)) {
    kembaliKeGame('error=data');
}

$redirectEdit = ($aksi === 'edit' && $id > 0) ? 'edit=' . $id . '&' : '';

$judul       = trim($_POST['judul'] ?? '');
$konsol      = $_POST['konsol'] ?? '';
$is_featured = !empty($_POST['is_featured']);
$info_pemain = trim($_POST['info_pemain'] ?? '');
$deskripsi   = trim($_POST['deskripsi'] ?? '');
$urutan      = max(0, min(999, (int) ($_POST['urutan'] ?? 0)));

if ($judul === '' || mb_strlen($judul) > 120)            kembaliKeGame($redirectEdit . 'error=data');
if (!in_array($konsol, ['ps4', 'ps5'], true))            kembaliKeGame($redirectEdit . 'error=data');
if ($info_pemain === '' || mb_strlen($info_pemain) > 80) kembaliKeGame($redirectEdit . 'error=data');
if ($deskripsi === '')                                   kembaliKeGame($redirectEdit . 'error=data');

if ($aksi === 'tambah') {
    $gambarBaru = prosesUploadGambarGame('gambar', '');
    $bannerBaru = prosesUploadGambarGame('gambar_banner', '');
    try {
        $st = $pdo->prepare(
            'INSERT INTO game (judul, konsol, is_featured, info_pemain, deskripsi, gambar, gambar_banner, urutan)
             VALUES (:judul, :konsol, :is_featured, :info_pemain, :deskripsi, :gambar, :gambar_banner, :urutan)'
        );
        $st->bindValue(':judul', $judul);
        $st->bindValue(':konsol', $konsol);
        $st->bindValue(':is_featured', $is_featured, PDO::PARAM_BOOL);
        $st->bindValue(':info_pemain', $info_pemain);
        $st->bindValue(':deskripsi', $deskripsi);
        $st->bindValue(':gambar', $gambarBaru ?? '');
        $st->bindValue(':gambar_banner', $bannerBaru, $bannerBaru === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $st->bindValue(':urutan', $urutan, PDO::PARAM_INT);
        $st->execute();

        kembaliKeGame('info=tambah');
    } catch (Throwable $e) {
        hapusFileGambarGame($gambarBaru);
        hapusFileGambarGame($bannerBaru);
        error_log('Tambah game gagal: ' . $e->getMessage());
        kembaliKeGame('error=server');
    }
}

// ---------- EDIT ----------
if ($id <= 0) kembaliKeGame('error=tidakada');

$gambarBaru = prosesUploadGambarGame('gambar', $redirectEdit);
$bannerBaru = prosesUploadGambarGame('gambar_banner', $redirectEdit);

try {
    $st = $pdo->prepare('SELECT gambar, gambar_banner FROM game WHERE id = :id');
    $st->execute([':id' => $id]);
    $lama = $st->fetch();
    if (!$lama) {
        hapusFileGambarGame($gambarBaru);
        hapusFileGambarGame($bannerBaru);
        kembaliKeGame('error=tidakada');
    }

    $hapusLama   = !empty($_POST['hapus_gambar']);
    $gambarFinal = $lama['gambar'] ?? '';
    $bannerFinal = $lama['gambar_banner'] ?? null;

    if ($gambarBaru !== null) {
        $gambarFinal = $gambarBaru;
    } elseif ($hapusLama) {
        $gambarFinal = '';
    }

    if ($bannerBaru !== null) {
        $bannerFinal = $bannerBaru;
    }

    $upd = $pdo->prepare(
        'UPDATE game
         SET judul = :judul, konsol = :konsol, is_featured = :is_featured,
             info_pemain = :info_pemain, deskripsi = :deskripsi,
             gambar = :gambar, gambar_banner = :gambar_banner, urutan = :urutan
         WHERE id = :id'
    );
    $upd->bindValue(':judul', $judul);
    $upd->bindValue(':konsol', $konsol);
    $upd->bindValue(':is_featured', $is_featured, PDO::PARAM_BOOL);
    $upd->bindValue(':info_pemain', $info_pemain);
    $upd->bindValue(':deskripsi', $deskripsi);
    $upd->bindValue(':gambar', $gambarFinal);
    $upd->bindValue(':gambar_banner', $bannerFinal, $bannerFinal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $upd->bindValue(':urutan', $urutan, PDO::PARAM_INT);
    $upd->bindValue(':id', $id, PDO::PARAM_INT);
    $upd->execute();

    if (($gambarBaru !== null || $hapusLama) && !empty($lama['gambar'])) {
        hapusFileGambarGame($lama['gambar']);
    }
    if ($bannerBaru !== null && !empty($lama['gambar_banner'])) {
        hapusFileGambarGame($lama['gambar_banner']);
    }

    kembaliKeGame('info=edit');
} catch (Throwable $e) {
    hapusFileGambarGame($gambarBaru);
    hapusFileGambarGame($bannerBaru);
    error_log('Edit game gagal: ' . $e->getMessage());
    kembaliKeGame($redirectEdit . 'error=server');
}
