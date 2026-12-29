<script>
/* ═══════════════════════════════════════════════════ */
/* CART ENGINE - CV. Setia Hati Zikir Fleet Booking    */
/* ═══════════════════════════════════════════════════ */

var cart = [];
var driverFeePerDay = <?php echo isset($driver_fee) ? $driver_fee : 0; ?>;
var mobDemobFee = 1000000;

// ─── Restore cart from sessionStorage on page load ───
document.addEventListener('DOMContentLoaded', function() {
  try {
    var saved = sessionStorage.getItem('shz_cart');
    if (saved) cart = JSON.parse(saved);
    var savedDate = sessionStorage.getItem('shz_cart_fromdate');
    var savedDur = sessionStorage.getItem('shz_cart_duration');
    if (savedDate && document.getElementById('cart_fromdate')) document.getElementById('cart_fromdate').value = savedDate;
    if (savedDur && document.getElementById('cart_duration')) document.getElementById('cart_duration').value = savedDur;
  } catch(e) {}
  renderCart();
});

function saveCart() {
  sessionStorage.setItem('shz_cart', JSON.stringify(cart));
  if (document.getElementById('cart_fromdate')) {
    sessionStorage.setItem('shz_cart_fromdate', document.getElementById('cart_fromdate').value);
  }
  if (document.getElementById('cart_duration')) {
    sessionStorage.setItem('shz_cart_duration', document.getElementById('cart_duration').value);
  }
}

// ─── Add to Cart ───
function addToCart(groupName, namaMerek, namaMobil, pricePerDay, maxUnits, image, repId, tahun) {
  var idx = cart.findIndex(function(item) { return item.group_name === groupName; });
  if (idx >= 0) {
    // Always update max_units to the latest value (fixes stale session data)
    if (maxUnits > cart[idx].max_units) {
      cart[idx].max_units = maxUnits;
    }
    if (cart[idx].quantity < cart[idx].max_units) {
      cart[idx].quantity++;
    } else {
      alert('Stok unit ' + groupName + ' sudah maksimal (' + cart[idx].max_units + ' unit)');
      return;
    }
  } else {
    cart.push({
      group_name: groupName,
      nama_merek: namaMerek,
      nama_mobil: namaMobil,
      tahun: tahun,
      quantity: 1,
      max_units: maxUnits,
      price_per_day: pricePerDay, // This is actually the monthly price now
      image: image,
      driver: 1,
      pickup: 'Ambil Sendiri',
      representative_id: repId
    });
  }
  saveCart();
  renderCart();
  // Expand cart on mobile
  var panel = document.getElementById('cartPanel');
  if (panel) panel.classList.add('expanded');
}

// ─── Remove from Cart ───
function removeFromCart(index) {
  cart.splice(index, 1);
  saveCart();
  renderCart();
}

// ─── Update Quantity ───
function updateQty(index, delta) {
  var item = cart[index];
  var newQty = item.quantity + delta;
  if (newQty < 1 || newQty > item.max_units) return;
  item.quantity = newQty;
  saveCart();
  renderCart();
}

// ─── Update Item Option ───
function updateItemOption(index, field, value) {
  cart[index][field] = (field === 'driver') ? parseInt(value) : value;
  saveCart();
  calculateAndDisplayTotal();
}

// ─── Settings Changed ───
function onCartSettingsChange() {
  saveCart();
  calculateAndDisplayTotal();
}

// ─── Toggle cart on mobile ───
function toggleCartMobile() {
  if (window.innerWidth <= 991) {
    var panel = document.getElementById('cartPanel');
    if (panel) panel.classList.toggle('expanded');
  }
}

