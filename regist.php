<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

include('includes/config.php');
?>
<!DOCTYPE HTML>
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>CV. Setia Hati Zikir | Registrasi Akun</title>
<!--Bootstrap -->
<link rel="stylesheet" href="assets/css/bootstrap.min.css" type="text/css">
<!--Custome Style -->
<link rel="stylesheet" href="assets/css/style.css" type="text/css">
<!--slick-slider -->
<link href="assets/css/slick.css" rel="stylesheet">
<!--bootstrap-slider -->
<link href="assets/css/bootstrap-slider.min.css" rel="stylesheet">
<!--FontAwesome Font Style -->
<link href="assets/css/font-awesome.min.css" rel="stylesheet">
<!-- Google-Font-->
<link href="https://fonts.googleapis.com/css?family=Lato:300,400,700,900" rel="stylesheet">

<script type="text/javascript">
// Validasi Form Individual
function checkLetter(theform)
{
    var pola_nama = /^[a-zA-Z .]*$/;
    if (!pola_nama.test(theform.fullname.value)){
        alert('Hanya huruf yang diperbolehkan untuk Nama!');
        theform.fullname.focus();
        return false;
    }
    
    if(theform.pass.value != theform.conf.value)
    {
        alert("Password dan Konfirmasi Password tidak sama!");
        theform.conf.focus();
        return false;
    }
    return true;
}

// Validasi Form Corporate
function checkCorporate(theform)
{
    if(theform.password.value != theform.confirm_password.value)
    {
        alert("Password dan Konfirmasi Password perusahaan tidak sama!");
        theform.confirm_password.focus();
        return false;
    }
    return true;
}

// Switch formulir
function switchRegType(type) {
    if (type === 'individual') {
        document.getElementById('btn-individual').classList.add('active-type');
        document.getElementById('btn-corporate').classList.remove('active-type');
        document.getElementById('form-individual-container').style.display = 'block';
        document.getElementById('form-corporate-container').style.display = 'none';
    } else {
        document.getElementById('btn-individual').classList.remove('active-type');
        document.getElementById('btn-corporate').classList.add('active-type');
        document.getElementById('form-individual-container').style.display = 'none';
        document.getElementById('form-corporate-container').style.display = 'block';
    }
}
// Automatic URL parameter B2B tab check
document.addEventListener("DOMContentLoaded", function() {
    const urlParams = new URLSearchParams(window.location.search);
    const type = urlParams.get('type');
    if (type === 'corporate') {
        switchRegType('corporate');
    }
});
</script>
    <link href="assets/css/regist.css" rel="stylesheet" />
</head>
<body>
        
<!--Header-->
<?php include('includes/header.php');?>
<!-- /Header --> 

