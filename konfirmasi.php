<?php
require_once __DIR__ . '/includes/admin-auth.php';   // untuk session & cek admin
require_once __DIR__ . '/includes/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

// Tujuan tombol kembali / selesai: admin kalau booking dibuat dari halaman admin
$dari_admin = kembali_ke_admin();
$tujuan     = $dari_admin ? 'admin/tersedia.php' : 'index.php';

// Tiket dibaca dari database memakai kode reservasi di alamat: konfirmasi.php?kode=BPS-20261102-A3F9C1
$kode = strtoupper(trim($_GET['kode'] ?? ''));
$r = null;
if (preg_match('/^BPS-\d{8}-[0-9A-F]{6,10}$/', $kode)) {
    $st = db()->prepare(
        'SELECT b.booking_code AS kode, r.room_name AS bilik, r.ps_type AS konsol,
                b.booking_date AS tanggal, b.start_time AS jam_mulai, b.end_time AS jam_selesai,
                b.duration AS durasi, c.nama, c.no_telepon AS hp, b.total_price AS total,
                b.status, b.created_at AS dibuat
         FROM bookings b
         JOIN rooms r ON r.id = b.rooms_id
         JOIN customers c ON c.id = b.customer_id
         WHERE b.booking_code = :kode'
    );
    $st->execute([':kode' => $kode]);
    $r = $st->fetch() ?: null;
}
if (!$r) {
    header('Location: index.php');
    exit;
}
$dibatalkan = $r['status'] === 'cancelled';

$nama_konsol = ['ps4' => 'PS 4 Slim (2 Stick)', 'ps5' => 'PS 5 Pro (2 Stick)'];