// ─── Render Cart UI ───
function renderCart() {
  var container = document.getElementById('cartItems');
  var badge = document.getElementById('cartBadge');
  var settings = document.getElementById('cartSettings');
  var summary = document.getElementById('cartSummary');
  var submitBtn = document.getElementById('cartSubmitBtn');
  var loginHint = document.getElementById('cartLoginHint');
  var emptyEl = document.getElementById('cartEmpty');
  
  if (!container) return; // If UI is not included, skip rendering

  var totalItems = 0;
  cart.forEach(function(item) { totalItems += item.quantity; });
  if (badge) badge.textContent = totalItems;

  if (cart.length === 0) {
    container.innerHTML = '<div class="cart-empty" id="cartEmpty"><i class="fa fa-inbox"></i><p>Keranjang masih kosong</p><span>Klik "Tambah ke Pesanan" pada armada</span></div>';
    if (settings) settings.style.display = 'none';
    if (summary) summary.style.display = 'none';
    if (submitBtn) submitBtn.style.display = 'none';
    if (loginHint) loginHint.style.display = 'none';
    updateAddButtons();
    return;
  }

  if (settings) settings.style.display = 'block';
  if (summary) summary.style.display = 'block';
  if (submitBtn) submitBtn.style.display = 'block';
  if (loginHint) loginHint.style.display = 'block';

  var html = '';
  cart.forEach(function(item, i) {
    html += '<div class="cart-item">';
    html += '<div class="cart-item-top">';
    html += '<div class="cart-item-thumb"><img src="admin/img/vehicleimages/' + escHtml(item.image) + '" alt=""></div>';
    html += '<div class="cart-item-info">';
    html += '<div class="cart-item-name">' + escHtml(item.group_name) + '</div>';
    html += '<div class="cart-item-price">' + formatRp(item.price_per_day) + ' /bulan</div>';
    html += '</div>';
    html += '<button class="cart-item-remove" onclick="removeFromCart(' + i + ')" title="Hapus"><i class="fa fa-trash-o"></i></button>';
    html += '</div>';

    html += '<div class="qty-row">';
    html += '<label>Jumlah Unit</label>';
    html += '<div class="qty-control">';
    html += '<button class="qty-btn" onclick="updateQty(' + i + ',-1)"' + (item.quantity <= 1 ? ' disabled' : '') + '>−</button>';
    html += '<div class="qty-value">' + item.quantity + '</div>';
    html += '<button class="qty-btn" onclick="updateQty(' + i + ',1)"' + (item.quantity >= item.max_units ? ' disabled' : '') + '>+</button>';
    html += '</div>';
    html += '</div>';

    html += '<div class="cart-item-options">';
    html += '<div class="cart-option-row">';
    html += '<label>Driver</label>';
    html += '<select class="cart-option-select" onchange="updateItemOption(' + i + ',\'driver\',this.value)">';
    html += '<option value="1"' + (item.driver == 1 ? ' selected' : '') + '>Ya (Dengan Driver)</option>';
    html += '<option value="0"' + (item.driver == 0 ? ' selected' : '') + '>Tidak (Lepas Kunci)</option>';
    html += '</select>';
    html += '</div>';
    html += '<div class="cart-option-row">';
    html += '<label>Kirim</label>';
    html += '<select class="cart-option-select" onchange="updateItemOption(' + i + ',\'pickup\',this.value)">';
    html += '<option value="Ambil Sendiri"' + (item.pickup === 'Ambil Sendiri' ? ' selected' : '') + '>Ambil Sendiri</option>';
    html += '<option value="Diantar Sesuai Alamat"' + (item.pickup === 'Diantar Sesuai Alamat' ? ' selected' : '') + '>Diantar (+Rp 1jt)</option>';
    html += '</select>';
    html += '</div>';
    html += '</div>';
    html += '</div>';
  });

  container.innerHTML = html;
  updateAddButtons();
  calculateAndDisplayTotal();
  validateCartAvailability();
}

// ─── Update Add Buttons State ───
function updateAddButtons() {
  var allBtns = document.querySelectorAll('.btn-add-cart');
  allBtns.forEach(function(btn) {
    btn.classList.remove('added', 'added-partial');
    btn.innerHTML = '<i class="fa fa-shopping-cart"></i> Tambah ke Pesanan';
    
    var btnId = btn.id || '';
    var foundInCart = null;
    var maxUnits = 0;
    
    // ── Fleet card (grouped view with year dropdown): btn_fleet_X ──
    var fleetMatch = btnId.match(/^btn_(fleet_\d+)$/);
    if (fleetMatch) {
      var cardId = fleetMatch[1];
      var selectEl = document.getElementById('year_select_' + cardId);
      if (selectEl) {
        var selectedOpt = selectEl.options[selectEl.selectedIndex];
        if (selectedOpt) {
          var tahun = selectedOpt.getAttribute('data-tahun');
          maxUnits = parseInt(selectedOpt.getAttribute('data-avail')) || 0;
          var onclickStr = btn.getAttribute('onclick') || '';
          var argsMatch = onclickStr.match(/addVariantToCart\([^,]+,\s*'([^']+)'/);
          if (argsMatch) {
            var uniqueGroupName = argsMatch[1] + ' (' + tahun + ')';
            foundInCart = cart.find(function(item) { return item.group_name === uniqueGroupName; });
          }
        }
      }
      applyButtonState(btn, foundInCart, maxUnits);
      return;
    }
    
    // ── Variant card (per-year view with direct addToCart): btn_var_X ──
    var varMatch = btnId.match(/^btn_(var_\d+)$/);
    if (varMatch) {
      var onclickStr = btn.getAttribute('onclick') || '';
      var nameMatch = onclickStr.match(/addToCart\(\s*'([^']+)'/);
      if (nameMatch) {
        foundInCart = cart.find(function(item) { return item.group_name === nameMatch[1]; });
        // Extract maxUnits (5th argument in addToCart call)
        var parts = onclickStr.split(',');
        if (parts.length >= 5) {
          var parsed = parseInt(parts[4].trim());
          if (!isNaN(parsed) && parsed > 0) maxUnits = parsed;
        }
      }
      applyButtonState(btn, foundInCart, maxUnits);
      return;
    }
  });
}

