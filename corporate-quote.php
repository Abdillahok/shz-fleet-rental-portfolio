<?php
session_start();
error_reporting(0);
include('includes/config.php');
include('includes/library.php');

$message = '';

// Fetch all available vehicles dynamically from the mobil table
$sql_vehicles = "SELECT mobil.id_mobil, mobil.nama_mobil, merek.nama_merek, mobil.image1, mobil.tahun, mobil.bb, mobil.seating FROM mobil JOIN merek ON merek.id_merek = mobil.id_merek WHERE mobil.status_kendaraan = 'available' OR mobil.status_kendaraan = 'booked'";
$query_vehicles = mysqli_query($koneksidb, $sql_vehicles);
$db_vehicles = [];
while($v_row = mysqli_fetch_assoc($query_vehicles)) {
    $db_vehicles[] = $v_row;
}

if(isset($_POST['submit'])){
    $quote_mode = isset($_POST['quote_mode']) ? trim($_POST['quote_mode']) : 'spec';
    
    $company_name = mysqli_real_escape_string($koneksidb, trim($_POST['company_name']));
    $pic_name = mysqli_real_escape_string($koneksidb, trim($_POST['pic_name']));
    $email = mysqli_real_escape_string($koneksidb, trim($_POST['email']));
    $phone = mysqli_real_escape_string($koneksidb, trim($_POST['phone']));
    
    $start_date = mysqli_real_escape_string($koneksidb, trim($_POST['start_date']));
    $end_date = mysqli_real_escape_string($koneksidb, trim($_POST['end_date']));
    
    $user_notes = mysqli_real_escape_string($koneksidb, trim($_POST['notes']));
    $document_file = '';
    $upload_error = false;
    
    if ($quote_mode === 'upload') {
        // Mode 2: Already has an official document.
        // Document upload is mandatory.
        if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] == UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['document_file']['tmp_name'];
            $file_original_name = $_FILES['document_file']['name'];
            $file_size = $_FILES['document_file']['size'];
            $file_ext = strtolower(pathinfo($file_original_name, PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
            
            // Think twice: Limit file size to 5MB (5 * 1024 * 1024 = 5,242,880 bytes)
            if ($file_size > 5242880) {
                $message = 'Ukuran file terlalu besar. Batas maksimum adalah 5MB.';
                $upload_error = true;
            } elseif (in_array($file_ext, $allowed_extensions)) {
                $new_filename = 'DOC-' . time() . '-' . rand(100, 999) . '.' . $file_ext;
                $upload_dir = 'admin/uploads/documents/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
                    $document_file = $new_filename;
                } else {
                    $message = 'Terjadi kesalahan saat memindahkan file dokumen. Silakan coba lagi.';
                    $upload_error = true;
                }
            } else {
                $message = 'Format file tidak diizinkan. Hanya menerima PDF, DOC, DOCX, JPG, JPEG, PNG.';
                $upload_error = true;
            }
        } else {
            $message = 'Dokumen Resmi / Surat RFQ wajib diunggah untuk metode pengajuan ini.';
            $upload_error = true;
        }
        
        if (!$upload_error) {
            $project_location = "(Berdasarkan Dokumen Lampiran)";
            $vehicle_type = "(Ditentukan dalam Dokumen Lampiran)";
            
            // Build beautifully formatted B2B notes for admin dashboard
            $compiled_notes = "PENGAJUAN B2B VIA DOKUMEN RESMI (RFQ/PO):\n";
            $compiled_notes .= "=========================================\n";
            $compiled_notes .= "Klien melampirkan Dokumen Resmi penawaran harga.\n";
            $compiled_notes .= "Nama Berkas Asli: " . $file_original_name . "\n";
            $compiled_notes .= "=========================================\n\n";
            $compiled_notes .= "CATATAN TAMBAHAN DARI KLIEN:\n" . ($user_notes ? $user_notes : "(Tidak ada)");
            
            $notes = mysqli_real_escape_string($koneksidb, $compiled_notes);
            $status = 'Baru';
            $created_at = date('Y-m-d H:i:s');

            do {
                $quote_code = 'RQ' . substr(time() . rand(100,999), -8);
                $check = mysqli_query($koneksidb, "SELECT id FROM quote_requests WHERE kode_quote='$quote_code'");
            } while(mysqli_num_rows($check) > 0);

            $sql = "INSERT INTO quote_requests (kode_quote, company_name, pic_name, email, phone, project_location, vehicle_type, start_date, end_date, notes, document_file, status, created_at)
                    VALUES ('$quote_code', '$company_name', '$pic_name', '$email', '$phone', '$project_location', '$vehicle_type', '$start_date', '$end_date', '$notes', '$document_file', '$status', '$created_at')";
            $query = mysqli_query($koneksidb, $sql);
            if($query){
                $message = 'Dokumen Penawaran Resmi B2B berhasil diunggah dan dikirim. Tim kami akan segera meninjau proposal Anda.';
            } else {
                $message = 'Terjadi kesalahan saat mengirim permintaan. Silakan coba lagi.';
            }
        }
    } else {
        // Mode 1: No official document yet (Spec Mode).
        $project_location = mysqli_real_escape_string($koneksidb, trim($_POST['project_location']));
        
        // Process multiple selected vehicles
        $selected_vehicles_summary = [];
        $detailed_notes_parts = [];
        $has_selection = false;
        
        if (isset($_POST['vehicles']) && is_array($_POST['vehicles'])) {
            foreach ($_POST['vehicles'] as $v_id => $v_data) {
                if (isset($v_data['selected']) && $v_data['selected'] == '1') {
                    $has_selection = true;
                    $v_id = intval($v_id);
                    
                    // Fetch vehicle name from DB for verification
                    $v_q = mysqli_query($koneksidb, "SELECT mobil.nama_mobil, merek.nama_merek FROM mobil JOIN merek ON merek.id_merek = mobil.id_merek WHERE mobil.id_mobil = '$v_id'");
                    if (mysqli_num_rows($v_q) > 0) {
                        $v_row = mysqli_fetch_assoc($v_q);
                        $v_full_name = $v_row['nama_merek'] . ' ' . $v_row['nama_mobil'];
                        
                        $qty = intval($v_data['qty']);
                        if ($qty < 1) $qty = 1;
                        
                        $driver = mysqli_real_escape_string($koneksidb, trim($v_data['driver']));
                        $transport = mysqli_real_escape_string($koneksidb, trim($v_data['transport']));
                        
                        $selected_vehicles_summary[] = "{$qty}x {$v_full_name} ({$driver}, {$transport})";
                        
                        $detailed_notes_parts[] = "- {$v_full_name}\n  Jumlah: {$qty} Unit\n  Layanan Supir: {$driver}\n  Mobilisasi: {$transport}";
                    }
                }
            }
        }
        
        if (!$has_selection) {
            $message = 'Harap pilih minimal satu jenis armada untuk dikirim dalam permintaan penawaran.';
        } else {
            // Handle optional document file upload (even in Spec Mode, though it is usually hidden)
            if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] == UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['document_file']['tmp_name'];
                $file_original_name = $_FILES['document_file']['name'];
                $file_size = $_FILES['document_file']['size'];
                $file_ext = strtolower(pathinfo($file_original_name, PATHINFO_EXTENSION));
                $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
                
                if ($file_size > 5242880) {
                    $message = 'Ukuran file terlalu besar. Batas maksimum adalah 5MB.';
                    $upload_error = true;
                } elseif (in_array($file_ext, $allowed_extensions)) {
                    $new_filename = 'DOC-' . time() . '-' . rand(100, 999) . '.' . $file_ext;
                    $upload_dir = 'admin/uploads/documents/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
                        $document_file = $new_filename;
                    } else {
                        $message = 'Terjadi kesalahan saat memindahkan file dokumen. Silakan coba lagi.';
                        $upload_error = true;
                    }
                } else {
                    $message = 'Format file tidak diizinkan. Hanya menerima PDF, DOC, DOCX, JPG, JPEG, PNG.';
                    $upload_error = true;
                }
            }
            
            if (!$upload_error) {
                $vehicle_type = mysqli_real_escape_string($koneksidb, implode(' + ', $selected_vehicles_summary));
                
                // Build beautifully formatted notes
                $compiled_notes = "RINCIAN PERMINTAAN ARMADA B2B:\n";
                $compiled_notes .= "=========================================\n";
                $compiled_notes .= implode("\n\n", $detailed_notes_parts) . "\n";
                $compiled_notes .= "=========================================\n\n";
                $compiled_notes .= "CATATAN TAMBAHAN DARI KLIEN:\n" . ($user_notes ? $user_notes : "(Tidak ada)");
                
                $notes = mysqli_real_escape_string($koneksidb, $compiled_notes);
                $status = 'Baru';
                $created_at = date('Y-m-d H:i:s');

                do {
                    $quote_code = 'RQ' . substr(time() . rand(100,999), -8);
                    $check = mysqli_query($koneksidb, "SELECT id FROM quote_requests WHERE kode_quote='$quote_code'");
                } while(mysqli_num_rows($check) > 0);

                $sql = "INSERT INTO quote_requests (kode_quote, company_name, pic_name, email, phone, project_location, vehicle_type, start_date, end_date, notes, document_file, status, created_at)
                        VALUES ('$quote_code', '$company_name', '$pic_name', '$email', '$phone', '$project_location', '$vehicle_type', '$start_date', '$end_date', '$notes', '$document_file', '$status', '$created_at')";
                $query = mysqli_query($koneksidb, $sql);
                if($query){
                    $message = 'Permintaan penawaran B2B berhasil dikirim. Tim kami akan segera meninjau dan mengirimkan proposal resmi.';
                } else {
                    $message = 'Terjadi kesalahan saat mengirim permintaan. Silakan coba lagi.';
                }
            }
        }
    }
}

