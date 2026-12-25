<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Proteksi Halaman: Hanya admin & petugas yang bisa akses
if (!is_logged() || (!is_admin() && !is_petugas())) {
    redirect("../auth/login.php");
}

// Ambil parameter filter kode jika ada (opsional, agar hasil cetak sinkron dengan pencarian)
$kode = isset($_GET['kode']) ? $koneksi->real_escape_string($_GET['kode']) : '';

$sql = "SELECT p.*, u.nama AS nama_user, j.tanggal, j.jam_berangkat, j.jam_sampai, k.nama AS nama_kereta, MIN(dp.kode) AS kode_tiket
        FROM pemesanan p
        JOIN user u ON p.id_user = u.id_user
        JOIN jadwal j ON p.id_jadwal = j.id_jadwal
        JOIN kereta k ON j.id_kereta = k.id_kereta
        LEFT JOIN detail_pemesanan dp ON p.id_pemesanan = dp.id_pemesanan";

if ($kode !== '') {
    $sql .= " WHERE dp.kode = '$kode'";
}

$sql .= " GROUP BY p.id_pemesanan ORDER BY p.id_pemesanan DESC";
$res = $koneksi->query($sql);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Pembelian Tiket</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #000;
            background-color: #fff;
            font-size: 12px;
        }
        
        .cetak-header {
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 25px;
        }

        .table th {
            background-color: #f8f9fa !important;
            color: #000 !important;
            border-top: 1px solid #000 !important;
            border-bottom: 2px solid #000 !important;
            text-transform: uppercase;
            font-size: 11px;
            font-weight: bold;
        }

        .table td {
            border-bottom: 1px solid #dee2e6 !important;
            vertical-align: middle;
        }

        .total-section {
            margin-top: 20px;
            font-size: 14px;
            font-weight: bold;
        }

        .ttd-container {
            margin-top: 50px;
            float: right;
            text-align: center;
            width: 250px;
        }

        /* Tombol melayang kontrol manual sebelum cetak */
        .no-print-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
                margin: 0;
            }
        }
    </style>
</head>

<body>

    <div class="no-print no-print-btn">
        <button onclick="window.print();" class="btn btn-primary shadow">
            <i class="btn-label">Cetak Ulang</i>
        </button>
        <button onclick="window.close();" class="btn btn-secondary shadow">
            Tutup Halaman
        </button>
    </div>

    <div class="container my-4">
        
        <div class="cetak-header text-center">
            <h3 class="fw-bold text-uppercase m-0">Sistem Kereta Api Indonesia</h3>
            <p class="m-0 text-muted">Laporan Resmi Transaksi dan Pemesanan Tiket Penumpang</p>
            <small class="text-secondary">Waktu Cetak: <?= date('d-m-Y H:i:s') ?> | Operator: <?= htmlspecialchars($_SESSION['nama'] ?? 'Petugas') ?></small>
        </div>

        <h5 class="fw-bold text-center text-uppercase mb-4">Daftar Transaksi Tiket</h5>

        <table class="table table-striped table-bordered align-middle">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">No</th>
                    <th style="width: 12%;">Kode Tiket</th>
                    <th style="width: 20%;">Nama Pemesan</th>
                    <th style="width: 15%;">Kereta</th>
                    <th class="text-center" style="width: 18%;">Tanggal & Jam</th>
                    <th class="text-center" style="width: 8%;">Pnp</th>
                    <th class="text-center" style="width: 12%;">Status</th>
                    <th class="text-end" style="width: 15%;">Total Harga</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                $grand_total = 0;
                $total_tiket_lunas = 0;

                if ($res->num_rows > 0) : 
                    while ($r = $res->fetch_assoc()) : 
                        $kodeTiket = !empty($r['kode_tiket']) ? $r['kode_tiket'] : '-';
                        
                        // Akumulasi total pendapatan jika statusnya lunas
                        if (strtolower($r['status_pembayaran']) == 'lunas') {
                            $grand_total += $r['total_harga'];
                            $total_tiket_lunas += $r['jumlah_penumpang'];
                        }
                ?>
                <tr>
                    <td class="text-center"><?= $no++; ?></td>
                    <td class="fw-bold text-dark"><?= htmlspecialchars($kodeTiket) ?></td>
                    <td>
                        <div class="fw-bold"><?= htmlspecialchars($r['nama_user']) ?></div>
                        <small class="text-muted">ID: #TRX-<?= htmlspecialchars($r['id_pemesanan']) ?></small>
                    </td>
                    <td><?= htmlspecialchars($r['nama_kereta']) ?></td>
                    <td class="text-center">
                        <div><?= htmlspecialchars($r['tanggal']) ?></div>
                        <small class="text-muted">
                            <?= htmlspecialchars(substr($r['jam_berangkat'], 0, 5)) ?> - <?= htmlspecialchars(substr($r['jam_sampai'], 0, 5)) ?>
                        </small>
                    </td>
                    <td class="text-center"><?= htmlspecialchars($r['jumlah_penumpang']) ?></td>
                    <td class="text-center text-uppercase">
                        <strong><?= htmlspecialchars($r['status_pembayaran']) ?></strong>
                    </td>
                    <td class="text-end fw-bold">
                        Rp <?= number_format($r['total_harga'], 0, ',', '.') ?>
                    </td>
                </tr>
                <?php 
                    endwhile; 
                ?>
                
                <tr class="table-light fw-bold">
                    <td colspan="5" class="text-end text-uppercase">Total Pendapatan (Lunas):</td>
                    <td class="text-center"><?= $total_tiket_lunas ?> Pnp</td>
                    <td></td>
                    <td class="text-end text-success" style="font-size: 13px;">
                        Rp <?= number_format($grand_total, 0, ',', '.') ?>
                    </td>
                </tr>

                <?php else : ?>
                <tr>
                    <td colspan="8" class="text-center py-4 text-muted">
                        Tidak ada data transaksi yang ditemukan.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="clearfix">
            <div class="ttd-container">
                <p class="mb-5">Surakarta, <?= date('d F Y') ?><br>Petugas Operasional,</p>
                <div class="mt-5"></div>
                <hr style="border-top: 1px solid #000; margin-bottom: 2px;">
                <p class="fw-bold text-uppercase m-0"><?= htmlspecialchars($_SESSION['nama'] ?? 'Nama Petugas') ?></p>
            </div>
        </div>

    </div>

    <script>
        window.addEventListener('DOMContentLoaded', (event) => {
            // Memberikan jeda 500ms agar style Bootstrap termuat sempurna sebelum dialog print muncul
            setTimeout(function() {
                window.print();
            }, 500);
        });
    </script>
</body>

</html>