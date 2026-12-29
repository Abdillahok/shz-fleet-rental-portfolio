<?php 
session_start();
include('includes/config.php');
include('includes/format_rupiah.php');
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

$brand = isset($_POST['brand']) ? intval($_POST['brand']) : 0;
$fueltype = isset($_POST['fueltype']) ? $_POST['fueltype'] : '';

// Count matching cars safely using prepared statements
$stmt_count = $koneksidb->prepare("SELECT COUNT(*) as total FROM mobil WHERE id_merek = ? AND bb = ?");
$stmt_count->bind_param("is", $brand, $fueltype);
$stmt_count->execute();
$res_count = $stmt_count->get_result()->fetch_assoc();
$total_found = $res_count['total'];
$stmt_count->close();
?>

<!DOCTYPE HTML>
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hasil Pencarian Armada - CV. Setia Hati Zikir</title>
<!--Bootstrap -->
<link rel="stylesheet" href="assets/css/bootstrap.min.css" type="text/css">
<link rel="stylesheet" href="assets/css/style.css" type="text/css">
<link rel="stylesheet" href="assets/css/owl.carousel.css" type="text/css">
<link rel="stylesheet" href="assets/css/owl.transitions.css" type="text/css">
<link href="assets/css/slick.css" rel="stylesheet">
<link href="assets/css/bootstrap-slider.min.css" rel="stylesheet">
<link href="assets/css/font-awesome.min.css" rel="stylesheet">
<link rel="shortcut icon" href="assets/images/favicon-icon/favicon.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">


    <link href="assets/css/car-listing.css" rel="stylesheet" />
</head>
<body class="body-dark">

<!--Header--> 
<?php include('includes/header.php');?>
<!-- /Header --> 

<!--Page Header-->
<section class="page-header listing_page" style="position: relative; padding: 80px 0; background: linear-gradient(rgba(12, 16, 26, 0.75), rgba(12, 16, 26, 0.85)), url('assets/images/shz_hero_hilux.png') no-repeat center center / cover; text-align: center;">
  <div class="container" style="max-width: 1200px; position: relative; z-index: 2;">
    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center;">
      <h1 style="font-weight: 900; font-size: 38px; text-transform: uppercase; color: white; letter-spacing: -0.5px; margin: 0 0 12px; line-height: 1.2;">Hasil Pencarian Armada</h1>
      <div style="display: flex; justify-content: center; align-items: center;">
        <ul style="list-style: none; padding: 0; margin: 0; display: flex; gap: 10px; font-weight: 700; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; align-items: center; justify-content: center;">
          <li style="margin: 0 !important; padding: 0 !important;"><a href="index.php" style="color: var(--industrial-gold); text-decoration: none; transition: var(--transition-smooth);">Home</a></li>
          <li style="color: rgba(255, 255, 255, 0.4); font-size: 10px; margin: 0 !important; padding: 0 !important;"><i class="fa fa-chevron-right"></i></li>
          <li style="margin: 0 !important; padding: 0 !important;"><a href="car-listing.php" style="color: var(--industrial-gold); text-decoration: none; transition: var(--transition-smooth);">Armada</a></li>
          <li style="color: rgba(255, 255, 255, 0.4); font-size: 10px; margin: 0 !important; padding: 0 !important;"><i class="fa fa-chevron-right"></i></li>
          <li style="color: white; opacity: 0.8; margin: 0 !important; padding: 0 !important;">Hasil Pencarian</li>
        </ul>
      </div>
    </div>
  </div>
</section>
<!-- /Page Header--> 

