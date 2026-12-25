<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

if (!is_logged() || !is_admin()) redirect("../auth/login.php");

// Pastikan ada id_kereta
if (!isset($_GET['id_kereta'])) { echo "Pilih kereta terlebih dahulu"; exit; }
$id_kereta = intval($_GET['id_kereta']);

// Ambil nama kereta
$qKereta = $koneksi->query("SELECT nama FROM kereta WHERE id_kereta = $id_kereta");
$namaKereta = ($qKereta && $qKereta->num_rows > 0) ? $qKereta->fetch_assoc()['nama'] : "Tidak Diketahui";

// Ambil daftar gerbong kereta ini
$gerbongRes = $koneksi->query("SELECT * FROM gerbong WHERE id_kereta = $id_kereta ORDER BY id_gerbong");

// Generate kursi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate'])) {
    $idGerbong = intval($_POST['id_gerbong']);
    $jumlah = intval($_POST['jumlah_kursi']);

    // Hapus kursi lama untuk gerbong ini
    $koneksi->query("DELETE FROM kursi WHERE id_kereta = $id_kereta AND id_gerbong = $idGerbong");

    // Tambah kursi baru
    for ($i=1; $i <= $jumlah; $i++) {
        $nomor = "K" . str_pad($i, 3, "0", STR_PAD_LEFT);
        $sql = "INSERT INTO kursi (id_kereta, id_gerbong, nomor_kursi, status) VALUES (?, ?, ?, 'kosong')";
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("iis", $id_kereta, $idGerbong, $nomor);
        $stmt->execute();
    }

    // Update jumlah kursi di tabel gerbong
    $koneksi->query("UPDATE gerbong SET jumlah_kursi = $jumlah WHERE id_gerbong = $idGerbong");

    header("Location: kursi.php?id_kereta=$id_kereta&id_gerbong=$idGerbong&status=success");
    exit;
}

$idGerbongSelected = isset($_GET['id_gerbong']) ? intval($_GET['id_gerbong']) : 0;
$res = null;
if ($idGerbongSelected > 0) {
    $res = $koneksi->query("SELECT * FROM kursi WHERE id_kereta = $id_kereta AND id_gerbong = $idGerbongSelected ORDER BY id_kursi");
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kursi - <?= htmlspecialchars($namaKereta) ?></title>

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

        .navbar-brand {
            font-weight: 700;
            letter-spacing: 1px;
        }

        .card-custom {
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
            background: #ffffff;
            margin-bottom: 1.5rem;
        }

        .section-header {
            border-left: 5px solid var(--primary-bg);
            padding-left: 15px;
        }

        .form-control, .form-select {
            border-radius: 10px;
            padding: 10px 15px;
            border: 1px solid #e0e0e0;
        }

        .table thead th {
            background-color: #f8f9fa;
            color: #636e72;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 1rem;
            border: none;
        }

        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
        }

        .badge-status {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.75rem;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-dark mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#"><i class="bi bi-grid-3x3-gap-fill me-2"></i>SISTEM KERETA</a>
        </div>
    </nav>

    <div class="container pb-5">
        <div class="mb-4">
            <a href="kereta.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Armada
            </a>
        </div>

        <div class="section-header mb-4">
            <h3 class="fw-bold m-0">Manajemen Kursi: <?= htmlspecialchars($namaKereta) ?></h3>
            <p class="text-muted">Atur distribusi kursi untuk setiap gerbong</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card card-custom">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">Pilih Gerbong</h5>
                        <form method="get" class="mb-4">
                            <input type="hidden" name="id_kereta" value="<?= $id_kereta ?>">
                            <div class="mb-3">
                                <select name="id_gerbong" class="form-select" required>
                                    <option value="">-- Pilih Gerbong --</option>
                                    <?php 
                                    $gerbongRes->data_seek(0);
                                    while($g = $gerbongRes->fetch_assoc()): 
                                    ?>
                                        <option value="<?= $g['id_gerbong'] ?>" <?= ($idGerbongSelected == $g['id_gerbong'] ? 'selected' : '') ?>>
                                            Gerbong <?= htmlspecialchars($g['kode_gerbong']) ?> (<?= $g['jumlah_kursi'] ?> kursi)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 rounded-3">
                                <i class="bi bi-search me-1"></i> Lihat Kursi
                            </button>
                        </form>

                        <?php if ($idGerbongSelected > 0): ?>
                        <hr class="my-4">
                        <h5 class="fw-bold mb-3 text-danger">Reset & Generate</h5>
                        <form method="post">
                            <input type="hidden" name="id_gerbong" value="<?= $idGerbongSelected ?>">
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Jumlah Kursi Baru</label>
                                <input name="jumlah_kursi" type="number" class="form-control" placeholder="Contoh: 50" required min="1">
                            </div>
                            <button name="generate" type="submit" class="btn btn-success w-100 rounded-3" 
                                    onclick="return confirm('Kursi lama akan dihapus dan diganti yang baru. Lanjutkan?')">
                                <i class="bi bi-lightning-charge-fill me-1"></i> Generate Kursi
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <?php if ($idGerbongSelected > 0): ?>
                <div class="card card-custom">
                    <div class="card-body p-0">
                        <div class="p-4 border-bottom">
                            <h5 class="fw-bold m-0">Daftar Kursi</h5>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4">No.</th>
                                        <th>Nomor Kursi</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($res && $res->num_rows > 0): ?>
                                        <?php $no=1; while($k = $res->fetch_assoc()): ?>
                                        <tr>
                                            <td class="ps-4 text-muted small"><?= $no++ ?></td>
                                            <td class="fw-bold text-primary"><?= $k['nomor_kursi'] ?></td>
                                            <td class="text-center">
                                                <?php if ($k['status'] == "kosong"): ?>
                                                    <span class="badge-status bg-success-subtle text-success">
                                                        <i class="bi bi-check-circle-fill me-1"></i> Tersedia
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge-status bg-danger-subtle text-danger">
                                                        <i class="bi bi-x-circle-fill me-1"></i> Terisi
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" class="text-center py-5 text-muted">
                                                <i class="bi bi-info-circle d-block mb-2 fs-3"></i>
                                                Belum ada kursi yang digenerate untuk gerbong ini.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="card card-custom">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-arrow-left-circle text-muted mb-3" style="font-size: 3rem;"></i>
                        <h5 class="text-muted">Silakan pilih gerbong di samping untuk mengelola kursi.</h5>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</body>

</html>