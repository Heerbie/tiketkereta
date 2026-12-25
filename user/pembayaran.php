<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Proteksi halaman: cek login
if(!is_logged()) redirect("../auth/login.php");

// Cek ID Pesanan
if(!isset($_GET['id_pemesanan'])) {
    echo "ID Pesanan hilang"; 
    exit; 
}

$id_pemesanan = intval($_GET['id_pemesanan']);

// Ambil Detail Pesanan
$stmt = $koneksi->prepare("
    SELECT p.*, j.tanggal, j.jam_berangkat, k.nama AS nama_kereta, 
           s1.nama_stasiun AS stasiun_awal, s2.nama_stasiun AS stasiun_akhir
    FROM pemesanan p
    JOIN jadwal j ON p.id_jadwal = j.id_jadwal
    JOIN kereta k ON j.id_kereta = k.id_kereta
    JOIN stasiun s1 ON j.id_stasiun_awal = s1.id_stasiun
    JOIN stasiun s2 ON j.id_stasiun_akhir = s2.id_stasiun
    WHERE p.id_pemesanan = ?
");
$stmt->bind_param("i", $id_pemesanan);
$stmt->execute();
$res = $stmt->get_result();
$p = $res->fetch_assoc();

if(!$p) {
    die("Data pemesanan tidak ditemukan.");
}

// Logika Pembayaran
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bayar'])) {
    // Simulasi pembayaran sukses
    $koneksi->query("UPDATE pemesanan SET status_pembayaran = 'lunas' WHERE id_pemesanan = $id_pemesanan");
    header("Location: cetak_tiket.php?id_pemesanan=$id_pemesanan");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Pesanan - SISTEM KERETA</title>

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

        /* Navbar Styling (Sesuai kereta.php) */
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
            transition: all 0.3s;
        }
        .nav-link:hover { color: #fff !important; transform: translateY(-2px); }

        /* Card Custom Styling */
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
            font-size: 0.85rem;
            color: #636e72;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .info-value {
            font-weight: 700;
            color: #2d3436;
            margin-bottom: 15px;
        }

        .btn-pay {
            background-color: var(--accent-color);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            padding: 12px 24px;
            color: white;
            transition: 0.3s;
        }

        .btn-pay:hover {
            background-color: #009476;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 184, 148, 0.3);
            color: white;
        }

        .badge-status {
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 700;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="bi bi-train-front me-2"></i>SISTEM KERETA</a>
            <div class="collapse navbar-collapse" id="navbarNav">
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="section-header mb-4">
            <h2 class="fw-bold m-0">Ringkasan Pembayaran</h2>
            <p class="text-muted m-0">Selesaikan pembayaran untuk mendapatkan tiket</p>
        </div>

        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card card-custom">
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-label">ID PEMESANAN</div>
                                <div class="info-value text-primary">#PMSN-<?= htmlspecialchars($id_pemesanan) ?></div>
                                
                                <div class="info-label">NAMA KERETA</div>
                                <div class="info-value"><?= htmlspecialchars($p['nama_kereta']) ?></div>
                                
                                <div class="info-label">RUTE PERJALANAN</div>
                                <div class="info-value">
                                    <?= htmlspecialchars($p['stasiun_awal']) ?> 
                                    <i class="bi bi-arrow-right mx-1 text-muted"></i> 
                                    <?= htmlspecialchars($p['stasiun_akhir']) ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-label">WAKTU KEBERANGKATAN</div>
                                <div class="info-value">
                                    <i class="bi bi-calendar3 me-1"></i> <?= htmlspecialchars($p['tanggal']) ?> | 
                                    <i class="bi bi-clock me-1"></i> <?= htmlspecialchars($p['jam_berangkat']) ?>
                                </div>

                                <div class="info-label">JUMLAH PENUMPANG</div>
                                <div class="info-value"><?= htmlspecialchars($p['jumlah_penumpang']) ?> Orang</div>

                                <div class="info-label">STATUS PEMBAYARAN</div>
                                <div class="mb-3">
                                    <?php if($p['status_pembayaran'] == 'lunas'): ?>
                                        <span class="badge bg-success badge-status text-uppercase">
                                            <i class="bi bi-check-circle-fill me-1"></i> Lunas
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark badge-status text-uppercase">
                                            <i class="bi bi-hourglass-split me-1"></i> Menunggu Pembayaran
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4" style="border-top: 2px dashed #e0e0e0;">

                        <div class="d-flex justify-content-between align-items-center bg-light p-4 rounded-4">
                            <div>
                                <span class="text-muted fw-bold">TOTAL BAYAR</span>
                                <h3 class="fw-bold m-0 text-dark">Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></h3>
                            </div>
                            
                            <div class="text-end">
                                <?php if ($p['status_pembayaran'] != 'lunas') : ?>
                                    <form method="post">
                                        <button type="submit" name="bayar" class="btn btn-pay">
                                            <i class="bi bi-credit-card-2-back me-2"></i> Bayar Sekarang (Simulasi)
                                        </button>
                                    </form>
                                <?php else : ?>
                                    <a href="cetak_tiket.php?id_pemesanan=<?= $id_pemesanan ?>" class="btn btn-primary rounded-3 fw-bold px-4 py-2">
                                        <i class="bi bi-printer me-2"></i> Cetak Tiket
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4 text-center">
                    <a href="pesan.php" class="text-muted text-decoration-none small">
                        <i class="bi bi-chevron-left"></i> Kembali ke Riwayat Pemesanan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>