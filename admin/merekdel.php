<?php
session_start();
error_reporting(0);
include('includes/config.php');
if(strlen($_SESSION['alogin'])==0){	
header('location:index.php');
}
else{
if(isset($_GET['id'])){
	$id	= $_GET['id'];
	$mySql	= "DELETE FROM merek WHERE id_merek='$id'";
	$myQry	= mysqli_query($koneksidb, $mySql);
	$_SESSION['flash_alert'] = "Data berhasil dihapus.";
header("Location: merek.php");
exit;
}else {
	$_SESSION['flash_alert'] = "Terjadi kesalahan, silahkan coba lagi!.";
header("Location: merek.php");
exit;
}
}
?>