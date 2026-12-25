<?php
session_start();
// Naik 1 tingkat keluar dari folder 'user', lalu masuk ke 'config'
require_once "../config/koneksi.php"; 

if (isset($_POST['id_pemesanan'])) {
    $id_pemesanan = intval($_POST['id_pemesanan']);
    
    $stmt = $koneksi->prepare("UPDATE detail_pemesanan SET status_cetak = 'sudah cetak' WHERE id_pemesanan = ?");
    $stmt->bind_param("i", $id_pemesanan);
    $stmt->execute();
    $stmt->close();
}
?>