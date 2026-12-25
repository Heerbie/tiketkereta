<?php
session_start();
require_once "../config/koneksi.php";

// validasi session
if (!isset($_SESSION['user']) || !isset($_SESSION['tmp_pesan'])) {
    die("Akses tidak valid.");
}

// ambil data
$id_user = (int)$_SESSION['user']['id_user'];
$id_jadwal = (int)$_POST['id_jadwal'];
$jumlah = (int)$_POST['jumlah_penumpang'];
$kursi = $_POST['kursi'];
$nama_penumpang = $_POST['nama_penumpang'];
$nik_penumpang = $_POST['nik_penumpang'];

// ambil harga dari DB
$res = $koneksi->query("SELECT harga FROM jadwal WHERE id_jadwal = $id_jadwal");
$data = $res->fetch_assoc();

if (!$data) {
    die("Jadwal tidak ditemukan.");
}

$total_harga = $data['harga'] * $jumlah;

// mulai transaksi
$koneksi->begin_transaction();

try {

    // =========================
    // 1. SIMPAN PEMESANAN
    // =========================
    $stmt = $koneksi->prepare("INSERT INTO pemesanan 
        (id_user, id_jadwal, jumlah_penumpang, total_harga, status_pembayaran) 
        VALUES (?, ?, ?, ?, ?)");

    $status = "belum lunas";

    $stmt->bind_param("iiiis", $id_user, $id_jadwal, $jumlah, $total_harga, $status);
    $stmt->execute();

    $id_pemesanan = $koneksi->insert_id;

    // =========================
    // 2. PREPARE QUERY
    // =========================
    $stmtPen = $koneksi->prepare("INSERT INTO penumpang (nama, nik) VALUES (?, ?)");
    $stmtDetail = $koneksi->prepare("INSERT INTO detail_pemesanan 
    (id_pemesanan, id_kursi, id_penumpang, kode, status_cetak) 
    VALUES (?, ?, ?, ?, ?)");

    // =========================
    // 3. LOOP DATA
    // =========================
    foreach ($kursi as $i => $k) {

        $nama = $nama_penumpang[$i];
        $nik = $nik_penumpang[$i];

        // insert penumpang
        $stmtPen->bind_param("ss", $nama, $nik);
        $stmtPen->execute();

        $id_penumpang = $koneksi->insert_id;

        // 🔥 generate kode tiket unik
        $kode = strtoupper(uniqid("TKT"));

        $status_cetak = "belum cetak";

        $id_kursi = (int)$k;

        // insert detail
        $stmtDetail->bind_param("iiiss", $id_pemesanan, $id_kursi, $id_penumpang, $kode, $status_cetak);
        $stmtDetail->execute();
}

    // =========================
    // 4. COMMIT
    // =========================
    $koneksi->commit();

    // hapus session sementara
    unset($_SESSION['tmp_pesan']);

    // redirect ke pembayaran
    header("Location: pembayaran.php?id_pemesanan=$id_pemesanan");
    exit;

} catch (Exception $e) {

    $koneksi->rollback();
    echo "Gagal menyimpan pemesanan: " . $e->getMessage();
}