<?php
if(isset($_POST['login']))
{
  $email = trim($_POST['email']);
  $password_raw = $_POST['password'];
  
  // Menggunakan Prepared Statements untuk mencegah SQL Injection
  $stmt = $koneksidb->prepare("SELECT users.*, cp.nama_perusahaan FROM users LEFT JOIN corporate_profiles cp ON users.email = cp.pic_email WHERE users.email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $result = $stmt->get_result();
  
  if($result->num_rows > 0) {
      $user = $result->fetch_assoc();
      
      // Verifikasi BCrypt dengan fallback MD5 untuk akun lama
      if (password_verify($password_raw, $user['password']) || md5($password_raw) === $user['password']) {
          $_SESSION['ulogin'] = $user['email'];
          $_SESSION['login'] = $user['email']; // Untuk kompatibilitas B2B
          $_SESSION['email'] = $user['email']; // Untuk dasbor korporat B2B
          $_SESSION['fname'] = !empty($user['nama_perusahaan']) ? $user['nama_perusahaan'] : $user['nama_user'];
          $_SESSION['flash_alert'] = 'Selamat datang kembali, ' . $_SESSION['fname'] . '!';
          
          $currentpage = $_SERVER['REQUEST_URI'];
          // Jika login dari dasbor atau halaman lain, arahkan dengan benar
          if (strpos($currentpage, 'login.php') !== false) {
              echo "<script type='text/javascript'> document.location = '../index.php'; </script>";
          } else {
              echo "<script type='text/javascript'> document.location = '$currentpage'; </script>";
          }
          exit();
      } else {
          echo "<script>alert('Password Salah!');</script>";
      }
  } else {
      echo "<script>alert('Akun tidak terdaftar!');</script>";
  }
  $stmt->close();
}
?>

<div class="modal fade" id="loginform" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document" style="max-width: 420px;">
    <div class="modal-content shz-login-card">

      <!-- Animated gradient border overlay -->
      <div class="shz-login-border-glow"></div>

      <!-- Close button -->
      <button type="button" class="close shz-login-close" data-dismiss="modal" aria-label="Close">
        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M14 4L4 14M4 4l10 10" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
      </button>

      <!-- Header with animated icon -->
      <div class="shz-login-header">
        <div class="shz-login-icon-ring">
          <div class="shz-login-icon-inner">
            <i class="fa fa-lock"></i>
          </div>
        </div>
        <h3>Masuk ke Akun Anda</h3>
        <p>Akses portal penyewa CV. Setia Hati Zikir</p>
      </div>

      <!-- Login Form -->
      <div class="shz-login-body">
        <form method="post" id="shz-login-form">

          <!-- Email Field -->
          <div class="shz-input-group">
            <div class="shz-input-icon"><i class="fa fa-envelope"></i></div>
            <input type="email" class="shz-input" name="email" id="shz-login-email" placeholder=" " required autocomplete="email">
            <label class="shz-input-label" for="shz-login-email">Alamat Email</label>
            <div class="shz-input-focus-line"></div>
          </div>

          <!-- Password Field -->
          <div class="shz-input-group">
            <div class="shz-input-icon"><i class="fa fa-key"></i></div>
            <input type="password" class="shz-input" name="password" id="shz-login-password" placeholder=" " required autocomplete="current-password">
            <label class="shz-input-label" for="shz-login-password">Password</label>
            <button type="button" class="shz-pw-toggle" onclick="shzTogglePassword()" tabindex="-1">
              <i class="fa fa-eye" id="shz-pw-eye"></i>
            </button>
            <div class="shz-input-focus-line"></div>
          </div>

          <!-- Forgot Password -->
          <div style="text-align: right; margin: -4px 0 20px;">
            <a href="#forgotpassword" data-toggle="modal" data-dismiss="modal" class="shz-forgot-link">
              <i class="fa fa-shield" style="font-size: 10px;"></i> Lupa Password?
            </a>
          </div>

          <!-- Submit Button -->
          <button type="submit" name="login" value="1" class="shz-login-btn" id="shz-login-submit">
            <span class="shz-login-btn-text">MASUK</span>
            <span class="shz-login-btn-icon"><i class="fa fa-arrow-right"></i></span>
            <div class="shz-btn-shimmer"></div>
          </button>
        </form>
      </div>

      <!-- Footer -->
      <div class="shz-login-footer">
        <div class="shz-login-divider">
          <span>atau</span>
        </div>
        <p>Belum punya akun? <a href="regist.php" class="shz-register-link">Daftar Sekarang <i class="fa fa-chevron-right" style="font-size: 9px;"></i></a></p>
      </div>

    </div>
  </div>
</div>

<!-- Login Modal Premium Dark Theme Styles -->
<style>
/* ═══════════════════════════════════════════════════════════════════════════
   SHZ LOGIN MODAL — PREMIUM DARK GLASSMORPHISM
   ═══════════════════════════════════════════════════════════════════════════ */

/* Modal backdrop */
#loginform.modal.in .modal-dialog {
  transform: none !important;
}
#loginform .modal-dialog {
  margin: 80px auto;
}

