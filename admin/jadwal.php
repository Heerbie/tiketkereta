<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$sql = "SELECT j.*, 
               k.nama AS nama_kereta,
               s1.nama_stasiun AS stasiun_awal,
               s2.nama_stasiun AS stasiun_akhir
        FROM jadwal j
        JOIN kereta k ON j.id_kereta = k.id_kereta
        JOIN stasiun s1 ON j.id_stasiun_awal = s1.id_stasiun
        JOIN stasiun s2 ON j.id_stasiun_akhir = s2.id_stasiun
        ORDER BY j.tanggal, j.jam_berangkat";
$jadwal = $koneksi->query($sql);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Jadwal Kereta</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --primary-bg: #4834d4;
            --secondary-bg: #f0f2f5;
            --accent-color: #0d6efd;
        }

        body {
            background-color: var(--secondary-bg);
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #2d3436;
        }

        /* Navbar Styling (Konsisten dengan kereta.php) */
        .navbar {
            background: var(--primary-bg) !important;
            padding: 1rem 0;
            box-shadow: 0 4px 15px rgba(72, 52, 212, 0.2);
        }

        .navbar-brand {
            font-weight: 700;
            letter-spacing: 1px;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 500;
            margin: 0 10px;
            transition: all 0.3s;
        }

        .nav-link:hover,
        .nav-link.active {
            color: #fff !important;
            transform: translateY(-2px);
        }

        /* Card & UI Elements */
        .card-custom {
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
            background: #ffffff;
            overflow: hidden;
        }

        .section-header {
            border-left: 5px solid var(--primary-bg);
            padding-left: 15px;
        }

        /* Table Styling */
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
            color: #444;
        }

        /* Badge Styling */
        .badge-time {
            background: #e8eaf6;
            color: var(--primary-bg);
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge-price {
            background-color: #e7f3ff;
            color: #0d6efd;
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 700;
        }

        .btn-add {
            background-color: var(--primary-bg);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            padding: 10px 20px;
            color: white;
            transition: 0.3s;
        }

        .btn-add:hover {
            background-color: #3a29b0;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(72, 52, 212, 0.3);
        }

        .btn-secondary-custom {
            background-color: #fff;
            color: #636e72;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 500;
            transition: 0.3s;
        }

        .btn-secondary-custom:hover {
            background-color: #f8f9fa;
            color: #2d3436;
        }

        /* Badge untuk Jam */
        .badge-time {
            background: #e8eaf6;
            color: var(--primary-bg);
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        /* Badge untuk Harga */
        .badge-price {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 700;
        }

        /* Style tombol aksi agar presisi */
        .btn-action {
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 0.8rem;
            transition: 0.2s;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="bi bi-train-front me-2"></i>SISTEM KERETA</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto text-center">
                    <li class="nav-item"><a class="nav-link" href="kereta.php">Kereta</a></li>
                    <li class="nav-item"><a class="nav-link active" href="jadwal.php">Jadwal</a></li>
                    <li class="nav-item"><a class="nav-link" href="stasiun.php">Stasiun</a></li>
                    <li class="nav-item"><a class="nav-link" href="laporan.php">Laporan</a></li>
                    <li class="nav-item"><a class="nav-link text-warning fw-bold" href="../auth/logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div class="section-header">
                <h2 class="fw-bold m-0">Data Jadwal Kereta</h2>
                <p class="text-muted m-0">Atur waktu keberangkatan dan rute perjalanan</p>
            </div>
            <a href="tambah_jadwal.php" class="btn btn-add">
                <i class="bi bi-plus-lg me-2"></i> Tambah Jadwal
            </a>
        </div>

        <div class="card card-custom">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th class="text-center" width="50">#</th>
                                <th>Kereta</th>
                                <th>Rute (Awal - Akhir)</th>
                                <th>Waktu Keberangkatan</th>
                                <th>Waktu Tiba</th>
                                <th>Tanggal</th>
                                <th>Harga Tiket</th>
                                <th class="text-center">Aksi Manajemen</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($jadwal->num_rows > 0): ?>
                            <?php $no=1; while($j = $jadwal->fetch_assoc()): ?>
                            <tr>
                                <td class="text-center fw-bold text-muted"><?= $no++ ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($j['nama_kereta']) ?></div>
                                    <small class="text-muted">ID: #JDW-<?= $j['id_jadwal'] ?></small>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-primary">
                                        <?= htmlspecialchars($j['stasiun_awal']) ?></div>
                                    <i class="bi bi-arrow-down small text-muted"></i>
                                    <div class="small fw-semibold text-success">
                                        <?= htmlspecialchars($j['stasiun_akhir']) ?></div>
                                </td>
                                <td>
                                    <span class="badge-time">
                                        <i class="bi bi-clock"></i> <?= date('H:i', strtotime($j['jam_berangkat'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-time">
                                        <i class="bi bi-clock-fill"></i> <?= date('H:i', strtotime($j['jam_sampai'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-medium"><?= date('d M Y', strtotime($j['tanggal'])) ?></div>
                                </td>
                                <td>
                                    <span class="badge-price">Rp <?= number_format($j['harga'], 0, ',', '.') ?></span>
                                </td>
                                <td class="text-center">
                                    <a href="edit_jadwal.php?id=<?= $j['id_jadwal'] ?>"
                                        class="btn btn-sm btn-outline-warning btn-action">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </a>

                                    <a href="hapus_jadwal.php?id=<?= $j['id_jadwal'] ?>"
                                        onclick="return confirm('Hapus jadwal kereta <?= $j['nama_kereta'] ?> tanggal <?= date('d M Y', strtotime($j['tanggal'])) ?>?')"
                                        class="btn btn-sm btn-outline-danger btn-action">
                                        <i class="bi bi-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5"> <i
                                        class="bi bi-calendar-x text-muted d-block mb-2" style="font-size: 2.5rem;"></i>
                                    <span class="text-muted">Belum ada jadwal perjalanan tersedia</span>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <a href="kereta.php" class="btn btn-secondary-custom">
                <i class="bi bi-arrow-left me-2"></i> Kembali ke Data Kereta
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>