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

// Handle Create Assignment Submission
if(isset($_POST['assign_fleet'])){
    $id_contract = $_POST['id_contract'];
    $id_mobil = $_POST['id_mobil'];
    $tgl_mulai_assignment = $_POST['tgl_mulai_assignment'];
    $tgl_selesai_assignment = !empty($_POST['tgl_selesai_assignment']) ? $_POST['tgl_selesai_assignment'] : null;
    $location_terakhir = $_POST['location_terakhir'];
    $notes = $_POST['notes'];
    
    // Get B2B corporate ID from the contract record
    $cq = mysqli_query($koneksidb, "SELECT id_corporate FROM contracts WHERE id_contract = $id_contract");
    $c_data = mysqli_fetch_assoc($cq);
    $id_corporate = $c_data['id_corporate'];
    
    $sql = "INSERT INTO fleet_assignments (id_contract, id_mobil, id_corporate, tgl_mulai_assignment, tgl_selesai_assignment, status_assignment, location_terakhir, notes, tgl_assign) 
            VALUES (?, ?, ?, ?, ?, 'active', ?, ?, NOW())";
    $stmt = $koneksidb->prepare($sql);
    $stmt->bind_param("iiissss", $id_contract, $id_mobil, $id_corporate, $tgl_mulai_assignment, $tgl_selesai_assignment, $location_terakhir, $notes);
    
    if($stmt->execute()){
        // Update vehicle status in 'mobil' table to 'booked'
        mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'booked' WHERE id_mobil = $id_mobil");
        
        $msg = "Armada Berhasil Ditugaskan ke Lokasi: $location_terakhir!";
    } else {
        $error = "Gagal Menugaskan Armada: " . $stmt->error;
    }
    $stmt->close();
}

