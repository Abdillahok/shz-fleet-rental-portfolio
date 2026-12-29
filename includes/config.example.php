<?php
// Salin file ini menjadi config.php dan sesuaikan kredensial database Anda.
if (session_status() == PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.use_strict_mode', 1);
    if (isset($_SERVER['HTTPS']) && ($_SERVER['HTTPS'] === 'on' || $_SERVER['HTTPS'] === 1 || $_SERVER['SERVER_PORT'] == 443)) {
        ini_set('session.cookie_secure', 1);
    }
}

$myHost = "localhost";
$myUser = "root";
$myPass = "";
$myDbs  = "rental_shz";

$koneksidb = mysqli_connect($myHost, $myUser, $myPass, $myDbs);
if (!$koneksidb) {
    error_log("Database connection failed: " . mysqli_connect_error());
    die("Sistem sedang mengalami gangguan teknis. Silakan coba beberapa saat lagi.");
}
?>

