<?php
session_start();
error_reporting(0);
include('includes/config.php');
if(strlen($_SESSION['alogin'])==0)
{	
    header('location:index.php');
}
else{ 

if(isset($_POST['submit']))
{
    $id=intval($_GET['id']);
    $status=$_POST['status'];
    
    $sql="UPDATE contactus SET status='$status' WHERE id_cu='$id'";
    $query = mysqli_query($koneksidb,$sql);
    if($query)
    {
        $msg="Status pesan berhasil diperbarui.";
        $_SESSION['flash_alert'] = 'Status pesan berhasil disimpan!';
    }
    else 
    {
        $error="Terjadi kesalahan. Silakan coba lagi.";
    }
}

if(isset($_POST['delete']))
{
    $id=intval($_GET['id']);
    $sql="DELETE FROM contactus WHERE id_cu='$id'";
    $query = mysqli_query($koneksidb,$sql);
    if($query)
    {
        echo "<script>alert('Pesan berhasil dihapus.'); document.location = 'manage-conactusquery.php';</script>";
    }
}
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1">
	<title>Rental Mobil | Detail Pesan Keluhan</title>
	<link rel="stylesheet" href="css/font-awesome.min.css">
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="css/dataTables.bootstrap.min.css">
	<link rel="stylesheet" href="css/bootstrap-social.css">
	<link rel="stylesheet" href="css/bootstrap-select.css">
	<link rel="stylesheet" href="css/fileinput.min.css">
	<link rel="stylesheet" href="css/awesome-bootstrap-checkbox.css">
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
						<h2 class="page-title">Detail Pesan Keluhan</h2>
						<div class="row">
							<div class="col-md-12">
								<div class="panel panel-default">
									<div class="panel-heading">Informasi Pesan</div>
									<div class="panel-body">
										<?php if($error){?><div class="errorWrap"><strong>ERROR</strong>:<?php echo htmlentities($error); ?> </div><?php } 
										else if($msg){?><div class="succWrap"><strong>SUCCESS</strong>:<?php echo htmlentities($msg); ?> </div><?php }?>

<?php 
$id=intval($_GET['id']);
$sql ="SELECT * from contactus WHERE id_cu='$id'";
$query = mysqli_query($koneksidb,$sql);
$result=mysqli_fetch_array($query);
if($result)
{
?>
										<form method="post" class="form-horizontal">
											<div class="form-group">
												<label class="col-sm-2 control-label">Nama Pengirim</label>
												<div class="col-sm-4">
													<input type="text" class="form-control" value="<?php echo htmlentities($result['nama_visit']);?>" readonly style="background: #f8f9fa;">
												</div>
												<label class="col-sm-2 control-label">Email</label>
												<div class="col-sm-4">
													<input type="text" class="form-control" value="<?php echo htmlentities($result['email_visit']);?>" readonly style="background: #f8f9fa;">
												</div>
											</div>
											<div class="form-group">
												<label class="col-sm-2 control-label">Telepon</label>
												<div class="col-sm-4">
													<input type="text" class="form-control" value="<?php echo htmlentities($result['telp_visit']);?>" readonly style="background: #f8f9fa;">
												</div>
												<label class="col-sm-2 control-label">Tanggal Posting</label>
												<div class="col-sm-4">
													<input type="text" class="form-control" value="<?php echo htmlentities($result['tgl_posting']);?>" readonly style="background: #f8f9fa;">
												</div>
											</div>
											<div class="hr-dashed"></div>
											<div class="form-group">
												<label class="col-sm-2 control-label">Isi Pesan</label>
												<div class="col-sm-10">
													<textarea class="form-control" rows="5" readonly style="background: #f8f9fa; cursor: default;"><?php echo htmlentities($result['pesan']);?></textarea>
												</div>
											</div>
											<div class="hr-dashed"></div>
											<div class="form-group">
												<label class="col-sm-2 control-label">Ubah Status</label>
												<div class="col-sm-4">
													<select name="status" class="form-control" required>
														<option value="0" <?php if($result['status']==0) echo "selected";?>>Belum Dibaca</option>
														<option value="1" <?php if($result['status']==1) echo "selected";?>>Sudah Dibaca</option>
													</select>
												</div>
											</div>
											
											<div class="form-group">
												<div class="col-sm-8 col-sm-offset-2">
													<a href="manage-conactusquery.php" class="btn btn-default">Kembali</a>
													<button class="btn btn-primary" name="submit" type="submit">Simpan Status</button>
													<button class="btn btn-danger pull-right" name="delete" type="submit" onclick="return confirm('Apakah Anda yakin ingin menghapus pesan ini secara permanen?')"><i class="fa fa-trash"></i> Hapus Pesan</button>
												</div>
											</div>
										</form>
<?php } ?>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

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
