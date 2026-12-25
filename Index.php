<?php
session_start();

// Kalau sudah login, langsung redirect sesuai role
if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] == 'admin') {
        header("Location: admin/kereta.php");
        exit;
    } elseif ($_SESSION['user']['role'] == 'petugas') {
        header("Location: petugas/pembayaran.php");
        exit;
    } elseif ($_SESSION['user']['role'] == 'pengguna') {
        header("Location: user/cari_jadwal.php");
        exit;
    }
}

include 'includes/header.php';
?>

<div class="text-center py-5">
    <h1 class="display-4 fw-bold text-primary">Selamat Datang di Aplikasi Tiket Kereta</h1>
    <p class="lead mb-4">Pesan tiket kereta dengan mudah, cepat, dan aman.</p>

    <a href="auth/login.php" class="btn btn-primary btn-lg px-4 me-2">Login</a>
    <a href="auth/register.php" class="btn btn-outline-primary btn-lg px-4">Daftar</a>
</div>

<?php include 'includes/footer.php'; ?>
