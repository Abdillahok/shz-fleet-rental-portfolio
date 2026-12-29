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
$id=mysqli_real_escape_string($koneksidb, $_POST['id']);
$vehicle_type=mysqli_real_escape_string($koneksidb, $_POST['vehicle_type']);
$status_kendaraan=mysqli_real_escape_string($koneksidb, $_POST['status_kendaraan']);
$jam_servis_terakhir=0;
$km_terakhir=!empty($_POST['km_terakhir']) ? intval($_POST['km_terakhir']) : 0;
$sertifikasi=mysqli_real_escape_string($koneksidb, $_POST['sertifikasi']);

$doc_allowed = array('jpg', 'jpeg', 'png', 'pdf');

function secure_upload_edit($file_field, $allowed_exts, $old_filename, $id) {
    if (empty($_FILES[$file_field]['name'])) {
        return $old_filename;
    }
    
    $filename = $_FILES[$file_field]['name'];
    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (!in_array($file_ext, $allowed_exts)) {
        $_SESSION['flash_alert'] = "Format file $file_field tidak valid! Diperbolehkan: " . implode(', ', $allowed_exts);
        header("Location: mobiledit.php?id=$id");
        exit;
    }
    
    // Clean old file if exists
    if (!empty($old_filename) && file_exists("img/vehicleimages/" . $old_filename)) {
        @unlink("img/vehicleimages/" . $old_filename);
    }
    
    $new_name = md5(time() . rand(100, 999) . $filename) . '.' . $file_ext;
    if (move_uploaded_file($_FILES[$file_field]['tmp_name'], "img/vehicleimages/" . $new_name)) {
        return $new_name;
    }
    return $old_filename;
}

$old_stnk = mysqli_real_escape_string($koneksidb, $_POST['old_file_stnk']);
$old_kir = mysqli_real_escape_string($koneksidb, $_POST['old_file_kir']);
$old_other = mysqli_real_escape_string($koneksidb, $_POST['old_file_other']);

$file_stnk = secure_upload_edit('file_stnk', $doc_allowed, $old_stnk, $id);
$file_kir = secure_upload_edit('file_kir', $doc_allowed, $old_kir, $id);
$file_other = secure_upload_edit('file_other', $doc_allowed, $old_other, $id);

$sql="UPDATE mobil SET nama_mobil='$vehicletitle',nopol='$nopol',id_merek='$brand',deskripsi='$vehicleoverview',harga='$priceperday',bb='$fueltype',tahun='$modelyear',
	seating='$seatingcapacity',AirConditioner='$airconditioner',PowerDoorLocks='$powerdoorlocks',AntiLockBrakingSystem='$antilockbrakingsys',
	BrakeAssist='$brakeassist',PowerSteering='$powersteering',DriverAirbag='$driverairbag',PassengerAirbag='$passengerairbag',PowerWindows='$powerwindow',
	CDPlayer='$cdplayer',CentralLocking='$centrallocking',CrashSensor='$crashcensor',LeatherSeats='$leatherseats',
	vehicle_type='$vehicle_type',status_kendaraan='$status_kendaraan',jam_servis_terakhir='$jam_servis_terakhir',km_terakhir='$km_terakhir',sertifikasi='$sertifikasi',
	file_stnk='$file_stnk',file_kir='$file_kir',file_other='$file_other'
	where id_mobil='$id'";
$query 	= mysqli_query($koneksidb,$sql);
if($query){
	$_SESSION['flash_alert'] = "Berhasil edit data.";
	header("Location: mobil.php");
	exit;
}else {
	echo "No Error : ".mysqli_errno($koneksidb);
	echo "<br/>";
	echo "Pesan Error : ".mysqli_error($koneksidb);

	$_SESSION['flash_alert'] = "Terjadi kesalahan, silahkan coba lagi!.";
	header("Location: mobiledit.php?id=$id");
	exit;
}
?>