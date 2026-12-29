<?php
session_start();
error_reporting(0);
include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');

if(strlen($_SESSION['alogin'])==0){	
    header('location:index.php');
    exit;
}

// Fetch total metrics dynamically
// Fleet Metrics
$q_total = mysqli_query($koneksidb, "SELECT COUNT(*) as total FROM mobil");
$total_fleet = mysqli_fetch_assoc($q_total)['total'];

$q_users = mysqli_query($koneksidb, "SELECT COUNT(*) as total FROM users");
$total_users = mysqli_fetch_assoc($q_users)['total'];

$q_maint = mysqli_query($koneksidb, "SELECT COUNT(*) as total FROM mobil WHERE status_kendaraan = 'maintenance'");
$maint_fleet = mysqli_fetch_assoc($q_maint)['total'];

$today = date('Y-m-d');

// Count mobil yang sedang aktif disewa (ada booking yang sudah disetujui & tanggalnya mencakup hari ini atau masa depan)
$q_booked = mysqli_query($koneksidb, "SELECT COUNT(DISTINCT b.id_mobil) as total FROM booking b WHERE b.status NOT IN ('Selesai', 'Batal', 'Cancel', 'Ditolak', 'Menunggu Persetujuan') AND b.tgl_selesai >= '$today'");
$booked_fleet = mysqli_fetch_assoc($q_booked)['total'];

// To ensure total consistency mathematically:
$avail_fleet = $total_fleet - $booked_fleet - $maint_fleet;
if($avail_fleet < 0) $avail_fleet = 0;

// Operational Metrics
// 1. Sewa Aktif Berjalan (Jumlah mobil yang sedang disewa)
$q_active = mysqli_query($koneksidb, "SELECT COUNT(id_mobil) as total FROM booking WHERE status IN ('Sudah Dibayar', 'Aktif')");
$active_rentals = mysqli_fetch_assoc($q_active)['total'];

// 2. Menunggu Persetujuan / Tindakan
$q_pending = mysqli_query($koneksidb, "SELECT COUNT(DISTINCT IFNULL(batch_id, kode_booking)) as total FROM booking WHERE status IN ('Menunggu Persetujuan', 'Menunggu Persetujuan Kontrak')");
$pending_bookings = mysqli_fetch_assoc($q_pending)['total'];

// 3. Sewa Selesai (Jumlah mobil yang selesai disewa)
$q_completed = mysqli_query($koneksidb, "SELECT COUNT(id_mobil) as total FROM booking WHERE status = 'Selesai'");
$completed_rentals = mysqli_fetch_assoc($q_completed)['total'];

// 4. B2B Quotes Pending
$q_quotes = mysqli_query($koneksidb, "SELECT COUNT(*) as total FROM quote_requests WHERE status = 'Pending'");
$pending_quotes = mysqli_fetch_assoc($q_quotes)['total'];

