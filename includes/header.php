<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!-- Custom Premium 3D Modal Alert styling & JS override (Dark Steel Theme) -->


<script>
(function() {
  // ═══════════════════════════════════════════════════════════════════════════
  // CUSTOM ALERT — Premium 3D Modal (Dark Steel Theme)
  // ═══════════════════════════════════════════════════════════════════════════
  let alertQueue = [];
  let isAlertOpen = false;

  window.alert = function(message) {
    if (!message) return;
    alertQueue.push(message);
    processQueue();
  };

  function processQueue() {
    if (isAlertOpen || alertQueue.length === 0) return;
    
    const currentMsg = alertQueue.shift();
    isAlertOpen = true;
    
    let overlay = document.getElementById('shz-custom-alert-overlay');
    if (!overlay) {
      const html = `
        <div id="shz-custom-alert-overlay">
          <div id="shz-custom-alert-card">
            <div id="shz-custom-alert-icon-container">
              <div id="shz-custom-alert-icon-inner">
                <i id="shz-custom-alert-icon" class="fa fa-check"></i>
              </div>
            </div>
            <h3 id="shz-custom-alert-title">Done!</h3>
            <p id="shz-custom-alert-message"></p>
            <button id="shz-custom-alert-btn" type="button">TUTUP</button>
          </div>
        </div>
      `;
      document.body.insertAdjacentHTML('beforeend', html);
      overlay = document.getElementById('shz-custom-alert-overlay');
    }
    
    const card = document.getElementById('shz-custom-alert-card');
    const iconInner = document.getElementById('shz-custom-alert-icon-inner');
    const icon = document.getElementById('shz-custom-alert-icon');
    const titleEl = document.getElementById('shz-custom-alert-title');
    const messageEl = document.getElementById('shz-custom-alert-message');
    const btn = document.getElementById('shz-custom-alert-btn');
    
    messageEl.innerHTML = currentMsg;
    
    const msgLower = currentMsg.toLowerCase();
    const warningKeywords = [
      'gagal', 'salah', 'error', 'already', 'terlalu besar', 'ops', 'tidak sama', 'invalid',
      'tidak valid', 'tidak ditemukan', 'tidak cocok', 'wrong', 'limit', 'ukuran', 'oops', 'ooops',
      'minimal', 'tidak tersedia', 'ditolak', 'terdaftar'
    ];
    const isWarning = warningKeywords.some(keyword => msgLower.includes(keyword));
    
    if (isWarning) {
      titleEl.textContent = 'Perhatian!';
      titleEl.style.setProperty('color', '#ef4444', 'important');
      
      iconInner.style.background = 'linear-gradient(135deg, #f87171, #ef4444)';
      iconInner.style.boxShadow = 'inset 0 -4px 10px rgba(0,0,0,0.2), 0 8px 24px rgba(239, 68, 68, 0.4)';
      icon.className = 'fa fa-exclamation-triangle';
      
      btn.style.background = 'linear-gradient(135deg, #f87171, #ef4444)';
      btn.style.color = '#ffffff';
      btn.style.boxShadow = '0 6px 20px rgba(239, 68, 68, 0.3)';
    } else if (msgLower.includes('selamat datang') || msgLower.includes('login') || msgLower.includes('masuk')) {
      titleEl.textContent = 'Berhasil Login!';
      titleEl.style.setProperty('color', '#ffffff', 'important');
      
      iconInner.style.background = 'linear-gradient(135deg, #10b981, #059669)';
      iconInner.style.boxShadow = 'inset 0 -4px 10px rgba(0,0,0,0.2), 0 8px 24px rgba(16, 185, 129, 0.4)';
      icon.className = 'fa fa-check';
      
      btn.style.background = 'linear-gradient(135deg, #fbbf24, #f59e0b)';
      btn.style.color = '#121824';
      btn.style.boxShadow = '0 6px 20px rgba(245, 158, 11, 0.3)';
    } else if (msgLower.includes('registrasi berhasil') || msgLower.includes('pendaftaran berhasil')) {
      titleEl.textContent = 'Berhasil Registrasi!';
      titleEl.style.setProperty('color', '#ffffff', 'important');
      
      iconInner.style.background = 'linear-gradient(135deg, #10b981, #059669)';
      iconInner.style.boxShadow = 'inset 0 -4px 10px rgba(0,0,0,0.2), 0 8px 24px rgba(16, 185, 129, 0.4)';
      icon.className = 'fa fa-check';
      
      btn.style.background = 'linear-gradient(135deg, #fbbf24, #f59e0b)';
      btn.style.color = '#121824';
      btn.style.boxShadow = '0 6px 20px rgba(245, 158, 11, 0.3)';
    } else {
      titleEl.textContent = msgLower.includes('berhasil') ? 'Berhasil!' : 'Done!';
      titleEl.style.setProperty('color', '#ffffff', 'important');
      
      iconInner.style.background = 'linear-gradient(135deg, #10b981, #059669)';
      iconInner.style.boxShadow = 'inset 0 -4px 10px rgba(0,0,0,0.2), 0 8px 24px rgba(16, 185, 129, 0.4)';
      icon.className = 'fa fa-check';
      
      // Signature B2B Amber Gold Button for Success
      btn.style.background = 'linear-gradient(135deg, #fbbf24, #f59e0b)';
      btn.style.color = '#121824';
      btn.style.boxShadow = '0 6px 20px rgba(245, 158, 11, 0.3)';
    }
    
    overlay.style.setProperty('display', 'flex', 'important');
    void overlay.offsetWidth;
    overlay.classList.add('shz-active');
    
    const closeAlert = (e) => {
      if (e) {
        e.preventDefault();
        e.stopPropagation();
      }
      overlay.classList.remove('shz-active');
      setTimeout(() => {
        overlay.style.setProperty('display', 'none', 'important');
        isAlertOpen = false;
        processQueue();
      }, 350);
    };
    
    btn.onclick = closeAlert;
    overlay.onclick = function(e) {
      if (e.target === overlay) {
        closeAlert(e);
      }
    };
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // CUSTOM CONFIRM — Premium 3D Modal (Dark Steel Theme — matching alert)
  // ═══════════════════════════════════════════════════════════════════════════
  var _nativeConfirm = window.confirm;
  
  // Promise-based custom confirm
  window.shzConfirm = function(message, options) {
    options = options || {};
    return new Promise(function(resolve) {
      var overlay = document.getElementById('shz-confirm-overlay');
      if (!overlay) {
        var html = 
          '<div id="shz-confirm-overlay">' +
            '<div id="shz-confirm-card">' +
              '<div id="shz-confirm-icon-container">' +
                '<div id="shz-confirm-icon-inner">' +
                  '<i id="shz-confirm-icon" class="fa fa-question"></i>' +
                '</div>' +
              '</div>' +
              '<h3 id="shz-confirm-title">Konfirmasi</h3>' +
              '<p id="shz-confirm-message"></p>' +
              '<div id="shz-confirm-buttons">' +
                '<button id="shz-confirm-yes" type="button">YA, LANJUTKAN</button>' +
                '<button id="shz-confirm-no" type="button">BATAL</button>' +
              '</div>' +
            '</div>' +
          '</div>';
        document.body.insertAdjacentHTML('beforeend', html);
        overlay = document.getElementById('shz-confirm-overlay');
      }

      var titleEl   = document.getElementById('shz-confirm-title');
      var messageEl = document.getElementById('shz-confirm-message');
      var iconInner = document.getElementById('shz-confirm-icon-inner');
      var icon      = document.getElementById('shz-confirm-icon');
      var yesBtn    = document.getElementById('shz-confirm-yes');
      var noBtn     = document.getElementById('shz-confirm-no');

      messageEl.innerHTML = message;
      titleEl.innerHTML   = options.title || 'Konfirmasi';
      yesBtn.textContent    = options.yesText || 'YA, LANJUTKAN';
      noBtn.textContent     = options.noText  || 'BATAL';

      // Icon style — determine by context
      var isDanger = (options.danger === true);
      if (isDanger) {
        iconInner.style.background = 'linear-gradient(135deg, #f87171, #ef4444)';
        iconInner.style.boxShadow  = 'inset 0 -4px 10px rgba(0,0,0,0.2), 0 8px 24px rgba(239,68,68,0.4)';
        icon.className = 'fa fa-exclamation-triangle';
        yesBtn.style.background = 'linear-gradient(135deg, #f87171, #ef4444)';
        yesBtn.style.color = '#ffffff';
        yesBtn.style.boxShadow = '0 6px 20px rgba(239,68,68,0.3)';
      } else {
        iconInner.style.background = 'linear-gradient(135deg, #3b82f6, #2563eb)';
        iconInner.style.boxShadow  = 'inset 0 -4px 10px rgba(0,0,0,0.2), 0 8px 24px rgba(59,130,246,0.4)';
        icon.className = 'fa fa-question';
        yesBtn.style.background = 'linear-gradient(135deg, #fbbf24, #f59e0b)';
        yesBtn.style.color = '#121824';
        yesBtn.style.boxShadow = '0 6px 20px rgba(245,158,11,0.3)';
      }

      overlay.style.setProperty('display', 'flex', 'important');
      void overlay.offsetWidth;
      overlay.classList.add('shz-active');

      function cleanup(result) {
        overlay.classList.remove('shz-active');
        setTimeout(function() {
          overlay.style.setProperty('display', 'none', 'important');
        }, 350);
        yesBtn.onclick = null;
        noBtn.onclick  = null;
        overlay.onclick = null;
        resolve(result);
      }

      yesBtn.onclick = function(e) { e.preventDefault(); e.stopPropagation(); cleanup(true);  };
      noBtn.onclick  = function(e) { e.preventDefault(); e.stopPropagation(); cleanup(false); };
      overlay.onclick = function(e) { if (e.target === overlay) { e.preventDefault(); cleanup(false); } };
    });
  };

  // Override native confirm() — wraps into shzConfirm for inline onclick="return confirm()" calls
  // Since confirm() is synchronous but our modal is async, we replace it carefully.
  window.confirm = function(message) {
    return _nativeConfirm(message);
  };

  // ═══════════════════════════════════════════════════════════════════════════
  // GLOBAL CLICK INTERCEPTOR FOR INLINE CONFIRMS (e.g. deletion anchors)
  // ═══════════════════════════════════════════════════════════════════════════
  document.addEventListener('click', function(e) {
    var anchor = e.target.closest('a');
    if (!anchor) return;

    var href = anchor.getAttribute('href') || '';
    var onclickStr = anchor.getAttribute('onclick') || '';

    // Check if it has delete_doc or inline confirm in onclick
    if (href.indexOf('delete_doc') !== -1 || onclickStr.indexOf('confirm(') !== -1) {
      e.preventDefault();
      e.stopPropagation();

      var msg = 'Apakah Anda yakin ingin menghapus dokumen ini?';
      var customTitle = 'Konfirmasi Hapus';
      var customYes = 'YA, HAPUS';

      if (onclickStr.indexOf("confirm('") !== -1) {
        msg = onclickStr.substring(onclickStr.indexOf("confirm('") + 9, onclickStr.lastIndexOf("')"));
      } else if (onclickStr.indexOf('confirm("') !== -1) {
        msg = onclickStr.substring(onclickStr.indexOf('confirm("') + 9, onclickStr.lastIndexOf('")'));
      }

      if (msg.toLowerCase().indexOf('keluar') !== -1 || msg.toLowerCase().indexOf('log out') !== -1) {
        customTitle = 'Konfirmasi Log Out';
        customYes = 'YA, LOG OUT';
      }

      window.shzConfirm(msg, { title: customTitle, yesText: customYes, noText: 'BATAL', danger: true }).then(function(confirmed) {
        if (confirmed) {
          window.location.href = anchor.href;
        }
      });
    }
  }, true);

  // ═══════════════════════════════════════════════════════════════════════════
  // GLOBAL FORM SUBMIT INTERCEPTOR — Adds confirmation to ALL forms
  // ═══════════════════════════════════════════════════════════════════════════
  document.addEventListener('DOMContentLoaded', function() {

    // Map: form name/action pattern → confirm message + options
    var formConfigs = [
      {
        match: function(form) {
          var btn = form.querySelector('[name="submit_booking"], [name="submit"][value*="Cek"]');
          return !!btn;
        },
        msg: 'Cek ketersediaan kendaraan untuk tanggal yang Anda pilih?',
        opts: { title: 'Cek Ketersediaan', yesText: 'YA, CEK', noText: 'BATAL' }
      },
      {
        match: function(form) {
          var btn = form.querySelector('[name="submit"][value*="Kirim Permintaan"]');
          return !!btn;
        },
        msg: 'Kirim permintaan sewa kendaraan ini? Pastikan semua data sudah benar.',
        opts: { title: 'Konfirmasi Sewa', yesText: 'YA, KIRIM PERMINTAAN', noText: 'CEK LAGI' }
      },
      {
        match: function(form) {
          var btn = form.querySelector('[name="updateprofile"]');
          return !!btn;
        },
        msg: 'Simpan perubahan profil Anda?',
        opts: { title: 'Update Profil', yesText: 'YA, SIMPAN', noText: 'BATAL' }
      },
      {
        match: function(form) {
          return form.action && form.action.indexOf('update-passwordact') !== -1;
        },
        msg: 'Anda yakin ingin mengubah password? Pastikan password baru sudah benar.',
        opts: { title: 'Ganti Password', yesText: 'YA, UBAH PASSWORD', noText: 'BATAL' }
      },
      {
        match: function(form) {
          var btn = form.querySelector('[name="send"], [name="send_message"]');
          return !!btn;
        },
        msg: 'Kirim pesan ini ke tim kami?',
        opts: { title: 'Kirim Pesan', yesText: 'YA, KIRIM', noText: 'BATAL' }
      },
      {
        match: function(form) {
          var btn = form.querySelector('[name="login"]');
          return !!btn;
        },
        msg: null, // no confirm for login
        opts: {}
      },
      {
        match: function(form) {
          var btn = form.querySelector('[name="submit_payment"]');
          return !!btn;
        },
        msg: 'Unggah bukti pembayaran ini? Pastikan file sudah benar.',
        opts: { title: 'Unggah Bukti Bayar', yesText: 'YA, UNGGAH', noText: 'BATAL' }
      },
      {
        match: function(form) {
          var btn = form.querySelector('[name="update_profile"]');
          return !!btn;
        },
        msg: 'Simpan perubahan profil perusahaan Anda?',
        opts: { title: 'Update Profil', yesText: 'YA, SIMPAN', noText: 'BATAL' }
      },
      {
        match: function(form) {
          var btn = form.querySelector('[name="submit_signed_contract"]');
          return !!btn;
        },
        msg: 'Unggah kontrak bermaterai dan setujui? Tindakan ini tidak bisa dibatalkan.',
        opts: { title: 'Persetujuan Kontrak', yesText: 'YA, SETUJUI', noText: 'BATAL', danger: false }
      },
      {
        match: function(form) {
          var btn = form.querySelector('[name="update"]');
          var action = form.action || '';
          return !!btn && (action.indexOf('ganti') !== -1 || form.querySelector('[type="file"]'));
        },
        msg: 'Simpan perubahan dokumen ini?',
        opts: { title: 'Update Dokumen', yesText: 'YA, SIMPAN', noText: 'BATAL' }
      },
      {
        match: function(form) {
          // Registration form
          var btn = form.querySelector('[type="submit"][value*="Daftar"]');
          return !!btn;
        },
        msg: 'Daftarkan akun baru dengan data ini? Pastikan semua informasi sudah benar.',
        opts: { title: 'Daftar Akun', yesText: 'YA, DAFTAR', noText: 'CEK LAGI' }
      },
      {
        match: function(form) {
          // Forgot password / reset
          var btn = form.querySelector('[name="update"][value*="Reset"]');
          return !!btn;
        },
        msg: 'Reset password Anda?',
        opts: { title: 'Reset Password', yesText: 'YA, RESET', noText: 'BATAL' }
      },
      {
        match: function(form) {
          // Corporate Quote Request
          var btn = form.querySelector('.btn-submit, [name="submit"]');
          var action = form.action || window.location.href;
          return !!btn && (action.indexOf('corporate-quote') !== -1);
        },
        msg: 'Kirim permintaan penawaran khusus ini?',
        opts: { title: 'Kirim Penawaran', yesText: 'YA, KIRIM', noText: 'BATAL' }
      }
    ];

    // Search/Filter forms — don't need confirmation
    var skipSelectors = [
      'form[action*="search"]',
      'form[action*="car-listing"]',
      'form[action*="search-carresult"]',
      '.search-form',
      '#filter_form',
      '#filter_form2'
    ];

    function shouldSkipForm(form) {
      for (var i = 0; i < skipSelectors.length; i++) {
        try { if (form.matches(skipSelectors[i])) return true; } catch(e) {}
      }
      // Search/filter buttons
      var btn = form.querySelector('[type="submit"]');
      if (btn) {
        var txt = (btn.value || btn.textContent || '').toLowerCase();
        if (txt.indexOf('cari armada') !== -1 || txt.indexOf('search') !== -1 || txt.indexOf('filter') !== -1) return true;
      }
      return false;
    }

    // Attach to all forms
    document.querySelectorAll('form').forEach(function(form) {
      // Skip search/filter forms
      if (shouldSkipForm(form)) return;

      // Skip forms that already have custom onsubmit with return confirm()
      // (admin pages etc.) — check for existing inline onclick confirm
      var existingOnSubmit = form.getAttribute('onsubmit') || form.getAttribute('onSubmit') || '';

      // Find matching config
      var config = null;
      for (var i = 0; i < formConfigs.length; i++) {
        if (formConfigs[i].match(form)) {
          config = formConfigs[i];
          break;
        }
      }

      // If login form or no message configured, skip
      if (config && config.msg === null) return;

      // If no specific config found, use generic (only for forms with visible submit buttons)
      if (!config) {
        var submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
        if (!submitBtn) return;
        var btnText = (submitBtn.value || submitBtn.textContent || '').trim();
        if (!btnText || btnText.length < 2) return;
        // Skip login/newsletter subscribe
        var btnLower = btnText.toLowerCase();
        if (btnLower === 'login' || btnLower === 'subscribe' || btnLower === 'filter') return;

        config = {
          msg: 'Lanjutkan tindakan "' + btnText + '"?',
          opts: { title: 'Konfirmasi', yesText: 'YA, LANJUTKAN', noText: 'BATAL' }
        };
      }

      // Intercept form submission
      form.addEventListener('submit', function(e) {
        // If already confirmed (flag set), let it through
        if (form.dataset.shzConfirmed === 'true') {
          form.dataset.shzConfirmed = 'false';
          return true;
        }

        // Prevent default, show confirm
        e.preventDefault();
        e.stopImmediatePropagation();

        window.shzConfirm(config.msg, config.opts).then(function(confirmed) {
          if (confirmed) {
            form.dataset.shzConfirmed = 'true';
            // Re-trigger native submit (bypasses event listeners)
            // Use the submit button's click if available, else requestSubmit
            var submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
            if (form.requestSubmit && submitBtn) {
              form.requestSubmit(submitBtn);
            } else if (form.requestSubmit) {
              form.requestSubmit();
            } else {
              form.submit();
            }
          }
        });

        return false;
      }, true); // useCapture=true to intercept before other handlers
    });
  });

  // ═══════════════════════════════════════════════════════════════════════════
  // SCROLL RESTORATION ENGINE
  // ═══════════════════════════════════════════════════════════════════════════
  // Prevents scroll-to-top on form submissions & page reloads
  // Phase 1: Restore scroll position IMMEDIATELY (before first paint)
  var savedScroll = localStorage.getItem('shz_scroll_pos');
  var savedPath = localStorage.getItem('shz_scroll_path');
  var currentPath = window.location.pathname + window.location.search;
  
  if (savedScroll !== null && savedPath === currentPath) {
    if ('scrollRestoration' in history) {
      history.scrollRestoration = 'manual';
    }
    window.scrollTo(0, parseInt(savedScroll));
    document.addEventListener('DOMContentLoaded', function() {
      window.scrollTo(0, parseInt(savedScroll));
    });
    window.addEventListener('load', function() {
      window.scrollTo(0, parseInt(savedScroll));
      localStorage.removeItem('shz_scroll_pos');
      localStorage.removeItem('shz_scroll_path');
    });
  } else {
    localStorage.removeItem('shz_scroll_pos');
    localStorage.removeItem('shz_scroll_path');
  }

  // Phase 2: Save scroll position when any form submits
  document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('form').forEach(function(form) {
      form.addEventListener('submit', function() {
        var currentPath = window.location.pathname + window.location.search;
        localStorage.setItem('shz_scroll_pos', window.scrollY.toString());
        localStorage.setItem('shz_scroll_path', currentPath);
      });
    });
  });
})();
</script>

