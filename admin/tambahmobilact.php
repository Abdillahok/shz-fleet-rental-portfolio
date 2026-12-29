<?php
session_start();
include('includes/config.php');
error_reporting(0);

$vehicletitle=mysqli_real_escape_string($koneksidb, $_POST['vehicletitle']);
$brand=mysqli_real_escape_string($koneksidb, $_POST['brandname']);
$nopol=mysqli_real_escape_string($koneksidb, $_POST['nopol']);
$vehicleoverview=mysqli_real_escape_string($koneksidb, $_POST['vehicalorcview']);
$priceperday=intval($_POST['priceperday']);
$fueltype=mysqli_real_escape_string($koneksidb, $_POST['fueltype']);
$modelyear=intval($_POST['modelyear']);
$seatingcapacity=intval($_POST['seatingcapacity']);
$airconditioner=intval($_POST['airconditioner']);
$powerdoorlocks=intval($_POST['powerdoorlocks']);
$antilockbrakingsys=intval($_POST['antilockbrakingsys']);
$brakeassist=intval($_POST['brakeassist']);
$powersteering=intval($_POST['powersteering']);
$driverairbag=intval($_POST['driverairbag']);
$passengerairbag=intval($_POST['passengerairbag']);
$powerwindow=intval($_POST['powerwindow']);
$cdplayer=intval($_POST['cdplayer']);
$centrallocking=intval($_POST['centrallocking']);
$crashcensor=intval($_POST['crashcensor']);
$leatherseats=intval($_POST['leatherseats']);

$image_allowed = array('jpg', 'jpeg', 'png', 'gif');
$doc_allowed = array('jpg', 'jpeg', 'png', 'pdf');

function secure_upload($file_field, $allowed_exts, $required = false) {
    if (empty($_FILES[$file_field]['name'])) {
        if ($required) {
            $_SESSION['flash_alert'] = "File $file_field harus diunggah!";
            header("Location: tambahmobil.php");
            exit;
        }
        return "";
    }
    
    $filename = $_FILES[$file_field]['name'];
    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (!in_array($file_ext, $allowed_exts)) {
        $_SESSION['flash_alert'] = "Format file $file_field tidak valid! Diperbolehkan: " . implode(', ', $allowed_exts);
        header("Location: tambahmobil.php");
        exit;
    }
    
    $new_name = md5(time() . rand(100, 999) . $filename) . '.' . $file_ext;
    if (move_uploaded_file($_FILES[$file_field]['tmp_name'], "img/vehicleimages/" . $new_name)) {
        return $new_name;
    }
    return "";
}

$vimage1 = secure_upload('img1', $image_allowed, true);
$vimage2 = secure_upload('img2', $image_allowed, true);
$vimage3 = secure_upload('img3', $image_allowed, true);
$vimage4 = secure_upload('img4', $image_allowed, true);
$vimage5 = secure_upload('img5', $image_allowed);

$file_stnk = secure_upload('file_stnk', $doc_allowed);
$file_kir = secure_upload('file_kir', $doc_allowed);
$file_other = secure_upload('file_other', $doc_allowed);

$vehicle_type=mysqli_real_escape_string($koneksidb, $_POST['vehicle_type']);
$status_kendaraan=mysqli_real_escape_string($koneksidb, $_POST['status_kendaraan']);
$jam_servis_terakhir=0;
$km_terakhir=!empty($_POST['km_terakhir']) ? intval($_POST['km_terakhir']) : 0;
$sertifikasi=mysqli_real_escape_string($koneksidb, $_POST['sertifikasi']);

$sql 	= "INSERT INTO mobil (nama_mobil,id_merek,nopol,deskripsi,harga,bb,tahun,seating,image1,image2,image3,image4,image5,
			AirConditioner,PowerDoorLocks,AntiLockBrakingSystem,BrakeAssist,PowerSteering,DriverAirbag,PassengerAirbag,
			PowerWindows,CDPlayer,CentralLocking,CrashSensor,LeatherSeats,vehicle_type,status_kendaraan,jam_servis_terakhir,km_terakhir,sertifikasi,
			file_stnk,file_kir,file_other)
			VALUES ('$vehicletitle','$brand','$nopol','$vehicleoverview','$priceperday','$fueltype','$modelyear','$seatingcapacity',
			'$vimage1','$vimage2','$vimage3','$vimage4','$vimage5','$airconditioner','$powerdoorlocks','$antilockbrakingsys',
			'$brakeassist','$powersteering','$driverairbag','$passengerairbag','$powerwindow','$cdplayer','$centrallocking',
			'$crashcensor','$leatherseats','$vehicle_type','$status_kendaraan','$jam_servis_terakhir','$km_terakhir','$sertifikasi',
			'$file_stnk','$file_kir','$file_other')";
$query 	= mysqli_query($koneksidb,$sql);
if($query){
	$_SESSION['flash_alert'] = "Berhasil tambah data.";
	header("Location: mobil.php");
	exit;
}else {
	echo "No Error : ".mysqli_errno($koneksidb);
	echo "<br/>";
	echo "Pesan Error : ".mysqli_error($koneksidb);

	$_SESSION['flash_alert'] = "Terjadi kesalahan, silahkan coba lagi!.";
	header("Location: tambahmobil.php");
	exit;
}
?>