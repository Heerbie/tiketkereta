<?php
session_start();
require_once "../config/koneksi.php";

// Pastikan hanya admin yang bisa akses
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// Cek apakah ada ID yang dikirim
if (!isset($_GET['id'])) {
    header("Location: jadwal.php");
    exit;
}

$id_jadwal = $_GET['id'];

// Ambil data jadwal yang akan diedit
$query_edit = $koneksi->query("SELECT * FROM jadwal WHERE id_jadwal = '$id_jadwal'");
$data = $query_edit->fetch_assoc();

if (!$data) {
    header("Location: jadwal.php");
    exit;
}

// Ambil data kereta dan stasiun untuk dropdown
$kereta = $koneksi->query("SELECT * FROM kereta ORDER BY nama ASC");
$stasiun = $koneksi->query("SELECT * FROM stasiun ORDER BY nama_stasiun ASC");

$success = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_kereta = $_POST['id_kereta'];
    $id_stasiun_awal = $_POST['id_stasiun_awal'];
    $id_stasiun_akhir = $_POST['id_stasiun_akhir'];
    $jam_berangkat = $_POST['jam_berangkat'];
    $jam_sampai = $_POST['jam_sampai'];
    $harga = $_POST['harga'];
    $tanggal = $_POST['tanggal'];

    // Logika Update
    $sql = "UPDATE jadwal SET 
            id_kereta = '$id_kereta', 
            id_stasiun_awal = '$id_stasiun_awal', 
            id_stasiun_akhir = '$id_stasiun_akhir', 
            jam_berangkat = '$jam_berangkat', 
            jam_sampai = '$jam_sampai', 
            harga = '$harga', 
            tanggal = '$tanggal' 
            WHERE id_jadwal = '$id_jadwal'";

    if ($koneksi->query($sql)) {
        $success = "Jadwal berhasil diperbarui!";
        // Refresh data terbaru setelah update
        $query_edit = $koneksi->query("SELECT * FROM jadwal WHERE id_jadwal = '$id_jadwal'");
        $data = $query_edit->fetch_assoc();
    } else {
        $error = "Gagal memperbarui jadwal: " . $koneksi->error;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Jadwal Kereta</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-bg: #4834d4;
            --secondary-bg: #f0f2f5;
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

        .navbar-brand { font-weight: 700; }

        .card-custom {
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            background: #ffffff;
            padding: 2rem;
        }

        .section-header {
            border-left: 5px solid var(--primary-bg);
            padding-left: 15px;
            margin-bottom: 2rem;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #444;
        }

        .form-control, .form-select {
            border-radius: 10px;
            padding: 10px 15px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-bg);
            box-shadow: 0 0 0 3px rgba(72, 52, 212, 0.1);
        }

        .btn-primary {
            background-color: var(--primary-bg);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            padding: 12px 25px;
            transition: 0.3s;
        }

        .btn-primary:hover {
            background-color: #3a29b0;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(72, 52, 212, 0.3);
        }

        .btn-secondary {
            background-color: #fff;
            color: #636e72;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 12px 25px;
            font-weight: 600;
        }

        .btn-secondary:hover {
            background-color: #f8f9fa;
            color: #2d3436;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="bi bi-train-front me-2"></i>SISTEM KERETA</a>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="kereta.php">Kereta</a></li>
                    <li class="nav-item"><a class="nav-link active" href="jadwal.php">Jadwal</a></li>
                    <li class="nav-item"><a class="nav-link" href="laporan.php">Laporan</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="section-header">
            <h2 class="fw-bold m-0">Edit Jadwal Kereta</h2>
            <p class="text-muted m-0">Perbarui informasi jadwal kereta di bawah ini</p>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="post" class="card-custom">
            <div class="mb-4">
                <label class="form-label">Kereta</label>
                <select name="id_kereta" class="form-select" required>
                    <option value="">-- Pilih Kereta --</option>
                    <?php while($k = $kereta->fetch_assoc()): ?>
                        <option value="<?= $k['id_kereta'] ?>" <?= ($k['id_kereta'] == $data['id_kereta']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="row">
                <div class="col-md-6 mb-4">
                    <label class="form-label">Stasiun Awal</label>
                    <select name="id_stasiun_awal" class="form-select" required>
                        <option value="">-- Pilih Stasiun Awal --</option>
                        <?php $stasiun->data_seek(0); while($s = $stasiun->fetch_assoc()): ?>
                            <option value="<?= $s['id_stasiun'] ?>" <?= ($s['id_stasiun'] == $data['id_stasiun_awal']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['nama_stasiun']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-4">
                    <label class="form-label">Stasiun Akhir</label>
                    <select name="id_stasiun_akhir" class="form-select" required>
                        <option value="">-- Pilih Stasiun Akhir --</option>
                        <?php $stasiun->data_seek(0); while($s = $stasiun->fetch_assoc()): ?>
                            <option value="<?= $s['id_stasiun'] ?>" <?= ($s['id_stasiun'] == $data['id_stasiun_akhir']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['nama_stasiun']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-4">
                    <label class="form-label">Jam Berangkat</label>
                    <input type="time" name="jam_berangkat" class="form-control" value="<?= $data['jam_berangkat'] ?>" required>
                </div>
                <div class="col-md-6 mb-4">
                    <label class="form-label">Jam Sampai</label>
                    <input type="time" name="jam_sampai" class="form-control" value="<?= $data['jam_sampai'] ?>" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-4">
                    <label class="form-label">Harga</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0">Rp</span>
                        <input type="number" name="harga" class="form-control" placeholder="0" value="<?= $data['harga'] ?>" required>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= $data['tanggal'] ?>" required>
                </div>
            </div>

            <div class="d-flex gap-2 pt-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-2"></i> Update Jadwal
                </button>
                <a href="jadwal.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-2"></i> Kembali
                </a>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>