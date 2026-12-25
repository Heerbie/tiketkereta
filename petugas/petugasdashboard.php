<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Hanya petugas yang bisa akses
if (!is_logged() || !is_petugas()) {
    redirect("../auth/login.php");
}

// Ambil keyword pencarian (kode tiket)
$keyword = trim($_GET['keyword'] ?? '');

// Query Utama: Ambil data pemesanan
$sql = "SELECT p.*, u.nama AS nama_user, j.tanggal, j.jam_berangkat, j.jam_sampai, k.nama AS nama_kereta
        FROM pemesanan p
        JOIN user u ON p.id_user = u.id_user
        JOIN jadwal j ON p.id_jadwal = j.id_jadwal
        JOIN kereta k ON j.id_kereta = k.id_kereta";

// Filter pencarian berdasarkan kode tiket di tabel detail_pemesanan
if ($keyword !== '') {
    $sql .= " WHERE EXISTS (
                SELECT 1 FROM detail_pemesanan d
                WHERE d.id_pemesanan = p.id_pemesanan AND d.kode LIKE ?
              )";
}

$sql .= " ORDER BY p.id_pemesanan DESC";
$stmt = $koneksi->prepare($sql);

if ($keyword !== '') {
    $like = "%$keyword%";
    $stmt->bind_param("s", $like);
}

$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Petugas - SISTEM KERETA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-bg: #ffcc00; /* Kuning Utama */
            --dark-color: #1e1e24; /* Hitam Komponen */
            --secondary-bg: #f4f5f7; /* Abu-abu Terang Background */
            --border-color: #e2e8f0;
        }
        body { 
            background-color: var(--secondary-bg); 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            color: #2d3436;
        }
        
        /* Navbar Styling */
        .navbar { 
            background: var(--dark-color) !important; /* Navbar Hitam */
            padding: 1rem 0; 
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15); 
        }
        .navbar-brand {
            font-weight: 700;
            letter-spacing: 1px;
            color: var(--primary-bg) !important; /* Text Logo Kuning */
        }
        .navbar-brand i {
            color: var(--primary-bg);
        }

        /* Card & UI Elements */
        .card-custom { 
            border: none; 
            border-radius: 16px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.04); 
            background: #ffffff;
        }
        .section-header {
            border-left: 5px solid var(--primary-bg); /* Garis Samping Kuning */
            padding-left: 15px;
        }

        /* Form Styling */
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
        }
        .form-control:focus {
            box-shadow: 0 0 0 3px rgba(255, 204, 0, 0.2);
            border-color: var(--primary-bg);
        }
        .btn-search {
            background-color: var(--dark-color);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            padding: 12px;
            color: var(--primary-bg);
            transition: 0.3s;
        }
        .btn-search:hover {
            background-color: #000000;
            color: #ffffff;
            transform: translateY(-2px);
        }

        /* Table Styling Desktop */
        .table {
            margin-bottom: 0;
        }
        .table thead th {
            background-color: #f8f9fa; /* Abu-abu Header */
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
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            }
            .card-search .card-body {
                padding: 16px !important;
            }

            /* STRUKTUR TABEL TRANSFORMASI MENJADI KARTU */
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
                position: relative;
            }
            .table tbody tr:last-child {
                border-bottom: none;
            }
            .table tbody td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                text-align: right !important;
                padding: 8px 0;
                border-bottom: 1px dashed #f1f2f6;
                font-size: 0.9rem;
            }
            .table tbody td:last-child {
                border-bottom: none;
                padding-top: 12px;
                justify-content: center;
                width: 100%;
            }
            .table tbody td::before {
                content: attr(data-label);
                float: left;
                font-weight: 600;
                color: #8892b0;
                text-transform: sans-serif;
                font-size: 0.8rem;
                text-align: left;
            }
            .table tbody td .fw-bold {
                font-size: 0.95rem;
            }
            .table tbody td .btn-group {
                width: 100%;
                display: flex;
                gap: 8px;
            }
            .table tbody td .btn-group .btn {
                flex: 1;
                padding: 10px;
                font-size: 1rem;
                border-radius: 8px !important;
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
            <h2 class="fw-bold m-0 fs-3 fs-md-2">Daftar Pemesanan Terbaru</h2>
            <p class="text-muted m-0 small">Kelola data perjalanan dan cetak tiket penumpang</p>
        </div>
    </div>

    <div class="card card-custom mb-4 card-search">
        <div class="card-body p-4">
            <form action="" method="get" class="row g-3 align-items-end">
                <div class="col-md-9">
                    <label class="form-label small fw-bold">Cari Kode Tiket</label>
                    <input type="text" name="keyword" class="form-control" placeholder="Masukkan Kode Tiket..." value="<?= htmlspecialchars($keyword) ?>">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-search w-100">
                        <i class="bi bi-search me-2"></i> Cari Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-custom">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Kode Tiket</th>
                            <th>Pelanggan</th>
                            <th>Kereta</th>
                            <th class="text-center">Jadwal</th>
                            <th class="text-center">Pnp</th>
                            <th class="text-end">Total</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($res->num_rows > 0): ?>
                            <?php while ($r = $res->fetch_assoc()): 
                                $id_p = $r['id_pemesanan'];
                                $q_kode = $koneksi->query("SELECT kode FROM detail_pemesanan WHERE id_pemesanan = $id_p LIMIT 1");
                                $data_kode = $q_kode->fetch_assoc();
                                $kode_display = $data_kode['kode'] ?? '-';
                            ?>
                                <tr>
                                    <td data-label="Kode Tiket" class="fw-bold text-primary"><?= htmlspecialchars($kode_display) ?></td>
                                    <td data-label="Pelanggan">
                                        <div class="fw-bold"><?= htmlspecialchars($r['nama_user']) ?></div>
                                        <small class="text-muted">ID: #TRX-<?= htmlspecialchars($r['id_pemesanan']) ?></small>
                                    </td>
                                    <td data-label="Kereta"><?= htmlspecialchars($r['nama_kereta']) ?></td>
                                    <td data-label="Jadwal" class="text-center">
                                        <div class="small fw-bold"><?= date('d/m/Y', strtotime($r['tanggal'])) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars(substr($r['jam_berangkat'], 0, 5)) ?> - <?= htmlspecialchars(substr($r['jam_sampai'], 0, 5)) ?></div>
                                    </td>
                                    <td data-label="Jumlah Pnp" class="text-center"><?= $r['jumlah_penumpang'] ?> Orang</td>
                                    <td data-label="Total Harga" class="text-end fw-bold text-dark">Rp <?= number_format($r['total_harga'], 0, ',', '.') ?></td>
                                    <td data-label="Status" class="text-center">
                                        <?php if (strtolower($r['status_pembayaran']) == 'lunas'): ?>
                                            <span class="badge-status bg-success-subtle text-success">Lunas</span>
                                        <?php else: ?>
                                            <span class="badge-status bg-warning-subtle text-dark">Belum Bayar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Aksi" class="text-center">
                                        <div class="btn-group gap-1">
                                            <a href="detail_tiket.php?id_pemesanan=<?= $r['id_pemesanan'] ?>" class="btn btn-outline-info rounded-2 btn-sm" title="Detail">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="../user/cetak_tiket.php?id_pemesanan=<?= $r['id_pemesanan'] ?>" target="_blank" class="btn btn-outline-success rounded-2 btn-sm" title="Cetak">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="bi bi-clipboard-x text-muted d-block mb-2" style="font-size: 2rem;"></i>
                                    <span class="text-muted">Data tidak ditemukan</span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>