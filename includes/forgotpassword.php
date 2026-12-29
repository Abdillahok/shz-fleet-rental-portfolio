<!-- Modal Lupa Password Premium (Verifikasi OTP via Email) -->
<div class="modal fade" id="forgotpassword" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document" style="max-width: 440px;">
    <div class="modal-content shz-recovery-card">

      <!-- Animated gradient border overlay -->
      <div class="shz-recovery-border-glow"></div>

      <!-- Close button -->
      <button type="button" class="close shz-recovery-close" data-dismiss="modal" aria-label="Close">
        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M14 4L4 14M4 4l10 10" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
      </button>

      <!-- Header -->
      <div class="shz-recovery-header">
        <div class="shz-recovery-icon-ring" id="shz-recovery-icon-ring">
          <div class="shz-recovery-icon-inner" id="shz-recovery-icon-inner">
            <i class="fa fa-envelope-o" id="shz-recovery-icon"></i>
          </div>
        </div>
        <h3 id="shz-recovery-title">Pemulihan Sandi</h3>
        <p id="shz-recovery-subtitle">Kami akan membantu Anda mengakses akun kembali</p>

        <!-- Step Progress -->
        <div class="shz-step-progress">
          <div class="shz-step-item active" id="shz-step-dot-1">
            <div class="shz-step-dot">1</div>
            <span>Email</span>
          </div>
          <div class="shz-step-line"><div class="shz-step-line-fill" id="shz-step-fill-1"></div></div>
          <div class="shz-step-item" id="shz-step-dot-2">
            <div class="shz-step-dot">2</div>
            <span>OTP</span>
          </div>
          <div class="shz-step-line"><div class="shz-step-line-fill" id="shz-step-fill-2"></div></div>
          <div class="shz-step-item" id="shz-step-dot-3">
            <div class="shz-step-dot">3</div>
            <span>Sandi Baru</span>
          </div>
        </div>
      </div>

      <!-- Body -->
      <div class="shz-recovery-body">
        
        <!-- STEP 1: REQUEST OTP (EMAIL INPUT) -->
        <div id="recovery-step-1" class="shz-recovery-step active-step">
          <p class="shz-recovery-desc">Masukkan email terdaftar Anda. Kami akan mengirimkan <strong style="color: #f59e0b;">6 digit</strong> kode verifikasi OTP ke email tersebut.</p>
          
          <form id="recovery_form_step1">
            <div class="shz-input-group">
              <div class="shz-input-icon"><i class="fa fa-envelope"></i></div>
              <input type="email" id="recovery_email" class="shz-input" placeholder=" " required autocomplete="email">
              <label class="shz-input-label" for="recovery_email">Alamat Email Terdaftar</label>
              <div class="shz-input-focus-line"></div>
            </div>
            
            <button type="button" id="recovery_btn_send" class="shz-recovery-btn">
              <span>KIRIM OTP VERIFIKASI</span>
              <i class="fa fa-paper-plane"></i>
              <div class="shz-btn-shimmer"></div>
            </button>
          </form>
        </div>

        <!-- STEP 2: VERIFY OTP (6-DIGIT CODE INPUT) -->
        <div id="recovery-step-2" class="shz-recovery-step">
          <p class="shz-recovery-desc">Kode OTP telah dikirim ke email Anda. Masukkan <strong style="color: #f59e0b;">6 digit</strong> kode verifikasi di bawah ini:</p>
          
          <form id="recovery_form_step2">
            <div class="shz-otp-container">
              <label class="shz-otp-label">KODE OTP VERIFIKASI</label>
              <input type="text" id="recovery_otp" class="shz-otp-input" maxlength="6" placeholder="● ● ● ● ● ●" required autocomplete="one-time-code">
              <div class="shz-otp-hint">
                <i class="fa fa-info-circle"></i> Cek folder inbox & spam email Anda
              </div>
            </div>
            
            <button type="button" id="recovery_btn_verify" class="shz-recovery-btn">
              <span>VERIFIKASI KODE</span>
              <i class="fa fa-check-circle"></i>
              <div class="shz-btn-shimmer"></div>
            </button>
            
            <div class="shz-recovery-actions">
              <a href="#" id="recovery_back_step1" class="shz-action-link"><i class="fa fa-arrow-left"></i> Ganti Email</a>
              <a href="#" id="recovery_resend_otp" class="shz-action-link gold"><i class="fa fa-refresh"></i> Kirim Ulang</a>
            </div>
          </form>
        </div>

        <!-- STEP 3: RESET PASSWORD (NEW PASSWORD INPUT) -->
        <div id="recovery-step-3" class="shz-recovery-step">
          <p class="shz-recovery-desc"><i class="fa fa-check-circle" style="color: #10b981; margin-right: 5px;"></i> Verifikasi berhasil! Silakan tentukan kata sandi baru untuk akun Anda.</p>
          
          <form id="recovery_form_step3">
            <div class="shz-input-group">
              <div class="shz-input-icon"><i class="fa fa-lock"></i></div>
              <input type="password" id="recovery_newpassword" class="shz-input" placeholder=" " required>
              <label class="shz-input-label" for="recovery_newpassword">Kata Sandi Baru</label>
              <div class="shz-input-focus-line"></div>
            </div>
            
            <div class="shz-input-group">
              <div class="shz-input-icon"><i class="fa fa-shield"></i></div>
              <input type="password" id="recovery_confirmpassword" class="shz-input" placeholder=" " required>
              <label class="shz-input-label" for="recovery_confirmpassword">Konfirmasi Sandi Baru</label>
              <div class="shz-input-focus-line"></div>
            </div>
            
            <button type="button" id="recovery_btn_reset" class="shz-recovery-btn green">
              <span>PERBARUI KATA SANDI</span>
              <i class="fa fa-lock"></i>
              <div class="shz-btn-shimmer"></div>
            </button>
          </form>
        </div>

      </div>

      <!-- Footer -->
      <div class="shz-recovery-footer">
        <div class="shz-recovery-divider"></div>
        <div class="shz-recovery-footer-info">
          <i class="fa fa-shield" style="color: rgba(245, 158, 11, 0.4); font-size: 12px;"></i>
          <span>Password dienkripsi & dilindungi secara penuh</span>
        </div>
        <p><a href="#loginform" data-toggle="modal" data-dismiss="modal" class="shz-back-login-link"><i class="fa fa-angle-double-left"></i> Kembali ke Login</a></p>
      </div>

    </div>
  </div>
