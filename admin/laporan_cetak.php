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

$awal = $_GET['awal'] ?? '';
$akhir = $_GET['akhir'] ?? '';

$f_jenis_sewa = $_GET['jenis_sewa'] ?? 'all';
$f_status_bayar = $_GET['status_bayar'] ?? 'all';
$f_status_booking = $_GET['status_booking'] ?? 'all';
$f_id_mobil = $_GET['id_mobil'] ?? 'all';

if (empty($awal) || empty($akhir)) {
    echo "Parameter tanggal tidak lengkap.";
    exit;
}

// Fetch official company info
$contact_sql = "SELECT * FROM contactusinfo LIMIT 1";
$contact_query = mysqli_query($koneksidb, $contact_sql);
$contact = mysqli_fetch_assoc($contact_query);
$alamat_perusahaan = $contact['alamat_kami'] ?? 'Perumahan Taman Pall Merah Indah No.36 Rt.19, Kel. Lingkar Selatan, Kec. Pall Merah, Jambi';
$email_perusahaan = $contact['email_kami'] ?? 'info@setiahatizikir.co.id';
$telp_perusahaan = $contact['telp_kami'] ?? '-';

// Fetch all bookings within the date range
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
$stmt->bind_param("ss", $awal, $akhir);
$stmt->execute();
$querysewa = $stmt->get_result();

// Variables for calculations
$total_booking = 0;
$total_unit = 0;
$total_lunas = 0;
$total_belum_lunas = 0;
$total_pendapatan = 0;

