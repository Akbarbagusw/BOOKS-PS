<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/koneksi.php';

try {
    $pdo = db();
    $pdo->beginTransaction();

    // Otomasi tidak dijalankan atas nama admin yang kebetulan sedang login.
    $pdo->query("SELECT set_config('app.admin_id', '', true)");
    $st = $pdo->prepare(
        "UPDATE bookings
         SET status = 'completed'
         WHERE status = 'booked'
           AND booking_date::TIMESTAMP + end_time * INTERVAL '1 hour'
               <= (CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Jakarta')"
    );
    $st->execute();
    $jumlah = $st->rowCount();

    $pdo->commit();
    echo sprintf(
        "[%s] %d booking otomatis diselesaikan.%s",
        date('Y-m-d H:i:s'),
        $jumlah,
        PHP_EOL
    );
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, 'Gagal menyelesaikan booking otomatis: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
