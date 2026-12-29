<?php
session_start();
error_reporting(0);
include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');
if(strlen($_SESSION['alogin'])==0){	
header('location:index.php');}
else{

// ── Tab from query parameter ─────────────────────────────────────────────────
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'semua';
$valid_tabs = ['semua','persetujuan','bayar','validasi','aktif','selesai','batal'];
if (!in_array($tab, $valid_tabs)) $tab = 'semua';

// ── Quick Action Handler (unified from all sub-pages) ────────────────────────
if (isset($_POST['quick_action'])) {
    $qa_kode   = mysqli_real_escape_string($koneksidb, $_POST['qa_kode']);
    $qa_status = mysqli_real_escape_string($koneksidb, $_POST['qa_status']);

    // Fetch batch_id first
    $r_batch = mysqli_fetch_assoc(mysqli_query($koneksidb, "SELECT batch_id FROM booking WHERE kode_booking='$qa_kode'"));
    $batch_id = ($r_batch && !empty($r_batch['batch_id'])) ? $r_batch['batch_id'] : null;

    $is_approving = in_array($qa_status, ['Menunggu Persetujuan Kontrak', 'Menunggu Pembayaran', 'Menunggu Validasi Pembayaran', 'Menunggu Konfirmasi', 'Sudah Dibayar']);
    $can_approve = true;
    $conflict_err = "";

    if ($is_approving) {
        $check_query = $batch_id ? "SELECT kode_booking, id_mobil, tgl_mulai, durasi FROM booking WHERE batch_id='$batch_id'" : "SELECT kode_booking, id_mobil, tgl_mulai, durasi FROM booking WHERE kode_booking='$qa_kode'";
        $res_check = mysqli_query($koneksidb, $check_query);
        
        while ($b = mysqli_fetch_assoc($res_check)) {
            $c_code = $b['kode_booking'];
            $c_mobil = $b['id_mobil'];
            $c_mulai = $b['tgl_mulai'];
            $c_durasi = $b['durasi'];
            $c_selesai = date('Y-m-d', strtotime($c_mulai . ' +' . ($c_durasi - 1) . ' days'));
            
            // Check current status
            $status_check = mysqli_query($koneksidb, "SELECT status FROM booking WHERE kode_booking='$c_code'");
            $status_row = mysqli_fetch_assoc($status_check);
            $current_status = $status_row['status'] ?? '';
            
            if ($current_status == 'Menunggu Persetujuan') {
                // Check if dates are free directly in booking table
                $overlap = mysqli_query($koneksidb, "
                    SELECT b.kode_booking, m.nama_mobil 
                    FROM booking b 
                    JOIN mobil m ON b.id_mobil = m.id_mobil 
                    WHERE b.id_mobil = '$c_mobil' 
                    AND b.tgl_mulai <= '$c_selesai' 
                    AND b.tgl_selesai >= '$c_mulai' 
                    AND b.status NOT IN ('Cancel', 'Batal', 'Ditolak', 'Selesai', 'Menunggu Persetujuan') 
                    AND b.kode_booking != '$c_code' 
                    LIMIT 1
                ");
                if (mysqli_num_rows($overlap) > 0) {
                    $ov_row = mysqli_fetch_assoc($overlap);
                    $can_approve = false;
                    $conflict_err = "Gagal menyetujui! Unit " . $ov_row['nama_mobil'] . " sudah di-ACC untuk pemesan lain di rentang tanggal tersebut.";
                    break;
                }
            }
        }
        
        if (!$can_approve) {
            $_SESSION['flash_alert'] = $conflict_err;
            header("Location: sewa.php?tab=$tab");
            exit;
        }
    }

    if ($batch_id) {
        mysqli_query($koneksidb, "UPDATE booking SET status='$qa_status' WHERE batch_id='$batch_id'");
    } else {
        mysqli_query($koneksidb, "UPDATE booking SET status='$qa_status' WHERE kode_booking='$qa_kode'");
    }

    // Upload kontrak if provided (from persetujuan)
    if ($qa_status == 'Menunggu Persetujuan Kontrak' && isset($_FILES['qa_file']) && $_FILES['qa_file']['error'] == 0) {
        $file_ext = strtolower(pathinfo($_FILES['qa_file']['name'], PATHINFO_EXTENSION));
        if (in_array($file_ext, ['pdf','doc','docx','jpg','jpeg','png'])) {
            $new_name = "SPA_" . $qa_kode . "_" . time() . "." . $file_ext;
            if (move_uploaded_file($_FILES['qa_file']['tmp_name'], "../image/bukti/" . $new_name)) {
                if ($batch_id) {
                    mysqli_query($koneksidb, "UPDATE booking SET file_kontrak='$new_name' WHERE batch_id='$batch_id'");
                } else {
                    mysqli_query($koneksidb, "UPDATE booking SET file_kontrak='$new_name' WHERE kode_booking='$qa_kode'");
                }
            }
        }
    }

    // Sync car status for all cars in the batch
    if ($batch_id) {
        $cars_query = mysqli_query($koneksidb, "SELECT id_mobil FROM booking WHERE batch_id='$batch_id'");
        while ($car_row = mysqli_fetch_assoc($cars_query)) {
            $id_mobil = $car_row['id_mobil'];
            if ($qa_status == 'Cancel' || $qa_status == 'Batal' || $qa_status == 'Selesai') {
                mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan='available' WHERE id_mobil='$id_mobil'");
            } elseif ($qa_status == 'Sudah Dibayar') {
                mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan='booked' WHERE id_mobil='$id_mobil'");
            }
        }
    } else {
        $r = mysqli_fetch_assoc(mysqli_query($koneksidb, "SELECT id_mobil FROM booking WHERE kode_booking='$qa_kode'"));
        if ($r) {
            if ($qa_status == 'Cancel' || $qa_status == 'Batal' || $qa_status == 'Selesai') {
                mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan='available' WHERE id_mobil='{$r['id_mobil']}'");
            } elseif ($qa_status == 'Sudah Dibayar') {
                mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan='booked' WHERE id_mobil='{$r['id_mobil']}'");
            }
        }
    }

    // Determine redirect tab based on new status
    $redir_tab_map = [
        'Menunggu Persetujuan' => 'persetujuan',
        'Menunggu Persetujuan Kontrak' => 'persetujuan',
        'Menunggu Pembayaran' => 'bayar',
        'Menunggu Validasi Pembayaran' => 'validasi',
        'Menunggu Konfirmasi' => 'validasi',
        'Sudah Dibayar' => 'aktif',
        'Selesai' => 'selesai',
        'Cancel' => 'batal',
        'Batal' => 'batal',
    ];
    $redir_tab = isset($redir_tab_map[$qa_status]) ? $redir_tab_map[$qa_status] : $tab;
    header("Location: sewa.php?tab=$redir_tab&msg=updated");
    exit;
}

// ── Count Stats ───────────────────────────────────────────────────────────────
$cnt_all        = mysqli_fetch_assoc(mysqli_query($koneksidb, "SELECT COUNT(*) as c FROM booking"))['c'];
$cnt_persetujuan= mysqli_fetch_assoc(mysqli_query($koneksidb, "SELECT COUNT(*) as c FROM booking WHERE status IN ('Menunggu Persetujuan','Menunggu Persetujuan Kontrak')"))['c'];
$cnt_bayar      = mysqli_fetch_assoc(mysqli_query($koneksidb, "SELECT COUNT(*) as c FROM booking WHERE status='Menunggu Pembayaran'"))['c'];
$cnt_validasi   = mysqli_fetch_assoc(mysqli_query($koneksidb, "SELECT COUNT(*) as c FROM booking WHERE status IN ('Menunggu Validasi Pembayaran','Menunggu Konfirmasi')"))['c'];
$cnt_aktif      = mysqli_fetch_assoc(mysqli_query($koneksidb, "SELECT COUNT(*) as c FROM booking WHERE status='Sudah Dibayar'"))['c'];
$cnt_selesai    = mysqli_fetch_assoc(mysqli_query($koneksidb, "SELECT COUNT(*) as c FROM booking WHERE status='Selesai'"))['c'];
$cnt_batal      = mysqli_fetch_assoc(mysqli_query($koneksidb, "SELECT COUNT(*) as c FROM booking WHERE status IN ('Cancel','Batal')"))['c'];
$today = date('Y-m-d');
$cnt_terlambat  = mysqli_fetch_assoc(mysqli_query($koneksidb, "SELECT COUNT(*) as c FROM booking WHERE status='Sudah Dibayar' AND tgl_selesai < '$today'"))['c'];

// Build WHERE clause based on tab
$where_status = "";
switch ($tab) {
    case 'persetujuan': $where_status = "AND b.status IN ('Menunggu Persetujuan','Menunggu Persetujuan Kontrak')"; break;
    case 'bayar':       $where_status = "AND b.status = 'Menunggu Pembayaran'"; break;
    case 'validasi':    $where_status = "AND b.status IN ('Menunggu Validasi Pembayaran','Menunggu Konfirmasi')"; break;
    case 'aktif':       $where_status = "AND b.status = 'Sudah Dibayar'"; break;
    case 'selesai':     $where_status = "AND b.status = 'Selesai'"; break;
    case 'batal':       $where_status = "AND b.status IN ('Cancel','Batal')"; break;
}

$msg = isset($_GET['msg']) ? $_GET['msg'] : '';

// Tab labels & info
$tab_labels = [
    'semua' => ['label'=>'Semua', 'icon'=>'fa-list', 'count'=>$cnt_all, 'color'=>'#475569'],
    'persetujuan' => ['label'=>'Persetujuan', 'icon'=>'fa-check-square-o', 'count'=>$cnt_persetujuan, 'color'=>'#d97706'],
    'bayar' => ['label'=>'Menunggu Bayar', 'icon'=>'fa-credit-card', 'count'=>$cnt_bayar, 'color'=>'#9d174d'],
    'validasi' => ['label'=>'Validasi Bayar', 'icon'=>'fa-search', 'count'=>$cnt_validasi, 'color'=>'#075985'],
    'aktif' => ['label'=>'Sedang Disewa', 'icon'=>'fa-car', 'count'=>$cnt_aktif, 'color'=>'#15803d'],
    'selesai' => ['label'=>'Selesai', 'icon'=>'fa-check-circle', 'count'=>$cnt_selesai, 'color'=>'#6b7280'],
    'batal' => ['label'=>'Batal', 'icon'=>'fa-ban', 'count'=>$cnt_batal, 'color'=>'#dc2626'],
];
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1">
	<title>Rental Mobil | Admin — Kelola Sewa</title>
	<link rel="stylesheet" href="css/font-awesome.min.css">
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="css/dataTables.bootstrap.min.css">
	<link rel="stylesheet" href="css/style.css">
	<style>
		/* ── Stat Cards ─────────────────────────────────── */
		.sewa-stat-row { display:flex; gap:14px; margin-bottom:28px; flex-wrap:wrap; }
		.sewa-stat-card { flex:1; min-width:130px; background:#fff; border-radius:12px; border:1px solid #e8e1da; padding:16px 18px; display:flex; align-items:center; gap:14px; box-shadow:0 2px 8px rgba(140,67,12,.04); transition: transform .2s, box-shadow .2s; }
		.sewa-stat-card:hover { transform:translateY(-3px); box-shadow:0 6px 20px rgba(140,67,12,.08); }
		.sewa-stat-icon { width:44px; height:44px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0; }
		.sewa-stat-icon.blue    { background:#eff6ff; color:#2563eb; }
		.sewa-stat-icon.green   { background:#f0fdf4; color:#15803d; }
		.sewa-stat-icon.amber   { background:#fefce8; color:#d97706; }
		.sewa-stat-icon.teal    { background:#f0fdfa; color:#0d9488; }
		.sewa-stat-icon.red     { background:#fef2f2; color:#dc2626; }
		.sewa-stat-label { font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.8px; color:#8c7f76; }
		.sewa-stat-num   { font-size:1.8rem; font-weight:700; color:#231815; line-height:1; margin-top:3px; }

		.page-header-row { display:flex; align-items:center; justify-content:space-between; margin-bottom:22px; flex-wrap:wrap; gap:12px; }
		.page-header-title { font-size:1.75rem; font-weight:700; color:#231815; margin:0; }
		.page-header-title span { color:#8c430c; }
		.page-header-sub { font-size:.9rem; color:#8c7f76; margin-top:4px; }

		/* ── Tab Navigation ─────────────────────────────── */
		.tab-nav { display:flex; gap:4px; margin-bottom:0; padding:12px 20px 0; background:#fff; border-radius:14px 14px 0 0; border:1px solid #e8e1da; border-bottom:none; flex-wrap:wrap; }
		.tab-link { display:inline-flex; align-items:center; gap:6px; padding:10px 16px; font-size:.83rem; font-weight:600; color:#8c7f76; text-decoration:none; border-bottom:3px solid transparent; transition:all .2s; white-space:nowrap; }
		.tab-link:hover { color:#8c430c; background:#fdfbf9; }
		.tab-link.active { color:#8c430c; border-bottom-color:#8c430c; font-weight:700; }
		.tab-badge { display:inline-flex; align-items:center; justify-content:center; min-width:20px; height:20px; padding:0 6px; border-radius:10px; font-size:.7rem; font-weight:700; }
		.tab-link.active .tab-badge { background:#8c430c; color:#fff; }
		.tab-link:not(.active) .tab-badge { background:#f0e9e2; color:#8c7f76; }
		.tab-alert .tab-badge { background:#dc2626 !important; color:#fff !important; animation: pulse 2s infinite; }
		@keyframes pulse { 0%,100%{opacity:1;} 50%{opacity:.6;} }

		/* ── Status badges ─────────────────────────────── */
		.status-badge { display:inline-block; padding:3px 9px; border-radius:20px; font-size:.7rem; font-weight:700; letter-spacing:.4px; white-space:nowrap; }
		.badge-menunggu   { background:#fef3c7; color:#92400e; border:1px solid #fde68a; }
		.badge-kontrak    { background:#dbeafe; color:#1e40af; border:1px solid #bfdbfe; }
		.badge-bayar      { background:#fce7f3; color:#9d174d; border:1px solid #fbcfe8; }
		.badge-validasi   { background:#e0f2fe; color:#075985; border:1px solid #bae6fd; }
		.badge-lunas      { background:#d1fae5; color:#065f46; border:1px solid #a7f3d0; }
		.badge-selesai    { background:#f3f4f6; color:#374151; border:1px solid #d1d5db; }
		.badge-cancel     { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }

		/* ── Countdown pills ─────────────────────────────── */
		.cd-pill { display:inline-flex; align-items:center; gap:5px; padding:3px 9px; border-radius:20px; font-size:.7rem; font-weight:700; }
		.cd-active  { background:#d1fae5; color:#065f46; }
		.cd-warn    { background:#fef3c7; color:#92400e; }
		.cd-late    { background:#fee2e2; color:#991b1b; }
		.cd-idle    { background:#f3f4f6; color:#6b7280; }

		/* ── Table ─────────────────────────────── */
		.sewa-table-wrap { background:#fff; border:1px solid #e8e1da; border-top:none; border-radius:0 0 14px 14px; overflow:hidden; }
		.sewa-table { margin-bottom:0; }
		.sewa-table thead tr { background:#fbf3eb; }
		.sewa-table thead th { font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.7px; color:#8c7f76; padding:12px 10px; border-bottom:2px solid #ebdcd0 !important; white-space:nowrap; }
		.sewa-table tbody td { padding:11px 10px; vertical-align:middle; font-size:.88rem; }
		.sewa-table tbody tr:hover { background:#fdfbf9; }
		.sewa-table tbody tr { border-bottom:1px solid #f0e9e2; }

		/* ── Buttons ─────────────────────────────── */
		.btn-action { display:inline-flex; align-items:center; gap:4px; padding:4px 9px; border-radius:6px; font-size:.74rem; font-weight:600; border:none; cursor:pointer; transition:all .2s; text-decoration:none; }
		.btn-detail { background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; }
		.btn-detail:hover { background:#e2e8f0; color:#1e293b; }
		.btn-print  { background:#fff7ed; color:#c2410c; border:1px solid #fed7aa; }
		.btn-print:hover { background:#fed7aa; color:#9a3412; }
		.btn-edit-full { background:#fef2f2; color:#991b1b; border:1px solid #fca5a5; }
		.btn-edit-full:hover { background:#fca5a5; }
		.btn-approve { background:#d1fae5; color:#065f46; border:1px solid #a7f3d0; }
		.btn-approve:hover { background:#a7f3d0; }
		.btn-reject  { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }
		.btn-reject:hover { background:#fca5a5; }
		.btn-validate { background:#dbeafe; color:#1e40af; border:1px solid #bfdbfe; }
		.btn-validate:hover { background:#bfdbfe; }
		.btn-return { background:#f0fdfa; color:#115e59; border:1px solid #99f6e4; }
		.btn-return:hover { background:#99f6e4; }
		.action-group { display:flex; gap:4px; flex-wrap:wrap; }

		.kode-sewa { font-weight:700; color:#8c430c; font-family:monospace; font-size:.85rem; }
		.penyewa-sub { font-size:.74rem; color:#8c7f76; }
		.modal-content { border-radius:14px; border:none; }
		.modal-header  { background:#fbf3eb; border-radius:14px 14px 0 0; border-bottom:1px solid #ebdcd0; }
		.msg-toast { position:fixed; top:80px; right:20px; z-index:9999; padding:12px 24px; border-radius:10px; font-weight:600; font-size:.88rem; background:#d1fae5; color:#065f46; border:1px solid #a7f3d0; box-shadow:0 8px 24px rgba(0,0,0,.1); animation:slideIn .3s ease; }
		@keyframes slideIn { from{transform:translateX(100px);opacity:0;} to{transform:translateX(0);opacity:1;} }
	</style>
</head>
<body>
<?php include('includes/header.php');?>
<div class="ts-main-content">
	<?php include('includes/leftbar.php');?>
	<div class="content-wrapper">
		<div class="container-fluid">

		<?php if($msg == 'updated'): ?>
		<div class="msg-toast" id="msgToast"><i class="fa fa-check-circle"></i> Status berhasil diperbarui!</div>
		<?php endif; ?>

		<!-- Page Header -->
		<div class="page-header-row">
			<div>
				<h1 class="page-header-title">Kelola — <span>Data Sewa</span></h1>
				<div class="page-header-sub">Semua transaksi penyewaan kendaraan dalam satu halaman</div>
			</div>
		</div>

		<!-- Stat Cards -->
		<div class="sewa-stat-row">
			<div class="sewa-stat-card">
				<div class="sewa-stat-icon blue"><i class="fa fa-list"></i></div>
				<div><div class="sewa-stat-label">Total Booking</div><div class="sewa-stat-num"><?php echo $cnt_all; ?></div></div>
			</div>
			<div class="sewa-stat-card">
				<div class="sewa-stat-icon amber"><i class="fa fa-clock-o"></i></div>
				<div><div class="sewa-stat-label">Perlu Tindakan</div><div class="sewa-stat-num"><?php echo $cnt_persetujuan + $cnt_validasi; ?></div></div>
			</div>
			<div class="sewa-stat-card">
				<div class="sewa-stat-icon green"><i class="fa fa-car"></i></div>
				<div><div class="sewa-stat-label">Sedang Disewa</div><div class="sewa-stat-num"><?php echo $cnt_aktif; ?></div></div>
			</div>
			<div class="sewa-stat-card">
				<div class="sewa-stat-icon teal"><i class="fa fa-check-circle"></i></div>
				<div><div class="sewa-stat-label">Selesai</div><div class="sewa-stat-num"><?php echo $cnt_selesai; ?></div></div>
			</div>
			<?php if($cnt_terlambat > 0): ?>
			<div class="sewa-stat-card" style="border-color:#fca5a5;">
				<div class="sewa-stat-icon red"><i class="fa fa-exclamation-triangle"></i></div>
				<div><div class="sewa-stat-label">Terlambat Kembali</div><div class="sewa-stat-num" style="color:#dc2626;"><?php echo $cnt_terlambat; ?></div></div>
			</div>
			<?php endif; ?>
		</div>

		<!-- Tab Navigation -->
		<div class="tab-nav">
			<?php foreach($tab_labels as $key => $t): 
				$is_active = ($tab == $key);
				$alert_class = (!$is_active && $t['count'] > 0 && in_array($key, ['persetujuan','validasi'])) ? 'tab-alert' : '';
			?>
			<a href="sewa.php?tab=<?php echo $key; ?>" class="tab-link <?php echo $is_active ? 'active' : ''; ?> <?php echo $alert_class; ?>">
				<i class="fa <?php echo $t['icon']; ?>"></i>
				<?php echo $t['label']; ?>
				<span class="tab-badge"><?php echo $t['count']; ?></span>
			</a>
			<?php endforeach; ?>
		</div>

		<!-- Table -->
		<div class="sewa-table-wrap">
			<div style="overflow-x:auto;">
			<table id="zctb" class="table sewa-table" cellspacing="0" width="100%">
				<thead>
					<tr>
						<th>No</th>
						<th>Kode Sewa</th>
						<th>Kendaraan</th>
						<th style="text-align: center;">Unit</th>
						<th>Penyewa</th>
						<th>Tgl. Mulai</th>
						<th>Tgl. Selesai</th>
						<th>Total</th>
						<th>Keterangan</th>
						<th>Status</th>
						<th>Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php
				$i=0;
				$sqlsewa = "
					SELECT b.batch_id, 
						   MAX(b.kode_booking) as kode_booking,
						   MAX(b.tgl_booking) as tgl_booking,
						   MAX(b.tgl_mulai) as tgl_mulai,
						   MAX(b.tgl_selesai) as tgl_selesai,
						   MAX(b.durasi) as durasi,
						   MAX(b.status) as status,
						   MAX(b.catatan) as catatan,
						   MAX(users.nama_user) as nama_user,
						   MAX(cp.nama_perusahaan) as nama_perusahaan,
						   COUNT(b.id_mobil) as total_units,
						   SUM(((b.durasi / 30) * mobil.harga) + b.driver + b.mob_demob) as grand_total,
						   GROUP_CONCAT(DISTINCT CONCAT(UPPER(SUBSTRING_INDEX(mobil.nama_mobil, ' ', 1)), ' (', mobil.nopol, ')') SEPARATOR '|') as nama_mobil_nopol
					FROM booking b
					INNER JOIN mobil ON b.id_mobil=mobil.id_mobil
					INNER JOIN users ON users.email=b.email
					LEFT JOIN corporate_profiles cp ON b.id_corporate=cp.id_corporate
					WHERE 1=1 $where_status
					GROUP BY IFNULL(b.batch_id, b.kode_booking)
					ORDER BY MAX(b.kode_booking) DESC
				";
				$querysewa = mysqli_query($koneksidb,$sqlsewa);
				$today_str = date('Y-m-d');
				while ($result = mysqli_fetch_array($querysewa)):
					$total = $result['grand_total'];
					$i++;
					$stt = $result['status'];

					// Status badge
					$badge_map = [
						'Menunggu Persetujuan'          => 'badge-menunggu',
						'Menunggu Persetujuan Kontrak'  => 'badge-kontrak',
						'Menunggu Pembayaran'           => 'badge-bayar',
						'Menunggu Validasi Pembayaran'  => 'badge-validasi',
						'Menunggu Konfirmasi'           => 'badge-validasi',
						'Sudah Dibayar'                 => 'badge-lunas',
						'Selesai'                       => 'badge-selesai',
						'Cancel'                        => 'badge-cancel',
						'Batal'                         => 'badge-cancel',
					];
					$badge_class = isset($badge_map[$stt]) ? $badge_map[$stt] : 'badge-idle';

					// Countdown / info
					$cd_html = '';
					$today_dt    = new DateTime($today_str);
					$tgl_selesai = new DateTime($result['tgl_selesai']);
					$tgl_mulai   = new DateTime($result['tgl_mulai']);

					$is_overdue = false;
					if (in_array($stt, ['Sudah Dibayar', 'Aktif', 'Dibayar Sebagian'])) {
						if ($today_dt < $tgl_mulai) {
							$diff = $today_dt->diff($tgl_mulai);
							$cd_html = '<span class="cd-pill cd-warn"><i class="fa fa-calendar-plus-o"></i> DIPESAN (dlm '.$diff->days.' hr)</span>';
						} elseif ($today_dt > $tgl_selesai) {
							$diff = $tgl_selesai->diff($today_dt);
							$is_overdue = true;
							$cd_html = '<span class="cd-pill cd-late" style="background:#dc2626; color:#fff; font-weight:bold;"><i class="fa fa-exclamation-triangle"></i> TERLAMBAT '.$diff->days.' hr</span>';
							$cd_html .= '<div style="font-size: 10px; color: #dc2626; font-weight: bold; margin-top: 4px; line-height: 1.2;"><i class="fa fa-warning"></i> Mobil telah melewati masa sewa!</div>';
						} elseif ($today_dt == $tgl_selesai) {
							$cd_html = '<span class="cd-pill cd-warn"><i class="fa fa-calendar"></i> HARI INI TERAKHIR</span>';
						} else {
							$diff = $today_dt->diff($tgl_selesai);
							if ($diff->days <= 7) {
								$cd_html = '<span class="cd-pill cd-warn"><i class="fa fa-exclamation-triangle"></i> SISA '.$diff->days.' hari</span>';
							} else {
								$cd_html = '<span class="cd-pill cd-active"><i class="fa fa-clock-o"></i> SISA '.$diff->days.' hari</span>';
							}
						}
					} elseif ($stt == 'Selesai') {
						$cd_html = '<span class="cd-pill cd-idle"><i class="fa fa-check"></i> Telah Kembali</span>';
					} elseif (in_array($stt, ['Cancel','Batal'])) {
						$cd_html = '<span class="cd-pill cd-idle"><i class="fa fa-ban"></i> Dibatalkan</span>';
						if (!empty($result['catatan'])) {
							$cd_html .= '<div style="font-size: 11px; color: #dc2626; font-weight: 700; margin-top: 4px;">' . htmlentities($result['catatan']) . '</div>';
						}
					} elseif ($stt == 'Menunggu Persetujuan') {
						$cd_html = '<span class="cd-pill cd-warn"><i class="fa fa-clock-o"></i> Perlu Persetujuan</span>';
					} elseif ($stt == 'Menunggu Persetujuan Kontrak') {
						$cd_html = '<span class="cd-pill cd-warn"><i class="fa fa-file-text-o"></i> Tinjau Kontrak</span>';
					} elseif ($stt == 'Menunggu Pembayaran') {
						$cd_html = '<span class="cd-pill cd-warn"><i class="fa fa-credit-card"></i> Belum Bayar</span>';
					} elseif (in_array($stt, ['Menunggu Validasi Pembayaran','Menunggu Konfirmasi'])) {
						$cd_html = '<span class="cd-pill cd-active"><i class="fa fa-search"></i> Validasi Bayar</span>';
					} else {
						$cd_html = '<span class="cd-pill cd-idle">—</span>';
					}

					// Quick action buttons based on status
					$quick_btns = '';
					if ($stt == 'Menunggu Persetujuan') {
						$quick_btns .= '<form method="post" style="display:inline;" enctype="multipart/form-data">
							<input type="hidden" name="quick_action" value="1">
							<input type="hidden" name="qa_kode" value="'.$result['kode_booking'].'">
							<input type="hidden" name="qa_status" value="Menunggu Persetujuan Kontrak">
							<button type="submit" class="btn-action btn-approve" title="Setujui & Kirim Kontrak"><i class="fa fa-check"></i> Setujui</button>
						</form>';
						$quick_btns .= '<form method="post" style="display:inline;" onsubmit="return confirm(\'Yakin batalkan booking ini?\')">
							<input type="hidden" name="quick_action" value="1">
							<input type="hidden" name="qa_kode" value="'.$result['kode_booking'].'">
							<input type="hidden" name="qa_status" value="Cancel">
							<button type="submit" class="btn-action btn-reject" title="Tolak"><i class="fa fa-times"></i></button>
						</form>';
					} elseif (in_array($stt, ['Menunggu Validasi Pembayaran','Menunggu Konfirmasi'])) {
						$quick_btns .= '<form method="post" style="display:inline;">
							<input type="hidden" name="quick_action" value="1">
							<input type="hidden" name="qa_kode" value="'.$result['kode_booking'].'">
							<input type="hidden" name="qa_status" value="Sudah Dibayar">
							<button type="submit" class="btn-action btn-validate" title="Validasi Pembayaran"><i class="fa fa-check"></i> Valid</button>
						</form>';
						$quick_btns .= '<form method="post" style="display:inline;">
							<input type="hidden" name="quick_action" value="1">
							<input type="hidden" name="qa_kode" value="'.$result['kode_booking'].'">
							<input type="hidden" name="qa_status" value="Menunggu Pembayaran">
							<button type="submit" class="btn-action btn-reject" title="Tolak Bukti Bayar"><i class="fa fa-times"></i></button>
						</form>';
					} elseif ($stt == 'Sudah Dibayar') {
						$quick_btns .= '<form method="post" style="display:inline;" onsubmit="return confirm(\'Konfirmasi mobil sudah dikembalikan?\')">
							<input type="hidden" name="quick_action" value="1">
							<input type="hidden" name="qa_kode" value="'.$result['kode_booking'].'">
							<input type="hidden" name="qa_status" value="Selesai">
							<button type="submit" class="btn-action btn-return" title="Tandai Kembali"><i class="fa fa-undo"></i> Kembali</button>
						</form>';
					}
				?>
					<tr <?php if ($is_overdue) { echo 'style="background-color: #fef2f2 !important; border-left: 4px solid #dc2626;"'; } ?>>
						<td style="color:#8c7f76; font-size:.8rem;"><?php echo $i; ?></td>
						<td>
							<span class="kode-sewa">
								<?php echo !empty($result['batch_id']) ? htmlentities($result['batch_id']) : htmlentities($result['kode_booking']); ?>
							</span>
							<?php if(!empty($result['batch_id'])): ?>
							<div style="font-size: 9px; color: #8c7f76; font-weight: 700; text-transform: uppercase; margin-top: 2px; letter-spacing: 0.3px;"><i class="fa fa-shopping-cart"></i> TRX BATCH</div>
							<?php endif; ?>
						</td>
						<td>
							<div style="display: flex; flex-direction: column; gap: 4px;">
								<?php 
								$vehicles = explode('|', $result['nama_mobil_nopol']);
								foreach($vehicles as $v) {
									echo '<div style="font-weight:600; color:#231815; font-size:.82rem; background: #f8fafc; border: 1px solid #e2e8f0; padding: 3px 8px; border-radius: 6px; white-space: nowrap; display: inline-block; width: fit-content;">' . htmlentities($v) . '</div>';
								}
								?>
							</div>
						</td>
						<td style="text-align: center; font-weight: 700; color: #8c430c;">
							<span style="display:inline-block; padding:3px 9px; background:#fbf3eb; border:1px solid #ebdcd0; border-radius:12px; font-size:.82rem;">
								<?php echo intval($result['total_units']); ?> Unit
							</span>
						</td>
						<td>
							<div>
								<a href="#myModal" data-toggle="modal" data-load-id="<?php echo $result['email']; ?>" data-remote-target="#myModal .modal-body" style="font-weight:600; color:#231815;">
									<?php echo !empty($result['nama_perusahaan']) ? htmlentities($result['nama_perusahaan']) : htmlentities($result['nama_user']); ?>
								</a>
							</div>
							<?php if(!empty($result['nama_perusahaan'])): ?>
							<div class="penyewa-sub"><i class="fa fa-user"></i> PIC: <?php echo htmlentities($result['nama_user']); ?></div>
							<?php endif; ?>
						</td>
						<td style="white-space:nowrap; font-size:.82rem;"><?php echo IndonesiaTgl($result['tgl_mulai']); ?></td>
						<td style="white-space:nowrap; font-size:.82rem;"><?php echo IndonesiaTgl($result['tgl_selesai']); ?></td>
						<td style="font-weight:600; white-space:nowrap; font-size:.85rem;"><?php echo format_rupiah($total); ?></td>
						<td><?php echo $cd_html; ?></td>
						<td><span class="status-badge <?php echo $badge_class; ?>"><?php echo htmlentities($stt); ?></span></td>
						<td>
							<div class="action-group">
								<a href="sewaedit.php?id=<?php echo $result['kode_booking']; ?>" class="btn-action btn-edit-full" title="Edit Detail" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; padding: 0;">
									<i class="fa fa-pencil"></i>
								</a>
								<a href="sewadel.php?id=<?php echo $result['kode_booking']; ?>&tab=<?php echo $tab; ?>" class="btn-action btn-reject" title="Hapus Data" onclick="return confirm('Apakah Anda yakin ingin menghapus seluruh data sewa <?php echo $result['kode_booking']; ?> ini? Tindakan ini tidak dapat dibatalkan.');" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; padding: 0;">
									<i class="fa fa-trash"></i>
								</a>
							</div>
						</td>
					</tr>
				<?php endwhile; ?>
				</tbody>
			</table>
			</div>
		</div>

		</div>
	</div>
</div>

<!-- Detail Modal -->
<div class="modal fade bs-example-modal" id="myModal" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-body"><p>Loading...</p></div>
		</div>
	</div>
</div>

<script src="js/jquery.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/jquery.dataTables.min.js"></script>
<script src="js/dataTables.bootstrap.min.js"></script>
<script src="js/main.js"></script>
<script>
	$(document).ready(function() {
		$('#zctb').DataTable({
			destroy: true,
			responsive: true,
			order: [[1, 'desc']],
			language: { search: "Cari:", lengthMenu: "Tampilkan _MENU_ data", info: "Data _START_–_END_ dari _TOTAL_", paginate: { next:"Berikut", previous:"Sebelum" }, zeroRecords: "Tidak ada data." }
		});

		// Auto-hide toast
		setTimeout(function(){ $('#msgToast').fadeOut(); }, 3000);
	});
	$('[data-load-code]').on('click', function(e) {
		e.preventDefault();
		var code = $(this).data('load-code');
		if (code) { $($(this).data('remote-target')).load('sewaview.php?code=' + code); }
	});
	$('[data-load-id]').on('click', function(e) {
		e.preventDefault();
		var code = $(this).data('load-id');
		if (code) { $($(this).data('remote-target')).load('userview.php?code=' + code); }
	});
</script>
</body>
</html>
<?php } ?>