<section class="user_profile inner_pages" style="background-color: #0c101a; padding: 100px 0; background: radial-gradient(circle at 50% 50%, rgba(245, 158, 11, 0.08) 0%, transparent 60%), #0c101a; position: relative; min-height: 100vh;">
  <div class="container">
    <div class="row">
      <div class="col-md-8 col-md-offset-2">
        <div class="reg-card">
          <h3 class="reg-title text-center">Registrasi Akun Penyewa</h3>
          <p class="text-center text-muted" style="margin-bottom: 30px;">Daftar untuk mengakses sistem pengajuan sewa armada</p>
          
          <!-- Selektor Tipe Pendaftaran -->
          <div class="reg-selector">
            <button type="button" id="btn-individual" class="active-type" onclick="switchRegType('individual')">
              <i class="fa fa-user"></i>
              <span>Perorangan</span>
            </button>
            <button type="button" id="btn-corporate" onclick="switchRegType('corporate')">
              <i class="fa fa-building"></i>
              <span>Perusahaan</span>
            </button>
          </div>

          <!-- FORM INDIVIDUAL (PERORANGAN) -->
          <div id="form-individual-container">
            <form method="post" name="theform" action="registact.php" id="theform" onSubmit="return checkLetter(this);" enctype="multipart/form-data">
              <div class="section-subtitle"><i class="fa fa-user-circle"></i> Data Identitas Perorangan</div>
              <div class="form-group">
                <label>Nama Lengkap *</label>
                <input type="text" class="form-control" name="fullname" placeholder="Nama sesuai KTP" required="required">
              </div>
              <div class="form-group">
                <label>Nomor Telepon / WA *</label>
                <input type="number" class="form-control" name="mobileno" placeholder="Contoh: 08123456789" minlength="10" maxlength="15" required="required">
              </div>
              <div class="form-group">
                <label>Alamat Email *</label>
                <input type="email" class="form-control" name="emailid" id="emailid" placeholder="Alamat email aktif" required="required">
              </div>
              <div class="form-group">
                <label>Alamat Rumah Lengkap *</label>
                <input type="text" class="form-control" name="alamat" placeholder="Alamat domisili saat ini" required="required">
              </div>
              
              <div class="section-subtitle"><i class="fa fa-file-text-o"></i> Upload Dokumen Personal</div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Foto KTP *</label>
                    <div class="custom-file-upload-box">
                      <div class="file-box-placeholder">
                        <i class="fa fa-id-card-o file-box-icon"></i>
                        <span class="file-box-text">Upload KTP (PDF/JPG)</span>
                      </div>
                      <div class="file-box-preview" style="display: none;"></div>
                      <input type="file" name="img1" accept=".pdf,image/*" required="required" class="file-box-input">
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Foto SIM (Surat Izin Mengemudi) *</label>
                    <div class="custom-file-upload-box">
                      <div class="file-box-placeholder">
                        <i class="fa fa-drivers-license-o file-box-icon"></i>
                        <span class="file-box-text">Upload SIM (PDF/JPG)</span>
                      </div>
                      <div class="file-box-preview" style="display: none;"></div>
                      <input type="file" name="img2" accept=".pdf,image/*" required="required" class="file-box-input">
                    </div>
                  </div>
                </div>
              </div>
              
              <div class="section-subtitle"><i class="fa fa-lock"></i> Keamanan Akun</div>
              <div class="form-group">
                <label>Password *</label>
                <input type="password" class="form-control" id="pass" name="pass" placeholder="Password minimal 6 karakter" required="required">
              </div>
              <div class="form-group">
                <label>Konfirmasi Password *</label>
                <input type="password" class="form-control" id="conf" name="conf" placeholder="Ulangi password" required="required">
              </div>
              <div class="form-group checkbox">
                <input type="checkbox" id="terms_agree" required="required" checked="">
                <label for="terms_agree">Saya menyetujui seluruh <a href="page.php?type=terms" target="_blank">Syarat & Ketentuan</a> layanan CV. Setia Hati Zikir</label>
              </div>
              <div class="form-group">
                <input type="submit" value="Daftar & Masuk Ke Portal" class="btn btn-block">
              </div>
            </form>
          </div>

          <!-- FORM CORPORATE (PERUSAHAAN) -->
          <div id="form-corporate-container" style="display: none;">
            <form method="post" name="corpform" action="corporate-register.php" id="corpform" onSubmit="return checkCorporate(this);" enctype="multipart/form-data">
              <!-- Data Perusahaan -->
              <div class="form-group">
                <label>Nama Perusahaan *</label>
                <input type="text" class="form-control" name="nama_perusahaan" placeholder="PT / CV / dll" required="required">
              </div>
              <div class="form-group">
                <label>Bidang Usaha *</label>
                <select class="form-control" name="bidang_usaha" required="required">
                  <option value="" disabled selected>Pilih bidang...</option>
                  <option value="Minyak & Gas">Minyak & Gas</option>
                  <option value="Pertambangan">Pertambangan</option>
                  <option value="Konstruksi">Konstruksi</option>
                  <option value="Logistik & Transportasi">Logistik & Transportasi</option>
                  <option value="Lainnya">Lainnya</option>
                </select>
              </div>
              <div class="form-group">
                <label>Alamat Perusahaan *</label>
                <input type="text" class="form-control" name="alamat" placeholder="Alamat kantor utama" required="required">
              </div>

              <!-- PIC Data -->
              <div class="section-subtitle"><i class="fa fa-user-circle-o"></i> Data PIC (Penanggung Jawab)</div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Nama PIC *</label>
                    <input type="text" class="form-control" name="pic_name" placeholder="Nama lengkap" required="required">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Jabatan *</label>
                    <input type="text" class="form-control" name="jabatan" placeholder="Contoh: Procurement Manager" required="required">
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Email Perusahaan *</label>
                    <input type="email" class="form-control" name="email_perusahaan" placeholder="pic@perusahaan.com" required="required">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Nomor HP PIC *</label>
                    <input type="text" class="form-control" name="pic_telp" placeholder="+62 812 xxxx xxxx" required="required">
                  </div>
                </div>
              </div>

              <!-- Dokumen -->
              <div class="section-subtitle"><i class="fa fa-file-text-o"></i> Upload Dokumen Perusahaan</div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>NPWP Perusahaan *</label>
                    <div class="custom-file-upload-box">
                      <div class="file-box-placeholder">
                        <i class="fa fa-file-pdf-o file-box-icon"></i>
                        <span class="file-box-text">Upload NPWP (PDF/JPG)</span>
                      </div>
                      <div class="file-box-preview" style="display: none;"></div>
                      <input type="file" name="npwp_file" accept=".pdf,image/*" required="required" class="file-box-input">
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>SIUP / Perizinan *</label>
                    <div class="custom-file-upload-box">
                      <div class="file-box-placeholder">
                        <i class="fa fa-file-text-o file-box-icon"></i>
                        <span class="file-box-text">Upload dokumen perizinan</span>
                      </div>
                      <div class="file-box-preview" style="display: none;"></div>
                      <input type="file" name="siup_file" accept=".pdf,image/*" required="required" class="file-box-input">
                    </div>
                  </div>
                </div>
              </div>

              <!-- Password -->
              <div class="section-subtitle"><i class="fa fa-lock"></i> Buat Password</div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Password *</label>
                    <input type="password" class="form-control" name="password" placeholder="Min. 8 karakter" required="required">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Konfirmasi Password *</label>
                    <input type="password" class="form-control" name="confirm_password" placeholder="Ulangi password" required="required">
                  </div>
                </div>
              </div>

              <div class="form-group checkbox" style="margin-top: 15px;">
                <input type="checkbox" id="corp_terms_agree" required="required" checked="">
                <label for="corp_terms_agree">Kami menjamin keabsahan dokumen perusahaan di atas & patuh pada syarat kerjasama B2B.</label>
              </div>
              
              <div class="form-group">
                <input type="submit" value="Daftar & Masuk Ke Portal" class="btn btn-block">
              </div>
            </form>
          </div>
          
          <div class="modal-footer text-center">
            <p>Sudah punya akun? <a href="#loginform" data-toggle="modal" data-dismiss="modal">Masuk di sini</a></p>
          </div>
          
        </div>
      </div>
    </div>
  </div>
