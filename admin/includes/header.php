<script>
  if (localStorage.getItem('shz_dark_mode') === 'enabled') {
    document.documentElement.classList.add('dark-mode');
  }
</script>
<?php
// Calculate notifications
$q_notif_booking = mysqli_query($koneksidb, "SELECT COUNT(*) as total FROM booking WHERE status IN ('Menunggu Persetujuan', 'Menunggu Persetujuan Kontrak')");
$notif_booking = mysqli_fetch_assoc($q_notif_booking)['total'];

$q_notif_pay = mysqli_query($koneksidb, "SELECT COUNT(DISTINCT kode_booking) as total FROM payment_tracking WHERE status_verifikasi = 'pending'");
$notif_pay = mysqli_fetch_assoc($q_notif_pay)['total'];

$q_notif_pesan = mysqli_query($koneksidb, "SELECT COUNT(*) as total FROM contactus WHERE status = 0");
$notif_pesan = mysqli_fetch_assoc($q_notif_pesan)['total'];

$today = date('Y-m-d');
$h7_limit = date('Y-m-d', strtotime('+7 days'));
$q_notif_expired = mysqli_query($koneksidb, "SELECT COUNT(*) as total FROM booking WHERE status = 'Sudah Dibayar' AND tgl_selesai <= '$h7_limit'");
$notif_expired = mysqli_fetch_assoc($q_notif_expired)['total'];

$total_notif = $notif_booking + $notif_pay + $notif_pesan + $notif_expired;
?>
<div class="brand">
	<a href="dashboard.php" style="margin-right: auto;">CV. SETIA HATI ZIKIR</a>  
	<span class="menu-btn"><i class="fa fa-bars"></i></span>
	<ul class="ts-profile-nav">
		<li style="margin-right: 5px;">
			<a href="#" id="darkModeToggle" class="header-action-btn" style="display:flex; align-items:center; justify-content:center; padding:0; width:40px; height:40px;" title="Ubah Tema Gelap/Terang">
				<i class="fa fa-moon-o" style="font-size: 1.3rem;"></i>
			</a>
		</li>
		<li class="hidden-xs ts-account">
			<a href="#" class="header-action-btn" style="position:relative; display:flex; align-items:center; justify-content:center; padding:0; width:40px; height:40px;">
                <i class="fa fa-bell-o"></i>
                <?php if($total_notif > 0): ?>
                <span style="position:absolute; top:4px; right:4px; background:#ea580c; color:white; border-radius:50%; width:16px; height:16px; font-size:10px; display:flex; align-items:center; justify-content:center; font-weight:bold;"><?php echo $total_notif; ?></span>
                <?php endif; ?>
            </a>
            <ul style="width: 250px; left: auto; right: 0;">
                <li style="padding: 10px 15px; font-weight: bold; background: #fdfbf9; border-bottom: 1px solid #ebdcd0; color:#8c430c;">Notifikasi</li>
                <?php if($notif_booking > 0): ?>
                <li><a href="sewa.php"><i class="fa fa-clock-o text-warning"></i> <?php echo $notif_booking; ?> Pesanan Baru</a></li>
                <?php endif; ?>
                <?php if($notif_pay > 0): ?>
                <li><a href="sewa.php"><i class="fa fa-money text-danger"></i> <?php echo $notif_pay; ?> Validasi Pembayaran</a></li>
                <?php endif; ?>
                <?php if($notif_pesan > 0): ?>
                <li><a href="manage-conactusquery.php"><i class="fa fa-envelope text-info"></i> <?php echo $notif_pesan; ?> Pesan Baru</a></li>
                <?php endif; ?>
                <?php if($notif_expired > 0): ?>
                <li><a href="sewa.php?tab=aktif" style="color: #ea580c !important;"><i class="fa fa-exclamation-triangle" style="color: #ea580c;"></i> <?php echo $notif_expired; ?> Sewa Hampir Habis</a></li>
                <?php endif; ?>
                <?php if($total_notif == 0): ?>
                <li><a href="#"><i class="fa fa-check-circle text-success"></i> Tidak ada notifikasi baru</a></li>
                <?php endif; ?>
            </ul>
		</li>
		<li class="ts-account" style="margin-right: 15px;">
			<a href="#" class="header-action-btn" style="display:flex; align-items:center; justify-content:center; padding:0; width:40px; height:40px;" title="Pengaturan Akun"><i class="fa fa-cog"></i></a>
			<ul>
				<li><a href="change-password.php" style="padding: 10px 18px; display: flex; align-items: center; gap: 8px;"><i class="fa fa-key" style="font-size: 13px; color: #94a3b8;"></i> Ubah Password</a></li>
				<li style="border-top: 1px solid rgba(239,68,68,0.15); margin-top: 4px; padding-top: 4px;">
					<a href="logout.php" id="adminLogoutBtn" style="padding: 10px 18px; display: flex; align-items: center; gap: 8px; color: #ef4444 !important; font-weight: 700; transition: background 0.2s;">
						<i class="fa fa-sign-out" style="font-size: 15px;"></i> Logout
					</a>
				</li>
			</ul>
		</li>
	</ul>
