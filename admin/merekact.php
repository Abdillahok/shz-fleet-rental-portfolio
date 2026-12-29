<?php
include('includes/config.php');
$brand	= $_POST['brand'];
$sql 	= "INSERT INTO merek (nama_merek) VALUES ('$brand')";
$query 	= mysqli_query($koneksidb,$sql);
if($query){
	$_SESSION['flash_alert'] = "Berhasil tambah data.";
header("Location: merek.php");
exit;

}else {
	$_SESSION['flash_alert'] = "Terjadi kesalahan, silahkan coba lagi!.";
header("Location: tambahmerek.php");
exit;

}
?>