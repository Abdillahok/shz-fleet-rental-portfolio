<?php 
session_start();
include('includes/config.php');
include('includes/format_rupiah.php');
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Form Kirim Pesan Handler
$message_status = "";
if(isset($_POST['send_message'])) {
  $nama = trim($_POST['nama_lengkap']);
  $email = trim($_POST['email']);
  $telp = trim($_POST['no_telp']);
  $pesan = trim($_POST['pesan']);
  $status = 0; // Unread

  $stmt = $koneksidb->prepare("INSERT INTO contactus (nama_visit, email_visit, telp_visit, pesan, status) VALUES (?, ?, ?, ?, ?)");
  $stmt->bind_param("ssssi", $nama, $email, $telp, $pesan, $status);
  if($stmt->execute()) {
    $message_status = "success";
  } else {
    $message_status = "error";
  }
  $stmt->close();
}
?>

<!DOCTYPE HTML>
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="keywords" content="rental tangki air Balikpapan, sewa dump truck tambang, sewa vacuum tank migas, sewa double cabin 4x4, CV Setia Hati Zikir">
<meta name="description" content="CV. Setia Hati Zikir - Penyedia layanan rental armada khusus bersertifikasi industri untuk sektor migas, tambang, dan proyek site logistik di Balikpapan & Kalimantan Timur.">
<title>CV. Setia Hati Zikir - Rental Armada Tambang & Migas</title>
<!--Bootstrap -->
<link rel="stylesheet" href="assets/css/bootstrap.min.css" type="text/css">
<link rel="stylesheet" href="assets/css/style.css" type="text/css">
<link rel="stylesheet" href="assets/css/owl.carousel.css" type="text/css">
<link rel="stylesheet" href="assets/css/owl.transitions.css" type="text/css">
<link href="assets/css/slick.css" rel="stylesheet">
<link href="assets/css/bootstrap-slider.min.css" rel="stylesheet">
<link href="assets/css/font-awesome.min.css" rel="stylesheet">
<link rel="shortcut icon" href="assets/images/shz.jpeg">
<link href="https://fonts.googleapis.com/css?family=Lato:300,400,700,900" rel="stylesheet"> 
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">


    <link href="assets/css/index.css" rel="stylesheet" />
</head>
<body>

<!-- Header-->
<?php include('includes/header.php');?>
<!-- /Header --> 

<!-- Hero Banner Slideshow -->
<section id="banner" class="banner-section" style="position: relative; padding: 220px 0; overflow: hidden; background-color: #0c101a;">
  <!-- Slide Backgrounds with linear-gradient overlays -->
  <div class="banner-slide active" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(rgba(12, 16, 26, 0.55), rgba(12, 16, 26, 0.65)), url('assets/images/shz_hero_hilux.png') no-repeat center center / cover; opacity: 1; transition: opacity 1.2s ease-in-out; z-index: 1;"></div>
  <div class="banner-slide" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(rgba(12, 16, 26, 0.55), rgba(12, 16, 26, 0.65)), url('assets/images/shz_hero_mining_truck.png') no-repeat center center / cover; opacity: 0; transition: opacity 1.2s ease-in-out; z-index: 1;"></div>
  <div class="banner-slide" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(rgba(12, 16, 26, 0.55), rgba(12, 16, 26, 0.65)), url('assets/images/shz_hero_water_tank.png') no-repeat center center / cover; opacity: 0; transition: opacity 1.2s ease-in-out; z-index: 1;"></div>
  <div class="banner-slide" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(rgba(12, 16, 26, 0.55), rgba(12, 16, 26, 0.65)), url('assets/images/shz_hero_triton.png') no-repeat center center / cover; opacity: 0; transition: opacity 1.2s ease-in-out; z-index: 1;"></div>

  <div class="container" style="max-width: 1200px; position: relative; z-index: 2;">
    <div class="row">
      <div class="col-md-9">
        <div class="banner_content" style="color: white; font-family: 'Inter', sans-serif;">
          <span style="background-color: var(--industrial-gold); color: #121824; font-weight: 800; font-size: 11px; text-transform: uppercase; padding: 6px 12px; border-radius: 4px; letter-spacing: 1px; display: inline-block; margin-bottom: 20px;">AYO SEWA SEKARANG!!!</span>
          <h1 style="font-weight: 900; font-size: 56px; margin-top: 5px; margin-bottom: 20px; line-height: 1.15; text-shadow: 2px 2px 12px rgba(0,0,0,0.6); letter-spacing: -0.5px; color: white;">
            Solusi Transportasi Tangguh untuk Industri Migas & Tambang
          </h1>
          <p style="font-size: 18px; color: rgba(255,255,255,0.9); margin-bottom: 40px; line-height: 1.6; max-width: 700px; font-weight: 500;">
            Penyediaan armada. Menjamin uptime operasional di medan tangguh.
          </p>
          <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <a href="car-listing.php" class="btn btn-shz-amber" style="padding: 16px 36px !important; letter-spacing: 0.5px !important;">LIHAT ARMADA</a>
            <a href="#contact" class="btn btn-shz-outline" style="padding: 15px 36px !important; letter-spacing: 0.5px !important;">HUBUNGI KAMI</a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Carousel dots matching mockup -->
  <div class="premium-slider-indicator">
    <span class="carousel-dot active" onclick="setSlide(0)"></span>
    <span class="carousel-dot" onclick="setSlide(1)"></span>
    <span class="carousel-dot" onclick="setSlide(2)"></span>
    <span class="carousel-dot" onclick="setSlide(3)"></span>
  </div>
