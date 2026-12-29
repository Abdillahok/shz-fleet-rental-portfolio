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
	
	<title>RentalMobil | Admin Edit Info Mobil</title>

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
    <link href="css/mobiledit.css" rel="stylesheet" />
<style>
/* ── Modern Vehicle Photo Gallery ───────────────────── */
.vimg-section-header {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 0 15px;
  margin-bottom: 18px;
}
.vimg-icon-wrap {
  width: 38px; height: 38px;
  background: linear-gradient(135deg, #e07a2f, #c05820);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  box-shadow: 0 4px 10px rgba(224,122,47,0.35);
  flex-shrink: 0;
}
.vimg-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
  padding: 0 15px 18px;
}
.vimg-card {
  position: relative;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 4px 18px rgba(0,0,0,0.13);
  transition: transform 0.28s cubic-bezier(.22,.68,0,1.2), box-shadow 0.28s ease;
  flex: 0 0 calc(33.333% - 10px);
  min-width: 200px;
  background: #1a1a2e;
  cursor: pointer;
}
.vimg-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 14px 35px rgba(0,0,0,0.22);
}
.vimg-card img {
  width: 100%; height: 190px;
  object-fit: cover;
  display: block;
  transition: transform 0.45s ease;
}
.vimg-card:hover img { transform: scale(1.07); }
.vimg-badge {
  position: absolute;
  top: 10px; left: 10px;
  z-index: 3;
  background: rgba(0,0,0,0.62);
  backdrop-filter: blur(4px);
  color: #fff;
  font-size: 10px; font-weight: 800;
  padding: 3px 10px;
  border-radius: 20px;
  letter-spacing: 0.6px;
  text-transform: uppercase;
}
.vimg-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(160deg, rgba(20,20,45,0.78) 0%, rgba(200,90,20,0.68) 100%);
  opacity: 0;
  transition: opacity 0.28s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-direction: column;
  gap: 10px;
  z-index: 2;
}
.vimg-card:hover .vimg-overlay { opacity: 1; }
.vimg-overlay-icon {
  color: white;
  font-size: 26px;
  text-shadow: 0 2px 10px rgba(0,0,0,0.5);
  transform: scale(0.8);
  transition: transform 0.28s ease;
}
.vimg-card:hover .vimg-overlay-icon { transform: scale(1); }
.vimg-btn {
  background: #e07a2f;
  color: #fff !important;
  padding: 7px 20px;
  border-radius: 9px;
  font-size: 12px; font-weight: 700;
  text-decoration: none !important;
  display: inline-flex;
  align-items: center; gap: 6px;
  box-shadow: 0 4px 14px rgba(224,122,47,0.5);
  transition: background 0.2s, transform 0.15s;
  transform: translateY(6px);
  opacity: 0;
  transition: all 0.28s ease 0.05s;
}
.vimg-card:hover .vimg-btn {
  opacity: 1;
  transform: translateY(0);
}
.vimg-btn:hover { background: #c05820 !important; }
.vimg-empty {
  width: 100%; height: 190px;
  background: linear-gradient(135deg, #1e1e2e, #2a2a3f);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-direction: column;
  color: #555;
  gap: 8px;
  font-size: 12px;
}
/* dark mode adjustments */
.dark-mode .vimg-card { box-shadow: 0 4px 18px rgba(0,0,0,0.35); }
</style>
</head>
<body>
	<?php include('includes/header.php');?>
	<div class="ts-main-content">
	<?php include('includes/leftbar.php');?>
		<div class="content-wrapper">
			<div class="container-fluid">

				<div class="row">
					<div class="col-md-12">
					
						<h2 class="page-title">Edit Mobil</h2>

						<div class="row">
							<div class="col-md-12">
								<div class="panel panel-default">
									<div class="panel-heading">Form Edit Mobil</div>
									<div class="panel-body">
										<?php 
										$id=intval($_GET['id']);
										$sql ="SELECT mobil.*,merek.* FROM mobil, merek WHERE mobil.id_merek=merek.id_merek AND mobil.id_mobil='$id'";
										$query = mysqli_query($koneksidb,$sql);
										$result = mysqli_fetch_array($query);
										?>

										<form method="post" class="form-horizontal" name="theform" action ="mobileditact.php" onsubmit="return valid(this);" enctype="multipart/form-data">
										<div class="form-group">
											<label class="col-sm-2 control-label">Nama Mobil<span style="color:red">*</span></label>
											<div class="col-sm-4">
												<input type="hidden" name="id" class="form-control" value="<?php echo $id;?>" required>
												<input type="text" name="vehicletitle" class="form-control" value="<?php echo htmlentities($result['nama_mobil']);?>" required>
											</div>
											<label class="col-sm-2 control-label">Merek<span style="color:red">*</span></label>
											<div class="col-sm-4">
												<select class="form-control" name="brandname" required="" data-parsley-error-message="Field ini harus diisi" >
													<option value=""></option>
														<?php
														$mySql = "SELECT * FROM merek ORDER BY nama_merek";
														$myQry = mysqli_query($koneksidb, $mySql);
														$dataMerek = $result['id_merek'];
														while ($merekData = mysqli_fetch_array($myQry)) {
															if ($merekData['id_merek']== $dataMerek) {
															$cek = " selected";
															} else { $cek=""; }
															echo "<option value='$merekData[id_merek]' $cek>".strtoupper($merekData['nama_merek'])."</option>";
														}
														?>
												</select>
											</div>
										</div>
																					
										<div class="hr-dashed"></div>
										<div class="form-group">
											<label class="col-sm-2 control-label">Deskripsi Mobil<span style="color:red">*</span></label>
											<div class="col-sm-4">
												<textarea class="form-control" name="vehicalorcview" rows="3" required><?php echo htmlentities($result['deskripsi']);?></textarea>
											</div>
											<label class="col-sm-2 control-label">No. Polisi<span style="color:red">*</span></label>
											<div class="col-sm-4">
												<input type="text" name="nopol" class="form-control" value="<?php echo htmlentities($result['nopol']);?>" required>
											</div>
										</div>

										<div class="form-group">
											<label class="col-sm-2 control-label">Harga /Bulan<span style="color:red">*</span></label>
											<div class="col-sm-4">
												<input type="text" name="priceperday" class="form-control" value="<?php echo htmlentities($result['harga']);?>" required>
											</div>
											<label class="col-sm-2 control-label">Jenis Bahan Bakar<span style="color:red">*</span></label>
											<div class="col-sm-4">
												<select class="form-control" name="fueltype" required>
														<?php
															$jk = $result['bb'];
															echo "<option value='$jk' selected>".$jk."</option>";
															echo "<option value='Bensin'>Bensin</option>";
															echo "<option value='Diesel'>Diesel</option>";
														?>
												</select>
											</div>
										</div>

										<div class="form-group">
											<label class="col-sm-2 control-label">Tahun Registrasi<span style="color:red">*</span></label>
											<div class="col-sm-4">
												<input type="text" name="modelyear" class="form-control" value="<?php echo htmlentities($result['tahun']);?>" required>
											</div>
											<label class="col-sm-2 control-label">Jumlah Tempat Duduk<span style="color:red">*</span></label>
											<div class="col-sm-4">
												<input type="text" name="seatingcapacity" class="form-control" value="<?php echo htmlentities($result['seating']);?>" required>
											</div>
										</div>
										
										<div class="hr-dashed"></div>
										<div class="form-group">
											<label class="col-sm-2 control-label">Jenis Kendaraan (B2B)<span style="color:red">*</span></label>
											<div class="col-sm-4">
												<select class="form-control" name="vehicle_type" required>
													<option value="Heavy Duty Truck" <?php if($result['vehicle_type'] == 'Heavy Duty Truck') echo 'selected'; ?>>Heavy Duty Truck</option>
													<option value="Excavator Series" <?php if($result['vehicle_type'] == 'Excavator Series') echo 'selected'; ?>>Excavator Series</option>
													<option value="Light Duty Fleet" <?php if($result['vehicle_type'] == 'Light Duty Fleet') echo 'selected'; ?>>Light Duty Fleet</option>
													<option value="Heavy Hauling" <?php if($result['vehicle_type'] == 'Heavy Hauling') echo 'selected'; ?>>Heavy Hauling</option>
												</select>
											</div>
											<label class="col-sm-2 control-label">Status Operasional<span style="color:red">*</span></label>
											<div class="col-sm-4">
												<select class="form-control" name="status_kendaraan" required>
													<option value="available" <?php if($result['status_kendaraan'] == 'available') echo 'selected'; ?>>Available (Standby)</option>
													<option value="booked" <?php if($result['status_kendaraan'] == 'booked') echo 'selected'; ?>>In Field (Operasional)</option>
													<option value="maintenance" <?php if($result['status_kendaraan'] == 'maintenance') echo 'selected'; ?>>Maintenance (Bengkel)</option>
												</select>
											</div>
										</div>
										<div class="form-group">
											<input type="hidden" name="old_file_stnk" value="<?php echo htmlentities($result['file_stnk']);?>">
											<input type="hidden" name="old_file_kir" value="<?php echo htmlentities($result['file_kir']);?>">
											<input type="hidden" name="old_file_other" value="<?php echo htmlentities($result['file_other']);?>">
											<label class="col-sm-2 control-label">Odometer Unit (Km)</label>
											<div class="col-sm-4">
												<input type="number" min="0" name="km_terakhir" class="form-control" value="<?php echo htmlentities($result['km_terakhir']); ?>" placeholder="Contoh: 75000">
											</div>
											<label class="col-sm-2 control-label">Sertifikasi HSE (HSE Compliance)</label>
											<div class="col-sm-4">
												<select class="form-control" name="sertifikasi">
													<option value="VALID" <?php if($result['sertifikasi'] == 'VALID') echo 'selected'; ?>>VALID (Memenuhi Syarat)</option>
													<option value="" <?php if(empty($result['sertifikasi'])) echo 'selected'; ?>>PENDING / EXPIRED</option>
												</select>
											</div>
										</div>
										<div class="form-group">
											<label class="col-sm-2 control-label">Arsip STNK (PDF/Gambar)</label>
											<div class="col-sm-4">
												<input type="file" name="file_stnk" accept="image/*,application/pdf" class="form-control">
												<?php if(!empty($result['file_stnk'])) { ?>
													<p class="help-block"><a href="img/vehicleimages/<?php echo htmlentities($result['file_stnk']); ?>" target="_blank"><i class="fa fa-download"></i> Lihat STNK saat ini: <?php echo htmlentities($result['file_stnk']); ?></a></p>
												<?php } else { ?>
													<p class="help-block text-muted">Belum ada arsip STNK</p>
												<?php } ?>
											</div>
											<label class="col-sm-2 control-label">Arsip KIR (PDF/Gambar)</label>
											<div class="col-sm-4">
												<input type="file" name="file_kir" accept="image/*,application/pdf" class="form-control">
												<?php if(!empty($result['file_kir'])) { ?>
													<p class="help-block"><a href="img/vehicleimages/<?php echo htmlentities($result['file_kir']); ?>" target="_blank"><i class="fa fa-download"></i> Lihat KIR saat ini: <?php echo htmlentities($result['file_kir']); ?></a></p>
												<?php } else { ?>
													<p class="help-block text-muted">Belum ada arsip KIR</p>
												<?php } ?>
											</div>
										</div>
										<div class="form-group">
											<label class="col-sm-2 control-label">Dokumen Lainnya (PDF/Gambar)</label>
											<div class="col-sm-4">
												<input type="file" name="file_other" accept="image/*,application/pdf" class="form-control">
												<?php if(!empty($result['file_other'])) { ?>
													<p class="help-block"><a href="img/vehicleimages/<?php echo htmlentities($result['file_other']); ?>" target="_blank"><i class="fa fa-download"></i> Lihat Dokumen saat ini: <?php echo htmlentities($result['file_other']); ?></a></p>
												<?php } else { ?>
													<p class="help-block text-muted">Belum ada Dokumen Lainnya</p>
												<?php } ?>
											</div>
										</div>
										
										<div class="hr-dashed"></div>

										<!-- ══ Modern Photo Gallery ══ -->
										<div class="vimg-section-header">
											<div class="vimg-icon-wrap">
												<i class="fa fa-camera" style="color:#fff; font-size:1rem;"></i>
											</div>
											<div>
												<h4 style="margin:0; font-weight:700; color:#5a3e2b; line-height:1.2;">Foto Kendaraan</h4>
												<small style="color:#999;">Arahkan kursor ke foto lalu klik tombol untuk mengganti</small>
											</div>
											<span style="margin-left:auto; background:#fef3e2; color:#e07a2f; font-size:11px; font-weight:700; padding:3px 12px; border-radius:20px; border:1px solid #fde0b0;">5 Foto</span>
										</div>

										<div class="vimg-grid">

											<?php
											$_vimages = [
												1 => $result['image1'],
												2 => $result['image2'],
												3 => $result['image3'],
												4 => $result['image4'],
												5 => $result['image5'],
											];
											foreach ($_vimages as $_vn => $_vfile): ?>
											<div class="vimg-card">
												<span class="vimg-badge">Foto <?php echo $_vn; ?></span>
												<?php if (!empty($_vfile)): ?>
													<img src="img/vehicleimages/<?php echo htmlentities($_vfile); ?>" alt="Foto <?php echo $_vn; ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
													<div class="vimg-empty" style="display:none;">
														<i class="fa fa-image" style="font-size:2rem;"></i>
														<span>Gambar tidak ditemukan</span>
													</div>
												<?php else: ?>
													<div class="vimg-empty">
														<i class="fa fa-image" style="font-size:2rem;"></i>
														<span>Belum ada foto</span>
													</div>
												<?php endif; ?>
												<div class="vimg-overlay">
													<i class="fa fa-camera vimg-overlay-icon"></i>
													<a href="changeimage<?php echo $_vn; ?>.php?imgid=<?php echo htmlentities($result['id_mobil']); ?>" class="vimg-btn">
														<i class="fa fa-pencil"></i> Ganti Foto
													</a>
												</div>
											</div>
											<?php endforeach; ?>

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
												<?php if($result['AirConditioner']==1)
												{?>
													<div class="checkbox checkbox-inline">
														<input type="checkbox" id="inlineCheckbox1" name="airconditioner" checked value="1">
														<label for="inlineCheckbox1"> Air Conditioner </label>
													</div>
												<?php } else { ?>
													<div class="checkbox checkbox-inline">
														<input type="checkbox" id="inlineCheckbox1" name="airconditioner" value="1">
														<label for="inlineCheckbox1"> Air Conditioner </label>
													</div>
												<?php } ?>
											</div>
											<div class="col-sm-3">
												<?php if($result['PowerDoorLocks']==1)
												{?>
													<div class="checkbox checkbox-inline">
														<input type="checkbox" id="inlineCheckbox1" name="powerdoorlocks" checked value="1">
														<label for="inlineCheckbox2"> Power Door Locks </label>
													</div>
												<?php } else {?>
													<div class="checkbox checkbox-success checkbox-inline">
														<input type="checkbox" id="inlineCheckbox1" name="powerdoorlocks" value="1">
														<label for="inlineCheckbox2"> Power Door Locks </label>
													</div>
												<?php }?>
											</div>
											<div class="col-sm-3">
											<?php if($result['AntiLockBrakingSystem']==1)
											{?>
												<div class="checkbox checkbox-inline">
													<input type="checkbox" id="inlineCheckbox1" name="antilockbrakingsys" checked value="1">
													<label for="inlineCheckbox3"> AntiLock Braking System </label>
												</div>
											<?php } else {?>
												<div class="checkbox checkbox-inline">
													<input type="checkbox" id="inlineCheckbox1" name="antilockbrakingsys" value="1">
													<label for="inlineCheckbox3"> AntiLock Braking System </label>
												</div>
											<?php } ?>
											</div>
											<div class="col-sm-3">
											<?php if($result['BrakeAssist']==1)
											{?>
												<div class="checkbox checkbox-inline">
													<input type="checkbox" id="inlineCheckbox1" name="brakeassist" checked value="1">
													<label for="inlineCheckbox3"> Brake Assist </label>
												</div>
											<?php } else {?>
												<div class="checkbox checkbox-inline">
													<input type="checkbox" id="inlineCheckbox1" name="brakeassist" value="1">
													<label  for="inlineCheckbox3"> Brake Assist </label>
												</div>
											<?php } ?>
											</div>
									</div>
									<div class="form-group">
										<div class="col-sm-3">
										<?php if($result['PowerSteering']==1)
										{?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="powersteering" checked value="1">
												<label for="inlineCheckbox1"> Power Steering </label>
											</div>
										<?php } else {?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="powersteering" value="1">
												<label for="inlineCheckbox1"> Power Steering </label>
											</div>
										<?php } ?>
										</div>
										<div class="col-sm-3">
										<?php if($result['DriverAirbag']==1)
										{?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="driverairbag" checked value="1">
												<label for="inlineCheckbox2">Driver Airbag</label>
											</div>
										<?php } else { ?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="driverairbag" value="1">
												<label for="inlineCheckbox2">Driver Airbag</label>
											</div>
										<?php } ?>
										</div>
										<div class="col-sm-3">
										<?php if($result['DriverAirbag']==1)
										{?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="passengerairbag" checked value="1">
												<label for="inlineCheckbox3"> Passenger Airbag </label>
											</div>
										<?php } else { ?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="passengerairbag" value="1">
												<label for="inlineCheckbox3"> Passenger Airbag </label>
											</div>
										<?php } ?>
										</div>
										<div class="col-sm-3">
										<?php if($result['PowerWindows']==1)
										{?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="powerwindow" checked value="1">
												<label for="inlineCheckbox3"> Power Windows </label>
											</div>
										<?php } else { ?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="powerwindow" value="1">
												<label for="inlineCheckbox3"> Power Windows </label>
											</div>
										<?php } ?>
										</div>

									<div class="form-group">
										<div class="col-sm-3">
										<?php if($result['CDPlayer']==1)
										{?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="cdplayer" checked value="1">
												<label for="inlineCheckbox1"> CD Player </label>
											</div>
										<?php } else {?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="cdplayer" value="1">
												<label for="inlineCheckbox1"> CD Player </label>
											</div>
										<?php } ?>
										</div>
										<div class="col-sm-3">
										<?php if($result['CentralLocking']==1)
										{?>
											<div class="checkbox  checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="centrallocking" checked value="1">
												<label for="inlineCheckbox2">Central Locking</label>
											</div>
										<?php } else { ?>
											<div class="checkbox checkbox-success checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="centrallocking" value="1">
												<label for="inlineCheckbox2">Central Locking</label>
											</div>
										<?php } ?>
										</div>
										<div class="col-sm-3">
										<?php if($result['CrashSensor']==1)
										{?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="crashcensor" checked value="1">
												<label for="inlineCheckbox3"> Crash Sensor </label>
											</div>
										<?php } else {?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="crashcensor" value="1">
												<label for="inlineCheckbox3"> Crash Sensor </label>
											</div>
										<?php } ?>
										</div>
										<div class="col-sm-3">
										<?php if($result['LeatherSeats']==1)
										{?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="leatherseats" checked value="1">
												<label for="inlineCheckbox3"> Leather Seats </label>
											</div>
										<?php } else { ?>
											<div class="checkbox checkbox-inline">
												<input type="checkbox" id="inlineCheckbox1" name="leatherseats" value="1">
												<label for="inlineCheckbox3"> Leather Seats </label>
											</div>
										<?php } ?>
										</div>
									</div>
									<?php  ?>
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
												<button class="btn btn-primary" type="submit" style="margin-top:4%">Save changes</button>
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

			</div>
		</div>
	</div>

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