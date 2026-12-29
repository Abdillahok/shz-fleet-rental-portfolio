<?php
$current_page = basename($_SERVER['PHP_SELF']);

// Define page groups for parent menus
$mobil_pages = array('merek.php', 'mobil.php', 'tambahmerek.php', 'tambahmobil.php', 'merekedit.php', 'mobiledit.php', 'penugasan.php', 'servis.php');
$sewa_pages = array('sewa.php', 'sewaview.php', 'sewaedit.php');
$b2b_pages = array('quote_requests.php', 'quote_requests_view.php');
$user_pages = array('reg-users.php', 'userview.php', 'useredit.php');
$settings_pages = array('manage-conactusquery.php', 'manage-pages.php', 'update-contactinfo.php', 'driver.php');

$is_mobil_active = in_array($current_page, $mobil_pages);
$is_sewa_active = in_array($current_page, $sewa_pages);
$is_b2b_active = in_array($current_page, $b2b_pages);
$is_user_active = in_array($current_page, $user_pages);
$is_settings_active = in_array($current_page, $settings_pages);
$is_report_active = in_array($current_page, array('laporan.php', 'laporan_cetak.php'));
?>
	<nav class="ts-sidebar">
			<!-- Sidebar Brand Profile Welcomer -->
			<div class="sidebar-brand-profile">
					<div class="brand-logo-box" style="display: flex; align-items: center; justify-content: center; background: transparent !important; box-shadow: none !important;">
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" style="height: 36px; width: 36px; display: inline-block;">
					  <path d="M12,35 C12,17 26,10 38,10 C46,10 50,15 50,15 C50,15 54,10 62,10 C74,10 88,17 88,35 C88,57 50,85 50,85 C50,85 12,57 12,35 Z" fill="#ef4444" />
					  <circle cx="50" cy="38" r="18" fill="#fbf3eb" />
					  <g fill="#fbf3eb">
						<rect x="47" y="16" width="6" height="6" transform="rotate(0, 50, 38)" />
						<rect x="47" y="16" width="6" height="6" transform="rotate(45, 50, 38)" />
						<rect x="47" y="16" width="6" height="6" transform="rotate(90, 50, 38)" />
						<rect x="47" y="16" width="6" height="6" transform="rotate(135, 50, 38)" />
						<rect x="47" y="16" width="6" height="6" transform="rotate(180, 50, 38)" />
						<rect x="47" y="16" width="6" height="6" transform="rotate(225, 50, 38)" />
						<rect x="47" y="16" width="6" height="6" transform="rotate(270, 50, 38)" />
						<rect x="47" y="16" width="6" height="6" transform="rotate(315, 50, 38)" />
					  </g>
					  <circle cx="50" cy="38" r="13" fill="#fbf3eb" />
					  <path d="M46 34 L 54 42 M 54 34 L 46 42" stroke="#ef4444" stroke-width="3" stroke-linecap="round" />
					</svg>
				</div>
				<div class="brand-profile-info">
					<span class="brand-title"><?php echo strtoupper(htmlentities($_SESSION['alogin'])); ?></span>
					<span class="brand-subtitle">Administrator</span>
				</div>
			</div>

			<ul class="ts-sidebar-menu">			
				<li class="ts-label">Main Navigation</li>
				<li class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
					<a href="dashboard.php"><i class="fa fa-dashboard"></i> Dashboard</a>
				</li>
				
				<li class="<?php echo $is_mobil_active ? 'open' : ''; ?>">
					<a href="#"><i class="fa fa-car"></i> Armada</a>
					<ul class="ts-sidebar-menu">
						<li class="<?php echo ($current_page == 'merek.php' || $current_page == 'tambahmerek.php' || $current_page == 'merekedit.php') ? 'active' : ''; ?>"><a href="merek.php">Data Merek</a></li>					  						
						<li class="<?php echo ($current_page == 'mobil.php' || $current_page == 'tambahmobil.php' || $current_page == 'mobiledit.php') ? 'active' : ''; ?>"><a href="mobil.php">Data Mobil</a></li>
						<li class="<?php echo ($current_page == 'penugasan.php') ? 'active' : ''; ?>"><a href="penugasan.php">Penugasan Armada</a></li>
						<li class="<?php echo ($current_page == 'servis.php') ? 'active' : ''; ?>"><a href="servis.php">Catatan Servis</a></li>
                    </ul>
				</li>
				
				<li class="<?php echo $is_sewa_active ? 'active' : ''; ?>">
					<a href="sewa.php"><i class="fa fa-exchange"></i> Kelola Sewa</a>
				</li>
				
				<li class="<?php echo $is_b2b_active ? 'active' : ''; ?>">
					<a href="quote_requests.php"><i class="fa fa-building"></i> Permintaan Penawaran</a>
				</li>

				<li class="<?php echo $is_user_active ? 'active' : ''; ?>">
					<a href="reg-users.php"><i class="fa fa-users"></i> Data Penyewa</a>
				</li>
				
				<li class="<?php echo $is_report_active ? 'active' : ''; ?>">
					<a href="laporan.php"><i class="fa fa-bar-chart"></i> Laporan</a>
				</li>

				<li class="ts-label">Pengaturan</li>
				<li class="<?php echo ($current_page == 'driver.php') ? 'active' : ''; ?>">
					<a href="driver.php"><i class="fa fa-money"></i> Tarif Driver</a>
				</li>
				<li class="<?php echo ($current_page == 'manage-pages.php') ? 'active' : ''; ?>">
					<a href="manage-pages.php"><i class="fa fa-gear"></i> Halaman Web</a>
				</li>
				<li class="<?php echo ($current_page == 'update-contactinfo.php') ? 'active' : ''; ?>">
					<a href="update-contactinfo.php"><i class="fa fa-info-circle"></i> Info Kontak</a>
				</li>
				<li class="<?php echo ($current_page == 'manage-conactusquery.php') ? 'active' : ''; ?>">
					<a href="manage-conactusquery.php"><i class="fa fa-envelope"></i> Pesan Masuk</a>
				</li>
			</ul>
	</nav>