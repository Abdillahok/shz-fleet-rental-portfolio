<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

include('includes/config.php');
include('includes/library.php');

$kode = isset($_POST['kode']) ? trim($_POST['kode']) : '';
$stt = "Menunggu Validasi Pembayaran";

if(!isset($_FILES['img1']) || $_FILES['img1']['error'] != 0){
    $_SESSION['flash_alert'] = 'File tidak ditemukan atau error upload.';
    header("Location: corporate-dashboard.php?tab=payment&ref=" . urlencode($kode));
    exit;
}

$allowed = array('jpg', 'jpeg', 'png', 'pdf');
$ext = strtolower(pathinfo($_FILES['img1']['name'], PATHINFO_EXTENSION));

if(!in_array($ext, $allowed) || $_FILES['img1']['size'] > 5 * 1024 * 1024){
    $_SESSION['flash_alert'] = 'Format file tidak didukung atau ukuran terlalu besar (max 5MB).';
    header("Location: corporate-dashboard.php?tab=payment&ref=" . urlencode($kode));
    exit;
}

// Generate nama file acak yang aman
$newimg1 = bin2hex(random_bytes(16)) . '.' . $ext;
$target_dir = 'image/bukti/';
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
}
$target = $target_dir . $newimg1;

if(move_uploaded_file($_FILES['img1']['tmp_name'], $target)){
    // Menggunakan Prepared Statements untuk mencegah SQL Injection
    $stmt = $koneksidb->prepare("UPDATE booking SET bukti_bayar = ?, status = ? WHERE kode_booking = ?");
    $stmt->bind_param("sss", $newimg1, $stt, $kode);
    
    if($stmt->execute()){
        $_SESSION['flash_alert'] = 'Upload Bukti Pembayaran Berhasil!';
        header("Location: corporate-dashboard.php?tab=bookings");
        exit;
    } else {
        @unlink($target);
        error_log("Gagal update sewa: " . $stmt->error);
        $_SESSION['flash_alert'] = 'Ops, terjadi kesalahan saat menyimpan data. Silakan coba lagi.';
        header("Location: corporate-dashboard.php?tab=payment&ref=" . urlencode($kode));
        exit;
    }
    $stmt->close();
} else {
    $_SESSION['flash_alert'] = 'Gagal memindahkan file upload.';
    header("Location: corporate-dashboard.php?tab=payment&ref=" . urlencode($kode));
    exit;
}
?>