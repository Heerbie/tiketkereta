<?php
session_start();
require_once "../config/koneksi.php";

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = trim($_POST['nama']);
    $pwd = trim($_POST['password']);

    $sql = "SELECT * FROM user WHERE nama = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param('s', $nama);
    $stmt->execute(); // WAJIB
    $res = $stmt->get_result();

    if ($res->num_rows == 1) {
        $user = $res->fetch_assoc();

        if (password_verify($pwd, $user['password'])) {

            // Mendaftarkan session satu per satu agar dikenali oleh file kereta.php Anda
            $_SESSION['login'] = true;
            $_SESSION['username'] = $user['nama'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['id_user'] = $user['id_user'];

            // Tetap pertahankan array 'user' jika ada file lain yang telanjur memakainya
            $_SESSION['user'] = [
                'id_user' => $user['id_user'],
                'nama' => $user['nama'],
                'role' => $user['role']
            ];

            // PERBAIKAN DI SINI: Mengatur arah redirect berdasarkan role
            if (strtolower(trim($user['role'])) === 'admin') {
                header("Location: ../admin/kereta.php");
            } elseif (strtolower(trim($user['role'])) === 'petugas') {
                // Diarahkan langsung ke folder petugas/petugasdashboard.php
                header("Location: ../petugas/petugasdashboard.php");
            } else {
                header("Location: ../user/cari_jadwal.php");
            }
            exit;

        } else {
            $error = "Password Salah";
        }
    } else {
        $error = "User tidak ditemukan";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body {
            margin: 0;
            padding: 0;
            height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #4e73df, #1cc88a);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-card {
            background: #ffffff;
            width: 100%;
            max-width: 400px;
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            animation: fadeIn 0.6s ease-in-out;
        }

        .login-title {
            text-align: center;
            font-weight: 600;
            margin-bottom: 25px;
            color: #333;
        }

        .form-control {
            border-radius: 8px;
            padding: 10px;
            border: 1px solid #ddd;
            transition: 0.3s;
        }

        .form-control:focus {
            border-color: #4e73df;
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }

        .btn-primary {
            width: 100%;
            border-radius: 8px;
            padding: 10px;
            background: #4e73df;
            border: none;
            font-weight: 500;
            transition: 0.3s;
        }

        .btn-primary:hover {
            background: #2e59d9;
        }

        .register-link {
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
        }

        .alert {
            border-radius: 8px;
            font-size: 14px;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>

</head>

<body>
    <div class="login-card">
        <h2 class="login-title">Login</h2>

        <?php if (!empty($error)): ?>
        <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" class="needs-validation" novalidate>
            <div class="mb-3">
                <label class="form-label">Nama</label>
                <input type="text" name="nama" class="form-control" placeholder="Masukkan Nama" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Masukkan Password" required>
            </div>

            <button type="submit" class="btn btn-primary">Masuk</button>
        </form>


        <div class="register-link">
            <p class="mb-0">Belum Punya Akun
                <a href="register.php" class="link-primary text-decoration-none">Daftar</a>
            </p>
        </div>
    </div>
</body>

</html>