</div>

<!-- Recovery Modal Premium Dark Styles -->
<style>
/* ═══════════════════════════════════════════════════════════════════════════
   SHZ RECOVERY MODAL — PREMIUM DARK GLASSMORPHISM (matching login modal)
   ═══════════════════════════════════════════════════════════════════════════ */

#forgotpassword .modal-dialog {
  margin: 60px auto;
}

/* ─── Card ─── */
.shz-recovery-card {
  background: linear-gradient(165deg, rgba(17, 24, 39, 0.97) 0%, rgba(12, 16, 26, 0.99) 100%) !important;
  backdrop-filter: blur(24px) !important;
  -webkit-backdrop-filter: blur(24px) !important;
  border: 1px solid rgba(245, 158, 11, 0.12) !important;
  border-radius: 20px !important;
  padding: 40px 38px 30px !important;
  box-shadow:
    0 25px 60px rgba(0, 0, 0, 0.7),
    0 0 80px rgba(245, 158, 11, 0.04),
    inset 0 1px 0 rgba(255, 255, 255, 0.04) !important;
  position: relative;
  overflow: hidden;
  animation: shzRecoveryEnter 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes shzRecoveryEnter {
  0% { opacity: 0; transform: translateY(30px) scale(0.96) rotateX(4deg); }
  100% { opacity: 1; transform: translateY(0) scale(1) rotateX(0deg); }
}

/* Background mesh */
.shz-recovery-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  background-image: radial-gradient(rgba(245, 158, 11, 0.04) 1px, transparent 1px);
  background-size: 22px 22px;
  pointer-events: none;
  opacity: 0.5;
}
/* Ambient glow */
.shz-recovery-card::after {
  content: '';
  position: absolute;
  top: -60%; right: -30%;
  width: 160%; height: 160%;
  background: radial-gradient(circle at 70% 30%, rgba(245, 158, 11, 0.06) 0%, transparent 50%);
  pointer-events: none;
  animation: shzAmbientFloat 8s ease-in-out infinite;
}