// Preselected vehicle handler (loaded from car details page)
$vhid = 0;
if(isset($_GET['vhid'])){
    $vhid = intval($_GET['vhid']);
}
?>
<!DOCTYPE HTML>
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Permintaan Penawaran Korporat — CV. Setia Hati Zikir</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css" type="text/css">
<link rel="stylesheet" href="assets/css/style.css" type="text/css">
<link rel="stylesheet" href="assets/css/owl.carousel.css" type="text/css">
<link rel="stylesheet" href="assets/css/owl.transitions.css" type="text/css">
<link href="assets/css/slick.css" rel="stylesheet">
<link href="assets/css/bootstrap-slider.min.css" rel="stylesheet">
<link href="assets/css/font-awesome.min.css" rel="stylesheet">
<link rel="shortcut icon" href="assets/images/favicon-icon/favicon.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">


    <link href="assets/css/corporate-quote.css" rel="stylesheet" />
</head>
<body>
<?php include('includes/header.php');?>

<section class="user_profile inner_pages">
  <div class="container" style="max-width: 1200px;">
    
    <!-- Premium Breadcrumb -->
    <div class="row">
      <div class="col-xs-12">
        <nav class="shz-breadcrumb">
          <a href="index.php">BERANDA</a>
          <span style="font-size: 8px; color: var(--industrial-gold);"><i class="fa fa-chevron-right"></i></span>
          <a href="car-listing.php">ARMADA</a>
          <span style="font-size: 8px; color: var(--industrial-gold);"><i class="fa fa-chevron-right"></i></span>
          <span style="color: var(--industrial-gold);">FORM PENAWARAN KORPORAT</span>
        </nav>
      </div>
    </div>

    <div class="row" style="display: flex; flex-wrap: wrap;">
      <!-- Left: Glassmorphic Form Card -->
      <div class="col-md-8 col-sm-12" style="margin-bottom: 40px;">
        <div class="quote-form-card">
          <div class="section-heading">
            <span style="font-size: 11px; font-weight: 800; color: var(--industrial-gold); letter-spacing: 2px; text-transform: uppercase; margin-bottom: 10px; display: inline-block;">Portal B2B &bull; Layanan Korporat</span>
            <h3>Permintaan Penawaran Kontrak</h3>
            <p>Kirimkan detail spesifikasi dan durasi proyek Anda untuk mendapatkan Surat Penawaran Resmi (Proposal Komersial) dalam waktu 1x24 jam.</p>
          </div>
          
          <?php if($message){ 
            $alert_class = (strpos($message, 'berhasil') !== false) ? 'alert-quote' : 'alert-quote-err';
            $alert_icon = (strpos($message, 'berhasil') !== false) ? 'check-circle' : 'exclamation-circle';
          ?>
            <div class="<?php echo $alert_class; ?>">
              <i class="fa fa-<?php echo $alert_icon; ?>" style="font-size: 18px;"></i>
              <span><?php echo $message;?></span>
            </div>
          <?php } ?>
          
          <form method="post" action="corporate-quote.php" class="contact-form" enctype="multipart/form-data">
            <!-- Think twice: B2B Quote Mode Parameter -->
            <input type="hidden" name="quote_mode" id="quote_mode" value="spec">

            <!-- B2B Segmented Switcher UI Tab Controls -->
            <div class="b2b-form-switcher" style="margin-bottom: 30px; display: flex; gap: 10px;">
              <div style="flex: 1;">
                <button type="button" class="btn-switcher active" id="btn-tab-spec" onclick="switchB2BForm('spec')">
                  <i class="fa fa-list-alt"></i>
                  <span>Buat Rincian Baru</span>
                  <small>Belum punya Surat Resmi (RFQ/PO)</small>
                </button>
              </div>
              <div style="flex: 1;">
                <button type="button" class="btn-switcher" id="btn-tab-upload" onclick="switchB2BForm('upload')">
                  <i class="fa fa-cloud-upload"></i>
                  <span>Unggah Dokumen</span>
                  <small>Sudah punya Surat Resmi (RFQ/PO)</small>
                </button>
              </div>
            </div>

            <!-- Company profile section (Always Visible & Required) -->
            <div class="form-group" style="margin-bottom: 22px;">
              <label>Nama Perusahaan</label>
              <input type="text" class="form-control" name="company_name" value="<?php echo isset($_GET['company_name']) ? htmlentities($_GET['company_name']) : ''; ?>" placeholder="Contoh: PT. Adhi Karya (Persero) Tbk" required>
            </div>
            <div class="form-group" style="margin-bottom: 22px;">
              <label>Nama PIC (Penanggung Jawab)</label>
              <input type="text" class="form-control" name="pic_name" value="<?php echo isset($_GET['pic_name']) ? htmlentities($_GET['pic_name']) : ''; ?>" placeholder="Contoh: Bambang Pamungkas" required>
            </div>
            <div class="form-group" style="margin-bottom: 22px;">
              <label>Email Perusahaan / Resmi</label>
              <input type="email" class="form-control" name="email" placeholder="Contoh: pic@perusahaan.com" required>
            </div>
            <div class="form-group" style="margin-bottom: 22px;">
              <label>Telepon / WhatsApp Resmi</label>
              <input type="text" class="form-control" name="phone" placeholder="Contoh: 081234567890" required>
            </div>

            <!-- Conditional Section A: Project Location -->
            <div id="section-project-location" style="margin-bottom: 22px;">
              <div class="form-group" style="margin-bottom: 0;">
                <label>Lokasi Site / Proyek Lapangan</label>
                <input type="text" class="form-control" name="project_location" id="project_location" value="<?php echo isset($_GET['project_location']) ? htmlentities($_GET['project_location']) : ''; ?>" placeholder="Contoh: Muara Teweh, Kalimantan Tengah" required>
              </div>
            </div>

            <!-- Conditional Section B: Multi-Vehicle Selection Section with Compact Accordion Grid -->
            <div id="section-vehicle-selector" style="margin-bottom: 25px;">
              <div class="form-group" style="margin-bottom: 0;">
                <label style="color: var(--industrial-gold) !important; font-size: 13px !important; font-weight: 800 !important; margin-bottom: 12px; display: block;">Pilih Jenis Armada & Konfigurasi Supir/Logistik *</label>
                
                <!-- Real-time Live Search Input -->
                <div class="vehicle-search-box">
                  <div class="input-group" style="width: 100%;">
                    <span class="input-group-addon"><i class="fa fa-search"></i></span>
                    <input type="text" id="vehicleSearchInput" class="form-control" placeholder="Cari tipe armada (contoh: Hilux, Triton, Dump Truck, Bus...)" style="border-left: none; height: 42px !important;">
                  </div>
                </div>

                <!-- Scrollable Fixed Height Container -->
                <div class="vehicle-select-container">
                  <div class="vehicle-select-list">
                    <?php foreach($db_vehicles as $v) { 
                        $is_preselected = ($v['id_mobil'] == $vhid);
                    ?>
                      <div class="vehicle-select-card <?php echo $is_preselected ? 'active' : ''; ?>" id="vehicle-card-<?php echo $v['id_mobil']; ?>" data-id="<?php echo $v['id_mobil']; ?>" data-name="<?php echo htmlentities($v['nama_merek'] . ' ' . $v['nama_mobil']); ?>" data-tahun="<?php echo $v['tahun']; ?>">
                        <div class="vehicle-select-header">
                          <div class="vehicle-header-left">
                            <label class="vehicle-checkbox-label">
                              <input type="checkbox" class="vehicle-checkbox" name="vehicles[<?php echo $v['id_mobil']; ?>][selected]" value="1" <?php echo $is_preselected ? 'checked' : ''; ?> data-id="<?php echo $v['id_mobil']; ?>" data-name="<?php echo htmlentities($v['nama_merek'] . ' ' . $v['nama_mobil']); ?>" data-image="admin/img/vehicleimages/<?php echo htmlentities($v['image1']); ?>" data-tahun="<?php echo $v['tahun']; ?>" data-bb="<?php echo $v['bb']; ?>" data-seating="<?php echo $v['seating']; ?>">
                              <span class="custom-checkbox"></span>
                            </label>
                            <div class="vehicle-mini-thumb">
                              <img src="admin/img/vehicleimages/<?php echo htmlentities($v['image1']); ?>" alt="<?php echo htmlentities($v['nama_mobil']); ?>">
                            </div>
                            <span class="vehicle-header-title"><?php echo htmlentities($v['nama_merek'] . ' ' . $v['nama_mobil']); ?></span>
                          </div>
                          <span class="vehicle-spec-text"><?php echo $v['tahun']; ?> &bull; <?php echo htmlentities($v['bb']); ?> &bull; <?php echo $v['seating']; ?> Kursi</span>
                        </div>
                        <div class="vehicle-select-body" style="<?php echo $is_preselected ? 'display: block;' : 'display: none;'; ?>">
                          <div class="row" style="display: flex; flex-wrap: wrap; align-items: center;">
                            <div class="col-sm-4 col-xs-4">
                              <div class="form-group" style="margin-bottom: 0;">
                                <label style="font-size: 9px; color: #94a3b8; font-weight: 700; margin-bottom: 4px;">Jumlah Unit</label>
                                <input type="number" class="form-control vehicle-qty" name="vehicles[<?php echo $v['id_mobil']; ?>][qty]" min="1" value="1" <?php echo $is_preselected ? '' : 'disabled'; ?> style="height: 38px !important; padding: 5px 12px !important; font-size: 13px !important; font-weight: 800 !important; border-radius: 6px !important;">
                              </div>
                            </div>
                            <div class="col-sm-4 col-xs-4">
                              <div class="form-group" style="margin-bottom: 0;">
                                <label style="font-size: 9px; color: #94a3b8; font-weight: 700; margin-bottom: 4px;">Layanan Supir</label>
                                <select class="form-control vehicle-driver" name="vehicles[<?php echo $v['id_mobil']; ?>][driver]" <?php echo $is_preselected ? '' : 'disabled'; ?> style="height: 38px !important; padding: 5px 12px !important; font-size: 12px !important; font-weight: 700 !important; border-radius: 6px !important; background-position: right 8px center;">
                                  <option value="Dengan Supir">Dengan Supir</option>
                                  <option value="Lepas Kunci">Lepas Kunci</option>
                                </select>
                              </div>
                            </div>
                            <div class="col-sm-4 col-xs-4">
                              <div class="form-group" style="margin-bottom: 0;">
                                <label style="font-size: 9px; color: #94a3b8; font-weight: 700; margin-bottom: 4px;">Metode Pengiriman</label>
                                <select class="form-control vehicle-transport" name="vehicles[<?php echo $v['id_mobil']; ?>][transport]" <?php echo $is_preselected ? '' : 'disabled'; ?> style="height: 38px !important; padding: 5px 12px !important; font-size: 12px !important; font-weight: 700 !important; border-radius: 6px !important; background-position: right 8px center;">
                                  <option value="Mob Demob">Mob Demob</option>
                                  <option value="Pick Up">Pick Up</option>
                                </select>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    <?php } ?>
                  </div>
                </div>
              </div>
            </div>

            <!-- Date parameters (Always Visible & Required) -->
            <div class="row">
              <div class="col-sm-6">
                <div class="form-group" style="margin-bottom: 22px;">
                  <label>Tanggal Mulai Sewa</label>
                  <input type="date" class="form-control" name="start_date" required>
                </div>
              </div>
              <div class="col-sm-6">
                <div class="form-group" style="margin-bottom: 22px;">
                  <label>Tanggal Selesai Sewa</label>
                  <input type="date" class="form-control" name="end_date" required>
                </div>
              </div>
            </div>
            
            <!-- Notes (Always Visible & Optional) -->
            <div class="form-group" style="margin-bottom: 30px;">
              <label>Catatan Proyek / Kebutuhan Khusus</label>
              <textarea class="form-control" name="notes" rows="6" placeholder="Jelaskan spesifikasi tambang (site-spec), kustomisasi karoseri, durasi detail, atau instruksi HSE lainnya..."><?php echo isset($_GET['duration']) ? 'Rencana durasi sewa: ' . htmlentities($_GET['duration']) . "\n" : ''; ?></textarea>
            </div>

            <!-- Conditional Section C: Mandatory Document Upload Section -->
            <div id="section-upload-box" style="margin-bottom: 25px; display: none;">
              <div class="form-group" style="margin-bottom: 0;">
                <label>Unggah Surat Permintaan Penawaran / RFQ Resmi * (Wajib)</label>
                <div class="custom-file-upload-wrap">
                  <input type="file" name="document_file" id="document_file" class="hidden-file-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" disabled>
                  <label for="document_file" class="custom-upload-box">
                    <i class="fa fa-cloud-upload upload-icon"></i>
                    <span class="upload-title">Pilih File Surat/Dokumen Penawaran</span>
                    <span class="upload-subtitle">Menerima PDF, DOC, DOCX, JPG, JPEG, PNG (Maks. 5MB)</span>
                    <span class="selected-file-name" style="display: none; color: #4ade80; font-weight: 800; margin-top: 10px; font-size: 13px;"></span>
                  </label>
                </div>
                <!-- Dynamic Delete Document Button -->
                <div id="upload-delete-btn-container" style="display: none; text-align: center; margin-top: 12px;">
                  <button type="button" onclick="clearSelectedDocument(event)" style="background: rgba(239, 68, 68, 0.12) !important; border: 1px solid #ef4444 !important; color: #f87171 !important; font-size: 12px !important; font-weight: 800 !important; text-transform: uppercase !important; letter-spacing: 0.5px !important; padding: 10px 20px !important; border-radius: 8px !important; display: inline-flex !important; align-items: center !important; gap: 6px !important; cursor: pointer !important; transition: var(--transition-smooth) !important; outline: none !important;">
                    <i class="fa fa-trash"></i> Hapus Berkas Terpilih
                  </button>
                </div>
              </div>
            </div>

            <div class="form-group text-right" style="margin-top: 15px; margin-bottom: 0;">
              <button type="submit" name="submit" class="btn btn-submit">
                <span>Kirim Permintaan Penawaran B2B</span> &nbsp;<i class="fa fa-paper-plane"></i>
              </button>
            </div>
          </form>
        </div>
      </div>
      
      <!-- Right Sidebar Widgets -->
      <div class="col-md-4 col-sm-12" style="margin-bottom: 40px;">
        
        <!-- Live Selected Vehicles Preview Card -->
        <div class="vehicle-preview-card">
          <div class="widget_heading" style="margin-bottom: 18px;">
            <h5 style="margin: 0; color: white !important; font-weight: 800; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid var(--industrial-gold); padding-bottom: 10px; display: flex; align-items: center; gap: 8px;">
              <i class="fa fa-truck" style="color: var(--industrial-gold);"></i> Konfigurasi Penawaran
            </h5>
          </div>
          
          <div id="sidebar-selected-list" style="display: flex; flex-direction: column; gap: 20px;">
            <!-- Will be populated dynamically via JavaScript -->
          </div>
          
          <div id="sidebar-placeholder" style="text-align: center; padding: 30px 10px; color: #94a3b8;">
            <i class="fa fa-shopping-cart" style="font-size: 40px; color: rgba(255,255,255,0.06); margin-bottom: 15px; display: block;"></i>
            <span style="font-size: 13px; font-weight: 600; line-height: 1.5; display: block;">Belum ada armada yang dipilih.<br>Silakan pilih armada di formulir sebelah kiri.</span>
          </div>
          
          <div class="vehicle-preview-meta" style="border-top: 1px solid rgba(255, 255, 255, 0.08); padding-top: 15px; margin-top: 20px; font-size: 11px;">
            <i class="fa fa-shield" style="color: var(--industrial-gold); margin-right: 5px; font-size: 13px;"></i>
            Unit-unit yang Anda pilih akan dikonfigurasi dengan standar spesifikasi site (HSE pertambangan/lapangan lengkap).
          </div>
        </div>

        <!-- B2B Workflow Guide -->
        <div class="premium-sidebar-widget">
          <div class="widget_heading">
            <h5><i class="fa fa-info-circle" aria-hidden="true"></i> Alur Kerja B2B</h5>
          </div>
          <ul class="list-unstyled" style="padding-left: 0; margin-bottom: 0;">
            <li><i class="fa fa-check-circle"></i> <span><strong>Verifikasi Instan</strong>: Tim kami meninjau kebutuhan teknis, lokasi site, dan spesifikasi khusus Anda.</span></li>
            <li><i class="fa fa-check-circle"></i> <span><strong>Proposal Resmi</strong>: Proposal komersial resmi (Surat Penawaran Harga) dikirimkan via email dalam 1x24 jam.</span></li>
            <li><i class="fa fa-check-circle"></i> <span><strong>Penerbitan Kontrak</strong>: Penerbitan Surat Perjanjian Sewa (SPA) setelah rincian komersial disepakati.</span></li>
            <li><i class="fa fa-check-circle"></i> <span><strong>Mobilisasi Site</strong>: Pengiriman unit yang telah diinspeksi HSE langsung ke lokasi proyek Anda.</span></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include('includes/footer.php');?>