</div>

<!-- Custom Premium 3D Modal Alert & Confirm system (Dark Steel Theme) -->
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
      'minimal', 'tidak tersedia', 'ditolak', 'invalid details', 'terdaftar'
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
      titleEl.textContent = 'Done!';
      titleEl.style.setProperty('color', '#ffffff', 'important');
      
      iconInner.style.background = 'linear-gradient(135deg, #10b981, #059669)';
      iconInner.style.boxShadow = 'inset 0 -4px 10px rgba(0,0,0,0.2), 0 8px 24px rgba(16, 185, 129, 0.4)';
      icon.className = 'fa fa-check';
      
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
  // CUSTOM CONFIRM — Premium 3D Modal (Dark Steel Theme)
  // ═══════════════════════════════════════════════════════════════════════════
  var _nativeConfirm = window.confirm;
  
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
        yesBtn.style.boxShadow = '0 6px 20px rgba(245, 158, 11, 0.3)';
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

  window.confirm = function(message) {
    return _nativeConfirm(message);
  };

  // ═══════════════════════════════════════════════════════════════════════════
  // GLOBAL CLICK INTERCEPTOR FOR INLINE CONFIRMS (e.g. deletion anchors)
  // ═══════════════════════════════════════════════════════════════════════════
  document.addEventListener('click', function(e) {
    var logoutBtn = e.target.closest('#adminLogoutBtn');
    if (logoutBtn) {
      e.preventDefault();
      e.stopPropagation();
      window.shzConfirm('Apakah Anda yakin ingin keluar dari sistem admin?', { title: 'Konfirmasi Logout', yesText: 'YA, KELUAR', noText: 'BATAL', danger: true }).then(function(confirmed) {
        if (confirmed) {
          window.location.href = logoutBtn.href;
        }
      });
      return;
    }

    var anchor = e.target.closest('a');
    if (!anchor) return;

    var href = anchor.getAttribute('href') || '';
    var onclickStr = anchor.getAttribute('onclick') || '';

    // Check if it has delete_doc or inline confirm in onclick
    if (href.indexOf('delete_doc') !== -1 || onclickStr.indexOf('confirm(') !== -1) {
      e.preventDefault();
      e.stopPropagation();

      var msg = 'Apakah Anda yakin ingin melakukan tindakan ini?';
      if (onclickStr.indexOf("confirm('") !== -1) {
        msg = onclickStr.substring(onclickStr.indexOf("confirm('") + 9, onclickStr.lastIndexOf("')"));
      } else if (onclickStr.indexOf('confirm("') !== -1) {
        msg = onclickStr.substring(onclickStr.indexOf('confirm("') + 9, onclickStr.lastIndexOf('")'));
      }

      // Tentukan apakah aksi ini beresiko/menghapus
      var isDelete = false;
      var lowerMsg = msg.toLowerCase();
      var lowerHref = href.toLowerCase();
      if (
        lowerHref.indexOf('del') !== -1 || 
        lowerHref.indexOf('reject') !== -1 || 
        lowerHref.indexOf('cancel') !== -1 || 
        lowerHref.indexOf('reset') !== -1 || 
        lowerHref.indexOf('delete') !== -1 ||
        lowerMsg.indexOf('hapus') !== -1 ||
        lowerMsg.indexOf('batal') !== -1 ||
        lowerMsg.indexOf('tolak') !== -1
      ) {
        isDelete = true;
      }

      var confirmOpts = {
        title: isDelete ? 'Konfirmasi Hapus' : 'Konfirmasi Tindakan',
        yesText: isDelete ? 'YA, HAPUS' : 'YA, SETUJU',
        noText: 'BATAL',
        danger: isDelete
      };

      window.shzConfirm(msg, confirmOpts).then(function(confirmed) {
        if (confirmed) {
          window.location.href = anchor.href;
        }
      });
    }
  }, true);

  // ═══════════════════════════════════════════════════════════════════════════
  // GLOBAL ADMIN FORM SUBMIT INTERCEPTOR
  // ═══════════════════════════════════════════════════════════════════════════
  document.addEventListener('DOMContentLoaded', function() {
    var formConfigs = [
      {
        match: function(form) {
          return form.name === 'chngpwd' && form.querySelector('[name="password"]');
        },
        msg: 'Apakah Anda yakin ingin mengubah password administrator Anda?',
        opts: { title: 'Ubah Password', yesText: 'YA, UBAH', noText: 'BATAL', danger: true }
      },
      {
        match: function(form) {
          return form.action && form.action.indexOf('merekact') !== -1;
        },
        msg: 'Simpan data merek kendaraan baru ini ke database?',
        opts: { title: 'Tambah Merek', yesText: 'YA, SIMPAN', noText: 'BATAL' }
      },
      {
        match: function(form) {
          return form.action && form.action.indexOf('merekeditact') !== -1;
        },
        msg: 'Simpan semua perubahan pada data merek kendaraan ini?',
        opts: { title: 'Edit Merek', yesText: 'YA, UPDATE', noText: 'BATAL' }
      },
      {
        match: function(form) {
          return form.action && form.action.indexOf('tambahmobilact') !== -1;
        },
        msg: 'Simpan unit kendaraan baru ini ke dalam database fleet?',
        opts: { title: 'Tambah Mobil', yesText: 'YA, SIMPAN', noText: 'BATAL' }
      },
      {
        match: function(form) {
          return form.action && form.action.indexOf('mobileditact') !== -1;
        },
        msg: 'Simpan semua perubahan data spesifikasi kendaraan ini?',
        opts: { title: 'Update Spesifikasi', yesText: 'YA, UPDATE', noText: 'BATAL' }
      },
      {
        match: function(form) {
          return form.action && form.action.indexOf('usereditact') !== -1;
        },
        msg: 'Simpan perubahan profil dan data akun klien ini?',
        opts: { title: 'Update Klien', yesText: 'YA, SIMPAN', noText: 'BATAL' }
      },
      {
        match: function(form) {
          return form.querySelector('[name="update"]') && (form.action && form.action.indexOf('changeimage') !== -1 || window.location.pathname.indexOf('changeimage') !== -1);
        },
        msg: 'Ganti file gambar kendaraan ini dengan gambar baru yang dipilih?',
        opts: { title: 'Update Gambar', yesText: 'YA, UPDATE', noText: 'BATAL', danger: true }
      },
      {
        match: function(form) {
          return form.querySelector('[name="update_assignment"], [name="assign_fleet"]');
        },
        msg: 'Simpan/tugaskan armada dan driver untuk transaksi penyewaan ini?',
        opts: { title: 'Penugasan Armada', yesText: 'YA, SIMPAN', noText: 'BATAL' }
      },
      {
        match: function(form) {
          return form.querySelector('[name="update_maintenance"], [name="log_maintenance"]');
        },
        msg: 'Simpan catatan laporan servis/maintenance unit armada ini?',
        opts: { title: 'Catatan Maintenance', yesText: 'YA, SIMPAN', noText: 'BATAL' }
      },
      {
        match: function(form) {
          return form.querySelector('[name="verify_payment"], [name="create_invoice"], [name="update_status"]');
        },
        msg: 'Lanjutkan tindakan pembaruan status dan verifikasi keuangan penyewaan ini?',
        opts: { title: 'Proses Dokumen', yesText: 'YA, PROSES', noText: 'BATAL' }
      },
      {
        match: function(form) {
          return form.action && form.action.indexOf('sewaedit') !== -1;
        },
        msg: 'Simpan perubahan data status/detail transaksi sewa ini?',
        opts: { title: 'Update Sewa', yesText: 'YA, SIMPAN', noText: 'BATAL' }
      },
      {
        match: function(form) {
          return window.location.pathname.indexOf('manage-pages') !== -1 && form.querySelector('[name="submit"]');
        },
        msg: 'Simpan pembaruan isi teks halaman informasi sistem?',
        opts: { title: 'Update Sistem', yesText: 'YA, UPDATE', noText: 'BATAL' }
      },
      {
        match: function(form) {
          return window.location.pathname.indexOf('update-contactinfo') !== -1 && form.querySelector('[name="submit"]');
        },
        msg: 'Simpan perubahan informasi detail kontak resmi perusahaan?',
        opts: { title: 'Update Info Kontak', yesText: 'YA, SIMPAN', noText: 'BATAL' }
      },
      {
        match: function(form) {
          return window.location.pathname.indexOf('driver') !== -1 && form.querySelector('[name="submit"]');
        },
        msg: 'Simpan pembaruan besaran tarif harian pengemudi (driver)?',
        opts: { title: 'Update Tarif Driver', yesText: 'YA, SIMPAN', noText: 'BATAL' }
      }
    ];

    var skipSelectors = [
      'form[action*="search"]',
      '.search-form',
      '#filter_form'
    ];

    function shouldSkipForm(form) {
      for (var i = 0; i < skipSelectors.length; i++) {
        try { if (form.matches(skipSelectors[i])) return true; } catch(e) {}
      }
      var btn = form.querySelector('[type="submit"]');
      if (btn) {
        var txt = (btn.value || btn.textContent || '').toLowerCase();
        if (txt.indexOf('cari') !== -1 || txt.indexOf('search') !== -1 || txt.indexOf('filter') !== -1) return true;
      }
      return false;
    }

    document.querySelectorAll('form').forEach(function(form) {
      if (shouldSkipForm(form)) return;

      var config = null;
      for (var i = 0; i < formConfigs.length; i++) {
        if (formConfigs[i].match(form)) {
          config = formConfigs[i];
          break;
        }
      }

      if (!config) {
        var submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
        if (!submitBtn) return;
        var btnText = (submitBtn.value || submitBtn.textContent || '').trim();
        if (!btnText || btnText.length < 2) return;
        
        var btnLower = btnText.toLowerCase();
        if (btnLower === 'login' || btnLower === 'subscribe' || btnLower === 'filter') return;

        config = {
          msg: 'Apakah Anda yakin ingin memproses tindakan "' + btnText + '"?',
          opts: { title: 'Konfirmasi Tindakan', yesText: 'YA, LANJUTKAN', noText: 'BATAL' }
        };
      }

      form.addEventListener('submit', function(e) {
        if (form.dataset.shzConfirmed === 'true') {
          form.dataset.shzConfirmed = 'false';
          return true;
        }

        e.preventDefault();
        e.stopImmediatePropagation();

        // If form has custom validation onsubmit returning false, let's run it first
        var existingOnSubmit = form.getAttribute('onsubmit') || form.getAttribute('onSubmit');
        if (existingOnSubmit) {
          var validFnName = '';
          if (existingOnSubmit.indexOf('return ') !== -1) {
            validFnName = existingOnSubmit.replace('return ', '').replace('(this);', '').replace('();', '').trim();
          }
          if (validFnName && typeof window[validFnName] === 'function') {
            try {
              var isValid = window[validFnName](form);
              if (isValid === false) {
                return false;
              }
            } catch(err) {
              console.error("Form validation error:", err);
            }
          }
        }

        window.shzConfirm(config.msg, config.opts).then(function(confirmed) {
          if (confirmed) {
            form.dataset.shzConfirmed = 'true';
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
      }, true);
    });
  });

  // ═══════════════════════════════════════════════════════════════════════════
  // SCROLL RESTORATION ENGINE
  // ═══════════════════════════════════════════════════════════════════════════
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

<script>
document.addEventListener('DOMContentLoaded', function() {
  const toggleBtn = document.getElementById('darkModeToggle');
  if (!toggleBtn) return;
  const icon = toggleBtn.querySelector('i');
  
  function applyTheme(isDark) {
    if (isDark) {
      document.documentElement.classList.add('dark-mode');
      document.body.classList.add('dark-mode');
      if (icon) {
        icon.className = 'fa fa-sun-o';
        icon.style.color = '#fbbf24';
      }
      toggleBtn.title = "Ubah Tema Terang";
    } else {
      document.documentElement.classList.remove('dark-mode');
      document.body.classList.remove('dark-mode');
      if (icon) {
        icon.className = 'fa fa-moon-o';
        icon.style.color = '';
      }
      toggleBtn.title = "Ubah Tema Gelap";
    }
  }
  
  // Toggle on click
  toggleBtn.addEventListener('click', function(e) {
    e.preventDefault();
    const currentlyDark = document.documentElement.classList.contains('dark-mode');
    const nextDark = !currentlyDark;
    localStorage.setItem('shz_dark_mode', nextDark ? 'enabled' : 'disabled');
    applyTheme(nextDark);
  });
  
  // Set initial icon state based on active class
  applyTheme(document.documentElement.classList.contains('dark-mode'));
});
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
