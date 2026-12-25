<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Hanya PETUGAS yang bisa akses
if (!is_logged() || !is_petugas()) {
    redirect("../auth/login.php");
}

// Ambil id pemesanan dari GET
$id = isset($_GET['id_pemesanan']) ? (int) $_GET['id_pemesanan'] : 0;

// Ambil data pemesanan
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
$res = $stmt->get_result();
$pemesanan = $res->fetch_assoc();

// Jika tidak ada data kembali ke dashboard petugas
if (!$pemesanan) {
    redirect("petugasdashboard.php");
}

// Ambil detail penumpang
$det = $koneksi->query("SELECT dp.*, pen.nama AS nama_penumpang
                        FROM detail_pemesanan dp
                        JOIN penumpang pen ON dp.id_penumpang = pen.id_penumpang
                        WHERE dp.id_pemesanan = '$id'");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pemesanan - SISTEM KERETA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-bg: #ffcc00; /* Kuning Utama */
            --dark-color: #1e1e24; /* Hitam Komponen */
            --secondary-bg: #f4f5f7; /* Abu-abu Terang Background */
        }
        body { 
            background-color: var(--secondary-bg); 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            color: #2d3436;
        }
        
        /* Navbar Styling */
        .navbar { 
            background: var(--dark-color) !important;
            padding: 1rem 0; 
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15); 
        }
        .navbar-brand {
            font-weight: 700;
            letter-spacing: 1px;
            color: var(--primary-bg) !important;
        }

        /* Card & UI Elements */
        .card-custom { 
            border: none; 
            border-radius: 16px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.04); 
            background: #ffffff;
        }
        .section-header {
            border-left: 5px solid var(--primary-bg);
            padding-left: 15px;
        }
        .info-label {
            font-weight: 600;
            color: #636e72;
        }

        /* Table Styling Desktop */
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
            border-bottom: 1px solid #f1f2f6;
        }
        .badge-status { 
            padding: 6px 12px; 
            border-radius: 8px; 
            font-weight: 600; 
            font-size: 0.8rem;
            display: inline-block;
        }

        /* ==========================================
           RESPONSIVE STYLE UNTUK LAYAR HP (MOBILE)
           ========================================== */
        @media (max-width: 768px) {
            body {
                font-size: 14px;
            }
            .container {
                padding-left: 16px;
                padding-right: 16px;
            }
            .section-header {
                border-left: 4px solid var(--primary-bg);
                padding-left: 10px;
                width: 100%;
            }
            .card-custom {
                border-radius: 12px;
            }
            .action-buttons {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
            .action-buttons .btn {
                width: 100% !important;
                padding: 12px;
            }

            /* STRUKTUR TABEL MOBILE BERUBAH JADI KARTU */
            .table-responsive {
                border: none;
            }
            .table, .table thead, .table tbody, .table tr, .table td {
                display: block;
                width: 100%;
            }
            .table thead {
                display: none;
            }
            .table tbody tr {
                background: #ffffff;
                border-bottom: 8px solid #f0f2f5; 
                padding: 16px;
            }
            .table tbody tr:last-child {
                border-bottom: none;
            }
            .table tbody td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                text-align: right !important;
                padding: 10px 0;
                border-bottom: 1px dashed #f1f2f6;
                font-size: 0.9rem;
            }
            .table tbody td:last-child {
                border-bottom: none;
            }
            .table tbody td::before {
                content: attr(data-label);
                float: left;
                font-weight: 600;
                color: #8892b0;
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#"><i class="bi bi-shield-lock me-2"></i>DASHBOARD PETUGAS</a>
        <div class="ms-auto">
            <a href="../auth/logout.php" class="btn btn-outline-warning btn-sm fw-bold px-3">Logout</a>
        </div>
    </div>
</nav>

<div class="container my-4 my-md-5">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div class="section-header">
            <h2 class="fw-bold m-0 fs-3 fs-md-2">Detail Pemesanan</h2>
            <p class="text-muted m-0 small">ID Transaksi: #TRX-<?= htmlspecialchars($pemesanan['id_pemesanan']) ?></p>
        </div>
    </div>

    <div class="card card-custom mb-4">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <p class="mb-2"><span class="info-label">Pemesan:</span> <span class="ms-1"><?= htmlspecialchars($pemesanan['nama_user']) ?></span></p>
                    <p class="mb-2"><span class="info-label">Kereta:</span> <span class="ms-1"><?= htmlspecialchars($pemesanan['nama_kereta']) ?></span></p>
                    <p class="mb-2"><span class="info-label">Rute Perjalanan:</span> <span class="ms-1"><?= htmlspecialchars($pemesanan['st_awal']) ?> <i class="bi bi-arrow-right small text-muted mx-1"></i> <?= htmlspecialchars($pemesanan['st_akhir']) ?></span></p>
                    <p class="mb-0"><span class="info-label">Tanggal Keberangkatan:</span> <span class="ms-1"><?= date('d/m/Y', strtotime($pemesanan['tanggal'])) ?></span></p>
                </div>
                <div class="col-md-6">
                    <p class="mb-2"><span class="info-label">Jam Operasional:</span> <span class="ms-1"><?= htmlspecialchars(substr($pemesanan['jam_berangkat'], 0, 5)) ?> - <?= htmlspecialchars(substr($pemesanan['jam_sampai'], 0, 5)) ?></span></p>
                    <p class="mb-2"><span class="info-label">Jumlah Penumpang:</span> <span class="ms-1"><?= htmlspecialchars($pemesanan['jumlah_penumpang']) ?> Orang</span></p>
                    <p class="mb-2"><span class="info-label">Total Pembayaran:</span> <span class="ms-1 fw-bold text-dark">Rp <?= number_format($pemesanan['total_harga'], 0, ',', '.') ?></span></p>
                    <p class="mb-0"><span class="info-label">Status Transaksi:</span>
                        <span class="ms-1 badge-status <?= strtolower($pemesanan['status_pembayaran']) == 'lunas' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-dark' ?>">
                            <?= ucfirst($pemesanan['status_pembayaran']) ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <h5 class="fw-bold mb-3"><i class="bi bi-people-fill me-2"></i>Detail Penumpang</h5>
    <div class="card card-custom mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Kode Tiket</th>
                            <th>Nama Penumpang</th>
                            <th class="text-center">Status Cetak</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($det->num_rows > 0): ?>
                            <?php while($d = $det->fetch_assoc()): ?>
                                <tr>
                                    <td data-label="Kode Tiket" class="fw-bold text-primary"><?= htmlspecialchars($d['kode']) ?></td>
                                    <td data-label="Nama Penumpang" class="fw-bold"><?= htmlspecialchars($d['nama_passenger'] ?? $d['nama_penumpang']) ?></td>
                                    <td data-label="Status Cetak" class="text-center">
                                        <span class="badge-status <?= strtolower($d['status_cetak']) == 'sudah cetak' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                            <?= ucfirst($d['status_cetak']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">
                                    <i class="bi bi-clipboard-x d-block mb-2" style="font-size: 1.5rem;"></i>
                                    Tidak ada data penumpang
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="text-center action-buttons mt-4">
        <a href="petugasdashboard.php" class="btn btn-light rounded-3 border px-4 me-md-2">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
        </a>
        <a href="../user/cetak_tiket.php?id_pemesanan=<?= $pemesanan['id_pemesanan'] ?>" target="_blank" class="btn btn-success rounded-3 shadow-sm px-4">
            <i class="bi bi-printer me-1"></i> Cetak Tiket
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>