<?php 
session_start();
include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');
error_reporting(0);

// Fetch daily driver fee from tblpages
$sqldriver = "SELECT detail FROM tblpages WHERE id='0'";
$querydriver = mysqli_query($koneksidb,$sqldriver);
$resultdriver = mysqli_fetch_array($querydriver);
$driver_fee = intval($resultdriver['detail']);

// Calculate H+1 minimum rental date
$tglnow   = date('Y-m-d');
$tglmulai = strtotime($tglnow);
$jmlhari  = 86400*1;
$tglplus  = $tglmulai+$jmlhari;
$now_h1   = date("Y-m-d",$tglplus);

// Handle booking request submission directly on this detail page (bypassing booking_ready.php)
if(isset($_POST['submit_booking'])){
	$fromdate=$_POST['fromdate'];
	$todate=$_POST['todate'];
	$driver=$_POST['driver'];
	$vid=$_POST['vid'];
	$pickup=$_POST['pickup'];
	$email=$_SESSION['ulogin'];
	
	// Prepared Statement to check availability directly on booking table using date overlap
	$stmt_check = $koneksidb->prepare("SELECT kode_booking FROM booking WHERE id_mobil = ? AND tgl_mulai <= ? AND tgl_selesai >= ? AND status NOT IN ('Cancel', 'Batal', 'Ditolak', 'Selesai', 'Menunggu Persetujuan')");
	$stmt_check->bind_param("iss", $vid, $todate, $fromdate);
	$stmt_check->execute();
	$query_check = $stmt_check->get_result();
	
	if($query_check->num_rows > 0){
		echo " <script> alert ('Mobil tidak tersedia di tanggal yang anda pilih, silahkan pilih tanggal lain!'); </script> ";
	}else{
		// Directly book and insert into database to bypass intermediate booking_ready.php
		$durasi = (strtotime($todate) - strtotime($fromdate)) / 86400 + 1;
		
		// Fetch id_corporate for B2B users
		$stmt_user = $koneksidb->prepare("SELECT id_corporate FROM users WHERE email = ?");
		$stmt_user->bind_param("s", $email);
		$stmt_user->execute();
		$res_user = $stmt_user->get_result()->fetch_assoc();
		$id_corporate = ($res_user && isset($res_user['id_corporate'])) ? $res_user['id_corporate'] : null;
		$stmt_user->close();
		
		// Enforce maximum 30 days rental for B2C users
		if (!$id_corporate && $durasi > 30) {
			echo " <script> alert ('Perhatian! Batas maksimal sewa perorangan adalah 30 hari. Jika Anda ingin menyewa lebih lama, silakan mendaftar sebagai Akun Korporat B2B.'); </script> ";
		} else {
			$biayadriver = ($driver == 1) ? ($driver_fee * $durasi) : 0;
			$mob_demob = ($pickup == 'Diantar Sesuai Alamat') ? 1000000 : 0;
			$kode = buatKode("booking", "TRX");
			$status = "Menunggu Persetujuan";
			$tgl = date('Y-m-d');
			
			// Insert into booking table directly with mob_demob fee included
			$stmt_insert = $koneksidb->prepare("INSERT INTO booking (kode_booking, id_mobil, tgl_mulai, tgl_selesai, durasi, driver, status, email, id_corporate, pickup, tgl_booking, mob_demob) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
			$stmt_insert->bind_param("ssssisssissi", $kode, $vid, $fromdate, $todate, $durasi, $biayadriver, $status, $email, $id_corporate, $pickup, $tgl, $mob_demob);
		
		if($stmt_insert->execute()){
			echo " <script> alert ('Mobil berhasil disewa! Silakan lakukan proses pembayaran di Portal Penyewa.'); </script> ";
			echo "<script type='text/javascript'> document.location = 'corporate-dashboard.php?tab=sewa'; </script>";
		}else{
			echo " <script> alert ('Ooops, terjadi kesalahan. Silahkan coba lagi.'); </script> ";
		}
		$stmt_insert->close();
		}
	}
	$stmt_check->close();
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
<title>Detail Armada Industri - CV. Setia Hati Zikir</title>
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
<link rel="shortcut icon" href="assets/images/favicon-icon/favicon.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">


    <link href="assets/css/car-listing-cart.css" rel="stylesheet" />
    <link href="assets/css/vehical-details.css" rel="stylesheet" />
</head>
<body>

<!-- Start Switcher -->
<?php include('includes/colorswitcher.php');?>
<!-- /Switcher -->  

<!--Header-->
<?php include('includes/header.php');?>
<!-- /Header --> 

<?php 
$vhid = intval($_GET['vhid']);
$stmt = $koneksidb->prepare("SELECT mobil.*, merek.* FROM mobil JOIN merek ON merek.id_merek = mobil.id_merek WHERE mobil.id_mobil = ?");
$stmt->bind_param("i", $vhid);
$stmt->execute();
$query = $stmt->get_result();
if($query->num_rows > 0)
{
while($result = $query->fetch_assoc())
{ 
	$_SESSION['brndid']=$result['id_merek'];  
?>  

<!--Listing-detail-->
<section class="listing-detail" style="padding: 40px 0 60px; background-color: var(--industrial-dark);">
  <!-- Breadcrumb Banner -->
  <div class="container" style="max-width: 1200px; margin-bottom: 30px;">
    <nav class="shz-breadcrumb" style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: #a1a1aa; display: flex; align-items: center; gap: 8px;">
      <a href="index.php" style="color: #cbd5e1 !important; text-decoration: none; transition: var(--transition-smooth);">BERANDA</a>
      <span style="font-size: 8px; color: var(--industrial-gold);"><i class="fa fa-chevron-right"></i></span>
      <a href="car-listing.php" style="color: #cbd5e1 !important; text-decoration: none; transition: var(--transition-smooth);">ARMADA</a>
      <span style="font-size: 8px; color: var(--industrial-gold);"><i class="fa fa-chevron-right"></i></span>
      <span style="color: var(--industrial-gold);"><?php echo htmlentities($result['nama_merek'] . ' ' . $result['nama_mobil']); ?></span>
    </nav>
  </div>

  <div class="container" style="max-width: 1200px;">
    
    <!-- ROW 1: SPLIT COLUMN BANNER (Image/Thumbnails + B2B Inquiry Form/Hotline) -->
    <div class="row" style="display: flex; flex-wrap: wrap; margin: 0 -15px; align-items: flex-start;">
      
      <!-- LEFT COLUMN: Main Image & Thumbnail Gallery (col-md-7) -->
      <div class="col-md-7" style="padding: 0 15px; margin-bottom: 30px;">
        <div class="main-image-container" style="position: relative; border-radius: 12px; overflow: hidden; border: 1px solid rgba(255, 255, 255, 0.08); box-shadow: 0 10px 30px rgba(0,0,0,0.5); aspect-ratio: 16/9; background-color: #0c101a;">
          <img id="mainVehicleImage" src="admin/img/vehicleimages/<?php echo htmlentities($result['image1']);?>" class="img-responsive" alt="image" style="width: 100%; height: 100%; object-fit: cover; transition: var(--transition-smooth);">
          
          <!-- Absolute Bottom Left Overlay -->
          <div style="position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(to top, rgba(12, 16, 26, 0.95) 0%, rgba(12, 16, 26, 0.8) 60%, rgba(12, 16, 26, 0) 100%); padding: 40px 30px 25px; display: flex; flex-direction: column; justify-content: flex-end;">
            <h2 style="color: white; font-weight: 900; font-size: 32px; text-transform: uppercase; margin: 0; letter-spacing: -0.5px; line-height: 1.1; text-shadow: 0 2px 10px rgba(0,0,0,0.5);"><?php echo htmlentities($result['nama_merek'] . ' ' . $result['nama_mobil']);?></h2>
            <span style="font-size: 11px; font-weight: 800; color: var(--industrial-gold); letter-spacing: 2px; text-transform: uppercase; margin-top: 8px; text-shadow: 0 1px 5px rgba(0,0,0,0.5); display: flex; align-items: center; gap: 8px;">
              <i class="fa fa-shield"></i> SPESIFIKASI OPERASIONAL SITE &bull; PATUH STANDAR KESELAMATAN HSE
            </span>
          </div>
        </div>
        
        <!-- Gallery Thumbnails (4 items) -->
        <div style="display: flex; gap: 15px; margin-top: 15px;">
          <?php 
          $images = ['image1', 'image2', 'image3', 'image4'];
          $all_images = [];
          foreach ($images as $img_col) {
            if (!empty($result[$img_col])) {
              $all_images[] = $result[$img_col];
            }
          }
          if (!empty($result['image5'])) {
            $all_images[] = $result['image5'];
          }
          
          $max_visible = 4;
          $total_images = count($all_images);
          for ($i = 0; $i < min($total_images, $max_visible); $i++) {
            $is_last = ($i === $max_visible - 1 && $total_images > $max_visible);
            $rem_count = $total_images - $max_visible;
            ?>
            <div class="thumbnail-wrapper" onclick="switchMainImage('admin/img/vehicleimages/<?php echo $all_images[$i]; ?>', this)" style="position: relative; flex: 1; aspect-ratio: 4/3; border-radius: 8px; overflow: hidden; border: 2px solid <?php echo ($i === 0) ? 'var(--industrial-gold)' : 'rgba(255,255,255,0.08)'; ?>; cursor: pointer; transition: var(--transition-smooth); background-color: #0c101a;">
              <img src="admin/img/vehicleimages/<?php echo $all_images[$i]; ?>" style="width: 100%; height: 100%; object-fit: cover;" alt="thumbnail">
              <?php if ($is_last) { ?>
                <div style="position: absolute; inset: 0; background: rgba(12, 16, 26, 0.8); display: flex; align-items: center; justify-content: center; color: white; font-weight: 800; font-size: 16px;">
                  +<?php echo $rem_count + 1; ?>
                </div>
              <?php } ?>
            </div>
            <?php
          }
          ?>
        </div>
        
        <!-- Nested Row for Specifications and Capabilities under Thumbnails to fill the vertical gap -->
        <div class="row" style="margin-top: 30px; display: flex; flex-wrap: wrap; margin-left: -10px; margin-right: -10px;">
          
          <!-- Nested Left Column: Spesifikasi Teknis -->
          <div class="col-sm-6" style="padding: 0 10px; margin-bottom: 25px;">
            <h3 style="color: white; font-weight: 900; font-size: 15px; text-transform: uppercase; border-left: 3px solid var(--industrial-gold); padding-left: 10px; margin: 0 0 15px; letter-spacing: -0.2px;">SPESIFIKASI TEKNIS</h3>
            <div style="background-color: var(--industrial-gray); border-radius: 10px; overflow: hidden; border: 1px solid rgba(255, 255, 255, 0.08); box-shadow: 0 5px 20px rgba(0,0,0,0.15);">
              <table style="width: 100%; border-collapse: collapse;">
                <tbody>
                  <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.06);">
                    <td style="padding: 12px 16px; font-weight: 700; color: #a1a1aa; width: 35%; font-size: 12px;">MESIN</td>
                    <td style="padding: 12px 16px; font-weight: 800; color: white; font-size: 12px;"><?php echo htmlentities($result['bb']); ?> - 2.5L / Setara</td>
                  </tr>
                  <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.06);">
                    <td style="padding: 12px 16px; font-weight: 700; color: #a1a1aa; font-size: 12px;">SISTEM</td>
                    <td style="padding: 12px 16px; font-weight: 800; color: white; font-size: 12px;">4x4 Site-Ready</td>
                  </tr>
                  <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.06);">
                    <td style="padding: 12px 16px; font-weight: 700; color: #a1a1aa; font-size: 12px;">KAPASITAS</td>
                    <td style="padding: 12px 16px; font-weight: 800; color: white; font-size: 12px;"><?php echo htmlentities($result['seating']); ?> Seats</td>
                  </tr>
                  <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.06);">
                    <td style="padding: 12px 16px; font-weight: 700; color: #a1a1aa; font-size: 12px;">SAFETY</td>
                    <td style="padding: 12px 16px; font-weight: 800; color: white; font-size: 12px;">ROPS &amp; IVMS</td>
                  </tr>
                  <tr>
                    <td style="padding: 12px 16px; font-weight: 700; color: #a1a1aa; font-size: 12px;">TANGKI BBM</td>
                    <td style="padding: 12px 16px; font-weight: 800; color: white; font-size: 12px;">75 Litres</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Nested Right Column: Keandalan Operasional -->
          <div class="col-sm-6" style="padding: 0 10px; margin-bottom: 25px;">
            <h3 style="color: white; font-weight: 900; font-size: 15px; text-transform: uppercase; border-left: 3px solid var(--industrial-gold); padding-left: 10px; margin: 0 0 15px; letter-spacing: -0.2px;">KEANDALAN OPERASIONAL</h3>
            <div style="display: flex; flex-direction: column; gap: 10px;">
              
              <!-- HSE COMPLIANT -->
              <div class="capability-card" style="background-color: var(--industrial-gray); border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.06); padding: 12px 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); display: flex; align-items: flex-start; gap: 12px;">
                <div style="background-color: rgba(245, 158, 11, 0.08); border: 1.5px solid var(--industrial-gold); border-radius: 6px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                   <i class="fa fa-check-square-o" style="font-size: 14px; color: var(--industrial-gold);"></i>
                </div>
                <div>
                  <h4 style="color: white; font-weight: 800; font-size: 11px; text-transform: uppercase; margin: 0 0 4px; letter-spacing: 0.5px;">STANDAR SAFETY HSE</h4>
                  <p style="color: #94a3b8; font-size: 10px; font-weight: 600; margin: 0; line-height: 1.4;">ROPS, pita reflektif high-vis, APAR, emergency stop.</p>
                </div>
              </div>
              
              <!-- MINING READY SPEC -->
              <div class="capability-card" style="background-color: var(--industrial-gray); border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.06); padding: 12px 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); display: flex; align-items: flex-start; gap: 12px;">
                <div style="background-color: rgba(245, 158, 11, 0.08); border: 1.5px solid var(--industrial-gold); border-radius: 6px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                  <i class="fa fa-users" style="font-size: 13px; color: var(--industrial-gold);"></i>
                </div>
                <div>
                  <h4 style="color: white; font-weight: 800; font-size: 11px; text-transform: uppercase; margin: 0 0 4px; letter-spacing: 0.5px;">SPESIFIKASI TAMBANG</h4>
                  <p style="color: #94a3b8; font-size: 10px; font-weight: 600; margin: 0; line-height: 1.4;">Bullbar, radio UHF/VHF, ban tapak kasar, suspensi HD.</p>
                </div>
              </div>

              <!-- 24/7 SUPPORT -->
              <div class="capability-card" style="background-color: var(--industrial-gray); border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.06); padding: 12px 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); display: flex; align-items: flex-start; gap: 12px;">
                <div style="background-color: rgba(245, 158, 11, 0.08); border: 1.5px solid var(--industrial-gold); border-radius: 6px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                  <i class="fa fa-cogs" style="font-size: 14px; color: var(--industrial-gold);"></i>
                </div>
                <div>
                  <h4 style="color: white; font-weight: 800; font-size: 11px; text-transform: uppercase; margin: 0 0 4px; letter-spacing: 0.5px;">SUPPORT TEKNIS 24/7</h4>
                  <p style="color: #94a3b8; font-size: 10px; font-weight: 600; margin: 0; line-height: 1.4;">Pemeliharaan darurat langsung di remote site dengan cepat.</p>
                </div>
              </div>
              
            </div>
          </div>

        </div>
      </div>
      
      <!-- RIGHT COLUMN: B2B Quote Form Card & Hotline (col-md-5) -->
      <div class="col-md-5" style="padding: 0 15px; margin-bottom: 30px;">
        
        <?php 
        // Hitung total unit yang tersedia untuk tipe mobil ini dan tahun ini
        $nama_merek = $result['nama_merek'];
        $nama_mobil = $result['nama_mobil'];
        $tahun = $result['tahun'];
        $sqlCount = "SELECT COUNT(id_mobil) as total_units FROM mobil m JOIN merek mk ON mk.id_merek = m.id_merek WHERE mk.nama_merek = '$nama_merek' AND m.nama_mobil = '$nama_mobil' AND m.tahun = '$tahun' AND m.status_kendaraan='available'";
        $qCount = mysqli_query($koneksidb, $sqlCount);
        $resCount = mysqli_fetch_assoc($qCount);
        $max_units = $resCount['total_units'] ? $resCount['total_units'] : 1;
        $group_name_base = $nama_merek . " " . $nama_mobil;
        $group_name = $group_name_base . " (" . $tahun . ")";
        ?>
        
        <?php if (isset($_SESSION['ulogin']) && $_SESSION['ulogin']) { ?>
          <!-- Embedded Booking Form Card with Real-time Price Auto-calculation -->
          <div class="shz-actions-card" style="background-color: var(--industrial-gray); border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.08); padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); margin-bottom: 20px;">
            <h3 style="color: white; font-weight: 900; font-size: 20px; text-transform: uppercase; margin: 0 0 5px; letter-spacing: -0.5px; display: flex; align-items: center; gap: 10px;">
              <i class="fa fa-car" style="color: var(--industrial-gold);"></i> OPSI SEWA KENDARAAN
            </h3>
            <p style="color: #94a3b8; font-size: 12px; font-weight: 600; margin: 0 0 25px; line-height: 1.4;">Tambahkan kendaraan ini ke keranjang sewa B2B Anda.</p>
            
            <button class="btn-add-cart" onclick="addToCart('<?php echo addslashes($group_name); ?>', '<?php echo addslashes($nama_merek); ?>', '<?php echo addslashes($nama_mobil); ?>', <?php echo $result['harga']; ?>, <?php echo $max_units; ?>, '<?php echo addslashes($result['image1']); ?>', <?php echo $vhid; ?>, '<?php echo addslashes($tahun); ?>')" style="width: 100%; background: var(--industrial-gold); color: #0c101a; font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; padding: 15px; border-radius: 6px; border: none; cursor: pointer; transition: var(--transition-smooth); display: block;">
              <i class="fa fa-plus"></i> Tambah ke Pesanan
            </button>
            
            <!-- Think twice: B2B Quote path remains accessible even after user logs in -->
            <a href="corporate-quote.php?vhid=<?php echo $vhid;?>" class="btn-quote-shz" style="padding: 13px !important; font-size: 13px !important; border-radius: 6px !important; font-weight: 800 !important; letter-spacing: 0.5px; margin-top: 15px !important; text-decoration: none; display: flex; align-items: center; justify-content: center; width: 100%; height: 48px; border: 2px solid var(--industrial-gold) !important; color: var(--industrial-gold) !important; background: transparent !important;">
              <i class="fa fa-file-text-o" style="font-size: 13px;"></i> &nbsp;FORM PENAWARAN B2B
            </a>
          </div>
          
          <!-- Shared Cart UI Component -->
          <div style="margin-bottom: 30px;">
            <?php include('includes/cart_ui.php'); ?>
          </div>
            <?php include('includes/cart_script.php'); ?>
        <?php } else { ?>
          <!-- Guest User: Sleek B2B Actions Card -->
          <div class="shz-actions-card" style="background-color: var(--industrial-gray); border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.08); padding: 25px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); margin-bottom: 25px; display: flex; flex-direction: column; gap: 15px;">
            <span style="font-size: 11px; font-weight: 800; color: #a1a1aa; letter-spacing: 1px; text-transform: uppercase; border-bottom: 1px solid rgba(255, 255, 255, 0.06); padding-bottom: 8px; display: block; margin-bottom: 5px;">
              <i class="fa fa-cogs" style="color: var(--industrial-gold);"></i> OPSI TRANSAKSI ARMADA
            </span>
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
              <div style="flex: 1; min-width: 140px;">
                <a href="#loginform" class="btn-rent-shz" data-toggle="modal" data-dismiss="modal" style="padding: 12px !important; font-size: 11px !important; border-radius: 6px !important; font-weight: 800 !important; letter-spacing: 0.5px; text-decoration: none; height: 44px; display: flex; align-items: center; justify-content: center; width: 100%;">LOGIN UNTUK SEWA &nbsp;<i class="fa fa-lock" style="font-size: 11px;"></i></a>
              </div>
              <div style="flex: 1; min-width: 140px;">
                <a href="corporate-quote.php?vhid=<?php echo $vhid;?>" class="btn-quote-shz" style="padding: 11px !important; font-size: 11px !important; border-radius: 6px !important; font-weight: 800 !important; letter-spacing: 0.5px; margin-top: 0 !important; text-decoration: none; height: 44px; display: flex; align-items: center; justify-content: center; width: 100%;"><i class="fa fa-file-text-o" style="font-size: 11px;"></i> &nbsp;FORM PENAWARAN</a>
              </div>
            </div>
            <div style="background: rgba(245, 158, 11, 0.05); border: 1px solid rgba(245, 158, 11, 0.15); border-radius: 8px; padding: 12px; display: flex; align-items: center; gap: 10px;">
              <i class="fa fa-lock" style="color: var(--industrial-gold); font-size: 14px;"></i>
              <span style="color: #94a3b8; font-size: 11px; font-weight: 600; line-height: 1.4;">
                Silakan login sebagai mitra perusahaan untuk mengakses formulir sewa instan di halaman ini.
              </span>
            </div>
          </div>
        <?php } ?>
        

      </div>
    </div>

    <!-- ROW 3: DESKRIPSI LENGKAP & AKSESORIS KESELAMATAN (Full Width) -->
    <div class="row">
      <div class="col-xs-12" style="padding: 0 15px; margin-bottom: 40px;">
        <div style="background-color: var(--industrial-gray); border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.06); padding: 35px; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
          <h3 style="color: white; font-weight: 900; font-size: 20px; text-transform: uppercase; border-left: 4px solid var(--industrial-gold); padding-left: 15px; margin: 0 0 20px; letter-spacing: -0.5px;">DESKRIPSI OPERASIONAL</h3>
          <p style="color: #cbd5e1; font-size: 14px; line-height: 1.8; margin-bottom: 35px; text-align: justify;"><?php echo htmlentities($result['deskripsi']);?></p>
          
          <h3 style="color: white; font-weight: 900; font-size: 20px; text-transform: uppercase; border-left: 4px solid var(--industrial-gold); padding-left: 15px; margin: 0 0 25px; letter-spacing: -0.5px;">AKSESORIS &amp; FITUR KESELAMATAN</h3>
          <div style="display: flex; flex-wrap: wrap; gap: 15px;">
            <?php 
            $features = [
              'Air Conditioner' => ['AC Penyejuk Udara', $result['AirConditioner']],
              'AntiLock Braking System' => ['Rem ABS (Anti-lock Brake)', $result['AntiLockBrakingSystem']],
              'Power Steering' => ['Kemudi Power Steering', $result['PowerSteering']],
              'Power Windows' => ['Jendela Elektrik (Power Windows)', $result['PowerWindows']],
              'CD Player' => ['Multimedia & CD Player', $result['CDPlayer']],
              'Leather Seats' => ['Kursi Berbalut Kulit Premium', $result['LeatherSeats']],
              'Central Locking' => ['Pengunci Pintu Sentral', $result['CentralLocking']],
              'Power Door Locks' => ['Pengunci Pintu Elektrik', $result['PowerDoorLocks']],
              'Brake Assist' => ['Bantuan Rem Darurat (Brake Assist)', $result['BrakeAssist']],
              'Driver Airbag' => ['Airbag Pengemudi', $result['DriverAirbag']],
              'Passenger Airbag' => ['Airbag Penumpang Depan', $result['PassengerAirbag']],
              'Crash Sensor' => ['Sensor Tabrakan Keselamatan', $result['CrashSensor']]
            ];
            foreach ($features as $name => $val_arr) {
              $indonesia_name = $val_arr[0];
              $val = $val_arr[1];
            ?>
              <div class="spec-pill" style="flex: 1 1 calc(25% - 15px); min-width: 250px; background: #0c101a; border-radius: 8px; padding: 15px 20px; display: flex; align-items: center; justify-content: space-between; border: 1px solid rgba(255,255,255,0.06);">
                <span style="font-weight: 700; color: white; font-size: 13px; letter-spacing: 0.5px;"><?php echo $indonesia_name; ?></span>
                <span><?php echo ($val == 1) ? '<i class="fa fa-check-circle" style="color: #22c55e; font-size: 18px;"></i>' : '<i class="fa fa-times-circle" style="color: #ef4444; font-size: 18px;"></i>'; ?></span>
              </div>
            <?php } ?>
          </div>
        </div>
      </div>
    </div>

    <!-- JavaScript function to dynamically switch main image in gallery & calculate live totals -->
    <script>
    function switchMainImage(imgSrc, thumbElement) {
      const mainImg = document.getElementById('mainVehicleImage');
      mainImg.style.opacity = '0';
      setTimeout(() => {
        mainImg.src = imgSrc;
        mainImg.style.opacity = '1';
      }, 150);
      
      const thumbnails = document.querySelectorAll('.thumbnail-wrapper');
      thumbnails.forEach(thumb => {
        thumb.style.borderColor = 'rgba(255,255,255,0.08)';
      });
      thumbElement.style.borderColor = 'var(--industrial-gold)';
    }
    </script>
<?php }} ?>
    

    
  </div>
</section>
<!--/Listing-detail--> 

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

<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script> 
<script src="assets/js/interface.js"></script> 
<script src="assets/switcher/js/switcher.js"></script>
<script src="assets/js/bootstrap-slider.min.js"></script> 
<script src="assets/js/slick.min.js"></script> 
<script src="assets/js/owl.carousel.min.js"></script>

</body>
</html>