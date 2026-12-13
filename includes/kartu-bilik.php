<?php
// includes/kartu-bilik.php - satu kartu bilik
// Butuh: $b (satu baris dari ambilBilik), $tampil_label (true/false), $base
$tersedia = !$b['dipakai_sekarang'];
?>
            <article class="bilik<?php echo $tersedia ? '' : ' penuh'; ?>">
                <div class="bilik-atas">
                    <?php if (!empty($tampil_label)): ?>
                    <span class="label-konsol"><?php echo h(LABEL_KONSOL[$b['konsol']]); ?></span>
                    <?php endif; ?>
                    <span class="status<?php echo $tersedia ? '' : ' penuh'; ?>"><span class="titik" aria-hidden="true"></span><?php echo $tersedia ? 'Tersedia' : 'Tidak Tersedia'; ?></span>
                </div>
                <h3><?php echo h($b['nama']); ?></h3>
                <div class="bilik-gambar">
                    <img class="ikon" src="<?php echo $base; ?>assets/img/controller-<?php echo h($b['konsol']); ?>.svg" alt="" width="29" height="29">
                </div>
                <p class="tarif-label">Tarif Sewa</p>
                <p class="tarif"><?php echo formatRupiah((int) $b['tarif']); ?> <span class="per-jam">/ jam</span></p>
                <?php if ($b['jadwal']): ?>
                <p class="jadwal-terisi">Terisi: <?php echo h(teksJadwal($b['jadwal'])); ?></p>
                <?php endif; ?>
                <a class="btn-pilih<?php echo $tersedia ? '' : ' lain'; ?>" href="<?php echo $base; ?>reservasi.php?bilik=<?php echo urlencode($b['nama']); ?>&amp;konsol=<?php echo h($b['konsol']); ?>&amp;tarif=<?php echo (int) $b['tarif']; ?>"><?php echo $tersedia ? 'Pilih Bilik' : 'Pilih Jam Lain'; ?></a>
            </article>