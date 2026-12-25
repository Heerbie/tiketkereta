<?php 
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Proteksi akses
if (!is_logged()) redirect("../auth/login.php");

if (!isset($_SESSION['tmp_pesan'])) {
    header("Location: cari_jadwal.php");
    exit;
}

$id_jadwal = (int)$_SESSION['tmp_pesan']['id_jadwal'];
$jumlah_penumpang = (int)$_SESSION['tmp_pesan']['jumlah_penumpang'];

// Ambil ID Kursi dari POST
$kursi_raw = isset($_POST['id_kursi']) ? $_POST['id_kursi'] : '';
$kursi_ids = array_filter(explode(',', $kursi_raw));

// Validasi jumlah kursi
if (count($kursi_ids) !== $jumlah_penumpang) {
    echo "<script>
        alert('Jumlah kursi tidak sesuai! Silakan pilih ulang.');
        window.location.href='pilih_kursi.php';
    </script>";
    exit;
}

// Ambil data jadwal
$sql = "SELECT j.*, k.nama AS nama_kereta, 
               s1.nama_stasiun AS stasiun_awal, 
               s2.nama_stasiun AS stasiun_akhir
        FROM jadwal j
        JOIN kereta k ON j.id_kereta = k.id_kereta
        JOIN stasiun s1 ON j.id_stasiun_awal = s1.id_stasiun
        JOIN stasiun s2 ON j.id_stasiun_akhir = s2.id_stasiun
        WHERE j.id_jadwal = $id_jadwal";

$sq = $koneksi->query($sql);
$jadwal = $sq->fetch_assoc();

if (!$jadwal) {
    die("Jadwal tidak ditemukan.");
}

// Ambil nama kursi
$nama_kursi = [];
if (!empty($kursi_ids)) {
    $ids_string = implode(',', array_map('intval', $kursi_ids));
    $res_kursi = $koneksi->query("SELECT nomor_kursi FROM kursi WHERE id_kursi IN ($ids_string) ORDER BY FIELD(id_kursi, $ids_string)");
    while ($row = $res_kursi->fetch_assoc()) {
        $nama_kursi[] = $row['nomor_kursi'];
    }
}

$total_harga = $jadwal['harga'] * $jumlah_penumpang;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pemesanan - Sistem Kereta</title>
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

        .navbar {
            background: var(--primary-bg) !important;
            padding: 1rem 0;
            box-shadow: 0 4px 15px rgba(72, 52, 212, 0.2);
        }

        .section-header {
            border-left: 5px solid var(--primary-bg);
            padding-left: 15px;
        }

        .card-custom {
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
            background: #ffffff;
        }

        .journey-badge {
            background: #e8eaf6;
            color: var(--primary-bg);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px dashed #dee2e6;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .total-section {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            border: 2px solid #edf0f2;
        }

        .price-total {
            color: var(--primary-bg);
            font-size: 1.75rem;
            font-weight: 800;
        }

        .btn-confirm {
            background-color: var(--primary-bg);
            color: white;
            border-radius: 12px;
            padding: 14px;
            font-weight: 600;
            transition: 0.3s;
            border: none;
        }

        .btn-confirm:hover {
            background-color: #3b2db0;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(72, 52, 212, 0.3);
            color: white;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark mb-5">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#"><i class="bi bi-train-front me-2"></i>SISTEM KERETA</a>
        </div>
    </nav>

    <div class="container mb-5">
        <div class="row justify-content-center">
            <div class="col-lg-6">

                <div class="section-header mb-4">
                    <h2 class="fw-bold m-0">Konfirmasi Pesanan</h2>
                    <p class="text-muted m-0">Periksa detail perjalanan Anda sebelum membayar</p>
                </div>

                <div class="card card-custom p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold m-0 text-primary">Detail Perjalanan</h5>
                        <span class="journey-badge"><?= $jadwal['nama_kereta'] ?></span>
                    </div>

                    <div class="info-row">
                        <span class="text-muted">Rute Perjalanan</span>
                        <span class="fw-bold text-end">
                            <?= $jadwal['stasiun_awal'] ?>
                            <i class="bi bi-arrow-right mx-1 text-primary"></i>
                            <?= $jadwal['stasiun_akhir'] ?>
                        </span>
                    </div>

                    <div class="info-row">
                        <span class="text-muted">Jadwal Keberangkatan</span>
                        <div class="text-end">
                            <div class="fw-bold"><?= date('d M Y', strtotime($jadwal['tanggal'])) ?></div>
                            <small class="text-primary fw-semibold"><?= substr($jadwal['jam_berangkat'], 0, 5) ?>
                                WIB</small>
                        </div>
                    </div>

                    <div class="info-row">
                        <span class="text-muted">Penumpang & Kursi</span>
                        <div class="text-end">
                            <div class="fw-bold"><?= $jumlah_penumpang ?> Orang</div>
                            <div class="badge bg-success"><?= implode(", ", $nama_kursi) ?></div>
                        </div>
                    </div>
                </div>

                <div class="card card-custom p-4">
                    <div class="total-section mb-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted d-block">Total Pembayaran</small>
                                <span class="price-total">Rp <?= number_format($total_harga, 0, ',', '.') ?></span>
                            </div>
                            <i class="bi bi-shield-check fs-1 text-success opacity-50"></i>
                        </div>
                    </div>

                    <!-- ✅ PERBAIKAN DI SINI -->
                    <form action="proses_pemesanan.php" method="POST">

                        <?php foreach ($kursi_ids as $index => $id): ?>
                        <input type="hidden" name="kursi[]" value="<?= htmlspecialchars($id) ?>">

                        <div class="mb-3 p-3 border rounded">
                            <label class="small text-muted">
                                Penumpang Kursi <?= $nama_kursi[$index] ?>
                            </label>
                            <input type="text" name="nama_penumpang[]" class="form-control" placeholder="Nama Lengkap"
                                required>

                            <input type="text" name="nik_penumpang[]" class="form-control" placeholder="NIK" 
                                required>
                        </div>
                        <?php endforeach; ?>

                        <input type="hidden" name="id_jadwal" value="<?= $id_jadwal ?>">
                        <input type="hidden" name="jumlah_penumpang" value="<?= $jumlah_penumpang ?>">

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-confirm">
                                Bayar Sekarang <i class="bi bi-arrow-right ms-2"></i>
                            </button>
                        </div>

                    </form>

                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>