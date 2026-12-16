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
            color: #111827;
            background: #f3f4f6;
            font-size: 12px;
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            max-width: 210mm;
            margin: 16px auto 0;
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
            border-radius: 10px;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-kembali {
            background: #fff;
            color: #1f2937;
            border: 1px solid #d1d5db;
        }
        .btn-cetak {
            background: #3a63e0;
            color: #fff;
            border: 0;
        }
        .halaman {
            max-width: 210mm;
            margin: 14px auto 28px;
            padding: 18mm 16mm;
            background: #fff;
            box-shadow: 0 4px 20px rgba(17, 24, 39, 0.08);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding-bottom: 14px;
            border-bottom: 2px solid #1f2937;
            margin-bottom: 16px;
        }
        .brand {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #111827;
        }
        .subjudul {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-top: 2px;
        }
        .meta {
            text-align: right;
            font-size: 11.5px;
            color: #374151;
        }
        .meta strong {
            color: #111827;
        }
        .ringkasan {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 18px;
        }
        .ringkasan-kartu {
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 9px 10px;
            background: #f9fafb;
        }
        .ringkasan-kartu.pendapatan {
            background: #eef2ff;
            border-color: #c7d2fe;
        }
        .ringkasan-label {
            display: block;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #4b5563;
            margin-bottom: 4px;
        }
        .ringkasan-nilai {
            display: block;
            font-size: 14px;
            font-weight: 800;
            color: #111827;
        }
        .ringkasan-kartu.pendapatan .ringkasan-nilai {
            color: #1e40af;
        }
        .bagian-judul {
            font-size: 13px;
            font-weight: 800;
            color: #111827;
            margin-bottom: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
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
            border: 1px solid #d1d5db;
            padding: 7px 9px;
        }
        thead th {
            background: #f3f4f6;
            color: #111827;
            font-weight: 700;
            text-align: right;
        }
        tbody td {
            text-align: right;
            color: #1f2937;
        }
        th.kiri, td.kiri {
            text-align: left;
        }
        th.tengah, td.tengah {
            text-align: center;
        }
        tfoot td, tfoot th {
            background: #f3f4f6;
            font-weight: 800;
            color: #111827;
            text-align: right;
        }
        tfoot th.kiri {
            text-align: left;
        }
        .kosong, .kotak-error {
            padding: 16px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            text-align: center;
            color: #374151;
            background: #f9fafb;
        }
        .kotak-error {
            border-color: #fecaca;
            background: #fef2f2;
            color: #991b1b;
            font-weight: 600;
        }
        @media (max-width: 639px) {
            .halaman {
                margin: 12px;
                padding: 16px;
            }
            .header {
                flex-direction: column;
            }
            .meta {
                text-align: left;
            }
            .ringkasan {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .ringkasan-kartu.pendapatan {
                grid-column: 1 / -1;
            }
            .tabel-scroll {
                overflow-x: auto;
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

        <section class="ringkasan" aria-label="Ringkasan periode">
            <div class="ringkasan-kartu">
                <span class="ringkasan-label">Total Booking</span>
                <span class="ringkasan-nilai"><?php echo (int) $ringkasan['total']; ?></span>
            </div>
            <div class="ringkasan-kartu">
                <span class="ringkasan-label">Selesai</span>
                <span class="ringkasan-nilai"><?php echo (int) $ringkasan['completed']; ?></span>
            </div>
            <div class="ringkasan-kartu">
                <span class="ringkasan-label">Dipesan</span>
                <span class="ringkasan-nilai"><?php echo (int) $ringkasan['booked']; ?></span>
            </div>
            <div class="ringkasan-kartu">
                <span class="ringkasan-label">Dibatalkan</span>
                <span class="ringkasan-nilai"><?php echo (int) $ringkasan['cancelled']; ?></span>
            </div>
            <div class="ringkasan-kartu pendapatan">
                <span class="ringkasan-label">Total Pendapatan</span>
                <span class="ringkasan-nilai"><?php echo h(formatRupiah((int) $ringkasan['pendapatan'])); ?></span>
            </div>
        </section>

        <h2 class="bagian-judul">Rincian per Tanggal</h2>
        <?php if ((int) $ringkasan['total'] === 0): ?>
        <p class="kosong">Tidak ada transaksi pada periode ini.</p>
        <?php else: ?>
        <div class="tabel-scroll">
            <table>
                <thead>
                    <tr>
                        <th scope="col" class="tengah">No</th>
                        <th scope="col" class="kiri">Tanggal</th>
                        <th scope="col">Total Booking</th>
                        <th scope="col">Selesai</th>
                        <th scope="col">Dipesan</th>
                        <th scope="col">Batal</th>
                        <th scope="col">Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($rekapHarian as $baris): ?>
                    <tr>
                        <td class="tengah"><?php echo $no++; ?></td>
                        <td class="kiri"><?php echo h(date('d-m-Y', strtotime($baris['tanggal']))); ?></td>
                        <td><?php echo (int) $baris['total']; ?></td>
                        <td><?php echo (int) $baris['completed']; ?></td>
                        <td><?php echo (int) $baris['booked']; ?></td>
                        <td><?php echo (int) $baris['cancelled']; ?></td>
                        <td><?php echo h(formatRupiah((int) $baris['pendapatan'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row" colspan="2" class="kiri">Total / Grand Total</th>
                        <td><?php echo (int) $ringkasan['total']; ?></td>
                        <td><?php echo (int) $ringkasan['completed']; ?></td>
                        <td><?php echo (int) $ringkasan['booked']; ?></td>
                        <td><?php echo (int) $ringkasan['cancelled']; ?></td>
                        <td><?php echo h(formatRupiah((int) $ringkasan['pendapatan'])); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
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
