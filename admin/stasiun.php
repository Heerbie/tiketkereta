<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Proteksi Halaman: Hanya admin yang bisa akses
if (!is_logged() || !is_admin()) {
    redirect("../auth/login.php");
}

// ====== Proses Tambah Stasiun ======
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $namaStasiun = $koneksi->real_escape_string($_POST['nama_stasiun']);
    $kota        = $koneksi->real_escape_string($_POST['kota']);

    $sql = "INSERT INTO stasiun (nama_stasiun, kota) VALUES (?, ?)";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("ss", $namaStasiun, $kota);
    $stmt->execute();

    header("Location: stasiun.php");
    exit;
}

// ====== Proses Hapus Stasiun ======
if (isset($_GET['delete_id'])) {
    $deleteId = $_GET['delete_id'];
    $sql = "DELETE FROM stasiun WHERE id_stasiun = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("i", $deleteId);
    $stmt->execute();

    header("Location: stasiun.php");
    exit;
}

// ====== Proses Edit Stasiun ======
if (isset($_POST['edit'])) {
    $idStasiun   = intval($_POST['id_stasiun']);
    $namaStasiun = $koneksi->real_escape_string($_POST['nama_stasiun']);
    $kota        = $koneksi->real_escape_string($_POST['kota']);

    $sql = "UPDATE stasiun SET nama_stasiun = ?, kota = ? WHERE id_stasiun = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("ssi", $namaStasiun, $kota, $idStasiun);
    $stmt->execute();

    header("Location: stasiun.php");
    exit;
}

// Ambil Data Stasiun
$res = $koneksi->query("SELECT * FROM stasiun ORDER BY id_stasiun DESC");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Stasiun - Sistem Kereta</title>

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

        .navbar-brand { font-weight: 700; letter-spacing: 1px; }

        .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 500;
            margin: 0 10px;
            transition: 0.3s;
        }

        .nav-link:hover, .nav-link.active { color: #fff !important; transform: translateY(-2px); }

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

        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
        }

        .btn-add {
            background-color: var(--accent-color);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            padding: 12px;
            color: white;
            transition: 0.3s;
        }

        .btn-add:hover {
            background-color: #009476;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 184, 148, 0.3);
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
            border-bottom: 1px solid #f1f2f6;
        }

        .btn-action {
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 0.85rem;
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
                    <li class="nav-item"><a class="nav-link" href="jadwal.php">Jadwal</a></li>
                    <li class="nav-item"><a class="nav-link active" href="stasiun.php">Stasiun</a></li>
                    <li class="nav-item"><a class="nav-link" href="laporan.php">Laporan</a></li>
                    <li class="nav-item">
                        <a class="nav-link text-warning fw-bold" href="../auth/logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div class="section-header">
                <h2 class="fw-bold m-0">Data Stasiun</h2>
                <p class="text-muted m-0">Kelola daftar stasiun kereta api</p>
            </div>
        </div>

        <div class="card card-custom mb-4">
            <div class="card-body p-4">
                <h5 class="card-title mb-3 fw-bold"><i class="bi bi-plus-circle me-2 text-success"></i>Tambah Stasiun Baru</h5>
                <form method="post" class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Nama Stasiun</label>
                        <input name="nama_stasiun" class="form-control" placeholder="Contoh: Gambir" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Kota</label>
                        <input name="kota" class="form-control" placeholder="Contoh: Jakarta" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button name="tambah" class="btn btn-add w-100">
                            <i class="bi bi-plus-lg me-2"></i> Tambah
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
                                <th class="text-center" width="80">ID</th>
                                <th>Nama Stasiun</th>
                                <th>Kota</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($res->num_rows > 0) : ?>
                                <?php while ($r = $res->fetch_assoc()) : ?>
                                    <tr>
                                        <td class="text-center fw-bold text-muted"><?= $r['id_stasiun'] ?></td>
                                        <td class="fw-bold"><?= htmlspecialchars($r['nama_stasiun']) ?></td>
                                        <td><i class="bi bi-geo-alt me-1 text-danger"></i> <?= htmlspecialchars($r['kota']) ?></td>
                                        <td class="text-center">
                                            <a href="edit_stasiun.php?id=<?= $r['id_stasiun'] ?>" class="btn btn-sm btn-outline-warning btn-action me-1">
                                                <i class="bi bi-pencil-square"></i> Edit
                                            </a>
                                            <a href="stasiun.php?delete_id=<?= $r['id_stasiun'] ?>" 
                                               onclick="return confirm('Yakin hapus stasiun ini?')" 
                                               class="btn btn-sm btn-outline-danger btn-action">
                                                <i class="bi bi-trash"></i> Hapus
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5">
                                        <i class="bi bi-geo text-muted d-block mb-2" style="font-size: 2rem;"></i>
                                        <span class="text-muted">Belum ada data stasiun</span>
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