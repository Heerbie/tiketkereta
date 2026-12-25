<?php
session_start(); // Memastikan sesi dimulai sebelum memeriksa status login

// Perbaikan proteksi halaman: disamakan dengan jadwal.php agar konsisten
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Logika Tambah Data
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $nama = $koneksi->real_escape_string($_POST['nama']);
    $jumlahGerbong = intval($_POST['jumlah_gerbong']);

    $sql = "INSERT INTO kereta (nama, jumlah_gerbong) VALUES (?, ?)";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param('si', $nama, $jumlahGerbong);
    $stmt->execute();

    $id_kereta = $stmt->insert_id;

    for ($i = 1; $i <= $jumlahGerbong; $i++) {
        $kode = chr(64 + $i); // A, B, C, dst
        $jumlahKursi = 20;

        $sqlG = "INSERT INTO gerbong (id_kereta, kode_gerbong, jumlah_kursi) VALUES (?, ?, ?)";
        $stmtG = $koneksi->prepare($sqlG);
        $stmtG->bind_param('isi', $id_kereta, $kode, $jumlahKursi);
        $stmtG->execute();
    }

    header("Location: kereta.php");
    exit;
}

$res = $koneksi->query("SELECT * FROM kereta ORDER BY id_kereta DESC");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Data Kereta</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
            overflow: hidden; /* Ditambahkan agar konsisten dengan jadwal.php */
        }

        .section-header {
            border-left: 5px solid var(--primary-bg);
            padding-left: 15px;
        }

        /* Form Styling */
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
        }

        .form-control:focus {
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
            color: #444; /* Disamakan dengan jadwal.php */
        }

        .badge-gerbong {
            background: #e8eaf6;
            color: var(--primary-bg);
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 600;
        }

        /* Action Buttons */
        .btn-action {
            border-radius: 8px;
            padding: 6px 12px; /* Disamakan ukuran paddingnya dengan jadwal.php */
            font-size: 0.8rem;   /* Disamakan ukuran fontnya dengan jadwal.php */
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: 0.2s;
        }

        .btn-action:hover {
            transform: scale(1.05);
        }

        @media (max-width: 768px) {
            .navbar-nav {
                flex-direction: column !important;
                padding: 1rem 0;
            }

            .nav-item {
                margin: 5px 0;
            }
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
                    <li class="nav-item"><a class="nav-link active" href="kereta.php">Kereta</a></li>
                    <li class="nav-item"><a class="nav-link" href="jadwal.php">Jadwal</a></li>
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
                <h2 class="fw-bold m-0">Data Kereta</h2>
                <p class="text-muted m-0">Manajemen armada dan kapasitas gerbong</p>
            </div>
        </div>

        <div class="card card-custom mb-4">
            <div class="card-body p-4">
                <h5 class="card-title mb-3 fw-bold"><i class="bi bi-plus-circle me-2 text-success"></i>Tambah Armada Baru</h5>
                <form method="post" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Nama Kereta</label>
                        <input name="nama" class="form-control" placeholder="Contoh: Argo Bromo Anggrek" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Jumlah Gerbong</label>
                        <input name="jumlah_gerbong" class="form-control" type="number" min="1" value="1" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button name="tambah" class="btn btn-add w-100">
                            <i class="bi bi-save me-2"></i> Simpan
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
                                <th class="text-center" width="50">#</th> <th>Nama Kereta</th>
                                <th class="text-center">Kapasitas Gerbong</th>
                                <th class="text-center">Aksi Manajemen</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($res->num_rows > 0) : ?>
                            <?php $no = 1; while($r = $res->fetch_assoc()) : ?>
                            <tr>
                                <td class="text-center fw-bold text-muted"><?= $no++ ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($r['nama']) ?></div>
                                    <small class="text-muted">ID: #KRT-<?= $r['id_kereta'] ?></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge-gerbong"><?= $r['jumlah_gerbong'] ?> Gerbong</span>
                                </td>
                                <td class="text-center">
                                    <a href="kursi.php?id_kereta=<?= $r['id_kereta'] ?>"
                                        class="btn btn-action btn-outline-primary">
                                        <i class="bi bi-grid-3x3-gap"></i> Kursi
                                    </a>

                                    <form action="generate_kursi.php" method="POST" class="d-inline"
                                        onsubmit="return confirm('Generate kursi untuk kereta <?= $r['nama'] ?>?');">
                                        <input type="hidden" name="id_kereta" value="<?= $r['id_kereta'] ?>">
                                        <button type="submit" name="generate"
                                            class="btn btn-action btn-outline-success">
                                            <i class="bi bi-gear-fill"></i> Generate
                                        </button>
                                    </form>

                                    <a href="edit_kereta.php?id=<?= $r['id_kereta'] ?>"
                                        class="btn btn-action btn-outline-warning">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </a>

                                    <a href="hapus_kereta.php?id=<?= $r['id_kereta'] ?>"
                                        onclick="return confirm('Hapus kereta <?= $r['nama'] ?>? Data gerbong juga akan terhapus.')"
                                        class="btn btn-action btn-outline-danger">
                                        <i class="bi bi-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else : ?>
                            <tr>
                                <td colspan="4" class="text-center py-5">
                                    <i class="bi bi-inbox text-muted d-block mb-2" style="font-size: 2rem;"></i>
                                    <span class="text-muted">Belum ada data kereta yang terdaftar</span>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-4 p-3 bg-white rounded-4 shadow-sm d-inline-block">
            <span class="text-muted small">Butuh pengaturan jadwal? </span>
            <a href="tambah_jadwal.php" class="text-primary fw-bold text-decoration-none">Klik di sini <i
                    class="bi bi-arrow-right"></i></a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>