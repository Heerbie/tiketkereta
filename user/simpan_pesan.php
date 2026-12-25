<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Proteksi halaman: cek login
if(!is_logged()) redirect("../auth/login.php");

// Pastikan ada parameter id_pemesanan
if(!isset($_GET['id_pemesanan'])) {
    echo "ID Pemesanan tidak ditemukan.";
    exit;
}

$id_pemesanan = intval($_GET['id_pemesanan']);

// Cek status pembayaran
$res = $koneksi->query("SELECT status_pembayaran FROM pemesanan WHERE id_pemesanan = $id_pemesanan");
if($res->num_rows == 0){
    echo "Pemesanan tidak ditemukan.";
    exit;
}

$row = $res->fetch_assoc();
if($row['status_pembayaran'] != 'lunas'){
    echo "Belum bayar. <a href='pembayaran.php?id_pemesanan=$id_pemesanan'>Bayar sekarang</a>";
    exit;
}

// Ambil detail tiket dengan join lengkap
$sql = "SELECT dp.kode, k.nama as nama_kereta, s1.nama_stasiun AS st_awal, s2.nama_stasiun AS st_akhir,
               j.tanggal, j.jam_berangkat, ku.nomor_kursi, pen.nama as nama_penumpang
        FROM detail_pemesanan dp
        JOIN penumpang pen ON dp.id_penumpang = pen.id_penumpang
        JOIN kursi ku ON dp.id_kursi = ku.id_kursi
        JOIN pemesanan pm ON dp.id_pemesanan = pm.id_pemesanan
        JOIN jadwal j ON pm.id_jadwal = j.id_jadwal
        JOIN kereta k ON j.id_kereta = k.id_kereta
        JOIN stasiun s1 ON j.id_stasiun_awal = s1.id_stasiun
        JOIN stasiun s2 ON j.id_stasiun_akhir = s2.id_stasiun
        WHERE dp.id_pemesanan = ?";

$stmt = $koneksi->prepare($sql);
$stmt->bind_param("i", $id_pemesanan);
$stmt->execute();
$res2 = $stmt->get_result();

// Update status cetak dan pastikan kursi terisi dalam satu transaksi
$koneksi->begin_transaction();
try {
    $stmtUpdate = $koneksi->prepare("UPDATE detail_pemesanan SET status_cetak = 'sudah cetak' WHERE id_pemesanan = ?");
    $stmtUpdate->bind_param("i", $id_pemesanan);
    $stmtUpdate->execute();

    $stmtK = $koneksi->prepare("UPDATE kursi k 
                                JOIN detail_pemesanan dp ON k.id_kursi = dp.id_kursi 
                                SET k.status = 'terisi' 
                                WHERE dp.id_pemesanan = ?");
    $stmtK->bind_param("i", $id_pemesanan);
    $stmtK->execute();

    $koneksi->commit();
} catch (Exception $e) {
    $koneksi->rollback();
    echo "Gagal update status cetak: " . $e->getMessage();
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Tiket Kereta - SISTEM KERETA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        body {
            background-color: #f0f2f5;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #2d3436;
        }

        .ticket-card {
            border: none;
            border-radius: 16px;
            background: white;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }

        .ticket-header {
            background: #4834d4;
            color: white;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .ticket-body {
            padding: 25px;
            position: relative;
        }

        .info-label {
            font-size: 0.75rem;
            color: #636e72;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .info-value {
            font-weight: 600;
            color: #2d3436;
            margin-bottom: 15px;
            font-size: 1rem;
        }

        .ticket-border {
            border-top: 2px dashed #e0e0e0;
            margin: 10px 0 20px 0;
        }

        @media print {
            .btn-print-group {
                display: none !important;
            }

            body {
                background: white;
            }

            .ticket-card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>

 n<body class="py-5">k

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">

                <div class="d-flex justify-content-between align-items-center mb-4 btn-print-group">
                    <h3 class="fw-bold m-0"><i class="bi bi-ticket-perforated me-2"></i>Tiket Elektronik</h3>
                    <div>
                        <button onclick="window.print()" class="btn btn-primary rounded-3 fw-bold px-4">
                            <i class="bi bi-printer me-2"></i> Cetak Tiket
                        </button>
                        <a href="kereta.php" class="btn btn-outline-secondary rounded-3 px-3 ms-2">Kembali</a>
                    </div>
                </div>

                <?php if($res2->num_rows > 0): ?>
                <?php while($t = $res2->fetch_assoc()): ?>
                <div class="ticket-card">
                    <div class="ticket-header">
                        <span class="fw-bold"><i class="bi bi-train-front me-2"></i>SISTEM KERETA</span>
                        <span class="badge bg-white text-primary fw-bold">KODE TIKET:
                            #<?= htmlspecialchars($t['kode']) ?></span>
                    </div>
                    <div class="ticket-body">
                        <div class="row">
                            <div class="col-md-7">
                                <p class="info-label">Nama Penumpang</p>
                                <p class="info-value text-uppercase"><?= htmlspecialchars($t['nama_penumpang']) ?></p>

                                <p class="info-label">Kereta Api</p>
                                <p class="info-value"><?= htmlspecialchars($t['nama_kereta']) ?></p>

                                <div class="row">
                                    <div class="col-6">
                                        <p class="info-label">Stasiun Asal</p>
                                        <p class="info-value text-primary"><?= htmlspecialchars($t['st_awal']) ?></p>
                                    </div>
                                    <div class="col-6">
                                        <p class="info-label">Stasiun Tujuan</p>
                                        <p class="info-value text-primary"><?= htmlspecialchars($t['st_akhir']) ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-5 border-start ps-4">
                                <p class="info-label">Tanggal Berangkat</p>
                                <p class="info-value"><i
                                        class="bi bi-calendar3 me-2"></i><?= date('d M Y', strtotime($t['tanggal'])) ?>
                                </p>

                                <p class="info-label">Jam Keberangkatan</p>
                                <p class="info-value"><i
                                        class="bi bi-clock me-2"></i><?= htmlspecialchars($t['jam_berangkat']) ?></p>

                                <p class="info-label">Nomor Kursi</p>
                                <p class="info-value fw-bold fs-4 text-success">
                                    <?= htmlspecialchars($t['nomor_kursi']) ?></p>
                            </div>
                        </div>

                        <div class="ticket-border"></div>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted italic">Tunjukkan tiket ini saat melakukan boarding di
                                stasiun.</small>
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=60x60&data=<?= $t['kode'] ?>"
                                alt="QR Code" class="img-fluid rounded">
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
                <?php else: ?>
                <div class="alert alert-warning text-center rounded-4">
                    <i class="bi bi-exclamation-triangle-fill fs-1 d-block mb-3"></i>
                    Detail tiket tidak ditemukan.
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>