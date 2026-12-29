<?php
session_start();
error_reporting(0);
include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');
if(strlen($_SESSION['alogin'])==0){
 header('location:index.php');
}else{
	$message = '';
	if(isset($_POST['update'])){
		$status = mysqli_real_escape_string($koneksidb, trim($_POST['status']));
		$admin_note = mysqli_real_escape_string($koneksidb, trim($_POST['admin_note']));
		$update = mysqli_query($koneksidb, "UPDATE quote_requests SET status='$status', admin_note='$admin_note' WHERE id='".intval($_GET['id'])."'");
		if($update){
			$message = 'Status dan catatan berhasil diperbarui.';
		} else {
			$message = 'Gagal memperbarui data. Silakan coba lagi.';
		}
	}
	$id = intval($_GET['id']);
	$sql = "SELECT * FROM quote_requests WHERE id='$id'";
	$query = mysqli_query($koneksidb,$sql);
	$result = mysqli_fetch_array($query);
    $id = intval($_GET['id']);
    $sql = "SELECT * FROM quote_requests WHERE id='$id'";
    $query = mysqli_query($koneksidb,$sql);
    $result = mysqli_fetch_array($query);
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1">
	<title>Detail Permintaan Penawaran</title>
	<link rel="stylesheet" href="css/font-awesome.min.css">
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="css/style.css">
	<link rel="stylesheet" href="css/responsive.css">
</head>
<body>
	<?php include('includes/header.php');?>
	<div class="ts-main-content">
		<?php include('includes/leftbar.php');?>
		<div class="content-wrapper">
			<div class="container-fluid">
				<div class="row">
					<div class="col-md-10 col-md-offset-1">
						<h2 class="page-title">Detail Permintaan Penawaran</h2>
						<div class="panel panel-default">
							<div class="panel-heading"><?php echo htmlentities($result['kode_quote']);?></div>
							<div class="panel-body">
								<?php if($message){ ?>
								<div class="alert alert-success"><?php echo $message;?></div>
								<?php } ?>
								<table class="table table-bordered">
									<tr><th>Perusahaan</th><td><?php echo htmlentities($result['company_name']);?></td></tr>
									<tr><th>PIC</th><td><?php echo htmlentities($result['pic_name']);?></td></tr>
									<tr><th>Email</th><td><?php echo htmlentities($result['email']);?></td></tr>
									<tr><th>Telepon</th><td><?php echo htmlentities($result['phone']);?></td></tr>
									<tr><th>Lokasi Proyek</th><td><?php echo htmlentities($result['project_location']);?></td></tr>
									<tr><th>Jenis Armada</th><td><?php echo htmlentities($result['vehicle_type']);?></td></tr>
									<tr><th>Tanggal Mulai</th><td><?php echo htmlentities($result['start_date']);?></td></tr>
									<tr><th>Tanggal Selesai</th><td><?php echo htmlentities($result['end_date']);?></td></tr>
									<tr><th>Catatan</th><td><?php echo nl2br(htmlentities($result['notes']));?></td></tr>
									<tr><th>Status</th><td><?php echo htmlentities($result['status']);?></td></tr>
									<tr><th>Dibuat</th><td><?php echo htmlentities($result['created_at']);?></td></tr>
									<tr>
										<th>Dokumen Lampiran</th>
										<td>
											<?php if(!empty($result['document_file'])) { ?>
												<a href="uploads/documents/<?php echo htmlentities($result['document_file']); ?>" class="btn btn-xs btn-primary" target="_blank" style="padding: 5px 10px; font-weight: 700; font-size: 11px;">
													<i class="fa fa-download"></i> &nbsp;LIHAT/UNDUH DOKUMEN RESMI KLIEN
												</a>
											<?php } else { ?>
												<span class="text-muted" style="font-style: italic;">Tidak ada dokumen dilampirkan</span>
											<?php } ?>
										</td>
									</tr>
								</table>
								<form method="post" action="quote_requests_view?id=<?php echo $result['id']; ?>">
									<div class="form-group">
										<label>Status</label>
										<select name="status" class="form-control">
											<option value="Baru" <?php echo ($result['status']=='Baru' ? 'selected' : '');?>>Baru</option>
											<option value="Diproses" <?php echo ($result['status']=='Diproses' ? 'selected' : '');?>>Diproses</option>
											<option value="Selesai" <?php echo ($result['status']=='Selesai' ? 'selected' : '');?>>Selesai</option>
											<option value="Ditolak" <?php echo ($result['status']=='Ditolak' ? 'selected' : '');?>>Ditolak</option>
										</select>
									</div>
									<div class="form-group">
										<label>Catatan Admin</label>
										<textarea name="admin_note" class="form-control" rows="4"><?php echo htmlentities($result['admin_note']);?></textarea>
									</div>
									<div class="text-right">
										<button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
									</div>
								</form>
								<div class="text-right"><a href="quote_requests.php" class="btn btn-default">Kembali</a></div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</body>
</html>
<?php } ?>