$page_title     = "Tiket Reservasi";
$tombol_kembali = $tujuan;          // panah kiri: admin atau daftar bilik
include __DIR__ . '/includes/header.php';
?>

        <!-- Isi tiket dibaca dari database (tabel reservasi) lewat kode di alamat. -->
        <div class="tiket-halaman" id="halaman-konfirmasi">

            <!-- ===== Tanda berhasil ===== -->
            <div class="sukses">
                <div class="sukses-cincin">
                    <div class="sukses-bulat">
                        <span class="sukses-cek"><img src="<?php echo $base; ?>assets/img/cek-biru.svg" alt="" width="20" height="20"></span>
                    </div>
                </div>
                <p class="chip-terverifikasi"><span class="titik" aria-hidden="true"></span><?php echo $dibatalkan ? 'Booking Dibatalkan' : 'Reservasi Terverifikasi'; ?></p>
                <h1><?php echo $dibatalkan ? 'BOOKING DIBATALKAN' : 'BOOKING BERHASIL!'; ?></h1>
                <p class="sukses-teks"><?php echo $dibatalkan ? 'Booking ini sudah dibatalkan oleh admin dan tidak berlaku untuk jadwal bermain.' : 'Bilik sudah dipesan untukmu. Silakan datang sesuai jadwal dan bersiap have fun!'; ?></p>
            </div>

            <!-- ===== Tiket ===== -->
            <section class="kartu tiket">

                <div class="tiket-atas">
                    <div class="tiket-judul">
                        <h2 class="label-kode">Kode Unik Reservasi</h2>
                        <span class="kupon">
                            <img src="<?php echo $base; ?>assets/img/kupon.svg" alt="" width="16" height="16">
                            Kupon Booth
                        </span>
                    </div>

                    <div class="kotak-kode">
                        <span class="kode-teks"><span class="pagar">#</span><span id="kode-reservasi"><?php echo h($r['kode']); ?></span></span>
                        <button type="button" class="btn-salin" id="btn-salin">
                            <img src="<?php echo $base; ?>assets/img/salin.svg" alt="" width="16" height="16">
                            <span id="teks-salin">Salin</span>
                        </button>
                    </div>
                </div>

                <!-- garis putus-putus dengan lekukan di kiri dan kanan -->
                <div class="tiket-garis" aria-hidden="true"></div>

                <div class="tiket-bawah">
                    <div class="tiket-judul">
                        <h2 class="judul-detail">Detail Booking</h2>
                        <span class="chip-stasiun">
                            <img src="<?php echo $base; ?>assets/img/gamepad-abu.svg" alt="" width="14" height="14">
                            Neo PS Station
                        </span>
                    </div>

                    <div class="baris-detail">
                        <span class="detail-label"><img src="<?php echo $base; ?>assets/img/pintu.svg" alt="" width="18" height="18">Bilik</span>
                        <strong id="tiket-bilik"><?php echo h($r['bilik']); ?></strong>
                    </div>
                    <div class="baris-detail">
                        <span class="detail-label"><img src="<?php echo $base; ?>assets/img/gamepad-abu.svg" alt="" width="18" height="18">Konsol</span>
                        <strong id="tiket-konsol"><?php echo h($nama_konsol[$r['konsol']] ?? $r['konsol']); ?></strong>
                    </div>
                    <div class="baris-detail">
                        <span class="detail-label"><img src="<?php echo $base; ?>assets/img/kalender.svg" alt="" width="18" height="18">Tanggal</span>
                        <strong id="tiket-tanggal"><?php echo h(date('d-m-Y', strtotime($r['tanggal']))); ?></strong>
                    </div>
                    <div class="baris-detail">
                        <span class="detail-label"><img src="<?php echo $base; ?>assets/img/jam-abu.svg" alt="" width="18" height="18">Jam Main</span>
                        <strong id="tiket-jam"><?php echo kodeJam((int) $r['jam_mulai']); ?> - <?php echo kodeJam((int) $r['jam_selesai']); ?> WIB</strong>
                    </div>
                    <div class="baris-detail">
                        <span class="detail-label"><img src="<?php echo $base; ?>assets/img/timer.svg" alt="" width="18" height="18">Durasi Main</span>
                        <strong class="biru" id="tiket-durasi"><?php echo (int) $r['durasi']; ?> Jam</strong>
                    </div>
                    <div class="baris-detail">
                        <span class="detail-label"><img src="<?php echo $base; ?>assets/img/orang.svg" alt="" width="18" height="18">Atas Nama</span>
                        <strong id="tiket-nama"><?php echo h($r['nama']); ?></strong>
                    </div>

                    <div class="kotak-total">
                        <div>
                            <p class="total-label">Total Biaya Rental</p>
                            <p class="total-bayar">Bayar di Tempat (Kasir)</p>
                        </div>
                        <p class="total-angka-tiket" id="tiket-total"><?php echo h(formatRupiah((int) $r['total'])); ?></p>
                    </div>
                </div>
            </section>

            <!-- ===== Peringatan ===== -->
            <?php if (!$dibatalkan): ?>
            <div class="kotak-penting">
                <span class="penting-ikon"><img src="<?php echo $base; ?>assets/img/peringatan.svg" alt="" width="18" height="18"></span>
                <div>
                    <p class="penting-judul">SIMPAN KODE BOOKING</p>
                    <p class="penting-teks">Riwayat booking tersimpan di sistem. Simpan kode ini dan tunjukkan kepada kasir saat datang.</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- ===== Tombol ===== -->
            <div class="aksi-tiket">
                <a class="btn-selesai" href="<?php echo $base . $tujuan; ?>">
                    <img src="<?php echo $base; ?>assets/img/cek-putih.svg" alt="" width="18" height="18">
                    <?php echo $dari_admin ? 'Selesai &amp; Kembali ke Admin' : 'Konfirmasi &amp; Selesai'; ?>
                </a>

                <div class="aksi-dua">
                    <button type="button" class="btn-sekunder" id="btn-cetak">
                        <img src="<?php echo $base; ?>assets/img/kamera.svg" alt="" width="18" height="18">
                        Simpan Struk
                    </button>
                    <a class="btn-sekunder teal" id="btn-chat" href="https://wa.me/" target="_blank" rel="noopener noreferrer">
                        <img src="<?php echo $base; ?>assets/img/pesan.svg" alt="" width="18" height="18">
                        Chat Admin
                    </a>
                </div>
            </div>

        </div>

<?php include __DIR__ . '/includes/footer.php'; ?>