/* Border glow */
.shz-recovery-border-glow {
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

/* Override Bootstrap defaults */
#forgotpassword .modal-content {
  border: none !important;
  box-shadow: none !important;
  background: transparent !important;
}

/* ─── Close Button ─── */
.shz-recovery-close {
  position: absolute !important;
  top: 16px; right: 16px;
  width: 34px; height: 34px;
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
.shz-recovery-close:hover {
  background: rgba(239, 68, 68, 0.15) !important;
  border-color: rgba(239, 68, 68, 0.3) !important;
  color: #f87171 !important;
  transform: rotate(90deg);
}

/* ─── Header ─── */
.shz-recovery-header {
  text-align: center;
  margin-bottom: 28px;
  position: relative;
  z-index: 2;
}

.shz-recovery-icon-ring {
  width: 68px; height: 68px;
  border-radius: 50%;
  margin: 0 auto 18px;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}
.shz-recovery-icon-ring::before {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: 50%;
  border: 2px solid transparent;
  border-top-color: #f59e0b;
  border-right-color: rgba(245, 158, 11, 0.3);
  animation: shzIconSpin 3s linear infinite;
}
.shz-recovery-icon-inner {
  width: 52px; height: 52px;
  border-radius: 50%;
  background: linear-gradient(135deg, rgba(245, 158, 11, 0.15), rgba(245, 158, 11, 0.05));
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 0 25px rgba(245, 158, 11, 0.1);
  animation: shzIconPulse 2s ease-in-out infinite;
  transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}
.shz-recovery-icon-inner i {
  font-size: 20px;
  color: #f59e0b;
  transition: all 0.3s ease;
}
.shz-recovery-icon-inner.green-icon {
  background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(16, 185, 129, 0.05)) !important;
  box-shadow: 0 0 25px rgba(16, 185, 129, 0.1) !important;
}
.shz-recovery-icon-inner.green-icon i {
  color: #10b981 !important;
}
.shz-recovery-icon-ring.green-ring::before {
  border-top-color: #10b981 !important;
  border-right-color: rgba(16, 185, 129, 0.3) !important;
}

.shz-recovery-header h3 {
  font-weight: 900 !important;
  color: #ffffff !important;
  font-size: 20px !important;
  margin: 0 0 5px !important;
  letter-spacing: -0.3px;
  text-transform: uppercase;
}
.shz-recovery-header p {
  color: #64748b !important;
  font-size: 12px !important;
  margin: 0 0 22px !important;
  font-weight: 500;
}

/* ─── Step Progress Bar ─── */
.shz-step-progress {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0;
}
.shz-step-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 5px;
  transition: all 0.4s ease;
}
.shz-step-dot {
  width: 28px; height: 28px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.04);
  border: 1.5px solid rgba(255, 255, 255, 0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  font-weight: 800;
  color: #475569;
  transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}
.shz-step-item.active .shz-step-dot {
  background: rgba(245, 158, 11, 0.15);
  border-color: #f59e0b;
  color: #f59e0b;
  box-shadow: 0 0 15px rgba(245, 158, 11, 0.2);
}
.shz-step-item.done .shz-step-dot {
  background: #f59e0b;
  border-color: #f59e0b;
  color: #121824;
}
.shz-step-item span {
  font-size: 9px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: #475569;
  transition: all 0.3s ease;
}
.shz-step-item.active span,
.shz-step-item.done span {
  color: #f59e0b;
}

