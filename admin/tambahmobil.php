<?php
session_start();
error_reporting(0);
include('includes/config.php');
if(strlen($_SESSION['alogin'])==0){	
header('location:index.php');
}else{
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1">
	<meta name="description" content="">
	<meta name="author" content="">
	<meta name="theme-color" content="#3e454c">
	
	<title>RentalMobil | Admin Tambah Mobil</title>
	<!-- Font awesome -->
	<link rel="stylesheet" href="css/font-awesome.min.css">
	<!-- Sandstone Bootstrap CSS -->
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<!-- Bootstrap Datatables -->
	<link rel="stylesheet" href="css/dataTables.bootstrap.min.css">
	<!-- Bootstrap social button library -->
	<link rel="stylesheet" href="css/bootstrap-social.css">
	<!-- Bootstrap select -->
	<link rel="stylesheet" href="css/bootstrap-select.css">
	<!-- Bootstrap file input -->
	<link rel="stylesheet" href="css/fileinput.min.css">
	<!-- Awesome Bootstrap checkbox -->
	<link rel="stylesheet" href="css/awesome-bootstrap-checkbox.css">
	<!-- Admin Stye -->
	<link rel="stylesheet" href="css/style.css">

<script type="text/javascript">
function valid(theform){
		pola_nama=/^[a-zA-Z0-9\s\-\.]*$/;
		if (!pola_nama.test(theform.vehicletitle.value)){
		alert ('Hanya huruf, angka, spasi, titik, dan strip yang diperbolehkan untuk Nama Mobil!');
		theform.vehicletitle.focus();
		return false;
		}
		return (true);
}
</script>
    <link href="css/tambahmobil.css" rel="stylesheet" />
</head>
<body>
	<?php include('includes/header.php');?>
	<div class="ts-main-content">
	<?php include('includes/leftbar.php');?>
		<div class="content-wrapper">
			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<h2 class="page-title">Tambah Mobil</h2>
					<div class="row">
						<div class="col-md-12">
							<div class="panel panel-default">
									<div class="panel-heading">Form Tambah Mobil</div>
								<div class="panel-body">
									<form method="post" name="theform" action="tambahmobilact.php" class="form-horizontal" onsubmit="return valid(this);" enctype="multipart/form-data">
									<div class="form-group">
										<label class="col-sm-2 control-label">Nama Mobil<span style="color:red">*</span></label>
										<div class="col-sm-4">
											<input type="text" name="vehicletitle" class="form-control" required>
										</div>
										<label class="col-sm-2 control-label">Pilih Merek<span style="color:red">*</span></label>
										<div class="col-sm-4">
											<select class="form-control" name="brandname" required="" data-parsley-error-message="Field ini harus diisi" >
												<option value="">== Pilih Merek ==</option>
													<?php
														$mySql = "SELECT * FROM merek ORDER BY id_merek";
														$myQry = mysqli_query($koneksidb, $mySql);
														while ($myData = mysqli_fetch_array($myQry)) {
															if ($myData['id_merek']== $dataMerek) {
															$cek = " selected";
															} else { $cek=""; }
															echo "<option value='$myData[id_merek]' $cek>$myData[nama_merek] </option>";
														}
													?>
											</select>
										</div>
									</div>
																				
									<div class="hr-dashed"></div>
									<div class="form-group">
										<label class="col-sm-2 control-label">Deskripsi Mobil<span style="color:red">*</span></label>
										<div class="col-sm-4">
											<textarea class="form-control" name="vehicalorcview" rows="3" required></textarea>
										</div>
										<label class="col-sm-2 control-label">No. Polisi<span style="color:red">*</span></label>
										<div class="col-sm-4">
											<input type="text" name="nopol" class="form-control" required>
										</div>
									</div>

									<div class="form-group">
										<label class="col-sm-2 control-label">Harga /Bulan<span style="color:red">*</span></label>
										<div class="col-sm-4">
											<input type="number" min="0" name="priceperday" class="form-control" required>
										</div>
										<label class="col-sm-2 control-label">Jenis Bahan Bakar<span style="color:red">*</span></label>
										<div class="col-sm-4">
											<select class="form-control" name="fueltype" required>
											<option value=""> == Pilih Jenis Bahan Bakar == </option>
											<option value="Bensin">Bensin</option>
											<option value="Diesel">Diesel</option>
											</select>
										</div>
									</div>

									<div class="form-group">
										<label class="col-sm-2 control-label">Tahun Registrasi<span style="color:red">*</span></label>
										<div class="col-sm-4">
											<input type="number" min="0" name="modelyear" class="form-control" required>
										</div>
										<label class="col-sm-2 control-label">Kapasitas Tempat Duduk<span style="color:red">*</span></label>
										<div class="col-sm-4">
											<input type="number" min="1" name="seatingcapacity" class="form-control" required>
										</div>
									</div>
									
									<div class="hr-dashed"></div>
									<div class="form-group">
										<label class="col-sm-2 control-label">Jenis Kendaraan (B2B)<span style="color:red">*</span></label>
										<div class="col-sm-4">
											<select class="form-control" name="vehicle_type" required>
												<option value="">== Pilih Jenis Kendaraan ==</option>
												<option value="Heavy Duty Truck">Heavy Duty Truck</option>
												<option value="Excavator Series">Excavator Series</option>
												<option value="Light Duty Fleet">Light Duty Fleet</option>
												<option value="Heavy Hauling">Heavy Hauling</option>
											</select>
										</div>
										<label class="col-sm-2 control-label">Status Operasional<span style="color:red">*</span></label>
										<div class="col-sm-4">
											<select class="form-control" name="status_kendaraan" required>
												<option value="available">Available (Standby)</option>
												<option value="booked">In Field (Operasional)</option>
												<option value="maintenance">Maintenance (Bengkel)</option>
											</select>
										</div>
									</div>
									<div class="form-group">
										<label class="col-sm-2 control-label">Odometer Unit (Km)</label>
										<div class="col-sm-4">
											<input type="number" min="0" name="km_terakhir" class="form-control" placeholder="Contoh: 75000">
										</div>
										<label class="col-sm-2 control-label">Sertifikasi HSE (HSE Compliance)</label>
										<div class="col-sm-4">
											<select class="form-control" name="sertifikasi">
												<option value="VALID">VALID (Memenuhi Syarat)</option>
												<option value="">PENDING / EXPIRED</option>
											</select>
										</div>
									</div>
									<div class="form-group">
										<label class="col-sm-2 control-label">Arsip STNK (PDF/Gambar)</label>
										<div class="col-sm-4">
											<input type="file" name="file_stnk" accept="image/*,application/pdf" class="form-control">
										</div>
										<label class="col-sm-2 control-label">Arsip KIR (PDF/Gambar)</label>
										<div class="col-sm-4">
											<input type="file" name="file_kir" accept="image/*,application/pdf" class="form-control">
										</div>
									</div>
									<div class="form-group">
										<label class="col-sm-2 control-label">Dokumen Lainnya (PDF/Gambar)</label>
										<div class="col-sm-4">
											<input type="file" name="file_other" accept="image/*,application/pdf" class="form-control">
										</div>
									</div>

									<div class="form-group">
										<div class="col-sm-12">
											<h4><b>Upload Gambar</b></h4>
										</div>
									</div>

									<div class="form-group">
										<div class="col-sm-4">
											Gambar 1<span style="color:red">*</span><input type="file" name="img1" accept="image/*" required>
										</div>
										<div class="col-sm-4">
											Gambar 2<span style="color:red">*</span><input type="file" name="img2" accept="image/*" required>
										</div>
										<div class="col-sm-4">
											Gambar 3<span style="color:red">*</span><input type="file" name="img3" accept="image/*" required>
										</div>
									</div>

									<div class="form-group">
										<div class="col-sm-4">
											Gambar 4<span style="color:red">*</span><input type="file" name="img4" accept="image/*" required>
										</div>
										<div class="col-sm-4">
											Gambar 5<input type="file" name="img5" accept="image/*">
										</div>
									</div>
									<div class="hr-dashed"></div>									
								</div>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-12">
							<div class="panel panel-default">
							<div class="panel-heading">Accessories</div>
								<div class="panel-body">

									<div class="form-group">
										<div class="col-sm-3">
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="airconditioner" name="airconditioner" value="1">
												<label for="airconditioner"> Air Conditioner </label>
											</div>
										</div>
									
										<div class="col-sm-3">
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="powerdoorlocks" name="powerdoorlocks" value="1">
												<label for="powerdoorlocks"> Power Door Locks </label>
											</div>
										</div>
									
										<div class="col-sm-3">
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="antilockbrakingsys" name="antilockbrakingsys" value="1">
												<label for="antilockbrakingsys"> AntiLock Braking System </label>
											</div>
										</div>
										<div class="col-sm-3">
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="brakeassist" name="brakeassist" value="1">
												<label for="brakeassist"> Brake Assist </label>
											</div>
										</div>
									</div>

									<div class="form-group">
										<div class="col-sm-3">
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="powersteering" name="powersteering" value="1">
												<label for="inlineCheckbox5"> Power Steering </label>
											</div>
										</div>
										<div class="col-sm-3">
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="driverairbag" name="driverairbag" value="1">
												<label for="driverairbag">Driver Airbag</label>
											</div>
										</div>
										<div class="col-sm-3">
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="passengerairbag" name="passengerairbag" value="1">
												<label for="passengerairbag"> Passenger Airbag </label>
											</div>
										</div>
										<div class="col-sm-3">
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="powerwindow" name="powerwindow" value="1">
												<label for="powerwindow"> Power Windows </label>
											</div>
										</div>
									</div>

									<div class="form-group">
										<div class="col-sm-3">
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="cdplayer" name="cdplayer" value="1">
												<label for="cdplayer"> CD Player </label>
											</div>
										</div>
										<div class="col-sm-3">
											<div class="checkbox h checkbox-inline">
												<input type="checkbox" id="centrallocking" name="centrallocking" value="1">
												<label for="centrallocking">Central Locking</label>
											</div>
										</div>
										<div class="col-sm-3">
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="crashcensor" name="crashcensor" value="1">
												<label for="crashcensor"> Crash Sensor </label>
											</div>
										</div>
										<div class="col-sm-3">
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="leatherseats" name="leatherseats" value="1">
												<label for="leatherseats"> Leather Seats </label>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-12">
							<div class="panel panel-default">
								<div class="panel-body">
									<div class="form-group">
										<div class="col-sm-3">
											<div class="checkbox checkbox-inline">
												<button class="btn btn-primary" type="submit">Save changes</button>
												<a href="mobil.php" class="btn btn-default" onclick="return confirm('Yakin ingin membatalkan? Data yang diisi akan hilang.');">Cancel</a>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>					
					</div>
				</div>
				
			</div>
		</div>
	</div>
</form>

	<!-- Loading Scripts -->
	<script src="js/jquery.min.js"></script>
	<script src="js/bootstrap-select.min.js"></script>
	<script src="js/bootstrap.min.js"></script>
	<script src="js/jquery.dataTables.min.js"></script>
	<script src="js/dataTables.bootstrap.min.js"></script>
	<script src="js/Chart.min.js"></script>
	<script src="js/fileinput.js"></script>
	<script src="js/chartData.js"></script>
	<script src="js/main.js"></script>
</body>
</html>
<?php } ?>