function applyButtonState(btn, foundInCart, maxUnits) {
  if (!foundInCart) return;
  if (foundInCart.quantity >= maxUnits && maxUnits > 0) {
    btn.classList.add('added');
    btn.innerHTML = '<i class="fa fa-check-circle"></i> Penuh (' + foundInCart.quantity + '/' + maxUnits + ' unit)';
  } else {
    btn.classList.add('added-partial');
    btn.innerHTML = '<i class="fa fa-plus-circle"></i> ' + foundInCart.quantity + '/' + maxUnits + ' Unit Dipilih';
  }
}

// ─── Calculate & Display Total ───
function calculateAndDisplayTotal() {
  var durEl = document.getElementById('cart_duration');
  if (!durEl) return;
  var duration = parseInt(durEl.value) || 1;
  var days = duration * 30;
  var totalUnit = 0, totalDriver = 0, totalMob = 0;

  cart.forEach(function(item) {
    totalUnit += item.price_per_day * duration * item.quantity;
    if (item.driver == 1) totalDriver += driverFeePerDay * days * item.quantity;
    if (item.pickup === 'Diantar Sesuai Alamat') totalMob += mobDemobFee * item.quantity;
  });

  document.getElementById('sumUnit').textContent = formatRp(totalUnit);
  document.getElementById('sumDriver').textContent = formatRp(totalDriver);
  document.getElementById('sumMobDemob').textContent = formatRp(totalMob);
  document.getElementById('sumTotal').textContent = formatRp(totalUnit + totalDriver + totalMob);
}

// ─── Validate Cart Availability via AJAX ───
function validateCartAvailability() {
  var fromdateEl = document.getElementById('cart_fromdate');
  if (!fromdateEl) return;
  var fromdate = fromdateEl.value;
  var duration = document.getElementById('cart_duration').value;
  var errorDiv = document.getElementById('cartValidationError');
  var errorMsg = document.getElementById('cartValidationMsg');
  var submitBtn = document.getElementById('cartSubmitBtn');
  
  if (!errorDiv) return;
  
  errorDiv.style.display = 'none';
  if (submitBtn) {
    submitBtn.disabled = false;
    submitBtn.innerHTML = '<i class="fa fa-check-circle"></i> &nbsp;Ajukan Sewa Sekarang';
  }
  
  if (cart.length === 0 || !fromdate) {
    return;
  }
  
  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> &nbsp;Memeriksa Ketersediaan...';
  }
  
  $.ajax({
    url: 'check_booking_availability',
    type: 'POST',
    data: {
      action: 'check_cart',
      cart_data: JSON.stringify(cart),
      fromdate: fromdate,
      duration: duration
    },
    success: function(res) {
      if (res.available) {
        errorDiv.style.display = 'none';
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i class="fa fa-check-circle"></i> &nbsp;Ajukan Sewa Sekarang';
        }
      } else {
        errorDiv.style.display = 'block';
        errorMsg.innerHTML = res.message.replace(/\n/g, '<br>');
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.innerHTML = '<i class="fa fa-times-circle"></i> &nbsp;Unit Tidak Tersedia';
        }
      }
    },
    error: function() {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fa fa-check-circle"></i> &nbsp;Ajukan Sewa Sekarang';
      }
    }
  });
}

