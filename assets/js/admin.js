// Filter kategori konsol (Semua PS / PS 4 / PS 5) pada halaman admin
document.addEventListener("DOMContentLoaded", function () {
    const tombol = document.querySelectorAll(".adm-filter button");
    const kartu  = document.querySelectorAll(".adm-daftar [data-konsol], .adm-grid [data-konsol], .adm-sesi-daftar [data-konsol]");
    const kosong = document.getElementById("adm-kosong");
    if (!tombol.length) return;

    tombol.forEach(function (btn) {
        btn.addEventListener("click", function () {
            const pilih = btn.dataset.filter;
            let tampil = 0;

            tombol.forEach(function (b) { b.classList.toggle("aktif", b === btn); });

            kartu.forEach(function (k) {
                const cocok = pilih === "semua" || k.dataset.konsol === pilih;
                k.hidden = !cocok;
                if (cocok) tampil++;
            });

            if (kosong) kosong.hidden = tampil > 0;
        });
    });
});

// Tombol cetak pada halaman struk admin
document.addEventListener("DOMContentLoaded", function () {
    const btnCetak = document.getElementById("adm-btn-cetak");
    if (btnCetak) btnCetak.addEventListener("click", function () { window.print(); });
});