<!--Listing-->
<section class="listing-page" style="padding: 70px 0; background-color: #0c101a;">
  <div class="container" style="max-width: 1200px;">
    <div class="row">
      
      <!-- Main Content Area -->
      <div class="col-md-9 col-md-push-3">
        <div style="background-color: #1a2232; border-radius: 8px; border: 1px solid rgba(255,255,255,0.05); padding: 15px 25px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
          <span style="font-weight: 700; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--industrial-gold);"><?php echo $total_found; ?> Armada Ditemukan</span>
          <span style="color: #64748b; font-size: 13px; font-weight: 500;">CV. Setia Hati Zikir</span>
        </div>

        <?php 
        // Get matching vehicles safely using prepared statements
        $stmt_search = $koneksidb->prepare("SELECT mobil.*, merek.* FROM mobil JOIN merek ON merek.id_merek = mobil.id_merek WHERE mobil.id_merek = ? AND mobil.bb = ? ORDER BY mobil.id_mobil ASC");
        $stmt_search->bind_param("is", $brand, $fueltype);
        $stmt_search->execute();
        $query1 = $stmt_search->get_result();

        if($query1->num_rows > 0) {
          while($result = $query1->fetch_assoc()) { 
        ?>
        <div class="listing-card">
          <div class="listing-img-box">
            <a href="vehical-details.php?vhid=<?php echo htmlentities($result['id_mobil']);?>">
              <img src="admin/img/vehicleimages/<?php echo htmlentities($result['image1']);?>" alt="Fleet Image" />
            </a>
          </div>
          <div class="listing-details">
            <h5><a href="vehical-details.php?vhid=<?php echo htmlentities($result['id_mobil']);?>"><?php echo htmlentities($result['nama_merek']);?> <?php echo htmlentities($result['nama_mobil']);?></a></h5>
            <p class="listing-price"><?php echo htmlentities(format_rupiah($result['harga']));?> / Bulan</p>
            
            <ul class="listing-specs">
              <li><i class="fa fa-user"></i> <span><?php echo htmlentities($result['seating']);?> Seats</span></li>
              <li><i class="fa fa-calendar"></i> <span><?php echo htmlentities($result['tahun']);?> Model</span></li>
              <li><i class="fa fa-cogs"></i> <span><?php echo htmlentities($result['bb']);?></span></li>
            </ul>
            
            <a href="vehical-details.php?vhid=<?php echo htmlentities($result['id_mobil']);?>" class="btn" style="background: var(--industrial-gold) !important; color: #121824 !important; font-weight: 800; font-size: 12px; text-transform: uppercase; padding: 10px 24px; border-radius: 6px; border: none !important; transition: var(--transition-smooth); display: inline-block;">Lihat Detail &nbsp;<i class="fa fa-chevron-right" style="font-size:10px;"></i></a>
          </div>
        </div>
        <?php 
          }
        } else {
        ?>
        <div style="background-color: #1a2232; border-radius: 12px; border: 1px solid rgba(255,255,255,0.06); padding: 50px 30px; text-align: center; color: #94a3b8; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
          <i class="fa fa-info-circle" style="font-size: 48px; color: var(--industrial-gold); margin-bottom: 20px;"></i>
          <h4 style="color: white; font-weight: 800; text-transform: uppercase; margin-bottom: 10px;">Tidak Ada Armada</h4>
          <p style="margin: 0; font-size: 14px;">Maaf, armada dengan merek dan jenis bahan bakar yang Anda cari belum tersedia saat ini. Silakan coba pencarian lain.</p>
        </div>
        <?php
        }
        $stmt_search->close();
        ?>
      </div>
      
      <!--Side-Bar-->
      <aside class="col-md-3 col-md-pull-9">
        
        <!-- Widget: Cari Armada -->
        <div class="sidebar-box">
          <h5><i class="fa fa-filter"></i>Cari Armada</h5>
          <form action="search-carresult.php" method="post">
            <div class="form-group select" style="margin-bottom: 15px;">
              <div class="select">
                <select class="form-control form-dark" name="brand" required style="padding: 10px 15px;">
                  <option value="" selected>Pilih Merek</option>
                  <?php 
                  $stmt_merek = $koneksidb->prepare("SELECT * FROM merek");
                  $stmt_merek->execute();
                  $query3 = $stmt_merek->get_result();
                  if($query3->num_rows > 0) {
                    while($result = $query3->fetch_assoc()) { 
                  ?>
                    <option value="<?php echo htmlentities($result['id_merek']);?>" <?php if($result['id_merek'] == $brand) echo 'selected'; ?>><?php echo htmlentities($result['nama_merek']);?></option>
                  <?php 
                    }
                  } 
                  $stmt_merek->close();
                  ?>
                </select>
              </div>
            </div>
            
            <div class="form-group select" style="margin-bottom: 20px;">
              <div class="select">
                <select class="form-control form-dark" name="fueltype" required style="padding: 10px 15px;">
                  <option value="">Jenis Bahan Bakar</option>
                  <option value="Bensin" <?php if($fueltype == 'Bensin') echo 'selected'; ?>>Bensin</option>
                  <option value="Diesel" <?php if($fueltype == 'Diesel') echo 'selected'; ?>>Diesel</option>
                </select>
              </div>
            </div>
            
            <button type="submit" class="btn btn-block" style="background: var(--industrial-gold) !important; color: #121824 !important; font-weight: 800; font-size: 13px; text-transform: uppercase; padding: 12px; border-radius: 6px; border: none !important; transition: var(--transition-smooth); box-shadow: 0 4px 10px rgba(245,158,11,0.2);"><i class="fa fa-search"></i> &nbsp;Cari Armada</button>
          </form>
        </div>
	 
        <!-- Widget: Armada Terbaru -->
        <div class="sidebar-box">
          <h5><i class="fa fa-truck"></i>Armada Terbaru</h5>
          <div class="recent_addedcars">
            <ul style="list-style: none; padding-left: 0; display: flex; flex-direction: column; gap: 15px; margin: 0;">
              <?php
              $stmt_recent = $koneksidb->prepare("SELECT mobil.*, merek.* FROM mobil JOIN merek ON merek.id_merek = mobil.id_merek ORDER BY mobil.id_mobil DESC LIMIT 3");
              $stmt_recent->execute();
              $query2 = $stmt_recent->get_result();
              if($query2->num_rows > 0) {
                while($result = $query2->fetch_assoc()) { 
              ?>
                <li style="display: flex; gap: 12px; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.04); padding-bottom: 12px; margin: 0;">
                  <div style="width: 75px; height: 50px; border-radius: 4px; overflow: hidden; border: 1px solid rgba(255,255,255,0.05); flex-shrink: 0;">
                    <a href="vehical-details.php?vhid=<?php echo htmlentities($result['id_mobil']);?>">
                      <img src="admin/img/vehicleimages/<?php echo htmlentities($result['image1']);?>" alt="image" style="width:100%; height:100%; object-fit:cover;">
                    </a>
                  </div>
                  <div style="line-height: 1.3;">
                    <a href="vehical-details.php?vhid=<?php echo htmlentities($result['id_mobil']);?>" style="color: white !important; font-weight: 700; font-size: 12px; text-transform: uppercase; transition: var(--transition-smooth); display: block; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; max-width: 140px;"><?php echo htmlentities($result['nama_merek']);?> <?php echo htmlentities($result['nama_mobil']);?></a>
                    <span style="font-weight: 800; font-size: 11px; color: var(--industrial-gold); display: block; margin-top: 3px;"><?php echo htmlentities(format_rupiah($result['harga']));?></span>
                  </div>
                </li>
              <?php 
                }
              } 
              $stmt_recent->close();
              ?>
            </ul>
          </div>
        </div>

      </aside>
      <!--/Side-Bar--> 
    </div>
  </div>
</section>
<!-- /Listing--> 

<!--Footer -->
<?php include('includes/footer.php');?>
<!-- /Footer--> 

<!--Back to top-->
<div id="back-top" class="back-top"> <a href="#top"><i class="fa fa-angle-up" aria-hidden="true"></i> </a> </div>
<!--/Back to top--> 

<!--Login-Form -->
<?php include('includes/login.php');?>
<!--/Login-Form --> 

<!--Register-Form -->
<?php include('includes/registration.php');?>
<!--/Register-Form --> 

<!--Forgot-password-Form -->
<?php include('includes/forgotpassword.php');?>

<!-- Scripts --> 
<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script> 
<script src="assets/js/interface.js"></script> 
<script src="assets/switcher/js/switcher.js"></script>
<script src="assets/js/bootstrap-slider.min.js"></script> 
<script src="assets/js/slick.min.js"></script> 
<script src="assets/js/owl.carousel.min.js"></script>

</body>
</html>
