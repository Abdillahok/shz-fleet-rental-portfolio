<?php
session_start();
error_reporting(0);
include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');
if(strlen($_SESSION['alogin'])==0){	
header('location:index.php');
}else{
	if(isset($_GET['action']) && $_GET['action'] == 'reset_kontrak') {
		$kode_reset = $_GET['id'];
		$q_res = mysqli_query($koneksidb, "SELECT file_kontrak FROM booking WHERE kode_booking='$kode_reset'");
		$r_res = mysqli_fetch_assoc($q_res);
		if($r_res && !empty($r_res['file_kontrak'])) {
			@unlink("../image/bukti/".$r_res['file_kontrak']);
			mysqli_query($koneksidb, "UPDATE booking SET file_kontrak = NULL WHERE kode_booking='$kode_reset'");
			$_SESSION['flash_alert'] = "File kontrak awal berhasil dihapus (Reset). Silakan unggah draft kontrak yang baru.";
		}
		header("Location: sewaedit.php?id=$kode_reset");
		exit;
	}

	if(isset($_GET['action']) && ($_GET['action'] == 'verify_payment' || $_GET['action'] == 'reject_payment')) {
		$id_payment = $_GET['id_payment'];
		$kode = $_GET['id'];
		$status_ver = ($_GET['action'] == 'verify_payment') ? 'verified' : 'rejected';
		
		// Update payment status
		$stmt_upd = $koneksidb->prepare("UPDATE payment_tracking SET status_verifikasi = ? WHERE id_payment = ?");
		$stmt_upd->bind_param("si", $status_ver, $id_payment);
		$stmt_upd->execute();
		$stmt_upd->close();
		
		if ($status_ver == 'verified') {
		    // Calculate total paid vs total bill
		    $q_batch = mysqli_query($koneksidb, "SELECT batch_id FROM booking WHERE kode_booking='$kode'");
		    $r_batch = mysqli_fetch_assoc($q_batch);
		    $batch_id = ($r_batch && !empty($r_batch['batch_id'])) ? $r_batch['batch_id'] : null;
		    
		    // Total bill
		    if ($batch_id) {
		        $q_tot = mysqli_query($koneksidb, "SELECT SUM((b.durasi / 30) * m.harga) + SUM(IFNULL(b.driver, 0)) + SUM(IFNULL(b.mob_demob, 0)) as total_tagihan FROM booking b JOIN mobil m ON b.id_mobil = m.id_mobil WHERE b.batch_id = '$batch_id'");
		        $tot_row = mysqli_fetch_assoc($q_tot);
		        $total_tagihan = $tot_row['total_tagihan'];
		        
		        $q_paid = mysqli_query($koneksidb, "SELECT SUM(jumlah) as total_dibayar FROM payment_tracking WHERE status_verifikasi = 'verified' AND (kode_booking IN (SELECT kode_booking FROM booking WHERE batch_id = '$batch_id'))");
		        $paid_row = mysqli_fetch_assoc($q_paid);
		        $total_dibayar = $paid_row['total_dibayar'] ?? 0;
		    } else {
		        $q_tot = mysqli_query($koneksidb, "SELECT ((b.durasi / 30) * m.harga) + IFNULL(b.driver, 0) + IFNULL(b.mob_demob, 0) as total_tagihan FROM booking b JOIN mobil m ON b.id_mobil = m.id_mobil WHERE b.kode_booking = '$kode'");
		        $tot_row = mysqli_fetch_assoc($q_tot);
		        $total_tagihan = $tot_row['total_tagihan'];
		        
		        $q_paid = mysqli_query($koneksidb, "SELECT SUM(jumlah) as total_dibayar FROM payment_tracking WHERE status_verifikasi = 'verified' AND kode_booking = '$kode'");
		        $paid_row = mysqli_fetch_assoc($q_paid);
		        $total_dibayar = $paid_row['total_dibayar'] ?? 0;
		    }
		    
		    $new_status = "";
		    if ($total_dibayar >= $total_tagihan) {
		        $new_status = 'Sudah Dibayar';
		        $_SESSION['flash_alert'] = "Pembayaran berhasil divalidasi. Total sudah LUNAS.";
		    } elseif ($total_dibayar > 0) {
		        $new_status = 'Dibayar Sebagian';
		        $_SESSION['flash_alert'] = "Pembayaran DP berhasil divalidasi. Masih ada sisa tagihan.";
		    }
		    
		    if (!empty($new_status)) {
		        if ($batch_id) {
		            mysqli_query($koneksidb, "UPDATE booking SET status = '$new_status' WHERE batch_id = '$batch_id'");
		        } else {
		            mysqli_query($koneksidb, "UPDATE booking SET status = '$new_status' WHERE kode_booking = '$kode'");
		        }
		        
		        if ($new_status == 'Sudah Dibayar') {
		            $cars_query = $batch_id ? mysqli_query($koneksidb, "SELECT id_mobil FROM booking WHERE batch_id='$batch_id'") : mysqli_query($koneksidb, "SELECT id_mobil FROM booking WHERE kode_booking='$kode'");
		            while ($car_row = mysqli_fetch_assoc($cars_query)) {
		                $id_mobil = $car_row['id_mobil'];
		                mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'booked' WHERE id_mobil = '$id_mobil'");
		            }
		        }
		    }
		} else {
		    // Revert booking status to 'Menunggu Pembayaran'
		    $q_batch = mysqli_query($koneksidb, "SELECT batch_id FROM booking WHERE kode_booking='$kode'");
		    $r_batch = mysqli_fetch_assoc($q_batch);
		    $batch_id = ($r_batch && !empty($r_batch['batch_id'])) ? $r_batch['batch_id'] : null;

		    if ($batch_id) {
		        mysqli_query($koneksidb, "UPDATE booking SET status = 'Menunggu Pembayaran' WHERE batch_id = '$batch_id'");
		    } else {
		        mysqli_query($koneksidb, "UPDATE booking SET status = 'Menunggu Pembayaran' WHERE kode_booking = '$kode'");
		    }
		    $_SESSION['flash_alert'] = "Pembayaran telah ditolak. Status booking dikembalikan ke Menunggu Pembayaran.";
		}
		
		header("Location: sewaedit.php?id=$kode");
		exit;
	}

	if(isset($_POST['submit'])){
		$status = $_POST['status'];
		$kode = $_POST['id'];

		// Update payment_tracking based on status
		if ($status == 'Sudah Dibayar' || $status == 'Dibayar Sebagian' || $status == 'Aktif') {
			// Verify pending payments for this booking batch
			$stmt_pay = $koneksidb->prepare("UPDATE payment_tracking SET status_verifikasi = 'verified' WHERE (kode_booking = ? OR kode_booking IN (SELECT kode_booking FROM booking WHERE batch_id = (SELECT batch_id FROM booking WHERE kode_booking = ? LIMIT 1) AND batch_id IS NOT NULL)) AND status_verifikasi = 'pending'");
			$stmt_pay->bind_param("ss", $kode, $kode);
			$stmt_pay->execute();
			$stmt_pay->close();
		} elseif ($status == 'Menunggu Pembayaran') {
			// Reject pending payments since proof was rejected
			$stmt_pay = $koneksidb->prepare("UPDATE payment_tracking SET status_verifikasi = 'rejected' WHERE (kode_booking = ? OR kode_booking IN (SELECT kode_booking FROM booking WHERE batch_id = (SELECT batch_id FROM booking WHERE kode_booking = ? LIMIT 1) AND batch_id IS NOT NULL)) AND status_verifikasi = 'pending'");
			$stmt_pay->bind_param("ss", $kode, $kode);
			$stmt_pay->execute();
			$stmt_pay->close();
		}
		
		// Fetch current contract to see if one exists
		$cek_k = mysqli_query($koneksidb, "SELECT file_kontrak, id_corporate FROM booking WHERE kode_booking='$kode'");
		$row_k = mysqli_fetch_assoc($cek_k);
		$existing_kontrak = $row_k['file_kontrak'];
		$is_booking_corporate = !empty($row_k['id_corporate']);

		// Handle Contract Upload if provided
		$file_kontrak_sql = "";
		$has_new_contract = false;
		if(isset($_FILES['file_kontrak']) && $_FILES['file_kontrak']['error'] == 0){
			$file_name = $_FILES['file_kontrak']['name'];
			$file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
			$allowed = array('pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png');
			
			if(in_array($file_ext, $allowed)){
				$new_name = "SPA_" . $kode . "_" . time() . "." . $file_ext;
				$upload_path = "../image/bukti/" . $new_name;
				if(move_uploaded_file($_FILES['file_kontrak']['tmp_name'], $upload_path)){
					$file_kontrak_sql = ", file_kontrak = '$new_name'";
					$has_new_contract = true;
				}
			}
		}

		// Mandate contract upload if changing status forward (For ALL bookings)
		if (empty($existing_kontrak) && !$has_new_contract && !in_array($status, ['Cancel', 'Batal', 'Menunggu Persetujuan'])) {
			echo "<script>alert('ERROR: Anda WAJIB mengunggah File Kontrak Awal (SPA) sebelum menyetujui atau mengubah status pemesanan ini!');</script>";
			echo "<script type='text/javascript'> document.location = 'sewaedit.php?id=$kode'; </script>";
			exit;
		}
		
		// Fetch batch_id first
		$r_batch = mysqli_fetch_assoc(mysqli_query($koneksidb, "SELECT batch_id FROM booking WHERE kode_booking='$kode'"));
		$batch_id = ($r_batch && !empty($r_batch['batch_id'])) ? $r_batch['batch_id'] : null;

		$is_approving = in_array($status, ['Menunggu Persetujuan Kontrak', 'Menunggu Pembayaran', 'Menunggu Validasi Pembayaran', 'Menunggu Konfirmasi', 'Sudah Dibayar']);
		$can_approve = true;
		$conflict_err = "";

		if ($is_approving) {
			$check_query = $batch_id ? "SELECT kode_booking, id_mobil, tgl_mulai, durasi FROM booking WHERE batch_id='$batch_id'" : "SELECT kode_booking, id_mobil, tgl_mulai, durasi FROM booking WHERE kode_booking='$kode'";
			$res_check = mysqli_query($koneksidb, $check_query);
			$bookings_to_insert = [];
			
			while ($b = mysqli_fetch_assoc($res_check)) {
				$c_code = $b['kode_booking'];
				$c_mobil = $b['id_mobil'];
				$c_mulai = $b['tgl_mulai'];
				$c_durasi = $b['durasi'];
				$c_selesai = date('Y-m-d', strtotime($c_mulai . ' +' . ($c_durasi - 1) . ' days'));
				
				// Check current status
				$status_check = mysqli_query($koneksidb, "SELECT status FROM booking WHERE kode_booking='$c_code'");
				$status_row = mysqli_fetch_assoc($status_check);
				$current_status = $status_row['status'] ?? '';
				
				if ($current_status == 'Menunggu Persetujuan') {
					// Check if dates are free directly in booking table
					$overlap = mysqli_query($koneksidb, "
						SELECT b.kode_booking, m.nama_mobil 
						FROM booking b 
						JOIN mobil m ON b.id_mobil = m.id_mobil 
						WHERE b.id_mobil = '$c_mobil' 
						AND b.tgl_mulai <= '$c_selesai' 
						AND b.tgl_selesai >= '$c_mulai' 
						AND b.status NOT IN ('Cancel', 'Batal', 'Ditolak', 'Selesai', 'Menunggu Persetujuan') 
						AND b.kode_booking != '$c_code' 
						LIMIT 1
					");
					if (mysqli_num_rows($overlap) > 0) {
						$ov_row = mysqli_fetch_assoc($overlap);
						$can_approve = false;
						$conflict_err = "Gagal menyetujui! Unit " . $ov_row['nama_mobil'] . " sudah di-ACC untuk pemesan lain di rentang tanggal tersebut.";
						break;
					}
				}
			}
			
			if (!$can_approve) {
				$_SESSION['flash_alert'] = $conflict_err;
				header("Location: sewaedit.php?id=$kode");
				exit;
			}
		}

		if ($batch_id) {
			$mySql = "UPDATE booking SET status = '$status' $file_kontrak_sql WHERE batch_id='$batch_id'";
			$myQry = mysqli_query($koneksidb, $mySql);

			// Sync mobil status for all units in this batch
			$cars_query = mysqli_query($koneksidb, "SELECT id_mobil FROM booking WHERE batch_id='$batch_id'");
			while ($car_row = mysqli_fetch_assoc($cars_query)) {
				$id_mobil = $car_row['id_mobil'];
				if ($status == 'Cancel' || $status == 'Batal' || $status == 'Selesai') {
					mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'available' WHERE id_mobil = '$id_mobil'");
				} elseif ($status == 'Sudah Dibayar') {
					mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'booked' WHERE id_mobil = '$id_mobil'");
				}
			}
		} else {
			$mySql	= "UPDATE booking SET status = '$status' $file_kontrak_sql WHERE kode_booking='$kode'";
			$myQry	= mysqli_query($koneksidb, $mySql);

			// Sync mobil status_kendaraan
			$sqlGetMobil = "SELECT id_mobil FROM booking WHERE kode_booking = '$kode'";
			$resGetMobil = mysqli_query($koneksidb, $sqlGetMobil);
			if ($rowMobil = mysqli_fetch_assoc($resGetMobil)) {
				$id_mobil = $rowMobil['id_mobil'];
				if ($status == 'Cancel' || $status == 'Batal' || $status == 'Selesai') {
					mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'available' WHERE id_mobil = '$id_mobil'");
				} elseif ($status == 'Sudah Dibayar') {
					mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'booked' WHERE id_mobil = '$id_mobil'");
				}
			}
		}
		
		// Dynamic redirection based on updated status
		if ($status == 'Menunggu Pembayaran') {
			$redir = 'sewa.php?tab=bayar';
		} elseif ($status == 'Sudah Dibayar') {
			$redir = 'sewa.php?tab=aktif';
		} elseif ($status == 'Menunggu Validasi Pembayaran') {
			$redir = 'sewa.php?tab=validasi';
		} elseif ($status == 'Menunggu Persetujuan') {
			$redir = 'sewa.php?tab=persetujuan';
		} elseif ($status == 'Menunggu Persetujuan Kontrak') {
			$redir = 'sewa.php?tab=persetujuan';
		} elseif ($status == 'Selesai') {
			$redir = 'sewa.php?tab=selesai';
		} elseif ($status == 'Cancel' || $status == 'Batal') {
			$redir = 'sewa.php?tab=batal';
		} else {
			$redir = 'sewa.php';
		}
		
		$_SESSION['flash_alert'] = "Status berhasil diupdate.";
header("Location: $redir");
exit;
	}
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1">
	<title>CV. Setia Hati Zikir | Admin — Edit Status Sewa</title>
	<link rel="stylesheet" href="css/font-awesome.min.css">
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="css/style.css">
	<style>
		.edit-page-header { margin-bottom:28px; }
		.edit-page-title { font-size:1.7rem; font-weight:700; color:#231815; margin:0; }
		.edit-page-title span { color:#8c430c; }
		.edit-page-sub { font-size:.9rem; color:#8c7f76; margin-top:4px; }
		.edit-grid { display:grid; grid-template-columns:1fr 1fr; gap:24px; }
		@media(max-width:767px){ .edit-grid { grid-template-columns:1fr; } }
		.edit-card { background:#fff; border-radius:14px; border:1px solid #e8e1da; overflow:hidden; margin-bottom:24px; }
		.edit-card-header { background:#fbf3eb; padding:16px 22px; border-bottom:1px solid #ebdcd0; display:flex; align-items:center; gap:10px; }
		.edit-card-header i { color:#8c430c; font-size:1.1rem; }
		.edit-card-header span { font-weight:700; color:#231815; font-size:1rem; }
		.edit-card-body { padding:22px; }
		.info-row { display:flex; gap:12px; margin-bottom:14px; align-items:flex-start; }
		.info-label { font-size:.78rem; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#8c7f76; min-width:110px; padding-top:3px; flex-shrink:0; }
		.info-value { font-weight:600; color:#231815; font-size:.92rem; }
		.info-value.mono { font-family:monospace; color:#8c430c; }
		.status-flow { display:flex; align-items:center; gap:6px; flex-wrap:wrap; margin-bottom:24px; }
		.sf-step { display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:20px; font-size:.76rem; font-weight:700; }
		.sf-step.done    { background:#d1fae5; color:#065f46; }
		.sf-step.current { background:#8c430c; color:#fff; }
		.sf-step.next    { background:#f3f4f6; color:#6b7280; border:1px dashed #d1d5db; }
		.sf-arrow { color:#d1d5db; font-size:.9rem; }
		.form-label-modern { font-weight:700; color:#5c4b43; font-size:.88rem; margin-bottom:6px; display:block; }
		.form-control-modern { width:100%; padding:11px 14px; border:1px solid #e8e1da; border-radius:8px; font-size:.92rem; color:#231815; background:#fff; transition:border-color .2s, box-shadow .2s; box-sizing:border-box; }
		.form-control-modern:focus { border-color:#8c430c; box-shadow:0 0 0 3px rgba(140,67,12,.1); outline:none; }
		select.form-control-modern { appearance:auto; }
		.file-upload-wrap { border:2px dashed #ebdcd0; border-radius:10px; padding:18px; background:#fdfbf9; }
		.file-upload-wrap input[type="file"] { width:100%; }
		.file-upload-hint { font-size:.77rem; color:#8c7f76; margin-top:6px; }
		.file-link { display:inline-flex; align-items:center; gap:7px; padding:8px 14px; border-radius:8px; font-size:.83rem; font-weight:600; text-decoration:none; transition:all .2s; }
		.file-link.contract { background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; }
		.file-link.contract:hover { background:#dbeafe; }
		.file-link.signed   { background:#f0fdf4; color:#065f46; border:1px solid #bbf7d0; }
		.file-link.signed:hover { background:#dcfce7; }
		.bukti-preview { border-radius:10px; border:2px solid #e8e1da; overflow:hidden; display:inline-block; margin-top:8px; }
		.bukti-preview img { display:block; width:200px; height:200px; object-fit:cover; }
		.bukti-preview:hover { border-color:#8c430c; }
		.btn-submit-row { display:flex; gap:12px; align-items:center; margin-top:24px; flex-wrap:wrap; }
		.btn-save { display:inline-flex; align-items:center; gap:8px; padding:11px 28px; background:#8c430c; color:#fff; border:none; border-radius:10px; font-weight:700; font-size:1rem; cursor:pointer; transition:all .2s; }
		.btn-save:hover { background:#703408; transform:translateY(-2px); box-shadow:0 6px 18px rgba(140,67,12,.25); }
		.btn-back-link { display:inline-flex; align-items:center; gap:6px; padding:11px 20px; background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; border-radius:10px; font-weight:600; font-size:.93rem; text-decoration:none; transition:all .2s; }
		.btn-back-link:hover { background:#e2e8f0; color:#1e293b; }
		.cost-row { display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid #f0e9e2; }
		.cost-row:last-child { border-bottom:none; }
		.cost-label { color:#5c4b43; font-size:.88rem; }
		.cost-value { font-weight:600; color:#231815; font-size:.9rem; }
		.cost-total-value { color:#8c430c; font-weight:800; font-size:1.1rem; }
	</style>
</head>
<body>
<?php include('includes/header.php');?>
<div class="ts-main-content">
<?php include('includes/leftbar.php');?>
<div class="content-wrapper">
<div class="container-fluid">
<?php
$id = isset($_GET['id']) ? $_GET['id'] : (isset($_POST['id']) ? $_POST['id'] : '');

// 1. Dapatkan batch_id dari kode_booking ini
$q_batch = mysqli_query($koneksidb, "SELECT batch_id FROM booking WHERE kode_booking='$id'");
$r_batch = mysqli_fetch_assoc($q_batch);
$batch_id = ($r_batch && !empty($r_batch['batch_id'])) ? $r_batch['batch_id'] : null;

// 2. Query Utama untuk data Header (Penyewa, Status, Durasi, Tgl Mulai/Selesai)
if ($batch_id) {
	$sqlsewa = "SELECT b.batch_id, 
					MAX(b.kode_booking) as kode_booking,
					MAX(b.tgl_booking) as tgl_booking,
					MAX(b.tgl_mulai) as tgl_mulai,
					MAX(b.tgl_selesai) as tgl_selesai,
					MAX(b.durasi) as durasi,
					MAX(b.status) as status,
					MAX(b.pickup) as pickup,
					MAX(b.file_kontrak) as file_kontrak,
					MAX(b.file_kontrak_signed) as file_kontrak_signed,
					MAX(b.bukti_bayar) as bukti_bayar,
					MAX(users.nama_user) as nama_user,
					MAX(users.telp) as telp,
					MAX(users.alamat) as alamat,
					MAX(users.email) as email,
					MAX(cp.nama_perusahaan) as nama_perusahaan,
					SUM(IFNULL(b.driver, 0)) as total_driver,
					SUM(IFNULL(b.mob_demob, 0)) as total_mob_demob,
					SUM((b.durasi / 30) * mobil.harga) as total_biayamobil
				FROM booking b
				INNER JOIN mobil ON b.id_mobil=mobil.id_mobil
				INNER JOIN users ON users.email=b.email
				LEFT JOIN corporate_profiles cp ON b.id_corporate=cp.id_corporate
				WHERE b.batch_id ='$batch_id'";
} else {
	$sqlsewa = "SELECT b.*, mobil.harga, users.nama_user, users.telp, users.alamat, cp.nama_perusahaan,
					b.driver as total_driver,
					b.mob_demob as total_mob_demob,
					((b.durasi / 30) * mobil.harga) as total_biayamobil
				FROM booking b
				INNER JOIN mobil ON b.id_mobil=mobil.id_mobil
				INNER JOIN users ON users.email=b.email
				LEFT JOIN corporate_profiles cp ON b.id_corporate=cp.id_corporate
				WHERE b.kode_booking ='$id'";
}
$querysewa = mysqli_query($koneksidb, $sqlsewa);
$result = mysqli_fetch_array($querysewa);

$biayamobil = $result['total_biayamobil'];
$total = $result['total_driver'] + $biayamobil + $result['total_mob_demob'];
$stt = $result['status'];

// Status flow steps
$steps = ['Menunggu Persetujuan', 'Menunggu Pembayaran', 'Sudah Dibayar', 'Selesai'];
$step_idx_map = array_flip($steps);
$current_idx = isset($step_idx_map[$stt]) ? $step_idx_map[$stt] : -1;
?>

	<!-- Page Header -->
	<div class="edit-page-header">
		<div class="edit-page-title">Edit Status — <span><?php echo !empty($result['batch_id']) ? htmlentities($result['batch_id']) : htmlentities($result['kode_booking']); ?></span></div>
		<div class="edit-page-sub">Perbarui status booking dan kelola dokumen kontrak / bukti pembayaran</div>
	</div>

	<!-- Status Flow Indicator -->
	<div class="status-flow">
		<?php foreach($steps as $i => $step): 
			if ($i > 0) echo '<span class="sf-arrow"><i class="fa fa-angle-right"></i></span>';
			$cls = 'next';
			if ($i < $current_idx) $cls = 'done';
			elseif ($i == $current_idx) $cls = 'current';
		?>
		<span class="sf-step <?php echo $cls; ?>">
			<?php if($cls=='done'): ?><i class="fa fa-check"></i><?php elseif($cls=='current'): ?><i class="fa fa-circle"></i><?php endif; ?>
			<?php echo $step; ?>
		</span>
		<?php endforeach; ?>
		<?php if ($stt == 'Cancel' || $stt == 'Batal'): ?>
		<span class="sf-step" style="background:#fee2e2;color:#991b1b;"><i class="fa fa-ban"></i> Dibatalkan</span>
		<?php elseif ($stt == 'Menunggu Persetujuan Kontrak'): ?>
		<span class="sf-step current"><i class="fa fa-file-text-o"></i> Tinjau Kontrak</span>
		<?php endif; ?>
	</div>

	<!-- Two Column Grid -->
	<div class="edit-grid">

		<!-- LEFT: Action Form -->
		<div>
			<div class="edit-card">
				<div class="edit-card-header">
					<i class="fa fa-user-circle-o"></i>
					<span>Info Penyewa &amp; Ubah Status</span>
				</div>
				<div class="edit-card-body">
					<form method="post" enctype="multipart/form-data">
						<input type="hidden" name="id" value="<?php echo htmlentities($id); ?>">

						<div class="info-row">
							<span class="info-label">Kode Sewa</span>
							<span class="info-value mono"><?php echo !empty($result['batch_id']) ? htmlentities($result['batch_id']) : htmlentities($result['kode_booking']); ?></span>
						</div>
						<div class="info-row">
							<span class="info-label">Penyewa</span>
							<span class="info-value">
								<?php if(!empty($result['nama_perusahaan'])): ?>
								<?php echo htmlentities($result['nama_perusahaan']); ?> <span style="color:#8c7f76; font-size:.82rem;"> (PIC: <?php echo htmlentities($result['nama_user']); ?>)</span>
								<?php else: ?>
								<?php echo htmlentities($result['nama_user']); ?>
								<?php endif; ?>
							</span>
						</div>
						<div class="info-row">
							<span class="info-label">Telepon</span>
							<span class="info-value"><?php echo htmlentities($result['telp']); ?></span>
						</div>
						<div class="info-row">
							<span class="info-label">Alamat</span>
							<span class="info-value" style="font-weight:400; font-size:.85rem;"><?php echo htmlentities($result['alamat']); ?></span>
						</div>

						<div style="border-top:1px solid #f0e9e2; margin:18px 0; padding-top:18px;">
							<label class="form-label-modern">Ubah Status <span style="color:red;">*</span></label>
							<select name="status" id="status" class="form-control-modern" required>
								<option value="<?php echo $stt; ?>" selected><?php echo strtoupper($stt); ?> (SEKARANG)</option>
								<?php
								if ($stt == 'Menunggu Persetujuan') {
									echo "<option value='Menunggu Persetujuan Kontrak'>✅ Setujui — Kirim Kontrak ke Penyewa</option>";
									echo "<option value='Cancel'>❌ Tolak / Batalkan</option>";
								} elseif ($stt == 'Menunggu Persetujuan Kontrak') {
									echo "<option value='Menunggu Pembayaran'>✅ Kontrak Disetujui — Lanjut Pembayaran</option>";
									echo "<option value='Cancel'>❌ Batal (Cancel)</option>";
								} elseif ($stt == 'Menunggu Pembayaran') {
									echo "<option value='Cancel'>❌ Batal (Cancel)</option>";
								} elseif ($stt == 'Menunggu Validasi Pembayaran' || $stt == 'Menunggu Konfirmasi') {
									echo "<option value='Menunggu Pembayaran'>⏪ Tolak Bukti / Validasi Ulang</option>";
									echo "<option value='Cancel'>❌ Batal (Cancel)</option>";
								} elseif ($stt == 'Dibayar Sebagian') {
								    echo "<option value='Sudah Dibayar'>✅ Sinkronkan Lunas (Sudah Dibayar)</option>";
								    echo "<option value='Cancel'>❌ Batal (Cancel)</option>";
								} elseif ($stt == 'Sudah Dibayar' || $stt == 'Aktif') {
									echo "<option value='Selesai'>✅ Sewa Selesai — Kembalikan Unit</option>";
									echo "<option value='Cancel'>❌ Batal (Cancel)</option>";
								} elseif ($stt == 'Selesai') {
									echo "<option value='Sudah Dibayar'>⏪ Kembali ke Aktif</option>";
								} elseif ($stt == 'Cancel' || $stt == 'Batal') {
									echo "<option value='Menunggu Persetujuan'>⏪ Buka Kembali Sewa</option>";
								}
								?>
							</select>
						</div>

						<?php if (!empty($result['file_kontrak'])): ?>
						<div style="margin-top:16px;">
							<label class="form-label-modern">Kontrak Awal (SPA)</label>
							<div style="display:flex; gap:10px; align-items:center;">
								<a href="../image/bukti/<?php echo $result['file_kontrak']; ?>" target="_blank" class="file-link contract" style="flex:1;">
									<i class="fa fa-file-text-o"></i> Unduh Kontrak Awal
								</a>
								<a href="sewaedit.php?action=reset_kontrak&id=<?php echo $result['kode_booking']; ?>" onclick="return confirm('Anda yakin ingin menghapus Kontrak Awal ini? Fitur ini digunakan jika terjadi salah unggah dokumen.');" class="btn btn-danger btn-sm" style="padding: 10px 14px; border-radius: 8px;">
									<i class="fa fa-trash"></i> Hapus
								</a>
							</div>
						</div>
						<?php endif; ?>

						<div style="margin-top:16px;">
							<label class="form-label-modern">Unggah Kontrak Awal (B2B) <span style="color:red;">*</span></label>
							<input type="file" id="file_kontrak_input" name="file_kontrak" class="form-control" accept=".doc,.docx,.pdf" style="padding:4px; font-size:.85rem; border-radius:8px;" <?php echo empty($result['file_kontrak']) ? 'required' : ''; ?>>
							<small style="color: #8c7f76;">Wajib unggah file .doc/.pdf kontrak. Jika tidak diunggah, perubahan status tidak bisa disimpan!</small>
						</div>
						
						<script>
						document.addEventListener('DOMContentLoaded', function() {
						    const statusSelect = document.getElementById('status');
						    const fileInput = document.getElementById('file_kontrak_input');
						    const isAlreadyUploaded = <?php echo empty($result['file_kontrak']) ? 'false' : 'true'; ?>;
						    
						    function checkRequired() {
						        if (!isAlreadyUploaded) {
						            if (statusSelect.value !== 'Cancel' && statusSelect.value !== 'Batal' && statusSelect.value !== 'Menunggu Persetujuan') {
						                fileInput.setAttribute('required', 'required');
						            } else {
						                fileInput.removeAttribute('required');
						            }
						        }
						    }
						    
						    statusSelect.addEventListener('change', checkRequired);
						    checkRequired();
						});
						</script>

						<?php if (!empty($result['file_kontrak_signed'])): ?>
						<div style="margin-top:16px;">
							<label class="form-label-modern">Kontrak Bermaterai (Signed)</label>
							<a href="../image/bukti/<?php echo $result['file_kontrak_signed']; ?>" target="_blank" class="file-link signed">
								<i class="fa fa-file-pdf-o"></i> Unduh Kontrak Bermaterai
							</a>
						</div>
						<?php endif; ?>

						<?php 
						$kb = $result['kode_booking'];
						$stmt_all_pays = $koneksidb->prepare("
							SELECT * FROM payment_tracking 
							WHERE kode_booking = ? OR kode_booking IN (SELECT kode_booking FROM booking WHERE batch_id = (SELECT batch_id FROM booking WHERE kode_booking = ? LIMIT 1) AND batch_id IS NOT NULL)
							ORDER BY id_payment ASC
						");
						$stmt_all_pays->bind_param("ss", $kb, $kb);
						$stmt_all_pays->execute();
						$res_all_pays = $stmt_all_pays->get_result();

						if ($res_all_pays->num_rows > 0):
						?>
						<div style="margin-top:16px;">
							<label class="form-label-modern">Riwayat Pembayaran</label>
							<?php while ($pay_info = $res_all_pays->fetch_assoc()): ?>
							<div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; margin-bottom: 10px;">
								<div style="display:flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
									<div style="font-size: 0.85rem; font-weight: bold; color: #111827;"><?php echo IndonesiaTgl($pay_info['tgl_pembayaran']); ?></div>
									<?php 
									$badge_col = $pay_info['status_verifikasi'] == 'verified' ? '#10b981' : ($pay_info['status_verifikasi'] == 'rejected' ? '#ef4444' : '#f59e0b');
									?>
									<span style="font-size: 0.7rem; padding: 2px 6px; border-radius: 4px; background: <?php echo $badge_col; ?>; color: white; text-transform: uppercase;">
										<?php echo $pay_info['status_verifikasi']; ?>
									</span>
								</div>
								<div style="font-size: 0.85rem; color: #4b5563; margin-bottom: 4px;"><strong>Jumlah:</strong> <?php echo format_rupiah($pay_info['jumlah']); ?></div>
								<div style="font-size: 0.85rem; color: #4b5563; margin-bottom: 4px;"><strong>Pengirim:</strong> <?php echo htmlentities($pay_info['notes']); ?></div>
								<?php if (!empty($pay_info['bukti_file'])): ?>
								<div style="margin-top: 8px;">
									<a href="../image/bukti/<?php echo htmlentities($pay_info['bukti_file']); ?>" target="_blank" style="font-size: 0.8rem; color: #3b82f6; text-decoration: none;"><i class="fa fa-external-link"></i> Lihat Bukti Transfer</a>
								</div>
								<?php endif; ?>
								<?php if ($pay_info['status_verifikasi'] == 'pending'): ?>
								<div style="margin-top: 10px; display: flex; gap: 8px;">
								    <a href="sewaedit.php?action=verify_payment&id_payment=<?php echo $pay_info['id_payment']; ?>&id=<?php echo urlencode($result['kode_booking']); ?>" class="btn btn-success btn-sm" onclick="return confirm('Anda yakin ingin MENERIMA validasi pembayaran ini? Status akan otomatis disesuaikan berdasarkan total yang dibayar.');" style="padding: 4px 10px; border-radius: 4px; font-size: 11px;">
								        <i class="fa fa-check"></i> Terima Pembayaran
								    </a>
								    <a href="sewaedit.php?action=reject_payment&id_payment=<?php echo $pay_info['id_payment']; ?>&id=<?php echo urlencode($result['kode_booking']); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Anda yakin ingin MENOLAK pembayaran ini?');" style="padding: 4px 10px; border-radius: 4px; font-size: 11px;">
								        <i class="fa fa-times"></i> Tolak
								    </a>
								</div>
								<?php endif; ?>
							</div>
							<?php endwhile; ?>
						</div>
						<?php else: ?>
							<?php if (!empty($result['bukti_bayar'])): ?>
							<div style="margin-top:16px;">
								<label class="form-label-modern">Bukti Pembayaran (Lama)</label>
								<a href="../image/bukti/<?php echo $result['bukti_bayar']; ?>" target="_blank" class="bukti-preview">
									<img src="../image/bukti/<?php echo htmlentities($result['bukti_bayar']); ?>" alt="Bukti Bayar">
								</a>
							</div>
							<?php endif; ?>
						<?php endif; ?>
						<?php $stmt_all_pays->close(); ?>

						<div class="btn-submit-row">
							<button type="submit" name="submit" class="btn-save">
								<i class="fa fa-save"></i> Simpan Perubahan
							</button>
							<a href="sewa.php" class="btn-back-link">
								<i class="fa fa-arrow-left"></i> Kembali
							</a>
						</div>
					</form>
				</div>
			</div>
		</div>

		<!-- RIGHT: Booking Detail -->
		<div>
			<div class="edit-card">
				<div class="edit-card-header">
					<i class="fa fa-car"></i>
					<span>Detail Sewa</span>
				</div>
				<div class="edit-card-body">
					<div class="info-row" style="flex-direction:column; gap:8px;">
						<span class="info-label">Daftar Kendaraan</span>
						<div style="background:#fdfbf9; border:1px solid #ebdcd0; border-radius:8px; padding:12px; width:100%;">
							<?php
							if ($batch_id) {
								$q_cars = mysqli_query($koneksidb, "SELECT m.nama_mobil, mk.nama_merek, m.tahun, m.nopol, COUNT(b.id_mobil) as qty, MAX(b.driver) as is_driver, MAX(b.mob_demob) as is_mob_demob FROM booking b JOIN mobil m ON b.id_mobil = m.id_mobil JOIN merek mk ON m.id_merek = mk.id_merek WHERE b.batch_id = '$batch_id' GROUP BY m.id_mobil");
								while($c = mysqli_fetch_assoc($q_cars)) {
									$badges = [];
									if ($c['is_driver'] > 0) $badges[] = "<span style='display:inline-block; margin-top:4px; margin-right:6px; padding:2px 6px; background:#fef3c7; color:#d97706; border-radius:4px; font-size:.7rem; font-weight:700;'>+ Driver Pendamping</span>";
									if ($c['is_mob_demob'] > 0) $badges[] = "<span style='display:inline-block; margin-top:4px; padding:2px 6px; background:#fef3c7; color:#d97706; border-radius:4px; font-size:.7rem; font-weight:700;'>+ Mob Demob</span>";
									$badge_html = !empty($badges) ? "<div>" . implode("", $badges) . "</div>" : "";

									echo '<div style="margin-bottom:8px; padding-bottom:8px; border-bottom:1px solid #f0e9e2;">';
									echo '<div style="font-weight:700; color:#231815;">'.htmlentities($c['nama_mobil']).' ('.$c['qty'].' Unit)</div>';
									echo '<div style="font-size:.78rem; color:#8c7f76;">'.htmlentities($c['nama_merek']).' • Tahun: '.htmlentities($c['tahun']).' • Nopol: '.htmlentities($c['nopol']).'</div>';
									echo $badge_html;
									echo '</div>';
								}
							} else {
								echo '<div style="margin-bottom:8px; padding-bottom:8px; border-bottom:1px solid #f0e9e2;">';
								echo '<div style="font-weight:700; color:#231815;">'.htmlentities($result['nama_mobil']).'</div>';
								echo '<div style="font-size:.78rem; color:#8c7f76;">'.htmlentities($result['nama_merek']).' • Tahun: '.htmlentities($result['tahun']).' • Nopol: '.htmlentities($result['nopol']).'</div>';
								echo '</div>';
							}
							?>
						</div>
					</div>
					<div class="info-row">
						<span class="info-label">Tgl. Mulai</span>
						<span class="info-value"><?php echo IndonesiaTgl($result['tgl_mulai']); ?></span>
					</div>
					<div class="info-row">
						<span class="info-label">Tgl. Selesai</span>
						<span class="info-value"><?php echo IndonesiaTgl($result['tgl_selesai']); ?></span>
					</div>
					<div class="info-row">
						<span class="info-label">Durasi</span>
						<span class="info-value"><?php echo $result['durasi']; ?> hari</span>
					</div>
					<div class="info-row">
						<span class="info-label">Metode Pickup</span>
						<span class="info-value"><?php echo htmlentities($result['pickup']); ?></span>
					</div>
					<div style="border-top:1px solid #f0e9e2; margin-top:18px; padding-top:18px;">
						<div class="cost-row">
							<span class="cost-label">Biaya Sewa Kendaraan</span>
							<span class="cost-value"><?php echo format_rupiah($biayamobil); ?></span>
						</div>
						<div class="cost-row">
							<span class="cost-label">Biaya Driver</span>
							<span class="cost-value"><?php echo format_rupiah($result['total_driver']); ?></span>
						</div>
						<div class="cost-row">
							<span class="cost-label">Biaya Mob/Demob</span>
							<span class="cost-value"><?php echo format_rupiah($result['total_mob_demob']); ?></span>
						</div>
						<div class="cost-row">
							<span class="cost-label" style="font-weight:700;">TOTAL</span>
							<span class="cost-total-value"><?php echo format_rupiah($total); ?></span>
						</div>
					</div>
					<div style="margin-top:18px; padding-top:18px; border-top:1px solid #f0e9e2;">
						<a href="../detail_cetak.php?kode=<?php echo urlencode($result['kode_booking']); ?>" target="_blank" style="display:inline-flex; align-items:center; gap:7px; padding:9px 18px; background:#8c430c; color:#fff; border-radius:8px; font-weight:600; font-size:.88rem; text-decoration:none;">
							<i class="fa fa-print"></i> Cetak Invoice
						</a>
					</div>
				</div>
			</div>
		</div>
	</div>

</div>
</div>
</div>

<script src="js/jquery.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/main.js"></script>
</body>
</html>
<?php } ?>