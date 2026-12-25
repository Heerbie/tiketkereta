<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Proteksi Halaman: Hanya admin & petugas yang bisa akses
if (!is_logged() || (!is_admin() && !is_petugas())) {
    redirect("../auth/login.php");
}

// ==========================================
// PROSES FITUR ACTIONS (HAPUS & EDIT STATUS)
// ==========================================

// 1. Fitur Hapus Transaksi
if (isset($_GET['aksi']) && $_GET['aksi'] == 'hapus' && isset($_GET['id'])) {
    $id_hapus = $koneksi->real_escape_string($_GET['id']);
    
    // Mulai transaksi database agar penghapusan di detail_pemesanan dan pemesanan aman
    $koneksi->begin_transaction();
    try {
        // Hapus detail pemesanan terlebih dahulu karena adanya foreign key
        $koneksi->query("DELETE FROM detail_pemesanan WHERE id_pemesanan = '$id_hapus'");
        // Hapus data pemesanan utama
        $koneksi->query("DELETE FROM pemesanan WHERE id_pemesanan = '$id_hapus'");
        
        $koneksi->commit();
        echo "<script>alert('Data transaksi berhasil dihapus!'); window.location='laporan.php';</script>";
    } catch (Exception $e) {
        $koneksi->rollback();
        echo "<script>alert('Gagal menghapus data transaksi.'); window.location='laporan.php';</script>";
    }
}

// 2. Fitur Edit / Ubah Status Pembayaran
if (isset($_GET['aksi']) && $_GET['aksi'] == 'ubah_status' && isset($_GET['id']) && isset($_GET['status'])) {
    $id_status = $koneksi->real_escape_string($_GET['id']);
    
    // Pastikan string menggunakan huruf kecil agar cocok dengan enum('lunas', 'belum lunas')
    $status_sekarang = strtolower($_GET['status']); 
    
    // Jika status saat ini 'lunas', ubah jadi 'belum lunas'. Jika bukan, kembalikan ke 'lunas'.
    $status_baru = ($status_sekarang == 'lunas') ? 'belum lunas' : 'lunas';
    
    $update_sql = "UPDATE pemesanan SET status_pembayaran = '$status_baru' WHERE id_pemesanan = '$id_status'";
    if ($koneksi->query($update_sql)) {
        echo "<script>alert('Status pembayaran berhasil diperbarui menjadi " . ucwords($status_baru) . "!'); window.location='laporan.php';</script>";
    } else {
        echo "<script>alert('Gagal memperbarui status.'); window.location='laporan.php';</script>";
    }
}

// ==========================================
// TAMPILKAN DATA (QUERY UTAMA - OPTIMIZED)
// ==========================================
$kode = isset($_GET['kode']) ? $koneksi->real_escape_string($_GET['kode']) : '';

$sql = "SELECT p.*, u.nama AS nama_user, j.tanggal, j.jam_berangkat, j.jam_sampai, k.nama AS nama_kereta, MIN(dp.kode) AS kode_tiket
        FROM pemesanan p
        JOIN user u ON p.id_user = u.id_user
        JOIN jadwal j ON p.id_jadwal = j.id_jadwal
        JOIN kereta k ON j.id_kereta = k.id_kereta
        LEFT JOIN detail_pemesanan dp ON p.id_pemesanan = dp.id_pemesanan";

if ($kode !== '') {
    $sql .= " WHERE dp.kode = '$kode'";
}

