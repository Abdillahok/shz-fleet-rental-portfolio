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
    $name=$_POST['name'];
    $email=$_POST['email'];
    $telp=$_POST['telp'];
    $message=$_POST['message'];
    $status=0; // Default status: belum dibaca
    
    $sql="INSERT INTO contactus (nama_visit, email_visit, telp_visit, pesan, status) VALUES ('$name', '$email', '$telp', '$message', '$status')";
    $query = mysqli_query($koneksidb,$sql);
    if($query)
    {
        $msg="Pesan berhasil ditambahkan.";
    }
    else 
    {
        $error="Terjadi kesalahan. Silakan coba lagi.";
    }
}
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1">
	<title>Rental Mobil | Tambah Pesan Contact Us</title>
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
						<h2 class="page-title">Tambah Pesan Manual</h2>
						<div class="row">
							<div class="col-md-12">
								<div class="panel panel-default">
									<div class="panel-heading">Form Tambah Pesan</div>
									<div class="panel-body">
										<?php if($error){?><div class="errorWrap"><strong>ERROR</strong>:<?php echo htmlentities($error); ?> </div><?php } 
										else if($msg){?><div class="succWrap"><strong>SUCCESS</strong>:<?php echo htmlentities($msg); ?> </div><?php }?>

										<form method="post" class="form-horizontal">
											<div class="form-group">
												<label class="col-sm-2 control-label">Nama <span style="color:red">*</span></label>
												<div class="col-sm-4">
													<input type="text" name="name" class="form-control" required>
												</div>
												<label class="col-sm-2 control-label">Email</label>
												<div class="col-sm-4">
													<input type="email" name="email" class="form-control">
												</div>
											</div>
											<div class="form-group">
												<label class="col-sm-2 control-label">Telepon <span style="color:red">*</span></label>
												<div class="col-sm-4">
													<input type="text" name="telp" class="form-control" required>
												</div>
											</div>
											<div class="hr-dashed"></div>
											<div class="form-group">
												<label class="col-sm-2 control-label">Isi Pesan <span style="color:red">*</span></label>
												<div class="col-sm-10">
													<textarea class="form-control" name="message" rows="5" required></textarea>
												</div>
											</div>
											
											<div class="form-group">
												<div class="col-sm-8 col-sm-offset-2">
													<a href="manage-conactusquery.php" class="btn btn-default">Batal</a>
													<button class="btn btn-primary" name="submit" type="submit">Simpan Data</button>
												</div>
											</div>
										</form>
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
