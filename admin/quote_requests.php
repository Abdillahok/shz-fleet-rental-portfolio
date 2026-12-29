<?php
session_start();
error_reporting(0);
include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');
if(strlen($_SESSION['alogin'])==0){
 header('location:index.php');
}else{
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
	<title>Rental Mobil | Admin Permintaan Penawaran</title>
	<link rel="stylesheet" href="css/font-awesome.min.css">
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="css/dataTables.bootstrap.min.css">
	<link rel="stylesheet" href="css/bootstrap-social.css">
	<link rel="stylesheet" href="css/bootstrap-select.css">
	<link rel="stylesheet" href="css/fileinput.min.css">
	<link rel="stylesheet" href="css/awesome-bootstrap-checkbox.css">
	<link rel="stylesheet" href="css/style.css">
 
    <link href="css/quote_requests.css" rel="stylesheet" />
</head>
<body>
	<?php include('includes/header.php');?>

	<div class="ts-main-content">
		<?php include('includes/leftbar.php');?>
		<div class="content-wrapper">
			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<h2 class="page-title">Permintaan Penawaran</h2>
						<div class="panel panel-default">
							<div class="panel-heading">Daftar Permintaan Penawaran Korporat</div>
							<div style="padding:10px 15px;">
								<form method="get" class="form-inline">
									<div class="form-group">
										<label>Status:&nbsp;</label>
										<select name="status_filter" class="form-control">
											<option value="">Semua</option>
											<option value="Baru" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter']=='Baru' ? 'selected' : '');?>>Baru</option>
											<option value="Diproses" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter']=='Diproses' ? 'selected' : '');?>>Diproses</option>
											<option value="Selesai" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter']=='Selesai' ? 'selected' : '');?>>Selesai</option>
											<option value="Ditolak" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter']=='Ditolak' ? 'selected' : '');?>>Ditolak</option>
										</select>
									</div>
									<button type="submit" class="btn btn-default">Filter</button>
									<a href="quote_requests.php" class="btn btn-default">Reset</a>
								</form>
							</div>
							<div class="panel-body">
								<table id="zctb" class="display table table-striped table-bordered table-hover" cellspacing="0" width="100%">
									<thead>
										<tr align="center">
											<th>No</th>
											<th>Kode</th>
											<th>Perusahaan</th>
											<th>PIC</th>
											<th>Email</th>
											<th>Armada</th>
											<th>Status</th>
											<th>Tgl Request</th>
											<th>Catatan Admin</th>
											<th>Aksi</th>
										</tr>
									</thead>
									<tbody>
									<?php
									$i=0;
									$status_filter = '';
									if(isset($_GET['status_filter']) && $_GET['status_filter']!=""){
										$status_filter = mysqli_real_escape_string($koneksidb, $_GET['status_filter']);
										$sql = "SELECT * FROM quote_requests WHERE status='".$status_filter."' ORDER BY created_at DESC";
									} else {
										$sql = "SELECT * FROM quote_requests ORDER BY created_at DESC";
									}
									$query = mysqli_query($koneksidb,$sql);
									while($result = mysqli_fetch_array($query)){
										$i++;
									?>
									<tr align="center">
										<td><?php echo $i;?></td>
										<td><?php echo htmlentities($result['kode_quote']);?></td>
										<td><?php echo htmlentities($result['company_name']);?></td>
										<td><?php echo htmlentities($result['pic_name']);?></td>
										<td><?php echo htmlentities($result['email']);?></td>
										<td><?php echo htmlentities($result['vehicle_type']);?></td>
										<td><?php echo htmlentities($result['status']);?></td>
										<td><?php echo htmlentities($result['created_at']);?></td>
										<td><?php echo (isset($result['admin_note'])?htmlentities(substr($result['admin_note'],0,80)).(strlen($result['admin_note'])>80?"...":""):'-'); ?></td>
										<td><a href="quote_requests_view.php?id=<?php echo $result['id'];?>"><i class="fa fa-eye"></i></a></td>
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

	<script src="js/jquery.min.js"></script>
	<script src="js/bootstrap-select.min.js"></script>
	<script src="js/bootstrap.min.js"></script>
	<script src="js/jquery.dataTables.min.js"></script>
	<script src="js/dataTables.bootstrap.min.js"></script>
	<script src="js/main.js"></script>
</body>
</html>
<?php } ?>
