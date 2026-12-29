<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

include('includes/config.php');

// If already logged in, redirect
if (isset($_SESSION['login'])) {
    header("Location: corporate-dashboard.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_perusahaan = mysqli_real_escape_string($koneksidb, trim($_POST['nama_perusahaan']));
    $bidang_usaha = mysqli_real_escape_string($koneksidb, trim($_POST['bidang_usaha']));
    $alamat = mysqli_real_escape_string($koneksidb, trim($_POST['alamat']));
    
    $pic_name = mysqli_real_escape_string($koneksidb, trim($_POST['pic_name']));
    $jabatan = mysqli_real_escape_string($koneksidb, trim($_POST['jabatan']));
    $email_perusahaan = mysqli_real_escape_string($koneksidb, trim($_POST['email_perusahaan']));
    $pic_telp = mysqli_real_escape_string($koneksidb, trim($_POST['pic_telp']));
    
    $password = mysqli_real_escape_string($koneksidb, trim($_POST['password']));
    $confirm_password = mysqli_real_escape_string($koneksidb, trim($_POST['confirm_password']));

    // Validasi input wajib
    if (empty($nama_perusahaan) || empty($bidang_usaha) || empty($alamat) || empty($pic_name) || empty($jabatan) || empty($email_perusahaan) || empty($pic_telp) || empty($password)) {
        $_SESSION['flash_alert'] = 'Semua field wajib diisi!';
        header("Location: regist.php?type=corporate");
        exit();
    } elseif ($password != $confirm_password) {
        $_SESSION['flash_alert'] = 'Password tidak cocok!';
        header("Location: regist.php?type=corporate");
        exit();
    } elseif (!filter_var($email_perusahaan, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash_alert'] = 'Email perusahaan tidak valid!';
        header("Location: regist.php?type=corporate");
        exit();
    }

    // Cek email sudah terdaftar
    $query = "SELECT email_perusahaan FROM corporate_profiles WHERE email_perusahaan = '$email_perusahaan'";
    $result = mysqli_query($koneksidb, $query);
    if (mysqli_num_rows($result) > 0) {
        $_SESSION['flash_alert'] = 'Email sudah terdaftar';
        header("Location: regist.php?type=corporate");
        exit();
    }

    // Cek email PIC juga di users table
    $query_pic = "SELECT email FROM users WHERE email = '$email_perusahaan'";
    $result_pic = mysqli_query($koneksidb, $query_pic);
    if (mysqli_num_rows($result_pic) > 0) {
        $_SESSION['flash_alert'] = 'Email sudah terdaftar';
        header("Location: regist.php?type=corporate");
        exit();
    }

    // 1. Validasi & Unggah File NPWP Perusahaan
    $allowed_ext = array('jpg', 'jpeg', 'png', 'gif', 'pdf');
    
    if (!isset($_FILES['npwp_file']) || $_FILES['npwp_file']['error'] != 0) {
        $_SESSION['flash_alert'] = 'File NPWP Perusahaan wajib diunggah!';
        header("Location: regist.php?type=corporate");
        exit();
    }
    
    if (!isset($_FILES['siup_file']) || $_FILES['siup_file']['error'] != 0) {
        $_SESSION['flash_alert'] = 'File SIUP / Dokumen Perizinan wajib diunggah!';
        header("Location: regist.php?type=corporate");
        exit();
    }

    $npwp_name = $_FILES["npwp_file"]["name"];
    $siup_name = $_FILES["siup_file"]["name"];

    $npwp_ext = strtolower(pathinfo($npwp_name, PATHINFO_EXTENSION));
    $siup_ext = strtolower(pathinfo($siup_name, PATHINFO_EXTENSION));

    if (!in_array($npwp_ext, $allowed_ext) || !in_array($siup_ext, $allowed_ext)) {
        $_SESSION['flash_alert'] = 'Format file NPWP atau SIUP tidak valid! Hanya diperbolehkan PDF, JPG, JPEG, atau PNG.';
        header("Location: regist.php?type=corporate");
        exit();
    }

    // Generate nama file acak yang unik (Mencegah Overwrite & Directory Traversal)
    $new_npwp_file = bin2hex(random_bytes(16)) . '.' . $npwp_ext;
    $new_siup_file = bin2hex(random_bytes(16)) . '.' . $siup_ext;

    // Pastikan direktori tujuan tersedia
    $upload_dir = 'image/id/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    move_uploaded_file($_FILES["npwp_file"]["tmp_name"], $upload_dir . $new_npwp_file);
    move_uploaded_file($_FILES["siup_file"]["tmp_name"], $upload_dir . $new_siup_file);

    // Insert ke corporate_profiles dengan dokumen file baru
    $insert_query = "INSERT INTO corporate_profiles 
    (nama_perusahaan, bidang_usaha, email_perusahaan, no_telepon, alamat, pic_name, jabatan, pic_email, pic_telp, npwp, siup, status) 
    VALUES 
    ('$nama_perusahaan', '$bidang_usaha', '$email_perusahaan', '$pic_telp', '$alamat', '$pic_name', '$jabatan', '$email_perusahaan', '$pic_telp', '$new_npwp_file', '$new_siup_file', 'pending')";
    
    if (mysqli_query($koneksidb, $insert_query)) {
        $id_corporate = mysqli_insert_id($koneksidb);
        
        // Insert ke users table dengan role corporate_admin, sediakan string kosong untuk ktp & kk
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        $user_query = "INSERT INTO users 
        (nama_user, email, password, telp, id_corporate, user_type, role, ktp, kk, RegDate) 
        VALUES 
        ('$pic_name', '$email_perusahaan', '$password_hash', '$pic_telp', '$id_corporate', 'corporate', 'corporate_admin', '', '', NOW())";
        
        if (mysqli_query($koneksidb, $user_query)) {
            $_SESSION['flash_alert'] = 'Pendaftaran berhasil! Akun B2B Anda sedang menunggu persetujuan admin. Silakan login.';
            $_SESSION['register_email'] = $email_perusahaan;
            header("Location: index.php");
            exit();
        } else {
            $_SESSION['flash_alert'] = 'Error membuat akun user PIC!';
            header("Location: regist.php?type=corporate");
            exit();
        }
    } else {
        error_log("Error mendaftar perusahaan B2B: " . mysqli_error($koneksidb));
        $_SESSION['flash_alert'] = 'Error mendaftar profil perusahaan!';
        header("Location: regist.php?type=corporate");
        exit();
    }
} else {
    // If accessed directly via GET, redirect to regist.php with B2B selected
    header("Location: regist.php?type=corporate");
    exit();
}
?>
