<?php
include('includes/config.php');
$id		= $_POST['id'];
$brand	= $_POST['brand'];
$sql 	= "UPDATE merek SET nama_merek='$brand' WHERE id_merek='$id'";
$query 	= mysqli_query($koneksidb,$sql);
if($query){
	$_SESSION['flash_alert'] = "Berhasil edit data.";
header("Location: merek.php");
exit;

}else {
	$_SESSION['flash_alert'] = "Terjadi kesalahan, silahkan coba lagi!.";
header("Location: merekedit.php?id=$id");
exit;

}
?>