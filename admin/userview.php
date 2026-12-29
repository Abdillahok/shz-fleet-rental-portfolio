<!-- Printing -->
	<link rel="stylesheet" href="css/printing.css">
		
<?php
session_start();
error_reporting(0);
include('includes/config.php');
if($_GET) {
	$Kode = $_GET['code'];
	$mySql ="SELECT users.*, cp.nama_perusahaan, cp.email_perusahaan, cp.no_telepon as telp_perusahaan, cp.alamat as alamat_perusahaan, cp.npwp, cp.siup, cp.pic_name, cp.pic_email, cp.pic_telp
			 FROM users 
			 LEFT JOIN corporate_profiles cp ON users.id_corporate = cp.id_corporate 
			 WHERE users.email ='$Kode'";
	$myQry = mysqli_query($koneksidb, $mySql);
	$result = mysqli_fetch_array($myQry);
}
else {
	echo "Nomor Transaksi Tidak Terbaca";
	exit;
}
?>
<html>
<head>
</head>
<body>
<div id="section-to-print">
<div id="only-on-print">
	<h2>Detail Member</h2>
</div>
<div class="modal-header">
	<button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">×</span></button>
	<h4 class="modal-title" id="myModalLabel">Detail Member</h4>
</div>
<div><br/></div>
<form id="theform" data-parsley-validate class="form-horizontal form-label-left" action="<?php $_SERVER['PHP_SELF']; ?>" method="post" enctype="multipart/form-data">
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12" for="nama">Nama</label>
			<div class="col-md-6 col-sm-6 col-xs-12">
				<input type="text" id="nis" required="required" class="form-control col-md-7 col-xs-12" name="nama" data-parsley-error-message="Field ini harus diisi" value="<?php echo $result['nama_user'];?>" readonly>
			</div>
	</div>
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12" for="nama">Email</label>
			<div class="col-md-6 col-sm-6 col-xs-12">
				<input type="text" id="nis" required="required" class="form-control col-md-7 col-xs-12" name="nama" data-parsley-error-message="Field ini harus diisi" value="<?php echo $result['email'];?>" readonly>
			</div>
	</div>	
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12" for="nama">Telepon</label>
			<div class="col-md-6 col-sm-6 col-xs-12">
				<input type="text" id="nis" required="required" class="form-control col-md-7 col-xs-12" name="nama" data-parsley-error-message="Field ini harus diisi" value="<?php echo $result['telp'];?>" readonly>
			</div>
	</div>
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12" for="nama">Alamat</label>
			<div class="col-md-6 col-sm-6 col-xs-12">
				<textarea required="required" class="form-control col-md-7 col-xs-12" cols="5" name="alamat" data-parsley-error-message="Field ini harus diisi" readonly><?php echo $result['alamat'];?></textarea>
			</div>
	</div>
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12" for="nama">Tanggal Daftar</label>
			<div class="col-md-6 col-sm-6 col-xs-12">
				<input type="text" id="nis" required="required" class="form-control col-md-7 col-xs-12" name="nama" data-parsley-error-message="Field ini harus diisi" value="<?php echo $result['RegDate'];?>" readonly>
			</div>
	</div>
	<?php if ($result['user_type'] != 'corporate') { ?>
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12" for="nama">KTP</label>
			<div class="col-md-6 col-sm-6 col-xs-12">
				<?php if(!empty($result['ktp'])) { ?>
				<a href="../image/id/<?php echo htmlentities($result['ktp']);?>" target="_blank" title="Klik untuk memperbesar">
					<img src="../image/id/<?php echo htmlentities($result['ktp']);?>" width="200" height="150" style="border: 1px solid #ddd; border-radius: 4px; object-fit: cover;">
				</a>
				<?php } else { echo "<span style='color:red;'>Belum diunggah</span>"; } ?>
			</div>
	</div>
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12" for="nama">SIM</label>
			<div class="col-md-6 col-sm-6 col-xs-12">
				<?php if(!empty($result['kk'])) { ?>
				<a href="../image/id/<?php echo htmlentities($result['kk']);?>" target="_blank" title="Klik untuk memperbesar">
					<img src="../image/id/<?php echo htmlentities($result['kk']);?>" width="200" height="150" style="border: 1px solid #ddd; border-radius: 4px; object-fit: cover;">
				</a>
				<?php } else { echo "<span style='color:red;'>Belum diunggah</span>"; } ?>
			</div>
	</div>
	<?php } ?>
	<?php if ($result['user_type'] == 'corporate') { ?>
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12" style="font-weight: bold; color: #8c430c;">PROFIL PERUSAHAAN (B2B)</label>
		<div class="col-md-6 col-sm-6 col-xs-12">
			<hr style="border-color: #ebdcd0; margin-top: 10px; margin-bottom: 10px;">
		</div>
	</div>
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12">Nama Perusahaan</label>
		<div class="col-md-6 col-sm-6 col-xs-12">
			<input type="text" class="form-control" value="<?php echo $result['nama_perusahaan'];?>" readonly>
		</div>
	</div>
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12">Email Kantor</label>
		<div class="col-md-6 col-sm-6 col-xs-12">
			<input type="text" class="form-control" value="<?php echo $result['email_perusahaan'];?>" readonly>
		</div>
	</div>
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12">Telp Kantor</label>
		<div class="col-md-6 col-sm-6 col-xs-12">
			<input type="text" class="form-control" value="<?php echo $result['telp_perusahaan'];?>" readonly>
		</div>
	</div>
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12">Alamat Kantor</label>
		<div class="col-md-6 col-sm-6 col-xs-12">
			<textarea class="form-control" cols="5" readonly><?php echo $result['alamat_perusahaan'];?></textarea>
		</div>
	</div>
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12">NPWP</label>
		<div class="col-md-6 col-sm-6 col-xs-12">
			<?php if(!empty($result['npwp'])) { ?>
				<a href="../image/id/<?php echo htmlentities($result['npwp']);?>" target="_blank" class="btn btn-sm btn-info" style="margin-top: 5px;"><i class="fa fa-file-pdf-o"></i> Lihat Dokumen NPWP</a>
			<?php } else { echo "<span style='color:red;'>Belum diunggah</span>"; } ?>
		</div>
	</div>
	<div class="form-group">
		<label class="control-label col-md-3 col-sm-3 col-xs-12">SIUP</label>
		<div class="col-md-6 col-sm-6 col-xs-12">
			<?php if(!empty($result['siup'])) { ?>
				<a href="../image/id/<?php echo htmlentities($result['siup']);?>" target="_blank" class="btn btn-sm btn-info" style="margin-top: 5px;"><i class="fa fa-file-pdf-o"></i> Lihat Dokumen SIUP</a>
			<?php } else { echo "<span style='color:red;'>Belum diunggah</span>"; } ?>
		</div>
	</div>
	<?php } ?>
	</form>
	<div class="modal-footer">
	<button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
	</div>

</div>

</body>
</html>