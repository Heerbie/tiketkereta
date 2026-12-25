<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

if(!is_logged()) redirect("../auth/login.php");

if(!isset($_GET['id_pemesanan'])) {
    die("ID Pemesanan tidak ditemukan.");
}

$id_pemesanan = intval($_GET['id_pemesanan']);

// 1. Cek Status Pembayaran
$stmt_cek = $koneksi->prepare("SELECT status_pembayaran FROM pemesanan WHERE id_pemesanan = ?");
$stmt_cek->bind_param("i", $id_pemesanan);
$stmt_cek->execute();
$res_cek = $stmt_cek->get_result()->fetch_assoc();

if(!$res_cek) die("Pemesanan tidak ditemukan.");
if($res_cek['status_pembayaran'] != 'lunas') {
    die("Tiket hanya bisa dicetak jika pembayaran sudah LUNAS.");
}

// 2. Ambil Detail Tiket
$sql = "SELECT dp.kode, k.nama as nama_kereta, s1.nama_stasiun AS st_awal, s2.nama_stasiun AS st_akhir,
               j.tanggal, j.jam_berangkat, ku.nomor_kursi, pen.nama as nama_penumpang
        FROM detail_pemesanan dp
        JOIN penumpang pen ON dp.id_penumpang = pen.id_penumpang
        LEFT JOIN kursi ku ON dp.id_kursi = ku.id_kursi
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
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Tiket - SISTEM KERETA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --primary: #4834d4;
        }

        body {
            background-color: #f0f2f5;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .ticket-card {
            border: none;
            border-radius: 20px;
            background: white;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .ticket-header {
            background: var(--primary) !important;
            color: white !important;
            padding: 20px;
        }

        .ticket-body {
            padding: 30px;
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
        }

        .dashed-line {
            border-top: 2px dashed #dfe6e9;
            margin: 20px 0;
        }

        /* CSS KHUSUS MODAL CETAK PRINTER */
        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .container {
                width: 100% !important;
                max-width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .ticket-card {
                box-shadow: none !important;
                border: 1px solid #ccd1d9 !important;
                border-radius: 12px !important;
                margin-bottom: 0 !important;
                /* Memaksa tiap tiket ganti halaman baru jika penumpang lebih dari 1 */
                page-break-after: always;
                page-break-inside: avoid;
            }

            /* Memaksa warna latar biru background-color agar tetap muncul saat diprint */
            .ticket-header {
                background: var(--primary) !important;
                color: white !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .info-value.text-success {
                color: #198754 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .info-value.text-primary {
                color: var(--primary) !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>

<body class="py-5">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">

                <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                    <h2 class="fw-bold m-0"><i class="bi bi-ticket-perforated me-2 text-primary"></i>E-Tiket Anda</h2>
                    <div>
                        <button onclick="prosesCetak(<?= $id_pemesanan ?>)"
                            class="btn btn-primary rounded-3 fw-bold px-4">
                            <i class="bi bi-printer me-2"></i> Cetak Sekarang
                        </button>
                        <a href="cari_jadwal.php" class="btn btn-light rounded-3 ms-2">Kembali</a>
                    </div>
                </div>

                <?php if($res2->num_rows > 0): ?>
                <?php while($t = $res2->fetch_assoc()): ?>
                <div class="ticket-card">
                    <div class="ticket-header d-flex justify-content-between align-items-center">
                        <span class="fw-bold"><i class="bi bi-train-front me-2"></i>SISTEM KERETA</span>
                        <span class="badge bg-white text-primary fw-bold">KODE: #<?= $t['kode'] ?></span>
                    </div>
                    <div class="ticket-body">
                        <div class="row">
                            <div class="col-6">
                                <div class="info-label">Nama Penumpang</div>
                                <div class="info-value fs-5 text-uppercase fw-bold">
                                    <?= htmlspecialchars($t['nama_penumpang']) ?></div>

                                <div class="info-label">Kereta Api</div>
                                <div class="info-value"><?= htmlspecialchars($t['nama_kereta']) ?></div>

                                <div class="info-label">Rute Perjalanan</div>
                                <div class="info-value text-primary fw-bold">
                                    <?= htmlspecialchars($t['st_awal']) ?> <i class="bi bi-arrow-right mx-1"></i>
                                    <?= htmlspecialchars($t['st_akhir']) ?>
                                </div>
                            </div>
                            <div class="col-6 border-start ps-4">
                                <div class="info-label">Tanggal & Waktu</div>
                                <div class="info-value">
                                    <i class="bi bi-calendar3 me-1"></i> <?= date('d M Y', strtotime($t['tanggal'])) ?>
                                    <br>
                                    <i class="bi bi-clock me-1"></i> <?= date('H:i', strtotime($t['jam_berangkat'])) ?>
                                    WIB
                                </div>

                                <div class="info-label">Nomor Kursi</div>
                                <div class="info-value fs-2 text-success fw-bold"><?= $t['nomor_kursi'] ?? 'N/A' ?>
                                </div>
                            </div>
                        </div>

                        <div class="dashed-line"></div>

                        <div class="d-flex justify-content-between align-items-center">
                            <p class="small text-muted m-0"><i class="bi bi-info-circle me-1"></i> Harap datang 30 menit
                                sebelum keberangkatan.</p>
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=70x70&data=<?= $t['kode'] ?>"
                                alt="QR" class="rounded border p-1">
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
                <?php else: ?>
                <div class="card border-0 rounded-4 p-5 text-center shadow-sm">
                    <i class="bi bi-search fs-1 text-muted mb-3"></i>
                    <h4 class="fw-bold">Detail Tiket Tidak Ditemukan</h4>
                    <p class="text-muted">Pastikan database `detail_pemesanan` terisi dengan ID yang benar.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script>
        function prosesCetak(id) {
            // Jalur ini sudah benar karena keduanya bertetangga di folder 'user'
            var xhr = new XMLHttpRequest();
            xhr.open("POST", "update_otomatis_cetak.php", true);
            xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    window.print();
                }
            };

            xhr.send("id_pemesanan=" + id);
        }

        // Deteksi ketika jendela print ditutup, langsung segarkan halaman
        window.onafterprint = function () {
            window.location.reload();
        };
    </script>

</body>

</html>