<?php
session_start();
error_reporting(0);
include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');
if(strlen($_SESSION['alogin'])==0){	
	header('location:index.php');
} else{ ?>
<!doctype html>
<html lang="en" class="no-js">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1">
	<meta name="description" content="">
	<meta name="author" content="">
	<meta name="theme-color" content="#3e454c">
	
	<title>Rental Mobil | Admin Kelola Mobil</title>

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

    <link href="css/mobil.css" rel="stylesheet" />
</head>
<body>
	<?php include('includes/header.php');?>

	<div class="ts-main-content">
		<?php include('includes/leftbar.php');?>
		<div class="content-wrapper">
			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<h2 class="page-title">Kelola Mobil</h2>
						<!-- Zero Configuration Table -->
						<div class="panel panel-default">
							<div class="panel-heading">Daftar Mobil</div>
							<div class="panel-body">
							<?php if($error){?><div class="errorWrap"><strong>ERROR</strong>:<?php echo htmlentities($error); ?> </div><?php } 
				else if($msg){?><div class="succWrap"><strong>SUCCESS</strong>:<?php echo htmlentities($msg); ?> </div><?php }?>
							<div class="row" style="margin-bottom: 20px;">
								<div class="col-md-6">
									<input type="text" id="searchInput" class="form-control" placeholder="Cari mobil berdasarkan nama atau nopol..." style="border-radius: 8px; box-shadow: none; border: 1px solid #cbd5e1;">
								</div>
								<div class="col-md-6 text-right">
									<a href="tambahmobil.php" class="btn btn-primary" style="background: #718096; border: none; border-radius: 6px; font-weight: bold;"><span class="fa fa-plus"></span> Tambah Mobil</a>
								</div>
							</div>

							<div class="row" id="carGrid">
								<?php 
									$today = date('Y-m-d');
									$sqlmobil = "SELECT mobil.*, merek.* FROM mobil JOIN merek ON mobil.id_merek=merek.id_merek ORDER BY mobil.id_mobil ASC";
									$querymobil = mysqli_query($koneksidb,$sqlmobil);
									while ($result = mysqli_fetch_array($querymobil)){
										// Cek status sewa hari ini (hanya booking yang SUDAH disetujui admin)
										$id_m = $result['id_mobil'];
										$sqlcek = "SELECT b.kode_booking, b.email, b.tgl_mulai, b.tgl_selesai, b.status 
												FROM booking b 
												WHERE b.id_mobil = '$id_m' 
												AND b.tgl_mulai <= '$today' 
												AND b.tgl_selesai >= '$today' 
												AND b.status NOT IN ('Batal','Cancel','Selesai','Ditolak','Menunggu Persetujuan') 
												LIMIT 1";
										$querycek = mysqli_query($koneksidb, $sqlcek);
										$booking_aktif = mysqli_fetch_assoc($querycek);
										
										// Cek booking mendatang (hanya yang sudah disetujui admin)
										$sqlnext = "SELECT b.kode_booking, b.tgl_mulai, b.status 
												FROM booking b 
												WHERE b.id_mobil = '$id_m' 
												AND b.tgl_mulai > '$today' 
												AND b.status NOT IN ('Batal','Cancel','Selesai','Ditolak','Menunggu Persetujuan') 
												ORDER BY b.tgl_mulai ASC LIMIT 1";
										$querynext = mysqli_query($koneksidb, $sqlnext);
										$booking_next = mysqli_fetch_assoc($querynext);
										
										if ($result['status_kendaraan'] == 'maintenance') {
											$status_sewa = '<span style="background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: bold;">Maintenance</span>';
										} elseif ($booking_aktif) {
											$status_sewa = '<div style="text-align: right; line-height: 1.2;"><span style="background: #ffedd5; color: #c2410c; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: bold;">Disewa</span>';
											$status_sewa .= '<br><small style="font-size: 10px; color: #a0aec0; margin-top: 5px; display: inline-block; font-family: monospace;">s/d '.date('d M Y', strtotime($booking_aktif['tgl_selesai'])).'</small>';
											$status_sewa .= '</div>';
										} elseif ($booking_next) {
											$status_sewa = '<div style="text-align: right; line-height: 1.2;"><span style="background: #ffedd5; color: #c2410c; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: bold;">Dipesan</span><br><small style="font-size: 10px; color: #a0aec0; margin-top: 5px; display: inline-block; font-family: monospace;">Mulai: '.date('d M Y', strtotime($booking_next['tgl_mulai'])).'</small></div>';
										} else {
											$status_sewa = '<span style="background: #dcfce7; color: #166534; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: bold;">Tersedia</span>';
										}
								?>
								<div class="col-md-4 col-sm-6 car-card-item" data-name="<?php echo strtolower($result['nama_mobil'].' '.$result['nama_merek'].' '.$result['nopol']); ?>" style="margin-bottom: 20px;">
									<div style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #fff; position: relative;">
										<div style="height: 160px; background: #e2e8f0; position: relative;">
											<?php if(!empty($result['image1'])) { ?>
											<img src="img/vehicleimages/<?php echo htmlentities($result['image1']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
											<?php } else { ?>
											<div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: #cbd5e1;"><i class="fa fa-car fa-4x"></i></div>
											<?php } ?>
											
											<!-- Floating Actions -->
											<div style="position: absolute; top: 10px; right: 10px; display: flex; gap: 5px;">
												<a href="mobiledit.php?id=<?php echo $result['id_mobil'];?>" class="btn btn-sm btn-default" style="background: rgba(255,255,255,0.9); border: none; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); color: #4a5568;"><i class="fa fa-edit"></i></a>
												<a href="mobildel.php?id=<?php echo $result['id_mobil'];?>" onclick="return confirm('Apakah anda akan menghapus <?php echo $result['nama_mobil'];?>?');" class="btn btn-sm btn-default" style="background: rgba(255,255,255,0.9); border: none; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); color: #e53e3e;"><i class="fa fa-trash"></i></a>
											</div>
										</div>
										<div style="padding: 15px;">
											<h4 style="margin: 0 0 5px 0; font-size: 15px; font-family: monospace; color: #1a202c; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo htmlentities($result['nama_mobil']); ?>">
												<?php echo htmlentities($result['nama_mobil']); ?>
											</h4>
											<p style="color: #a0aec0; font-size: 11px; margin-bottom: 15px; font-family: monospace;">
												<?php echo htmlentities($result['nama_merek']); ?> &bull; <?php echo htmlentities($result['nopol']); ?> &bull; <?php echo htmlentities($result['tahun']); ?> &bull; <?php echo htmlentities($result['bb']); ?>
											</p>
											<div style="display: flex; justify-content: space-between; align-items: center;">
												<span style="font-family: monospace; color: #4a5568; font-size: 13px;">Rp <?php echo number_format($result['harga'], 0, ',', '.'); ?>/bln</span>
												<?php echo $status_sewa; ?>
											</div>
										</div>
									</div>
								</div>
								<?php } ?>
							</div>

							<script>
							// Simple real-time search for cards
							document.getElementById('searchInput').addEventListener('keyup', function() {
								var filter = this.value.toLowerCase();
								var cards = document.querySelectorAll('.car-card-item');
								cards.forEach(function(card) {
									var name = card.getAttribute('data-name');
									if (name.indexOf(filter) > -1) {
										card.style.display = '';
									} else {
										card.style.display = 'none';
									}
								});
							});
							</script>
							</div>
						</div>
					</div>
				</div>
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