// ─── Submit Cart ───
function submitCartOrder() {
  if (cart.length === 0) { alert('Keranjang masih kosong!'); return; }
  var fromdate = document.getElementById('cart_fromdate').value;
  var duration = document.getElementById('cart_duration').value;
  if (!fromdate) { alert('Silakan pilih tanggal mulai sewa!'); return; }

  // Confirm
  var totalItems = 0;
  cart.forEach(function(item) { totalItems += item.quantity; });
  var durText = duration == 1 ? '1 Bulan' : duration == 2 ? '2 Bulan' : '3 Bulan';
  
  // Format date
  var d = new Date(fromdate);
  var months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var formattedDate = ('0' + d.getDate()).slice(-2) + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();

  var confirmMsg = 
    "<div style='text-align: left; background: rgba(0,0,0,0.2); padding: 15px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.05); margin-bottom: 15px;'>" +
      "<div style='display: flex; justify-content: space-between; border-bottom: 1px dashed rgba(255,255,255,0.1); padding-bottom: 8px; margin-bottom: 8px;'>" +
        "<span style='color: #94a3b8; font-size: 13px;'><i class='fa fa-car' style='color: var(--industrial-gold); width: 16px;'></i> Total Kendaraan</span>" +
        "<strong style='color: white; font-size: 14px;'>" + totalItems + " Unit</strong>" +
      "</div>" +
      "<div style='display: flex; justify-content: space-between; border-bottom: 1px dashed rgba(255,255,255,0.1); padding-bottom: 8px; margin-bottom: 8px;'>" +
        "<span style='color: #94a3b8; font-size: 13px;'><i class='fa fa-calendar' style='color: var(--industrial-gold); width: 16px;'></i> Tanggal Mulai</span>" +
        "<strong style='color: white; font-size: 14px;'>" + formattedDate + "</strong>" +
      "</div>" +
      "<div style='display: flex; justify-content: space-between;'>" +
        "<span style='color: #94a3b8; font-size: 13px;'><i class='fa fa-clock-o' style='color: var(--industrial-gold); width: 16px;'></i> Durasi Sewa</span>" +
        "<strong style='color: white; font-size: 14px;'>" + durText + "</strong>" +
      "</div>" +
    "</div>" +
    "<div style='font-size: 13px; color: #cbd5e1; text-align: center; margin-top: 15px;'>" +
      "Apakah Anda yakin ingin mengajukan pesanan ini?" +
    "</div>";

  if (typeof window.shzConfirm === 'function') {
    window.shzConfirm(confirmMsg, { title: 'Konfirmasi Pesanan Sewa', yesText: 'YA, AJUKAN SEKARANG', noText: 'BATAL' }).then(function(confirmed) {
      if (confirmed) {
        processCartSubmission(fromdate, duration);
      }
    });
  } else {
    var plainMsg = "Jumlah Kendaraan : " + totalItems + " Unit\n" +
                   "Durasi Sewa      : " + durText + "\n" +
                   "Tanggal Mulai    : " + formattedDate + "\n\n" +
                   "Apakah Anda yakin ingin mengajukan pesanan ini?";
    if (confirm("KONFIRMASI PESANAN SEWA\n\n" + plainMsg)) {
      processCartSubmission(fromdate, duration);
    }
  }
}

function processCartSubmission(fromdate, duration) {
  // Build and submit form
  var form = document.createElement('form');
  form.method = 'POST';
  form.action = 'process_cart_booking';
  form.style.display = 'none';

  var inp1 = document.createElement('input');
  inp1.type = 'hidden'; inp1.name = 'cart_data'; inp1.value = JSON.stringify(cart);
  form.appendChild(inp1);

  var inp2 = document.createElement('input');
  inp2.type = 'hidden'; inp2.name = 'fromdate'; inp2.value = fromdate;
  form.appendChild(inp2);

  var inp3 = document.createElement('input');
  inp3.type = 'hidden'; inp3.name = 'duration'; inp3.value = duration;
  form.appendChild(inp3);

  document.body.appendChild(form);
  form.submit();
}

// ─── Helpers ───
function formatRp(n) {
  var s = n.toString().split('').reverse().join('');
  var r = s.match(/\d{1,3}/g);
  if (!r) return 'Rp 0';
  return 'Rp. ' + r.join('.').split('').reverse().join('');
}
function escHtml(str) {
  var d = document.createElement('div');
  d.appendChild(document.createTextNode(str));
  return d.innerHTML;
}
</script>
