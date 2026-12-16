<?php
// includes/fungsi.php - fungsi bantu (dipakai semua halaman pelanggan)

const JAM_BUKA  = 10;   // rental buka pukul 10.00
const JAM_TUTUP = 24;   // rental tutup 24.00

const LABEL_KONSOL = ['ps4' => 'PS 4', 'ps5' => 'PS 5 Pro'];

function h($teks): string {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function kodeJam(int $jam): string {                 // 9 -> "09.00"
    return str_pad((string) $jam, 2, '0', STR_PAD_LEFT) . '.00';
}

function formatRupiah(int $angka): string {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Ambil daftar bilik beserta status SAAT INI (berdasarkan reservasi hari ini).
 *   $konsol : 'ps4' / 'ps5' / null (semua)
 *   $nama   : nama bilik (mis. "Bilik 03") / null (semua)
 * Tiap bilik punya:
 *   jadwal            = jam terisi hari ini yang belum selesai, contoh [[14,16],[18,20]]
 *   dipakai_sekarang  = true kalau jam sekarang masuk salah satu jadwal
 */
function ambilBilik(PDO $pdo, ?string $konsol = null, ?string $nama = null, bool $includeUnavailable = false): array {
    $sql = 'SELECT id, room_name AS nama, ps_type AS konsol, price_per_hours AS tarif,
                   description, capacity, status
            FROM rooms';
    $kondisi = [];
    $param   = [];
    if (!$includeUnavailable) $kondisi[] = "status = 'available'";
    if ($konsol !== null) { $kondisi[] = 'ps_type = :konsol'; $param[':konsol'] = $konsol; }
    if ($nama !== null)   { $kondisi[] = 'room_name = :nama'; $param[':nama']   = $nama; }
    if ($kondisi) $sql .= ' WHERE ' . implode(' AND ', $kondisi);
    $sql .= ' ORDER BY nama';

    $st = $pdo->prepare($sql);
    $st->execute($param);
    $daftar = $st->fetchAll();
    if (!$daftar) return [];

    $roomParams = [];
    $roomIds = [];
    foreach ($daftar as $room) {
        $key = ':room' . count($roomIds);
        $roomIds[] = $key;
        $roomParams[$key] = (int) $room['id'];
    }
    $st = $pdo->prepare(
        'SELECT rg.room_id, g.judul
         FROM room_games rg
         JOIN game g ON g.id = rg.game_id
         WHERE rg.room_id IN (' . implode(', ', $roomIds) . ')
         ORDER BY g.judul'
    );
    $st->execute($roomParams);
    $gameByRoom = [];
    foreach ($st->fetchAll() as $game) {
        $gameByRoom[(int) $game['room_id']][] = $game['judul'];
    }

    $jamSekarang = (int) date('G');
    $st = $pdo->prepare(
        "SELECT rooms_id, start_time, end_time FROM bookings
         WHERE booking_date = :tgl AND status = 'booked' AND end_time > :jam
         ORDER BY start_time"
    );
    $st->execute([':tgl' => date('Y-m-d'), ':jam' => $jamSekarang]);

    $jadwal = [];
    foreach ($st->fetchAll() as $r) {
        $jadwal[(int) $r['rooms_id']][] = [(int) $r['start_time'], (int) $r['end_time']];
    }

    foreach ($daftar as &$b) {
        $b['games'] = $gameByRoom[(int) $b['id']] ?? [];
        $b['jadwal'] = $jadwal[(int) $b['id']] ?? [];
        $b['dipakai_sekarang'] = false;
        foreach ($b['jadwal'] as [$mulai, $selesai]) {
            if ($mulai <= $jamSekarang && $jamSekarang < $selesai) {
                $b['dipakai_sekarang'] = true;
            }
        }
    }
    unset($b);

    return $daftar;
}

function ambilDaftarGame(?string $konsol = null): array {
    $sql = 'SELECT id, judul, konsol, is_featured, info_pemain, deskripsi,
                   gambar, gambar_banner, urutan
            FROM game';
    $param = [];
    if ($konsol === 'ps4' || $konsol === 'ps5') {
        $sql .= ' WHERE konsol = :konsol';
        $param[':konsol'] = $konsol;
    }
    $sql .= ' ORDER BY is_featured DESC, urutan ASC, id ASC';

    $st = db()->prepare($sql);
    $st->execute($param);
    return $st->fetchAll();
}

// Semua jam yang sudah dipesan untuk satu bilik hari ini: [[mulai, selesai], ...]
function ambilTerisiHariIni(PDO $pdo, int $bilikId): array {
    $st = $pdo->prepare(
        "SELECT start_time, end_time FROM bookings
         WHERE rooms_id = :id AND booking_date = :tgl AND status = 'booked'
         ORDER BY start_time"
    );
    $st->execute([':id' => $bilikId, ':tgl' => date('Y-m-d')]);
    $hasil = [];
    foreach ($st->fetchAll() as $r) {
        $hasil[] = [(int) $r['start_time'], (int) $r['end_time']];
    }
    return $hasil;
}

// Teks jadwal terisi, contoh: "14.00-16.00, 18.00-20.00"
function teksJadwal(array $jadwal): string {
    $bagian = [];
    foreach ($jadwal as [$mulai, $selesai]) {
        $bagian[] = kodeJam($mulai) . '–' . kodeJam($selesai);
    }
    return implode(', ', $bagian);
}

// =====================================================================
// FUNGSI TAMBAHAN UNTUK HALAMAN ADMIN
// Status bilik dihitung dari tabel reservasi (sama dengan halaman pelanggan):
//   dipakai  = jam sekarang masuk ke jadwal sebuah reservasi
//   dipesan  = sedang tidak dipakai, tapi masih ada reservasi nanti hari ini
//   tersedia = tidak ada reservasi tersisa hari ini
// =====================================================================

const NAMA_STIK = ['ps4' => 'DualShock 4', 'ps5' => 'DualSense'];

// Info tambahan bilik yang belum ada di database (jumlah stik dan label khusus)
const INFO_BILIK = [
    'Bilik 03' => ['jumlah' => 2, 'tag' => '4K HDR'],
    'Bilik 06' => ['jumlah' => 4, 'tag' => 'Sofa VIP'],
];

function infoBilik(array $b): array {
    $x = INFO_BILIK[$b['nama']] ?? [];
    return [
        'stik'   => NAMA_STIK[$b['konsol']] ?? '',
        'jumlah' => $x['jumlah'] ?? 2,
        'tag'    => $x['tag'] ?? '',
    ];
}

// Durasi terpanjang (jam, maks 4) yang bisa dimulai SEKARANG di bilik ini.
// 0 = tidak bisa: bilik sedang dipakai, di luar jam buka, atau booking berikutnya terlalu dekat.
// $b = satu baris hasil ambilBilik()
function maksDurasiSekarang(array $b): int {
    $jam = (int) date('G');
    if ($b['dipakai_sekarang'] || $jam < JAM_BUKA || $jam >= JAM_TUTUP) return 0;
    $batas = JAM_TUTUP - $jam;
    if ($b['jadwal']) $batas = min($batas, $b['jadwal'][0][0] - $jam);   // jangan menabrak booking berikutnya
    return max(0, min(4, $batas));
}

// "Bilik 03" -> "Bilik 3" (tampilan admin)
function namaPendek(string $nama): string {
    return preg_replace_callback('/\d+/', fn($m) => (string) (int) $m[0], $nama);
}

// $b = satu baris hasil ambilBilik()
function statusBilik(array $b): string {
    if (isset($b['status']) && $b['status'] !== 'available') return $b['status'];
    if (!empty($b['dipakai_sekarang'])) return 'dipakai';
    return $b['jadwal'] ? 'dipesan' : 'tersedia';
}

function menitSekarang(): int {
    return (int) date('G') * 60 + (int) date('i');
}

// Semua reservasi hari ini yang belum selesai (sedang berjalan + akan datang), urut jam mulai
function ambilSesiHariIni(PDO $pdo): array {
    $st = $pdo->prepare(
        "SELECT b.booking_code AS kode, c.nama AS pelanggan,
                b.start_time AS jam_mulai, b.end_time AS jam_selesai,
                b.duration AS durasi, r.room_name AS bilik, r.ps_type AS konsol
         FROM bookings b
         JOIN rooms r ON r.id = b.rooms_id
         JOIN customers c ON c.id = b.customer_id
         WHERE b.booking_date = :tgl AND b.status = 'booked' AND b.end_time > :jam
         ORDER BY b.start_time, r.room_name"
    );
    $st->execute([':tgl' => date('Y-m-d'), ':jam' => (int) date('G')]);
    $hasil = [];
    foreach ($st->fetchAll() as $r) {
        $r['jam_mulai']   = (int) $r['jam_mulai'];
        $r['jam_selesai'] = (int) $r['jam_selesai'];
        $r['durasi']      = (int) $r['durasi'];
        $hasil[] = $r;
    }
    return $hasil;
}

function validasiRentangTanggal($dari, $sampai): ?string {
    $cek = static function ($tanggal): bool {
        if (!is_string($tanggal)) return false;
        $hasil = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        return $hasil !== false && $hasil->format('Y-m-d') === $tanggal;
    };
    if (!$cek($dari) || !$cek($sampai)) {
        return 'Tanggal tidak valid. Pilih tanggal awal dan akhir yang benar.';
    }
    if ($dari > $sampai) {
        return 'Tanggal awal tidak boleh melewati tanggal akhir.';
    }
    return null;
}

function ambilRekapPeriode(PDO $pdo, string $dari, string $sampai): array {
    $st = $pdo->prepare(
        "SELECT COUNT(*)::INTEGER AS total,
                COUNT(*) FILTER (WHERE status = 'booked')::INTEGER AS booked,
                COUNT(*) FILTER (WHERE status = 'completed')::INTEGER AS completed,
                COUNT(*) FILTER (WHERE status = 'cancelled')::INTEGER AS cancelled,
                COALESCE(SUM(total_price) FILTER (WHERE status = 'completed'), 0)::BIGINT AS pendapatan
         FROM bookings
         WHERE booking_date BETWEEN CAST(:dari AS DATE) AND CAST(:sampai AS DATE)"
    );
    $st->execute([':dari' => $dari, ':sampai' => $sampai]);
    $ringkasan = $st->fetch() ?: ['total' => 0, 'booked' => 0, 'completed' => 0, 'cancelled' => 0, 'pendapatan' => 0];

    $st = $pdo->prepare(
        "SELECT tanggal::DATE AS tanggal,
                COUNT(b.id)::INTEGER AS total,
                COUNT(b.id) FILTER (WHERE b.status = 'booked')::INTEGER AS booked,
                COUNT(b.id) FILTER (WHERE b.status = 'completed')::INTEGER AS completed,
                COUNT(b.id) FILTER (WHERE b.status = 'cancelled')::INTEGER AS cancelled,
                COALESCE(SUM(b.total_price) FILTER (WHERE b.status = 'completed'), 0)::BIGINT AS pendapatan
         FROM generate_series(
             CAST(:dari AS DATE),
             CAST(:sampai AS DATE),
             INTERVAL '1 day'
         ) AS kalender(tanggal)
         LEFT JOIN bookings b ON b.booking_date = kalender.tanggal::DATE
         GROUP BY kalender.tanggal
         ORDER BY kalender.tanggal DESC"
    );
    $st->execute([':dari' => $dari, ':sampai' => $sampai]);
    $rekapHarian = $st->fetchAll();

    return [$ringkasan, $rekapHarian];
}