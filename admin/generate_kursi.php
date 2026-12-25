<?php
require_once "../config/koneksi.php";
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Kursi Otomatis</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
        }

        .card-custom {
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            background: #ffffff;
        }

        .header-title {
            border-left: 5px solid var(--primary-bg);
            padding-left: 15px;
        }

        .success-text {
            color: var(--accent-color);
            font-weight: 600;
        }

        .error-text {
            color: #d63031;
            font-weight: 600;
        }
    </style>
</head>

<body>

    <div class="container my-5">
        <div class="card card-custom p-4">
            <div class="header-title mb-4">
                <h4 class="fw-bold m-0">Generate Kursi Otomatis</h4>
                <small class="text-muted">Membuat kursi berdasarkan jumlah kursi di tiap gerbong</small>
            </div>

            <?php
            if(isset($_POST['generate']) && isset($_POST['id_kereta'])){

                $id_kereta = intval($_POST['id_kereta']);

                $q = $koneksi->query("SELECT * FROM gerbong WHERE id_kereta = $id_kereta");

                if($q->num_rows > 0){

                    while($g = $q->fetch_assoc()){
                        $id_gerbong = $g['id_gerbong'];
                        $kode_gerbong = $g['kode_gerbong'];
                        $jumlah_kursi = $g['jumlah_kursi'];

                        for($i=1; $i <= $jumlah_kursi; $i++){
                            $nomor_kursi = $kode_gerbong . "-" . str_pad($i, 2, "0", STR_PAD_LEFT);

                            $sql = "INSERT INTO kursi (id_kereta, id_gerbong, nomor_kursi, status)
                                    VALUES ($id_kereta, $id_gerbong, '$nomor_kursi', 'kosong')";

                            if(!$koneksi->query($sql)){
                                echo "<div class='error-text'>❌ Gagal insert $nomor_kursi: ".$koneksi->error."</div>";
                            }
                        }

                        echo "<div class='success-text'>✔ Kursi untuk Gerbong $kode_gerbong berhasil dibuat.</div>";
                    }

                } else {
                    echo "<div class='error-text'>Gerbong tidak ditemukan.</div>";
                }

            } else {
                echo "<div class='error-text'>Akses tidak valid.</div>";
            }
            ?>

            <div class="mt-4">
                <a href="kereta.php" class="btn btn-primary">Kembali ke Data Kereta</a>
            </div>

        </div>
    </div>

</body>

</html>