<?php
require_once __DIR__ . '/includes/admin-auth.php';   // untuk session & cek admin
require_once __DIR__ . '/includes/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

// Kalau datang dari tombol BOOKING di halaman admin (dan memang sedang login admin),
// simpan penanda di session supaya tombol kembali & halaman tiket mengarah ke admin.
if (($_GET['dari'] ?? '') === 'admin' && admin_sudah_login()) {
    $_SESSION['dari_admin'] = true;
}
$dari_admin = kembali_ke_admin();

// Data bilik dibaca dari database (bukan dari alamat), supaya tarif tidak bisa diubah-ubah
$bilik = ambilBilik(db(), null, $_GET['bilik'] ?? '')[0] ?? null;
if (!$bilik) {
    header('Location: index.php');
    exit;
}
$terisi = ambilTerisiHariIni(db(), (int) $bilik['id']);   // jam yang sudah dipesan hari ini
$tarif = (int) $bilik['tarif'];
$labelKonsol = $bilik['konsol'] === 'ps5' ? 'PLAYSTATION 5' : 'PLAYSTATION 4';
$namaStik = NAMA_STIK[$bilik['konsol']] ?? '';

$pesan_error = [
    'data'   => 'Data yang kamu isi belum benar. Periksa nama dan nomor HP.',
    'jam'    => 'Jam yang dipilih tidak valid atau sudah lewat. Silakan pilih jam lain.',
    'bentrok'=> 'Jam yang kamu pilih baru saja dipesan orang lain. Silakan pilih jam lain.',
    'bilik'  => 'Bilik sudah tidak tersedia. Silakan pilih bilik lain.',
    'server' => 'Terjadi gangguan saat menyimpan booking. Coba lagi sebentar lagi.',
];
$error = $pesan_error[$_GET['error'] ?? ''] ?? null;