.shz-step-line {
  width: 40px; height: 2px;
  background: rgba(255, 255, 255, 0.06);
  border-radius: 2px;
  margin: 0 6px;
  margin-bottom: 18px;
  position: relative;
  overflow: hidden;
}
.shz-step-line-fill {
  position: absolute;
  top: 0; left: 0;
  height: 100%; width: 0;
  background: linear-gradient(90deg, #f59e0b, #fbbf24);
  border-radius: 2px;
  transition: width 0.6s cubic-bezier(0.16, 1, 0.3, 1);
}

/* ─── Body ─── */
.shz-recovery-body {
  position: relative;
  z-index: 2;
  min-height: 180px;
}
.shz-recovery-step {
  display: none;
}
.shz-recovery-step.active-step {
  display: block;
  animation: shzStepFadeIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes shzStepFadeIn {
  0% { opacity: 0; transform: translateX(15px); }
  100% { opacity: 1; transform: translateX(0); }
}

.shz-recovery-desc {
  font-size: 13px !important;
  color: #94a3b8 !important;
  margin-bottom: 22px !important;
  line-height: 1.6 !important;
  font-weight: 500;
}

/* ─── OTP Input Special ─── */
.shz-otp-container {
  margin-bottom: 20px;
}
.shz-otp-label {
  display: block;
  font-size: 10px !important;
  font-weight: 800 !important;
  color: #64748b !important;
  text-transform: uppercase;
  letter-spacing: 1px;
  margin-bottom: 10px !important;
  text-align: center;
}
.shz-otp-input {
  width: 100%;
  background: rgba(15, 23, 42, 0.6) !important;
  border: 1.5px solid rgba(245, 158, 11, 0.2) !important;
  border-radius: 12px !important;
  padding: 18px 20px !important;
  color: #f59e0b !important;
  font-weight: 900 !important;
  font-size: 26px !important;
  text-align: center !important;
  letter-spacing: 10px !important;
  font-family: 'Inter', monospace !important;
  transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1) !important;
  outline: none !important;
  box-shadow: none !important;
  height: auto !important;
}
.shz-otp-input:focus {
  border-color: rgba(245, 158, 11, 0.5) !important;
  background: rgba(15, 23, 42, 0.85) !important;
  box-shadow: 0 0 25px rgba(245, 158, 11, 0.1), 0 0 0 3px rgba(245, 158, 11, 0.06) !important;
}
.shz-otp-input::placeholder {
  color: rgba(245, 158, 11, 0.2) !important;
  letter-spacing: 6px !important;
  font-size: 18px !important;
}
.shz-otp-hint {
  text-align: center;
  font-size: 11px;
  color: #475569;
  font-weight: 600;
  margin-top: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
}

/* ─── Recovery Buttons ─── */
.shz-recovery-btn {
  width: 100%;
  position: relative;
  overflow: hidden;
  background: linear-gradient(135deg, #f59e0b, #d97706) !important;
  color: #121824 !important;
  font-weight: 900 !important;
  font-size: 13px !important;
  text-transform: uppercase !important;
  letter-spacing: 1px !important;
  padding: 15px 24px !important;
  border-radius: 10px !important;
  border: none !important;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1) !important;
  box-shadow: 0 4px 20px rgba(245, 158, 11, 0.25) !important;
  font-family: 'Inter', sans-serif !important;
  margin-top: 8px;
}
.shz-recovery-btn:hover {
  transform: translateY(-2px) !important;
  box-shadow: 0 8px 30px rgba(245, 158, 11, 0.4) !important;
}
.shz-recovery-btn:active { transform: translateY(0) !important; }
.shz-recovery-btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
  transform: none !important;
}

