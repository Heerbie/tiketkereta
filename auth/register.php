<?php
session_start();
require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $nama     = $koneksi->real_escape_string($_POST['nama']);
    $nik      = $koneksi->real_escape_string($_POST['nik']);
    $no_tlp   = $koneksi->real_escape_string($_POST['no_tlp']);
    $password = $_POST['password'];

    // Validasi sederhana
    if (empty($nama) || empty($nik) || empty($no_tlp) || empty($password)) {
        $error = "Semua field wajib diisi!";
    } else {

        // Cek apakah NIK sudah terdaftar
        $cek = $koneksi->prepare("SELECT id_user FROM user WHERE nik = ?");
        $cek->bind_param("s", $nik);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $error = "NIK sudah terdaftar!";
        } else {

            $password_hash = password_hash($password, PASSWORD_BCRYPT);

            $sql  = "INSERT INTO user (nik,no_tlp,nama,password,role) VALUES (?,?,?,?, 'pengguna')";
            $stmt = $koneksi->prepare($sql);
            $stmt->bind_param("ssss", $nik, $no_tlp, $nama, $password_hash);

            if ($stmt->execute()) {
                $success = "Registrasi sukses. <a href='login.php' class='alert-link'>Login</a>";
            } else {
                $error = "Gagal mendaftar : " . $koneksi->error;
            }

            $stmt->close();
        }

        $cek->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f4f6f9;
        }
        .register-card {
            max-width: 450px;
            margin: 80px auto;
            padding: 30px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .register-title {
            text-align: center;
            margin-bottom: 20px;
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="register-card">
    <h2 class="register-title">Registrasi</h2>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success py-2"><?php echo $success ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="mb-3">
            <label class="form-label">Nama</label>
            <input type="text" name="nama" class="form-control" placeholder="Nama lengkap" required>
        </div>

        <div class="mb-3">
            <label class="form-label">NIK</label>
            <input type="text" name="nik" class="form-control" placeholder="Masukkan NIK" required>
        </div>

        <div class="mb-3">
            <label class="form-label">No Telepon</label>
            <input type="text" name="no_tlp" class="form-control" placeholder="Masukkan nomor telepon" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
        </div>

        <button type="submit" class="btn btn-primary w-100">Daftar</button>

        <div class="text-center mt-3">
            Sudah punya akun? <a href="login.php">Login</a>
        </div>
    </form>
</div>

</body>
</html>
