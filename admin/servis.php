<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');

if(strlen($_SESSION['alogin'])==0){	
    header('location:index.php');
    exit;
}

$error = '';
$msg = '';

// Handle Create Maintenance Log Submission
if(isset($_POST['log_maintenance'])){
    $id_mobil = $_POST['id_mobil'];
    $tgl_maintenance = $_POST['tgl_maintenance'];
    $jenis_maintenance = $_POST['jenis_maintenance'];
    $deskripsi = $_POST['deskripsi'];
    $km_maintenance = !empty($_POST['km_maintenance']) ? $_POST['km_maintenance'] : null;
    $jam_maintenance = !empty($_POST['jam_maintenance']) ? $_POST['jam_maintenance'] : null;
    $cost = !empty($_POST['cost']) ? $_POST['cost'] : 0;
    $status_maintenance = $_POST['status_maintenance'];
    
    $sql = "INSERT INTO maintenance_records (id_mobil, tgl_maintenance, jenis_maintenance, deskripsi, km_maintenance, jam_maintenance, cost, status_maintenance, tgl_buat) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $koneksidb->prepare($sql);
    $stmt->bind_param("isssiiis", $id_mobil, $tgl_maintenance, $jenis_maintenance, $deskripsi, $km_maintenance, $jam_maintenance, $cost, $status_maintenance);
    
    if($stmt->execute()){
        if($status_maintenance == 'in-progress' || $status_maintenance == 'scheduled'){
            // Put vehicle into maintenance state
            mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'maintenance' WHERE id_mobil = $id_mobil");
        }
        $msg = "Catatan Pemeliharaan Berhasil Dibuat!";
    } else {
        $error = "Gagal Mencatat Pemeliharaan: " . $stmt->error;
    }
    $stmt->close();
}

// Update Maintenance Status
if(isset($_POST['update_maintenance'])){
    $id_maintenance = $_POST['id_maintenance'];
    $id_mobil = $_POST['id_mobil'];
    $status_maintenance = $_POST['status_maintenance'];
    $cost = $_POST['cost'];
    $catatan = $_POST['catatan'];
    
    if($status_maintenance == 'completed'){
        $sql = "UPDATE maintenance_records SET status_maintenance = ?, cost = ?, catatan = ?, tgl_selesai = CURDATE() WHERE id_maintenance = ?";
        $stmt = $koneksidb->prepare($sql);
        $stmt->bind_param("sisi", $status_maintenance, $cost, $catatan, $id_maintenance);
    } else {
        $sql = "UPDATE maintenance_records SET status_maintenance = ?, cost = ?, catatan = ? WHERE id_maintenance = ?";
        $stmt = $koneksidb->prepare($sql);
        $stmt->bind_param("sisi", $status_maintenance, $cost, $catatan, $id_maintenance);
    }
    
    if($stmt->execute()){
        if($status_maintenance == 'completed'){
            // Return vehicle to available state
            mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'available' WHERE id_mobil = $id_mobil");
        } else {
            // Keep vehicle in maintenance state
            mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'maintenance' WHERE id_mobil = $id_mobil");
        }
        $msg = "Status Pemeliharaan Berhasil Diperbarui!";
    } else {
        $error = "Gagal Memperbarui Status: " . $stmt->error;
    }
    $stmt->close();
}

?>
<!doctype html>
<html lang="en" class="no-js">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1">
	<title>CV. Setia Hati Zikir | Log Pemeliharaan Armada</title>
	
	<!-- Font awesome -->
	<link rel="stylesheet" href="css/font-awesome.min.css">
	<!-- Sandstone Bootstrap CSS -->
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<!-- Bootstrap Datatables -->
	<link rel="stylesheet" href="css/dataTables.bootstrap.min.css">
	<!-- Admin Style -->
	<link rel="stylesheet" href="css/style.css">
