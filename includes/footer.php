<?php
if(isset($_POST['emailsubscibe']))
{
$subscriberemail=$_POST['subscriberemail'];
$sql ="SELECT * FROM subscribers WHERE email_sub='$subscriberemail'";
$query = mysqli_query($koneksidb,$sql);
if(mysqli_num_rows($query)>0)
{
echo "<script>alert('Already Subscribed.');</script>";
}
else{
$sql1="INSERT INTO subscribers(email_sub) VALUES('$subscriberemail')";
$lastInsertId=mysqli_query($koneksidb, $sql1);
if($lastInsertId)
{
echo "<script>alert('Subscribed successfully.');</script>";
}
else 
{
echo "<script>alert('Something went wrong. Please try again');</script>";
}
}
}
?>

<footer>
  <div class="footer-top" style="padding: 50px 0 40px; background-color: #0c101a; border-top: 1px solid rgba(255, 255, 255, 0.05); font-family: 'Inter', sans-serif;">
    <div class="container" style="max-width: 1200px;">
      <div class="row" style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between;">
        
        <!-- Column 1: Brand Info -->
        <div class="col-xs-12 col-sm-3 col-md-3" style="margin-bottom: 30px;">
          <h6 style="color: white; font-weight: 800; text-transform: uppercase; font-size: 14px; letter-spacing: 0.5px; margin-bottom: 20px; border: none !important; padding: 0 !important;">CV. Setia Hati Zikir</h6>
          <p style="color: #64748b; font-size: 13px; line-height: 1.6; font-weight: 500; margin: 0;">
            Layanan manajemen armada khusus untuk operasi Minyak, Gas & Pertambangan di Indonesia. Unit berkinerja tinggi dengan standar keselamatan tanpa kompromi.
          </p>
        </div>

        <!-- Column 2: Quick Links -->
        <div class="col-xs-12 col-sm-3 col-md-3" style="margin-bottom: 30px;">
          <h6 style="color: white; font-weight: 800; text-transform: uppercase; font-size: 14px; letter-spacing: 0.5px; margin-bottom: 20px; border: none !important; padding: 0 !important;">Quick Links</h6>
          <ul style="list-style: none; padding-left: 0; margin-bottom: 0; display: flex; flex-direction: column; gap: 10px;">
            <li><a href="car-listing.php" style="color: #64748b !important; font-size: 13px; font-weight: 600; transition: var(--transition-smooth); display: block;">Armada</a></li>
            <li><a href="layanan.php" style="color: #64748b !important; font-size: 13px; font-weight: 600; transition: var(--transition-smooth); display: block;">Layanan</a></li>
            <li><a href="#contact" style="color: #64748b !important; font-size: 13px; font-weight: 600; transition: var(--transition-smooth); display: block;">Hubungi Kami</a></li>
            <li><a href="tentang-kami.php" style="color: #64748b !important; font-size: 13px; font-weight: 600; transition: var(--transition-smooth); display: block;">Tentang Kami</a></li>
          </ul>
        </div>

        <!-- Column 3: Legal & Safety -->
        <div class="col-xs-12 col-sm-3 col-md-3" style="margin-bottom: 30px;">
          <h6 style="color: white; font-weight: 800; text-transform: uppercase; font-size: 14px; letter-spacing: 0.5px; margin-bottom: 20px; border: none !important; padding: 0 !important;">Legal & Safety</h6>
          <ul style="list-style: none; padding-left: 0; margin-bottom: 0; display: flex; flex-direction: column; gap: 10px;">
            <li><a href="page.php?type=privacy" style="color: #64748b !important; font-size: 13px; font-weight: 600; transition: var(--transition-smooth); display: block;">Privacy Policy</a></li>
            <li><a href="page.php?type=terms" style="color: #64748b !important; font-size: 13px; font-weight: 600; transition: var(--transition-smooth); display: block;">Terms of Service</a></li>
          </ul>
        </div>

        <!-- Column 4: Sertifikasi -->
        <div class="col-xs-12 col-sm-3 col-md-3" style="margin-bottom: 30px;">
          <h6 style="color: white; font-weight: 800; text-transform: uppercase; font-size: 14px; letter-spacing: 0.5px; margin-bottom: 20px; border: none !important; padding: 0 !important;">Sertifikasi</h6>
          <div style="display: flex; gap: 15px; align-items: center;">
            <!-- HSE Shield 1 -->
            <div style="width: 38px; height: 38px; border-radius: 6px; background-color: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); display: flex; align-items: center; justify-content: center;" title="HSE Certified">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" style="width: 20px; height: 20px; fill: var(--industrial-gold);">
                <path d="M12 1L3 5v6c0 5.5 4.5 10 9 12 4.5-2 9-6.5 9-12V5l-9-4zm0 2.2l7 3.1V11c0 4.2-3.3 7.8-7 9.3-3.7-1.5-7-5.1-7-9.3V6.3l7-3.1zM11 7v6h2V7h-2zm0 8v2h2v-2h-2z"/>
              </svg>
            </div>
            <!-- SMK3 Shield 2 -->
            <div style="width: 38px; height: 38px; border-radius: 6px; background-color: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); display: flex; align-items: center; justify-content: center;" title="SMK3 Certified">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" style="width: 20px; height: 20px; fill: var(--industrial-gold);">
                <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10 10-4.5 10-10S17.5 2 12 2zm1 14.5c0 .8-.7 1.5-1.5 1.5s-1.5-.7-1.5-1.5.7-1.5 1.5-1.5 1.5.7 1.5 1.5zm.3-5.2l-.4 3.7h-1.8l-.4-3.7V6h2.6v5.3z"/>
              </svg>
            </div>
            <!-- ISO Shield 3 -->
            <div style="width: 38px; height: 38px; border-radius: 6px; background-color: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); display: flex; align-items: center; justify-content: center;" title="ISO 9001 & 45001 Certified">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" style="width: 20px; height: 20px; fill: var(--industrial-gold);">
                <path d="M12 2L1 21h22L12 2zm0 3.9L19.7 19H4.3L12 5.9zM11 9v4h2V9h-2zm0 6v2h2v-2h-2z"/>
              </svg>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
  <div class="footer-bottom" style="background-color: #06080e; padding: 20px 0; border-top: 1px solid rgba(255, 255, 255, 0.03);">
    <div class="container" style="max-width: 1200px;">
      <div class="row">
        <div class="col-md-12 text-center">
          <p style="margin: 0; color: #475569; font-size: 12px; font-family: 'Inter', sans-serif;">
            Copyright &copy; <script type='text/javascript'>var creditsyear = new Date();document.write(creditsyear.getFullYear());</script> <strong>CV. Setia Hati Zikir</strong>. All Rights Reserved.
          </p>
        </div>
      </div>
    </div>
  </div>