</section>

<!--Footer -->
<?php include('includes/footer.php');?>
<!-- /Footer--> 

<!--Back to top-->
<div id="back-top" class="back-top"> <a href="#top"><i class="fa fa-angle-up" aria-hidden="true"></i> </a> </div>

<!--Login-Form -->
<?php include('includes/login.php');?>

<!--Forgot-password-Form -->
<?php include('includes/forgotpassword.php');?>

<!-- Scripts --> 
<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script> 
<script src="assets/js/interface.js"></script> 

<!-- Custom Interactive File Upload Handler (Preview, Max-size & Delete engine) -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const fileBoxes = document.querySelectorAll('.custom-file-upload-box');
    
    fileBoxes.forEach(function(box) {
        const input = box.querySelector('.file-box-input');
        const placeholder = box.querySelector('.file-box-placeholder');
        const preview = box.querySelector('.file-box-preview');
        
        input.addEventListener('change', function(e) {
            const file = input.files[0];
            if (!file) return;
            
            // Validate Max Size (5 Megabytes = 5 * 1024 * 1024 bytes)
            const maxSize = 5 * 1024 * 1024;
            if (file.size > maxSize) {
                alert('Ukuran file "' + file.name + '" terlalu besar! Maksimal ukuran file yang diperbolehkan adalah 5MB.');
                input.value = '';
                return;
            }
            
            // Set visual container state to has-file
            box.classList.add('has-file');
            placeholder.style.display = 'none';
            preview.style.display = 'flex';
            
            // Build preview structure dynamically
            if (file.type.startsWith('image/')) {
                // Image preview with reader
                const reader = new FileReader();
                reader.onload = function(event) {
                    preview.innerHTML = `
                        <div class="file-preview-container">
                            <img src="${event.target.result}" class="file-preview-thumbnail" alt="Preview">
                            <span class="file-preview-name">${file.name}</span>
                            <button type="button" class="file-delete-btn" title="Hapus File"><i class="fa fa-trash"></i></button>
                        </div>
                    `;
                    
                    // Bind delete action
                    const deleteBtn = preview.querySelector('.file-delete-btn');
                    deleteBtn.addEventListener('click', function(event) {
                        event.preventDefault();
                        event.stopPropagation();
                        
                        input.value = '';
                        box.classList.remove('has-file');
                        preview.innerHTML = '';
                        preview.style.display = 'none';
                        placeholder.style.display = 'block';
                    });
                };
                reader.readAsDataURL(file);
            } else {
                // PDF / Doc preview
                let iconClass = 'fa-file-pdf-o';
                if (file.name.toLowerCase().endsWith('.pdf')) {
                    iconClass = 'fa-file-pdf-o';
                } else {
                    iconClass = 'fa-file-text-o';
                }
                
                preview.innerHTML = `
                    <div class="file-preview-container">
                        <i class="fa ${iconClass} file-box-icon" style="color: var(--industrial-gold); font-size: 36px; margin-bottom: 5px;"></i>
                        <span class="file-preview-name">${file.name}</span>
                        <button type="button" class="file-delete-btn" title="Hapus File"><i class="fa fa-trash"></i></button>
                    </div>
                `;
                
                // Bind delete action
                const deleteBtn = preview.querySelector('.file-delete-btn');
                deleteBtn.addEventListener('click', function(event) {
                    event.preventDefault();
                    event.stopPropagation();
                    
                    input.value = '';
                    box.classList.remove('has-file');
                    preview.innerHTML = '';
                    preview.style.display = 'none';
                    placeholder.style.display = 'block';
                });
            }
        });
    });
});
</script>
</body>
</html>