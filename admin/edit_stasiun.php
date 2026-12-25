<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Proteksi Halaman
if (!is_logged() || !is_admin()) {
    redirect("../auth/login.php");
}

// Ambil ID dari URL
if (!isset($_GET['id'])) {
    header("Location: stasiun.php");
    exit;
}

$id = intval($_GET['id']);

// Ambil data stasiun yang akan diedit
$query = $koneksi->prepare("SELECT * FROM stasiun WHERE id_stasiun = ?");
$query->bind_param("i", $id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows == 0) {
    header("Location: stasiun.php");
    exit;
}

$data = $result->fetch_assoc();

// Logika Update Data
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $namaStasiun = $koneksi->real_escape_string($_POST['nama_stasiun']);
    $kota        = $koneksi->real_escape_string($_POST['kota']);

    $sql = "UPDATE stasiun SET nama_stasiun = ?, kota = ? WHERE id_stasiun = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("ssi", $namaStasiun, $kota, $id);

    if ($stmt->execute()) {
        header("Location: stasiun.php?pesan=update_berhasil");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Stasiun - Sistem Kereta</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-bg: #4834d4;
            --secondary-bg: #f0f2f5;
            --accent-color: #f39c12; /* Warna kuning untuk edit */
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
            max-width: 600px;
            margin: auto;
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

        .btn-update {
            background-color: var(--primary-bg);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            padding: 12px;
            color: white;
            transition: 0.3s;
        }

        .btn-update:hover {
            background-color: #341f97;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(72, 52, 212, 0.3);
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
        <div class="container text-center">
            <a class="navbar-brand mx-auto" href="#"><i class="bi bi-train-front me-2"></i>SISTEM KERETA</a>
        </div>
    </nav>

    <div class="container my-5">
        <div class="text-center mb-5">
            <div class="section-header d-inline-block text-start">
                <h2 class="fw-bold m-0">Edit Data Stasiun</h2>
                <p class="text-muted m-0">Ubah informasi stasiun ID: #<?= $id ?></p>
            </div>
        </div>

        <div class="card card-custom">
            <div class="card-body p-4">
                <form method="post">
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-uppercase text-muted">Nama Stasiun</label>
                        <input name="nama_stasiun" class="form-control" 
                               value="<?= htmlspecialchars($data['nama_stasiun']) ?>" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-uppercase text-muted">Kota</label>
                        <input name="kota" class="form-control" 
                               value="<?= htmlspecialchars($data['kota']) ?>" required>
                    </div>

                    <div class="d-grid gap-2">
                        <button name="update" type="submit" class="btn btn-update">
                            <i class="bi bi-check2-circle me-2"></i> Simpan Perubahan
                        </button>
                        <a href="stasiun.php" class="btn btn-light rounded-3 text-muted">
                            Batal & Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>