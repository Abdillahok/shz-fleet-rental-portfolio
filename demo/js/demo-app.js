/* =========================================================================
   CV. SETIA HATI ZIKIR — Static Portfolio Demo Interactions
   Client-side only (localStorage cart, filters, calculator, custom modal)
   ========================================================================= */

(function () {
  const CART_KEY = "shz_portfolio_cart_v1";

  function formatRupiah(num) {
    return "Rp " + Number(num || 0).toLocaleString("id-ID");
  }

  function getCart() {
    try {
      const parsed = JSON.parse(localStorage.getItem(CART_KEY) || "[]");
      return Array.isArray(parsed) ? parsed : [];
    } catch (e) {
      return [];
    }
  }

  function saveCart(items) {
    localStorage.setItem(CART_KEY, JSON.stringify(items));
    updateCartUI();
  }

  // ---------- Custom Dark-Steel Alert Modal ----------
  window.shzAlert = function (title, message, isWarning) {
    let overlay = document.getElementById("shzAlertOverlay");
    if (!overlay) {
      overlay = document.createElement("div");
      overlay.id = "shzAlertOverlay";
      overlay.className = "modal-overlay";
      overlay.innerHTML =
        '<div class="modal-box sm">' +
        '  <div class="alert-icon" id="shzAlertIcon"><i class="fa fa-check"></i></div>' +
        '  <h3 id="shzAlertTitle" style="margin:0 0 10px;font-size:22px;font-weight:900;"></h3>' +
        '  <p id="shzAlertMsg" style="margin:0 0 24px;color:#94a3b8;font-size:14px;"></p>' +
        '  <button type="button" class="btn btn-gold btn-block" id="shzAlertClose">TUTUP</button>' +
        "</div>";
      document.body.appendChild(overlay);
      overlay.addEventListener("click", function (e) {
        if (e.target === overlay) overlay.classList.remove("open");
      });
      overlay.querySelector("#shzAlertClose").addEventListener("click", function () {
        overlay.classList.remove("open");
      });
    }
    const iconEl = overlay.querySelector("#shzAlertIcon");
    iconEl.className = isWarning ? "alert-icon warn" : "alert-icon";
    iconEl.innerHTML = isWarning
      ? '<i class="fa fa-exclamation-triangle"></i>'
      : '<i class="fa fa-check"></i>';
    overlay.querySelector("#shzAlertTitle").textContent = title;
    overlay.querySelector("#shzAlertMsg").textContent = message;
    overlay.classList.add("open");
  };

  // ---------- Mobile Menu Toggle ----------
  function initNav() {
    const toggle = document.getElementById("menuToggle");
    const links = document.getElementById("navLinks");
    if (toggle && links) {
      toggle.addEventListener("click", function () {
        links.classList.toggle("open");
      });
    }
  }

  // ---------- Hero Slideshow ----------
  function initHeroSlides() {
    const slides = document.querySelectorAll(".hero-slide");
    const dots = document.querySelectorAll(".hero-dot");
    if (!slides.length) return;

    let current = 0;
    let timer = null;

    function goTo(index) {
      slides.forEach((s, i) => s.classList.toggle("active", i === index));
      dots.forEach((d, i) => d.classList.toggle("active", i === index));
      current = index;
    }

    function startTimer() {
      clearInterval(timer);
      timer = setInterval(() => goTo((current + 1) % slides.length), 5000);
    }

    dots.forEach((dot, idx) => {
      dot.addEventListener("click", () => {
        goTo(idx);
        startTimer();
      });
    });

    startTimer();
  }

  // ---------- Cart Drawer ----------
  function ensureCartDrawer() {
    if (document.getElementById("cartDrawer")) return;
    const html =
      '<div class="drawer-overlay" id="cartOverlay"></div>' +
      '<aside class="drawer-panel" id="cartDrawer" aria-label="Keranjang Booking Demo">' +
      '  <div class="drawer-head">' +
      '    <div>' +
      '      <strong style="font-size:16px;display:block;">Keranjang Booking (Demo)</strong>' +
      '      <small style="color:#94a3b8;">Simulasi tersimpan di browser Anda</small>' +
      "    </div>" +
      '    <button type="button" class="modal-close" style="position:static;" id="cartCloseBtn">&times;</button>' +
      "  </div>" +
      '  <div class="drawer-body" id="cartItemsWrap"></div>' +
      '  <div class="drawer-foot">' +
      '    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">' +
      '      <span style="color:#94a3b8;font-size:13px;">Estimasi Total</span>' +
      '      <strong id="cartTotalText" style="color:#fbbf24;font-size:20px;">Rp 0</strong>' +
      "    </div>" +
      '    <button type="button" class="btn btn-gold btn-block" id="cartCheckoutBtn"><i class="fa fa-check-circle"></i> Simulasi Checkout Batch</button>' +
      '    <button type="button" class="btn btn-dark btn-block btn-sm" style="margin-top:8px;" id="cartClearBtn">Kosongkan Keranjang</button>' +
      "  </div>" +
      "</aside>";
    document.body.insertAdjacentHTML("beforeend", html);

    document.getElementById("cartOverlay").addEventListener("click", closeCart);
    document.getElementById("cartCloseBtn").addEventListener("click", closeCart);
    document.getElementById("cartClearBtn").addEventListener("click", function () {
      saveCart([]);
    });
    document.getElementById("cartCheckoutBtn").addEventListener("click", function () {
      const items = getCart();
      if (!items.length) {
        window.shzAlert("Keranjang Kosong", "Tambahkan minimal satu armada dari katalog untuk simulasi checkout.", true);
        return;
      }
      const batchId = "TRX-" + Math.random().toString(36).substring(2, 10).toUpperCase();
      saveCart([]);
      closeCart();
      window.shzAlert(
        "Simulasi Booking Berhasil!",
        "Batch ID simulasi: " + batchId + " (" + items.length + " unit). Pada versi PHP + MySQL asli, sistem mengecek bentrok jadwal di tabel cek_booking, membuat kontrak SPA, dan memproses verifikasi pembayaran."
      );
    });
  }

  function openCart() {
    ensureCartDrawer();
    document.getElementById("cartOverlay").classList.add("open");
    document.getElementById("cartDrawer").classList.add("open");
  }

  function closeCart() {
    const ov = document.getElementById("cartOverlay");
    const dr = document.getElementById("cartDrawer");
    if (ov) ov.classList.remove("open");
    if (dr) dr.classList.remove("open");
  }

  function updateCartUI() {
    const items = getCart();
    document.querySelectorAll(".cart-badge").forEach((b) => {
      b.textContent = String(items.length);
    });
    const wrap = document.getElementById("cartItemsWrap");
    const totalEl = document.getElementById("cartTotalText");
    if (!wrap || !totalEl) return;

    if (!items.length) {
      wrap.innerHTML =
        '<div style="text-align:center;padding:42px 12px;color:#64748b;">' +
        '  <i class="fa fa-shopping-cart" style="font-size:36px;margin-bottom:12px;opacity:0.5;"></i>' +
        "  <p style=\"margin:0 0 14px;\">Keranjang simulasi masih kosong.</p>" +
        '  <a href="armada.html" class="btn btn-gold btn-sm">Jelajahi Armada</a>' +
        "</div>";
      totalEl.textContent = "Rp 0";
      return;
    }

    let grandTotal = 0;
    wrap.innerHTML = items
      .map((it, idx) => {
        grandTotal += Number(it.subtotal || 0);
        return (
          '<div class="cart-item">' +
          "  <div>" +
          "    <h5>" + it.brand + " " + it.name + "</h5>" +
          "    <p>Durasi: " + it.months + " bulan (" + it.days + " hari)</p>" +
          "    <p>" + (it.withDriver ? "Dengan Driver Bersertifikasi" : "Lepas Kunci") + "</p>" +
          '    <strong style="color:#fbbf24;font-size:13.5px;display:inline-block;margin-top:6px;">' + formatRupiah(it.subtotal) + "</strong>" +
          "  </div>" +
          '  <button type="button" class="cart-remove" data-remove-idx="' + idx + '" title="Hapus"><i class="fa fa-trash"></i></button>' +
          "</div>"
        );
      })
      .join("");

    wrap.querySelectorAll("[data-remove-idx]").forEach((btn) => {
      btn.addEventListener("click", function () {
        const idx = Number(btn.getAttribute("data-remove-idx"));
        const next = getCart().filter((_, i) => i !== idx);
        saveCart(next);
      });
    });

    totalEl.textContent = formatRupiah(grandTotal);
  }

  // ---------- Fleet Card Renderer ----------
  function renderFleetCard(v) {
    const statusClass =
      v.status === "available"
        ? "status-available"
        : v.status === "booked"
        ? "status-booked"
        : "status-maintenance";
    const specsHtml = v.specs.map((s) => '<span class="spec-badge">' + s + "</span>").join("");
    return (
      '<article class="fleet-card">' +
      '  <div class="fleet-img-wrap">' +
      '    <img src="' + v.image + '" alt="' + v.brand + " " + v.name + '" loading="lazy">' +
      '    <span class="status-badge ' + statusClass + '">' + v.statusLabel + "</span>" +
      '    <span class="fleet-type-chip">' + v.type + "</span>" +
      "  </div>" +
      '  <div class="fleet-body">' +
      '    <div class="fleet-brand">' + v.brand + " &bull; " + v.year + " &bull; " + v.seats + " Kursi</div>" +
      "    <h3>" + v.name + "</h3>" +
      '    <div class="spec-row">' + specsHtml + "</div>" +
      '    <div class="fleet-price">' +
      "      <strong>" + formatRupiah(v.priceMonthly) + "</strong>" +
      "      <span>/ 30 hari</span>" +
      "    </div>" +
      '    <button type="button" class="btn btn-gold btn-block btn-sm" data-open-vehicle="' + v.id + '">' +
      '      <i class="fa fa-info-circle"></i> Detail &amp; Simulasi Sewa' +
      "    </button>" +
      "  </div>" +
      "</article>"
    );
  }

  // ---------- Vehicle Detail Modal ----------
  function openVehicleModal(id) {
    const fleet = window.SHZ_FLEET_DATA || [];
    const v = fleet.find((item) => item.id === Number(id));
    if (!v) return;

    let overlay = document.getElementById("vehicleModalOverlay");
    if (!overlay) {
      overlay = document.createElement("div");
      overlay.id = "vehicleModalOverlay";
      overlay.className = "modal-overlay";
      document.body.appendChild(overlay);
      overlay.addEventListener("click", function (e) {
        if (e.target === overlay) overlay.classList.remove("open");
      });
    }

    const driverMonthly = window.SHZ_DRIVER_RATE_PER_MONTH || 7500000;
    const featuresHtml = v.features
      .map((f) => '<span class="spec-badge" style="color:#e2e8f0;border-color:rgba(255,255,255,0.14);background:rgba(255,255,255,0.04);"><i class="fa fa-check" style="color:#10b981;"></i> ' + f + "</span>")
      .join("");

    const canBook = v.status === "available";
    overlay.innerHTML =
      '<div class="modal-box">' +
      '  <button type="button" class="modal-close" id="vehicleModalClose">&times;</button>' +
      '  <img src="' + v.image + '" alt="' + v.name + '" class="modal-hero-img">' +
      '  <div class="modal-body">' +
      '    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">' +
      "      <div>" +
      '        <div class="fleet-brand">' + v.brand + " &bull; " + v.type + " &bull; Kode: " + v.plate + "</div>" +
      '        <h2 style="margin:0;font-size:26px;font-weight:900;">' + v.name + "</h2>" +
      "      </div>" +
      '      <div style="text-align:right;">' +
      '        <strong style="font-size:22px;color:#fbbf24;">' + formatRupiah(v.priceMonthly) + "</strong>" +
      '        <span style="display:block;font-size:12px;color:#94a3b8;">per 30 hari (data dummy)</span>' +
      "      </div>" +
      "    </div>" +
      '    <p style="color:#cbd5e1;font-size:14.5px;margin:14px 0 18px;">' + v.description + "</p>" +
      '    <div class="grid-4" style="gap:10px;margin-bottom:18px;">' +
      '      <div class="arch-card" style="padding:12px;text-align:center;"><small style="color:#94a3b8;display:block;">Tahun</small><strong>' + v.year + "</strong></div>" +
      '      <div class="arch-card" style="padding:12px;text-align:center;"><small style="color:#94a3b8;display:block;">BBM</small><strong>' + v.fuel + "</strong></div>" +
      '      <div class="arch-card" style="padding:12px;text-align:center;"><small style="color:#94a3b8;display:block;">Kapasitas</small><strong>' + v.seats + " Kursi</strong></div>" +
      '      <div class="arch-card" style="padding:12px;text-align:center;"><small style="color:#94a3b8;display:block;">KM (Dummy)</small><strong>' + v.km.toLocaleString("id-ID") + "</strong></div>" +
      "    </div>" +
      '    <div style="margin-bottom:10px;font-size:12px;font-weight:800;color:#94a3b8;text-transform:uppercase;">Fitur Keselamatan &amp; Kenyamanan</div>' +
      '    <div class="spec-row">' + featuresHtml + "</div>" +
      '    <div class="calc-panel">' +
      '      <div style="font-size:13px;font-weight:800;color:#fbbf24;text-transform:uppercase;margin-bottom:12px;"><i class="fa fa-calculator"></i> Kalkulator Estimasi Sewa (Min. 30 Hari)</div>' +
      '      <div class="grid-2" style="gap:14px;">' +
      "        <div>" +
      '          <label class="field-label" for="calcMonths">Durasi Sewa (Bulan / x30 hari)</label>' +
      '          <input type="number" id="calcMonths" class="form-control" min="1" max="36" value="1">' +
      "        </div>" +
      '        <div style="display:flex;align-items:flex-end;">' +
      '          <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:13.5px;padding:11px 0;">' +
      '            <input type="checkbox" id="calcDriver" style="width:18px;height:18px;accent-color:#f59e0b;">' +
      "            <span>Tambah Driver (+" + formatRupiah(driverMonthly) + "/bln)</span>" +
      "          </label>" +
      "        </div>" +
      "      </div>" +
      '      <div class="calc-total">' +
      '        <span style="color:#94a3b8;font-size:13px;">Estimasi Total Biaya</span>' +
      '        <strong id="calcTotalVal">' + formatRupiah(v.priceMonthly) + "</strong>" +
      "      </div>" +
      '      <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;">' +
      (canBook
        ? '<button type="button" class="btn btn-gold" style="flex:1;" id="addToCartBtn"><i class="fa fa-cart-plus"></i> Tambah ke Keranjang Simulasi</button>'
        : '<button type="button" class="btn btn-dark" style="flex:1;" disabled>Unit Sedang ' + v.statusLabel + " (Simulasi)</button>") +
      "      </div>" +
      "    </div>" +
      "  </div>" +
      "</div>";

    overlay.querySelector("#vehicleModalClose").addEventListener("click", () => overlay.classList.remove("open"));
    const monthsInput = overlay.querySelector("#calcMonths");
    const driverInput = overlay.querySelector("#calcDriver");
    const totalEl = overlay.querySelector("#calcTotalVal");

    function computeTotal() {
      const m = Math.max(1, Math.min(36, parseInt(monthsInput.value, 10) || 1));
      const base = v.priceMonthly * m;
      const drv = driverInput.checked ? driverMonthly * m : 0;
      totalEl.textContent = formatRupiah(base + drv);
      return { months: m, days: m * 30, withDriver: driverInput.checked, subtotal: base + drv };
    }

    monthsInput.addEventListener("input", computeTotal);
    driverInput.addEventListener("change", computeTotal);

    const addBtn = overlay.querySelector("#addToCartBtn");
    if (addBtn) {
      addBtn.addEventListener("click", function () {
        const calc = computeTotal();
        const items = getCart();
        items.push({
          id: v.id,
          brand: v.brand,
          name: v.name,
          months: calc.months,
          days: calc.days,
          withDriver: calc.withDriver,
          subtotal: calc.subtotal
        });
        saveCart(items);
        overlay.classList.remove("open");
        window.shzAlert("Ditambahkan ke Keranjang!", v.brand + " " + v.name + " (" + calc.months + " bulan) masuk ke keranjang simulasi.");
      });
    }

    overlay.classList.add("open");
  }

  function bindVehicleButtons(scope) {
    (scope || document).querySelectorAll("[data-open-vehicle]").forEach((btn) => {
      btn.addEventListener("click", function () {
        openVehicleModal(btn.getAttribute("data-open-vehicle"));
      });
    });
  }

  // ---------- Home Featured Grid ----------
  function initFeaturedFleet() {
    const el = document.getElementById("featuredFleetGrid");
    if (!el || !window.SHZ_FLEET_DATA) return;
    const featured = window.SHZ_FLEET_DATA.slice(0, 3);
    el.innerHTML = featured.map(renderFleetCard).join("");
    bindVehicleButtons(el);
  }

  // ---------- Catalog Page Filtering ----------
  function initCatalog() {
    const grid = document.getElementById("catalogGrid");
    if (!grid || !window.SHZ_FLEET_DATA) return;

    const searchEl = document.getElementById("filterSearch");
    const brandEl = document.getElementById("filterBrand");
    const typeEl = document.getElementById("filterType");
    const sortEl = document.getElementById("filterSort");
    const countEl = document.getElementById("catalogCount");

    function render() {
      const q = (searchEl.value || "").trim().toLowerCase();
      const brand = brandEl.value;
      const type = typeEl.value;
      const sort = sortEl.value;

      let list = window.SHZ_FLEET_DATA.filter((v) => {
        const matchQ = !q || (v.name + " " + v.brand + " " + v.type).toLowerCase().includes(q);
        const matchB = !brand || v.brand === brand;
        const matchT = !type || v.type === type;
        return matchQ && matchB && matchT;
      });

      if (sort === "price-asc") list = list.slice().sort((a, b) => a.priceMonthly - b.priceMonthly);
      if (sort === "price-desc") list = list.slice().sort((a, b) => b.priceMonthly - a.priceMonthly);
      if (sort === "year-desc") list = list.slice().sort((a, b) => b.year - a.year);

      if (countEl) {
        countEl.textContent = "Menampilkan " + list.length + " dari " + window.SHZ_FLEET_DATA.length + " unit (data dummy)";
      }

      if (!list.length) {
        grid.innerHTML =
          '<div class="empty-state">' +
          '  <i class="fa fa-search" style="font-size:32px;margin-bottom:10px;opacity:0.5;"></i>' +
          '  <p style="margin:0;">Tidak ada armada yang cocok dengan filter tersebut.</p>' +
          "</div>";
        return;
      }

      grid.innerHTML = list.map(renderFleetCard).join("");
      bindVehicleButtons(grid);
    }

    [searchEl, brandEl, typeEl, sortEl].forEach((ctrl) => {
      if (ctrl) ctrl.addEventListener("input", render);
      if (ctrl) ctrl.addEventListener("change", render);
    });

    render();
  }

  // ---------- Demo Forms ----------
  function initForms() {
    document.querySelectorAll("form[data-demo-form]").forEach((form) => {
      form.addEventListener("submit", function (e) {
        e.preventDefault();
        const type = form.getAttribute("data-demo-form");
        if (type === "contact") {
          window.shzAlert(
            "Pesan Terkirim (Simulasi)",
            "Terima kasih! Di versi penuh PHP + MySQL, pesan Anda disimpan ke tabel contactus dan muncul di panel admin untuk ditindaklanjuti."
          );
        } else if (type === "quote") {
          window.shzAlert(
            "Permintaan Penawaran Diterima (Simulasi)",
            "Di versi penuh, pengajuan B2B ini membuat kode_quote unik di tabel quote_requests, mendukung lampiran dokumen, dan dapat dikonversi ke kontrak SPA."
          );
        }
        form.reset();
      });
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initNav();
    initHeroSlides();
    ensureCartDrawer();
    updateCartUI();
    document.querySelectorAll("[data-open-cart]").forEach((btn) => {
      btn.addEventListener("click", openCart);
    });
    initFeaturedFleet();
    initCatalog();
    initForms();
  });
})();

