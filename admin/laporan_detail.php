<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Proteksi Halaman: Hanya admin & petugas yang bisa akses
if (!is_logged() || (!is_admin() && !is_petugas())) {
    redirect("../auth/login.php");
}

$id = (int) $_GET['id'];

// ==========================================
// LOGIKA FITUR: Manual Update Status Cetak
// ==========================================
if (isset($_GET['aksi']) && $_GET['aksi'] == 'toggle_cetak' && isset($_GET['id_detail'])) {
    $id_detail = (int)$_GET['id_detail'];
    $status_sekarang = $_GET['status_sekarang'];
    $status_baru = ($status_sekarang == 'sudah cetak') ? 'belum cetak' : 'sudah cetak';

    $stmt_update = $koneksi->prepare("UPDATE detail_pemesanan SET status_cetak = ? WHERE id_detail_pemesanan = ?");
    $stmt_update->bind_param("si", $status_baru, $id_detail);
    
    if ($stmt_update->execute()) {
        // PERBAIKAN: Dialihkan kembali ke laporan_detail.php sesuai nama file baru
        echo "<script>alert('Status cetak tiket berhasil diperbarui!'); window.location='laporan_detail.php?id=$id';</script>";
        exit;
    }
}

// Query Detail Pemesanan Utama
$sql = "SELECT p.*, u.nama AS nama_user, j.tanggal, j.jam_berangkat, j.jam_sampai, 
               k.nama AS nama_kereta, sa.nama_stasiun AS st_awal, sb.nama_stasiun AS st_akhir
        FROM pemesanan p
        JOIN user u ON p.id_user = u.id_user
        JOIN jadwal j ON p.id_jadwal = j.id_jadwal
        JOIN kereta k ON j.id_kereta = k.id_kereta
        JOIN stasiun sa ON j.id_stasiun_awal = sa.id_stasiun
        JOIN stasiun sb ON j.id_stasiun_akhir = sb.id_stasiun
        WHERE p.id_pemesanan = ?";

$stmt = $koneksi->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$pemesanan = $stmt->get_result()->fetch_assoc();

// Query Detail Penumpang
$det = $koneksi->query("SELECT dp.*, pen.nama AS nama_penumpang 
                        FROM detail_pemesanan dp
                        JOIN penumpang pen ON dp.id_penumpang = pen.id_penumpang
                        WHERE dp.id_pemesanan = $id");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pemesanan - #<?= $id ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-bg: #4834d4;
            --secondary-bg: #f0f2f5;
            --accent-color: #00b894;
        }

        body {
            background-color: var(--secondary-bg);
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #2d3436;
        }

        .navbar {
            background: var(--primary-bg) !important;
            padding: 1rem 0;
            box-shadow: 0 4px 15px rgba(72, 52, 212, 0.2);
        }

        .card-custom {
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
            background: #ffffff;
        }

        .section-header {
            border-left: 5px solid var(--primary-bg);
            padding-left: 15px;
        }

        .info-label {
            font-weight: 700;
            color: #636e72;
            font-size: 0.85rem;
            text-transform: uppercase;
            display: block;
            margin-bottom: 2px;
        }

        .info-value {
            font-weight: 500;
            color: #2d3436;
            margin-bottom: 15px;
            display: block;
        }

        .badge-status {
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.85rem;
        }

        .table thead th {
            background-color: #f8f9fa;
            color: #636e72;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 1.25rem;
            border: none;
        }

        .table tbody td {
            padding: 1.25rem;
            vertical-align: middle;
        }

        @media print {
            .no-print { display: none !important; }
            body { background: #fff; }
            .card-custom { box-shadow: none; border: 1px solid #eee; }
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm no-print">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#"><i class="bi bi-train-front me-2"></i>SISTEM KERETA</a>
        </div>
    </nav>

    <div class="container my-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div class="section-header">
                <h2 class="fw-bold m-0">Detail Pemesanan</h2>
                <p class="text-muted m-0">ID Transaksi: #TRX-<?= $id ?></p>
            </div>
            <div class="no-print">
                <button onclick="window.print()" class="btn btn-success rounded-3 shadow-sm me-2">
                    <i class="bi bi-printer me-1"></i> Cetak Detail
                </button>
                <a href="laporan.php" class="btn btn-outline-secondary rounded-3 border">
                    Kembali ke Laporan
                </a>
            </div>
        </div>

        <div class="card card-custom mb-4">
            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-md-4">
                        <span class="info-label">Pemesanan Atas Nama:</span>
                        <span class="info-value fs-5 fw-bold"><?= htmlspecialchars($pemesanan['nama_user']) ?></span>
                        
                        <span class="info-label">Nama Kereta:</span>
                        <span class="info-value"><?= htmlspecialchars($pemesanan['nama_kereta']) ?></span>
                    </div>
                    <div class="col-md-4 border-start ps-md-4">
                        <span class="info-label">Rute Perjalanan:</span>
                        <span class="info-value fw-bold text-primary">
                            <?= htmlspecialchars($pemesanan['st_awal']) ?> <i class="bi bi-arrow-right"></i> <?= htmlspecialchars($pemesanan['st_akhir']) ?>
                        </span>
                        
                        <span class="info-label">Tanggal & Jam:</span>
                        <span class="info-value">
                            <?= date('d M Y', strtotime($pemesanan['tanggal'])) ?> | <?= substr($pemesanan['jam_berangkat'], 0, 5) ?> - <?= substr($pemesanan['jam_sampai'], 0, 5) ?>
                        </span>
                    </div>
                    <div class="col-md-4 border-start ps-md-4">
                        <span class="info-label">Total Pembayaran:</span>
                        <span class="info-value fs-5 fw-bold text-dark">Rp <?= number_format($pemesanan['total_harga'], 0, ',', '.') ?></span>
                        
                        <span class="info-label">Status Pembayaran:</span>
                        <div class="mt-2">
                            <?php if ($pemesanan['status_pembayaran'] == 'lunas') : ?>
                                <span class="badge-status bg-success-subtle text-success border border-success">
                                    <i class="bi bi-check-circle-fill me-1"></i> LUNAS
                                </span>
                            <?php else : ?>
                                <span class="badge-status bg-warning-subtle text-dark border border-warning">
                                    <i class="bi bi-clock-fill me-1"></i> PENDING
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <h5 class="fw-bold mb-3"><i class="bi bi-people-fill me-2 text-primary"></i>Daftar Penumpang</h5>
        <div class="card card-custom">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th width="200">Kode Tiket</th>
                                <th>Nama Penumpang</th>
                                <th class="text-center" width="180">Status Cetak</th>
                                <th class="text-center no-print" width="180">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($d = $det->fetch_assoc()) : ?>
                                <tr>
                                    <td class="fw-bold text-primary"><?= htmlspecialchars($d['kode']) ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($d['nama_penumpang']) ?></td>
                                    <td class="text-center">
                                        <?php if ($d['status_cetak'] == 'sudah cetak') : ?>
                                            <span class="badge bg-success rounded-pill px-3">Sudah Cetak</span>
                                        <?php else : ?>
                                            <span class="badge bg-danger rounded-pill px-3">Belum Cetak</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center no-print">
                                        <a href="?id=<?= $id ?>&aksi=toggle_cetak&id_detail=<?= $d['id_detail_pemesanan'] ?>&status_sekarang=<?= $d['status_cetak'] ?>" 
                                           class="btn btn-sm <?= $d['status_cetak'] == 'sudah cetak' ? 'btn-outline-danger' : 'btn-outline-success' ?> rounded-2">
                                            <i class="bi bi-arrow-left-right me-1"></i> Ubah Status
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>