.shz-recovery-btn.green {
  background: linear-gradient(135deg, #10b981, #059669) !important;
  color: white !important;
  box-shadow: 0 4px 20px rgba(16, 185, 129, 0.25) !important;
}
.shz-recovery-btn.green:hover {
  box-shadow: 0 8px 30px rgba(16, 185, 129, 0.4) !important;
}

.shz-recovery-btn i {
  font-size: 12px;
}

/* ─── Action Links ─── */
.shz-recovery-actions {
  display: flex;
  justify-content: space-between;
  margin-top: 14px;
}
.shz-action-link {
  font-size: 12px !important;
  color: #64748b !important;
  text-decoration: none !important;
  font-weight: 700 !important;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.shz-action-link:hover {
  color: #94a3b8 !important;
}
.shz-action-link.gold {
  color: #f59e0b !important;
}
.shz-action-link.gold:hover {
  color: #fbbf24 !important;
  text-shadow: 0 0 10px rgba(245, 158, 11, 0.2);
}

/* ─── Footer ─── */
.shz-recovery-footer {
  margin-top: 25px;
  text-align: center;
  position: relative;
  z-index: 2;
}
.shz-recovery-divider {
  height: 1px;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.06), transparent);
  margin-bottom: 18px;
}
.shz-recovery-footer-info {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  margin-bottom: 12px;
}
.shz-recovery-footer-info span {
  font-size: 11px;
  color: #475569;
  font-weight: 600;
}
.shz-recovery-footer p {
  margin: 0 !important;
}
.shz-back-login-link {
  color: #f59e0b !important;
  text-decoration: none !important;
  font-weight: 800 !important;
  font-size: 13px !important;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 5px;
}
.shz-back-login-link:hover {
  color: #fbbf24 !important;
  text-shadow: 0 0 12px rgba(245, 158, 11, 0.3);
  gap: 8px;
}

/* ─── Responsive ─── */
@media (max-width: 480px) {
  .shz-recovery-card {
    padding: 30px 22px 25px !important;
    border-radius: 16px !important;
    margin: 0 10px;
  }
  #forgotpassword .modal-dialog {
    margin: 40px auto;
  }
  .shz-recovery-header h3 {
    font-size: 18px !important;
  }
  .shz-step-line {
    width: 25px;
  }
  .shz-otp-input {
    font-size: 22px !important;
    letter-spacing: 6px !important;
  }
}

/* ─── Input Group (Forgot Password) ─── */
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

/* Button shimmer */
.shz-btn-shimmer {
  position: absolute;
  top: 0; left: -100%;
  width: 60%; height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
  transform: skewX(-20deg);
  animation: shzBtnShimmer 3.5s ease-in-out infinite;
  pointer-events: none;
}

/* Keyframe Animations */
@keyframes shzBorderRotate {
  0% { filter: hue-rotate(0deg); opacity: 0.4; }
  50% { opacity: 0.8; }
  100% { filter: hue-rotate(360deg); opacity: 0.4; }
}
@keyframes shzAmbientFloat {
  0%, 100% { transform: translate(0, 0); }
  50% { transform: translate(15px, 10px); }
}
@keyframes shzIconSpin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
@keyframes shzIconPulse {
  0%, 100% { box-shadow: 0 0 20px rgba(245, 158, 11, 0.08); }
  50% { box-shadow: 0 0 35px rgba(245, 158, 11, 0.2); }
}
@keyframes shzBtnShimmer {
  0%, 100% { left: -100%; }
  50% { left: 150%; }
}
</style>