</footer>

<!-- Think twice: Premium submission loading spinner and pulse animations (Context-Aware) -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (event.defaultPrevented) return;
            
            const btn = form.querySelector('button[type="submit"], input[type="submit"]');
            if (btn) {
                let loadingText = 'MEMPROSES...';
                
                // Set high-contrast contextual text depending on the action
                if (btn.name === 'send_message' || btn.name === 'send') {
                    loadingText = 'MENGIRIM PESAN...';
                } else if (btn.name === 'submit_booking') {
                    loadingText = 'MENGECEK JADWAL...';
                } else if (btn.name === 'submit') {
                    loadingText = 'MENGUNGGAH & MENYIMPAN...';
                } else if (btn.value && btn.value.toLowerCase().includes('daftar')) {
                    loadingText = 'MENDAFTARKAN AKUN...';
                } else if (btn.value && btn.value.toLowerCase().includes('masuk')) {
                    loadingText = 'VERIFIKASI AKSES...';
                }
                
                btn.classList.add('shz-btn-submitting');
                
                if (btn.tagName.toLowerCase() === 'button') {
                    btn.innerHTML = `<i class="fa fa-spinner fa-spin"></i> &nbsp; ${loadingText}`;
                } else if (btn.tagName.toLowerCase() === 'input') {
                    btn.value = loadingText;
                }
                
                // Disable button slightly after to allow form action to trigger safely
                setTimeout(function() {
                    btn.disabled = true;
                }, 50);
            }
        });
    });
});
</script>