// 5. Sewa Melewati Masa Sewa (overdue)
$q_overdue = mysqli_query($koneksidb, "SELECT b.kode_booking, b.tgl_selesai, b.email, m.nama_mobil, m.nopol, mk.nama_merek,
    DATEDIFF('$today', b.tgl_selesai) as hari_terlambat
    FROM booking b 
    JOIN mobil m ON b.id_mobil = m.id_mobil 
    JOIN merek mk ON m.id_merek = mk.id_merek
    WHERE b.status = 'Sudah Dibayar' AND b.tgl_selesai < '$today'
    ORDER BY b.tgl_selesai ASC");
$overdue_list = [];
while ($ov = mysqli_fetch_assoc($q_overdue)) {
    $overdue_list[] = $ov;
}
$cnt_overdue = count($overdue_list);

?>
<!doctype html>
<html lang="en" class="no-js">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1">
	<title>CV. Setia Hati Zikir | Executive Dashboard</title>
	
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
				
				<!-- Top Header Area -->
				<div class="row" style="margin-top: 10px;">
					<div class="col-md-9 col-sm-8">
						<h1 class="text-bold" style="font-size: 2.1rem; margin-top: 0; color: #231815; font-family: 'Outfit', sans-serif;">Operations Dashboard</h1>
						<div style="width: 100px; height: 3px; background: linear-gradient(90deg, #8c430c, transparent); margin: 8px 0 15px 0; border-radius: 4px;"></div>
						<p style="color: #8c7f76; font-size: 1.05rem; margin-bottom: 25px; max-width: 780px;">
							Ringkasan eksekutif seluruh operasional bisnis (Penyewaan, Validasi, dan Ketersediaan Armada).
						</p>
					</div>
				</div>

				<?php if ($cnt_overdue > 0) { ?>
				<!-- OVERDUE WARNING BANNER -->
				<div class="row">
					<div class="col-md-12">
						<div style="background: #fef2f2; border: 2px solid #dc2626; border-radius: 10px; padding: 18px 24px; margin-bottom: 20px; animation: pulse-border 2s infinite;">
							<div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
								<div style="background: #dc2626; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px;"><i class="fa fa-exclamation-triangle"></i></div>
								<div>
									<div style="font-weight: 800; font-size: 16px; color: #991b1b;">⚠️ <?php echo $cnt_overdue; ?> MOBIL TELAH MELEWATI MASA SEWA</div>
									<div style="font-size: 12px; color: #b91c1c;">Segera proses pengembalian kendaraan berikut:</div>
								</div>
							</div>
							<table style="width: 100%; font-size: 13px; border-collapse: collapse;">
								<thead>
									<tr style="background: #fecaca; color: #991b1b; font-weight: 700;">
										<td style="padding: 8px 12px; border-radius: 6px 0 0 0;">Kode Booking</td>
										<td style="padding: 8px 12px;">Kendaraan</td>
										<td style="padding: 8px 12px;">Terlambat</td>
										<td style="padding: 8px 12px; border-radius: 0 6px 0 0;">Aksi</td>
									</tr>
								</thead>
								<tbody>
								<?php foreach ($overdue_list as $ov) { ?>
									<tr style="border-bottom: 1px solid #fecaca;">
										<td style="padding: 8px 12px; font-weight: 700; color: #991b1b;"><?php echo $ov['kode_booking']; ?></td>
										<td style="padding: 8px 12px; color: #7f1d1d;"><?php echo $ov['nama_merek'].' '.$ov['nama_mobil']; ?> <span style="color:#b91c1c; font-size:11px;">(<?php echo $ov['nopol']; ?>)</span></td>
										<td style="padding: 8px 12px;"><span style="background: #dc2626; color: white; padding: 3px 10px; border-radius: 20px; font-weight: 800; font-size: 12px;"><?php echo $ov['hari_terlambat']; ?> HARI</span></td>
										<td style="padding: 8px 12px;"><a href="sewaedit.php?id=<?php echo $ov['kode_booking']; ?>" style="background: #dc2626; color: white; padding: 5px 14px; border-radius: 6px; font-weight: 700; font-size: 12px; text-decoration: none;">Proses <i class="fa fa-arrow-right"></i></a></td>
									</tr>
								<?php } ?>
								</tbody>
							</table>
						</div>
					</div>
				</div>
				<style>@keyframes pulse-border { 0%,100% { border-color: #dc2626; } 50% { border-color: #fca5a5; } }</style>
				<?php } ?>

				<!-- Metric Stats row 1: Operational / Sewa -->
				<div class="row">
					<div class="col-md-3 col-sm-6">
						<div class="panel panel-default" style="border-left: 5px solid #ea580c !important;">
							<div class="panel-body" style="padding: 20px 24px; display: flex; align-items: center; justify-content: space-between;">
								<div>
									<div style="color: #a89f98; font-weight: 700; font-size: 0.75rem; letter-spacing: 1px; text-transform: uppercase;">SEWA AKTIF</div>
									<div style="font-size: 2.5rem; font-weight: 700; color: #231815; line-height: 1; margin-top: 5px;"><?php echo $active_rentals; ?></div>
								</div>
								<div style="font-size: 2rem; color: #ea580c; background: #fff7ed; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 8px;"><i class="fa fa-car"></i></div>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-6">
						<div class="panel panel-default" style="border-left: 5px solid #2b6cb0 !important;">
							<div class="panel-body" style="padding: 20px 24px; display: flex; align-items: center; justify-content: space-between;">
								<div>
									<div style="color: #a89f98; font-weight: 700; font-size: 0.75rem; letter-spacing: 1px; text-transform: uppercase;">PERLU PERSETUJUAN</div>
									<div style="font-size: 2.5rem; font-weight: 700; color: #231815; line-height: 1; margin-top: 5px;"><?php echo $pending_bookings; ?></div>
								</div>
								<div style="font-size: 2rem; color: #2b6cb0; background: #ebf8ff; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 8px;"><i class="fa fa-clock-o"></i></div>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-6">
						<div class="panel panel-default" style="border-left: 5px solid #6366f1 !important;">
							<div class="panel-body" style="padding: 20px 24px; display: flex; align-items: center; justify-content: space-between;">
								<div>
									<div style="color: #a89f98; font-weight: 700; font-size: 0.75rem; letter-spacing: 1px; text-transform: uppercase;">SEWA SELESAI</div>
									<div style="font-size: 2.5rem; font-weight: 700; color: #231815; line-height: 1; margin-top: 5px;"><?php echo $completed_rentals; ?></div>
								</div>
								<div style="font-size: 2rem; color: #6366f1; background: #e0e7ff; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 8px;"><i class="fa fa-check-circle"></i></div>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-6">
						<div class="panel panel-default" style="border-left: 5px solid #2f855a !important;">
							<div class="panel-body" style="padding: 20px 24px; display: flex; align-items: center; justify-content: space-between;">
								<div>
									<div style="color: #a89f98; font-weight: 700; font-size: 0.75rem; letter-spacing: 1px; text-transform: uppercase;">PENYEWA TERDAFTAR</div>
									<div style="font-size: 2.5rem; font-weight: 700; color: #231815; line-height: 1; margin-top: 5px;"><?php echo $total_users; ?></div>
								</div>
								<div style="font-size: 2rem; color: #2f855a; background: #f0fff4; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 8px;"><i class="fa fa-users"></i></div>
							</div>
						</div>
					</div>
				</div>
				
				<!-- Main Content Area: To-Do Lists -->
				<div class="row">
				    <!-- Left Column: Pending Actions -->
				    <div class="col-md-8">
				        <div class="panel panel-default" style="border-radius: 12px; overflow: hidden; border-left: none !important;">
				            <div class="panel-heading" style="background-color: #231815; color: white; padding: 15px 20px; font-weight: 700; font-size: 1.1rem; border-bottom: none;">
				                <i class="fa fa-exclamation-triangle" style="color: #ea580c; margin-right: 8px;"></i> AKTIVITAS TERKINI (Perlu Tindakan)
				            </div>
        					<div class="panel-body" style="padding: 0;">
        						<table class="table table-hover" style="margin-bottom: 0;">
        							<thead>
        								<tr>
        									<th>KODE/BATCH</th>
        									<th>PENYEWA</th>
        									<th>STATUS</th>
        									<th>AKSI</th>
        								</tr>
        							</thead>
        							<tbody>
        							<?php
        							// Fetch bookings that need attention (Pending Approval or Pending Contract or Pending Payment Validation)
        							$sql_act = "SELECT b.kode_booking, b.batch_id, b.status, b.tgl_booking, u.nama_user, cp.nama_perusahaan 
        							            FROM booking b 
        							            JOIN users u ON b.email = u.email 
        							            LEFT JOIN corporate_profiles cp ON b.id_corporate = cp.id_corporate 
        							            WHERE b.status IN ('Menunggu Persetujuan', 'Menunggu Persetujuan Kontrak') 
        							               OR b.kode_booking IN (SELECT kode_booking FROM payment_tracking WHERE status_verifikasi='pending')
        							            GROUP BY IFNULL(b.batch_id, b.kode_booking)
        							            ORDER BY b.tgl_booking DESC LIMIT 10";
        							$q_act = mysqli_query($koneksidb, $sql_act);
        							
        							if(mysqli_num_rows($q_act) == 0){
        								echo "<tr><td colspan='4' class='text-center' style='padding: 30px; color: #8c7f76;'><i class='fa fa-check-circle' style='font-size: 24px; color: #10b981; display:block; margin-bottom: 10px;'></i>Tidak ada pesanan yang butuh tindakan saat ini. All clear!</td></tr>";
        							}
        							while($r_act = mysqli_fetch_array($q_act)){
        							    $id_view = !empty($r_act['batch_id']) ? $r_act['batch_id'] : $r_act['kode_booking'];
        							    $nama = !empty($r_act['nama_perusahaan']) ? $r_act['nama_perusahaan'] : $r_act['nama_user'];
        							    
        							    // Check if it's pending payment validation
        							    $q_pay_check = mysqli_query($koneksidb, "SELECT COUNT(*) as c FROM payment_tracking WHERE kode_booking IN (SELECT kode_booking FROM booking WHERE IFNULL(batch_id, kode_booking) = '$id_view') AND status_verifikasi='pending'");
        							    $is_pay_pending = mysqli_fetch_assoc($q_pay_check)['c'] > 0;
        							    
        							    if ($is_pay_pending) {
        							        $status_label = "<span class='label label-danger'>Menunggu Validasi Pembayaran</span>";
        							    } else {
        							        $status_label = "<span class='label label-warning'>" . $r_act['status'] . "</span>";
        							    }
        							?>
        								<tr>
        									<td style="vertical-align: middle; font-weight: bold;">#<?php echo $id_view; ?></td>
        									<td style="vertical-align: middle;"><?php echo htmlentities($nama); ?></td>
        									<td style="vertical-align: middle;"><?php echo $status_label; ?></td>
        									<td style="vertical-align: middle;">
        										<a href="sewaedit.php?id=<?php echo $r_act['kode_booking']; ?>" class="btn btn-xs btn-primary" style="padding: 4px 10px; border-radius: 4px;">Proses <i class="fa fa-arrow-right"></i></a>
        									</td>
        								</tr>
        							<?php } ?>
        							</tbody>
        						</table>
        					</div>
				        </div>
				    </div>
				    
				    <!-- Right Column: Quick Fleet Stats -->
				    <div class="col-md-4">
				        <div class="panel panel-default" style="border-radius: 12px; overflow: hidden; border-left: none !important;">
				            <div class="panel-heading" style="background-color: #fdfbf9; color: #231815; padding: 15px 20px; font-weight: 700; font-size: 1.1rem; border-bottom: 1px solid #ebdcd0;">
				                <i class="fa fa-truck" style="color: #8c430c; margin-right: 8px;"></i> STATUS ARMADA
				            </div>
        					<div class="panel-body" style="padding: 20px;">
        					    <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #eee;">
        					        <span style="color: #555; font-weight: 600;">Total Armada</span>
        					        <span style="font-weight: bold; font-size: 1.1rem;"><?php echo $total_fleet; ?> Unit</span>
        					    </div>
        					    <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #eee;">
        					        <span style="color: #2f855a; font-weight: 600;"><i class="fa fa-check-circle"></i> Tersedia (Ready)</span>
        					        <span style="font-weight: bold; font-size: 1.1rem; color: #2f855a;"><?php echo $avail_fleet; ?> Unit</span>
        					    </div>
        					    <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #eee;">
        					        <span style="color: #dd6b20; font-weight: 600;"><i class="fa fa-clock-o"></i> Di Booking / Disewa</span>
        					        <span style="font-weight: bold; font-size: 1.1rem; color: #dd6b20;"><?php echo $booked_fleet; ?> Unit</span>
        					    </div>
        					    <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #eee;">
        					        <span style="color: #c53030; font-weight: 600;"><i class="fa fa-wrench"></i> Dalam Perbaikan</span>
        					        <span style="font-weight: bold; font-size: 1.1rem; color: #c53030;"><?php echo (int)$maint_fleet; ?> Unit</span>
        					    </div>
        					    
        					    <a href="mobil.php" class="btn btn-default btn-block" style="margin-top: 10px; border-color: #ebdcd0; color: #8c430c; font-weight: bold;">KELOLA ARMADA <i class="fa fa-angle-right"></i></a>
        					</div>
        			    </div>
				    </div>
				</div>
				
				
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