$sql .= " GROUP BY p.id_pemesanan ORDER BY p.id_pemesanan DESC";
$res = $koneksi->query($sql);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pembelian Tiket</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-bg: #4834d4;
            --secondary-bg: #f0f2f5;
            --accent-color: #0d6efd; /* Diubah jadi biru sesuai jadwal.php */
            --success-color: #198754; /* Warna hijau cetak laporan */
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
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
        }

        .form-control:focus {
            box-shadow: 0 0 0 3px rgba(72, 52, 212, 0.1);
            border-color: var(--primary-bg);
        }

        /* Tombol Cari (Sekarang warna biru konsisten) */
        .btn-search {
            background-color: var(--accent-color);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            padding: 12px;
            color: white;
            transition: 0.3s;
        }

        .btn-search:hover {
            background-color: #0b5ed7;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(13, 110, 253, 0.3);
        }

        /* Tombol Cetak Laporan (Konsisten dengan tombol tambah jadwal.php tapi warna hijau) */
        .btn-print {
            background-color: var(--success-color);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            padding: 10px 20px;
            color: white;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .btn-print:hover {
            background-color: #157347;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(25, 135, 84, 0.3);
        }

        /* Table Styling Desktop */
        .table {
            margin-bottom: 0;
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

        .badge-status {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.8rem;
            display: inline-block;
        }

        /* Responsive Settings */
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

            .no-print {
                width: 100%;
                display: flex;
                gap: 8px;
            }

            .no-print .btn-print, .no-print .btn {
                flex: 1;
                justify-content: center;
                text-align: center;
                padding: 10px;
                font-size: 0.85rem;
            }

            .card-custom {
                border-radius: 12px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            }

            .card-search .card-body {
                padding: 16px !important;
            }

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

        /* Print Settings */
        @media print {
            .no-print,
            .navbar,
            .btn-search,
            .card-search {
                display: none !important;
            }

            body {
                background: #fff;
            }

            .card-custom {
                box-shadow: none;
                border: 1px solid #eee;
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
                    <li class="nav-item"><a class="nav-link" href="kereta.php">Kereta</a></li>
                    <li class="nav-item"><a class="nav-link" href="jadwal.php">Jadwal</a></li>
                    <li class="nav-item"><a class="nav-link" href="stasiun.php">Stasiun</a></li>
                    <li class="nav-item"><a class="nav-link active" href="laporan.php">Laporan</a></li>
                    <li class="nav-item"><a class="nav-link text-warning fw-bold" href="../auth/logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-4 my-md-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div class="section-header">
                <h2 class="fw-bold m-0 fs-3 fs-md-2">Laporan Tiket</h2>
                <p class="text-muted m-0 small">Riwayat transaksi dan pemesanan penumpang</p>
            </div>
            <div class="no-print">
                <a href="laporan_cetak.php" target="_blank" class="btn-print shadow-sm">
                    <i class="bi bi-printer me-2"></i> Cetak Laporan
                </a>
            </div>
        </div>

        <div class="card card-custom mb-4 no-print card-search">
            <div class="card-body p-4">
                <h5 class="card-title mb-3 fw-bold"><i class="bi bi-search me-2 text-primary"></i>Filter & Cari Data</h5>
                <form method="get" class="row g-3">
                    <div class="col-md-10">
                        <label class="form-label small fw-bold">Cari Kode Tiket</label>
                        <input type="text" name="kode" class="form-control" placeholder="Masukkan kode tiket..."
                            value="<?= htmlspecialchars($kode) ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-search w-100 btn-primary">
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
                                <th>Nama Pemesan</th>
                                <th>Kereta</th>
                                <th class="text-center">Tanggal & Jam</th>
                                <th class="text-center">Pnp</th>
                                <th class="text-end">Total Harga</th>
                                <th class="text-center">Status</th>
                                <th class="text-center no-print">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($res->num_rows > 0) : ?>
                            <?php while ($r = $res->fetch_assoc()) : 
                                    $kodeTiket = !empty($r['kode_tiket']) ? $r['kode_tiket'] : '-';
                                ?>
                            <tr>
                                <td data-label="Kode Tiket" class="fw-bold text-primary"><?= htmlspecialchars($kodeTiket) ?></td>
                                <td data-label="Nama Pemesan">
                                    <div class="fw-bold"><?= htmlspecialchars($r['nama_user']) ?></div>
                                    <small class="text-muted">ID: #TRX-<?= htmlspecialchars($r['id_pemesanan']) ?></small>
                                </td>
                                <td data-label="Kereta"><?= htmlspecialchars($r['nama_kereta']) ?></td>
                                <td data-label="Tanggal & Jam" class="text-center">
                                    <div class="small fw-bold"><?= htmlspecialchars($r['tanggal']) ?></div>
                                    <div class="small text-muted">
                                        <?= htmlspecialchars(substr($r['jam_berangkat'], 0, 5)) ?> - <?= htmlspecialchars(substr($r['jam_sampai'], 0, 5)) ?>
                                    </div>
                                </td>
                                <td data-label="Jumlah Pnp" class="text-center"><?= htmlspecialchars($r['jumlah_penumpang']) ?></td>
                                <td data-label="Total Harga" class="text-end fw-bold text-dark">
                                    Rp <?= number_format($r['total_harga'], 0, ',', '.') ?>
                                </td>
                                <td data-label="Status Pembayaran" class="text-center">
                                    <?php if (strtolower($r['status_pembayaran']) == 'lunas') : ?>
                                    <span class="badge-status bg-success-subtle text-success">Lunas</span>
                                    <?php else : ?>
                                    <span class="badge-status bg-warning-subtle text-dark">Belum Lunas</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Aksi" class="text-center no-print">
                                    <div class="btn-group gap-1">
                                        <a href="laporan_detail.php?id=<?= urlencode($r['id_pemesanan']) ?>"
                                            class="btn btn-xs btn-outline-info rounded-2 btn-sm" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>

                                        <a href="laporan.php?aksi=ubah_status&id=<?= urlencode($r['id_pemesanan']) ?>&status=<?= urlencode($r['status_pembayaran']) ?>"
                                            class="btn btn-xs <?= $r['status_pembayaran'] == 'lunas' ? 'btn-outline-warning' : 'btn-outline-success' ?> rounded-2 btn-sm"
                                            onclick="return confirm('Ubah status pembayaran transaksi ini?')"
                                            title="Ubah Status Pembayaran">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <a href="laporan.php?aksi=hapus&id=<?= urlencode($r['id_pemesanan']) ?>"
                                            class="btn btn-xs btn-outline-danger rounded-2 btn-sm"
                                            onclick="return confirm('Apakah Anda yakin ingin menghapus data transaksi ini secara permanen? Data detail tiket juga akan ikut terhapus.')"
                                            title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else : ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="bi bi-clipboard-x text-muted d-block mb-2" style="font-size: 2rem;"></i>
                                    <span class="text-muted">Tidak ada data transaksi ditemukan</span>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="mt-4">
            <a href="kereta.php" class="btn btn-outline-secondary rounded-3">
                <i class="bi bi-arrow-left me-2"></i> Kembali ke Data Kereta
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>