<!-- Password Recovery Flow Javascript Controller (Plain JS, DOMContentLoaded) -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  const step1 = document.getElementById('recovery-step-1');
  const step2 = document.getElementById('recovery-step-2');
  const step3 = document.getElementById('recovery-step-3');

  const emailInput = document.getElementById('recovery_email');
  const otpInput = document.getElementById('recovery_otp');
  const newPasswordInput = document.getElementById('recovery_newpassword');
  const confirmPasswordInput = document.getElementById('recovery_confirmpassword');

  const btnSend = document.getElementById('recovery_btn_send');
  const btnVerify = document.getElementById('recovery_btn_verify');
  const btnReset = document.getElementById('recovery_btn_reset');

  const linkBackStep1 = document.getElementById('recovery_back_step1');
  const linkResendOtp = document.getElementById('recovery_resend_otp');

  // Helper to transition views with animated step progress
  function showStep(stepNumber) {
    // Toggle step visibility with CSS classes
    [step1, step2, step3].forEach(function(el, i) {
      el.classList.remove('active-step');
      if (i + 1 === stepNumber) {
        // Small delay for re-trigger animation
        setTimeout(function() { el.classList.add('active-step'); }, 30);
      }
    });

    // Update step dots
    var dot1 = document.getElementById('shz-step-dot-1');
    var dot2 = document.getElementById('shz-step-dot-2');
    var dot3 = document.getElementById('shz-step-dot-3');
    var fill1 = document.getElementById('shz-step-fill-1');
    var fill2 = document.getElementById('shz-step-fill-2');

    // Reset
    [dot1, dot2, dot3].forEach(function(d) { d.className = 'shz-step-item'; });
    fill1.style.width = '0';
    fill2.style.width = '0';

    // Update icon
    var iconEl = document.getElementById('shz-recovery-icon');
    var iconInner = document.getElementById('shz-recovery-icon-inner');
    var iconRing = document.getElementById('shz-recovery-icon-ring');
    iconInner.classList.remove('green-icon');
    iconRing.classList.remove('green-ring');

    if (stepNumber === 1) {
      dot1.className = 'shz-step-item active';
      iconEl.className = 'fa fa-envelope-o';
    } else if (stepNumber === 2) {
      dot1.className = 'shz-step-item done';
      dot2.className = 'shz-step-item active';
      fill1.style.width = '100%';
      iconEl.className = 'fa fa-keyboard-o';
    } else if (stepNumber === 3) {
      dot1.className = 'shz-step-item done';
      dot2.className = 'shz-step-item done';
      dot3.className = 'shz-step-item active';
      fill1.style.width = '100%';
      fill2.style.width = '100%';
      iconEl.className = 'fa fa-lock';
      iconInner.classList.add('green-icon');
      iconRing.classList.add('green-ring');
    }
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // STEP 1: SEND OTP CODE
  // ═══════════════════════════════════════════════════════════════════════════
  function handleSendOtp() {
    const emailVal = emailInput.value.trim();
    if (!emailVal) {
      alert('Silakan masukkan alamat email terdaftar Anda terlebih dahulu!');
      return;
    }

    btnSend.disabled = true;
    btnSend.innerHTML = '<span>MENGIRIM OTP...</span> <i class="fa fa-spinner fa-spin"></i>';

    const formData = new FormData();
    formData.append('action', 'send_otp');
    formData.append('email', emailVal);

    fetch('password_recovery_handler', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      btnSend.disabled = false;
      btnSend.innerHTML = '<span>KIRIM OTP VERIFIKASI</span> <i class="fa fa-paper-plane"></i> <div class="shz-btn-shimmer"></div>';

      if (data.status === 'success') {
        alert(data.message);
        showStep(2);
        otpInput.value = '';
        otpInput.focus();
      } else {
        alert(data.message);
      }
    })
    .catch(error => {
      btnSend.disabled = false;
      btnSend.innerHTML = '<span>KIRIM OTP VERIFIKASI</span> <i class="fa fa-paper-plane"></i> <div class="shz-btn-shimmer"></div>';
      alert('Terjadi kesalahan teknis saat mengirim email. Silakan coba lagi.');
    });
  }

  btnSend.addEventListener('click', handleSendOtp);
  linkResendOtp.addEventListener('click', function(e) {
    e.preventDefault();
    handleSendOtp();
  });

  linkBackStep1.addEventListener('click', function(e) {
    e.preventDefault();
    showStep(1);
    emailInput.focus();
  });

  // ═══════════════════════════════════════════════════════════════════════════
  // STEP 2: VERIFY OTP CODE
  // ═══════════════════════════════════════════════════════════════════════════
  btnVerify.addEventListener('click', function() {
    const emailVal = emailInput.value.trim();
    const otpVal = otpInput.value.trim();

    if (!otpVal || otpVal.length !== 6) {
      alert('Silakan masukkan 6 digit kode OTP dengan benar!');
      return;
    }

    btnVerify.disabled = true;
    btnVerify.innerHTML = '<span>MEMVERIFIKASI...</span> <i class="fa fa-spinner fa-spin"></i>';

    const formData = new FormData();
    formData.append('action', 'verify_otp');
    formData.append('email', emailVal);
    formData.append('otp', otpVal);

    fetch('password_recovery_handler', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      btnVerify.disabled = false;
      btnVerify.innerHTML = '<span>VERIFIKASI KODE</span> <i class="fa fa-check-circle"></i> <div class="shz-btn-shimmer"></div>';

      if (data.status === 'success') {
        alert(data.message);
        showStep(3);
        newPasswordInput.value = '';
        confirmPasswordInput.value = '';
        newPasswordInput.focus();
      } else {
        alert(data.message);
      }
    })
    .catch(error => {
      btnVerify.disabled = false;
      btnVerify.innerHTML = '<span>VERIFIKASI KODE</span> <i class="fa fa-check-circle"></i> <div class="shz-btn-shimmer"></div>';
      alert('Terjadi kesalahan sistem saat memproses verifikasi OTP.');
    });
  });

  // ═══════════════════════════════════════════════════════════════════════════
  // STEP 3: RESET PASSWORD
  // ═══════════════════════════════════════════════════════════════════════════
  btnReset.addEventListener('click', function() {
    const emailVal = emailInput.value.trim();
    const newPwdVal = newPasswordInput.value;
    const confPwdVal = confirmPasswordInput.value;

    if (!newPwdVal || newPwdVal.length < 6) {
      alert('Kata sandi baru minimal harus terdiri dari 6 karakter!');
      return;
    }

    if (newPwdVal !== confPwdVal) {
      alert('Konfirmasi kata sandi tidak cocok. Silakan periksa kembali!');
      return;
    }

    btnReset.disabled = true;
    btnReset.innerHTML = '<span>MEMPERBARUI SANDI...</span> <i class="fa fa-spinner fa-spin"></i>';

    const formData = new FormData();
    formData.append('action', 'reset_password');
    formData.append('email', emailVal);
    formData.append('password', newPwdVal);

    fetch('password_recovery_handler', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      btnReset.disabled = false;
      btnReset.innerHTML = '<span>PERBARUI KATA SANDI</span> <i class="fa fa-lock"></i> <div class="shz-btn-shimmer"></div>';

      if (data.status === 'success') {
        alert(data.message);
        
        // Success: Close modal and trigger redirect or show loginform
        $('#forgotpassword').modal('hide');
        setTimeout(() => {
          $('#loginform').modal('show');
          // Reset UI to step 1
          showStep(1);
          emailInput.value = '';
        }, 500);
      } else {
        alert(data.message);
      }
    })
    .catch(error => {
      btnReset.disabled = false;
      btnReset.innerHTML = '<span>PERBARUI KATA SANDI</span> <i class="fa fa-lock"></i> <div class="shz-btn-shimmer"></div>';
      alert('Terjadi kesalahan teknis saat memperbarui kata sandi Anda.');
    });
  });

  // Automatically reset to step 1 whenever the modal is hidden
  $('#forgotpassword').on('hidden.bs.modal', function () {
    showStep(1);
    emailInput.value = '';
    otpInput.value = '';
    newPasswordInput.value = '';
    confirmPasswordInput.value = '';
  });
});
</script>