$data_rows = [];
$sum_sewa = 0;
$sum_driver = 0;
$sum_mob = 0;
$sum_grand = 0;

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

    // Determine payment status (Lunas / Belum Lunas)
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

    // Apply filters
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

    // Passed filters
    $total_booking++;

    // Accumulate summary stats based on state
    if ($booking_status !== 'Dibatalkan') {
        $total_unit++;
        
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

    $data_rows[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Laporan Transaksi Sewa</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,600,700,800" rel="stylesheet">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 15px;
            background-color: #fff;
            font-size: 8px;
            line-height: 1.2;
        }
        
        /* ── Kop Surat ── */
        .header-kop {
            margin-bottom: 15px;
            border-bottom: 3px double #0f172a;
            padding-bottom: 8px;
        }
        
        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .kop-table td {
            border: none !important;
            padding: 0 !important;
            vertical-align: middle;
        }
        
        .company-name {
            font-size: 1.35rem;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }
        
        .company-tagline {
            font-size: 0.75rem;
            font-weight: 700;
            color: #8c430c;
            margin: 2px 0 4px 0;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        
        .company-address {
            font-size: 0.72rem;
            color: #475569;
            line-height: 1.3;
            margin: 0;
        }
        
        .report-title {
            text-align: center;
            font-size: 1.1rem;
            font-weight: 800;
            color: #0f172a;
            margin-top: 10px;
            margin-bottom: 2px;
            text-transform: uppercase;
        }
        
        .report-subtitle {
            text-align: center;
            font-size: 0.78rem;
            color: #475569;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        /* ── KPI Cards for Print ── */
        .print-kpis {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 15px;
        }
        
        .print-kpi-card {
            flex: 1;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 6px 8px;
            text-align: center;
            background-color: #f8fafc;
        }
        
        .print-kpi-label {
            font-size: 6px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            margin-bottom: 2px;
            letter-spacing: 0.3px;
        }
        
        .print-kpi-value {
            font-size: 10px;
            font-weight: 800;
            color: #0f172a;
        }
        
        /* ── Report Table ── */
        .print-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        
        .print-table th {
            background-color: #f1f5f9;
            border: 1px solid #64748b;
            color: #0f172a;
            font-weight: 700;
            text-transform: uppercase;
            padding: 5px 4px;
            text-align: center;
            font-size: 6.5px;
            letter-spacing: 0.3px;
        }
        
        .print-table td {
            border: 1px solid #cbd5e1;
            padding: 4px;
            color: #334155;
            vertical-align: middle;
        }
        
        .print-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        
        .print-table tfoot td {
            font-weight: 800;
            background-color: #f1f5f9;
            border: 1px solid #64748b;
            color: #0f172a;
            font-size: 7.5px;
        }
        
        /* ── Badges ── */
        .badge-print {
            display: inline-block;
            padding: 2px 4px;
            border-radius: 3px;
            font-size: 6px;
            font-weight: 700;
            text-transform: uppercase;
            text-align: center;
            border: 0.5px solid transparent;
            line-height: 1;
        }
        
        .badge-lunas { background-color: #d1fae5; color: #065f46; border-color: #a7f3d0; }
        .badge-dp { background-color: #dbeafe; color: #1e40af; border-color: #bfdbfe; }
        .badge-belum { background-color: #fef3c7; color: #92400e; border-color: #fde68a; }
        
        .badge-aktif { background-color: #d1fae5; color: #065f46; border-color: #a7f3d0; }
        .badge-selesai { background-color: #dbeafe; color: #1e40af; border-color: #bfdbfe; }
        .badge-batal { background-color: #fee2e2; color: #991b1b; border-color: #fca5a5; }
        .badge-menunggu { background-color: #fef3c7; color: #92400e; border-color: #fde68a; }
        
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-mono { font-family: monospace; font-size: 7.5px; }
        
        /* ── Print Utilities ── */
        @media print {
            @page {
                size: landscape;
                margin: 6mm 8mm;
            }
            body {
                padding: 0;
                margin: 0;
            }
            .no-print-btn {
                display: none !important;
            }
        }
        
        .print-btn-container {
            text-align: right;
            margin-bottom: 10px;
        }
        
        .btn-print {
            background-color: #8c430c;
            color: #fff;
            border: none;
            padding: 6px 16px;
            border-radius: 4px;
            font-weight: 700;
            font-size: 10px;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .btn-print:hover {
            background-color: #70350a;
        }
    </style>
</head>
<body>
    
    <div class="print-btn-container no-print-btn">
        <button onclick="window.print();" class="btn-print"><i class="fa fa-print"></i> Cetak Laporan</button>
    </div>

    <!-- ── Kop Surat Perusahaan ── -->
    <section class="header-kop">
        <table class="kop-table">
            <tr>
                <td width="8%" class="text-center">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" style="height: 55px; width: 55px; display: inline-block;">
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
                </td>
                <td style="padding-left: 15px !important;">
                    <h1 class="company-name">CV. Setia Hati Zikir</h1>
                    <div class="company-tagline">Remote Site & Mining Fleet Solutions</div>
                    <p class="company-address">
                        <?php echo htmlspecialchars($alamat_perusahaan); ?><br>
                        Telp: <?php echo htmlspecialchars($telp_perusahaan); ?> &bull; Email: <?php echo htmlspecialchars($email_perusahaan); ?>
                    </p>
                </td>
                <td width="20%" class="text-right" style="vertical-align: top;">
                    <div style="font-size: 7px; color: #64748b; font-weight: 600;">
                        TANGGAL CETAK: <?php echo date('d/m/Y H:i'); ?>
                    </div>
                </td>
            </tr>
        </table>
    </section>

    <!-- ── Judul Laporan ── -->
    <div>
        <h2 class="report-title">Laporan Transaksi Penyewaan Armada</h2>
        <div class="report-subtitle">Periode: <?php echo IndonesiaTgl($awal); ?> s/d <?php echo IndonesiaTgl($akhir); ?></div>
    </div>

    <!-- ── Ringkasan Statistik (KPI Cards) ── -->
    <section class="print-kpis">
        <div class="print-kpi-card">
            <div class="print-kpi-label">Total Booking</div>
            <div class="print-kpi-value"><?php echo $total_booking; ?></div>
        </div>
        <div class="print-kpi-card">
            <div class="print-kpi-label">Total Unit Disewa</div>
            <div class="print-kpi-value"><?php echo $total_unit; ?></div>
        </div>
        <div class="print-kpi-card">
            <div class="print-kpi-label">Transaksi Lunas</div>
            <div class="print-kpi-value"><?php echo $total_lunas; ?></div>
        </div>
        <div class="print-kpi-card">
            <div class="print-kpi-label">Belum Lunas</div>
            <div class="print-kpi-value"><?php echo $total_belum_lunas; ?></div>
        </div>
        <div class="print-kpi-card" style="background-color: #fdf6f0; border-color: #ebdcd0;">
            <div class="print-kpi-label" style="color: #8c430c;">Total Pendapatan Periode</div>
            <div class="print-kpi-value" style="color: #8c430c; font-size: 11px;"><?php echo format_rupiah($total_pendapatan); ?></div>
        </div>
    </section>

    <table class="print-table">
        <thead>
            <tr>
                <th width="3%">No</th>
                <th width="8%">Kode</th>
                <th width="8%">Tgl Booking</th>
                <th>Penyewa / Perusahaan</th>
                <th>Armada & No Polisi</th>
                <th width="15%">Periode Sewa</th>
                <th width="6%">Durasi</th>
                <th width="10%">Biaya Unit</th>
                <th width="9%">Biaya Driver</th>
                <th width="9%">Biaya Mob</th>
                <th width="11%">Grand Total</th>
                <th width="10%">Bayar</th>
                <th width="10%">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            if(count($data_rows) > 0) {
                $no = 0;
                foreach($data_rows as $row) {
                    $no++;
                    
                    // Badges classes
                    $pay_class = "badge-belum";
                    if($row['payment_status'] === 'Lunas') $pay_class = "badge-lunas";

                    $book_class = "badge-menunggu";
                    if($row['booking_status'] === 'Aktif') $book_class = "badge-aktif";
                    elseif($row['booking_status'] === 'Selesai') $book_class = "badge-selesai";
                    elseif($row['booking_status'] === 'Dibatalkan') $book_class = "badge-batal";
            ?>
                    <tr>
                        <td class="text-center" style="font-weight: 700; color: #64748b;"><?php echo $no; ?></td>
                        <td class="text-center font-mono" style="color: #8c430c; font-weight: 700;">#<?php echo htmlentities($row['kode_booking']); ?></td>
                        <td class="text-center"><?php echo date('d/m/Y', strtotime($row['tgl_booking'])); ?></td>
                        <td>
                            <strong><?php echo htmlentities($row['nama_user']); ?></strong>
                            <?php if(!empty($row['id_corporate'])): ?>
                                <br><span class="badge-print badge-dp" style="font-size: 6px; padding: 1px 3px; margin-right: 2px; background-color: #3b82f6; border-color: #60a5fa; color: #fff;">PERUSAHAAN</span><span style="font-size: 8px; color: #64748b; font-weight: 600;"><?php echo htmlentities($row['nama_perusahaan']); ?></span>
                            <?php else: ?>
                                <br><span class="badge-print badge-lunas" style="font-size: 6px; padding: 1px 3px; background-color: #10b981; border-color: #34d399; color: #fff;">PERORANGAN</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span style="font-weight: 600;"><?php echo htmlentities($row['nama_merek'] . " " . $row['nama_mobil']); ?></span>
                            <br><span class="badge-print badge-belum" style="font-size: 7px; color:#121824; border-color:#cbd5e1; background-color:#f1f5f9; padding: 1px 4px;"><?php echo htmlentities($row['nopol']); ?></span>
                        </td>
                        <td class="text-center"><?php echo date('d/m/Y', strtotime($row['tgl_mulai'])) . " - " . date('d/m/Y', strtotime($row['tgl_selesai'])); ?></td>
                        <td class="text-center" style="font-weight: 600;"><?php echo $row['durasi']; ?> Hari</td>
                        <td class="text-right"><?php echo format_rupiah($row['biaya_unit']); ?></td>
                        <td class="text-right"><?php echo format_rupiah($row['biaya_driver']); ?></td>
                        <td class="text-right"><?php echo format_rupiah($row['biaya_mob']); ?></td>
                        <td class="text-right" style="font-weight: 700; color: #8c430c;"><?php echo format_rupiah($row['grand_total']); ?></td>
                        <td class="text-center">
                            <span class="badge-print <?php echo $pay_class; ?>"><?php echo $row['payment_status']; ?></span>
                            <?php if($row['payment_status'] !== 'Belum Lunas' && $row['payment_status'] !== '-' && $row['tgl_bayar'] !== '-'): ?>
                                <br><span style="font-size: 7px; color: #64748b; font-weight: 600;"><?php echo htmlentities($row['metode_bayar']); ?> (<?php echo date('d/m', strtotime($row['tgl_bayar'])); ?>)</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge-print <?php echo $book_class; ?>"><?php echo $row['booking_status']; ?></span>
                        </td>
                    </tr>
            <?php 
                }
            } else { 
            ?>
                <tr>
                    <td colspan="13" class="text-center" style="padding: 20px; color: #64748b;">Tidak ditemukan data transaksi untuk periode tersebut.</td>
                </tr>
            <?php } ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="7" class="text-center" style="font-weight: 800; font-size: 7px;">TOTAL NOMINAL</td>
                <td class="text-right"><?php echo format_rupiah($sum_sewa); ?></td>
                <td class="text-right"><?php echo format_rupiah($sum_driver); ?></td>
                <td class="text-right"><?php echo format_rupiah($sum_mob); ?></td>
                <td class="text-right" style="color: #8c430c;"><?php echo format_rupiah($sum_grand); ?></td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>

    <!-- ── Tanda Tangan / Verification ── -->
    <div style="margin-top: 30px; display: flex; justify-content: flex-end;">
        <div style="text-align: center; width: 200px; font-size: 7.5px;">
            <p>Jambi, <?php echo date('d F Y'); ?></p>
            <p style="margin-bottom: 50px; font-weight: 700;">Mengetahui,<br>Direktur Utama</p>
            <p style="border-bottom: 1px solid #1e293b; display: inline-block; width: 150px; font-weight: 700; margin-bottom: 2px;">CV. SETIA HATI ZIKIR</p>
            <p style="color: #64748b; margin: 0;">Administrasi & Keuangan</p>
        </div>
    </div>

    <!-- Auto Print Trigger -->
    <script type="text/javascript">
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 500);
        });
    </script>
</body>
</html>