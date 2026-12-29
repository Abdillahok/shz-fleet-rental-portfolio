<?php
session_start();
error_reporting(0);
include('includes/config.php');
if(strlen($_SESSION['alogin'])==0)
	{	
header('location:index.php');
}
else{
if(isset($_REQUEST['eid']))
	{
$eid=intval($_GET['eid']);
$status=1;
$sql = "UPDATE contactus SET status='$status' WHERE  id_cu='$eid'";
$query = mysqli_query($koneksidb,$sql);
$msg="Pesan sudah dibaca.";
}

if(isset($_REQUEST['del']))
	{
$delid=intval($_GET['del']);
$sql = "DELETE FROM contactus WHERE id_cu='$delid'";
$query = mysqli_query($koneksidb,$sql);
$msg="Data berhasil dihapus.";
}

 ?>

<!doctype html>
<html lang="en" class="no-js">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1">
	<meta name="description" content="">
	<meta name="author" content="">
	<meta name="theme-color" content="#3e454c">
	
	<title>Rental Mobil | Admin Manage Queries   </title>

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
  

    <link href="css/manage-conactusquery.css" rel="stylesheet" />
</head>

<body>
	<?php include('includes/header.php');?>

	<div class="ts-main-content">
		<?php include('includes/leftbar.php');?>
		<div class="content-wrapper">
			<div class="container-fluid">

				<div class="row">
					<div class="col-md-12">

						<h2 class="page-title">PESAN MASUK</h2>

						<!-- Zero Configuration Table -->
						<div class="panel panel-default">
							<div class="panel-heading">
								User queries
							</div>
							<div class="panel-body">
							<?php if($error){?><div class="errorWrap"><strong>ERROR</strong>:<?php echo htmlentities($error); ?> </div><?php } 
				else if($msg){?><div class="succWrap"><strong>SUCCESS</strong>:<?php echo htmlentities($msg); ?> </div><?php }?>
								<table id="zctb" class="display table table-striped table-bordered table-hover" cellspacing="0" width="100%">
									<thead>
										<tr>
											<th>No</th>
											<th>Name</th>
											<th>Email</th>
											<th>Telp</th>
											<th>Tgl. Posting</th>
											<th>Status</th>
											<th>Action</th>
										</tr>
									</thead>
									<tbody>

<?php 
$sql = "SELECT * from contactus ORDER BY tgl_posting DESC";
$query = mysqli_query($koneksidb,$sql);
$no=0;
while($result=mysqli_fetch_array($query))
{	$no++;
	?>	
										<tr>
											<td><?php echo $no;?></td>
											<td><?php echo htmlentities($result['nama_visit']);?></td>
											<td><?php echo htmlentities($result['email_visit']);?></td>
											<td><?php echo htmlentities($result['telp_visit']);?></td>
											<td><?php echo htmlentities($result['tgl_posting']);?></td>
											<td>
												<?php if($result['status']==1){?>
													<span class="label label-success">Sudah Dibaca</span>
												<?php } else {?>
													<span class="label label-warning">Belum Dibaca</span>
												<?php } ?>
											</td>
											<td class="text-center">
												<a href="contactus-detail.php?id=<?php echo htmlentities($result['id_cu']);?>" class="btn btn-sm btn-primary" style="border-radius: 4px;"><i class="fa fa-eye"></i> Detail</a>
											</td>
										</tr>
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
