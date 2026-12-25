<?php
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "tiketkereta";

$koneksi = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($koneksi->connect_errno) {
    die("Gagal konek: " . $koneksi->connect_error);
}

$koneksi->set_charset("utf8mb4");
?>
