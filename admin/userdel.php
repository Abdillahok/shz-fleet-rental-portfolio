<?php
session_start();
error_reporting(0);
include('includes/config.php');
if(strlen($_SESSION['alogin'])==0){	
header('location:index.php');
}
else{
if(isset($_GET['email'])){
	$id	= $_GET['email'];
	// Hapus data corporate_profiles (jika ada)
	$sqlCorporate = "DELETE FROM corporate_profiles WHERE pic_email='$id'";
	mysqli_query($koneksidb, $sqlCorporate);
	
	// Hapus data user
	$mySql	= "DELETE FROM users WHERE email='$id'";
	$myQry	= mysqli_query($koneksidb, $mySql);
	$_SESSION['flash_alert'] = "Data user berhasil dihapus.";
header("Location: reg-users.php");
exit;
}else {
	$_SESSION['flash_alert'] = "Terjadi kesalahan, silahkan coba lagi!.";
header("Location: reg-users.php");
exit;
}
}
?>