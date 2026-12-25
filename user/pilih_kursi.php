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

$id_jadwal = $_SESSION['tmp_pesan']['id_jadwal'];
$jumlah_penumpang = $_SESSION['tmp_pesan']['jumlah_penumpang'];

// Data jadwal & kereta
$sql = "SELECT j.*, k.id_kereta, k.nama AS nama_kereta, 
               s1.nama_stasiun AS stasiun_awal, 
               s2.nama_stasiun AS stasiun_akhir
        FROM jadwal j
        JOIN kereta k ON j.id_kereta = k.id_kereta
        JOIN stasiun s1 ON j.id_stasiun_awal = s1.id_stasiun
        JOIN stasiun s2 ON j.id_stasiun_akhir = s2.id_stasiun
        WHERE j.id_jadwal = $id_jadwal";

$sq = $koneksi->query($sql);
if (!$sq) die("Query error: " . $koneksi->error);
$jadwal = $sq->fetch_assoc();
$id_kereta = $jadwal['id_kereta'];

// Ambil semua kursi yang tersedia di kereta tersebut
$kursi = [];
$res = $koneksi->query("SELECT * FROM kursi WHERE id_kereta = $id_kereta ORDER BY id_kursi ASC");
while ($r = $res->fetch_assoc()) {
    $kursi[$r['id_kursi']] = $r['nomor_kursi'];
}

// Cek kursi yang sudah terisi (booked) untuk jadwal ini
$booked = [];
$res2 = $koneksi->query("
    SELECT dp.id_kursi 
    FROM detail_pemesanan dp
    JOIN pemesanan p ON dp.id_pemesanan = p.id_pemesanan
    WHERE p.id_jadwal = $id_jadwal
");
while ($r2 = $res2->fetch_assoc()) {
    $booked[] = $r2['id_kursi'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Kursi - Sistem Kereta</title>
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

        /* Styling Kursi */
        .kursi-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(60px, 1fr));
            gap: 12px;
            justify-items: center;
        }

        .kursi {
            width: 55px;
            height: 55px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.9rem;
            border: 2px solid transparent;
        }

        .kursi.available { background: #e8eaf6; color: var(--primary-bg); border: 2px solid #d1d9e6; }
        .kursi.available:hover { transform: scale(1.1); background: #d1d9e6; }
        
        .kursi.booked { background: #dfe6e9; color: #b2bec3; cursor: not-allowed; }
        
        .kursi.selected { background: var(--accent-color); color: white; box-shadow: 0 4px 10px rgba(0, 184, 148, 0.4); border-color: #009476; }

        .legend-box {
            width: 20px;
            height: 20px;
            border-radius: 4px;
            display: inline-block;
            vertical-align: middle;
            margin-right: 5px;
        }
        
        .btn-confirm {
            background-color: var(--primary-bg);
            color: white;
            border-radius: 10px;
            padding: 12px 25px;
            font-weight: 600;
            transition: 0.3s;
        }
        
        .btn-confirm:hover {
            background-color: #3b2db0;
            transform: translateY(-2px);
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
        <div class="section-header mb-4">
            <h2 class="fw-bold m-0">Pilih Kursi</h2>
            <p class="text-muted m-0"><?= $jadwal['nama_kereta'] ?> | <?= $jadwal['stasiun_awal'] ?> <i class="bi bi-arrow-right"></i> <?= $jadwal['stasiun_akhir'] ?></p>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold mb-0">Denah Kursi</h5>
                        <div class="small">
                            <span class="me-3"><span class="legend-box" style="background: #e8eaf6; border: 1px solid #d1d9e6;"></span> Tersedia</span>
                            <span class="me-3"><span class="legend-box" style="background: #dfe6e9;"></span> Terisi</span>
                            <span><span class="legend-box" style="background: var(--accent-color);"></span> Dipilih</span>
                        </div>
                    </div>

                    <div class="bg-light p-4 rounded-4">
                        <div class="kursi-container">
                            <?php foreach ($kursi as $id_kursi => $nomor): 
                                $status = in_array($id_kursi, $booked) ? 'booked' : 'available';
                            ?>
                                <div class="kursi <?= $status ?>" 
                                     data-id="<?= $id_kursi ?>" 
                                     onclick="pilihKursi(this)">
                                    <?= $nomor ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-custom p-4">
                    <h5 class="fw-bold mb-3">Ringkasan Pilihan</h5>
                    <div class="mb-3">
                        <small class="text-muted d-block">Jumlah Penumpang</small>
                        <span class="fw-bold fs-5 text-primary"><?= $jumlah_penumpang ?> Orang</span>
                    </div>
                    
                    <div class="p-3 bg-light rounded-3 mb-4">
                        <small class="text-muted d-block mb-2">Kursi yang dipilih:</small>
                        <div id="display_kursi" class="fw-bold text-dark">—</div>
                    </div>

                    <form action="konfirmasi.php" method="POST">
                        <input type="hidden" name="id_kursi" id="kursi_input" required>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-confirm">
                                Lanjut Konfirmasi <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                            <a href="javascript:history.back()" class="btn btn-outline-secondary rounded-10">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let selectedKursi = [];
        const maxSeats = <?= $jumlah_penumpang ?>;

        function pilihKursi(el) {
            if (el.classList.contains('booked')) return;

            const id = el.getAttribute('data-id');
            const nomor = el.innerText;

            if (el.classList.contains('selected')) {
                el.classList.remove('selected');
                selectedKursi = selectedKursi.filter(item => item.id !== id);
            } else {
                if (selectedKursi.length >= maxSeats) {
                    alert("Maksimal hanya bisa memilih " + maxSeats + " kursi");
                    return;
                }
                el.classList.add('selected');
                selectedKursi.push({ id: id, nomor: nomor });
            }

            updateUI();
        }

        function updateUI() {
            const ids = selectedKursi.map(item => item.id);
            const nomorKursi = selectedKursi.map(item => item.nomor);
            
            document.getElementById('kursi_input').value = ids.join(',');
            document.getElementById('display_kursi').innerText = nomorKursi.length > 0 ? nomorKursi.join(', ') : '—';
        }
    </script>
</body>
</html>