/* ─── Card ─── */
.shz-login-card {
  background: linear-gradient(165deg, rgba(17, 24, 39, 0.97) 0%, rgba(12, 16, 26, 0.99) 100%) !important;
  backdrop-filter: blur(24px) !important;
  -webkit-backdrop-filter: blur(24px) !important;
  border: 1px solid rgba(245, 158, 11, 0.12) !important;
  border-radius: 20px !important;
  padding: 45px 40px 35px !important;
  box-shadow:
    0 25px 60px rgba(0, 0, 0, 0.7),
    0 0 80px rgba(245, 158, 11, 0.04),
    inset 0 1px 0 rgba(255, 255, 255, 0.04) !important;
  position: relative;
  overflow: hidden;
  animation: shzLoginCardEnter 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes shzLoginCardEnter {
  0% { opacity: 0; transform: translateY(30px) scale(0.96) rotateX(4deg); }
  100% { opacity: 1; transform: translateY(0) scale(1) rotateX(0deg); }
}

/* Animated border glow */
.shz-login-border-glow {
  position: absolute;
  inset: -1px;
  border-radius: 20px;
  padding: 1.5px;
  background: linear-gradient(135deg, rgba(245, 158, 11, 0.5), transparent 40%, transparent 60%, rgba(245, 158, 11, 0.3));
  -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
  -webkit-mask-composite: xor;
  mask-composite: exclude;
  pointer-events: none;
  opacity: 0.6;
  animation: shzBorderRotate 6s linear infinite;
}
@keyframes shzBorderRotate {
  0% { filter: hue-rotate(0deg); opacity: 0.4; }
  50% { opacity: 0.8; }
  100% { filter: hue-rotate(360deg); opacity: 0.4; }
}

/* Background mesh */
.shz-login-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  background-image: radial-gradient(rgba(245, 158, 11, 0.04) 1px, transparent 1px);
  background-size: 22px 22px;
  pointer-events: none;
  opacity: 0.5;
}

/* Ambient glow */
.shz-login-card::after {
  content: '';
  position: absolute;
  top: -60%; left: -30%;
  width: 160%; height: 160%;
  background: radial-gradient(circle at 30% 20%, rgba(245, 158, 11, 0.06) 0%, transparent 50%);
  pointer-events: none;
  animation: shzAmbientFloat 8s ease-in-out infinite;
}
@keyframes shzAmbientFloat {
  0%, 100% { transform: translate(0, 0); }
  50% { transform: translate(15px, 10px); }
}

/* ─── Close Button ─── */
.shz-login-close {
  position: absolute !important;
  top: 18px; right: 18px;
  width: 36px; height: 36px;
  border-radius: 50% !important;
  background: rgba(255, 255, 255, 0.04) !important;
  border: 1px solid rgba(255, 255, 255, 0.08) !important;
  color: #94a3b8 !important;
  display: flex !important;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s ease !important;
  z-index: 10;
  opacity: 1 !important;
  padding: 0 !important;
  margin: 0 !important;
  float: none !important;
  font-size: 14px !important;
  line-height: 1 !important;
}
.shz-login-close:hover {
  background: rgba(239, 68, 68, 0.15) !important;
  border-color: rgba(239, 68, 68, 0.3) !important;
  color: #f87171 !important;
  transform: rotate(90deg);
}

/* ─── Header ─── */
.shz-login-header {
  text-align: center;
  margin-bottom: 35px;
  position: relative;
  z-index: 2;
}