</section>
<!-- /Banners --> 

<!-- Section: Dipercaya Oleh -->
<section class="b2b-mesh-section" style="padding: 100px 0 80px; color: white;">
  <div class="container" style="max-width: 1200px;">
    <div class="text-center" style="margin-bottom: 60px;">
      <h2 style="font-weight: 900; color: white; font-size: 34px; text-transform: uppercase; letter-spacing: 0.5px; display: inline-block; border-bottom: 3px solid var(--industrial-gold); padding-bottom: 12px;">DIPERCAYA OLEH MITRA INDUSTRI</h2>
    </div>

    <div class="row">
      <div class="col-md-4" style="margin-bottom: 30px;">
        <div class="glass-b2b-card" style="text-align: center;">
          <div style="font-size: 36px; color: var(--industrial-gold); margin-bottom: 22px;"><i class="fa fa-industry"></i></div>
          <h4 style="font-weight: 800; font-size: 17px; margin-bottom: 12px; color: white; letter-spacing: 0.2px;">PT. Expan Petrogas Intranusa</h4>
          <p style="color: #94a3b8; font-size: 14px; line-height: 1.65; margin: 0;">
            Mitra operasi pengeboran (Drilling) — penyediaan armada dan tenaga kerja lapangan.
          </p>
        </div>
      </div>
      <div class="col-md-4" style="margin-bottom: 30px;">
        <div class="glass-b2b-card" style="text-align: center;">
          <div style="font-size: 36px; color: var(--industrial-gold); margin-bottom: 22px;"><i class="fa fa-cog"></i></div>
          <h4 style="font-weight: 800; font-size: 17px; margin-bottom: 12px; color: white; letter-spacing: 0.2px;">RIG APEXINDO #10</h4>
          <p style="color: #94a3b8; font-size: 14px; line-height: 1.65; margin: 0;">
            Maintenance Rig — layanan rental armada di lokasi operasional.
          </p>
        </div>
      </div>
      <div class="col-md-4" style="margin-bottom: 30px;">
        <div class="glass-b2b-card" style="text-align: center;">
          <div style="font-size: 36px; color: var(--industrial-gold); margin-bottom: 22px;"><i class="fa fa-building"></i></div>
          <h4 style="font-weight: 800; font-size: 17px; margin-bottom: 12px; color: white; letter-spacing: 0.2px;">PT. Plumpang Raya Anugrah</h4>
          <p style="color: #94a3b8; font-size: 14px; line-height: 1.65; margin: 0;">
            Proyek operasional — penyediaan armada kendaraan lapangan.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Section: Armada Unggulan -->
