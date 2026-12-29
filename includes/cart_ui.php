<?php
$is_corporate_user = false;
if (isset($_SESSION['ulogin']) && !empty($_SESSION['ulogin'])) {
    $email_chk = $_SESSION['ulogin'];
    $stmt_ut = $koneksidb->prepare("SELECT user_type FROM users WHERE email = ?");
    $stmt_ut->bind_param("s", $email_chk);
    $stmt_ut->execute();
    $res_ut = $stmt_ut->get_result()->fetch_assoc();
    if ($res_ut && $res_ut['user_type'] === 'corporate') {
        $is_corporate_user = true;
    }
    $stmt_ut->close();
}
?>
<div class="cart-panel" id="cartPanel">
  
  <!-- Cart Header -->
  <div class="cart-header" onclick="toggleCartMobile()">
    <h5><i class="fa fa-shopping-cart"></i> Pesanan Anda <span class="cart-badge" id="cartBadge">0</span></h5>
  </div>

  <!-- Cart Items (JS Populated) -->
  <div class="cart-items" id="cartItems">
    <div class="cart-empty" id="cartEmpty">
      <i class="fa fa-inbox"></i>
      <p>Keranjang masih kosong</p>
      <span>Klik "Tambah ke Pesanan" pada armada</span>
    </div>
  </div>

  <!-- Cart Settings (Date + Duration) -->
  <div class="cart-settings" id="cartSettings" style="display:none;">
    <div class="cart-settings-title"><i class="fa fa-calendar"></i> Pengaturan Sewa</div>
    <div class="cart-field">
      <label>Tanggal Mulai Sewa</label>
      <input type="date" id="cart_fromdate" min="<?php echo $now_h1; ?>" onchange="onCartSettingsChange()">
    </div>
    <div class="cart-field">
      <label>Durasi Sewa</label>
      <select id="cart_duration" onchange="onCartSettingsChange()">
        <option value="1">1 Bulan (30 Hari)</option>
        <?php if ($is_corporate_user) { ?>
        <option value="2">2 Bulan (60 Hari)</option>
        <option value="3">3 Bulan (90 Hari)</option>
        <?php } ?>
      </select>
    </div>
  </div>

  <!-- Cart Validation Error Alert -->
  <div id="cartValidationError" style="display:none; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 6px; padding: 12px; margin: 15px; color: #f87171; font-size: 12px; line-height: 1.4; font-weight: 600;">
    <i class="fa fa-exclamation-circle" style="margin-right: 4px;"></i> <span id="cartValidationMsg">Error message</span>
  </div>

  <!-- Cart Summary -->
  <div class="cart-summary" id="cartSummary" style="display:none;">
    <div class="summary-row">
      <span>Biaya Sewa Unit</span>
      <strong id="sumUnit">Rp. 0</strong>
    </div>
    <div class="summary-row">
      <span>Biaya Driver</span>
      <strong id="sumDriver">Rp. 0</strong>
    </div>
    <div class="summary-row">
      <span>Biaya Mob/Demob</span>
      <strong id="sumMobDemob">Rp. 0</strong>
    </div>
    <div class="summary-row total">
      <span>Total Estimasi</span>
      <strong id="sumTotal">Rp. 0</strong>
    </div>
  </div>

  <!-- Submit / Login -->
  <?php if (isset($_SESSION['ulogin']) && $_SESSION['ulogin']) { ?>
  <button type="button" class="cart-submit-btn" id="cartSubmitBtn" style="display:none;" onclick="submitCartOrder()">
    <i class="fa fa-check-circle"></i> &nbsp;Ajukan Sewa Sekarang
  </button>
  <?php } else { ?>
  <div class="cart-login-hint" id="cartLoginHint" style="display:none;">
    <i class="fa fa-lock" style="margin-right:4px;"></i> <a href="#loginform" data-toggle="modal" data-dismiss="modal">Login</a> untuk mengajukan sewa
  </div>
  <?php } ?>

</div>