// Update Last Location or Status
if(isset($_POST['update_assignment'])){
    $id_assignment = $_POST['id_assignment'];
    $id_mobil = $_POST['id_mobil'];
    $location_terakhir = $_POST['location_terakhir'];
    $status_assignment = $_POST['status_assignment'];
    
    $sql = "UPDATE fleet_assignments SET location_terakhir = ?, status_assignment = ? WHERE id_assignment = ?";
    $stmt = $koneksidb->prepare($sql);
    $stmt->bind_param("ssi", $location_terakhir, $status_assignment, $id_assignment);
    
    if($stmt->execute()){
        if($status_assignment == 'completed' || $status_assignment == 'idle'){
            // Return vehicle to available state
            mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'available' WHERE id_mobil = $id_mobil");
        } else if($status_assignment == 'maintenance'){
            // Put vehicle into maintenance state
            mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'maintenance' WHERE id_mobil = $id_mobil");
        }
        $msg = "Informasi Penugasan Armada Berhasil Diperbarui!";
    } else {
        $error = "Gagal Memperbarui Penugasan: " . $stmt->error;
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
	<title>CV. Setia Hati Zikir | Kelola Penugasan Armada</title>
	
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
						<h2 class="page-title">Penugasan Armada Lapangan (B2B Fleet)</h2>
						
						<!-- Alert Boxes -->
						<?php if($error){ ?><div class="alert alert-danger"><strong>ERROR</strong>: <?php echo htmlentities($error); ?></div><?php } ?>
						<?php if($msg){ ?><div class="alert alert-success"><strong>SUCCESS</strong>: <?php echo htmlentities($msg); ?></div><?php } ?>
						
						<div class="row mb">
							<div class="col-md-12">
								<button class="btn btn-primary" data-toggle="modal" data-target="#assignFleetModal"><i class="fa fa-plus"></i> Tugaskan Unit Armada Baru</button>
							</div>
						</div>
						
						<!-- Assignments Table -->
						<div class="panel panel-default">
							<div class="panel-heading">Daftar Armada B2B Aktif di Lapangan</div>
							<div class="panel-body">
								<table id="zctb" class="display table table-striped table-bordered table-hover" cellspacing="0" width="100%">
									<thead>
										<tr>
											<th>No</th>
											<th>Kendaraan (Fleet)</th>
											<th>No. Plat</th>
											<th>Perusahaan</th>
											<th>No. Kontrak</th>
											<th>Lokasi Terakhir</th>
											<th>Status Operasional</th>
											<th>Mulai Tugas</th>
											<th>Aksi</th>
										</tr>
									</thead>
									<tbody>
									<?php
									$i = 0;
									$sql = "SELECT fa.*, m.nama_mobil, m.nopol, cp.nama_perusahaan, c.no_kontrak FROM fleet_assignments fa
											JOIN mobil m ON fa.id_mobil = m.id_mobil
											JOIN contracts c ON fa.id_contract = c.id_contract
											JOIN corporate_profiles cp ON fa.id_corporate = cp.id_corporate 
											ORDER BY fa.id_assignment DESC";
									$query = mysqli_query($koneksidb, $sql);
									while ($res = mysqli_fetch_array($query)) {
										$i++;
										$statusClass = 'label-default';
										if($res['status_assignment'] == 'active') $statusClass = 'label-success';
										else if($res['status_assignment'] == 'idle') $statusClass = 'label-warning';
										else if($res['status_assignment'] == 'maintenance') $statusClass = 'label-danger';
										else if($res['status_assignment'] == 'completed') $statusClass = 'label-info';
									?>
										<tr>
											<td><?php echo $i; ?></td>
											<td><strong><?php echo htmlentities($res['nama_mobil']); ?></strong></td>
											<td><span class="label label-default" style="letter-spacing: 0.5px;"><?php echo htmlentities($res['nopol']); ?></span></td>
											<td><?php echo htmlentities($res['nama_perusahaan']); ?></td>
											<td><code><?php echo htmlentities($res['no_kontrak']); ?></code></td>
											<td><i class="fa fa-map-marker text-danger"></i> <strong><?php echo htmlentities($res['location_terakhir']); ?></strong></td>
											<td><span class="label <?php echo $statusClass; ?>"><?php echo strtoupper($res['status_assignment']); ?></span></td>
											<td><?php echo IndonesiaTgl($res['tgl_mulai_assignment']); ?></td>
											<td>
												<button class="btn btn-xs btn-alt" data-toggle="modal" data-target="#editAssignModal_<?php echo $res['id_assignment']; ?>"><i class="fa fa-edit"></i> Edit Lokasi</button>
											</td>
										</tr>
										
										<!-- Edit Assignment Modal -->
										<div class="modal fade" id="editAssignModal_<?php echo $res['id_assignment']; ?>" tabindex="-1" role="dialog">
											<div class="modal-dialog" role="document">
												<div class="modal-content">
													<form method="post">
														<div class="modal-header">
															<button type="button" class="close" data-dismiss="modal">&times;</button>
															<h4 class="modal-title">Perbarui Tugas Armada: <?php echo htmlentities($res['nama_mobil']); ?></h4>
														</div>
														<div class="modal-body">
															<input type="hidden" name="id_assignment" value="<?php echo $res['id_assignment']; ?>">
															<input type="hidden" name="id_mobil" value="<?php echo $res['id_mobil']; ?>">
															<div class="form-group">
																<label>Lokasi Lapangan Terakhir<span style="color:red">*</span></label>
																<input type="text" name="location_terakhir" class="form-control" value="<?php echo htmlentities($res['location_terakhir']); ?>" placeholder="Contoh: Kutai Barat / Balikpapan Base / Jambi Site" required>
															</div>
															<div class="form-group">
																<label>Status Penugasan</label>
																<select name="status_assignment" class="form-control" required>
																	<option value="active" <?php if($res['status_assignment']=='active') echo 'selected'; ?>>ACTIVE / ON FIELD</option>
																	<option value="idle" <?php if($res['status_assignment']=='idle') echo 'selected'; ?>>IDLE / STANDBY</option>
																	<option value="maintenance" <?php if($res['status_assignment']=='maintenance') echo 'selected'; ?>>MAINTENANCE / REPAIR</option>
																	<option value="completed" <?php if($res['status_assignment']=='completed') echo 'selected'; ?>>COMPLETED / RETURNED</option>
																</select>
															</div>
														</div>
														<div class="modal-footer">
															<button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
															<button type="submit" name="update_assignment" class="btn btn-primary">Simpan Pembaruan</button>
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
	
	<!-- Assign Fleet Modal -->
	<div class="modal fade" id="assignFleetModal" tabindex="-1" role="dialog">
		<div class="modal-dialog modal-md" role="document">
			<div class="modal-content">
				<form method="post">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal">&times;</button>
						<h4 class="modal-title">Tugaskan Armada Lapangan</h4>
					</div>
					<div class="modal-body">
						<div class="form-group">
							<label>Pilih Kontrak Kerja B2B<span style="color:red">*</span></label>
							<select name="id_contract" class="form-control" required>
								<option value="">-- Pilih Kontrak Aktif --</option>
								<?php
								$c_res = mysqli_query($koneksidb, "SELECT c.id_contract, c.no_kontrak, cp.nama_perusahaan FROM contracts c JOIN corporate_profiles cp ON c.id_corporate = cp.id_corporate WHERE c.status_kontrak = 'active'");
								while($c = mysqli_fetch_assoc($c_res)){
									echo "<option value='{$c['id_contract']}'>{$c['no_kontrak']} ({$c['nama_perusahaan']})</option>";
								}
								?>
							</select>
						</div>
						<div class="form-group">
							<label>Pilih Unit Mobil (Ready/Available)<span style="color:red">*</span></label>
							<select name="id_mobil" class="form-control" required>
								<option value="">-- Pilih Kendaraan --</option>
								<?php
								$m_res = mysqli_query($koneksidb, "SELECT id_mobil, nama_mobil, nopol FROM mobil WHERE status_kendaraan = 'available'");
								while($m = mysqli_fetch_assoc($m_res)){
									echo "<option value='{$m['id_mobil']}'>{$m['nama_mobil']} [{$m['nopol']}]</option>";
								}
								?>
							</select>
						</div>
						<div class="form-group">
							<label>Lokasi Lapangan Awal<span style="color:red">*</span></label>
							<input type="text" name="location_terakhir" class="form-control" placeholder="Contoh: Kutai Barat / Balikpapan Base" required>
						</div>
						<div class="form-group">
							<label>Tanggal Mulai Tugas<span style="color:red">*</span></label>
							<input type="date" name="tgl_mulai_assignment" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
						</div>
						<div class="form-group">
							<label>Tanggal Rencana Selesai</label>
							<input type="date" name="tgl_selesai_assignment" class="form-control">
						</div>
						<div class="form-group">
							<label>Catatan Penugasan</label>
							<textarea name="notes" class="form-control" rows="3" placeholder="Masukkan catatan..."></textarea>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
						<button type="submit" name="assign_fleet" class="btn btn-primary">Tugaskan Unit</button>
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