<section style="background: radial-gradient(circle at 50% 0%, rgba(245, 158, 11, 0.1) 0%, rgba(11, 15, 23, 0) 50%), #0f1420; padding: 90px 0; color: white;">
  <div class="container" style="max-width: 1200px;">
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 50px; flex-wrap: wrap; gap: 20px;">
      <div>
        <h2 style="font-weight: 900; font-size: 32px; text-transform: uppercase; margin: 0; color: white; letter-spacing: -0.5px;">ARMADA UNGGULAN</h2>
        <p style="color: #94a3b8; font-size: 14px; margin-top: 5px; font-weight: 500;">Unit operasional dengan kualifikasi site ready.</p>
      </div>
      <a href="car-listing.php" style="color: var(--industrial-gold) !important; font-weight: 700; font-size: 14px; text-transform: uppercase; display: flex; align-items: center; gap: 8px;">Eksplor Semua Armada <i class="fa fa-arrow-right"></i></a>
    </div>

    <div class="row">
      <?php 
      // Ambil 3 kendaraan elite mockup dinamis dari database (ID 10, 11, 12)
      $stmt = $koneksidb->prepare("SELECT mobil.*, merek.* FROM mobil JOIN merek ON merek.id_merek = mobil.id_merek LIMIT 3");
      $stmt->execute();
      $query = $stmt->get_result();
      $badge_classes = ['AVAILABLE' => '#22c55e', 'SITE READY' => '#3b82f6', 'POPULER' => '#f59e0b'];
      $badges = ['AVAILABLE', 'SITE READY', 'POPULER'];
      $idx = 0;
      if($query->num_rows > 0) {
        while($results = $query->fetch_assoc()) {
          $badge_name = $badges[$idx % 3];
          $badge_color = $badge_classes[$badge_name];
          $idx++;
      ?>  
      <div class="col-md-4" style="margin-bottom: 35px;">
        <div class="creative-fleet-card">
          <div style="position: relative; overflow: hidden;">
            <a href="vehical-details.php?vhid=<?php echo htmlentities($results['id_mobil']);?>">
              <img src="admin/img/vehicleimages/<?php echo htmlentities($results['image1']);?>" class="img-responsive" alt="image" style="width: 100%; height: 210px; object-fit: cover;">
            </a>
            <span style="position: absolute; top: 15px; left: 15px; background-color: <?php echo $badge_color; ?>; color: white; font-weight: 800; font-size: 10px; padding: 4px 10px; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo $badge_name; ?></span>
          </div>
          <div style="padding: 25px; font-family: 'Inter', sans-serif;">
            <h4 style="margin: 0 0 15px; font-weight: 800; color: white; font-size: 18px; text-transform: uppercase; height: 22px; overflow: hidden; white-space: nowrap; text-overflow: ellipsis;">
              <?php echo htmlentities($results['nama_merek']);?> <?php echo htmlentities($results['nama_mobil']);?>
            </h4>
            
            <!-- Spec Boxes -->
            <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 25px;">
              <?php if($results['id_mobil'] == 10) { ?>
                <span class="spec-badge">ENGINE: 2.4L Diesel</span>
                <span class="spec-badge">DRIVE: 4WD Switch</span>
                <span class="spec-badge">SAFETY: Roll Cage</span>
              <?php } else if($results['id_mobil'] == 11) { ?>
                <span class="spec-badge">ENGINE: 2.5L Turbo</span>
                <span class="spec-badge">DRIVE: Super Select</span>
                <span class="spec-badge">PAYLOAD: 800-1100kg</span>
              <?php } else { ?>
                <span class="spec-badge">CAP: 18 Seats</span>
                <span class="spec-badge">DRIVE: Heavy 4x4</span>
                <span class="spec-badge">SAFETY: AC IVMS</span>
              <?php } ?>
            </div>

            <a href="vehical-details.php?vhid=<?php echo htmlentities($results['id_mobil']);?>" class="btn btn-shz-amber" style="padding: 12px !important; display: block !important; font-size: 13px !important;">BOOKING SEKARANG</a>
          </div>
        </div>
      </div>
      <?php 
        }
      }
      $stmt->close();
      ?>
    </div>
  </div>
