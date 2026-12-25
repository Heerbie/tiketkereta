<?php
require_once "../config/koneksi.php";
if (isset($_POST['id_pemesanan'])) {
    $id_pemesanan = intval($_POST['id_pemesanan']);
    $koneksi->query("UPDATE detail_pemesanan SET status_cetak = 'sudah cetak' WHERE id_pemesanan = $id_pemesanan");
}
?>