<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

if (!is_logged()) redirect("../auth/login.php");

if (!isset($_GET['id_jadwal'])) {
    echo "ID jadwal tidak ada";
    exit;
}

$id_jadwal = intval($_GET['id_jadwal']);
$sq = $koneksi->query("
    SELECT j.*, 
           k.nama AS nama_kereta,
           s1.nama_stasiun AS stasiun_awal,
           s2.nama_stasiun AS stasiun_akhir
    FROM jadwal j
    JOIN kereta k ON j.id_kereta = k.id_kereta
    JOIN stasiun s1 ON j.id_stasiun_awal = s1.id_stasiun
    JOIN stasiun s2 ON j.id_stasiun_akhir = s2.id_stasiun
    WHERE j.id_jadwal = $id_jadwal
");
$jadwal = $sq->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['lanjut'])) {
    $jumlah = intval($_POST['jumlah_penumpang']);
    $_SESSION['tmp_pesan'] = [
        'id_jadwal' => $id_jadwal,
        'jumlah_penumpang' => $jumlah
    ];
    header("Location: pilih_kursi.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemesanan Tiket</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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

        /* Styling khusus info perjalanan dari gambar */
        .card-info {
            border-left: 5px solid #0d6efd;
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
        }

        .btn-lanjut {
            background-color: var(--primary-bg);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            padding: 12px 25px;
            color: white;
            transition: 0.3s;
        }

        .btn-lanjut:hover {
            background-color: #3b2db0;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(72, 52, 212, 0.3);
            color: white;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#"><i class="bi bi-train-front me-2"></i>SISTEM KERETA</a>
            <div class="ms-auto">
                <a href="cari_jadwal.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="section-header mb-4">
            <h2 class="fw-bold m-0">Konfirmasi Pemesanan</h2>
            <p class="text-muted m-0">Detail perjalanan dan jumlah penumpang</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card card-custom p-4">
                    <h5 class="fw-bold mb-4"><i class="bi bi-info-circle me-2 text-primary"></i>Informasi Kereta</h5>
                    <div class="card-info mb-4">
                        <div class="row">
                            <div class="col-md-6">
                                <small class="text-muted d-block">Nama Kereta</small>
                                <span class="fw-bold fs-5"><?= $jadwal['nama_kereta'] ?></span>
                            </div>
                            <div class="col-md-6">
                                <small class="text-muted d-block">Tanggal Keberangkatan</small>
                                <span class="fw-bold fs-5"><?= date('d F Y', strtotime($jadwal['tanggal'])) ?></span>
                            </div>
                        </div>
                        <hr>
                        <div class="row align-items-center">
                            <div class="col-5">
                                <small class="text-muted d-block">Asal</small>
                                <span class="fw-bold"><?= $jadwal['stasiun_awal'] ?></span>
                                <div class="text-primary fw-bold fs-4"><?= substr($jadwal['jam_berangkat'], 0, 5) ?></div>
                            </div>
                            <div class="col-2 text-center">
                                <i class="bi bi-arrow-right fs-3 text-muted"></i>
                            </div>
                            <div class="col-5">
                                <small class="text-muted d-block">Tujuan</small>
                                <span class="fw-bold"><?= $jadwal['stasiun_akhir'] ?></span>
                                <div class="text-primary fw-bold fs-4"><?= substr($jadwal['jam_sampai'], 0, 5) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-custom p-4">
                    <h5 class="fw-bold mb-4"><i class="bi bi-people me-2 text-primary"></i>Penumpang</h5>
                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label small fw-bold">Jumlah Penumpang</label>
                            <input type="number" name="jumlah_penumpang" class="form-control" min="1" max="10" value="1" required>
                            <div class="form-text mt-2 text-muted">
                                * Maksimal pemesanan 10 kursi per transaksi.
                            </div>
                        </div>
                        
                        <div class="bg-light p-3 rounded-3 mb-4 text-center">
                            <small class="text-muted d-block">Harga per Kursi</small>
                            <h4 class="fw-bold text-success mb-0">Rp <?= number_format($jadwal['harga'], 0, ',', '.') ?></h4>
                        </div>

                        <button type="submit" name="lanjut" class="btn btn-lanjut w-100">
                            Pilih Kursi <i class="bi bi-chevron-right ms-2"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>