</section>

<!-- Section: Komitmen Kami -->
<section style="background-color: #0c101a; padding: 90px 0; color: white;">
  <div class="container" style="max-width: 1200px;">
    <div class="row" style="display: flex; align-items: center; flex-wrap: wrap;">
      
      <!-- Left Column -->
      <div class="col-md-6" style="margin-bottom: 40px;">
        <h2 style="font-weight: 900; font-size: 32px; text-transform: uppercase; margin-bottom: 20px; color: white; letter-spacing: -0.5px;">KOMITMEN KAMI</h2>
        <p style="color: #94a3b8; font-size: 15px; line-height: 1.8; margin-bottom: 30px;">Sebagai penyedia solusi logistik industri, kami berkomitmen penuh untuk menghadirkan standar layanan tertinggi bagi setiap mitra kerja.</p>
        
        <div class="service-item">
          <div class="service-icon"><i class="fa fa-check-circle"></i></div>
          <div>
            <h4 style="font-weight: 800; font-size: 18px; color: white; margin: 0 0 8px;">Keselamatan Tanpa Kompromi</h4>
            <p style="color: #94a3b8; font-size: 14px; line-height: 1.6; margin: 0;">Seluruh armada memenuhi standar K3LH/HSE, dilengkapi APAR, P3K, GPS Tracking, dan IVMS sebagai prioritas utama.</p>
          </div>
        </div>
        
        <div class="service-item">
          <div class="service-icon"><i class="fa fa-refresh"></i></div>
          <div>
            <h4 style="font-weight: 800; font-size: 18px; color: white; margin: 0 0 8px;">Keandalan Operasional</h4>
            <p style="color: #94a3b8; font-size: 14px; line-height: 1.6; margin: 0;">Maintenance berkala dengan suku cadang orisinal, memastikan zero-breakdown dan minimnya downtime di lapangan.</p>
          </div>
        </div>
        
        <div class="service-item">
          <div class="service-icon"><i class="fa fa-users"></i></div>
          <div>
            <h4 style="font-weight: 800; font-size: 18px; color: white; margin: 0 0 8px;">SDM Pengemudi Bersertifikasi</h4>
            <p style="color: #94a3b8; font-size: 14px; line-height: 1.6; margin: 0;">Seluruh pengemudi memiliki SIM B1/B2 resmi dan sertifikasi keamanan industri, terlatih defensive driving.</p>
          </div>
        </div>
      </div>

      <!-- Right Column (Photo + Badge) -->
      <div class="col-md-6" style="margin-bottom: 40px; position: relative;">
        <div class="custom-skew-image-wrap">
          <img src="assets/images/shz_hero_hilux.png" class="img-responsive" alt="Komitmen Armada" style="width: 100%; object-fit: cover; height: 380px; transition: var(--transition-smooth);">
        </div>
        <div style="position: absolute; bottom: -20px; left: 20px; background-color: var(--industrial-gold); color: #121824; padding: 18px 25px; border-radius: 8px; box-shadow: 0 8px 20px rgba(245, 158, 11, 0.3); z-index: 5;">
          <span style="font-weight: 900; font-size: 28px; display: block; line-height: 1;">100%</span>
          <span style="font-weight: 800; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; display: block; margin-top: 3px; line-height: 1.2;">STANDAR HSE<br/>TERPENUHI</span>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- Section: Hubungi Kami & Kirim Pesan Form -->