<?php
if (isset($_SESSION['flash_alert'])) {
    $flash_msg = $_SESSION['flash_alert'];
    unset($_SESSION['flash_alert']);
    echo "<script>
      window.addEventListener('DOMContentLoaded', () => {
        alert(" . json_encode($flash_msg) . ");
      });
    </script>";
}
?>
<header>
  <div class="default-header" style="background-color: var(--industrial-dark); border-bottom: 1px solid rgba(255, 255, 255, 0.08); padding: 18px 0 !important;">
    <div class="container" style="max-width: 1200px;">
      <div class="row" style="display: flex; align-items: center; justify-content: space-between; margin: 0;">
        <?php
        $current_page = basename($_SERVER['PHP_SELF']);
        $page_type = isset($_GET['type']) ? $_GET['type'] : '';
        ?>
        <!-- Logo Area -->
        <div style="display: flex; align-items: center; gap: 12px; float: left;">
          <a href="index.php" style="display: flex; align-items: center; gap: 12px; text-decoration: none;">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" style="height: 44px; width: 44px; display: inline-block;">
              <path d="M12,35 C12,17 26,10 38,10 C46,10 50,15 50,15 C50,15 54,10 62,10 C74,10 88,17 88,35 C88,57 50,85 50,85 C50,85 12,57 12,35 Z" fill="#ef4444" />
              <circle cx="50" cy="38" r="18" fill="#0c101a" />
              <g fill="#0c101a">
                <rect x="47" y="16" width="6" height="6" transform="rotate(0, 50, 38)" />
                <rect x="47" y="16" width="6" height="6" transform="rotate(45, 50, 38)" />
                <rect x="47" y="16" width="6" height="6" transform="rotate(90, 50, 38)" />
                <rect x="47" y="16" width="6" height="6" transform="rotate(135, 50, 38)" />
                <rect x="47" y="16" width="6" height="6" transform="rotate(180, 50, 38)" />
                <rect x="47" y="16" width="6" height="6" transform="rotate(225, 50, 38)" />
                <rect x="47" y="16" width="6" height="6" transform="rotate(270, 50, 38)" />
                <rect x="47" y="16" width="6" height="6" transform="rotate(315, 50, 38)" />
              </g>
              <circle cx="50" cy="38" r="13" fill="#0c101a" />
              <path d="M46 34 L 54 42 M 54 34 L 46 42" stroke="#ef4444" stroke-width="3" stroke-linecap="round" />
            </svg>
            <div style="line-height: 1.15; font-family: 'Inter', sans-serif;">
              <span style="font-weight: 800; font-size: 21px; color: white; display: block; letter-spacing: 0.5px;">CV. Setia Hati Zikir</span>
            </div>
          </a>
        </div>

        <!-- Right Buttons & Contacts -->
        <div style="float: right; display: flex; align-items: center; gap: 20px;">
          <!-- Navigation menu embedded in header directly -->
          <div class="hidden-xs" style="display: flex; gap: 25px; margin-right: 15px; font-weight: 700; font-size: 14px; text-transform: uppercase;">
            <a href="index.php" style="color: <?php echo ($current_page == 'index.php') ? 'var(--industrial-gold)' : 'rgba(255, 255, 255, 0.8)'; ?> !important; letter-spacing: 0.5px; transition: var(--transition-smooth);">Home</a>
            <a href="car-listing.php" style="color: <?php echo ($current_page == 'car-listing.php' || $current_page == 'search-carresult.php' || $current_page == 'vehical-details.php') ? 'var(--industrial-gold)' : 'rgba(255, 255, 255, 0.8)'; ?> !important; letter-spacing: 0.5px; transition: var(--transition-smooth);">Armada</a>
            <a href="layanan.php" style="color: <?php echo ($current_page == 'layanan.php') ? 'var(--industrial-gold)' : 'rgba(255, 255, 255, 0.8)'; ?> !important; letter-spacing: 0.5px; transition: var(--transition-smooth);">Layanan</a>
            <a href="tentang-kami.php" style="color: <?php echo ($current_page == 'tentang-kami.php') ? 'var(--industrial-gold)' : 'rgba(255, 255, 255, 0.8)'; ?> !important; letter-spacing: 0.5px; transition: var(--transition-smooth);">Tentang Kami</a>

          </div>

          <?php if(!isset($_SESSION['ulogin']) || strlen($_SESSION['ulogin'])==0) { ?>
            <div class="login_btn" style="margin: 0;"> 
              <a href="#loginform" class="shz-header-login-btn" data-toggle="modal" data-dismiss="modal">
                <span>LOGIN</span>
                <i class="fa fa-sign-in"></i>
                <div class="shz-header-btn-shimmer"></div>
              </a> 
            </div>
          <?php } else { ?>
            <div class="login_btn dropdown" style="margin: 0;">
              <button class="shz-header-login-btn dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="fa fa-user-circle"></i> 
                <span><?php echo htmlentities($_SESSION['fname']); ?></span> 
                <span class="caret"></span>
                <div class="shz-header-btn-shimmer"></div>
              </button>
              <ul class="dropdown-menu dropdown-menu-right" style="background: #111827; border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; margin-top: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
                <li><a href="corporate-dashboard.php" class="header-dropdown-item" style="padding: 12px 20px; display: block; text-transform: none; font-weight: 600; font-size: 14px;"><i class="fa fa-tachometer" style="margin-right: 8px;"></i> Portal Penyewa</a></li>
                <li role="separator" class="divider" style="background-color: rgba(255,255,255,0.05); margin: 0;"></li>
                <li><a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari portal?');" class="header-dropdown-item" style="padding: 12px 20px; display: block; text-transform: none; font-weight: 600; font-size: 14px;"><i class="fa fa-sign-out" style="margin-right: 8px;"></i> Log Out</a></li>
              </ul>
            </div>
          <?php } ?>
        </div>
      </div>
    </div>
  </div>
  
  <style>
    .shz-header-login-btn {
      position: relative;
      overflow: hidden;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important;
      color: #121824 !important;
      font-weight: 850 !important;
      font-size: 13px !important;
      text-transform: uppercase !important;
      padding: 11px 22px !important;
      border-radius: 8px !important;
      letter-spacing: 0.8px !important;
      border: 1px solid rgba(245, 158, 11, 0.3) !important;
      cursor: pointer;
      transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1) !important;
      box-shadow: 0 4px 15px rgba(245, 158, 11, 0.2) !important;
      text-decoration: none !important;
      height: auto !important;
      line-height: 1.2 !important;
    }
    .shz-header-login-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 25px rgba(245, 158, 11, 0.4) !important;
      border-color: rgba(245, 158, 11, 0.6) !important;
      color: #121824 !important;
    }
    .shz-header-login-btn:active {
      transform: translateY(0);
    }
    
    /* Icon and Caret adjustment */
    .shz-header-login-btn i {
      font-size: 14px;
      transition: transform 0.3s ease;
    }
    .shz-header-login-btn:hover i {
      transform: translateX(2px) scale(1.1);
    }
    
    /* Shimmer sweep effect */
    .shz-header-btn-shimmer {
      position: absolute;
      top: 0; left: -100%;
      width: 60%; height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
      transform: skewX(-20deg);
      animation: shzHeaderBtnShimmer 4s ease-in-out infinite;
      pointer-events: none;
    }
    @keyframes shzHeaderBtnShimmer {
      0%, 100% { left: -100%; }
      50% { left: 160%; }
    }

    .header-dropdown-item {
      color: white !important;
      transition: all 0.3s ease !important;
    }
    .header-dropdown-item:hover {
      background-color: rgba(245, 158, 11, 0.1) !important;
      color: var(--industrial-gold) !important;
    }
  </style>
</header>