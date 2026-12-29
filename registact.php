<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

include('includes/config.php');

$fname = trim($_POST['fullname']);
$email = trim($_POST['emailid']); 
$mobile = preg_replace('/[^0-9+]/', '', trim($_POST['mobileno'])); // Hanya angka & +
$mobile = substr($mobile, 0, 15); // Maksimal 15 karakter
$alamat = trim($_POST['alamat']); 
$pass = $_POST['pass'];
$conf = $_POST['conf'];

if($conf != $pass){
    $_SESSION['flash_alert'] = 'Password tidak sama!';
    header("Location: regist.php");
    exit();
}

// 1. Validasi Unggulan File Upload yang Aman
$allowed_ext = array('jpg', 'jpeg', 'png', 'gif', 'pdf');



// Cek apakah file benar-benar diupload
if (empty($_FILES["img1"]["name"]) || empty($_FILES["img2"]["name"])) {
    $_SESSION['flash_alert'] = 'Anda wajib mengupload foto KTP dan SIM untuk mendaftar!';
    header("Location: regist.php");
    exit();
}

$file1_name = $_FILES["img1"]["name"];
$file2_name = $_FILES["img2"]["name"];

$file1_ext = strtolower(pathinfo($file1_name, PATHINFO_EXTENSION));
$file2_ext = strtolower(pathinfo($file2_name, PATHINFO_EXTENSION));

if (!in_array($file1_ext, $allowed_ext) || !in_array($file2_ext, $allowed_ext)) {
    $_SESSION['flash_alert'] = 'Format file KTP atau SIM tidak valid! Hanya diperbolehkan JPG, JPEG, PNG, GIF, atau PDF.';
    header("Location: regist.php");
    exit();
}

// Generate nama file acak yang unik (Mencegah Directory Traversal dan penumpukan nama file)
$newimg1 = bin2hex(random_bytes(16)) . '.' . $file1_ext;
$newimg2 = bin2hex(random_bytes(16)) . '.' . $file2_ext;

// Pastikan direktori tujuan tersedia
$upload_dir = 'image/id/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

move_uploaded_file($_FILES["img1"]["tmp_name"], $upload_dir . $newimg1);
move_uploaded_file($_FILES["img2"]["tmp_name"], $upload_dir . $newimg2);

// 2. Gunakan Prepared Statements untuk verifikasi email
$stmt_cek = $koneksidb->prepare("SELECT email FROM users WHERE email = ?");
$stmt_cek->bind_param("s", $email);
$stmt_cek->execute();
$res_cek = $stmt_cek->get_result();

if($res_cek->num_rows > 0){
    $_SESSION['flash_alert'] = 'Email sudah terdaftar';
    $stmt_cek->close();
    header("Location: regist.php");
    exit();
}
$stmt_cek->close();

// 3. Hash password dengan BCrypt & insert menggunakan Prepared Statement
$password_hash = password_hash($pass, PASSWORD_BCRYPT);

$stmt_insert = $koneksidb->prepare("INSERT INTO users(nama_user, email, telp, password, alamat, ktp, kk, user_type, RegDate) VALUES(?, ?, ?, ?, ?, ?, ?, 'individual', NOW())");
$stmt_insert->bind_param("sssssss", $fname, $email, $mobile, $password_hash, $alamat, $newimg1, $newimg2);

if($stmt_insert->execute()){
    $_SESSION['flash_alert'] = 'Registrasi berhasil. Sekarang anda bisa login.';
    header("Location: index.php");
    exit();
} else {
    error_log("Gagal registrasi user: " . $stmt_insert->error);
    $_SESSION['flash_alert'] = 'Ops, terjadi kesalahan saat menyimpan data. Silahkan coba lagi.';
    header("Location: regist.php");
    exit();
}
$stmt_insert->close();
?>