</head>
<body>
	<?php include('includes/header.php');?>
	<div class="ts-main-content">
		<?php include('includes/leftbar.php');?>
		<div class="content-wrapper">
			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<h2 class="page-title">Kelola Pemeliharaan &amp; Servis (Maintenance)</h2>
						
						<!-- Alert Boxes -->
						<?php if($error){ ?><div class="alert alert-danger"><strong>ERROR</strong>: <?php echo htmlentities($error); ?></div><?php } ?>
						<?php if($msg){ ?><div class="alert alert-success"><strong>SUCCESS</strong>: <?php echo htmlentities($msg); ?></div><?php } ?>
						
						<div class="row mb">
							<div class="col-md-12">
								<button class="btn btn-primary" data-toggle="modal" data-target="#logMaintenanceModal"><i class="fa fa-plus"></i> Catat Servis/Servis Terjadwal</button>
							</div>
						</div>
						
						<!-- Maintenance Table -->
						<div class="panel panel-default">
							<div class="panel-heading">Daftar Pemeliharaan Armada Kendaraan</div>
							<div class="panel-body">
								<table id="zctb" class="display table table-striped table-bordered table-hover" cellspacing="0" width="100%">
									<thead>
										<tr>
											<th>No</th>
											<th>Kendaraan (Fleet)</th>
											<th>No. Plat</th>
											<th>Tanggal Servis</th>
											<th>Jenis Servis</th>
											<th>Km Unit</th>
											<th>Jam Mesin (Hrs)</th>
											<th>Biaya (Rp)</th>
											<th>Status</th>
											<th>Aksi</th>
										</tr>
									</thead>
									<tbody>
									<?php
									$i = 0;
									$sql = "SELECT mr.*, m.nama_mobil, m.nopol FROM maintenance_records mr
											JOIN mobil m ON mr.id_mobil = m.id_mobil
											ORDER BY mr.id_maintenance DESC";
									$query = mysqli_query($koneksidb, $sql);
									while ($res = mysqli_fetch_array($query)) {
										$i++;
										$statusClass = 'label-default';
										if($res['status_maintenance'] == 'completed') $statusClass = 'label-success';
										else if($res['status_maintenance'] == 'in-progress') $statusClass = 'label-warning';
										else if($res['status_maintenance'] == 'scheduled') $statusClass = 'label-info';
										else if($res['status_maintenance'] == 'pending_payment') $statusClass = 'label-danger';
										
										$hours = $res['jam_maintenance'] ? $res['jam_maintenance'] . " Hrs" : "-";
										$km = $res['km_maintenance'] ? number_format($res['km_maintenance']) . " Km" : "-";
									?>
										<tr>
											<td><?php echo $i; ?></td>
											<td><strong><?php echo htmlentities($res['nama_mobil']); ?></strong></td>
											<td><span class="label label-default"><?php echo htmlentities($res['nopol']); ?></span></td>
											<td><?php echo IndonesiaTgl($res['tgl_maintenance']); ?></td>
											<td><i class="fa fa-wrench"></i> <?php echo htmlentities($res['jenis_maintenance']); ?></td>
											<td><?php echo $km; ?></td>
											<td><strong><?php echo $hours; ?></strong></td>
											<td><strong><?php echo format_rupiah($res['cost']); ?></strong></td>
											<td><span class="label <?php echo $statusClass; ?>"><?php echo strtoupper($res['status_maintenance']); ?></span></td>
											<td>
												<button class="btn btn-xs btn-alt" data-toggle="modal" data-target="#editMaintModal_<?php echo $res['id_maintenance']; ?>"><i class="fa fa-edit"></i> Edit</button>
											</td>
										</tr>
										
										<!-- Edit Maintenance Modal -->
										<div class="modal fade" id="editMaintModal_<?php echo $res['id_maintenance']; ?>" tabindex="-1" role="dialog">
											<div class="modal-dialog" role="document">
												<div class="modal-content">
													<form method="post">
														<div class="modal-header">
															<button type="button" class="close" data-dismiss="modal">&times;</button>
															<h4 class="modal-title">Perbarui Status Servis: <?php echo htmlentities($res['nama_mobil']); ?></h4>
														</div>
														<div class="modal-body">
															<input type="hidden" name="id_maintenance" value="<?php echo $res['id_maintenance']; ?>">
															<input type="hidden" name="id_mobil" value="<?php echo $res['id_mobil']; ?>">
															<div class="form-group">
																<label>Total Biaya Pemeliharaan (Rp)<span style="color:red">*</span></label>
																<input type="number" name="cost" class="form-control" value="<?php echo $res['cost']; ?>" required>
															</div>
															<div class="form-group">
																<label>Status Pemeliharaan</label>
																<select name="status_maintenance" class="form-control" required>
																	<option value="scheduled" <?php if($res['status_maintenance']=='scheduled') echo 'selected'; ?>>SCHEDULED (Terjadwal)</option>
																	<option value="in-progress" <?php if($res['status_maintenance']=='in-progress') echo 'selected'; ?>>IN-PROGRESS (Sedang Dikerjakan)</option>
																	<option value="completed" <?php if($res['status_maintenance']=='completed') echo 'selected'; ?>>COMPLETED (Selesai Servis)</option>
																	<option value="pending_payment" <?php if($res['status_maintenance']=='pending_payment') echo 'selected'; ?>>PENDING PAYMENT (Menunggu Pembayaran Bengkel)</option>
																</select>
															</div>
															<div class="form-group">
																<label>Catatan &amp; Deskripsi Perbaikan Mekanik</label>
																<textarea name="catatan" class="form-control" rows="3" placeholder="Masukkan detail pergantian sparepart..."><?php echo htmlentities($res['catatan'] ?? ''); ?></textarea>
															</div>
														</div>
														<div class="modal-footer">
															<button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
															<button type="submit" name="update_maintenance" class="btn btn-primary">Simpan Catatan</button>
														</div>
													</form>
												</div>
											</div>
										</div>
										
									<?php } ?>
									</tbody>
								</table>
							</div>
						</div>
						
					</div>
				</div>
			</div>
		</div>
	</div>
	
	<!-- Log Maintenance Modal -->
	<div class="modal fade" id="logMaintenanceModal" tabindex="-1" role="dialog">
		<div class="modal-dialog modal-md" role="document">
			<div class="modal-content">
				<form method="post">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal">&times;</button>
						<h4 class="modal-title">Catat Pemeliharaan Armada</h4>
					</div>
					<div class="modal-body">
						<div class="form-group">
							<label>Pilih Unit Kendaraan<span style="color:red">*</span></label>
							<select name="id_mobil" class="form-control" required>
								<option value="">-- Pilih Kendaraan --</option>
								<?php
								$m_res = mysqli_query($koneksidb, "SELECT id_mobil, nama_mobil, nopol FROM mobil");
								while($m = mysqli_fetch_assoc($m_res)){
									echo "<option value='{$m['id_mobil']}'>{$m['nama_mobil']} [{$m['nopol']}]</option>";
								}
								?>
							</select>
						</div>
						<div class="form-group">
							<label>Tanggal Masuk Servis<span style="color:red">*</span></label>
							<input type="date" name="tgl_maintenance" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
						</div>
						<div class="form-group">
							<label>Jenis Pemeliharaan<span style="color:red">*</span></label>
							<input type="text" name="jenis_maintenance" class="form-control" placeholder="Contoh: Routine Oil Service / Tyre Swap" required>
						</div>
						<div class="row">
							<div class="col-xs-6">
								<div class="form-group">
									<label>Odometer Unit (Km)</label>
									<input type="number" name="km_maintenance" class="form-control" placeholder="Contoh: 75000">
								</div>
							</div>
							<div class="col-xs-6">
								<div class="form-group">
									<label>Operational Engine Hours (Hrs)</label>
									<input type="number" name="jam_maintenance" class="form-control" placeholder="Contoh: 4200">
								</div>
							</div>
						</div>
						<div class="form-group">
							<label>Estimasi Biaya Servis (Rp)</label>
							<input type="number" name="cost" class="form-control" placeholder="Contoh: 2500000">
						</div>
						<div class="form-group">
							<label>Status Pemeliharaan</label>
							<select name="status_maintenance" class="form-control">
								<option value="in-progress">IN-PROGRESS (Sedang Dikerjakan)</option>
								<option value="scheduled">SCHEDULED (Terjadwal)</option>
							</select>
						</div>
						<div class="form-group">
							<label>Deskripsi Kerusakan / Perbaikan</label>
							<textarea name="deskripsi" class="form-control" rows="3" placeholder="Masukkan detail kerusakan awal..."></textarea>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
						<button type="submit" name="log_maintenance" class="btn btn-primary">Simpan Catatan</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<!-- Loading Scripts -->
	<script src="js/jquery.min.js"></script>
	<script src="js/bootstrap.min.js"></script>
	<script src="js/jquery.dataTables.min.js"></script>
	<script src="js/dataTables.bootstrap.min.js"></script>
	<script src="js/main.js"></script>
</body>
</html>