.shz-login-icon-ring {
  width: 72px; height: 72px;
  border-radius: 50%;
  margin: 0 auto 20px;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
}
.shz-login-icon-ring::before {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: 50%;
  border: 2px solid transparent;
  border-top-color: #f59e0b;
  border-right-color: rgba(245, 158, 11, 0.3);
  animation: shzIconSpin 3s linear infinite;
}
@keyframes shzIconSpin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.shz-login-icon-inner {
  width: 56px; height: 56px;
  border-radius: 50%;
  background: linear-gradient(135deg, rgba(245, 158, 11, 0.15), rgba(245, 158, 11, 0.05));
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 0 30px rgba(245, 158, 11, 0.1);
  animation: shzIconPulse 2s ease-in-out infinite;
}
@keyframes shzIconPulse {
  0%, 100% { box-shadow: 0 0 20px rgba(245, 158, 11, 0.08); }
  50% { box-shadow: 0 0 35px rgba(245, 158, 11, 0.2); }
}
.shz-login-icon-inner i {
  font-size: 22px;
  color: #f59e0b;
}

.shz-login-header h3 {
  font-weight: 900 !important;
  color: #ffffff !important;
  font-size: 22px !important;
  margin: 0 0 6px !important;
  letter-spacing: -0.3px;
  text-transform: uppercase;
}
.shz-login-header p {
  color: #64748b !important;
  font-size: 13px !important;
  margin: 0 !important;
  font-weight: 500;
}

/* ─── Form Body ─── */
.shz-login-body {
  position: relative;
  z-index: 2;
}

/* ─── Input Group ─── */
.shz-input-group {
  position: relative;
  margin-bottom: 22px;
}
.shz-input-icon {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  color: #475569;
  font-size: 14px;
  transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
  z-index: 3;
  pointer-events: none;
}
.shz-input-group:focus-within .shz-input-icon {
  color: #f59e0b;
  transform: translateY(-50%) scale(1.1);
}

.shz-input {
  width: 100%;
  background: rgba(15, 23, 42, 0.6) !important;
  border: 1.5px solid rgba(255, 255, 255, 0.06) !important;
  border-radius: 10px !important;
  padding: 16px 50px 16px 44px !important;
  color: #ffffff !important;
  font-size: 14px !important;
  font-weight: 600 !important;
  font-family: 'Inter', sans-serif !important;
  transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1) !important;
  outline: none !important;
  box-shadow: none !important;
  height: auto !important;
}
.shz-input:focus {
  border-color: rgba(245, 158, 11, 0.5) !important;
  background: rgba(15, 23, 42, 0.85) !important;
  box-shadow: 0 0 20px rgba(245, 158, 11, 0.08), 0 0 0 3px rgba(245, 158, 11, 0.06) !important;
}
.shz-input:hover:not(:focus) {
  border-color: rgba(255, 255, 255, 0.12) !important;
}

/* Floating Label */
.shz-input-label {
  position: absolute;
  left: 44px;
  top: 50%;
  transform: translateY(-50%);
  color: #64748b !important;
  font-size: 13px !important;
  font-weight: 600 !important;
  pointer-events: none;
  transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
  margin: 0 !important;
  padding: 0 4px;
  background: transparent;
}
.shz-input:focus ~ .shz-input-label,
.shz-input:not(:placeholder-shown) ~ .shz-input-label {
  top: -1px;
  left: 14px;
  font-size: 10px !important;
  color: #f59e0b !important;
  font-weight: 800 !important;
  text-transform: uppercase;
  letter-spacing: 0.8px;
  background: linear-gradient(to bottom, transparent 45%, rgba(15, 23, 42, 0.9) 45%);
}

