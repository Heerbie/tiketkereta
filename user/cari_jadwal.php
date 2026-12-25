<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Proteksi Halaman (Sesuaikan dengan fungsi is_logged Anda)
if (!is_logged()) { redirect("../auth/login.php"); exit; }

$stasiun = $koneksi->query("SELECT * FROM stasiun ORDER BY nama_stasiun");
$res = null;

// JIKA USER MELAKUKAN FILTER PENCARIAN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cari'])) {
    $st_awal  = (int) $_POST['stasiun_awal'];
    $st_akhir = (int) $_POST['stasiun_akhir'];
    $tanggal  = $koneksi->real_escape_string($_POST['tanggal']);

    $sql = "SELECT j.*, k.nama AS nama_kereta, k.id_kereta, sa.nama_stasiun AS st_awal, sb.nama_stasiun AS st_akhir
            FROM jadwal j
            JOIN kereta k ON j.id_kereta = k.id_kereta
            JOIN stasiun sa ON j.id_stasiun_awal = sa.id_stasiun
            JOIN stasiun sb ON j.id_stasiun_akhir = sb.id_stasiun
            WHERE j.id_stasiun_awal = ? AND j.id_stasiun_akhir = ? AND j.tanggal = ?";
    
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("iis", $st_awal, $st_akhir, $tanggal);
    $stmt->execute();
    $res = $stmt->get_result();