<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<script src="assets/js/interface.js"></script>
<script src="assets/js/bootstrap-slider.min.js"></script>
<script src="assets/js/slick.min.js"></script>
<script src="assets/js/owl.carousel.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.vehicle-checkbox');
    
    // Think twice: Bind click and change events for vehicle list
    checkboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            const card = document.getElementById('vehicle-card-' + this.dataset.id);
            const selectBody = card.querySelector('.vehicle-select-body');
            const qtyInput = card.querySelector('.vehicle-qty');
            const driverSelect = card.querySelector('.vehicle-driver');
            const transportSelect = card.querySelector('.vehicle-transport');
            
            // Only toggle state if we are currently in "spec" mode
            const mode = document.getElementById('quote_mode').value;
            if (mode === 'spec') {
                if (this.checked) {
                    card.classList.add('active');
                    selectBody.style.display = 'block';
                    qtyInput.disabled = false;
                    driverSelect.disabled = false;
                    transportSelect.disabled = false;
                } else {
                    card.classList.remove('active');
                    selectBody.style.display = 'none';
                    qtyInput.disabled = true;
                    driverSelect.disabled = true;
                    transportSelect.disabled = true;
                }
            }
            updateSidebarPreview();
        });
        
        // Listen to changes in quantities and dropdowns inside each card
        const card = document.getElementById('vehicle-card-' + cb.dataset.id);
        card.querySelector('.vehicle-qty').addEventListener('input', updateSidebarPreview);
        card.querySelector('.vehicle-driver').addEventListener('change', updateSidebarPreview);
        card.querySelector('.vehicle-transport').addEventListener('change', updateSidebarPreview);
    });
    
    // Switch between Spec Mode and Upload Mode dynamically
    window.switchB2BForm = function(mode) {
        document.getElementById('quote_mode').value = mode;
        
        const btnSpec = document.getElementById('btn-tab-spec');
        const btnUpload = document.getElementById('btn-tab-upload');
        const secLocation = document.getElementById('section-project-location');
        const secSelector = document.getElementById('section-vehicle-selector');
        const secUpload = document.getElementById('section-upload-box');
        
        const locationInput = document.getElementById('project_location');
        const fileInput = document.getElementById('document_file');
        
        if (mode === 'spec') {
            btnSpec.classList.add('active');
            btnUpload.classList.remove('active');
            
            secLocation.style.display = 'block';
            locationInput.disabled = false;
            locationInput.required = true;
            
            secSelector.style.display = 'block';
            // Think twice: Restore checkboxes & enable inputs only for checked vehicles
            checkboxes.forEach(cb => {
                const card = document.getElementById('vehicle-card-' + cb.dataset.id);
                const qtyInput = card.querySelector('.vehicle-qty');
                const driverSelect = card.querySelector('.vehicle-driver');
                const transportSelect = card.querySelector('.vehicle-transport');
                
                cb.disabled = false;
                if (cb.checked) {
                    qtyInput.disabled = false;
                    driverSelect.disabled = false;
                    transportSelect.disabled = false;
                    card.classList.add('active');
                    card.querySelector('.vehicle-select-body').style.display = 'block';
                } else {
                    qtyInput.disabled = true;
                    driverSelect.disabled = true;
                    transportSelect.disabled = true;
                    card.classList.remove('active');
                    card.querySelector('.vehicle-select-body').style.display = 'none';
                }
            });
            
            secUpload.style.display = 'none';
            fileInput.disabled = true;
            fileInput.required = false;
            
        } else if (mode === 'upload') {
            btnSpec.classList.remove('active');
            btnUpload.classList.add('active');
            
            secLocation.style.display = 'none';
            locationInput.disabled = true;
            locationInput.required = false;
            
            secSelector.style.display = 'none';
            // Disable all vehicle checkboxes and child inputs to bypass browser HTML5 required validations
            checkboxes.forEach(cb => {
                const card = document.getElementById('vehicle-card-' + cb.dataset.id);
                const qtyInput = card.querySelector('.vehicle-qty');
                const driverSelect = card.querySelector('.vehicle-driver');
                const transportSelect = card.querySelector('.vehicle-transport');
                
                cb.disabled = true;
                qtyInput.disabled = true;
                driverSelect.disabled = true;
                transportSelect.disabled = true;
            });
            
            secUpload.style.display = 'block';
            fileInput.disabled = false;
            fileInput.required = true;
        }
        
        updateSidebarPreview();
    };
    
    // Think twice: Highly adaptive and responsive live preview generator
    function updateSidebarPreview() {
        const mode = document.getElementById('quote_mode').value;
        const selectedList = document.getElementById('sidebar-selected-list');
        const placeholder = document.getElementById('sidebar-placeholder');
        const previewHeader = document.querySelector('.vehicle-preview-card .widget_heading h5');
        
        if (mode === 'spec') {
            // Restore standard vehicle preview header
            previewHeader.innerHTML = `<i class="fa fa-truck" style="color: var(--industrial-gold);"></i> Konfigurasi Penawaran`;
            
            let html = '';
            let hasSelection = false;
            
            checkboxes.forEach(cb => {
                if (cb.checked && !cb.disabled) {
                    hasSelection = true;
                    const card = document.getElementById('vehicle-card-' + cb.dataset.id);
                    const qty = card.querySelector('.vehicle-qty').value || 1;
                    const driver = card.querySelector('.vehicle-driver').value;
                    const transport = card.querySelector('.vehicle-transport').value;
                    
                    let transportText = transport === 'Mob Demob' ? 'Mob Demob' : 'Pick Up';
                    let transportIcon = transport === 'Mob Demob' ? 'truck' : 'map-marker';
                    
                    html += `
                        <div class="sidebar-preview-item">
                            <div class="sidebar-preview-img">
                                <img src="${cb.dataset.image}" alt="">
                            </div>
                            <div class="sidebar-preview-content">
                                <div class="sidebar-preview-title">${cb.dataset.name}</div>
                                <div class="sidebar-preview-badge-row">
                                    <span class="sidebar-preview-badge qty">${qty} Unit</span>
                                    <span class="sidebar-preview-badge"><i class="fa fa-user"></i> ${driver}</span>
                                    <span class="sidebar-preview-badge"><i class="fa fa-${transportIcon}"></i> ${transportText}</span>
                                </div>
                            </div>
                        </div>
                    `;
                }
            });
            
            if (hasSelection) {
                selectedList.innerHTML = html;
                selectedList.style.display = 'flex';
                placeholder.style.display = 'none';
            } else {
                selectedList.innerHTML = '';
                selectedList.style.display = 'none';
                placeholder.innerHTML = `
                    <i class="fa fa-shopping-cart" style="font-size: 40px; color: rgba(255,255,255,0.06); margin-bottom: 15px; display: block;"></i>
                    <span style="font-size: 13px; font-weight: 600; line-height: 1.5; display: block;">Belum ada armada yang dipilih.<br>Silakan pilih armada di formulir sebelah kiri.</span>
                `;
                placeholder.style.display = 'block';
            }
        } else {
            // Upload Mode Sidebar Preview: beautiful green document card
            previewHeader.innerHTML = `<i class="fa fa-file-text" style="color: var(--industrial-gold);"></i> Dokumen Penawaran Resmi`;
            
            const fileInput = document.getElementById('document_file');
            if (window.uploadedFileError) {
                // Show red warning card if file is too big
                selectedList.innerHTML = `
                    <div class="sidebar-preview-document" style="background: rgba(239, 68, 68, 0.08); border: 1px dashed rgba(239, 68, 68, 0.3); border-radius: 10px; padding: 20px 15px; display: flex; flex-direction: column; align-items: center; gap: 10px; margin-top: 5px; width: 100%; text-align: center;">
                        <div style="font-size: 32px; color: #ef4444; text-shadow: 0 0 10px rgba(239, 68, 68, 0.2);"><i class="fa fa-exclamation-triangle"></i></div>
                        <div style="font-size: 13px; font-weight: 800; color: white; text-transform: uppercase;">Berkas Ditolak</div>
                        <div style="font-size: 11px; color: #f87171; font-weight: 700; line-height: 1.4;">${window.uploadedFileError}</div>
                        <button type="button" onclick="clearSelectedDocument(event)" style="background: rgba(239, 68, 68, 0.1) !important; border: 1px solid rgba(239, 68, 68, 0.25) !important; color: #f87171 !important; font-weight: 800 !important; font-size: 11px !important; padding: 8px 12px !important; border-radius: 6px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 6px !important; border-style: solid !important; text-decoration: none !important; width: 100% !important; transition: all 0.3s ease !important; text-transform: uppercase !important; letter-spacing: 0.3px !important; cursor: pointer !important; outline: none !important; margin-top: 5px;">
                            <i class="fa fa-trash"></i> Hapus & Ganti
                        </button>
                    </div>
                `;
                selectedList.style.display = 'flex';
                placeholder.style.display = 'none';
            } else if (fileInput.files && fileInput.files.length > 0) {
                const file = fileInput.files[0];
                let fileIcon = 'file-text-o';
                let iconColor = 'var(--industrial-gold)';
                
                const ext = file.name.split('.').pop().toLowerCase();
                if (ext === 'pdf') {
                    fileIcon = 'file-pdf-o';
                    iconColor = '#ef4444';
                } else if (['doc', 'docx'].includes(ext)) {
                    fileIcon = 'file-word-o';
                    iconColor = '#3b82f6';
                } else if (['jpg', 'jpeg', 'png'].includes(ext)) {
                    fileIcon = 'file-image-o';
                    iconColor = '#10b981';
                }
                
                selectedList.innerHTML = `
                    <div class="sidebar-preview-document" style="background: rgba(34, 197, 94, 0.08); border: 1px dashed rgba(34, 197, 94, 0.3); border-radius: 10px; padding: 20px 15px; display: flex; flex-direction: column; gap: 12px; margin-top: 5px; width: 100%;">
                        <div style="display: flex; align-items: center; gap: 15px; width: 100%;">
                            <div style="font-size: 32px; color: ${iconColor}; text-shadow: 0 0 10px rgba(255,255,255,0.05);"><i class="fa fa-${fileIcon}"></i></div>
                            <div style="flex-grow: 1; overflow: hidden;">
                                <div style="font-size: 13px; font-weight: 800; color: white; text-transform: uppercase; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${file.name}">${file.name}</div>
                                <div style="font-size: 11px; color: #4ade80; font-weight: 700; margin-top: 3px;">Dokumen Siap Unggah (${(file.size / 1024 / 1024).toFixed(2)} MB)</div>
                            </div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 4px; width: 100%;">
                            ${window.uploadedFileUrl ? `
                                <a href="${window.uploadedFileUrl}" target="_blank" class="btn" style="background: rgba(34, 197, 94, 0.12); border: 1px solid rgba(34, 197, 94, 0.3); color: #4ade80 !important; font-weight: 800; font-size: 11px; padding: 8px 12px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; gap: 6px; text-decoration: none; width: 100%; transition: all 0.3s ease; text-transform: uppercase; letter-spacing: 0.3px;">
                                    <i class="fa fa-external-link"></i> Buka / Pratinjau Dokumen
                                </a>
                            ` : ''}
                            <button type="button" onclick="clearSelectedDocument(event)" style="background: rgba(239, 68, 68, 0.1) !important; border: 1px solid rgba(239, 68, 68, 0.25) !important; color: #f87171 !important; font-weight: 800 !important; font-size: 11px !important; padding: 8px 12px !important; border-radius: 6px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 6px !important; border-style: solid !important; text-decoration: none !important; width: 100% !important; transition: all 0.3s ease !important; text-transform: uppercase !important; letter-spacing: 0.3px !important; cursor: pointer !important; outline: none !important;">
                                <i class="fa fa-trash"></i> Hapus Berkas
                            </button>
                        </div>
                    </div>
                `;
                selectedList.style.display = 'flex';
                placeholder.style.display = 'none';
            } else {
                selectedList.innerHTML = '';
                selectedList.style.display = 'none';
                placeholder.innerHTML = `
                    <i class="fa fa-cloud-upload" style="font-size: 40px; color: var(--industrial-gold); opacity: 0.6; margin-bottom: 15px; display: block; animation: pulse 2s infinite;"></i>
                    <span style="font-size: 13px; font-weight: 600; line-height: 1.5; display: block;">Silakan unggah Surat Resmi/RFQ Anda.<br>Pratinjau dokumen akan muncul di sini.</span>
                `;
                placeholder.style.display = 'block';
            }
        }
    }
    
    // Live Search Filter Logic
    const searchInput = document.getElementById('vehicleSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const cards = document.querySelectorAll('.vehicle-select-card');
            
            cards.forEach(card => {
                const name = card.dataset.name.toLowerCase();
                const year = card.dataset.tahun.toLowerCase();
                
                if (name.includes(query) || year.includes(query)) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }
    
    // File Upload Reactive Handler with rigorous size limit validation & dynamic URL previews
    const fileInput = document.getElementById('document_file');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const uploadBox = this.nextElementSibling;
            const fileNameLabel = uploadBox.querySelector('.selected-file-name');
            const uploadIcon = uploadBox.querySelector('.upload-icon');
            const uploadTitle = uploadBox.querySelector('.upload-title');
            const delContainer = document.getElementById('upload-delete-btn-container');
            
            if (this.files && this.files.length > 0) {
                const file = this.files[0];
                const maxSizeBytes = 5 * 1024 * 1024; // 5MB limit
                
                if (file.size > maxSizeBytes) {
                    // Reset input
                    this.value = '';
                    
                    // Show error state
                    fileNameLabel.textContent = "Gagal: File terlalu besar! Maksimal 5MB.";
                    fileNameLabel.style.display = 'block';
                    fileNameLabel.style.color = '#ef4444';
                    
                    uploadIcon.className = "fa fa-exclamation-triangle upload-icon";
                    uploadIcon.style.color = "#ef4444";
                    uploadIcon.style.textShadow = "0 0 10px rgba(239, 68, 68, 0.3)";
                    
                    uploadTitle.textContent = "Ukuran File Melebihi Batas!";
                    uploadBox.style.borderColor = "#ef4444";
                    uploadBox.style.background = "rgba(239, 68, 68, 0.05)";
                    
                    if (window.uploadedFileUrl) {
                        URL.revokeObjectURL(window.uploadedFileUrl);
                        window.uploadedFileUrl = null;
                    }
                    window.uploadedFileError = "Ukuran berkas melebihi batas maksimal 5MB. Silakan unggah dokumen yang lebih kecil.";
                    
                    if (delContainer) delContainer.style.display = 'block';
                } else {
                    // Valid file
                    if (window.uploadedFileUrl) {
                        URL.revokeObjectURL(window.uploadedFileUrl);
                    }
                    window.uploadedFileUrl = URL.createObjectURL(file);
                    window.uploadedFileError = null;
                    
                    fileNameLabel.textContent = "Terpilih: " + file.name + " (" + (file.size / 1024 / 1024).toFixed(2) + " MB)";
                    fileNameLabel.style.display = 'block';
                    fileNameLabel.style.color = '#4ade80';
                    
                    uploadIcon.className = "fa fa-file-text upload-icon";
                    uploadIcon.style.color = "#4ade80";
                    uploadIcon.style.textShadow = "0 0 10px rgba(74, 222, 128, 0.3)";
                    
                    uploadTitle.textContent = "Dokumen Siap Dikirim!";
                    uploadBox.style.borderColor = "#22c55e";
                    uploadBox.style.background = "rgba(34, 197, 94, 0.05)";
                    
                    if (delContainer) delContainer.style.display = 'block';
                }
            } else {
                fileNameLabel.style.display = 'none';
                uploadIcon.className = "fa fa-cloud-upload upload-icon";
                uploadIcon.style.color = "var(--industrial-gold)";
                uploadIcon.style.textShadow = "none";
                uploadTitle.textContent = "Pilih File Surat/Dokumen Penawaran";
                uploadBox.style.borderColor = "rgba(245, 158, 11, 0.25)";
                uploadBox.style.background = "rgba(26, 34, 50, 0.3)";
                
                if (window.uploadedFileUrl) {
                    URL.revokeObjectURL(window.uploadedFileUrl);
                    window.uploadedFileUrl = null;
                }
                window.uploadedFileError = null;
                
                if (delContainer) delContainer.style.display = 'none';
            }
            
            // Think twice: Always call preview update
            updateSidebarPreview();
        });
    }
    
    // Clear Selected Document Function (Responsive and Secure)
    window.clearSelectedDocument = function(event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        
        const fileInput = document.getElementById('document_file');
        if (fileInput) {
            fileInput.value = '';
        }
        
        if (window.uploadedFileUrl) {
            URL.revokeObjectURL(window.uploadedFileUrl);
            window.uploadedFileUrl = null;
        }
        window.uploadedFileError = null;
        
        const uploadBox = document.querySelector('.custom-upload-box');
        if (uploadBox) {
            const fileNameLabel = uploadBox.querySelector('.selected-file-name');
            const uploadIcon = uploadBox.querySelector('.upload-icon');
            const uploadTitle = uploadBox.querySelector('.upload-title');
            
            fileNameLabel.style.display = 'none';
            uploadIcon.className = "fa fa-cloud-upload upload-icon";
            uploadIcon.style.color = "var(--industrial-gold)";
            uploadIcon.style.textShadow = "none";
            uploadTitle.textContent = "Pilih File Surat/Dokumen Penawaran";
            uploadBox.style.borderColor = "rgba(245, 158, 11, 0.25)";
            uploadBox.style.background = "rgba(26, 34, 50, 0.3)";
        }
        
        const delContainer = document.getElementById('upload-delete-btn-container');
        if (delContainer) {
            delContainer.style.display = 'none';
        }
        
        updateSidebarPreview();
    };
    
    // Run pre-selection checking on load for vhid GET parameter
    updateSidebarPreview();
});
</script>
</body>
</html>