<section id="contact" style="background-color: #0b0e16; padding: 90px 0; color: white;">
  <div class="container" style="max-width: 1200px;">
    <?php if($message_status == "success") { ?>
      <script>alert('Terima kasih! Pesan Anda berhasil dikirim, tim kami akan segera menghubungi Anda.');</script>
    <?php } else if($message_status == "error") { ?>
      <script>alert('Gagal mengirim pesan. Silakan coba kembali.');</script>
    <?php } ?>

    <?php 
    $sql_contact = "SELECT * from contactusinfo LIMIT 1";
    $query_contact = mysqli_query($koneksidb, $sql_contact);
    $contact_info = mysqli_fetch_assoc($query_contact);
    ?>

    <div class="row" style="display: flex; flex-wrap: wrap; align-items: flex-start;">
      <!-- Left Column (Hubungi Kami) -->
      <div class="col-md-6" style="margin-bottom: 40px; padding-right: 40px;">
        <h2 style="font-weight: 900; font-size: 32px; text-transform: uppercase; margin-bottom: 20px; color: white; letter-spacing: -0.5px;">HUBUNGI KAMI</h2>
        <p style="color: #94a3b8; font-size: 15px; line-height: 1.6; margin-bottom: 40px;">
          Hubungi layanan pelayanan armada kami untuk operasional bisnis Anda di seluruh wilayah operasional Migas & Tambang Indonesia.
        </p>

        <ul style="list-style: none; padding-left: 0; display: flex; flex-direction: column; gap: 20px; font-family: 'Inter', sans-serif;">
          <li style="display: flex; gap: 15px; align-items: flex-start;">
            <i class="fa fa-map-marker" style="color: var(--industrial-gold); font-size: 20px; margin-top: 4px;"></i>
            <div>
              <strong style="color: white; display: block; font-size: 14px; margin-bottom: 4px;">Kantor Operasional:</strong>
              <span style="color: #cbd5e1; font-size: 14px;"><?php echo htmlentities($contact_info['alamat_kami']); ?></span>
            </div>
          </li>
          <li style="display: flex; gap: 15px; align-items: flex-start;">
            <i class="fa fa-phone" style="color: var(--industrial-gold); font-size: 20px; margin-top: 4px;"></i>
            <div>
              <strong style="color: white; display: block; font-size: 14px; margin-bottom: 4px;">Hubungi Kerja Sama:</strong>
              <span style="color: #cbd5e1; font-size: 14px;"><?php echo htmlentities($contact_info['telp_kami']); ?></span>
            </div>
          </li>
          <li style="display: flex; gap: 15px; align-items: flex-start;">
            <i class="fa fa-envelope" style="color: var(--industrial-gold); font-size: 20px; margin-top: 4px;"></i>
            <div>
              <strong style="color: white; display: block; font-size: 14px; margin-bottom: 4px;">Surel Resmi:</strong>
              <span style="color: #cbd5e1; font-size: 14px;"><a href="mailto:<?php echo htmlentities($contact_info['email_kami']); ?>" style="color: #cbd5e1; text-decoration: none;"><?php echo htmlentities($contact_info['email_kami']); ?></a></span>
            </div>
          </li>
        </ul>

        <!-- Real Embedded Google Map for Jambi Office -->
        <div style="margin-top: 40px; border-radius: 10px; overflow: hidden; border: 1px solid rgba(255,255,255,0.08); height: 220px; background-color: #1a2232; box-shadow: 0 4px 15px rgba(0,0,0,0.3);">
          <iframe src="https://maps.google.com/maps?q=Perumahan%20Taman%20Pall%20Merah%20Indah%2C%20Jambi&t=&z=15&ie=UTF8&iwloc=&output=embed" width="100%" height="220" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
        </div>
      </div>

      <!-- Right Column (Kirim Pesan Form) -->
      <div class="col-md-6" style="margin-bottom: 40px;">
        <style>
          .shz-contact-card {
            background-color: white;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.4), 0 0 15px rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.2) !important;
            position: relative;
            overflow: hidden;
            animation: shzContactCardGlow 4s ease-in-out infinite alternate;
          }
          .shz-contact-border-glow {
            position: absolute;
            inset: -1px;
            border-radius: 12px;
            padding: 3px;
            background: linear-gradient(135deg, #f59e0b, #fbbf24, #d97706, #fbbf24, #f59e0b);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            pointer-events: none;
            opacity: 1;
            z-index: 1;
            animation: shzContactBorderRotate 3s linear infinite;
          }
          @keyframes shzContactBorderRotate {
            0% { filter: hue-rotate(0deg); }
            100% { filter: hue-rotate(360deg); }
          }
          @keyframes shzContactCardGlow {
            0% {
              box-shadow: 0 10px 30px rgba(0,0,0,0.4), 0 0 10px rgba(245, 158, 11, 0.15);
              border-color: rgba(245, 158, 11, 0.25) !important;
            }
            100% {
              box-shadow: 0 10px 35px rgba(0,0,0,0.45), 0 0 25px rgba(245, 158, 11, 0.5);
              border-color: rgba(245, 158, 11, 0.7) !important;
            }
          }
        </style>
        <div class="shz-contact-card">
          <div class="shz-contact-border-glow"></div>
          <h3 style="font-weight: 800; font-size: 22px; color: #0c101a; margin: 0 0 25px; text-transform: uppercase; letter-spacing: -0.5px; position: relative; z-index: 2;">KIRIM PESAN</h3>
          
          <form method="post" style="position: relative; z-index: 2;">
            <div class="form-group" style="margin-bottom: 20px;">
              <label style="color: #475569; font-weight: 600; font-size: 12px; text-transform: uppercase; margin-bottom: 8px; display: block;">Nama Lengkap</label>
              <input type="text" name="nama_lengkap" class="form-control form-dark-control" placeholder="Contoh: Budi Santoso" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
              <label style="color: #475569; font-weight: 600; font-size: 12px; text-transform: uppercase; margin-bottom: 8px; display: block;">Email</label>
              <input type="email" name="email" class="form-control form-dark-control" placeholder="budi@email.com" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
              <label style="color: #475569; font-weight: 600; font-size: 12px; text-transform: uppercase; margin-bottom: 8px; display: block;">No. Telepon / WhatsApp</label>
              <input type="text" name="no_telp" class="form-control form-dark-control" placeholder="08123456789" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 25px;">
              <label style="color: #475569; font-weight: 600; font-size: 12px; text-transform: uppercase; margin-bottom: 8px; display: block;">Pesan Anda</label>
              <textarea name="pesan" class="form-control form-dark-control" rows="4" placeholder="Tuliskan pesan atau pertanyaan Anda di sini..." required style="height: auto !important; padding: 12px 15px;"></textarea>
            </div>
            
            <button type="submit" name="send_message" class="btn btn-block btn-shz-amber" style="padding: 14px !important; width: 100% !important;">
              KIRIM PESAN &nbsp;<i class="fa fa-paper-plane"></i>
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
<!-- /Recent Fleet Listing Section --> 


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

<!-- Slideshow Fading Controller -->
<script>
  let currentSlide = 0;
  const slides = document.querySelectorAll('.banner-slide');
  const dots = document.querySelectorAll('.carousel-dot');
  const totalSlides = slides.length;

  function showSlide(index) {
    slides.forEach((slide, i) => {
      if (i === index) {
        slide.style.opacity = '1';
        slide.classList.add('active');
      } else {
        slide.style.opacity = '0';
        slide.classList.remove('active');
      }
    });

    dots.forEach((dot, i) => {
      if (i === index) {
        dot.classList.add('active');
      } else {
        dot.classList.remove('active');
      }
    });
    
    currentSlide = index;
  }

  function setSlide(index) {
    showSlide(index);
    resetTimer();
  }

  let slideInterval = setInterval(() => {
    let nextSlide = (currentSlide + 1) % totalSlides;
    showSlide(nextSlide);
  }, 5000); // Ganti slide setiap 5 detik

  function resetTimer() {
    clearInterval(slideInterval);
    slideInterval = setInterval(() => {
      let nextSlide = (currentSlide + 1) % totalSlides;
      showSlide(nextSlide);
    }, 5000);
  }
</script>

</body>

<!-- Mirrored from themes.webmasterdriver.net/carforyou/demo/index.html by HTTrack Website Copier/3.x [XR&CO'2014], Fri, 16 Jun 2017 07:22:11 GMT -->
</html>