// JIKA HALAMAN BARU DIBUKA (TAMPILKAN SEMUA JADWAL)
} else {
    $sql = "SELECT j.*, k.nama AS nama_kereta, k.id_kereta, sa.nama_stasiun AS st_awal, sb.nama_stasiun AS st_akhir
            FROM jadwal j
            JOIN kereta k ON j.id_kereta = k.id_kereta
            JOIN stasiun sa ON j.id_stasiun_awal = sa.id_stasiun
            JOIN stasiun sb ON j.id_stasiun_akhir = sb.id_stasiun
            ORDER BY j.tanggal ASC, j.jam_berangkat ASC";
            
    $res = $koneksi->query($sql);
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Jadwal Kereta</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">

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

        /* Navbar Styling */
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
        }

        .section-header {
            border-left: 5px solid var(--primary-bg);
            padding-left: 15px;
        }

        /* Form Styling */
        .form-control,
        .form-select {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
        }

        .form-control:focus,
        .form-select:focus {
            box-shadow: 0 0 0 3px rgba(72, 52, 212, 0.1);
            border-color: var(--primary-bg);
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
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 184, 148, 0.3);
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
        }

        .badge-info-custom {
            background: #e8eaf6;
            color: var(--primary-bg);
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .btn-action {
            border-radius: 8px;
            padding: 8px 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: 0.2s;
        }

        /* Tambahan CSS Khusus Responsif HP agar Lebih Aesthetic */
        @media (max-width: 768px) {
            .container {
                padding-left: 20px;
                padding-right: 20px;
            }
            .section-header h2 {
                font-size: 1.5rem;
            }
            .card-body {
                padding: 1.25rem !important;
            }
            /* Styling Visual Rute Kereta versi Mobile */
            .mobile-route-line {
                position: relative;
                padding-left: 20px;
                margin: 10px 0;
            }
            .mobile-route-line::before {
                content: '';
                position: absolute;
                left: 4px;
                top: 8px;
                bottom: 8px;
                width: 2px;
                background: #cbd5e1;
            }
            .route-dot {
                position: absolute;
                left: 0;
                width: 10px;
                height: 10px;
                border-radius: 50%;
                background: var(--primary-bg);
            }
            .route-dot.start { top: 4px; }
            .route-dot.end { bottom: 4px; background: var(--accent-color); }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="bi bi-train-front me-2"></i>SISTEM KERETA</a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto text-center py-2 py-lg-0">
                    <li class="nav-item"><a class="nav-link active" href="cari_jadwal.php">Jadwal</a></li>
                    <li class="nav-item mt-2 mt-lg-0"><a class="nav-link text-warning fw-bold" href="../auth/logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-4 my-md-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div class="section-header">
                <h2 class="fw-bold m-0">Cari Jadwal</h2>
                <p class="text-muted m-0 small">Cari rute perjalanan dan pesan tiket</p>
            </div>
        </div>

        <div class="card card-custom mb-4">
            <div class="card-body p-4">
                <h5 class="card-title mb-3 fw-bold"><i class="bi bi-search me-2 text-primary"></i>Filter Perjalanan</h5>
                <form method="post" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Stasiun Asal</label>
                        <select name="stasiun_awal" class="form-select" required>
                            <option value="">-- Pilih Asal --</option>
                            <?php while($s = $stasiun->fetch_assoc()): ?>
                            <option value="<?= $s['id_stasiun'] ?>"><?= $s['nama_stasiun'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Stasiun Tujuan</label>
                        <select name="stasiun_akhir" class="form-select" required>
                            <option value="">-- Pilih Tujuan --</option>
                            <?php $stasiun->data_seek(0); while($s = $stasiun->fetch_assoc()): ?>
                            <option value="<?= $s['id_stasiun'] ?>"><?= $s['nama_stasiun'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button name="cari" class="btn btn-add w-100 mt-2 mt-md-0">
                            <i class="bi bi-search me-2"></i> Cari
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($res !== null): ?>
        
        <!-- TAMPILAN DEKTOP: Hanya muncul di layar sedang ke atas (d-none d-md-block) -->
        <div class="card card-custom d-none d-md-block">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Armada Kereta</th>
                                <th>Rute Perjalanan</th>
                                <th class="text-center">Waktu Tempuh</th>
                                <th class="text-center">Harga Tiket</th>
                                <th class="text-center">Opsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($res->num_rows > 0): ?>
                            <?php $res->data_seek(0); while($r = $res->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?= $r['nama_kereta'] ?></div>
                                    <small class="text-muted">ID: #KRT-<?= $r['id_kereta'] ?></small>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="fw-semibold"><?= $r['st_awal'] ?></span>
                                        <i class="bi bi-arrow-right text-muted small"></i>
                                        <span class="fw-semibold"><?= $r['st_akhir'] ?></span>
                                    </div>
                                    <div class="small text-muted">
                                        <i class="bi bi-calendar3 me-1"></i>
                                        <?= date('d M Y', strtotime($r['tanggal'])) ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge-info-custom">
                                        <i class="bi bi-clock me-1"></i>
                                        <?= substr($r['jam_berangkat'],0,5) ?> - <?= substr($r['jam_sampai'],0,5) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold text-success">Rp <?= number_format($r['harga'], 0, ',', '.') ?></span>
                                </td>
                                <td class="text-center pe-4">
                                    <a href="pesan.php?id_jadwal=<?= $r['id_jadwal'] ?>"
                                        class="btn btn-sm btn-primary btn-action">
                                        <i class="bi bi-cart-plus"></i> Pesan Tiket
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <i class="bi bi-calendar-x text-muted d-block mb-2" style="font-size: 2rem;"></i>
                                    <span class="text-muted">Jadwal tidak tersedia untuk rute atau tanggal yang Anda pilih.</span>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAMPILAN MOBILE: Otomatis aktif di layar HP (d-md-none) -->
        <div class="d-block d-md-none">
            <?php if ($res->num_rows > 0): ?>
            <?php $res->data_seek(0); while($r = $res->fetch_assoc()): ?>
            <div class="card card-custom mb-3 border-start border-primary border-4 shadow-sm">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h6 class="fw-bold m-0 text-dark"><?= $r['nama_kereta'] ?></h6>
                            <small class="text-muted">ID: #KRT-<?= $r['id_kereta'] ?></small>
                        </div>
                        <span class="badge bg-light text-muted border px-2 py-1 small rounded-2">
                            <i class="bi bi-calendar3 me-1"></i><?= date('d M Y', strtotime($r['tanggal'])) ?>
                        </span>
                    </div>
                    
                    <!-- Visual Alur Perjalanan di HP -->
                    <div class="mobile-route-line">
                        <div class="route-dot start"></div>
                        <div class="small fw-semibold text-secondary"><?= $r['st_awal'] ?></div>
                        <div class="my-1 text-primary small fw-bold">
                            <i class="bi bi-clock me-1"></i><?= substr($r['jam_berangkat'],0,5) ?> - <?= substr($r['jam_sampai'],0,5) ?>
                        </div>
                        <div class="route-dot end"></div>
                        <div class="small fw-semibold text-dark"><?= $r['st_akhir'] ?></div>
                    </div>

                    <hr class="text-muted my-2 opacity-25">
                    
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <div>
                            <small class="text-muted d-block" style="font-size: 0.75rem;">Harga Tiket</small>
                            <span class="fw-bold text-success fs-5">Rp <?= number_format($r['harga'], 0, ',', '.') ?></span>
                        </div>
                        <a href="pesan.php?id_jadwal=<?= $r['id_jadwal'] ?>" class="btn btn-primary btn-sm px-3 rounded-3 fw-bold py-2">
                            <i class="bi bi-cart-plus me-1"></i> Pesan
                        </a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
            <?php else: ?>
            <div class="card card-custom py-5 text-center">
                <div class="card-body">
                    <i class="bi bi-calendar-x text-muted d-block mb-2" style="font-size: 2.5rem;"></i>
                    <p class="text-muted m-0 px-3">Jadwal tidak tersedia untuk rute atau tanggal yang Anda pilih.</p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php endif; ?>

        <div class="mt-4 p-3 bg-white rounded-4 shadow-sm d-inline-block w-100 text-center text-md-start">
            <span class="text-muted small">Kembali ke manajemen? </span>
            <a href="kereta.php" class="text-primary fw-bold text-decoration-none d-block d-md-inline-block mt-1 mt-md-0">Dashboard Kereta <i
                    class="bi bi-arrow-right"></i></a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>