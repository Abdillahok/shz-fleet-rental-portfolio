<?php
session_start();
error_reporting(0);
include('includes/config.php');

if(strlen($_SESSION['alogin'])==0) {	
	header('location:index.php');
	exit;
}

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'semua';

if(isset($_GET['id'])) {
	$id = mysqli_real_escape_string($koneksidb, $_GET['id']);
	
	// 1. Fetch batch_id for this booking
	$q_batch = mysqli_query($koneksidb, "SELECT batch_id FROM booking WHERE kode_booking='$id'");
	$r_batch = mysqli_fetch_assoc($q_batch);
	$batch_id = ($r_batch && !empty($r_batch['batch_id'])) ? $r_batch['batch_id'] : null;

	// Build filter queries for child items
	if ($batch_id) {
		$booking_filter = "batch_id = '$batch_id'";
		$sub_booking_query = "SELECT kode_booking FROM booking WHERE batch_id = '$batch_id'";
	} else {
		$booking_filter = "kode_booking = '$id'";
		$sub_booking_query = "SELECT '$id' as kode_booking";
	}

	// 2. Collect and delete all uploaded documents/proof files from disk
	$q_files = mysqli_query($koneksidb, "SELECT file_kontrak, file_kontrak_signed, bukti_bayar FROM booking WHERE $booking_filter");
	while ($row_files = mysqli_fetch_assoc($q_files)) {
		if (!empty($row_files['file_kontrak'])) {
			@unlink("../image/bukti/" . $row_files['file_kontrak']);
		}
		if (!empty($row_files['file_kontrak_signed'])) {
			@unlink("../image/bukti/" . $row_files['file_kontrak_signed']);
		}
		if (!empty($row_files['bukti_bayar'])) {
			@unlink("../image/bukti/" . $row_files['bukti_bayar']);
		}
	}

	$q_pay_files = mysqli_query($koneksidb, "SELECT bukti_file FROM payment_tracking WHERE kode_booking = '$id' OR kode_booking IN ($sub_booking_query)");
	while ($row_pay = mysqli_fetch_assoc($q_pay_files)) {
		if (!empty($row_pay['bukti_file'])) {
			@unlink("../image/bukti/" . $row_pay['bukti_file']);
		}
	}

	// 3. Revert vehicle operational status back to 'available'
	mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'available' WHERE id_mobil IN (SELECT id_mobil FROM booking WHERE $booking_filter)");

	// 4. Delete children records from relation tables
	mysqli_query($koneksidb, "DELETE FROM payment_tracking WHERE kode_booking = '$id' OR kode_booking IN ($sub_booking_query)");
	mysqli_query($koneksidb, "DELETE FROM invoices WHERE id_booking = '$id' OR id_booking IN ($sub_booking_query)");

	// 5. Delete parent bookings records
	$delete_query = mysqli_query($koneksidb, "DELETE FROM booking WHERE $booking_filter");

	if($delete_query) {
		$_SESSION['flash_alert'] = "Data sewa berhasil dihapus beserta seluruh dokumen terkait.";
	} else {
		$_SESSION['flash_alert'] = "Gagal menghapus data sewa: " . mysqli_error($koneksidb);
	}
	
	header("Location: sewa.php?tab=$tab");
	exit;
} else {
	$_SESSION['flash_alert'] = "Parameter tidak valid.";
	header("Location: sewa.php?tab=$tab");
	exit;
}
?>
