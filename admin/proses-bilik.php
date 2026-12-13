<?php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: bilik.php');
    exit;
}

$id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
$name = trim($_POST['room_name'] ?? '');
$type = $_POST['ps_type'] ?? '';
$description = trim($_POST['description'] ?? '');
$price = filter_var($_POST['price_per_hours'] ?? '', FILTER_VALIDATE_INT);
$capacity = filter_var($_POST['capacity'] ?? '', FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';
$rawGameIds = $_POST['game_ids'] ?? [];

function kembaliKeForm(string $error, int $id = 0): void {
    $tujuan = 'edit-bilik.php' . ($id > 0 ? '?id=' . $id : '');
    header('Location: ' . $tujuan . (strpos($tujuan, '?') === false ? '?' : '&') . 'error=' . $error);
    exit;
}

$csrf = $_POST['csrf'] ?? null;
if (!is_string($csrf) || !hash_equals(csrf_token(), $csrf)) {
    kembaliKeForm('csrf', (int) $id);
}
if ($price === false || $price < 1000 || $price % 1000 !== 0) {
    kembaliKeForm('tarif', max(0, (int) $id));
}
if ($id === false || $id < 0 || mb_strlen($name) < 1 || mb_strlen($name) > 50
    || !in_array($type, ['ps4', 'ps5'], true) || mb_strlen($description) > 1000
    || $capacity === false || $capacity < 1 || $capacity > 20
    || !in_array($status, ['available', 'inactive'], true)) {
    kembaliKeForm('data', max(0, (int) $id));
}
if (!is_array($rawGameIds) || !$rawGameIds) {
    kembaliKeForm('games', max(0, (int) $id));
}

$gameIds = [];
foreach ($rawGameIds as $gameId) {
    $validGameId = filter_var($gameId, FILTER_VALIDATE_INT);
    if ($validGameId === false || $validGameId < 1) {
        kembaliKeForm('games', max(0, (int) $id));
    }
    $gameIds[] = (int) $validGameId;
}
$gameIds = array_values(array_unique($gameIds));

try {
    $pdo = db();
    $gameParams = [];
    $gamePlaceholders = [];
    foreach ($gameIds as $index => $gameId) {
        $placeholder = ':game' . $index;
        $gamePlaceholders[] = $placeholder;
        $gameParams[$placeholder] = $gameId;
    }
    $checkGames = $pdo->prepare(
        'SELECT count(*) FROM game WHERE konsol = :type AND id IN (' . implode(', ', $gamePlaceholders) . ')'
    );
    $checkGames->execute(array_merge([':type' => $type], $gameParams));
    if ((int) $checkGames->fetchColumn() !== count($gameIds)) {
        kembaliKeForm('games', max(0, (int) $id));
    }

    $pdo->beginTransaction();
    if ($id > 0) {
        $st = $pdo->prepare(
            'UPDATE rooms
             SET room_name = :name, ps_type = :type, description = :description,
                 price_per_hours = :price, capacity = :capacity, status = :status
             WHERE id = :id'
        );
        $st->execute([
            ':name' => $name, ':type' => $type, ':description' => $description,
            ':price' => $price, ':capacity' => $capacity, ':status' => $status, ':id' => $id,
        ]);
        if ($st->rowCount() === 0) {
            $check = $pdo->prepare('SELECT 1 FROM rooms WHERE id = :id');
            $check->execute([':id' => $id]);
            if (!$check->fetchColumn()) {
                $pdo->rollBack();
                header('Location: bilik.php');
                exit;
            }
        }
        $roomId = (int) $id;
    } else {
        $st = $pdo->prepare(
            'INSERT INTO rooms (room_name, ps_type, description, price_per_hours, capacity, status)
             VALUES (:name, :type, :description, :price, :capacity, :status)
             RETURNING id'
        );
        $st->execute([
            ':name' => $name, ':type' => $type, ':description' => $description,
            ':price' => $price, ':capacity' => $capacity, ':status' => $status,
        ]);
        $roomId = (int) $st->fetchColumn();
    }

    $deleteGames = $pdo->prepare('DELETE FROM room_games WHERE room_id = :room_id');
    $deleteGames->execute([':room_id' => $roomId]);
    $addGame = $pdo->prepare('INSERT INTO room_games (room_id, game_id) VALUES (:room_id, :game_id)');
    foreach ($gameIds as $gameId) {
        $addGame->execute([':room_id' => $roomId, ':game_id' => $gameId]);
    }
    $pdo->commit();
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    if ($e->getCode() === '23505') {
        kembaliKeForm('duplicate', (int) $id);
    }
    error_log('Menyimpan room gagal: ' . $e->getMessage());
    kembaliKeForm('server', (int) $id);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Menyimpan room dan daftar game gagal: ' . $e->getMessage());
    kembaliKeForm('server', (int) $id);
}

header('Location: bilik.php?info=tersimpan');
exit;
