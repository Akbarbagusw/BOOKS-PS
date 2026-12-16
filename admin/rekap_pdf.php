<?php
require __DIR__ . '/../includes/admin-auth.php';
wajib_login();
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';

$hariIni = date('Y-m-d');
$dari = is_string($_GET['dari'] ?? null) ? $_GET['dari'] : $hariIni;
$sampai = is_string($_GET['sampai'] ?? null) ? $_GET['sampai'] : $hariIni;
$error = validasiRentangTanggal($dari, $sampai);
$ringkasan = ['total' => 0, 'booked' => 0, 'completed' => 0, 'cancelled' => 0, 'pendapatan' => 0];
$rekapHarian = [];

if ($error === null) {
    [$ringkasan, $rekapHarian] = ambilRekapPeriode(db(), $dari, $sampai);
} else {
    http_response_code(400);
}

$periodeTeks = date('d-m-Y', strtotime($dari));
if ($error === null && $dari !== $sampai) {
    $periodeTeks .= ' s/d ' . date('d-m-Y', strtotime($sampai));
}
$dicetakPada = date('d-m-Y H:i') . ' WIB';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Rekap Neo Rental PS (<?php echo h($dari); ?> - <?php echo h($sampai); ?>)</title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: "Plus Jakarta Sans", "Segoe UI", Arial, sans-serif;
            color: #111;
            background: #fff;
            font-size: 12px;
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            max-width: 210mm;
            margin: 14px auto 0;
            padding: 0 12px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 8px;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-kembali {
            background: #fff;
            color: #111;
            border: 1px solid #ccc;
        }
        .btn-cetak {
            background: #3a63e0;
            color: #fff;
            border: 0;
        }
        .halaman {
            max-width: 210mm;
            margin: 14px auto 28px;
            padding: 15mm;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 0;
            box-shadow: none;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding-bottom: 12px;
            border-bottom: 1.5px solid #333;
            margin-bottom: 18px;
        }
        .brand {
            font-size: 19px;
            font-weight: 800;
            color: #111;
        }
        .subjudul {
            font-size: 12.5px;
            font-weight: 600;
            color: #333;
            margin-top: 2px;
        }
        .meta {
            text-align: right;
            font-size: 11.5px;
            color: #222;
        }
        .meta strong {
            color: #111;
        }
        .bagian-judul {
            font-size: 13px;
            font-weight: 800;
            color: #111;
            margin: 0 0 8px;
        }
        .bagian-jarak {
            margin-bottom: 20px;
        }
        .tabel-scroll {
            width: 100%;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
            background: #fff;
            border-radius: 0;
            box-shadow: none;
        }
        thead {
            display: table-header-group;
        }
        tfoot {
            display: table-row-group;
        }
        tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        th, td {
            border: 1px solid #333;
            padding: 8px 10px;
            border-radius: 0;
        }
        thead th {
            background: #f2f2f2;
            color: #111;
            font-weight: 700;
            text-align: center;
        }
        .tabel-ringkasan td {
            text-align: center;
            color: #111;
            font-size: 13px;
            font-weight: 600;
        }
        .tabel-ringkasan td.pendapatan {
            font-weight: 800;
        }
        .tabel-rincian tbody td {
            text-align: center;
            color: #111;
        }
        th.kiri, td.kiri {
            text-align: left;
        }
        th.kanan, td.kanan {
            text-align: right;
        }
        tfoot td, tfoot th {
            background: #f2f2f2;
            font-weight: 800;
            color: #111;
            text-align: center;
        }
        tfoot th.kiri {
            text-align: left;
        }
        tfoot td.kanan {
            text-align: right;
        }
        .kotak-error {
            padding: 14px;
            border: 1px solid #333;
            background: #fff;
            color: #991b1b;
            font-weight: 600;
        }
        @media (max-width: 639px) {
            .halaman {
                margin: 12px;
                padding: 14px;
            }
            .header {
                flex-direction: column;
            }
            .meta {
                text-align: left;
            }
        }
        @media print {
            body {
                background: #fff;
            }
            .toolbar {
                display: none !important;
            }
            .halaman {
                max-width: none;
                margin: 0;
                padding: 0;
                border: 0;
                box-shadow: none;
            }
            .tabel-scroll {
                overflow: visible;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a class="btn btn-kembali" href="rekap.php?dari=<?php echo urlencode($dari); ?>&amp;sampai=<?php echo urlencode($sampai); ?>">Kembali ke Rekap</a>
        <?php if ($error === null): ?>
        <button type="button" class="btn btn-cetak" onclick="window.print()">Cetak / Simpan PDF</button>
        <?php endif; ?>
    </div>

    <main class="halaman">
        <?php if ($error !== null): ?>
        <div class="kotak-error" role="alert"><?php echo h($error); ?></div>
        <?php else: ?>
        <header class="header">
            <div>
                <h1 class="brand">Neo Rental PS</h1>
                <p class="subjudul">Laporan Rekapitulasi Booking &amp; Pendapatan</p>
            </div>
            <div class="meta">
                <p><strong>Periode:</strong> <?php echo h($periodeTeks); ?></p>
                <p><strong>Dicetak pada:</strong> <?php echo h($dicetakPada); ?></p>
            </div>
        </header>

        <section class="bagian-jarak" aria-label="Ringkasan Rekapitulasi">
            <h2 class="bagian-judul">Ringkasan Rekapitulasi</h2>
            <div class="tabel-scroll">
                <table class="tabel-ringkasan">
                    <thead>
                        <tr>
                            <th scope="col">Total Booking</th>
                            <th scope="col">Selesai</th>
                            <th scope="col">Dipesan</th>
                            <th scope="col">Dibatalkan</th>
                            <th scope="col">Total Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?php echo (int) $ringkasan['total']; ?></td>
                            <td><?php echo (int) $ringkasan['completed']; ?></td>
                            <td><?php echo (int) $ringkasan['booked']; ?></td>
                            <td><?php echo (int) $ringkasan['cancelled']; ?></td>
                            <td class="pendapatan"><?php echo h(formatRupiah((int) $ringkasan['pendapatan'])); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section aria-label="Rincian per Tanggal">
            <h2 class="bagian-judul">Rincian per Tanggal</h2>
            <div class="tabel-scroll">
                <table class="tabel-rincian">
                    <thead>
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col" class="kiri">Tanggal</th>
                            <th scope="col">Total Booking</th>
                            <th scope="col">Selesai</th>
                            <th scope="col">Dipesan</th>
                            <th scope="col">Batal</th>
                            <th scope="col" class="kanan">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ((int) $ringkasan['total'] === 0): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 14px;">Tidak ada transaksi pada periode ini.</td>
                        </tr>
                        <?php else: ?>
                        <?php $no = 1; foreach ($rekapHarian as $baris): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td class="kiri"><?php echo h(date('d-m-Y', strtotime($baris['tanggal']))); ?></td>
                            <td><?php echo (int) $baris['total']; ?></td>
                            <td><?php echo (int) $baris['completed']; ?></td>
                            <td><?php echo (int) $baris['booked']; ?></td>
                            <td><?php echo (int) $baris['cancelled']; ?></td>
                            <td class="kanan"><?php echo h(formatRupiah((int) $baris['pendapatan'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if ((int) $ringkasan['total'] > 0): ?>
                    <tfoot>
                        <tr>
                            <th scope="row" colspan="2" class="kiri">Total</th>
                            <td><?php echo (int) $ringkasan['total']; ?></td>
                            <td><?php echo (int) $ringkasan['completed']; ?></td>
                            <td><?php echo (int) $ringkasan['booked']; ?></td>
                            <td><?php echo (int) $ringkasan['cancelled']; ?></td>
                            <td class="kanan"><?php echo h(formatRupiah((int) $ringkasan['pendapatan'])); ?></td>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </section>
        <?php endif; ?>
    </main>

    <?php if ($error === null): ?>
    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
    <?php endif; ?>
</body>
</html>
