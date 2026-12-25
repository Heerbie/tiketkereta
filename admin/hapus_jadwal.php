<?php
session_start();
require_once "../config/koneksi.php";

// Pastikan hanya admin yang bisa akses
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Gunakan prepared statement untuk keamanan
    $stmt = $koneksi->prepare("DELETE FROM jadwal WHERE id_jadwal = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo "<script>alert('Jadwal berhasil dihapus!'); window.location='jadwal.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus jadwal!'); window.location='jadwal.php';</script>";
    }
} else {
    header("Location: jadwal.php");
}
?>