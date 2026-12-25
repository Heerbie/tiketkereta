<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

if (!is_logged() || !is_admin()) { 
    header("Location: ../auth/login.php"); 
    exit;
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { 
    header("Location: kereta.php"); 
    exit; 
}

$stmt = $koneksi->prepare("SELECT * FROM kereta WHERE id_kereta=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) { 
    header("Location: kereta.php"); 
    exit; 
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $nama = $koneksi->real_escape_string($_POST['nama']);
    $jumlah_gerbong = intval($_POST['jumlah_gerbong']);

    $sql = "UPDATE kereta SET nama=?, jumlah_gerbong=? WHERE id_kereta=?";
    $up = $koneksi->prepare($sql);
    $up->bind_param("sii", $nama, $jumlah_gerbong, $id);
    
    if ($up->execute()) {
        header("Location: kereta.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kereta - Sistem Kereta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');

        body {
            background: #f0f2f5;
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card-edit {
            background: #ffffff;
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            width: 100%;
            max-width: 450px;
            padding: 2.5rem;
        }

        .icon-circle {
            width: 50px;
            height: 50px;
            background: #4e73df;
            color: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 1.5rem;
        }

        h3 {
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.5rem;
        }

        .sub-title {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 2rem;
        }

        .form-label {
            font-weight: 600;
            color: #334155;
            font-size: 0.85rem;
        }

        .form-control {
            border-radius: 10px;
            padding: 12px;
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
        }

        .form-control:focus {
            box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.15);
            border-color: #4e73df;
            background-color: #fff;
        }

        .btn-save {
            background: #4e73df;
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s;
            margin-top: 1rem;
        }

        .btn-save:hover {
            background: #2e59d9;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 115, 223, 0.3);
        }

        .btn-cancel {
            background: transparent;
            color: #64748b;
            border: none;
            text-align: center;
            display: block;
            margin-top: 1rem;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .btn-cancel:hover {
            color: #1e293b;
        }
    </style>
</head>
<body>

    <div class="card-edit">
        <div class="icon-circle">
            <i class="bi bi-pencil-square"></i>
        </div>
        <h3>Edit Data Kereta</h3>
        <p class="sub-title">Perbarui informasi unit kereta api Anda.</p>

        <form method="post">
            <div class="mb-3">
                <label class="form-label">Nama Kereta</label>
                <input type="text" name="nama" class="form-control" 
                       value="<?= htmlspecialchars($data['nama']) ?>" required>
            </div>
            
            <div class="mb-4">
                <label class="form-label">Jumlah Gerbong</label>
                <input type="number" name="jumlah_gerbong" class="form-control" 
                       value="<?= $data['jumlah_gerbong'] ?>" required>
            </div>

            <button type="submit" name="update" class="btn btn-primary btn-save w-100">
                Simpan Perubahan
            </button>
            
            <a href="kereta.php" class="btn-cancel">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke daftar
            </a>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>