$page_title     = "Form Reservasi";
$tombol_kembali = $dari_admin ? "admin/tersedia.php" : "reservasi.php";   // tombol panah kiri
include __DIR__ . '/includes/header.php';
?>

        <!--
            Form dikirim lewat POST ke proses-booking.php, yang memeriksa ulang semua data
            di server lalu menyimpan reservasi ke database.
            Data di atribut data-* dipakai app.js untuk membatasi pilihan jam.
        -->
        <form class="booking" id="form-booking" action="<?php echo $base; ?>proses-booking.php" method="post"
              data-dari-admin="<?php echo $dari_admin ? '1' : '0'; ?>"
              data-bilik="<?php echo h($bilik['nama']); ?>"
              data-konsol="<?php echo h($bilik['konsol']); ?>"
              data-tarif="<?php echo (int) $bilik['tarif']; ?>"
              data-hari-ini="<?php echo date('Y-m-d'); ?>"
              data-jam-sekarang="<?php echo date('G'); ?>"
              data-terisi="<?php echo h(json_encode($terisi)); ?>">

            <input type="hidden" name="bilik" value="<?php echo h($bilik['nama']); ?>">

            <?php if ($error): ?>
            <div class="kotak-error" role="alert"><?php echo h($error); ?></div>
            <?php endif; ?>

            <!-- ===== Ringkasan bilik ===== -->
            <section class="kartu">
                <div class="ringkas">
                    <span class="ringkas-ikon">
                        <img id="ringkas-gambar" src="<?php echo $base; ?>assets/img/controller-<?php echo h($bilik['konsol']); ?>.svg" alt="" width="26" height="26">
                    </span>
                    <div class="ringkas-isi">
                        <div class="ringkas-chip">
                            <span class="chip-kecil" id="ringkas-konsol"><?php echo h($labelKonsol); ?></span>
                            <span class="chip-kecil hijau"><span class="titik" aria-hidden="true"></span><span id="ringkas-bilik"><?php echo h($bilik['nama']); ?></span></span>
                        </div>
                        <h2 class="ringkas-judul" id="ringkas-judul"><?php echo h($bilik['nama']); ?> - Pro Console</h2>
                    </div>
                    <div class="ringkas-tarif">
                        <p class="label-kecil">Tarif Jam</p>
                        <strong id="ringkas-tarif"><?php echo h(formatRupiah($tarif)); ?></strong>
                    </div>
                </div>
                <p class="ringkas-deskripsi">Lengkapi data diri dan tentukan jadwal sewa rental Anda untuk mengunci bilik.</p>
            </section>

            <!-- ===== Informasi booking ===== -->
            <section class="kartu">
                <div class="judul-baris">
                    <h2 class="judul-kartu">
                        <span class="ikon-kotak"><img src="<?php echo $base; ?>assets/img/kontak.svg" alt="" width="18" height="18"></span>
                        Informasi Booking
                    </h2>
                    <span class="chip-langkah">Langkah 2 dari 3</span>
                </div>

                <!-- Nama -->
                <div class="field">
                    <div class="field-label">
                        <label for="nama">Nama Lengkap</label>
                        <span class="wajib">*Wajib</span>
                    </div>
                    <div class="input-ikon">
                        <img src="<?php echo $base; ?>assets/img/orang.svg" alt="" width="20" height="20">
                        <input type="text" id="nama" name="nama" required minlength="3" maxlength="60"
                               autocomplete="name" placeholder="Masukkan nama lengkap">
                    </div>
                </div>

                <!-- No HP -->
                <div class="field">
                    <div class="field-label">
                        <label for="hp">No HP / WhatsApp</label>
                        <span class="chip-wa">
                            <img src="<?php echo $base; ?>assets/img/pesan.svg" alt="" width="12" height="12">
                        </span>
                    </div>
                    <div class="input-ikon">
                        <img src="<?php echo $base; ?>assets/img/telepon.svg" alt="" width="20" height="20">
                        <input type="tel" id="hp" name="hp" required inputmode="numeric"
                               pattern="08[0-9]{8,11}" title="Awali dengan 08, total 10-13 angka. Contoh: 081234567890"
                               autocomplete="tel" placeholder="081234567890">
                    </div>
                </div>

                <!-- Tanggal: hanya hari ini (tidak bisa diganti) -->
                <div class="field">
                    <div class="field-label"><span class="label-field">Tanggal Booking</span></div>
                    <div class="kotak-tanggal">
                        <img src="<?php echo $base; ?>assets/img/kalender.svg" alt="" width="20" height="20">
                        <span id="teks-tanggal">Hari ini</span>
                    </div>
                    <p class="bantuan">Booking hanya tersedia untuk hari ini.</p>
                </div>

                <!-- Jam mulai & estimasi selesai -->
                <div class="dua-kolom">
                    <div class="field">
                        <div class="field-label"><label for="jam">Jam Mulai</label></div>
                        <select id="jam" name="jam" class="pilih-jam" required></select>
                    </div>
                    <div class="field">
                        <div class="field-label"><span class="label-field">Estimasi Selesai</span></div>
                        <div class="kotak-selesai">
                            <img src="<?php echo $base; ?>assets/img/jam.svg" alt="" width="20" height="20">
                            <span id="teks-selesai">16.00 WIB</span>
                        </div>
                    </div>
                </div>

                <?php if ($dari_admin): ?>
                <p class="bantuan">Mode kasir: jam mulai boleh jam sekarang (tarif dihitung jam penuh).</p>
                <?php endif; ?>

                <!-- Durasi -->
                <fieldset class="field">
                    <legend>Pilih Durasi Sewa</legend>
                    <div class="durasi-daftar">
                        <label class="durasi"><input type="radio" name="durasi" value="1"><span>1 Jam</span></label>
                        <label class="durasi"><input type="radio" name="durasi" value="2" checked><span>2 Jam</span></label>
                        <label class="durasi"><input type="radio" name="durasi" value="3"><span>3 Jam</span></label>
                        <label class="durasi"><input type="radio" name="durasi" value="4"><span>4 Jam</span></label>
                    </div>
                </fieldset>
            </section>

            <!-- ===== Rincian pembayaran ===== -->
            <section class="kartu">
                <h2 class="judul-kartu">
                    <span class="ikon-kotak"><img src="<?php echo $base; ?>assets/img/struk.svg" alt="" width="18" height="18"></span>
                    Rincian Pembayaran
                </h2>

                <div class="rincian-baris">
                    <span id="rincian-tarif-label">Tarif Sewa (<?php echo h(formatRupiah($tarif)); ?> x 2 Jam)</span>
                    <span class="nilai" id="rincian-tarif"><?php echo h(formatRupiah($tarif * 2)); ?></span>
                </div>
                <div class="rincian-baris">
                    <span id="rincian-stik"><?php echo h($namaStik); ?> Wireless Controller (2×)</span>
                    <span class="nilai hijau">Termasuk</span>
                </div>

                <hr class="rincian-garis">

                <div class="total">
                    <div>
                        <p class="label-total">Total Tagihan</p>
                        <p class="label-kecil">Bayar saat check-in kasir</p>
                    </div>
                    <p class="total-angka" id="total-tagihan"><?php echo h(formatRupiah($tarif * 2)); ?></p>
                </div>
            </section>

            <!-- ===== Catatan ===== -->
            <div class="kotak-info">
                <img src="<?php echo $base; ?>assets/img/info.svg" alt="" width="20" height="20">
                <p>Harap hadir di lokasi <strong>10 menit</strong> sebelum jadwal main. Reservasi bilik otomatis terkunci setelah konfirmasi.</p>
            </div>

            <!-- ===== Tombol di dasar layar ===== -->
            <div class="bar-bawah">
                <div class="bar-bawah-isi">
                    <button type="submit" class="btn-konfirmasi" id="btn-konfirmasi">
                        Konfirmasi Booking
                        <img src="<?php echo $base; ?>assets/img/panah-kanan.svg" alt="" width="18" height="18">
                    </button>
                </div>
            </div>

        </form>

<?php include __DIR__ . '/includes/footer.php'; ?>