<?php
function is_logged() {
    return isset($_SESSION['user']);
}

function is_admin() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] == 'admin';
}

function is_petugas() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] == 'petugas';
}

function is_pengguna() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] == 'pengguna';
}

function redirect($url) {
    header("Location: $url");
    exit;
}
?>