/* Focus underline effect */
.shz-input-focus-line {
  position: absolute;
  bottom: 0; left: 50%;
  width: 0; height: 2px;
  background: linear-gradient(90deg, transparent, #f59e0b, transparent);
  border-radius: 2px;
  transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
  transform: translateX(-50%);
}
.shz-input-group:focus-within .shz-input-focus-line {
  width: 80%;
}

/* Password Toggle */
.shz-pw-toggle {
  position: absolute;
  right: 14px;
  top: 50%;
  transform: translateY(-50%);
  background: none !important;
  border: none !important;
  color: #475569 !important;
  font-size: 15px;
  cursor: pointer;
  padding: 4px 6px !important;
  z-index: 3;
  transition: all 0.3s ease;
  outline: none !important;
  box-shadow: none !important;
  line-height: 1 !important;
}
.shz-pw-toggle:hover {
  color: #f59e0b !important;
}

/* ─── Forgot Password Link ─── */
.shz-forgot-link {
  font-size: 11.5px !important;
  color: #f59e0b !important;
  text-decoration: none !important;
  font-weight: 700 !important;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.shz-forgot-link:hover {
  color: #fbbf24 !important;
  text-shadow: 0 0 10px rgba(245, 158, 11, 0.3);
}

/* ─── Submit Button ─── */
.shz-login-btn {
  width: 100%;
  position: relative;
  overflow: hidden;
  background: linear-gradient(135deg, #f59e0b, #d97706) !important;
  color: #121824 !important;
  font-weight: 900 !important;
  font-size: 14px !important;
  text-transform: uppercase !important;
  letter-spacing: 1px !important;
  padding: 16px 24px !important;
  border-radius: 10px !important;
  border: none !important;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1) !important;
  box-shadow: 0 4px 20px rgba(245, 158, 11, 0.25) !important;
  font-family: 'Inter', sans-serif !important;
  margin-top: 5px;
}
.shz-login-btn:hover {
  transform: translateY(-2px) !important;
  box-shadow: 0 8px 30px rgba(245, 158, 11, 0.4) !important;
  background: linear-gradient(135deg, #fbbf24, #f59e0b) !important;
}
.shz-login-btn:active {
  transform: translateY(0) !important;
}
.shz-login-btn-icon {
  transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
.shz-login-btn:hover .shz-login-btn-icon {
  transform: translateX(4px);
}

/* Button shimmer sweep */
.shz-btn-shimmer {
  position: absolute;
  top: 0; left: -100%;
  width: 60%; height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
  transform: skewX(-20deg);
  animation: shzBtnShimmer 3.5s ease-in-out infinite;
  pointer-events: none;
}
@keyframes shzBtnShimmer {
  0%, 100% { left: -100%; }
  50% { left: 150%; }
}

/* ─── Footer ─── */
.shz-login-footer {
  margin-top: 28px;
  text-align: center;
  position: relative;
  z-index: 2;
}
.shz-login-divider {
  position: relative;
  margin-bottom: 18px;
}
.shz-login-divider::before {
  content: '';
  position: absolute;
  top: 50%; left: 0; right: 0;
  height: 1px;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.06), transparent);
}
.shz-login-divider span {
  position: relative;
  padding: 0 16px;
  background: rgba(14, 20, 32, 0.97);
  color: #475569;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1.5px;
}

.shz-login-footer p {
  color: #64748b !important;
  font-size: 13px !important;
  margin: 0 !important;
  font-weight: 500;
}
.shz-register-link {
  color: #f59e0b !important;
  text-decoration: none !important;
  font-weight: 800 !important;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.shz-register-link:hover {
  color: #fbbf24 !important;
  text-shadow: 0 0 12px rgba(245, 158, 11, 0.3);
  gap: 6px;
}

/* ─── Override Bootstrap modal defaults ─── */
#loginform .modal-content {
  border: none !important;
  box-shadow: none !important;
  background: transparent !important;
}
#loginform .modal-header,
#loginform .modal-body,
#loginform .modal-footer {
  display: none !important;
}

/* ─── Responsive ─── */
@media (max-width: 480px) {
  .shz-login-card {
    padding: 35px 24px 28px !important;
    border-radius: 16px !important;
    margin: 0 10px;
  }
  #loginform .modal-dialog {
    margin: 40px auto;
  }
  .shz-login-header h3 {
    font-size: 19px !important;
  }
}
</style>

<!-- Login Modal JS -->
<script>
function shzTogglePassword() {
  var pwInput = document.getElementById('shz-login-password');
  var eyeIcon = document.getElementById('shz-pw-eye');
  if (pwInput.type === 'password') {
    pwInput.type = 'text';
    eyeIcon.className = 'fa fa-eye-slash';
  } else {
    pwInput.type = 'password';
    eyeIcon.className = 'fa fa-eye';
  }
}
</script>