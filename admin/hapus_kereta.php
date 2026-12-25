<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/function.php";

// Cek Login & role admin
if (!is_logged() || !is_admin()) {
    redirect("../auth/login.php");
}

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    // Hapus kursi terkait kereta ini
    $sqlKursi = "DELETE FROM kursi WHERE id_kereta=?";
    $stmtK = $koneksi->prepare($sqlKursi);
    $stmtK->bind_param("i", $id);
    $stmtK->execute();

    // Hapus gerbong terkait kereta ini
    $sqlGerbong = "DELETE FROM gerbong WHERE id_kereta=?";
    $stmtG = $koneksi->prepare($sqlGerbong);
    $stmtG->bind_param("i", $id);
    $stmtG->execute();

    // Terakhir hapus kereta
    $sqlKereta = "DELETE FROM kereta WHERE id_kereta=?";
    $stmt = $koneksi->prepare($sqlKereta);
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

// Redirect kembali ke halaman kereta
header("Location: kereta.php");
exit;
?>