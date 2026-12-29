<?php
header('Location: car-listing.php');
exit;

if(strlen($_SESSION['ulogin'])==0){ 
	header('location:index.php');
}else{

if(isset($_POST['submit'])){
	$fromdate=$_POST['fromdate'];
	$todate=$_POST['todate'];
	$durasi=$_POST['durasi'];
	$pickup=$_POST['pickup'];
	$vid=$_POST['vid'];
	$email=$_POST['email'];
	$biayadriver=$_POST['biayadriver'];
	
	// Get id_corporate if B2B user is renting
	$stmt_user = $koneksidb->prepare("SELECT id_corporate FROM users WHERE email = ?");
	$stmt_user->bind_param("s", $email);
	$stmt_user->execute();
	$res_user = $stmt_user->get_result()->fetch_assoc();
	$id_corporate = ($res_user && isset($res_user['id_corporate'])) ? $res_user['id_corporate'] : null;
	$stmt_user->close();

	if (!$id_corporate && $durasi > 30) {
		echo " <script> alert ('Perhatian! Batas maksimal sewa perorangan adalah 30 hari. Jika Anda ingin menyewa lebih lama, silakan mendaftar sebagai Akun Korporat B2B.'); </script> ";
		echo "<script type='text/javascript'> document.location = 'vehical-details.php?vhid=" . urlencode($vid) . "'; </script>";
	} else {
		$kode = buatKode("booking", "TRX");
		$status = "Menunggu Persetujuan";
		$bukti = "";
		$cek=0;
		$tgl=date('Y-m-d');
		$mob_demob = ($pickup == 'Diantar Sesuai Alamat') ? 1000000 : 0;
		
		// Prepared Statement untuk insert booking (termasuk id_corporate dan mob_demob)
		$stmt_insert = $koneksidb->prepare("INSERT INTO booking (kode_booking, id_mobil, tgl_mulai, tgl_selesai, durasi, driver, status, email, id_corporate, pickup, tgl_booking, mob_demob) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
		$stmt_insert->bind_param("ssssisssissi", $kode, $vid, $fromdate, $todate, $durasi, $biayadriver, $status, $email, $id_corporate, $pickup, $tgl, $mob_demob);
	
	if($stmt_insert->execute()){
		for($cek;$cek<$durasi;$cek++){
			$tglmulai = strtotime($fromdate);
			$jmlhari  = 86400*$cek;
			$tgl	  = $tglmulai+$jmlhari;
			$tglhasil = date("Y-m-d",$tgl);
			
			// Prepared Statement untuk insert cek_booking
			$stmt_cek_insert = $koneksidb->prepare("INSERT INTO cek_booking (kode_booking, id_mobil, tgl_booking, status) VALUES (?, ?, ?, ?)");
			$stmt_cek_insert->bind_param("ssss", $kode, $vid, $tglhasil, $status);
			$stmt_cek_insert->execute();
			$stmt_cek_insert->close();
		}
		echo " <script> alert ('Mobil berhasil disewa!'); </script> ";
		echo "<script type='text/javascript'> document.location = 'corporate-dashboard.php?tab=sewa'; </script>";
	}else{
		echo " <script> alert ('Ooops, terjadi kesalahan. Silahkan coba lagi.'); </script> ";
	}
	$stmt_insert->close();
	}
}
?>

  <!DOCTYPE HTML>
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="keywords" content="">
<meta name="description" content="">
<title>Konfirmasi Booking Korporat</title>
<!--Bootstrap -->
<link rel="stylesheet" href="assets/css/bootstrap.min.css" type="text/css">
<!--Custome Style -->
<link rel="stylesheet" href="assets/css/style.css" type="text/css">
<!--OWL Carousel slider-->
<link rel="stylesheet" href="assets/css/owl.carousel.css" type="text/css">
<link rel="stylesheet" href="assets/css/owl.transitions.css" type="text/css">
<!--slick-slider -->
<link href="assets/css/slick.css" rel="stylesheet">
<!--bootstrap-slider -->
<link href="assets/css/bootstrap-slider.min.css" rel="stylesheet">
<!--FontAwesome Font Style -->
<link href="assets/css/font-awesome.min.css" rel="stylesheet">

<!-- SWITCHER -->
		<link rel="stylesheet" id="switcher-css" type="text/css" href="assets/switcher/css/switcher.css" media="all" />
		<link rel="alternate stylesheet" type="text/css" href="assets/switcher/css/red.css" title="red" media="all" data-default-color="true" />
		<link rel="alternate stylesheet" type="text/css" href="assets/switcher/css/orange.css" title="orange" media="all" />
		<link rel="alternate stylesheet" type="text/css" href="assets/switcher/css/blue.css" title="blue" media="all" />
		<link rel="alternate stylesheet" type="text/css" href="assets/switcher/css/pink.css" title="pink" media="all" />
		<link rel="alternate stylesheet" type="text/css" href="assets/switcher/css/green.css" title="green" media="all" />
		<link rel="alternate stylesheet" type="text/css" href="assets/switcher/css/purple.css" title="purple" media="all" />
        
<!-- Fav and touch icons -->
<link rel="apple-touch-icon-precomposed" sizes="144x144" href="assets/images/favicon-icon/apple-touch-icon-144-precomposed.png">
<link rel="apple-touch-icon-precomposed" sizes="114x114" href="assets/images/favicon-icon/apple-touch-icon-114-precomposed.html">
<link rel="apple-touch-icon-precomposed" sizes="72x72" href="assets/images/favicon-icon/apple-touch-icon-72-precomposed.png">
<link rel="apple-touch-icon-precomposed" href="assets/images/favicon-icon/apple-touch-icon-57-precomposed.png">
<link rel="shortcut icon" href="assets/images/favicon-icon/favicon.png">
<!-- Google-Font-->
<link href="https://fonts.googleapis.com/css?family=Lato:300,400,700,900" rel="stylesheet">
<!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
<!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
<!--[if lt IE 9]>
        <script src="https://oss.maxcdn.com/libs/html5shiv/3.7.0/html5shiv.js"></script>
        <script src="https://oss.maxcdn.com/libs/respond.js/1.4.2/respond.min.js"></script>
<![endif]-->  
</head>
<body>

<!-- Start Switcher -->
<?php include('includes/colorswitcher.php');?>
<!-- /Switcher -->  
        
<!--Header-->
<?php include('includes/header.php');?>
<!--Page Header-->
<!-- /Header --> 

<!--Page Header
<section class="page-header profile_page">
  <div class="container">
    <div class="page-header_wrap">
      <div class="page-heading">
        <h1>My Booking</h1>
      </div>
      <ul class="coustom-breadcrumb">
        <li><a href="#">Home</a></li>
        <li>My Booking</li>
      </ul>
    </div>
  </div>
  <div class="dark-overlay"></div>
</section>
<!-- /Page Header--> 
<div>
	<br/>
	<center><h3>Rincian Pemesanan Armada</h3></center>
	<hr>
</div>
<?php
$email = $_SESSION['ulogin']; 
$vid = isset($_GET['vid']) ? $_GET['vid'] : '';
$mulai = isset($_GET['mulai']) ? $_GET['mulai'] : '';
$selesai = isset($_GET['selesai']) ? $_GET['selesai'] : '';
$driver = isset($_GET['driver']) ? $_GET['driver'] : '';
$pickup = isset($_GET['pickup']) ? $_GET['pickup'] : '';
$start = new DateTime($mulai);
$finish = new DateTime($selesai);
$int = $start->diff($finish);
$dur = $int->days;
$durasi = $dur+1;

// menarik biaya driver dari database
$sqldriver = "SELECT * FROM tblpages WHERE id='0'";
$querydriver = mysqli_query($koneksidb,$sqldriver);
$resultdriver = mysqli_fetch_array($querydriver);
$drive=$resultdriver['detail'];
if($driver=="1"){
	$drivercharges = $drive*$durasi;
}else{
	$drivercharges = 0;
}

// Prepared Statement untuk detail mobil
$stmt1 = $koneksidb->prepare("SELECT mobil.*, merek.* FROM mobil JOIN merek ON merek.id_merek = mobil.id_merek WHERE mobil.id_mobil = ?");
$stmt1->bind_param("s", $vid);
$stmt1->execute();
$result = $stmt1->get_result()->fetch_assoc();
$stmt1->close();

$harga	= $result['harga'];
$totalmobil = $durasi*$harga;
$totalsewa = $totalmobil+$drivercharges;
?>
<script type="text/javascript">
function valid(){
	return true;
}
</script>
	<section class="user_profile inner_pages">
	<div class="container">
	<div class="col-md-6 col-sm-8">
	      <div class="product-listing-img"><img src="admin/img/vehicleimages/<?php echo htmlentities($result['image1']);?>" class="img-responsive" alt="Image" /> </a> </div>
          <div class="product-listing-content">
            <h5><?php echo htmlentities($result['nama_merek']);?> , <?php echo htmlentities($result['nama_mobil']);?></a></h5>
            <p class="list-price"><?php echo htmlentities(format_rupiah($result['harga']));?> / Hari</p>
            <ul>
              <li><i class="fa fa-user" aria-hidden="true"></i><?php echo htmlentities($result['seating']);?> Seats</li>
              <li><i class="fa fa-calendar" aria-hidden="true"></i><?php echo htmlentities($result['tahun']);?> </li>
              <li><i class="fa fa-car" aria-hidden="true"></i><?php echo htmlentities($result['bb']);?></li>
            </ul>
          </div>	
	</div>
	
	<div class="user_profile_info">	
		<div class="col-md-12 col-sm-10">
        <form method="post" name="sewa" onSubmit="return valid();"> 
			<input type="hidden" class="form-control" name="vid"  value="<?php echo $vid;?>"required>
 			<input type="hidden" class="form-control" name="email"  value="<?php echo $email;?>"required>
            <div class="form-group">
			<label>Tanggal Mulai</label>
				<input type="date" class="form-control" name="fromdate" placeholder="From Date(dd/mm/yyyy)" value="<?php echo $mulai;?>"readonly>
            </div>
            <div class="form-group">
			<label>Tanggal Selesai</label>
				<input type="date" class="form-control" name="todate" placeholder="To Date(dd/mm/yyyy)" value="<?php echo $selesai;?>"readonly>
            </div>
            <div class="form-group">
			<label>Durasi</label>
				<input type="hidden" name="durasi" value="<?php echo $durasi;?>">
				<input type="text" class="form-control" value="<?php echo $durasi;?> Hari"readonly>
            </div>
            <div class="form-group">
			<label>Metode Pickup</label>
				<input type="text" class="form-control" name="pickup" value="<?php echo $pickup;?>"readonly>
            </div>
            <div class="form-group">
			<label>Biaya Mobil (<?php echo $durasi;?> Hari)</label><br/>
				<input type="text" class="form-control" name="biayamobil" value="<?php echo format_rupiah($totalmobil);?>"readonly>
            </div>
            <div class="form-group">
			<label>Biaya Driver (<?php echo $durasi;?> Hari)</label><br/>
				<input type="hidden" class="form-control" name="biayadriver" value="<?php echo $drivercharges;?>"readonly>
				<input type="text" class="form-control" name="driver" value="<?php echo format_rupiah($drivercharges);?>"readonly>
            </div>
            <div class="form-group">
			<label>Total Biaya Sewa</label><br/>
				<input type="text" class="form-control" name="total" value="<?php echo format_rupiah($totalsewa);?>"readonly>
            </div>
			<br/>			
			<div class="form-group">
                <input type="submit" name="submit" value="Kirim Permintaan Sewa" class="btn btn-block">
            </div>
        </form>
		</div>
		</div>
      </div>
</section>
<!--/my-vehicles--> 
<?php include('includes/footer.php');?>

<!-- Scripts --> 
<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script> 
<script src="assets/js/interface.js"></script> 
<!--Switcher-->
<script src="assets/switcher/js/switcher.js"></script>
<!--bootstrap-slider-JS--> 
<script src="assets/js/bootstrap-slider.min.js"></script> 
<!--Slider-JS--> 
<script src="assets/js/slick.min.js"></script> 
<script src="assets/js/owl.carousel.min.js"></script>
</body>
</html>
<?php } ?>