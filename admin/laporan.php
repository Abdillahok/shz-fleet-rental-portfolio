<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');

if(strlen($_SESSION['alogin'])==0) {	
    header('location:index.php');
    exit;
}
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1">
	<title>Rental Mobil | Admin Laporan Transaksi</title>

	<!-- Font awesome -->
	<link rel="stylesheet" href="css/font-awesome.min.css">
	<!-- Sandstone Bootstrap CSS -->
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<!-- Bootstrap Datatables -->
	<link rel="stylesheet" href="css/dataTables.bootstrap.min.css">
	<!-- Admin Style -->
	<link rel="stylesheet" href="css/style.css">
	<link rel="stylesheet" href="css/responsive.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,600,700,800" rel="stylesheet">

	<style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
        }
        
        .content-wrapper {
            padding: 30px 20px;
            background-color: #f8fafc;
        }

        .page-title {
            font-size: 1.85rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 5px;
            letter-spacing: -0.5px;
        }

        .page-subtitle {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 25px;
        }

        /* ── Filter Card ── */
        .filter-card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .form-label {
            font-weight: 600;
            color: #475569;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            display: block;
        }

        .form-control-modern {
            height: 44px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            padding: 10px 14px;
            font-size: 0.88rem;
            background-color: #fff;
            color: #0f172a;
            width: 100%;
            transition: all 0.2s ease;
            box-shadow: inset 0 1px 2px rgba(0,0,0,0.02);
        }

        .form-control-modern:focus {
            border-color: #8c430c;
            outline: none;
            box-shadow: 0 0 0 3px rgba(140, 67, 12, 0.15);
        }

        .btn-modern {
            height: 44px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 10px 24px;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
        }

        .btn-modern-primary {
            background-color: #8c430c;
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(140, 67, 12, 0.2);
        }

        .btn-modern-primary:hover {
            background-color: #70350a;
            color: #ffffff;
            transform: translateY(-1px);
        }

        .btn-modern-export {
            background-color: #10b981;
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.2);
        }

        .btn-modern-export:hover {
            background-color: #059669;
            color: #ffffff;
            transform: translateY(-1px);
            text-decoration: none;
        }

        .btn-modern-pdf {
            background-color: #ef4444;
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.2);
        }

        .btn-modern-pdf:hover {
            background-color: #dc2626;
            color: #ffffff;
            transform: translateY(-1px);
            text-decoration: none;
        }

        /* ── KPI Cards ── */
        .kpi-row {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .kpi-card {
            flex: 1;
            min-width: 190px;
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
            overflow: hidden;
        }

        .kpi-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
        }

        .kpi-card-all::before { background-color: #64748b; }
        .kpi-card-unit::before { background-color: #3b82f6; }
        .kpi-card-lunas::before { background-color: #10b981; }
        .kpi-card-belum::before { background-color: #f59e0b; }
        .kpi-card-income::before { background-color: #8c430c; }

        .kpi-icon {
            width: 46px;
            height: 46px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .kpi-icon.all { background: #f1f5f9; color: #475569; }
        .kpi-icon.unit { background: #eff6ff; color: #1d4ed8; }
        .kpi-icon.lunas { background: #ecfdf5; color: #047857; }
        .kpi-icon.belum { background: #fffbeb; color: #b45309; }
        .kpi-icon.income { background: #fff7ed; color: #8c430c; }

        .kpi-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .kpi-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
            margin-top: 2px;
        }

        /* ── Report Table Card ── */
        .report-card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .report-header {
            padding: 20px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }

        .report-title-text {
            font-size: 1.05rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }

        /* ── Table Styling ── */
        .table-responsive-modern {
            overflow-x: auto;
            width: 100%;
        }

        .table-modern {
            width: 100%;
            margin-bottom: 0;
            border-collapse: collapse;
        }

        .table-modern thead tr {
            background-color: #f8fafc;
            border-bottom: 2px solid #e2e8f0;
        }

        .table-modern thead th {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #475569;
            padding: 14px 12px;
            border: none;
            white-space: nowrap;
            text-align: center;
        }

        .table-modern tbody td {
            font-size: 0.82rem;
            color: #334155;
            padding: 12px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .table-modern tbody tr:hover {
            background-color: #f8fafc;
        }

        .table-modern tfoot tr {
            background-color: #f8fafc;
            border-top: 2px solid #e2e8f0;
            font-weight: 700;
        }

        .table-modern tfoot td {
            padding: 14px 12px;
            font-size: 0.85rem;
            color: #0f172a;
        }

        /* ── Badges ── */
        .badge-modern {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            text-align: center;
            border: 1px solid transparent;
        }

        .badge-success-modern { background-color: #d1fae5; color: #065f46; border-color: #a7f3d0; }
        .badge-info-modern { background-color: #dbeafe; color: #1e40af; border-color: #bfdbfe; }
        .badge-warning-modern { background-color: #fef3c7; color: #92400e; border-color: #fde68a; }
        .badge-danger-modern { background-color: #fee2e2; color: #991b1b; border-color: #fca5a5; }

        .search-container {
            position: relative;
            max-width: 320px;
            width: 100%;
        }

        .search-icon {
            position: absolute;
            top: 50%;
            left: 14px;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.9rem;
        }

        .search-input {
            padding-left: 38px !important;
        }
        select.form-control-modern {
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px;
            padding-right: 40px;
            cursor: pointer;
        }
	</style>
    
    <script type="text/javascript">
    function valid() {
        var start = document.laporan.awal.value;
        var end = document.laporan.akhir.value;
        if(start && end && end < start) {
            alert("Tanggal akhir sewa harus lebih besar atau sama dengan tanggal awal!");
            return false;
        }
        return true;
    }
    </script>
</head>

<body>
	<?php include('includes/header.php');?>

	<div class="ts-main-content">
		<?php include('includes/leftbar.php');?>
		<div class="content-wrapper">
			<div class="container-fluid">
                
                <div>
                    <h1 class="page-title">Laporan Transaksi</h1>
                    <div class="page-subtitle">Sistem Filter & Analisis Pendapatan Transaksi Penyewaan Armada</div>
                </div>

                <?php
                // Fetch list of active vehicles for the filter dropdown
                $sql_cars = "SELECT id_mobil, nama_mobil, nopol FROM mobil ORDER BY nama_mobil ASC";
                $query_cars = mysqli_query($koneksidb, $sql_cars);
                $list_cars = [];
                if ($query_cars) {
                    while ($car = mysqli_fetch_assoc($query_cars)) {
                        $list_cars[] = $car;
                    }
                }

                // Read filters
                $f_jenis_sewa = $_GET['jenis_sewa'] ?? 'all';
                $f_status_bayar = $_GET['status_bayar'] ?? 'all';
                $f_status_booking = $_GET['status_booking'] ?? 'all';
                $f_id_mobil = $_GET['id_mobil'] ?? 'all';
                ?>

                <!-- ── Filters Card ── -->
                <div class="filter-card">
                    <form method="get" name="laporan" onSubmit="return valid();"> 
                        <div class="row">
                            <!-- Row 1 -->
                            <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 15px;">
                                <label class="form-label">Tanggal Awal Booking</label>
                                <input type="date" class="form-control-modern" name="awal" value="<?php echo isset($_GET['awal']) ? htmlspecialchars($_GET['awal']) : ''; ?>" required>
                            </div>
                            <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 15px;">
                                <label class="form-label">Tanggal Akhir Booking</label>
                                <input type="date" class="form-control-modern" name="akhir" value="<?php echo isset($_GET['akhir']) ? htmlspecialchars($_GET['akhir']) : ''; ?>" required>
                            </div>
                            <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 15px;">
                                <label class="form-label">Tipe Konsumen</label>
                                <select class="form-control-modern" name="jenis_sewa">
                                    <option value="all" <?php echo $f_jenis_sewa === 'all' ? 'selected' : ''; ?>>Semua Tipe</option>
                                    <option value="perusahaan" <?php echo $f_jenis_sewa === 'perusahaan' ? 'selected' : ''; ?>>PERUSAHAAN (B2B)</option>
                                    <option value="perorangan" <?php echo $f_jenis_sewa === 'perorangan' ? 'selected' : ''; ?>>PERORANGAN (B2C)</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 15px;">
                                <label class="form-label">Status Pembayaran</label>
                                <select class="form-control-modern" name="status_bayar">
                                    <option value="all" <?php echo $f_status_bayar === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                                    <option value="Lunas" <?php echo $f_status_bayar === 'Lunas' ? 'selected' : ''; ?>>Lunas</option>
                                    <option value="Belum Lunas" <?php echo $f_status_bayar === 'Belum Lunas' ? 'selected' : ''; ?>>Belum Lunas</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <!-- Row 2 -->
                            <div class="col-md-4 col-sm-6 col-xs-12" style="margin-bottom: 15px;">
                                <label class="form-label">Status Booking</label>
                                <select class="form-control-modern" name="status_booking">
                                    <option value="all" <?php echo $f_status_booking === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                                    <option value="Menunggu Pembayaran" <?php echo $f_status_booking === 'Menunggu Pembayaran' ? 'selected' : ''; ?>>Menunggu Pembayaran</option>
                                    <option value="Aktif" <?php echo $f_status_booking === 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
                                    <option value="Selesai" <?php echo $f_status_booking === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                                    <option value="Dibatalkan" <?php echo $f_status_booking === 'Dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                                </select>
                            </div>
                            <div class="col-md-4 col-sm-6 col-xs-12" style="margin-bottom: 15px;">
                                <label class="form-label">Pilih Kendaraan</label>
                                <select class="form-control-modern" name="id_mobil">
                                    <option value="all" <?php echo $f_id_mobil === 'all' ? 'selected' : ''; ?>>Semua Kendaraan</option>
                                    <?php foreach ($list_cars as $car): ?>
                                        <option value="<?php echo $car['id_mobil']; ?>" <?php echo $f_id_mobil == $car['id_mobil'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($car['nama_mobil'] . " (" . $car['nopol'] . ")"); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 col-sm-12 col-xs-12" style="margin-bottom: 15px; display: flex; align-items: flex-end; gap: 10px;">
                                <button type="submit" name="submit" value="1" class="btn-modern btn-modern-primary" style="flex: 1;">
                                    <i class="fa fa-filter"></i> Filter
                                </button>
                                <?php if(isset($_GET['awal']) && isset($_GET['akhir'])): ?>
                                    <a href="laporan.php" class="btn-modern" style="background-color: #cbd5e1; color: #334155; text-decoration: none;">Reset</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>

                <?php
                if (isset($_GET['awal']) && isset($_GET['akhir'])) {
                    $mulai = $_GET['awal'];
                    $selesai = $_GET['akhir'];

                    // SQL statement using explicit joins to build report data
                    $sqlsewa = "
                        SELECT b.*, 
                               m.nama_mobil, m.harga as harga_mobil, m.nopol, m.tahun, 
                               mk.nama_merek, 
                               u.nama_user, 
                               cp.nama_perusahaan,
                               fa.location_terakhir
                        FROM booking b
                        INNER JOIN mobil m ON b.id_mobil = m.id_mobil
                        INNER JOIN merek mk ON m.id_merek = mk.id_merek
                        INNER JOIN users u ON b.email = u.email
                        LEFT JOIN corporate_profiles cp ON b.id_corporate = cp.id_corporate
                        LEFT JOIN fleet_assignments fa ON (b.id_mobil = fa.id_mobil AND b.id_corporate = fa.id_corporate AND fa.status_assignment = 'active')
                        WHERE b.tgl_booking BETWEEN ? AND ?
                        ORDER BY b.tgl_booking DESC, b.kode_booking DESC
                    ";
                    
                    $stmt = $koneksidb->prepare($sqlsewa);
                    $stmt->bind_param("ss", $mulai, $selesai);
                    $stmt->execute();
                    $querysewa = $stmt->get_result();

                    // Arrays and variables for stats
                    $total_booking = 0;
                    $total_unit = 0;
                    $total_lunas = 0;
                    $total_belum_lunas = 0;
                    $total_pendapatan = 0;
                    
                    $data_table_rows = [];
                    
                    $sum_sewa = 0;
                    $sum_driver = 0;
                    $sum_mob = 0;
                    $sum_grand = 0;

                    // Chart data variables
                    $revenue_by_date = [];
                    $current_date = strtotime($mulai);
                    $end_date = strtotime($selesai);
                    while ($current_date <= $end_date) {
                        $revenue_by_date[date('Y-m-d', $current_date)] = 0;
                        $current_date = strtotime("+1 day", $current_date);
                    }
                    $count_b2b = 0;
                    $count_b2c = 0;
                    $count_lunas_chart = 0;
                    $count_dp_chart = 0;
                    $count_belum_chart = 0;

                    while ($row = $querysewa->fetch_assoc()) {
                        $biaya_unit = ($row['durasi'] / 30) * $row['harga_mobil'];
                        $biaya_driver = $row['driver'];
                        $biaya_mob = $row['mob_demob'] ?? 0;
                        $grand_total = $biaya_unit + $biaya_driver + $biaya_mob;

                        // Fetch verified payment amount
                        $stmt_pay = $koneksidb->prepare("SELECT SUM(jumlah) as total_paid FROM payment_tracking WHERE kode_booking = ? AND status_verifikasi = 'verified'");
                        $stmt_pay->bind_param("s", $row['kode_booking']);
                        $stmt_pay->execute();
                        $pay_res = $stmt_pay->get_result()->fetch_assoc();
                        $total_paid = $pay_res['total_paid'] ?? 0;
                        $stmt_pay->close();

                        // Fetch latest verified payment details
                        $stmt_pay_details = $koneksidb->prepare("SELECT tgl_pembayaran, metode FROM payment_tracking WHERE kode_booking = ? AND status_verifikasi = 'verified' ORDER BY tgl_pembayaran DESC LIMIT 1");
                        $stmt_pay_details->bind_param("s", $row['kode_booking']);
                        $stmt_pay_details->execute();
                        $pay_details = $stmt_pay_details->get_result()->fetch_assoc();
                        $tgl_bayar = $pay_details['tgl_pembayaran'] ?? '-';
                        $metode_bayar = $pay_details['metode'] ?? '-';
                        $stmt_pay_details->close();

                        // Determine payment status (only Lunas or Belum Lunas)
                        $payment_status = "Belum Lunas";
                        if ($total_paid >= $grand_total) {
                            $payment_status = "Lunas";
                        }

                        // Determine booking status mapping
                        $st = $row['status'];
                        $booking_status = "Menunggu Pembayaran";
                        if ($st == 'Sudah Dibayar') $booking_status = "Aktif";
                        elseif ($st == 'Selesai') $booking_status = "Selesai";
                        elseif (in_array($st, ['Batal', 'Cancel', 'Ditolak'])) $booking_status = "Dibatalkan";

                        if ($booking_status === 'Dibatalkan') {
                            $payment_status = "-";
                        }

                        // Apply filters in PHP
                        if ($f_jenis_sewa !== 'all') {
                            if ($f_jenis_sewa === 'perusahaan' && empty($row['id_corporate'])) continue;
                            if ($f_jenis_sewa === 'perorangan' && !empty($row['id_corporate'])) continue;
                        }
                        if ($f_status_bayar !== 'all' && $payment_status !== $f_status_bayar) {
                            continue;
                        }
                        if ($f_status_booking !== 'all' && $booking_status !== $f_status_booking) {
                            continue;
                        }
                        if ($f_id_mobil !== 'all' && $row['id_mobil'] != $f_id_mobil) {
                            continue;
                        }

                        // If it passes filters, increment total booking
                        $total_booking++;

                        // Accumulate summary stats based on state
                        if ($booking_status !== 'Dibatalkan') {
                            $total_unit++;

                            // Accumulate chart PERUSAHAAN / PERORANGAN metrics
                            if (!empty($row['id_corporate'])) {
                                $count_b2b++;
                            } else {
                                $count_b2c++;
                            }

                            // Accumulate chart payment status metrics (only Lunas / Belum Lunas)
                            if ($payment_status === 'Lunas') {
                                $count_lunas_chart++;
                            } else {
                                $count_belum_chart++;
                            }

                            // Accumulate chart revenue trend (group by booking date)
                            $b_date = date('Y-m-d', strtotime($row['tgl_booking']));
                            $rev_portion = ($payment_status === 'Lunas') ? $grand_total : $total_paid;
                            if (isset($revenue_by_date[$b_date])) {
                                $revenue_by_date[$b_date] += $rev_portion;
                            } else {
                                $revenue_by_date[$b_date] = $rev_portion;
                            }

                            if ($payment_status === 'Lunas') {
                                $total_lunas++;
                                $total_pendapatan += $grand_total;
                            } else {
                                $total_belum_lunas++;
                                $total_pendapatan += $total_paid;
                            }
                        }

                        $sum_sewa += $biaya_unit;
                        $sum_driver += $biaya_driver;
                        $sum_mob += $biaya_mob;
                        $sum_grand += $grand_total;

                        $row['biaya_unit'] = $biaya_unit;
                        $row['biaya_driver'] = $biaya_driver;
                        $row['biaya_mob'] = $biaya_mob;
                        $row['grand_total'] = $grand_total;
                        $row['tgl_bayar'] = $tgl_bayar;
                        $row['metode_bayar'] = $metode_bayar;
                        $row['payment_status'] = $payment_status;
                        $row['booking_status'] = $booking_status;

                        $data_table_rows[] = $row;
                    }
                    $stmt->close();
                ?>

                    <!-- ── KPI Cards Section ── -->
                    <div class="kpi-row">
                        <div class="kpi-card kpi-card-all">
                            <div class="kpi-icon all"><i class="fa fa-list"></i></div>
                            <div>
                                <div class="kpi-label">Total Booking</div>
                                <div class="kpi-value"><?php echo $total_booking; ?></div>
                            </div>
                        </div>
                        <div class="kpi-card kpi-card-unit">
                            <div class="kpi-icon unit"><i class="fa fa-car"></i></div>
                            <div>
                                <div class="kpi-label">Total Unit Disewa</div>
                                <div class="kpi-value"><?php echo $total_unit; ?></div>
                            </div>
                        </div>
                        <div class="kpi-card kpi-card-lunas">
                            <div class="kpi-icon lunas"><i class="fa fa-check-circle"></i></div>
                            <div>
                                <div class="kpi-label">Transaksi Lunas</div>
                                <div class="kpi-value"><?php echo $total_lunas; ?></div>
                            </div>
                        </div>
                        <div class="kpi-card kpi-card-belum">
                            <div class="kpi-icon belum"><i class="fa fa-hourglass-half"></i></div>
                            <div>
                                <div class="kpi-label">Belum Lunas</div>
                                <div class="kpi-value"><?php echo $total_belum_lunas; ?></div>
                            </div>
                        </div>
                        <div class="kpi-card kpi-card-income" style="flex: 1.2;">
                            <div class="kpi-icon income"><i class="fa fa-money"></i></div>
                            <div>
                                <div class="kpi-label">Pendapatan Periode</div>
                                <div class="kpi-value" style="color: #8c430c;"><?php echo format_rupiah($total_pendapatan); ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- ── Data Table Card ── -->
                    <div class="report-card">
                        <div class="report-header">
                            <h3 class="report-title-text"><i class="fa fa-table"></i> Laporan Transaksi Sewa: <?php echo IndonesiaTgl($mulai);?> s/d <?php echo IndonesiaTgl($selesai);?></h3>
                            
                            <!-- Search & Export Options -->
                            <div style="display: flex; gap: 10px; align-items: center; width: 100%; max-width: 720px; justify-content: flex-end; flex-wrap: wrap;">
                                <div class="search-container">
                                    <i class="fa fa-search search-icon"></i>
                                    <input type="text" id="searchInput" onkeyup="searchTable()" class="form-control-modern search-input" placeholder="Cari Kode, Penyewa, Nopol...">
                                </div>
                                <?php
                                $filter_params = http_build_query([
                                    'awal' => $mulai,
                                    'akhir' => $selesai,
                                    'jenis_sewa' => $f_jenis_sewa,
                                    'status_bayar' => $f_status_bayar,
                                    'status_booking' => $f_status_booking,
                                    'id_mobil' => $f_id_mobil
                                ]);
                                ?>
                                <a href="laporan_export.php?<?php echo $filter_params; ?>" class="btn-modern btn-modern-export">
                                    <i class="fa fa-file-excel-o"></i> Ekspor Excel
                                </a>
                                <a href="laporan_cetak.php?<?php echo $filter_params; ?>" target="_blank" class="btn-modern btn-modern-pdf">
                                    <i class="fa fa-print"></i> Cetak PDF
                                </a>
                            </div>
                        </div>

                        <div class="table-responsive-modern">
                            <table class="table-modern" id="reportTable">
                                <thead>
                                    <tr>
                                        <th width="3%">No</th>
                                        <th width="8%">Kode Sewa</th>
                                        <th width="8%">Tgl Booking</th>
                                        <th>Penyewa / Perusahaan</th>
                                        <th>Armada & No Polisi</th>
                                        <th width="15%">Periode Sewa</th>
                                        <th width="6%">Durasi</th>
                                        <th width="10%">Biaya Unit</th>
                                        <th width="9%">Biaya Driver</th>
                                        <th width="9%">Biaya Mob/Demob</th>
                                        <th width="11%">Grand Total</th>
                                        <th width="10%">Status Bayar</th>
                                        <th width="10%">Status Booking</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    if(count($data_table_rows) > 0) {
                                        $no = 0;
                                        foreach($data_table_rows as $row) {
                                            $no++;
                                            
                                            // Badges styling
                                            $pay_badge = "badge-danger-modern";
                                            if($row['payment_status'] === 'Lunas') $pay_badge = "badge-success-modern";
                                            elseif($row['payment_status'] === 'Belum Lunas') $pay_badge = "badge-warning-modern";
 
                                            $book_badge = "badge-warning-modern";
                                            if($row['booking_status'] === 'Aktif') $book_badge = "badge-success-modern";
                                            elseif($row['booking_status'] === 'Selesai') $book_badge = "badge-info-modern";
                                            elseif($row['booking_status'] === 'Dibatalkan') $book_badge = "badge-danger-modern";
                                    ?>
                                            <tr>
                                                <td class="text-center" style="color:#64748b; font-weight:bold;"><?php echo $no; ?></td>
                                                <td class="text-center font-weight-bold" style="font-family: monospace; font-size: 0.85rem; color:#8c430c;"><strong>#<?php echo htmlentities($row['kode_booking']); ?></strong></td>
                                                <td class="text-center" style="white-space:nowrap;"><?php echo date('d/m/Y', strtotime($row['tgl_booking'])); ?></td>
                                                <td>
                                                    <strong><?php echo htmlentities($row['nama_user']); ?></strong>
                                                    <?php if(!empty($row['id_corporate'])): ?>
                                                        <br><span class="label label-primary" style="font-size: 8px; padding: 1px 3px; margin-right: 4px; background-color: #3b82f6;">PERUSAHAAN</span><span style="font-size: 11px; color: #64748b; font-weight: 600;"><?php echo htmlentities($row['nama_perusahaan']); ?></span>
                                                    <?php else: ?>
                                                        <br><span class="label label-success" style="font-size: 8px; padding: 1px 3px; background-color: #10b981;">PERORANGAN</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span style="font-weight: 600;"><?php echo htmlentities($row['nama_merek'] . " " . $row['nama_mobil']); ?></span>
                                                    <br><span class="label label-default" style="font-size: 9px; padding: 1px 4px;"><?php echo htmlentities($row['nopol']); ?></span>
                                                </td>
                                                <td class="text-center" style="white-space:nowrap;"><?php echo date('d/m/Y', strtotime($row['tgl_mulai'])) . " - " . date('d/m/Y', strtotime($row['tgl_selesai'])); ?></td>
                                                <td class="text-center" style="white-space:nowrap; font-weight: 600;"><?php echo $row['durasi']; ?> Hari</td>
                                                <td class="text-right" style="white-space:nowrap;"><?php echo format_rupiah($row['biaya_unit']); ?></td>
                                                <td class="text-right" style="white-space:nowrap;"><?php echo format_rupiah($row['biaya_driver']); ?></td>
                                                <td class="text-right" style="white-space:nowrap;"><?php echo format_rupiah($row['biaya_mob']); ?></td>
                                                <td class="text-right" style="white-space:nowrap; font-weight: 700; color: #8c430c;"><?php echo format_rupiah($row['grand_total']); ?></td>
                                                <td class="text-center">
                                                    <span class="badge-modern <?php echo $pay_badge; ?>"><?php echo $row['payment_status']; ?></span>
                                                    <?php if($row['payment_status'] !== 'Belum Lunas' && $row['payment_status'] !== '-' && $row['tgl_bayar'] !== '-'): ?>
                                                        <br><span style="font-size: 9px; color: #64748b; font-weight: 600;"><?php echo htmlentities($row['metode_bayar']); ?> (<?php echo date('d/m', strtotime($row['tgl_bayar'])); ?>)</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center"><span class="badge-modern <?php echo $book_badge; ?>"><?php echo $row['booking_status']; ?></span></td>
                                            </tr>
                                    <?php 
                                        }
                                    } else { 
                                    ?>
                                        <tr>
                                            <td colspan="13" class="text-center text-muted" style="padding: 40px 0;">Tidak ditemukan data transaksi untuk periode tanggal tersebut.</td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="7" class="text-center" style="font-weight: 800; font-size: 0.9rem;">TOTAL NOMINAL</td>
                                        <td class="text-right" style="white-space:nowrap; font-weight: 800; color: #0f172a;"><?php echo format_rupiah($sum_sewa); ?></td>
                                        <td class="text-right" style="white-space:nowrap; font-weight: 800; color: #0f172a;"><?php echo format_rupiah($sum_driver); ?></td>
                                        <td class="text-right" style="white-space:nowrap; font-weight: 800; color: #0f172a;"><?php echo format_rupiah($sum_mob); ?></td>
                                        <td class="text-right" style="white-space:nowrap; font-weight: 800; color: #8c430c; font-size: 0.95rem;"><?php echo format_rupiah($sum_grand); ?></td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- ── Visualisasi & Analisis Laporan (Charts) ── -->
                    <?php
                    // Prepare charts dates & values
                    $chart_labels = [];
                    $chart_values = [];
                    $total_days = count($revenue_by_date);
                    $skip_interval = 1;
                    if ($total_days > 60) {
                        $skip_interval = 10; // Tampilkan tiap 10 hari jika rentang > 2 bulan
                    } elseif ($total_days > 30) {
                        $skip_interval = 5;  // Tampilkan tiap 5 hari jika rentang > 1 bulan
                    } elseif ($total_days > 15) {
                        $skip_interval = 2;  // Tampilkan tiap 2 hari jika rentang > 2 minggu
                    }

                    $idx = 0;
                    foreach ($revenue_by_date as $date => $val) {
                        if ($idx % $skip_interval == 0) {
                            $chart_labels[] = date('d M', strtotime($date));
                        } else {
                            $chart_labels[] = ''; // Label kosong untuk mencegah penumpukan teks di sumbu X
                        }
                        $chart_values[] = $val;
                        $idx++;
                    }
                    ?>
                    <div class="row" style="margin-bottom: 25px;">
                        <!-- Chart 1: Tren Pendapatan Harian -->
                        <div class="col-md-6 col-sm-12" style="margin-bottom: 20px;">
                            <div class="report-card" style="padding: 20px;">
                                <h3 class="report-title-text" style="margin-bottom: 15px;"><i class="fa fa-line-chart" style="color: #8c430c;"></i> Tren Pendapatan Harian (Periode Booking)</h3>
                                <div style="position: relative; height: 260px; width: 100%;">
                                    <canvas id="revenueChart"></canvas>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Chart 2: Proporsi Jenis Penyewaan -->
                        <div class="col-md-3 col-sm-6" style="margin-bottom: 20px;">
                            <div class="report-card" style="padding: 20px;">
                                <h3 class="report-title-text" style="margin-bottom: 15px;"><i class="fa fa-pie-chart" style="color: #3b82f6;"></i> Tipe Penyewaan</h3>
                                <div style="position: relative; height: 260px; width: 100%; display: flex; align-items: center; justify-content: center; flex-direction: column;">
                                    <?php if ($count_b2b + $count_b2c > 0): ?>
                                        <div style="width: 160px; height: 160px;">
                                            <canvas id="typeChart"></canvas>
                                        </div>
                                        <!-- Legend -->
                                        <div style="margin-top: 20px; display: flex; gap: 15px; font-size: 0.78rem; font-weight: 600;">
                                            <span><i class="fa fa-circle" style="color: #3b82f6;"></i> Perusahaan (<?php echo $count_b2b; ?>)</span>
                                            <span><i class="fa fa-circle" style="color: #10b981;"></i> Perorangan (<?php echo $count_b2c; ?>)</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center text-muted" style="padding: 60px 0; font-size: 0.85rem;">
                                            <i class="fa fa-info-circle" style="font-size: 1.5rem; margin-bottom: 8px; color: #cbd5e1; display: block;"></i>
                                            Tidak ada data
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Chart 3: Proporsi Status Pembayaran -->
                        <div class="col-md-3 col-sm-6" style="margin-bottom: 20px;">
                            <div class="report-card" style="padding: 20px;">
                                <h3 class="report-title-text" style="margin-bottom: 15px;"><i class="fa fa-credit-card" style="color: #10b981;"></i> Status Pembayaran</h3>
                                <div style="position: relative; height: 260px; width: 100%; display: flex; align-items: center; justify-content: center; flex-direction: column;">
                                    <?php if ($count_lunas_chart + $count_belum_chart > 0): ?>
                                        <div style="width: 160px; height: 160px;">
                                            <canvas id="paymentChart"></canvas>
                                        </div>
                                        <!-- Legend -->
                                        <div style="margin-top: 20px; display: flex; gap: 15px; font-size: 0.78rem; font-weight: 600; justify-content: center;">
                                            <span><i class="fa fa-circle" style="color: #10b981;"></i> Lunas (<?php echo $count_lunas_chart; ?>)</span>
                                            <span><i class="fa fa-circle" style="color: #f59e0b;"></i> Belum Lunas (<?php echo $count_belum_chart; ?>)</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center text-muted" style="padding: 60px 0; font-size: 0.85rem;">
                                            <i class="fa fa-info-circle" style="font-size: 1.5rem; margin-bottom: 8px; color: #cbd5e1; display: block;"></i>
                                            Tidak ada data
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } else { ?>
                    <!-- Empty State / Guide -->
                    <div class="filter-card text-center" style="padding: 50px 20px; border-style: dashed; border-width: 2px;">
                        <i class="fa fa-calendar-check-o" style="font-size: 3.5rem; color: #cbd5e1; margin-bottom: 15px;"></i>
                        <h4 style="font-weight:700; color: #475569; margin-bottom: 5px;">Mulai Filter Transaksi</h4>
                        <p style="color: #94a3b8; font-size: 0.9rem; max-width: 420px; margin: 0 auto 20px;">Silakan pilih tanggal awal dan tanggal akhir sewa pada panel di atas untuk memuat data laporan sewa armada.</p>
                    </div>
                <?php } ?>

			</div>
		</div>
	</div>

	<!-- Loading Scripts -->
	<script src="js/jquery.min.js"></script>
	<script src="js/bootstrap-select.min.js"></script>
	<script src="js/bootstrap.min.js"></script>
	<script src="js/jquery.dataTables.min.js"></script>
	<script src="js/dataTables.bootstrap.min.js"></script>
	<script src="js/Chart.min.js"></script>
	<script src="js/main.js"></script>

    <!-- Client-side quick filter script -->
    <script>
    function searchTable() {
        var input = document.getElementById("searchInput");
        var filter = input.value.toUpperCase();
        var table = document.getElementById("reportTable");
        var tr = table.getElementsByTagName("tr");
        
        // Loop through all table rows in tbody (skip header at index 0 and footer)
        for (var i = 1; i < tr.length - 1; i++) {
            var row = tr[i];
            // Skip empty state or summary footer rows
            if(row.cells.length < 13) continue;
            
            var code = row.cells[1] ? row.cells[1].textContent || row.cells[1].innerText : "";
            var client = row.cells[3] ? row.cells[3].textContent || row.cells[3].innerText : "";
            var vehicle = row.cells[4] ? row.cells[4].textContent || row.cells[4].innerText : "";
            
            if (code.toUpperCase().indexOf(filter) > -1 || 
                client.toUpperCase().indexOf(filter) > -1 || 
                vehicle.toUpperCase().indexOf(filter) > -1) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        }
    }

    function formatRupiahJS(val) {
        if (val === undefined || val === null) return '0';
        return Number(val).toLocaleString('id-ID');
    }

    <?php if (isset($_GET['awal']) && isset($_GET['akhir'])): ?>
    $(document).ready(function() {
        // Chart 1: Revenue Line Chart
        var revCtx = document.getElementById("revenueChart").getContext("2d");
        var revData = {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [
                {
                    label: "Pendapatan Harian",
                    fillColor: "rgba(140, 67, 12, 0.12)",
                    strokeColor: "rgba(140, 67, 12, 1)",
                    pointColor: "rgba(140, 67, 12, 1)",
                    pointStrokeColor: "#fff",
                    pointHighlightFill: "#fff",
                    pointHighlightStroke: "rgba(140, 67, 12, 1)",
                    data: <?php echo json_encode($chart_values); ?>
                }
            ]
        };
        var revChart = new Chart(revCtx).Line(revData, {
            responsive: true,
            maintainAspectRatio: false,
            scaleShowGridLines : true,
            scaleGridLineColor : "rgba(0,0,0,.05)",
            scaleGridLineWidth : 1,
            scaleShowHorizontalLines: true,
            scaleShowVerticalLines: false,
            bezierCurve : true,
            bezierCurveTension : 0.3,
            pointDot : true,
            pointDotRadius : 3,
            pointDotStrokeWidth : 1,
            pointHitDetectionRadius : 10,
            datasetStroke : true,
            datasetStrokeWidth : 2,
            datasetFill : true,
            scaleLabel: function(label){
                var val = label.value;
                if(val >= 1000000) {
                    return "Rp " + (val / 1000000).toFixed(1) + "M";
                } else if(val >= 1000) {
                    return "Rp " + (val / 1000).toFixed(0) + "K";
                }
                return "Rp " + val;
            },
            multiTooltipTemplate: "<%= datasetLabel %>: Rp <%= formatRupiahJS(value) %>",
            tooltipTemplate: "<%if (label){%><%=label%>: <%}%>Rp <%= formatRupiahJS(value) %>"
        });

        <?php if ($count_b2b + $count_b2c > 0): ?>
        // Chart 2: Type Chart (Perusahaan vs Perorangan)
        var typeCtx = document.getElementById("typeChart").getContext("2d");
        var typeData = [
            {
                value: <?php echo $count_b2b; ?>,
                color:"#3b82f6",
                highlight: "#60a5fa",
                label: "Perusahaan"
            },
            {
                value: <?php echo $count_b2c; ?>,
                color: "#10b981",
                highlight: "#34d399",
                label: "Perorangan"
            }
        ];
        var typeChart = new Chart(typeCtx).Doughnut(typeData, {
            responsive: true,
            maintainAspectRatio: true,
            percentageInnerCutout : 60,
            segmentShowStroke : true,
            segmentStrokeColor : "#fff",
            segmentStrokeWidth : 2,
            animationSteps : 60,
            animationEasing : "easeOutQuart",
            animateRotate : true,
            animateScale : false
        });
        <?php endif; ?>

        <?php if ($count_lunas_chart + $count_belum_chart > 0): ?>
        // Chart 3: Payment Chart (Lunas vs Belum Lunas)
        var payCtx = document.getElementById("paymentChart").getContext("2d");
        var payData = [
            {
                value: <?php echo $count_lunas_chart; ?>,
                color: "#10b981",
                highlight: "#34d399",
                label: "Lunas"
            },
            {
                value: <?php echo $count_belum_chart; ?>,
                color: "#f59e0b",
                highlight: "#fbbf24",
                label: "Belum Lunas"
            }
        ];
        var payChart = new Chart(payCtx).Doughnut(payData, {
            responsive: true,
            maintainAspectRatio: true,
            percentageInnerCutout : 60,
            segmentShowStroke : true,
            segmentStrokeColor : "#fff",
            segmentStrokeWidth : 2,
            animationSteps : 60,
            animationEasing : "easeOutQuart",
            animateRotate : true,
            animateScale : false
        });
        <?php endif; ?>
    });
    <?php endif; ?>
    </script>
</body>
</html>
