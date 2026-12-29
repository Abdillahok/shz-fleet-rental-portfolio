<?php
session_start();
error_reporting(0);
include('includes/config.php');
?>

<!DOCTYPE HTML>
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="keywords" content="">
<meta name="description" content="">
<title>Rental Mobil | Tentang Kami</title>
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
<link href="https://fonts.googleapis.com/css?family=Lato:300,400,700,900" rel="stylesheet">
</head>
<body>
<!-- Start Switcher -->
<?php include('includes/colorswitcher.php');?>
<!-- /Switcher -->  
        
<!--Header-->
<?php include('includes/header.php');?>
<?php 
$pagetype=isset($_GET['type']) ? mysqli_real_escape_string($koneksidb, $_GET['type']) : '';
$sql = "SELECT * from tblpages where type='$pagetype'";
$query = mysqli_query($koneksidb,$sql);
if(mysqli_num_rows($query)>=1){
while($results = mysqli_fetch_array($query))
{ ?>
<section class="page-header aboutus_page">
  <div class="container">
    <div class="page-header_wrap">
      <div class="page-heading">
        <h1><?php   echo htmlentities($results['PageName']); ?></h1>
      </div>
      <ul class="coustom-breadcrumb">
        <li><a href="#">Home</a></li>
        <li><?php   echo htmlentities($results['PageName']); ?></li>
      </ul>
    </div>
  </div>
  <!-- Dark Overlay-->
  <div class="dark-overlay"></div>
</section>
<section class="about_us section-padding" style="background-color: #f8fafc; padding: 60px 0;">
  <div class="container">
    <div class="section-header text-center" style="margin-bottom: 40px;">
      <h2 style="color: #0f172a; font-weight: 900; font-size: 28px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 3px solid #eab308; display: inline-block; padding-bottom: 8px; margin-bottom: 25px;"><?php echo htmlentities($results['PageName']); ?></h2>
      
      <?php
      $detail_content = $results['detail'];
      if ($pagetype === 'privacy') {
          $detail_content = '
          <div style="text-align: left; max-width: 800px; margin: 0 auto; padding: 25px; background: white; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); color: #334155; line-height: 1.8; font-size: 14px;">
              <p style="font-size: 15px; margin-bottom: 25px; color: #475569;">Selamat datang di portal kebijakan privasi <strong>CV. Setia Hati Zikir</strong>. Kami berkomitmen untuk melindungi informasi pribadi Anda, baik sebagai penyewa individu (B2C) maupun mitra korporasi/perusahaan (B2B) selama menggunakan jasa sewa armada industri dan pertambangan kami.</p>
              
              <h4 style="color: #0f172a; font-weight: 800; margin-top: 30px; font-size: 16px; border-left: 4px solid #eab308; padding-left: 12px; text-transform: uppercase; letter-spacing: 0.5px;">1. Informasi yang Kami Kumpulkan</h4>
              <p>Kami mengumpulkan data yang diperlukan guna menunjang legalitas dan keselamatan mobilisasi unit di lapangan, antara lain:</p>
              <ul style="padding-left: 20px; margin-bottom: 20px; list-style-type: square;">
                  <li><strong>Mitra Perusahaan (B2B):</strong> Nama perusahaan, bidang usaha, NPWP, SIUP, alamat kantor, nama Penanggung Jawab (PIC), email kerja, dan nomor kontak aktif.</li>
                  <li><strong>Penyewa Individu (B2C):</strong> Nama lengkap, nomor telepon, alamat domisili, foto Kartu Tanda Penduduk (KTP), Kartu Keluarga (KK), dan Surat Izin Mengemudi (SIM).</li>
                  <li><strong>Data Kendaraan & Telemetri:</strong> Data GPS tracker pada unit armada demi memantau lokasi real-time dan menjaga standar keselamatan kerja di area proyek remote site.</li>
              </ul>

              <h4 style="color: #0f172a; font-weight: 800; margin-top: 30px; font-size: 16px; border-left: 4px solid #eab308; padding-left: 12px; text-transform: uppercase; letter-spacing: 0.5px;">2. Penggunaan Informasi Anda</h4>
              <p>Data yang Anda berikan hanya akan digunakan untuk kepentingan operasional sewa, seperti:</p>
              <ul style="padding-left: 20px; margin-bottom: 20px; list-style-type: square;">
                  <li>Memverifikasi identitas penyewa guna menghindari penyalahgunaan armada.</li>
                  <li>Menyusun dokumen Surat Perjanjian sewa armada resmi.</li>
                  <li>Koordinasi pengiriman unit (Mob Demob) ke lokasi proyek atau remote site Anda.</li>
                  <li>Menghubungi PIC atau penyewa dalam keadaan darurat terkait unit di lapangan.</li>
              </ul>

              <h4 style="color: #0f172a; font-weight: 800; margin-top: 30px; font-size: 16px; border-left: 4px solid #eab308; padding-left: 12px; text-transform: uppercase; letter-spacing: 0.5px;">3. Perlindungan & Kerahasiaan Data</h4>
              <p>Kami menerapkan standar keamanan enkripsi digital untuk melindungi berkas sensitif Anda (seperti dokumen KTP, SIM, NPWP, SIUP) yang diunggah ke dalam portal kami. Berkas tersebut disimpan secara ketat di server internal kami dan <strong>tidak akan pernah dijual, disebarluaskan, atau diserahkan kepada pihak ketiga mana pun</strong> tanpa persetujuan tertulis dari Anda, kecuali jika diwajibkan oleh hukum negara yang berlaku.</p>

              <h4 style="color: #0f172a; font-weight: 800; margin-top: 30px; font-size: 16px; border-left: 4px solid #eab308; padding-left: 12px; text-transform: uppercase; letter-spacing: 0.5px;">4. Hak Akses Pelanggan</h4>
              <p>Anda berhak memperbarui informasi profil akun, mengganti berkas dokumen syarat yang kedaluwarsa, atau menghapusnya kapan saja melalui dasbor portal pelanggan kami yang telah terintegrasi.</p>
          </div>
          ';
      } else if ($pagetype === 'terms') {
          $detail_content = '
          <div style="text-align: left; max-width: 800px; margin: 0 auto; padding: 25px; background: white; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); color: #334155; line-height: 1.8; font-size: 14px;">
              <p style="font-size: 15px; margin-bottom: 25px; color: #475569;">Terima kasih telah memercayakan kebutuhan armada Anda kepada <strong>CV. Setia Hati Zikir</strong>. Berikut adalah syarat dan ketentuan resmi penyewaan armada industri dan retail pertambangan kami:</p>
              
              <h4 style="color: #0f172a; font-weight: 800; margin-top: 30px; font-size: 16px; border-left: 4px solid #eab308; padding-left: 12px; text-transform: uppercase; letter-spacing: 0.5px;">1. Batasan Usia & Legalitas Pengemudi</h4>
              <ul style="padding-left: 20px; margin-bottom: 20px; list-style-type: square;">
                  <li>Pengemudi wajib memiliki usia antara <strong>21 hingga 65 tahun</strong> untuk kategori mobil standar/proyek, dan minimal <strong>25 tahun</strong> untuk kategori mobil mewah.</li>
                  <li>Pengemudi wajib memiliki Surat Izin Mengemudi (SIM) nasional Indonesia yang masih aktif sesuai dengan kelas kendaraan yang disewa.</li>
              </ul>

              <h4 style="color: #0f172a; font-weight: 800; margin-top: 30px; font-size: 16px; border-left: 4px solid #eab308; padding-left: 12px; text-transform: uppercase; letter-spacing: 0.5px;">2. Ketentuan Durasi Sewa</h4>
              <ul style="padding-left: 20px; margin-bottom: 20px; list-style-type: square;">
                  <li>Jangka waktu pemesanan sewa armada instan minimal adalah <strong>30 hari (1 bulan)</strong>. Pemesanan di bawah 30 hari tidak dapat diproses oleh sistem.</li>
                  <li>Perpanjangan masa sewa wajib dikonfirmasikan paling lambat <strong>3 hari sebelum masa sewa berakhir</strong> guna memastikan ketersediaan unit.</li>
              </ul>

              <h4 style="color: #0f172a; font-weight: 800; margin-top: 30px; font-size: 16px; border-left: 4px solid #eab308; padding-left: 12px; text-transform: uppercase; letter-spacing: 0.5px;">3. Tanggung Jawab Operasional Armada</h4>
              <ul style="padding-left: 20px; margin-bottom: 20px; list-style-type: square;">
                  <li>Penyewa bertanggung jawab penuh atas pemeliharaan rutin harian (seperti cek oli, air radiator, tekanan ban) selama unit berada di area penyewa.</li>
                  <li>Dilarang keras meninggalkan STNK, kunci kontak, karcis parkir, atau barang berharga lainnya di dalam armada saat dalam keadaan terparkir.</li>
                  <li>Unit sewa dilarang keras dipindahtangankan, digadaikan, disewakan kembali kepada pihak ketiga, atau digunakan untuk kegiatan ilegal/melanggar hukum.</li>
              </ul>

              <h4 style="color: #0f172a; font-weight: 800; margin-top: 30px; font-size: 16px; border-left: 4px solid #eab308; padding-left: 12px; text-transform: uppercase; letter-spacing: 0.5px;">4. Klaim Kerusakan & Asuransi</h4>
              <ul style="padding-left: 20px; margin-bottom: 20px; list-style-type: square;">
                  <li>Seluruh unit kami telah dilindungi oleh asuransi komparatif. Namun, kecelakaan atau kerusakan yang diakibatkan oleh kelalaian disengaja oleh penyewa tetap menjadi tanggung jawab penuh pihak penyewa.</li>
                  <li>Penyewa diwajibkan menyerahkan dana deposit sebagai jaminan asuransi klaim kerusakan yang akan dikembalikan secara utuh pada akhir masa sewa jika tidak ada insiden.</li>
              </ul>
          </div>
          ';
      }
      ?>

      <div class="page-details-box">
          <?php echo $detail_content; ?>
      </div>
    </div>
   <?php } }?>
  </div>
</section>
<!-- /About-us--> 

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
<!--/Forgot-password-Form --> 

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

<!-- Mirrored from themes.webmasterdriver.net/carforyou/demo/about-us.html by HTTrack Website Copier/3.x [XR&CO'2014], Fri, 16 Jun 2017 07:26:12 GMT -->
</html>