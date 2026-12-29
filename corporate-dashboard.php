<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

include('includes/config.php');
include('includes/library.php');
include('includes/format_rupiah.php');

// Ensure renter is logged in
if (!isset($_SESSION['ulogin']) || strlen($_SESSION['ulogin']) == 0) {
    header("Location: index.php");
    exit();
}

$email = $_SESSION['ulogin'];

// Get user profile details
$user_query = "SELECT * FROM users WHERE email = ?";
$stmt = $koneksidb->prepare($user_query);
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: logout.php");
    exit();
}

$is_corporate = ($user['user_type'] === 'corporate');
$id_corporate = $user['id_corporate'] ?? null;
$corporate_profile = null;

if ($is_corporate && $id_corporate) {
    $corp_query = "SELECT * FROM corporate_profiles WHERE id_corporate = ?";
    $stmt_corp = $koneksidb->prepare($corp_query);
    $stmt_corp->bind_param("i", $id_corporate);
    $stmt_corp->execute();
    $corporate_profile = $stmt_corp->get_result()->fetch_assoc();
    $stmt_corp->close();
}

// -------------------------------------------------------------
// AJAX ENDPOINT: FETCH BOOKING DETAILS
// -------------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'get_booking_details') {
    $kode = isset($_GET['kode']) ? mysqli_real_escape_string($koneksidb, $_GET['kode']) : '';
    
    // Prepared Statement to get booking and vehicle details
    $q_batch = mysqli_query($koneksidb, "SELECT batch_id FROM booking WHERE kode_booking='$kode'");
    $r_batch = mysqli_fetch_assoc($q_batch);
    $batch_id = ($r_batch && !empty($r_batch['batch_id'])) ? $r_batch['batch_id'] : null;

    if ($batch_id) {
        $stmt_ajax = $koneksidb->prepare("
            SELECT 
                MAX(b.kode_booking) as kode_booking,
                MAX(b.email) as email,
                MAX(b.id_corporate) as id_corporate,
                MAX(b.tgl_mulai) as tgl_mulai,
                MAX(b.tgl_selesai) as tgl_selesai,
                MAX(b.durasi) as durasi,
                MAX(b.pickup) as pickup,
                MAX(b.status) as status,
                MAX(b.file_kontrak) as file_kontrak,
                MAX(b.file_kontrak_signed) as file_kontrak_signed,
                MAX(b.bukti_bayar) as bukti_bayar,
                SUM(IFNULL(b.driver, 0)) as driver,
                SUM(IFNULL(b.mob_demob, 0)) as mob_demob,
                MAX(m.image1) as image1,
                MAX(m.harga) as harga,
                GROUP_CONCAT(DISTINCT m.image1 SEPARATOR ',') as images_list,
                GROUP_CONCAT(DISTINCT m.nopol SEPARATOR ', ') as nopol,
                SUM((b.durasi/30) * m.harga) as total_mobil_cost,
                COUNT(b.id_mobil) as total_units
            FROM booking b 
            JOIN mobil m ON b.id_mobil = m.id_mobil 
            WHERE b.batch_id = ?
        ");
        $stmt_ajax->bind_param("s", $batch_id);
    } else {
        $stmt_ajax = $koneksidb->prepare("
            SELECT b.*, m.nama_mobil, m.nopol, m.harga, m.image1, m.seating, m.tahun, m.bb, mr.nama_merek,
            ((b.durasi/30) * m.harga) as total_mobil_cost 
            FROM booking b 
            JOIN mobil m ON b.id_mobil = m.id_mobil 
            JOIN merek mr ON m.id_merek = mr.id_merek 
            WHERE b.kode_booking = ?
        ");
        $stmt_ajax->bind_param("s", $kode);
    }
    
    $stmt_ajax->execute();
    $details = $stmt_ajax->get_result()->fetch_assoc();
    $stmt_ajax->close();
    
    if ($details && ($details['email'] == $email || $is_corporate)) {
        if ($batch_id) {
            $q_cars = mysqli_query($koneksidb, "SELECT m.nama_mobil, mr.nama_merek, m.tahun, m.nopol, COUNT(b.id_mobil) as qty, MAX(b.driver) as is_driver, MAX(b.mob_demob) as is_mob_demob FROM booking b JOIN mobil m ON b.id_mobil=m.id_mobil JOIN merek mr ON m.id_merek=mr.id_merek WHERE b.batch_id='$batch_id' GROUP BY m.id_mobil");
            $cars_str = [];
            while ($cr = mysqli_fetch_assoc($q_cars)) {
                $badges = [];
                if ($cr['is_driver'] > 0) $badges[] = "<span style='display:inline-block; margin-top:6px; margin-right:6px; padding:3px 8px; background:rgba(251, 191, 36, 0.15); color:#fbbf24; border-radius:4px; font-size:11px; font-weight:700;'><i class='fa fa-user'></i> Dengan Driver</span>";
                if ($cr['is_mob_demob'] > 0) $badges[] = "<span style='display:inline-block; margin-top:6px; padding:3px 8px; background:rgba(251, 191, 36, 0.15); color:#fbbf24; border-radius:4px; font-size:11px; font-weight:700;'><i class='fa fa-truck'></i> Termasuk Mob/Demob</span>";
                
                $badge_html = !empty($badges) ? "<div>" . implode("", $badges) . "</div>" : "";
                
                $html = "<div style='text-align:center; padding:12px; margin-bottom:8px; border:1px solid rgba(255,255,255,0.08); border-radius:8px; background:rgba(255,255,255,0.02);'>";
                $html .= "<div style='font-size:16px; font-weight:800; color:#fff;'>" . $cr['nama_merek'] . " " . $cr['nama_mobil'] . " &times; " . $cr['qty'] . " Unit</div>";
                $html .= "<div style='font-size:12px; color:#94a3b8; margin-top:2px;'>Tahun Kendaraan: " . $cr['tahun'] . "</div>";
                if (!in_array($details['status'], ['Menunggu Persetujuan', 'Batal', 'Cancel'])) {
                    $html .= "<div style='font-size:14px; font-weight:700; color:#fbbf24; margin-top:4px; letter-spacing:1px;'>" . $cr['nopol'] . "</div>";
                }
                $html .= $badge_html;
                $html .= "</div>";
                
                $cars_str[] = $html;
            }
            $details['nama_mobil_html'] = "<div style='display:flex; flex-direction:column; align-items:stretch; width:100%;'>" . implode("", $cars_str) . "</div>";
            $details['is_batch'] = true;
            $details['driver'] = $details['driver'] ?? 0;
            $details['mob_demob'] = $details['mob_demob'] ?? 0;
        } else {
            $details['is_batch'] = false;
            $details['driver'] = $details['driver'] ?? 0;
            $details['mob_demob'] = $details['mob_demob'] ?? 0;
        }

        $details['formatted_total'] = format_rupiah($details['total_mobil_cost'] + $details['driver'] + $details['mob_demob']);
        $details['formatted_harga'] = format_rupiah($details['harga']);
        $details['formatted_driver'] = format_rupiah($details['driver']);
        $details['formatted_mob_demob'] = format_rupiah($details['mob_demob']);
        $details['formatted_mobil_cost'] = format_rupiah($details['total_mobil_cost']);
        $details['tgl_mulai_formatted'] = IndonesiaTgl($details['tgl_mulai']);
        $details['tgl_selesai_formatted'] = IndonesiaTgl($details['tgl_selesai']);
        
        header('Content-Type: application/json');
        echo json_encode($details);
    } else {
        header("HTTP/1.1 404 Not Found");
        echo json_encode(['error' => 'Booking not found']);
    }
    exit();
}

// -------------------------------------------------------------
// ACTION: PRINT INVOICE LAYOUT
// -------------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'print_invoice') {
    $kode = isset($_GET['kode']) ? mysqli_real_escape_string($koneksidb, $_GET['kode']) : '';
    
    $stmt_print = $koneksidb->prepare("
        SELECT b.*, m.nama_mobil, m.nopol, m.harga, mr.nama_merek, u.nama_user, u.telp, u.alamat as user_alamat, cp.nama_perusahaan, cp.no_telepon as corp_telp, cp.alamat as corp_alamat 
        FROM booking b 
        JOIN mobil m ON b.id_mobil = m.id_mobil 
        JOIN merek mr ON m.id_merek = mr.id_merek 
        JOIN users u ON b.email = u.email 
        LEFT JOIN corporate_profiles cp ON b.id_corporate = cp.id_corporate
        WHERE b.kode_booking = ?
    ");
    $stmt_print->bind_param("s", $kode);
    $stmt_print->execute();
    $details = $stmt_print->get_result()->fetch_assoc();
    $stmt_print->close();
    
    if ($details && ($details['email'] == $email || $is_corporate)) {
        // Enforce that signed contract must be uploaded before invoice can be printed
        if (empty($details['file_kontrak_signed']) && !in_array($details['status'], ['Sudah Dibayar', 'Selesai', 'Cancel', 'Batal'])) {
            echo "<script>document.addEventListener('DOMContentLoaded', function() { alert('Invoice hanya dapat dicetak setelah Anda mengunggah kontrak bermaterai!'); setTimeout(function(){window.close();}, 3000); });</script>";
            exit();
        }
        $penerima = !empty($details['nama_perusahaan']) ? $details['nama_perusahaan'] : $details['nama_user'];

        // Batch Logic inside print
        $batch_id = !empty($details['batch_id']) ? $details['batch_id'] : null;
        $vehicles_str = "";
        $total_units = 0;
        
        // Use total from grand_total column we established earlier, or calculate it
        $totalsewa = $details['grand_total'] ?? ((($details['durasi'] / 30) * $details['harga']) + ($details['driver'] ?? 0) + ($details['mob_demob'] ?? 0));
        
        if ($batch_id) {
            $q_cars = mysqli_query($koneksidb, "SELECT m.nama_mobil, mk.nama_merek, m.tahun, m.nopol, COUNT(b.id_mobil) as qty FROM booking b JOIN mobil m ON b.id_mobil = m.id_mobil JOIN merek mk ON m.id_merek = mk.id_merek WHERE b.batch_id = '$batch_id' GROUP BY m.id_mobil");
            $arr_cars = [];
            while($c = mysqli_fetch_assoc($q_cars)) {
                $arr_cars[] = $c['nama_merek'] . " " . $c['nama_mobil'] . " (" . $c['nopol'] . ")";
                $total_units += $c['qty'];
            }
            $vehicles_str = implode(", ", $arr_cars);
            
            // For batch, re-calculate the exact total_sewa if not populated properly
            $q_sum = mysqli_query($koneksidb, "SELECT SUM(IFNULL(driver, 0)) as td, SUM(IFNULL(mob_demob, 0)) as tm, SUM((durasi/30) * mobil.harga) as tbm FROM booking JOIN mobil ON booking.id_mobil=mobil.id_mobil WHERE batch_id='$batch_id'");
            $sum_res = mysqli_fetch_assoc($q_sum);
            $totalsewa = $sum_res['tbm'] + $sum_res['td'] + $sum_res['tm'];
        } else {
            $vehicles_str = $details['nama_merek'] . ' ' . $details['nama_mobil'] . ' (' . $details['nopol'] . ')';
            $total_units = 1;
        }

        $deskripsi_invoice = "Pembayaran Rental $total_units Unit $vehicles_str";
        if ($details['driver'] > 0) $deskripsi_invoice .= " + Driver";
        $deskripsi_invoice .= " Periode " . date('d M Y', strtotime($details['tgl_mulai'])) . " &ndash; " . date('d M Y', strtotime($details['tgl_selesai']));
        if ($details['mob_demob'] > 0) $deskripsi_invoice .= " (+ Mob Demob)";

        // Bank Details - Hardcoded to match the authentic CV Setia Hati Zikir physical invoice
        $bank_info = "<strong>Bank : MANDIRI</strong><br><strong>No.Rekening : 110-00-1898313-7</strong><br><strong>Atas Nama : Setia Hati Zikir</strong>";
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>INVOICE & KWITANSI - <?php echo !empty($details['batch_id']) ? $details['batch_id'] : $details['kode_booking']; ?></title>
            <style>
                body { font-family: 'Arial', sans-serif; color: #333; padding: 0; background: #fff; line-height: 1.3; font-size: 11px; }
                .page-container { width: 100%; max-width: 800px; margin: 0 auto; padding: 5px 15px; box-sizing: border-box; overflow: hidden; }
                
                .header { display: flex; align-items: center; border-bottom: 2px solid #555; padding-bottom: 5px; margin-bottom: 5px; }
                .header-logo { width: 70px; height: 70px; background: #333; display: flex; align-items: center; justify-content: center; }
                .header-logo img { width: 55px; }
                .header-logo svg { height: 50px !important; width: 50px !important; }
                .header-text { margin-left: 15px; text-align: center; flex-grow: 1; }
                .header-text h1 { margin: 0; font-size: 24px; font-weight: 900; color: #4a5568; letter-spacing: 0.5px; }
                .header-text p { margin: 1px 0; font-size: 11px; font-weight: bold; color: #2d3748; }
                .header-text .email { color: #3182ce; font-weight: bold; }
                
                .double-line { border-top: 1px solid #555; height: 1px; margin-bottom: 8px; }
                
                .title-invoice { text-align: center; font-size: 14px; font-weight: 900; margin-bottom: 10px; font-family: 'Times New Roman', serif; }
                
                .top-info { display: flex; justify-content: space-between; margin-bottom: 8px; }
                .top-info-left { width: 40%; }
                .top-info-right { width: 45%; }
                .info-table { border-collapse: collapse; width: 100%; }
                .info-table td { padding: 2px 5px; vertical-align: top; }
                .info-table td:first-child { width: 80px; }
                
                .main-table { width: 100%; border-collapse: collapse; margin-bottom: 0; }
                .main-table th, .main-table td { border: 1px solid #555; padding: 5px; text-align: center; }
                .main-table th { font-weight: bold; }
                .main-table td.desc-col { text-align: left; vertical-align: top; height: auto; padding-bottom: 5px; }
                
                .bottom-section { display: flex; }
                .payment-info { width: 55%; border: 1px solid #555; border-top: none; padding: 8px; border-right: none; }
                .totals-table { width: 45%; border-collapse: collapse; }
                .totals-table td { border: 1px solid #555; padding: 4px 6px; font-weight: bold; }
                .totals-table td:first-child { width: 100px; }
                .totals-table td:last-child { text-align: right; }
                
                .separator { border-top: 2px dotted #555; margin: 15px 0; }
                
                .title-kwitansi { text-align: center; font-size: 14px; font-weight: 900; margin-bottom: 10px; font-family: 'Times New Roman', serif; }
                
                .kwitansi-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
                .kwitansi-table td { padding: 4px 5px; vertical-align: top; }
                .kwitansi-table td:first-child { width: 130px; }
                .dotted-line { border-bottom: 1px dashed #555; display: inline-block; width: 100%; min-height: 15px; padding-left: 10px; font-style: italic; }
                
                .footer-kwitansi { display: flex; justify-content: space-between; margin-top: 15px; align-items: flex-end; }
                .jumlah-box { font-size: 13px; font-weight: bold; border-top: 3px double #333; border-bottom: 1px solid #333; padding: 4px 8px; margin-bottom: 10px; }
                
                .signature-box { width: 220px; text-align: center; position: relative; }
                .signature-box p { margin: 1px 0; font-weight: bold; }
                .stamp-area { height: 60px; position: relative; margin: 3px 0; display: flex; justify-content: center; align-items: center; }
                .stamp-img { position: absolute; width: 110px; opacity: 0.8; z-index: 1; }
                .ttd-img { position: absolute; height: 50px; z-index: 2; }
                
                @media print {
                    @page { size: A4 portrait; margin: 0.4cm 0.6cm; }
                    body { padding: 0; background: #fff; margin: 0; font-size: 11px; }
                    .page-container { width: 100%; margin: 0; padding: 0 10px; box-sizing: border-box; }
                    .header-logo { width: 50px; height: 50px; }
                    .header-logo svg { height: 40px !important; width: 40px !important; }
                    .header-text h1 { font-size: 20px; }
                    .separator { margin: 8px 0; border-top: 1px dotted #555; }
                    .title-invoice, .title-kwitansi { margin-bottom: 5px; font-size: 13px; }
                    .main-table td.desc-col { height: auto; padding-bottom: 5px; }
                    .footer-kwitansi { margin-top: 8px; }
                    .double-line { margin-bottom: 5px; }
                    .top-info { margin-bottom: 5px; }
                    .main-table { margin-bottom: 0; }
                    .print-btn { display: none; }
                    .kwitansi-table { margin-bottom: 5px; }
                    .jumlah-box { margin-bottom: 5px; }
                    .stamp-area { min-height: 50px !important; }
                    .stamp-area img { width: 110px !important; }
                }
            </style>
        </head>
        <body onload="window.print()">
            <div class="page-container">
                
                <!-- HEADER -->
                <div class="header">
                    <div class="header-logo">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" style="height: 60px; width: 60px; display: inline-block;">
                          <path d="M12,35 C12,17 26,10 38,10 C46,10 50,15 50,15 C50,15 54,10 62,10 C74,10 88,17 88,35 C88,57 50,85 50,85 C50,85 12,57 12,35 Z" fill="#ef4444" />
                          <circle cx="50" cy="38" r="18" fill="#fff" />
                          <g fill="#fff">
                            <rect x="47" y="16" width="6" height="6" transform="rotate(0, 50, 38)" />
                            <rect x="47" y="16" width="6" height="6" transform="rotate(45, 50, 38)" />
                            <rect x="47" y="16" width="6" height="6" transform="rotate(90, 50, 38)" />
                            <rect x="47" y="16" width="6" height="6" transform="rotate(135, 50, 38)" />
                            <rect x="47" y="16" width="6" height="6" transform="rotate(180, 50, 38)" />
                            <rect x="47" y="16" width="6" height="6" transform="rotate(225, 50, 38)" />
                            <rect x="47" y="16" width="6" height="6" transform="rotate(270, 50, 38)" />
                            <rect x="47" y="16" width="6" height="6" transform="rotate(315, 50, 38)" />
                          </g>
                          <circle cx="50" cy="38" r="13" fill="#fff" />
                          <path d="M46 34 L 54 42 M 54 34 L 46 42" stroke="#ef4444" stroke-width="3" stroke-linecap="round" />
                        </svg>
                    </div>
                    <div class="header-text">
                        <h1>CV. SETIA HATI ZIKIR</h1>
                        <p>Perumahan Taman Pall Merah Indah No.36 Rt.19</p>
                        <p>Kel. Lingkar Selatan Kec. Pall Merah Indah Kota Jambi</p>
                        <p>Tlp/HP 0821-2524-0300 <span style="margin-left:10px;">Email <span class="email">cvsetiahatizikirz@yahoo.com</span></span></p>
                    </div>
                </div>
                <div class="double-line"></div>
                
                <!-- INVOICE SECTION -->
                <div class="title-invoice">PAYMENT INVOICE</div>
                
                <div class="top-info">
                    <div class="top-info-left">
                        Kepada Yth.<br>
                        <strong><?php echo htmlspecialchars($penerima); ?></strong>
                    </div>
                    <div class="top-info-right">
                        <table class="info-table">
                            <tr><td>No.</td><td>: <strong><?php echo !empty($details['batch_id']) ? $details['batch_id'] : $details['kode_booking']; ?></strong></td></tr>
                            <tr><td>Tanggal</td><td>: <?php echo date('d M Y', strtotime($details['tgl_booking'])); ?></td></tr>
                            <tr><td>Mata Uang</td><td>: IDR</td></tr>
                            <tr><td>No.PO</td><td>: <?php echo !empty($details['batch_id']) ? $details['batch_id'] : $details['kode_booking']; ?></td></tr>
                            <tr><td>Tgl PO</td><td>: <?php echo date('d M Y', strtotime($details['tgl_booking'])); ?></td></tr>
                        </table>
                    </div>
                </div>
                
                <table class="main-table">
                    <thead>
                        <tr>
                            <th style="width:5%;">No</th>
                            <th style="width:50%;">Deskripsi</th>
                            <th style="width:10%;">Satuan</th>
                            <th style="width:15%;">Harga</th>
                            <th style="width:20%;">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>1</td>
                            <td class="desc-col">
                                <?php echo $deskripsi_invoice; ?>
                                <br><br>
                                PO Number : <strong><?php echo !empty($details['batch_id']) ? $details['batch_id'] : $details['kode_booking']; ?></strong>
                            </td>
                            <td><?php echo $total_units; ?> unit</td>
                            <td><?php echo format_rupiah($totalsewa); ?>,-</td>
                            <td><?php echo format_rupiah($totalsewa); ?>,-</td>
                        </tr>
                    </tbody>
                </table>
                
                <div class="bottom-section">
                    <div class="payment-info">
                        Pembayaran untuk invoice mohon ditransfer ke rekening :<br>
                        <?php echo $bank_info; ?>
                    </div>
                    <table class="totals-table">
                        <tr>
                            <td>Sub Total</td>
                            <td><?php echo format_rupiah($totalsewa); ?>,-</td>
                        </tr>
                        <tr>
                            <td>Discount</td>
                            <td style="text-align: center;">-</td>
                        </tr>
                        <tr>
                            <td>Total</td>
                            <td><?php echo format_rupiah($totalsewa); ?>,-</td>
                        </tr>
                        <tr>
                            <td>PPN</td>
                            <td style="text-align: center;">-</td>
                        </tr>
                        <tr>
                            <td>Grand Total</td>
                            <td><?php echo format_rupiah($totalsewa); ?></td>
                        </tr>
                    </table>
                </div>
                
                <!-- SEPARATOR -->
                <div class="separator"></div>
                
                <!-- KWITANSI SECTION -->
                <div class="title-kwitansi">KWITANSI</div>
                
                <div style="font-weight:bold; margin-bottom:15px;">No.KW/<?php echo !empty($details['batch_id']) ? $details['batch_id'] : $details['kode_booking']; ?></div>
                
                <table class="kwitansi-table">
                    <tr>
                        <td>Banyaknya Uang</td>
                        <td>:</td>
                        <td><span class="dotted-line"><?php echo ucwords(terbilang($totalsewa)); ?></span></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td></td>
                        <td><span class="dotted-line"></span></td>
                    </tr>
                    <tr>
                        <td>Untuk Pembayaran</td>
                        <td>:</td>
                        <td><span class="dotted-line">Invoice <?php echo !empty($details['batch_id']) ? $details['batch_id'] : $details['kode_booking']; ?> <?php echo $deskripsi_invoice; ?></span></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td></td>
                        <td><span class="dotted-line"></span></td>
                    </tr>
                </table>
                
                <div class="footer-kwitansi">
                    <div>
                        <div class="jumlah-box">
                            Jumlah Rp. # <?php echo number_format($totalsewa, 0, ",", "."); ?>,- #
                        </div>
                    </div>
                    <div class="signature-box">
                        <p>Jambi, <?php echo date('d M Y'); ?></p>
                        <p>CV. SETIA HATI ZIKIR</p>
                        <div class="stamp-area" style="height: auto; min-height: 60px; margin: 3px 0;">
                            <img src="assets/images/stempel_shz.png" style="width: 120px; height: auto; mix-blend-mode: multiply;">
                        </div>
                        <p style="text-decoration: underline;">SUPANDI, SH</p>
                        <p>Direktur</p>
                    </div>
                </div>
                
                <div style="margin-top: 40px; text-align: center;" class="print-btn">
                    <button onclick="window.print()" style="padding: 10px 20px; background: #333; color: #fff; border: none; font-weight: bold; cursor: pointer;">Cetak Dokumen</button>
                </div>
                
            </div>
        </body>
        </html>
        <?php
    } else {
        echo "Akses ditolak atau invoice tidak ditemukan.";
    }
    exit();
}

// -------------------------------------------------------------
// ACTION: EXTEND BOOKING (Corporate Repeat Order / 1-Click Perpanjang Sewa)
// -------------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'extend_booking') {
    $kode = isset($_GET['kode']) ? mysqli_real_escape_string($koneksidb, $_GET['kode']) : '';
    
    // Verify ownership and details of old booking
    $stmt_old = $koneksidb->prepare("SELECT * FROM booking WHERE kode_booking = ?");
    $stmt_old->bind_param("s", $kode);
    $stmt_old->execute();
    $old_booking = $stmt_old->get_result()->fetch_assoc();
    $stmt_old->close();
    
    if ($old_booking && ($old_booking['email'] == $email || ($is_corporate && $old_booking['id_corporate'] == $id_corporate))) {
        // Calculate new dates
        $old_selesai = $old_booking['tgl_selesai'];
        $new_fromdate = date('Y-m-d', strtotime($old_selesai . ' +1 day'));
        
        // If the calculated new start date is in the past compared to today, start from tomorrow instead
        $today = date('Y-m-d');
        if ($new_fromdate < $today) {
            $new_fromdate = date('Y-m-d', strtotime($today . ' +1 day'));
        }
        
        $durasi = $old_booking['durasi']; // Keep same duration as old booking
        $new_todate = date('Y-m-d', strtotime($new_fromdate . ' +' . $durasi . ' days -1 day'));
        
        // Create new booking code
        $new_kode = buatKode("booking", "TRX");
        
        // Transition status immediately to "Menunggu Pembayaran" for faster billing loop
        $status_new = "Menunggu Pembayaran";
        $tgl_booking = date('Y-m-d');
        
        // Insert new booking
        $stmt_insert = $koneksidb->prepare("
            INSERT INTO booking (kode_booking, id_mobil, tgl_mulai, tgl_selesai, durasi, driver, status, email, id_corporate, pickup, tgl_booking, mob_demob) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt_insert->bind_param(
            "ssssisssissi", 
            $new_kode, 
            $old_booking['id_mobil'], 
            $new_fromdate, 
            $new_todate, 
            $durasi, 
            $old_booking['driver'], 
            $status_new, 
            $old_booking['email'], 
            $old_booking['id_corporate'], 
            $old_booking['pickup'], 
            $tgl_booking, 
            $old_booking['mob_demob']
        );
        
        if ($stmt_insert->execute()) {
            $_SESSION['flash_alert'] = 'Sewa berhasil diperpanjang! Kode Sewa Baru: #' . $new_kode . '. Silakan lakukan proses pembayaran untuk periode baru ini.';
        } else {
            $_SESSION['flash_alert'] = 'Ops, gagal memproses perpanjangan sewa: ' . $stmt_insert->error;
        }
        $stmt_insert->close();
    } else {
        $_SESSION['flash_alert'] = 'Akses ditolak atau referensi sewa tidak valid.';
    }
    
    header("Location: corporate-dashboard.php?tab=bookings");
    exit();
}

// -------------------------------------------------------------
// ACTION: CANCEL BOOKING (B2C Only - If pending payment)
// -------------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'cancel_booking') {
    $kode = isset($_GET['kode']) ? mysqli_real_escape_string($koneksidb, $_GET['kode']) : '';
    
    // Verify ownership and status
    $stmt_chk = $koneksidb->prepare("SELECT email, status, batch_id, id_mobil FROM booking WHERE kode_booking = ?");
    $stmt_chk->bind_param("s", $kode);
    $stmt_chk->execute();
    $chk = $stmt_chk->get_result()->fetch_assoc();
    $stmt_chk->close();
    
    if ($chk && $chk['email'] == $email && $chk['status'] == 'Menunggu Persetujuan') {
        $cancel_batch_id = !empty($chk['batch_id']) ? $chk['batch_id'] : null;

        if ($cancel_batch_id) {
            // Cancel all bookings in the batch and revert all vehicles
            $stmt_upd = $koneksidb->prepare("UPDATE booking SET status = 'Batal', catatan = '(dibatalkan oleh penyewa)' WHERE batch_id = ?");
            $stmt_upd->bind_param("s", $cancel_batch_id);
            $stmt_upd->execute();
            $stmt_upd->close();

            $cars_q = mysqli_query($koneksidb, "SELECT id_mobil FROM booking WHERE batch_id = '" . mysqli_real_escape_string($koneksidb, $cancel_batch_id) . "'");
            while ($car_row = mysqli_fetch_assoc($cars_q)) {
                mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'available' WHERE id_mobil = '{$car_row['id_mobil']}'");
            }
        } else {
            // Cancel single booking and revert vehicle
            $stmt_upd = $koneksidb->prepare("UPDATE booking SET status = 'Batal', catatan = '(dibatalkan oleh penyewa)' WHERE kode_booking = ?");
            $stmt_upd->bind_param("s", $kode);
            $stmt_upd->execute();
            $stmt_upd->close();

            mysqli_query($koneksidb, "UPDATE mobil SET status_kendaraan = 'available' WHERE id_mobil = '{$chk['id_mobil']}'");
        }
        $_SESSION['flash_alert'] = 'Pemesanan berhasil dibatalkan!';
    } else {
        $_SESSION['flash_alert'] = 'Pemesanan tidak dapat dibatalkan.';
    }
    header("Location: corporate-dashboard.php?tab=bookings");
    exit();
}

// -------------------------------------------------------------
// ACTION: DELETE DOCUMENT (Non-destructive Profile Doc Cleanup)
// -------------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'delete_doc') {
    $doc = $_GET['doc'];
    $valid = false;
    
    if (!$is_corporate && ($doc == 'ktp' || $doc == 'kk')) {
        // Individual Documents (ktp / sim)
        $old_file = $user[$doc];
        if (!empty($old_file) && file_exists('image/id/' . $old_file)) {
            @unlink('image/id/' . $old_file);
        }
        
        $stmt_del = $koneksidb->prepare("UPDATE users SET $doc = '' WHERE email = ?");
        $stmt_del->bind_param("s", $email);
        if ($stmt_del->execute()) {
            $valid = true;
        }
        $stmt_del->close();
    } elseif ($is_corporate && $id_corporate && ($doc == 'npwp' || $doc == 'siup')) {
        // Corporate Documents (npwp / siup/nib)
        $old_file = $corporate_profile[$doc];
        if (!empty($old_file) && file_exists('image/id/' . $old_file)) {
            @unlink('image/id/' . $old_file);
        }
        
        $stmt_del = $koneksidb->prepare("UPDATE corporate_profiles SET $doc = '' WHERE id_corporate = ?");
        $stmt_del->bind_param("i", $id_corporate);
        if ($stmt_del->execute()) {
            $valid = true;
        }
        $stmt_del->close();
    }
    
    if ($valid) {
        $_SESSION['flash_alert'] = 'Dokumen berhasil dihapus!';
    } else {
        $_SESSION['flash_alert'] = 'Gagal menghapus dokumen. Silakan coba lagi.';
    }
    header("Location: corporate-dashboard.php?tab=profile");
    exit();
}

// -------------------------------------------------------------
// ACTION: UPDATE PROFILE (With File size validation and replace)
// -------------------------------------------------------------
if (isset($_POST['update_profile'])) {
    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
    $max_size = 5 * 1024 * 1024; // 5MB limit
    $upload_dir = 'image/id/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $name = trim($_POST['fullname']);
    $telp = trim($_POST['phone']);
    $alamat = trim($_POST['alamat']);
    
    if ($is_corporate) {
        // B2B Update
        $nama_perusahaan = trim($_POST['nama_perusahaan']);
        $bidang_usaha = trim($_POST['bidang_usaha']);
        $jabatan = trim($_POST['jabatan']);
        
        $new_npwp = $corporate_profile['npwp'];
        $new_siup = $corporate_profile['siup'];
        
        // Process NPWP
        if (isset($_FILES['npwp']) && $_FILES['npwp']['error'] == 0) {
            $file_ext = strtolower(pathinfo($_FILES['npwp']['name'], PATHINFO_EXTENSION));
            if (in_array($file_ext, $allowed_ext) && $_FILES['npwp']['size'] <= $max_size) {
                // Delete old NPWP
                if (!empty($corporate_profile['npwp']) && file_exists($upload_dir . $corporate_profile['npwp'])) {
                    @unlink($upload_dir . $corporate_profile['npwp']);
                }
                $new_npwp = bin2hex(random_bytes(16)) . '.' . $file_ext;
                move_uploaded_file($_FILES['npwp']['tmp_name'], $upload_dir . $new_npwp);
            } else {
                $_SESSION['flash_alert'] = 'Gagal upload NPWP! Format tidak sesuai atau ukuran > 5MB.';
                header("Location: corporate-dashboard.php?tab=profile");
                exit();
            }
        }
        
        // Process SIUP
        if (isset($_FILES['siup']) && $_FILES['siup']['error'] == 0) {
            $file_ext = strtolower(pathinfo($_FILES['siup']['name'], PATHINFO_EXTENSION));
            if (in_array($file_ext, $allowed_ext) && $_FILES['siup']['size'] <= $max_size) {
                // Delete old SIUP
                if (!empty($corporate_profile['siup']) && file_exists($upload_dir . $corporate_profile['siup'])) {
                    @unlink($upload_dir . $corporate_profile['siup']);
                }
                $new_siup = bin2hex(random_bytes(16)) . '.' . $file_ext;
                move_uploaded_file($_FILES['siup']['tmp_name'], $upload_dir . $new_siup);
            } else {
                $_SESSION['flash_alert'] = 'Gagal upload SIUP/NIB! Format tidak sesuai atau ukuran > 5MB.';
                header("Location: corporate-dashboard.php?tab=profile");
                exit();
            }
        }
        
        // Execute updates
        $stmt_user = $koneksidb->prepare("UPDATE users SET nama_user = ?, telp = ?, alamat = ? WHERE email = ?");
        $stmt_user->bind_param("ssss", $name, $telp, $alamat, $email);
        $stmt_user->execute();
        $stmt_user->close();
        
        $stmt_corp = $koneksidb->prepare("UPDATE corporate_profiles SET nama_perusahaan = ?, pic_name = ?, pic_telp = ?, alamat = ?, bidang_usaha = ?, jabatan = ?, npwp = ?, siup = ? WHERE id_corporate = ?");
        $stmt_corp->bind_param("ssssssssi", $nama_perusahaan, $name, $telp, $alamat, $bidang_usaha, $jabatan, $new_npwp, $new_siup, $id_corporate);
        
        if ($stmt_corp->execute()) {
            $_SESSION['flash_alert'] = 'Profil Korporat Berhasil Diperbarui!';
        } else {
            $_SESSION['flash_alert'] = 'Ops, terjadi kesalahan saat memperbarui profil.';
        }
        $stmt_corp->close();
        
    } else {
        // B2C Update
        $new_ktp = $user['ktp'];
        $new_sim = $user['kk'];
        
        // Process KTP
        if (isset($_FILES['ktp']) && $_FILES['ktp']['error'] == 0) {
            $file_ext = strtolower(pathinfo($_FILES['ktp']['name'], PATHINFO_EXTENSION));
            if (in_array($file_ext, $allowed_ext) && $_FILES['ktp']['size'] <= $max_size) {
                // Delete old KTP
                if (!empty($user['ktp']) && file_exists($upload_dir . $user['ktp'])) {
                    @unlink($upload_dir . $user['ktp']);
                }
                $new_ktp = bin2hex(random_bytes(16)) . '.' . $file_ext;
                move_uploaded_file($_FILES['ktp']['tmp_name'], $upload_dir . $new_ktp);
            } else {
                $_SESSION['flash_alert'] = 'Gagal upload KTP! Format tidak sesuai atau ukuran > 5MB.';
                header("Location: corporate-dashboard.php?tab=profile");
                exit();
            }
        }
        
        // Process SIM (kk)
        if (isset($_FILES['sim']) && $_FILES['sim']['error'] == 0) {
            $file_ext = strtolower(pathinfo($_FILES['sim']['name'], PATHINFO_EXTENSION));
            if (in_array($file_ext, $allowed_ext) && $_FILES['sim']['size'] <= $max_size) {
                // Delete old SIM
                if (!empty($user['kk']) && file_exists($upload_dir . $user['kk'])) {
                    @unlink($upload_dir . $user['kk']);
                }
                $new_sim = bin2hex(random_bytes(16)) . '.' . $file_ext;
                move_uploaded_file($_FILES['sim']['tmp_name'], $upload_dir . $new_sim);
            } else {
                $_SESSION['flash_alert'] = 'Gagal upload SIM! Format tidak sesuai atau ukuran > 5MB.';
                header("Location: corporate-dashboard.php?tab=profile");
                exit();
            }
        }
        
        // Update B2C Profile
        $stmt_user = $koneksidb->prepare("UPDATE users SET nama_user = ?, telp = ?, alamat = ?, ktp = ?, kk = ? WHERE email = ?");
        $stmt_user->bind_param("ssssss", $name, $telp, $alamat, $new_ktp, $new_sim, $email);
        if ($stmt_user->execute()) {
            $_SESSION['flash_alert'] = 'Profil Anda Berhasil Diperbarui!';
        } else {
            $_SESSION['flash_alert'] = 'Ops, terjadi kesalahan saat memperbarui profil.';
        }
        $stmt_user->close();
    }
    
    header("Location: corporate-dashboard.php?tab=profile");
    exit();
}

// -------------------------------------------------------------
// ACTION: SUBMIT SIGNED CONTRACT (Client Uploads Signed/Stamped SPA)
// -------------------------------------------------------------
if (isset($_POST['submit_signed_contract'])) {
    $receipt_dir = 'image/bukti/';
    if (!is_dir($receipt_dir)) {
        mkdir($receipt_dir, 0755, true);
    }
    
    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
    $max_size = 5 * 1024 * 1024; // 5MB limit
    
    $kode_booking = $_POST['contract_ref_id'];
    
    // Verify booking ownership and status
    $stmt_book_chk = $koneksidb->prepare("SELECT email, status FROM booking WHERE kode_booking = ?");
    $stmt_book_chk->bind_param("s", $kode_booking);
    $stmt_book_chk->execute();
    $book_data = $stmt_book_chk->get_result()->fetch_assoc();
    $stmt_book_chk->close();
    
    if ($book_data && ($book_data['email'] == $email || $is_corporate) && ($book_data['status'] == 'Menunggu Persetujuan Kontrak' || ($book_data['status'] == 'Menunggu Pembayaran' && empty($book_data['file_kontrak_signed'])))) {
        if (isset($_FILES['bukti_kontrak']) && $_FILES['bukti_kontrak']['error'] == 0) {
            $file_ext = strtolower(pathinfo($_FILES['bukti_kontrak']['name'], PATHINFO_EXTENSION));
            
            if (in_array($file_ext, $allowed_ext) && $_FILES['bukti_kontrak']['size'] <= $max_size) {
                $new_signed_contract = "SIGNED_CONTRACT_" . $kode_booking . "_" . time() . '.' . $file_ext;
                
                if (move_uploaded_file($_FILES['bukti_kontrak']['tmp_name'], $receipt_dir . $new_signed_contract)) {
                    $status_new = "Menunggu Pembayaran";
                    
                    // Fetch batch_id if exists
                    $res_batch = mysqli_query($koneksidb, "SELECT batch_id FROM booking WHERE kode_booking='$kode_booking'");
                    $batch_row = mysqli_fetch_assoc($res_batch);
                    $batch_id = ($batch_row && !empty($batch_row['batch_id'])) ? $batch_row['batch_id'] : null;

                    if ($batch_id) {
                        $stmt_book = $koneksidb->prepare("UPDATE booking SET file_kontrak_signed = ?, status = ? WHERE batch_id = ?");
                        $stmt_book->bind_param("sss", $new_signed_contract, $status_new, $batch_id);
                    } else {
                        $stmt_book = $koneksidb->prepare("UPDATE booking SET file_kontrak_signed = ?, status = ? WHERE kode_booking = ?");
                        $stmt_book->bind_param("sss", $new_signed_contract, $status_new, $kode_booking);
                    }
                    
                    if ($stmt_book->execute()) {
                        $_SESSION['flash_alert'] = 'Kontrak bermaterai berhasil diunggah! Pemesanan Anda kini disetujui, silakan lakukan proses pembayaran sewa.';
                    } else {
                        $_SESSION['flash_alert'] = 'Ops, gagal memperbarui status pemesanan.';
                    }
                    $stmt_book->close();
                } else {
                    $_SESSION['flash_alert'] = 'Gagal menyimpan berkas kontrak bermaterai.';
                }
            } else {
                $_SESSION['flash_alert'] = 'Format file kontrak tidak valid (harus PDF/JPG/PNG/DOC/DOCX) atau ukuran melebihi 5MB!';
            }
        } else {
            $_SESSION['flash_alert'] = 'Berkas kontrak bermaterai wajib diunggah.';
        }
    } else {
        $_SESSION['flash_alert'] = 'Referensi pemesanan tidak ditemukan atau status tidak sesuai.';
    }
    
    header("Location: corporate-dashboard.php?tab=bookings");
    exit();
}

// -------------------------------------------------------------
// ACTION: SUBMIT PAYMENT (Upload Receipt with 5MB validation)
// -------------------------------------------------------------
if (isset($_POST['submit_payment'])) {
    $receipt_dir = 'image/bukti/';
    if (!is_dir($receipt_dir)) {
        mkdir($receipt_dir, 0755, true);
    }
    
    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
    $max_size = 5 * 1024 * 1024;
    
    $ref_id = $_POST['ref_id'];
    $bank_tujuan = trim($_POST['bank_tujuan']);
    $nama_pengirim = trim($_POST['nama_pengirim']);
    $metode = "Transfer Bank - " . $bank_tujuan;
    // Strip everything except numbers to sanitize formatted Rupiah string
    $jumlah_bayar = preg_replace('/[^0-9]/', '', $_POST['jumlah_bayar']);
    
    if (isset($_FILES['bukti_transfer']) && $_FILES['bukti_transfer']['error'] == 0) {
        $file_ext = strtolower(pathinfo($_FILES['bukti_transfer']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_ext) && $_FILES['bukti_transfer']['size'] <= $max_size) {
            $new_receipt = bin2hex(random_bytes(16)) . '.' . $file_ext;
            
            if (move_uploaded_file($_FILES['bukti_transfer']['tmp_name'], $receipt_dir . $new_receipt)) {
                if ($is_corporate) {
                    // For Corporate B2B: support both invoice and direct booking payments
                    $invoice_no = $ref_id;
                    
                    // Fetch invoice details
                    $stmt_inv = $koneksidb->prepare("SELECT id_invoice FROM invoices WHERE no_invoice = ?");
                    $stmt_inv->bind_param("s", $invoice_no);
                    $stmt_inv->execute();
                    $inv_data = $stmt_inv->get_result()->fetch_assoc();
                    $stmt_inv->close();
                    
                    if ($inv_data) {
                        $id_invoice = $inv_data['id_invoice'];
                        
                        $stmt_pay = $koneksidb->prepare("INSERT INTO payment_tracking (id_invoice, tgl_pembayaran, jumlah, metode, bukti_file, status_verifikasi, notes) VALUES (?, CURDATE(), ?, ?, ?, 'pending', ?)");
                        $notes = "Pengirim: " . $nama_pengirim;
                        $stmt_pay->bind_param("iisss", $id_invoice, $jumlah_bayar, $metode, $new_receipt, $notes);
                        
                        if ($stmt_pay->execute()) {
                            $stmt_upd = $koneksidb->prepare("UPDATE invoices SET status_invoice = 'partial', bukti_pembayaran = ?, tgl_pembayaran = CURDATE() WHERE id_invoice = ?");
                            $stmt_upd->bind_param("si", $new_receipt, $id_invoice);
                            $stmt_upd->execute();
                            $stmt_upd->close();
                            
                            $_SESSION['flash_alert'] = 'Bukti pembayaran korporat berhasil diupload! Admin akan segera memverifikasi.';
                        } else {
                            $_SESSION['flash_alert'] = 'Ops, gagal menyimpan data pembayaran.';
                        }
                        $stmt_pay->close();
                    } else {
                        // B2B direct booking payment bypass: If it's a booking, update booking status
                        $kode_booking = $ref_id;
                        $status_new = "Menunggu Validasi Pembayaran";
                        
                        $stmt_book_chk = $koneksidb->prepare("SELECT kode_booking FROM booking WHERE kode_booking = ?");
                        $stmt_book_chk->bind_param("s", $kode_booking);
                        $stmt_book_chk->execute();
                        $book_data = $stmt_book_chk->get_result()->fetch_assoc();
                        $stmt_book_chk->close();
                        
                        if ($book_data) {
                            $stmt_pay = $koneksidb->prepare("INSERT INTO payment_tracking (kode_booking, tgl_pembayaran, jumlah, metode, bukti_file, status_verifikasi, notes) VALUES (?, CURDATE(), ?, ?, ?, 'pending', ?)");
                            $stmt_pay->bind_param("sisss", $kode_booking, $jumlah_bayar, $metode, $new_receipt, $nama_pengirim);
                            $stmt_pay->execute();
                            $stmt_pay->close();

                            $res_batch = mysqli_query($koneksidb, "SELECT batch_id FROM booking WHERE kode_booking='$kode_booking'");
                            $batch_row = mysqli_fetch_assoc($res_batch);
                            $batch_id = ($batch_row && !empty($batch_row['batch_id'])) ? $batch_row['batch_id'] : null;

                            if ($batch_id) {
                                $stmt_book = $koneksidb->prepare("UPDATE booking SET bukti_bayar = ?, status = ? WHERE batch_id = ?");
                                $stmt_book->bind_param("sss", $new_receipt, $status_new, $batch_id);
                            } else {
                                $stmt_book = $koneksidb->prepare("UPDATE booking SET bukti_bayar = ?, status = ? WHERE kode_booking = ?");
                                $stmt_book->bind_param("sss", $new_receipt, $status_new, $kode_booking);
                            }
                            
                            if ($stmt_book->execute()) {
                                $_SESSION['flash_alert'] = 'Bukti pembayaran penyewaan korporat berhasil diupload! Admin akan memverifikasi.';
                            } else {
                                $_SESSION['flash_alert'] = 'Ops, gagal memperbarui status pemesanan.';
                            }
                            $stmt_book->close();
                        } else {
                            $_SESSION['flash_alert'] = 'Referensi Tagihan atau Booking tidak ditemukan.';
                        }
                    }
                } else {
                    // For B2C: update booking status and insert into payment_tracking
                    $kode_booking = $ref_id;
                    $status_new = "Menunggu Validasi Pembayaran";
                    
                    $stmt_pay = $koneksidb->prepare("INSERT INTO payment_tracking (kode_booking, tgl_pembayaran, jumlah, metode, bukti_file, status_verifikasi, notes) VALUES (?, CURDATE(), ?, ?, ?, 'pending', ?)");
                    $stmt_pay->bind_param("sisss", $kode_booking, $jumlah_bayar, $metode, $new_receipt, $nama_pengirim);
                    $stmt_pay->execute();
                    $stmt_pay->close();

                    $res_batch = mysqli_query($koneksidb, "SELECT batch_id FROM booking WHERE kode_booking='$kode_booking'");
                    $batch_row = mysqli_fetch_assoc($res_batch);
                    $batch_id = ($batch_row && !empty($batch_row['batch_id'])) ? $batch_row['batch_id'] : null;

                    if ($batch_id) {
                        $stmt_book = $koneksidb->prepare("UPDATE booking SET bukti_bayar = ?, status = ? WHERE batch_id = ?");
                        $stmt_book->bind_param("sss", $new_receipt, $status_new, $batch_id);
                    } else {
                        $stmt_book = $koneksidb->prepare("UPDATE booking SET bukti_bayar = ?, status = ? WHERE kode_booking = ?");
                        $stmt_book->bind_param("sss", $new_receipt, $status_new, $kode_booking);
                    }
                    
                    if ($stmt_book->execute()) {
                        $_SESSION['flash_alert'] = 'Bukti pembayaran penyewaan berhasil diupload! Admin akan memverifikasi.';
                    } else {
                        $_SESSION['flash_alert'] = 'Ops, gagal memperbarui status pemesanan.';
                    }
                    $stmt_book->close();
                }
            } else {
                $_SESSION['flash_alert'] = 'Gagal menyimpan bukti transfer.';
            }
        } else {
            $_SESSION['flash_alert'] = 'Format file tidak valid atau ukuran file melebihi 5MB!';
        }
    } else {
        $_SESSION['flash_alert'] = 'Bukti transfer wajib diupload.';
    }
    
    header("Location: corporate-dashboard.php?tab=bookings");
    exit();
}

// -------------------------------------------------------------
// DATA ENGINE: PULL STATS & RECENT TRANSACTIONS
// -------------------------------------------------------------
if ($is_corporate) {
    // Total Bookings (corporate requests)
    $stmt_q = $koneksidb->prepare("SELECT COUNT(DISTINCT IFNULL(batch_id, kode_booking)) as total FROM booking WHERE id_corporate = ?");
    $stmt_q->bind_param("i", $id_corporate);
    $stmt_q->execute();
    $total_pengajuan = $stmt_q->get_result()->fetch_assoc()['total'];
    $stmt_q->close();
    
    // Active Assignments
    $stmt_a = $koneksidb->prepare("SELECT COUNT(DISTINCT IFNULL(batch_id, kode_booking)) as total FROM booking WHERE id_corporate = ? AND status IN ('Dibayar Sebagian', 'Sudah Dibayar', 'Aktif')");
    $stmt_a->bind_param("i", $id_corporate);
    $stmt_a->execute();
    $aktif_berjalan = $stmt_a->get_result()->fetch_assoc()['total'];
    $stmt_a->close();
    
    // Pending Invoices
    $stmt_i = $koneksidb->prepare("SELECT COUNT(*) as total FROM invoices WHERE id_corporate = ? AND status_invoice IN ('sent', 'partial', 'overdue')");
    $stmt_i->bind_param("i", $id_corporate);
    $stmt_i->execute();
    $invoice_pending = $stmt_i->get_result()->fetch_assoc()['total'];
    $stmt_i->close();
    
    // Completed Leases
    $stmt_s = $koneksidb->prepare("SELECT COUNT(DISTINCT IFNULL(batch_id, kode_booking)) as total FROM booking WHERE id_corporate = ? AND status = 'Selesai'");
    $stmt_s->bind_param("i", $id_corporate);
    $stmt_s->execute();
    $sewa_selesai = $stmt_s->get_result()->fetch_assoc()['total'];
    $stmt_s->close();
    
    // Fetch Recent Booking for timeline status
    $stmt_latest = $koneksidb->prepare("SELECT * FROM booking WHERE id_corporate = ? ORDER BY tgl_booking DESC LIMIT 1");
    $stmt_latest->bind_param("i", $id_corporate);
    $stmt_latest->execute();
    $latest_trx = $stmt_latest->get_result()->fetch_assoc();
    $stmt_latest->close();
    
    // Recent Bookings list
    $stmt_blist = $koneksidb->prepare("SELECT b.batch_id, MAX(b.kode_booking) as kode_booking, MAX(b.tgl_booking) as tgl_booking, MAX(b.tgl_mulai) as tgl_mulai, MAX(b.tgl_selesai) as tgl_selesai, MAX(b.durasi) as durasi, MAX(b.status) as status, MAX(b.file_kontrak) as file_kontrak, MAX(b.file_kontrak_signed) as file_kontrak_signed, SUM((b.durasi / 30) * m.harga) + SUM(IFNULL(b.driver,0)) + SUM(IFNULL(b.mob_demob,0)) as grand_total, GROUP_CONCAT(m.nama_mobil SEPARATOR ', ') as nama_mobil, COUNT(b.id_mobil) as total_units FROM booking b LEFT JOIN mobil m ON b.id_mobil = m.id_mobil WHERE b.id_corporate = ? GROUP BY IFNULL(b.batch_id, b.kode_booking) ORDER BY MAX(b.tgl_booking) DESC");
    $stmt_blist->bind_param("i", $id_corporate);
    $stmt_blist->execute();
    $bookings_result = $stmt_blist->get_result();
    $stmt_blist->close();
    
    // Invoices list
    $stmt_invs = $koneksidb->prepare("SELECT * FROM invoices WHERE id_corporate = ? ORDER BY tgl_invoice DESC");
    $stmt_invs->bind_param("i", $id_corporate);
    $stmt_invs->execute();
    $invoices_result = $stmt_invs->get_result();
    $stmt_invs->close();
    
    // Contracts list
    $stmt_cont = $koneksidb->prepare("SELECT * FROM contracts WHERE id_corporate = ? ORDER BY tgl_buat DESC");
    $stmt_cont->bind_param("i", $id_corporate);
    $stmt_cont->execute();
    $contracts_result = $stmt_cont->get_result();
    $stmt_cont->close();
    
    // Quotes list
    $stmt_quotes = $koneksidb->prepare("SELECT * FROM quote_requests WHERE email = ? ORDER BY created_at DESC");
    $stmt_quotes->bind_param("s", $email);
    $stmt_quotes->execute();
    $quotes_result = $stmt_quotes->get_result();
    $stmt_quotes->close();
} else {
    // B2C individual totals
    // Total Bookings
    $stmt_q = $koneksidb->prepare("SELECT COUNT(DISTINCT IFNULL(batch_id, kode_booking)) as total FROM booking WHERE email = ?");
    $stmt_q->bind_param("s", $email);
    $stmt_q->execute();
    $total_pengajuan = $stmt_q->get_result()->fetch_assoc()['total'];
    $stmt_q->close();
    
    // Active Bookings (Aktif / Confirmed)
    $stmt_a = $koneksidb->prepare("SELECT COUNT(DISTINCT IFNULL(batch_id, kode_booking)) as total FROM booking WHERE email = ? AND status IN ('Dibayar Sebagian', 'Sudah Dibayar', 'Aktif')");
    $stmt_a->bind_param("s", $email);
    $stmt_a->execute();
    $aktif_berjalan = $stmt_a->get_result()->fetch_assoc()['total'];
    $stmt_a->close();
    
    // Pending Payment
    $stmt_i = $koneksidb->prepare("SELECT COUNT(*) as total FROM booking WHERE email = ? AND status = 'Menunggu Pembayaran'");
    $stmt_i->bind_param("s", $email);
    $stmt_i->execute();
    $invoice_pending = $stmt_i->get_result()->fetch_assoc()['total'];
    $stmt_i->close();
    
    // Completed Leases
    $stmt_s = $koneksidb->prepare("SELECT COUNT(DISTINCT IFNULL(batch_id, kode_booking)) as total FROM booking WHERE email = ? AND status = 'Selesai'");
    $stmt_s->bind_param("s", $email);
    $stmt_s->execute();
    $sewa_selesai = $stmt_s->get_result()->fetch_assoc()['total'];
    $stmt_s->close();
    
    // Latest transaction timeline
    $stmt_latest = $koneksidb->prepare("SELECT b.*, m.nama_mobil FROM booking b LEFT JOIN mobil m ON b.id_mobil = m.id_mobil WHERE b.email = ? ORDER BY b.tgl_booking DESC LIMIT 1");
    $stmt_latest->bind_param("s", $email);
    $stmt_latest->execute();
    $latest_trx = $stmt_latest->get_result()->fetch_assoc();
    $stmt_latest->close();
    
    // Recent Bookings list
    $stmt_blist = $koneksidb->prepare("SELECT b.batch_id, MAX(b.kode_booking) as kode_booking, MAX(b.tgl_booking) as tgl_booking, MAX(b.tgl_mulai) as tgl_mulai, MAX(b.tgl_selesai) as tgl_selesai, MAX(b.durasi) as durasi, MAX(b.status) as status, MAX(b.file_kontrak) as file_kontrak, MAX(b.file_kontrak_signed) as file_kontrak_signed, SUM((b.durasi / 30) * m.harga) + SUM(IFNULL(b.driver,0)) + SUM(IFNULL(b.mob_demob,0)) as grand_total, GROUP_CONCAT(m.nama_mobil SEPARATOR ', ') as nama_mobil, COUNT(b.id_mobil) as total_units FROM booking b LEFT JOIN mobil m ON b.id_mobil = m.id_mobil WHERE b.email = ? GROUP BY IFNULL(b.batch_id, b.kode_booking) ORDER BY MAX(b.tgl_booking) DESC");
    $stmt_blist->bind_param("s", $email);
    $stmt_blist->execute();
    $bookings_result = $stmt_blist->get_result();
    $stmt_blist->close();
}

$today = date('Y-m-d');
$user_overdue_list = [];
if ($is_corporate && $id_corporate) {
    $q_user_overdue = mysqli_query($koneksidb, "SELECT b.kode_booking, b.tgl_selesai, m.nama_mobil, m.nopol, mk.nama_merek FROM booking b JOIN mobil m ON b.id_mobil = m.id_mobil JOIN merek mk ON m.id_merek = mk.id_merek WHERE b.id_corporate = '$id_corporate' AND b.status = 'Sudah Dibayar' AND b.tgl_selesai < '$today' ORDER BY b.tgl_selesai ASC");
} else {
    $q_user_overdue = mysqli_query($koneksidb, "SELECT b.kode_booking, b.tgl_selesai, m.nama_mobil, m.nopol, mk.nama_merek FROM booking b JOIN mobil m ON b.id_mobil = m.id_mobil JOIN merek mk ON m.id_merek = mk.id_merek WHERE b.email = '$email' AND b.status = 'Sudah Dibayar' AND b.tgl_selesai < '$today' ORDER BY b.tgl_selesai ASC");
}
while ($row_ov = mysqli_fetch_assoc($q_user_overdue)) {
    $user_overdue_list[] = $row_ov;
}
$cnt_user_overdue = count($user_overdue_list);

$active_tab = $_GET['tab'] ?? 'dashboard';
if ($active_tab == 'sewa') {
    $active_tab = 'bookings';
}
?>
<!DOCTYPE HTML>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Portal Penyewa – CV Setia Hati Zikir</title>
    <!--Bootstrap -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css" type="text/css">
    <!--Custome Style -->
    <link rel="stylesheet" href="assets/css/style.css" type="text/css">
    <!--FontAwesome Font Style -->
    <link href="assets/css/font-awesome.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Portal Specific CSS -->
    <link href="assets/css/corporate-dashboard.css" rel="stylesheet" />
</head>
<body>

<!-- Header Global -->
<?php include('includes/header.php'); ?>

<!-- Portal Wrapper -->
<div class="portal-container">
    <div class="row">
        <!-- LEFT SIDEBAR -->
        <div class="col-md-3">
            <div class="portal-sidebar">
                <div class="user-avatar-container">
                    <div class="user-avatar-circle">
                        <?php 
                        if ($is_corporate && $corporate_profile) {
                            echo strtoupper(substr($corporate_profile['nama_perusahaan'], 0, 2));
                        } else {
                            echo strtoupper(substr($user['nama_user'], 0, 2));
                        }
                        ?>
                    </div>
                    <h4 class="user-profile-name">
                        <?php 
                        if ($is_corporate && $corporate_profile) {
                            echo htmlspecialchars($corporate_profile['nama_perusahaan']);
                        } else {
                            echo htmlspecialchars($user['nama_user']);
                        }
                        ?>
                    </h4>
                    <?php if ($is_corporate) { ?>
                    <p class="user-profile-role">
                        <?php echo 'PIC: ' . htmlspecialchars($corporate_profile['pic_name'] ?? ''); ?>
                    </p>
                    <?php } ?>
                    <span class="user-badge-pill" style="<?php echo $is_corporate ? '' : 'background: rgba(16,185,129,0.15); color: #34d399; border-color: rgba(16,185,129,0.3);'; ?>">
                        <i class="fa <?php echo $is_corporate ? 'fa-building' : 'fa-user'; ?>"></i> 
                        <?php echo $is_corporate ? 'Perusahaan' : 'Individu'; ?>
                    </span>
                </div>

                <ul class="portal-nav-menu">
                    <li>
                        <a href="?tab=dashboard" class="portal-nav-link <?php echo $active_tab == 'dashboard' ? 'active' : ''; ?>">
                            <span><i class="fa fa-dashboard"></i> Beranda</span>
                        </a>
                    </li>
                    <?php if ($is_corporate) { ?>
                    <li>
                        <a href="?tab=quotes" class="portal-nav-link <?php echo $active_tab == 'quotes' ? 'active' : ''; ?>">
                            <span><i class="fa fa-paper-plane-o"></i> Riwayat Penawaran</span>
                        </a>
                    </li>
                    <?php } ?>
                    <li>
                        <a href="?tab=bookings" class="portal-nav-link <?php echo $active_tab == 'bookings' ? 'active' : ''; ?>">
                            <span><i class="fa fa-calendar-check-o"></i> Riwayat Sewa</span>
                            <?php if ($cnt_user_overdue > 0): ?>
                            <span class="nav-link-badge-dot" style="background-color: #ef4444; box-shadow: 0 0 8px #ef4444;"></span>
                            <?php elseif ($invoice_pending > 0): ?>
                            <span class="nav-link-badge-dot"></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="?tab=invoice" class="portal-nav-link <?php echo $active_tab == 'invoice' ? 'active' : ''; ?>">
                            <span><i class="fa fa-file-text-o"></i> Invoice</span>
                        </a>
                    </li>
                    <li>
                        <a href="?tab=payment" class="portal-nav-link <?php echo $active_tab == 'payment' ? 'active' : ''; ?>">
                            <span><i class="fa fa-upload"></i> Upload Pembayaran</span>
                        </a>
                    </li>
                    <li>
                        <a href="?tab=contracts" class="portal-nav-link <?php echo $active_tab == 'contracts' ? 'active' : ''; ?>">
                            <span><i class="fa fa-file-archive-o"></i> Kontrak</span>
                        </a>
                    </li>
                    <li>
                        <a href="?tab=profile" class="portal-nav-link <?php echo $active_tab == 'profile' ? 'active' : ''; ?>">
                            <span><i class="fa fa-user"></i> Ubah Profil</span>
                        </a>
                    </li>
                </ul>

                <a href="car-listing.php" class="portal-nav-special-btn">
                    <i class="fa fa-plus"></i> + Pengajuan Baru
                </a>
            </div>
        </div>

        <!-- RIGHT PANEL CONTENT -->
        <div class="col-md-9">
            <!-- 1. DASHBOARD TAB -->
            <div id="section-dashboard" class="portal-section <?php echo $active_tab == 'dashboard' ? 'active' : ''; ?>">
                <?php if ($cnt_user_overdue > 0) { ?>
                <!-- USER OVERDUE WARNING BANNER -->
                <div class="overdue-user-banner" style="background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.25); border-radius: 10px; padding: 20px; margin-bottom: 25px;">
                    <div style="display: flex; align-items: flex-start; gap: 15px;">
                        <div style="background: #ef4444; color: #fff; width: 44px; height: 44px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; box-shadow: 0 4px 12px rgba(239,68,68,0.25);"><i class="fa fa-exclamation-circle"></i></div>
                        <div style="flex-grow: 1;">
                            <h4 style="margin: 0 0 6px 0; font-weight: 800; font-size: 15px; color: #fca5a5; letter-spacing: 0.5px; text-transform: uppercase;">⚠️ PERINGATAN: KENDARAAN MELEWATI MASA SEWA</h4>
                            <p style="margin: 0 0 16px 0; color: #e2e8f0; font-size: 13px; line-height: 1.5;">Anda memiliki unit armada yang telah melewati batas tanggal pengembalian. Harap segera mengembalikan unit kendaraan ke pool kami, atau lakukan <strong>Perpanjang Sewa</strong> langsung untuk periode berikutnya.</p>
                            
                            <div style="background: rgba(0, 0, 0, 0.2); border-radius: 8px; overflow: hidden; border: 1px solid rgba(255,255,255,0.05);">
                                <table style="width: 100%; font-size: 12px; border-collapse: collapse; text-align: left; color: #cbd5e1;">
                                    <thead>
                                        <tr style="background: rgba(239, 68, 68, 0.15); color: #fca5a5; font-weight: 700;">
                                            <th style="padding: 10px 15px;">Kode Booking</th>
                                            <th style="padding: 10px 15px;">Kendaraan</th>
                                            <th style="padding: 10px 15px;">Tgl Selesai</th>
                                            <th style="padding: 10px 15px; text-align: right;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($user_overdue_list as $ov) { ?>
                                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                            <td style="padding: 12px 15px; font-weight: 700; color: var(--gold);">#<?php echo htmlspecialchars($ov['kode_booking']); ?></td>
                                            <td style="padding: 12px 15px; font-weight: 600; color: #fff;"><?php echo htmlspecialchars($ov['nama_merek'].' '.$ov['nama_mobil']); ?> <span style="font-size: 11px; opacity: 0.7;">(<?php echo htmlspecialchars($ov['nopol']); ?>)</span></td>
                                            <td style="padding: 12px 15px; color: #ef4444; font-weight: bold;"><?php echo date('d M Y', strtotime($ov['tgl_selesai'])); ?></td>
                                            <td style="padding: 12px 15px; text-align: right;">
                                                <a href="corporate-dashboard.php?action=extend_booking&kode=<?php echo urlencode($ov['kode_booking']); ?>" onclick="return confirm('Apakah Anda yakin ingin memperpanjang sewa armada ini untuk 30 hari ke depan?');" style="background: var(--gold); color: #000; padding: 5px 12px; border-radius: 4px; font-weight: 800; font-size: 11px; text-decoration: none; display: inline-block;">Perpanjang Sewa <i class="fa fa-refresh"></i></a>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php } ?>
                <!-- Metric Cards (Matching Screenshot Ratios) -->
                <div class="row" style="margin-bottom: 25px;">
                    <div class="col-md-4 col-sm-6">
                        <div class="stat-widget-card">
                            <div class="stat-widget-info">
                                <h2><?php echo $total_pengajuan; ?></h2>
                                <h4>Jumlah Pengajuan Sewa</h4>
                            </div>
                            <div class="stat-widget-icon">
                                <i class="fa fa-file-text-o"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="stat-widget-card" style="border-left: 3px solid var(--success);">
                            <div class="stat-widget-info">
                                <h2 class="text-success"><?php echo $aktif_berjalan; ?></h2>
                                <h4>Jumlah Sewa Aktif</h4>
                            </div>
                            <div class="stat-widget-icon">
                                <i class="fa fa-car" style="color: var(--success);"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="stat-widget-card" style="border-left: 3px solid #a855f7;">
                            <div class="stat-widget-info">
                                <h2 style="color: #c084fc;"><?php echo $sewa_selesai; ?></h2>
                                <h4>Jumlah Sewa Selesai</h4>
                            </div>
                            <div class="stat-widget-icon">
                                <i class="fa fa-check-circle" style="color: #a855f7;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Latest Transaction timeline track -->
                <?php if ($latest_trx): ?>
                <div class="portal-main-panel" style="min-height: 400px; margin-bottom: 20px;">
                    <div class="panel-header-container" style="padding-bottom: 15px; margin-bottom: 25px;">
                        <h3 class="panel-title" style="display: flex; align-items: center; gap: 10px;">
                            <i class="fa fa-map-signs text-warning" style="font-size: 24px;"></i>
                            <span>Lacak Status Pengajuan Terkini 
                                <span style="color: var(--gold); font-weight: 800; margin-left: 8px;">
                                    <?php 
                                    if (!empty($latest_trx['batch_id'])) {
                                        echo '#' . htmlspecialchars($latest_trx['batch_id']);
                                    } else {
                                        echo '#' . htmlspecialchars($latest_trx['kode_booking'] ?? '');
                                    }
                                    ?>
                                </span>
                            </span>
                        </h3>
                        <a href="?tab=bookings" class="portal-btn-secondary portal-btn-sm" style="font-weight: 700; text-transform: uppercase;">
                            <i class="fa fa-list"></i> Lihat Semua Riwayat
                        </a>
                    </div>
                    
                    <?php
                    // Compute steps
                    $s1 = true; // Request submitted
                    $s2 = false; // Admin approval
                    $s3 = false; // Invoice ready
                    $s4 = false; // Payment verified
                    $s5 = false; // Active fleet
                    $s6 = false; // Completed
                    $is_canceled = false; // Cancelled
                    
                    $status_raw = $latest_trx['status'] ?? '';
                    
                    if (in_array($status_raw, ['Batal', 'Cancel', 'Ditolak'])) {
                        $is_canceled = true;
                    } else {
                        if ($status_raw != 'Menunggu Persetujuan') {
                            $s2 = true;
                        }
                        if (in_array($status_raw, ['Menunggu Pembayaran', 'Menunggu Persetujuan Kontrak', 'Menunggu Validasi Pembayaran', 'Dibayar Sebagian', 'Sudah Dibayar', 'Aktif', 'Selesai'])) {
                            $s3 = true;
                        }
                        if (in_array($status_raw, ['Menunggu Persetujuan Kontrak', 'Menunggu Validasi Pembayaran'])) {
                            // Sedang diverifikasi oleh Admin
                            $s4 = true; 
                        }
                        if (in_array($status_raw, ['Dibayar Sebagian', 'Sudah Dibayar', 'Aktif', 'Selesai'])) {
                            // Pembayaran sebagian/lunas
                            $s4 = true;
                            
                            $tgl_mulai_dt = new DateTime($latest_trx['tgl_mulai']);
                            $today_dt = new DateTime(date('Y-m-d'));
                            if ($today_dt >= $tgl_mulai_dt) {
                                $s5 = true; 
                            }
                        }
                        if ($status_raw == 'Selesai') {
                            $s5 = true;
                            $s6 = true;
                        }
                    }
                    ?>

                    <div style="padding: 0 10px;">
                        <ul class="timeline-list">
                            <li class="timeline-item completed">
                                <div class="timeline-marker"><i class="fa fa-check"></i></div>
                                <div class="timeline-content">
                                    <h5 class="timeline-step-title">Pengajuan Diterima</h5>
                                    <p class="timeline-step-desc">Form pengajuan sewa berhasil dikirim ke system admin.</p>
                                    <div class="timeline-step-time" style="margin-top: 5px;">
                                        <?php 
                                        $tgl_req = $latest_trx['tgl_booking'];
                                        echo IndonesiaTgl(date('Y-m-d', strtotime($tgl_req))); 
                                        ?>
                                    </div>
                                </div>
                            </li>
                            
                            <?php if ($is_canceled): ?>
                            <li class="timeline-item active" style="--primary: #ef4444;">
                                <div class="timeline-marker" style="background: #ef4444; border-color: #ef4444;"><i class="fa fa-times"></i></div>
                                <div class="timeline-content">
                                    <h5 class="timeline-step-title" style="color: #ef4444;">Dibatalkan</h5>
                                    <p class="timeline-step-desc">Pengajuan sewa telah dibatalkan atau ditolak.</p>
                                </div>
                            </li>
                            <?php else: ?>
                            <li class="timeline-item <?php echo $s2 ? 'completed' : ($status_raw == 'draft' || $status_raw == 'sent' || $status_raw == 'Baru' || $status_raw == 'Diproses' || $status_raw == 'Menunggu Pembayaran' ? 'active' : ''); ?>">
                                <div class="timeline-marker"><?php echo $s2 ? '<i class="fa fa-check"></i>' : '!'; ?></div>
                                <div class="timeline-content">
                                    <h5 class="timeline-step-title">Disetujui Admin</h5>
                                    <p class="timeline-step-desc">
                                        <?php 
                                        if ($s2) {
                                            echo 'Admin telah menyetujui pengajuan penyewaan kendaraan Anda.';
                                        } else {
                                            echo 'Tim kami sedang mereview pengajuan armada Anda.';
                                        }
                                        ?>
                                    </p>
                                </div>
                            </li>
                            <li class="timeline-item <?php echo $s3 ? ($s4 ? 'completed' : 'active') : ''; ?>">
                                <div class="timeline-marker"><?php echo $s4 ? '<i class="fa fa-check"></i>' : '!'; ?></div>
                                <div class="timeline-content">
                                    <h5 class="timeline-step-title">Invoice & Kontrak Tersedia</h5>
                                    <p class="timeline-step-desc">
                                        <?php 
                                        if ($s3) {
                                            if ($is_corporate) {
                                                echo 'Invoice korporat diterbitkan. Silakan lakukan koordinasi kontrak.';
                                            } else {
                                                echo 'Invoice INV-' . htmlspecialchars($latest_trx['kode_booking']) . ' telah terbit. Harap segera proses kontrak & pembayaran.';
                                            }
                                        } else {
                                            echo 'Menunggu verifikasi admin untuk penerbitan invoice dan kontrak.';
                                        }
                                        ?>
                                    </p>
                                </div>
                            </li>
                            <li class="timeline-item <?php echo $s4 ? ($s5 ? 'completed' : 'active') : ''; ?>">
                                <div class="timeline-marker"><?php echo $s5 ? '<i class="fa fa-check"></i>' : '!'; ?></div>
                                <div class="timeline-content">
                                    <h5 class="timeline-step-title">Verifikasi Pembayaran & Kontrak</h5>
                                    <p class="timeline-step-desc">
                                        <?php 
                                        if ($s5) {
                                            echo 'Pembayaran dan Kontrak bermaterai telah sukses diverifikasi oleh admin.';
                                        } elseif ($s4) {
                                            echo 'Bukti transfer sedang diverifikasi oleh admin dalam 1x24 jam.';
                                        } else {
                                            echo 'Harap unggah bukti transfer pembayaran dan kontrak bermaterai Anda.';
                                        }
                                        ?>
                                    </p>
                                </div>
                            </li>
                            <li class="timeline-item <?php echo $s5 ? ($s6 ? 'completed' : 'active') : ''; ?>">
                                <div class="timeline-marker"><?php echo $s6 ? '<i class="fa fa-check"></i>' : '<i class="fa fa-car"></i>'; ?></div>
                                <div class="timeline-content">
                                    <h5 class="timeline-step-title">Kendaraan Aktif Beroperasi</h5>
                                    <p class="timeline-step-desc">Unit armada siap diserahkan dan beroperasi penuh di lokasi site.</p>
                                </div>
                            </li>
                            
                            <?php if ($s6): ?>
                            <li class="timeline-item completed">
                                <div class="timeline-marker" style="background: #10b981; border-color: #10b981;"><i class="fa fa-flag-checkered"></i></div>
                                <div class="timeline-content">
                                    <h5 class="timeline-step-title" style="color: #10b981;">Sewa Selesai</h5>
                                    <p class="timeline-step-desc">Masa sewa kendaraan telah berakhir dan unit telah dikembalikan.</p>
                                </div>
                            </li>
                            <?php endif; ?>
                            
                            <?php endif; // End of is_canceled check ?>
                        </ul>
                    </div>
                </div>
                <?php else: ?>
                <div class="portal-main-panel" style="min-height: 250px; margin-bottom: 20px; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; padding: 40px;">
                    <div style="padding: 20px; width: 100%; max-width: 500px; display: flex; flex-direction: column; align-items: center;">
                        <i class="fa fa-calendar-times-o" style="font-size: 48px; color: #94a3b8; margin-bottom: 15px; display: block;"></i>
                        <h4 style="color: #fff; font-weight: 700; margin-bottom: 10px;">Belum Ada Riwayat Sewa Terkini</h4>
                        <p style="color: #94a3b8; font-size: 14px; line-height: 1.6; margin-bottom: 25px;">
                            Anda belum memiliki riwayat pengajuan sewa (booking) armada saat ini.
                        </p>
                        <a href="car-listing.php" class="portal-nav-special-btn" style="display: inline-flex; width: auto; padding: 12px 24px; margin: 0 auto; float: none; text-align: center; align-items: center; justify-content: center;">
                            <i class="fa fa-plus" style="margin-right: 8px;"></i> Pengajuan Baru
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <!-- 1.5. B2B QUOTES TAB -->
            <div id="section-quotes" class="portal-section <?php echo $active_tab == 'quotes' ? 'active' : ''; ?>">
                <div class="portal-main-panel">
                    <div class="panel-header-container">
                        <h3 class="panel-title"><i class="fa fa-paper-plane-o"></i> Riwayat Pengajuan Penawaran B2B</h3>
                    </div>
                    <div class="portal-table-container">
                        <div class="table-responsive">
                            <table class="portal-table">
                                <thead>
                                    <tr>
                                        <th>No. Penawaran</th>
                                        <th>Tanggal Pengajuan</th>
                                        <th>Armada / Kendaraan</th>
                                        <th>Masa Sewa Diajukan</th>
                                        <th>Status Pengajuan</th>
                                        <th>File RFQ / PO</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    if (isset($quotes_result) && mysqli_num_rows($quotes_result) > 0):
                                        while ($quote = mysqli_fetch_assoc($quotes_result)): 
                                    ?>
                                    <tr>
                                        <td><strong style="color: var(--gold);">#<?php echo htmlspecialchars($quote['kode_quote']); ?></strong></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($quote['created_at'])); ?></td>
                                        <td class="text-white font-weight-bold"><?php echo htmlspecialchars($quote['vehicle_type']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($quote['start_date'])) . ' s/d ' . date('d/m/Y', strtotime($quote['end_date'])); ?></td>
                                        <td>
                                            <?php 
                                            $st = $quote['status'];
                                            $pill = 'warning';
                                            if ($st == 'approved') $pill = 'success';
                                            if ($st == 'reviewed') $pill = 'info';
                                            if ($st == 'rejected' || $st == 'expired') $pill = 'danger';
                                            ?>
                                            <span class="status-pill <?php echo $pill; ?>"><?php echo strtoupper(htmlspecialchars($st)); ?></span>
                                        </td>
                                        <td>
                                            <?php if (!empty($quote['document_file'])): ?>
                                                <a href="#" class="portal-btn-secondary portal-btn-sm" onclick="viewDoc('admin/uploads/documents/<?php echo htmlspecialchars($quote['document_file']); ?>', 'Berkas Lampiran RFQ')">
                                                    <i class="fa fa-file-text-o"></i> Lihat Lampiran
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php 
                                        endwhile; 
                                    else:
                                    ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">Belum ada riwayat pengajuan penawaran B2B.</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. BOOKINGS TAB -->
            <div id="section-bookings" class="portal-section <?php echo $active_tab == 'bookings' ? 'active' : ''; ?>">
                <div class="portal-main-panel">
                    <div class="panel-header-container">
                        <h3 class="panel-title"><i class="fa fa-calendar"></i> Kelola & Riwayat Sewa Armada</h3>
                    </div>
                    <div class="portal-table-container">
                        <div class="table-responsive">
                            <table class="portal-table">
                                <thead>
                                    <tr>
                                        <th>Kode Booking</th>
                                        <th>Unit Kendaraan</th>
                                        <th>Jumlah Unit</th>
                                        <th>Mulai</th>
                                        <th>Selesai</th>
                                        <th>Durasi</th>
                                        <th>Total Biaya</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    mysqli_data_seek($bookings_result, 0);
                                    if (mysqli_num_rows($bookings_result) > 0):
                                        while ($book = mysqli_fetch_assoc($bookings_result)): 
                                            $tot = $book['grand_total'];
                                            $kb = $book['kode_booking'];
                                            $stmt_paid = $koneksidb->prepare("SELECT SUM(jumlah) as total_paid FROM payment_tracking WHERE (kode_booking = ? OR kode_booking IN (SELECT kode_booking FROM booking WHERE batch_id = (SELECT batch_id FROM booking WHERE kode_booking = ? LIMIT 1) AND batch_id IS NOT NULL)) AND status_verifikasi IN ('pending', 'verified')");
                                            $stmt_paid->bind_param("ss", $kb, $kb);
                                            $stmt_paid->execute();
                                            $total_paid = $stmt_paid->get_result()->fetch_assoc()['total_paid'] ?? 0;
                                            $stmt_paid->close();
                                            $sisa_tagihan = $tot - $total_paid;
                                            if ($sisa_tagihan < 0) $sisa_tagihan = 0;
                                            
                                            $is_item_overdue = false;
                                            if (in_array($book['status'], ['Sudah Dibayar', 'Aktif', 'Dibayar Sebagian'])) {
                                                $today_dt = new DateTime(date('Y-m-d'));
                                                $tgl_selesai_dt = new DateTime($book['tgl_selesai']);
                                                if ($today_dt > $tgl_selesai_dt) {
                                                    $is_item_overdue = true;
                                                }
                                            }
                                            $tr_class = $is_item_overdue ? 'class="overdue-row" style="background-color: rgba(239, 68, 68, 0.05); border-left: 3px solid #ef4444;"' : '';
                                    ?>
                                    <tr <?php echo $tr_class; ?>>
                                        <td><strong style="color: var(--gold);">#<?php echo htmlspecialchars(!empty($book['batch_id']) ? $book['batch_id'] : $book['kode_booking']); ?></strong></td>
                                        <td class="text-white font-weight-bold wrap-text"><?php echo htmlspecialchars($book['nama_mobil'] ?? 'Multi-Unit Fleet'); ?></td>
                                        <td class="text-white font-weight-bold"><?php echo intval($book['total_units']); ?> Unit</td>
                                        <td><?php echo date('d/m/Y', strtotime($book['tgl_mulai'])); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($book['tgl_selesai'])); ?></td>
                                        <td><?php echo $book['durasi']; ?> Hari</td>
                                        <td><?php echo format_rupiah($tot); ?></td>
                                        <td>
                                            <?php 
                                            $st = $book['status'];
                                            $pill = 'warning';
                                            if ($st == 'Aktif' || $st == 'Sudah Dibayar' || $st == 'Selesai' || $sisa_tagihan == 0) $pill = 'success';
                                            if ($st == 'Menunggu Konfirmasi' || $st == 'Menunggu Validasi Pembayaran' || $st == 'Dibayar Sebagian') $pill = 'info';
                                            if ($st == 'Menunggu Persetujuan' || $st == 'Menunggu Persetujuan Kontrak') $pill = 'warning';
                                            if (in_array($st, ['Batal', 'Cancel', 'Ditolak'])) $pill = 'danger';
                                            
                                            if ($is_item_overdue) {
                                                $pill = 'danger';
                                                $display_status = 'TERLAMBAT';
                                            } else {
                                                $display_status = $st;
                                            }
                                            ?>
                                            <span class="status-pill <?php echo $pill; ?>" style="margin-bottom: 5px; display: inline-block;"><?php echo htmlspecialchars($display_status); ?></span>
                                            <?php
                                            if (in_array($st, ['Sudah Dibayar', 'Aktif', 'Dibayar Sebagian'])) {
                                                $today_dt = new DateTime(date('Y-m-d'));
                                                $tgl_mulai = new DateTime($book['tgl_mulai']);
                                                $tgl_selesai = new DateTime($book['tgl_selesai']);
                                                
                                                if ($today_dt < $tgl_mulai) {
                                                    $diff = $today_dt->diff($tgl_mulai);
                                                    echo '<div style="font-size: 11px; font-weight: 700; color: #f59e0b; margin-top: 4px; background: rgba(245, 158, 11, 0.1); padding: 3px 6px; border-radius: 4px; display: inline-block;"><i class="fa fa-calendar-plus-o"></i> Dipesan (Mulai dlm '.$diff->days.' Hr)</div>';
                                                } elseif ($today_dt > $tgl_selesai) {
                                                    $diff = $tgl_selesai->diff($today_dt);
                                                    echo '<div style="font-size: 11px; font-weight: 700; color: #ef4444; margin-top: 4px; background: rgba(239, 68, 68, 0.15); padding: 3px 6px; border-radius: 4px; display: inline-block; box-shadow: 0 0 6px rgba(239,68,68,0.1);"><i class="fa fa-exclamation-triangle"></i> Terlambat '.$diff->days.' Hr</div>';
                                                } elseif ($today_dt == $tgl_selesai) {
                                                    echo '<div style="font-size: 11px; font-weight: 700; color: #f59e0b; margin-top: 4px; background: rgba(245, 158, 11, 0.1); padding: 3px 6px; border-radius: 4px; display: inline-block;"><i class="fa fa-clock-o"></i> Hari Ini Terakhir</div>';
                                                } else {
                                                    $diff = $today_dt->diff($tgl_selesai);
                                                    echo '<div style="font-size: 11px; font-weight: 700; color: #10b981; margin-top: 4px; background: rgba(16, 185, 129, 0.1); padding: 3px 6px; border-radius: 4px; display: inline-block;"><i class="fa fa-clock-o"></i> Sisa '.$diff->days.' Hari</div>';
                                                }
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php if ($book['status'] == 'Menunggu Persetujuan Kontrak'): ?>
                                                <a href="#" class="portal-btn portal-btn-sm upload-contract-trigger" data-kode="<?php echo htmlspecialchars($book['kode_booking']); ?>" style="margin-bottom: 5px; display: inline-block; background: var(--gold); color: #000; font-weight: 800; border: none; padding: 5px 12px; border-radius: 4px;">
                                                    <i class="fa fa-upload"></i> Unggah Kontrak
                                                </a>
                                            <?php endif; ?>
                                            <div class="dropdown" style="display: inline-block;">
                                                <button class="portal-btn portal-btn-secondary portal-btn-sm dropdown-toggle" type="button" data-toggle="dropdown" style="padding: 4px 10px !important;">
                                                    Opsi <span class="caret"></span>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-right" style="background: var(--bg-card); border: 1px solid var(--border-color);">
                                                    <li>
                                                        <a href="#" class="view-booking-trigger" data-kode="<?php echo htmlspecialchars($book['kode_booking']); ?>" style="color: white; font-size: 12px; padding: 8px 15px;">
                                                            <i class="fa fa-eye"></i> Lihat Detail
                                                        </a>
                                                    </li>
                                                    <?php 
                                                    $is_contract_blocking = (!empty($book['file_kontrak']) && empty($book['file_kontrak_signed']));
                                                    if (($book['status'] == 'Menunggu Pembayaran' || $book['status'] == 'Dibayar Sebagian') && $sisa_tagihan > 0): 
                                                        if (!$is_contract_blocking):
                                                    ?>
                                                    <li>
                                                        <a href="#" class="quick-pay-trigger" data-ref="<?php echo htmlspecialchars($book['kode_booking']); ?>" data-amount="<?php echo (int)$sisa_tagihan; ?>" style="color: var(--gold); font-size: 12px; padding: 8px 15px; font-weight: 700;">
                                                            <i class="fa fa-credit-card"></i> Bayar Sekarang
                                                        </a>
                                                    </li>
                                                    <?php 
                                                        endif;
                                                    endif;
                                                    ?>
                                                    
                                                    <?php 
                                                    // Tombol Cancel hanya muncul jika status masih Menunggu Persetujuan
                                                    if ($book['status'] === 'Menunggu Persetujuan'): 
                                                    ?>
                                                    <li>
                                                        <a href="?action=cancel_booking&kode=<?php echo urlencode($book['kode_booking']); ?>" onclick="return confirm('Apakah Anda yakin ingin membatalkan booking ini?');" style="color: var(--danger); font-size: 12px; padding: 8px 15px;">
                                                            <i class="fa fa-times"></i> Batalkan Sewa
                                                        </a>
                                                    </li>
                                                    <?php endif; ?>
                                                    <?php if (in_array($book['status'], ['Sudah Dibayar', 'Aktif', 'Selesai'])): ?>
                                                    <li>
                                                        <a href="corporate-dashboard.php?action=extend_booking&kode=<?php echo urlencode($book['kode_booking']); ?>" onclick="return confirm('Apakah Anda yakin ingin memperpanjang sewa armada ini untuk 30 hari ke depan?');" style="color: var(--gold); font-size: 12px; padding: 8px 15px; font-weight: 700;">
                                                            <i class="fa fa-refresh"></i> Perpanjang Sewa
                                                        </a>
                                                    </li>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php 
                                        endwhile; 
                                    else:
                                    ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">Belum ada pemesanan terdaftar.</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. INVOICE TAB -->
            <div id="section-invoice" class="portal-section <?php echo $active_tab == 'invoice' ? 'active' : ''; ?>">
                <div class="portal-main-panel">
                    <div class="panel-header-container">
                        <h3 class="panel-title"><i class="fa fa-file-text-o"></i> Tagihan & Cetak Invoice</h3>
                    </div>
                    <div class="portal-table-container">
                        <div class="table-responsive">
                            <table class="portal-table">
                                <thead>
                                    <tr>
                                        <th>No. Invoice</th>
                                        <th>Periode Rental</th>
                                        <th>Jatuh Tempo</th>
                                        <th>Total Tagihan</th>
                                        <th>Sisa Tagihan</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $has_invoices = false;
                                    
                                    // 1. Loop B2B long-term invoices
                                    if ($is_corporate) {
                                        if (mysqli_num_rows($invoices_result) > 0) {
                                            $has_invoices = true;
                                            while ($inv = mysqli_fetch_assoc($invoices_result)): 
                                    ?>
                                                <tr>
                                                    <td class="text-white font-weight-bold"><?php echo htmlspecialchars($inv['no_invoice']); ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($inv['periode_mulai'])) . ' - ' . date('d/m/Y', strtotime($inv['periode_selesai'])); ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($inv['tgl_jatuh_tempo'])); ?></td>
                                                    <td><?php echo format_rupiah($inv['total_bayar']); ?></td>
                                                    <td><?php echo format_rupiah($inv['sisa_tagihan']); ?></td>
                                                    <td>
                                                        <?php 
                                                        $st = $inv['status_invoice'];
                                                        $pill = 'warning';
                                                        if ($st == 'paid') $pill = 'success';
                                                        if ($st == 'partial') $pill = 'info';
                                                        if ($st == 'overdue') $pill = 'danger';
                                                        ?>
                                                        <span class="status-pill <?php echo $pill; ?>"><?php echo strtoupper(htmlspecialchars($st)); ?></span>
                                                    </td>
                                                    <td>
                                                        <?php if ($inv['sisa_tagihan'] > 0): ?>
                                                            <a href="#" class="portal-btn portal-btn-sm quick-pay-trigger" data-ref="<?php echo htmlspecialchars($inv['no_invoice']); ?>" data-amount="<?php echo $inv['sisa_tagihan']; ?>">
                                                                Bayar
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-success" style="font-weight: 700;"><i class="fa fa-check-circle"></i> Lunas</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                    <?php 
                                            endwhile;
                                        }
                                    }
                                    
                                    // 2. Loop direct booking invoices (B2C & B2B)
                                    mysqli_data_seek($bookings_result, 0);
                                    if (mysqli_num_rows($bookings_result) > 0) {
                                        while ($book = mysqli_fetch_assoc($bookings_result)):
                                            // Sembunyikan jika statusnya dibatalkan
                                            if (in_array($book['status'], ['Batal', 'Cancel', 'Ditolak'])) {
                                                continue;
                                            }
                                            
                                            $has_invoices = true;
                                            $tot = $book['grand_total'];
                                            
                                            // Calculate paid amount
                                            $kb = $book['kode_booking'];
                                            $stmt_paid = $koneksidb->prepare("SELECT SUM(jumlah) as total_paid FROM payment_tracking WHERE kode_booking = ? AND status_verifikasi IN ('pending', 'verified')");
                                            $stmt_paid->bind_param("s", $kb);
                                            $stmt_paid->execute();
                                            $paid_data = $stmt_paid->get_result()->fetch_assoc();
                                            $total_paid = $paid_data['total_paid'] ?? 0;
                                            $stmt_paid->close();
                                            
                                            $sisa_tagihan = $tot - $total_paid;
                                            if ($sisa_tagihan < 0) $sisa_tagihan = 0;
                                    ?>
                                            <tr>
                                                <td class="text-white font-weight-bold"><?php echo !empty($book['batch_id']) ? htmlspecialchars($book['batch_id']) : 'INV-' . htmlspecialchars($book['kode_booking']); ?></td>
                                                <td><?php echo date('d/m/y', strtotime($book['tgl_mulai'])) . ' - ' . date('d/m/y', strtotime($book['tgl_selesai'])); ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($book['tgl_mulai'])); ?></td>
                                                <td><?php echo format_rupiah($tot); ?></td>
                                                <td><?php echo format_rupiah($sisa_tagihan); ?></td>
                                                <td>
                                                      <?php 
                                                       $st = $book['status'];
                                                       $pill = 'warning';
                                                       $lbl = 'BELUM BAYAR';
                                                       if ($st == 'Sudah Dibayar' || $st == 'Aktif' || $st == 'Selesai' || $sisa_tagihan == 0) {
                                                           $pill = 'success';
                                                           $lbl = 'LUNAS';
                                                       } elseif ($st == 'Menunggu Konfirmasi' || $st == 'Menunggu Validasi Pembayaran') {
                                                           $pill = 'info';
                                                           $lbl = 'VERIFIKASI';
                                                       } elseif ($st == 'Dibayar Sebagian') {
                                                           $pill = 'info';
                                                           $lbl = 'DIBAYAR SEBAGIAN';
                                                       } elseif ($st == 'Menunggu Persetujuan') {
                                                           $pill = 'warning';
                                                           $lbl = 'PERSETUJUAN';
                                                       } elseif ($st == 'Menunggu Persetujuan Kontrak') {
                                                           $pill = 'warning';
                                                           $lbl = 'PERSETUJUAN KONTRAK';
                                                       } elseif (in_array($st, ['Batal', 'Cancel', 'Ditolak'])) {
                                                           $pill = 'danger';
                                                           $lbl = '-';
                                                       }
                                                       
                                                       if ($lbl === '-') {
                                                           echo '<span style="color: #6b7280; font-weight: 700; font-size: 14px; letter-spacing: 1px;">-</span>';
                                                       } else {
                                                           echo '<span class="status-pill ' . $pill . '">' . $lbl . '</span>';
                                                       }
                                                       ?>
                                                </td>
                                                <td>
                                                     <div style="display: flex; gap: 5px; align-items: center;">
                                                         <?php 
                                                         $is_contract_blocking = (!empty($book['file_kontrak']) && empty($book['file_kontrak_signed']));
                                                         if (($book['status'] == 'Menunggu Pembayaran' || $book['status'] == 'Dibayar Sebagian') && !$is_contract_blocking && $sisa_tagihan > 0): 
                                                         ?>
                                                             <a href="#" class="portal-btn portal-btn-sm quick-pay-trigger" data-ref="<?php echo htmlspecialchars($book['kode_booking']); ?>" data-amount="<?php echo (int)$sisa_tagihan; ?>">
                                                                 Bayar
                                                             </a>
                                                         <?php endif; ?>

                                                        <?php if (!in_array($book['status'], ['Batal', 'Cancel', 'Ditolak', 'Menunggu Persetujuan']) && !$is_contract_blocking): ?>
                                                            <a href="?action=print_invoice&kode=<?php echo urlencode($book['kode_booking']); ?>" target="_blank" class="portal-btn-secondary portal-btn-sm">
                                                                <i class="fa fa-print"></i> Cetak
                                                            </a>
                                                        <?php endif; ?>
                                                        
                                                        <?php if ($is_contract_blocking && $book['status'] != 'Batal'): ?>
                                                            <span class="text-warning" style="font-size: 10px; font-style: italic;"><i class="fa fa-exclamation-triangle"></i> Selesaikan kontrak dahulu</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                    <?php 
                                        endwhile;
                                    }
                                    
                                    if (!$has_invoices):
                                    ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">Belum ada tagihan sewa.</td>
                                        </tr>
                                    <?php 
                                    endif;
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. UPLOAD PAYMENT TAB -->
            <div id="section-payment" class="portal-section <?php echo $active_tab == 'payment' ? 'active' : ''; ?>">
                <div class="portal-main-panel">
                    <div class="panel-header-container">
                        <h3 class="panel-title"><i class="fa fa-cloud-upload"></i> Unggah Bukti Transaksi Pembayaran</h3>
                    </div>
                    
                    <form method="post" action="" enctype="multipart/form-data" id="paymentForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="portal-form-group">
                                    <label>Nomor Tagihan / Sewa</label>
                                    <select class="portal-form-control" name="ref_id" id="paymentRef" required>
                                        <option value="">-- Pilih Tagihan Sewa --</option>
                                        <?php 
                                        if ($is_corporate):
                                            mysqli_data_seek($invoices_result, 0);
                                            while ($inv = mysqli_fetch_assoc($invoices_result)):
                                                if ($inv['sisa_tagihan'] > 0):
                                                    $selected = (isset($_GET['ref']) && $_GET['ref'] == $inv['no_invoice']) ? 'selected' : '';
                                        ?>
                                                    <option value="<?php echo $inv['no_invoice']; ?>" data-amount="<?php echo (int)$inv['sisa_tagihan']; ?>" <?php echo $selected; ?>>
                                                        Invoice <?php echo $inv['no_invoice']; ?> (Sisa: <?php echo format_rupiah($inv['sisa_tagihan']); ?>)
                                                    </option>
                                        <?php 
                                                endif;
                                            endwhile;
                                            
                                            // ALSO list pending B2B bookings so corporate users can pay for direct portal bookings!
                                            mysqli_data_seek($bookings_result, 0);
                                            while ($book = mysqli_fetch_assoc($bookings_result)):
                                                $is_contract_blocking = (!empty($book['file_kontrak']) && empty($book['file_kontrak_signed']));
                                                if (($book['status'] == 'Menunggu Pembayaran' || $book['status'] == 'Dibayar Sebagian') && !$is_contract_blocking):
                                                    $tot = $book['grand_total'];
                                                    $kb = $book['kode_booking'];
                                                    $stmt_paid = $koneksidb->prepare("SELECT SUM(jumlah) as total_paid FROM payment_tracking WHERE (kode_booking = ? OR kode_booking IN (SELECT kode_booking FROM booking WHERE batch_id = (SELECT batch_id FROM booking WHERE kode_booking = ? LIMIT 1) AND batch_id IS NOT NULL)) AND status_verifikasi IN ('pending', 'verified')");
                                                    $stmt_paid->bind_param("ss", $kb, $kb);
                                                    $stmt_paid->execute();
                                                    $total_paid = $stmt_paid->get_result()->fetch_assoc()['total_paid'] ?? 0;
                                                    $stmt_paid->close();
                                                    $sisa_tagihan = $tot - $total_paid;
                                                    if ($sisa_tagihan <= 0) continue;
                                                    $selected = (isset($_GET['ref']) && $_GET['ref'] == $book['kode_booking']) ? 'selected' : '';
                                        ?>
                                                    <option value="<?php echo $book['kode_booking']; ?>" data-amount="<?php echo (int)$sisa_tagihan; ?>" <?php echo $selected; ?>>
                                                        Booking #<?php echo $book['kode_booking']; ?> (Sisa: <?php echo format_rupiah($sisa_tagihan); ?>)
                                                    </option>
                                        <?php 
                                                endif;
                                            endwhile;
                                        else:
                                            mysqli_data_seek($bookings_result, 0);
                                            while ($book = mysqli_fetch_assoc($bookings_result)):
                                                $is_contract_blocking = (!empty($book['file_kontrak']) && empty($book['file_kontrak_signed']));
                                                if (($book['status'] == 'Menunggu Pembayaran' || $book['status'] == 'Dibayar Sebagian') && !$is_contract_blocking):
                                                    $tot = $book['grand_total'];
                                                    $kb = $book['kode_booking'];
                                                    $stmt_paid = $koneksidb->prepare("SELECT SUM(jumlah) as total_paid FROM payment_tracking WHERE (kode_booking = ? OR kode_booking IN (SELECT kode_booking FROM booking WHERE batch_id = (SELECT batch_id FROM booking WHERE kode_booking = ? LIMIT 1) AND batch_id IS NOT NULL)) AND status_verifikasi IN ('pending', 'verified')");
                                                    $stmt_paid->bind_param("ss", $kb, $kb);
                                                    $stmt_paid->execute();
                                                    $total_paid = $stmt_paid->get_result()->fetch_assoc()['total_paid'] ?? 0;
                                                    $stmt_paid->close();
                                                    $sisa_tagihan = $tot - $total_paid;
                                                    if ($sisa_tagihan <= 0) continue;
                                                    $selected = (isset($_GET['ref']) && $_GET['ref'] == $book['kode_booking']) ? 'selected' : '';
                                        ?>
                                                    <option value="<?php echo $book['kode_booking']; ?>" data-amount="<?php echo (int)$sisa_tagihan; ?>" <?php echo $selected; ?>>
                                                        Booking #<?php echo $book['kode_booking']; ?> (Sisa: <?php echo format_rupiah($sisa_tagihan); ?>)
                                                    </option>
                                        <?php 
                                                endif;
                                            endwhile;
                                        endif; 
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="portal-form-group">
                                    <label>Jumlah Transfer Pembayaran (Rp)</label>
                                    <input type="text" class="portal-form-control rupiah-input" name="jumlah_bayar" id="paymentAmount" value="<?php echo isset($_GET['amount']) ? format_rupiah((int)$_GET['amount']) : ''; ?>" required placeholder="Contoh: Rp 2.500.000">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="portal-form-group">
                                    <label>Bank Tujuan Transfer</label>
                                    <select class="portal-form-control" name="bank_tujuan" required>
                                        <option value="Mandiri" selected>BANK MANDIRI - 110-00-1898313-7 a/n Setia Hati Zikir</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="portal-form-group">
                                    <label>Nama Lengkap Rekening Pengirim</label>
                                    <input type="text" class="portal-form-control" name="nama_pengirim" required placeholder="Contoh: Heri Wijaya">
                                </div>
                            </div>
                        </div>

                        <div class="portal-form-group">
                            <label>File Bukti Transfer Pembayaran (Max 5MB)</label>
                            <div class="upload-container-box">
                                <i class="fa fa-cloud-upload"></i>
                                <div class="upload-box-text">Seret & Tarik File Bukti Bayar Ke Sini</div>
                                <div class="upload-box-subtext">Hanya file Gambar (JPG/PNG) atau PDF, Maksimal ukuran: 5MB</div>
                                <input type="file" class="upload-hidden-input" name="bukti_transfer" id="receiptUpload" accept="image/*,application/pdf" required>
                            </div>
                            
                            <!-- File Preview Container -->
                            <div id="receiptPreviewContainer" style="display: none;">
                                <div class="uploaded-preview-container">
                                    <div id="receiptFallback" class="uploaded-preview-fallback"><i class="fa fa-file-pdf-o"></i></div>
                                    <img id="receiptPreviewImg" class="uploaded-preview-img" style="display: none;" src="" alt="Bukti Transfer">
                                    <div class="uploaded-preview-info">
                                        <div id="receiptName" class="uploaded-preview-name">receipt.png</div>
                                        <div id="receiptSize" class="uploaded-preview-size">1.2 MB</div>
                                    </div>
                                    <div class="uploaded-preview-actions">
                                        <button type="button" class="uploaded-preview-btn" onclick="clearReceiptUpload()"><i class="fa fa-trash"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="text-right" style="margin-top: 25px;">
                            <button type="submit" name="submit_payment" class="portal-btn">
                                <i class="fa fa-paper-plane"></i> Kirim Bukti Transfer
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 5. CONTRACTS TAB -->
            <div id="section-contracts" class="portal-section <?php echo $active_tab == 'contracts' ? 'active' : ''; ?>">
                <div class="portal-main-panel">
                    <div class="panel-header-container">
                        <h3 class="panel-title"><i class="fa fa-file-archive-o"></i> Kelola Surat Perjanjian & Kontrak</h3>
                    </div>
                    
                    <div class="portal-table-container">
                        <div class="table-responsive">
                            <table class="portal-table">
                                <thead>
                                    <tr>
                                        <th>No Kontrak / Booking</th>
                                        <th>Masa Berlaku</th>
                                        <th>Unit Armada</th>
                                        <th>Total Nilai</th>
                                        <th>Status Dokumen</th>
                                        <th>Draft Kontrak (Admin)</th>
                                        <th>Kontrak Bermaterai (Penyewa)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $has_contracts = false;
                                    
                                    // 1. Loop B2B contracts if corporate
                                    if ($is_corporate) {
                                        mysqli_data_seek($contracts_result, 0);
                                        if (mysqli_num_rows($contracts_result) > 0) {
                                            $has_contracts = true;
                                            while ($cont = mysqli_fetch_assoc($contracts_result)): 
                                    ?>
                                                <tr>
                                                    <td class="text-white font-weight-bold"><?php echo htmlspecialchars($cont['no_kontrak']); ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($cont['tgl_mulai'])) . ' - ' . date('d/m/Y', strtotime($cont['tgl_selesai'])); ?></td>
                                                    <td><?php echo $cont['jumlah_unit']; ?> Unit Armada</td>
                                                    <td><?php echo format_rupiah($cont['harga_total']); ?></td>
                                                    <td>
                                                        <?php 
                                                        $st = $cont['status_kontrak'];
                                                        $pill = 'warning';
                                                        if ($st == 'active') $pill = 'success';
                                                        if ($st == 'completed') $pill = 'grey';
                                                        ?>
                                                        <span class="status-pill <?php echo $pill; ?>"><?php echo strtoupper(htmlspecialchars($st)); ?></span>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($cont['file_spa'])): ?>
                                                            <a href="#" class="portal-btn-secondary portal-btn-sm" onclick="viewDoc('image/id/<?php echo htmlspecialchars($cont['file_spa']); ?>', 'Surat Perjanjian Armada B2B')">
                                                                <i class="fa fa-eye"></i> Lihat Draft
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted">Drafting</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="text-muted">-</span>
                                                    </td>
                                                </tr>
                                    <?php 
                                            endwhile;
                                        }
                                    }
                                    
                                    // 2. Loop booking contracts (both B2B and B2C!)
                                    mysqli_data_seek($bookings_result, 0);
                                    if (mysqli_num_rows($bookings_result) > 0) {
                                        while ($book = mysqli_fetch_assoc($bookings_result)):
                                            if (!empty($book['file_kontrak']) || $book['status'] == 'Menunggu Persetujuan Kontrak'):
                                                $has_contracts = true;
                                                $tot = $book['grand_total'];
                                    ?>
                                                <tr>
                                                    <td>
                                                         <a href="#" class="view-booking-trigger" data-kode="<?php echo htmlspecialchars($book['kode_booking']); ?>" style="color: var(--gold); font-weight: 800; text-decoration: none;">
                                                             #<?php echo htmlspecialchars(!empty($book['batch_id']) ? $book['batch_id'] : $book['kode_booking']); ?>
                                                         </a>
                                                    </td>
                                                    <td><?php echo date('d/m/Y', strtotime($book['tgl_mulai'])) . ' - ' . date('d/m/Y', strtotime($book['tgl_selesai'])); ?></td>
                                                    <td class="text-white font-weight-bold wrap-text"><?php echo htmlspecialchars($book['nama_mobil'] ?? 'Multi-Unit Fleet'); ?></td>
                                                    <td><?php echo format_rupiah($tot); ?></td>
                                                    <td>
                                                        <?php 
                                                        $st = $book['status'];
                                                        $pill = 'warning';
                                                        $doc_status = $st; // fallback
                                                        
                                                        if (in_array($st, ['Batal', 'Cancel', 'Ditolak'])) {
                                                            $pill = 'danger';
                                                            $doc_status = 'Cancel';
                                                        } elseif ($st == 'Selesai') {
                                                            $pill = 'success';
                                                            $doc_status = 'Selesai';
                                                        } elseif (!empty($book['file_kontrak_signed'])) {
                                                            $pill = 'success';
                                                            $doc_status = 'Telah Ditandatangani';
                                                        } elseif (!empty($book['file_kontrak'])) {
                                                            $pill = 'warning';
                                                            $doc_status = 'Menunggu Tanda Tangan';
                                                        } else {
                                                            $pill = 'grey';
                                                            $doc_status = 'Drafting (Admin)';
                                                        }
                                                        ?>
                                                        <span class="status-pill <?php echo $pill; ?>"><?php echo htmlspecialchars($doc_status); ?></span>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($book['file_kontrak'])): 
                                                            $ext = strtolower(pathinfo($book['file_kontrak'], PATHINFO_EXTENSION));
                                                            $icon = ($ext == 'doc' || $ext == 'docx') ? 'fa-file-word-o' : 'fa-file-pdf-o';
                                                        ?>
                                                            <a href="image/bukti/<?php echo htmlspecialchars($book['file_kontrak']); ?>" target="_blank" class="portal-btn-secondary portal-btn-sm">
                                                                <i class="fa <?php echo $icon; ?>"></i> Unduh
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted">Drafting</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($book['file_kontrak_signed'])): ?>
                                                            <a href="#" class="portal-btn-secondary portal-btn-sm" onclick="viewDoc('image/bukti/<?php echo htmlspecialchars($book['file_kontrak_signed']); ?>', 'Kontrak Bermaterai #<?php echo $book['kode_booking']; ?>')">
                                                                <i class="fa fa-eye"></i> Lihat Signed
                                                            </a>
                                                        <?php else: ?>
                                                            <?php if (!empty($book['file_kontrak']) && !in_array($book['status'], ['Batal', 'Cancel', 'Ditolak', 'Selesai'])): ?>
                                                                <a href="#" class="portal-btn portal-btn-sm upload-contract-trigger" data-kode="<?php echo htmlspecialchars($book['kode_booking']); ?>">
                                                                    <i class="fa fa-upload"></i> Unggah Kontrak
                                                                </a>
                                                            <?php else: ?>
                                                                <span class="text-muted">-</span>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                    <?php 
                                            endif;
                                        endwhile;
                                    }
                                    
                                    if (!$has_contracts):
                                    ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">Belum ada kontrak aktif.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                     
                </div>
            </div>

            <!-- 6. EDIT PROFILE TAB -->
            <div id="section-profile" class="portal-section <?php echo $active_tab == 'profile' ? 'active' : ''; ?>">
                <div class="portal-main-panel">
                    <div class="panel-header-container">
                        <h3 class="panel-title"><i class="fa fa-user"></i> Pengaturan Data Akun & Dokumen Syarat</h3>
                    </div>

                    <form method="post" action="" enctype="multipart/form-data" id="profileForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="portal-form-group">
                                    <label>Nama Lengkap / PIC Terdaftar</label>
                                    <input type="text" class="portal-form-control" name="fullname" value="<?php echo htmlspecialchars($user['nama_user']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="portal-form-group">
                                    <label>Nomor HP PIC / Penyewa</label>
                                    <input type="text" class="portal-form-control" name="phone" value="<?php echo htmlspecialchars($user['telp']); ?>" required>
                                </div>
                            </div>
                        </div>

                        <?php if ($is_corporate): ?>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="portal-form-group">
                                        <label>Nama Lengkap Perusahaan B2B</label>
                                        <input type="text" class="portal-form-control" name="nama_perusahaan" value="<?php echo htmlspecialchars($corporate_profile['nama_perusahaan'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="portal-form-group">
                                        <label>Sektor / Bidang Usaha</label>
                                        <input type="text" class="portal-form-control" name="bidang_usaha" value="<?php echo htmlspecialchars($corporate_profile['bidang_usaha'] ?? ''); ?>" placeholder="Minyak, Mining, Logistik">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="portal-form-group">
                                        <label>Jabatan Jabatan PIC</label>
                                        <input type="text" class="portal-form-control" name="jabatan" value="<?php echo htmlspecialchars($corporate_profile['jabatan'] ?? ''); ?>" placeholder="Procurement Manager">
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="portal-form-group">
                            <label>Alamat Pengiriman / Korespondensi</label>
                            <textarea class="portal-form-control" name="alamat" rows="3" required><?php echo htmlspecialchars($user['alamat'] ?? ''); ?></textarea>
                        </div>

                        <hr style="border-top: 1px solid var(--border-color); margin: 25px 0;">
                        <h4 style="font-size: 14px; font-weight: 700; color: var(--gold); margin-bottom: 18px; letter-spacing: 0.5px;">Syarat Verifikasi Dokumen Identitas (Max 5MB)</h4>

                        <div class="row">
                            <?php if ($is_corporate): ?>
                                <!-- B2B NPWP -->
                                <div class="col-md-6">
                                    <div class="portal-form-group">
                                        <label>Dokumen Nomor Pokok Wajib Pajak (NPWP)</label>
                                        <?php if (!empty($corporate_profile['npwp'])): ?>
                                            <div class="uploaded-preview-container">
                                                <?php 
                                                $ext = strtolower(pathinfo($corporate_profile['npwp'], PATHINFO_EXTENSION));
                                                if ($ext == 'pdf'):
                                                ?>
                                                    <div class="uploaded-preview-fallback"><i class="fa fa-file-pdf-o"></i></div>
                                                <?php else: ?>
                                                    <img class="uploaded-preview-img" src="image/id/<?php echo htmlspecialchars($corporate_profile['npwp']); ?>" alt="NPWP">
                                                <?php endif; ?>
                                                <div class="uploaded-preview-info">
                                                    <div class="uploaded-preview-name"><?php echo htmlspecialchars($corporate_profile['npwp']); ?></div>
                                                    <div class="uploaded-preview-size">Dokumen Terupload</div>
                                                </div>
                                                <div class="uploaded-preview-actions">
                                                    <a href="#" class="uploaded-preview-btn view-btn" onclick="viewDoc('image/id/<?php echo htmlspecialchars($corporate_profile['npwp']); ?>', 'NPWP Perusahaan')"><i class="fa fa-eye"></i></a>
                                                    <a href="?action=delete_doc&doc=npwp" class="uploaded-preview-btn" onclick="return confirm('Apakah Anda yakin ingin menghapus NPWP ini?');"><i class="fa fa-trash"></i></a>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="upload-container-box">
                                                <i class="fa fa-cloud-upload"></i>
                                                <div class="upload-box-text">Pilih File NPWP Baru</div>
                                                <input type="file" class="upload-hidden-input" name="npwp" accept="image/*,application/pdf" onchange="previewDocInput(this, 'npwpPreview')">
                                            </div>
                                            <div id="npwpPreview" style="display: none;"></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- B2B SIUP -->
                                <div class="col-md-6">
                                    <div class="portal-form-group">
                                        <label>Dokumen SIUP / NIB Perusahaan</label>
                                        <?php if (!empty($corporate_profile['siup'])): ?>
                                            <div class="uploaded-preview-container">
                                                <?php 
                                                $ext = strtolower(pathinfo($corporate_profile['siup'], PATHINFO_EXTENSION));
                                                if ($ext == 'pdf'):
                                                ?>
                                                    <div class="uploaded-preview-fallback"><i class="fa fa-file-pdf-o"></i></div>
                                                <?php else: ?>
                                                    <img class="uploaded-preview-img" src="image/id/<?php echo htmlspecialchars($corporate_profile['siup']); ?>" alt="SIUP NIB">
                                                <?php endif; ?>
                                                <div class="uploaded-preview-info">
                                                    <div class="uploaded-preview-name"><?php echo htmlspecialchars($corporate_profile['siup']); ?></div>
                                                    <div class="uploaded-preview-size">Dokumen Terupload</div>
                                                </div>
                                                <div class="uploaded-preview-actions">
                                                    <a href="#" class="uploaded-preview-btn view-btn" onclick="viewDoc('image/id/<?php echo htmlspecialchars($corporate_profile['siup']); ?>', 'SIUP / NIB Perusahaan')"><i class="fa fa-eye"></i></a>
                                                    <a href="?action=delete_doc&doc=siup" class="uploaded-preview-btn" onclick="return confirm('Apakah Anda yakin ingin menghapus SIUP/NIB ini?');"><i class="fa fa-trash"></i></a>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="upload-container-box">
                                                <i class="fa fa-cloud-upload"></i>
                                                <div class="upload-box-text">Pilih File SIUP/NIB Baru</div>
                                                <input type="file" class="upload-hidden-input" name="siup" accept="image/*,application/pdf" onchange="previewDocInput(this, 'siupPreview')">
                                            </div>
                                            <div id="siupPreview" style="display: none;"></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <!-- B2C KTP -->
                                <div class="col-md-6">
                                    <div class="portal-form-group">
                                        <label>Kartu Tanda Penduduk (KTP) Penyewa</label>
                                        <?php if (!empty($user['ktp'])): ?>
                                            <div class="uploaded-preview-container">
                                                <?php 
                                                $ext = strtolower(pathinfo($user['ktp'], PATHINFO_EXTENSION));
                                                if ($ext == 'pdf'):
                                                ?>
                                                    <div class="uploaded-preview-fallback"><i class="fa fa-file-pdf-o"></i></div>
                                                <?php else: ?>
                                                    <img class="uploaded-preview-img" src="image/id/<?php echo htmlspecialchars($user['ktp']); ?>" alt="KTP">
                                                <?php endif; ?>
                                                <div class="uploaded-preview-info">
                                                    <div class="uploaded-preview-name"><?php echo htmlspecialchars($user['ktp']); ?></div>
                                                    <div class="uploaded-preview-size">Dokumen Terupload</div>
                                                </div>
                                                <div class="uploaded-preview-actions">
                                                    <a href="#" class="uploaded-preview-btn view-btn" onclick="viewDoc('image/id/<?php echo htmlspecialchars($user['ktp']); ?>', 'KTP Penyewa')"><i class="fa fa-eye"></i></a>
                                                    <a href="?action=delete_doc&doc=ktp" class="uploaded-preview-btn" onclick="return confirm('Apakah Anda yakin ingin menghapus KTP ini?');"><i class="fa fa-trash"></i></a>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="upload-container-box">
                                                <i class="fa fa-cloud-upload"></i>
                                                <div class="upload-box-text">Pilih File KTP Baru</div>
                                                <input type="file" class="upload-hidden-input" name="ktp" accept="image/*,application/pdf" onchange="previewDocInput(this, 'ktpPreview')">
                                            </div>
                                            <div id="ktpPreview" style="display: none;"></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- B2C SIM -->
                                <div class="col-md-6">
                                    <div class="portal-form-group">
                                        <label>Surat Izin Mengemudi (SIM) Penyewa</label>
                                        <?php if (!empty($user['kk'])): ?>
                                            <div class="uploaded-preview-container">
                                                <?php 
                                                $ext = strtolower(pathinfo($user['kk'], PATHINFO_EXTENSION));
                                                if ($ext == 'pdf'):
                                                ?>
                                                    <div class="uploaded-preview-fallback"><i class="fa fa-file-pdf-o"></i></div>
                                                <?php else: ?>
                                                    <img class="uploaded-preview-img" src="image/id/<?php echo htmlspecialchars($user['kk']); ?>" alt="SIM">
                                                <?php endif; ?>
                                                <div class="uploaded-preview-info">
                                                    <div class="uploaded-preview-name"><?php echo htmlspecialchars($user['kk']); ?></div>
                                                    <div class="uploaded-preview-size">Dokumen Terupload</div>
                                                </div>
                                                <div class="uploaded-preview-actions">
                                                    <a href="#" class="uploaded-preview-btn view-btn" onclick="viewDoc('image/id/<?php echo htmlspecialchars($user['kk']); ?>', 'SIM Penyewa')"><i class="fa fa-eye"></i></a>
                                                    <a href="?action=delete_doc&doc=kk" class="uploaded-preview-btn" onclick="return confirm('Apakah Anda yakin ingin menghapus SIM ini?');"><i class="fa fa-trash"></i></a>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="upload-container-box">
                                                <i class="fa fa-cloud-upload"></i>
                                                <div class="upload-box-text">Pilih File SIM Baru</div>
                                                <input type="file" class="upload-hidden-input" name="sim" accept="image/*,application/pdf" onchange="previewDocInput(this, 'simPreview')">
                                            </div>
                                            <div id="simPreview" style="display: none;"></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="text-right" style="margin-top: 25px;">
                            <button type="submit" name="update_profile" class="portal-btn">
                                <i class="fa fa-save"></i> Simpan Profil
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Booking Details Viewer (AJAX powered self-contained feature!) -->
<div class="modal fade" id="bookingDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content portal-modal-content">
            <div class="modal-header portal-modal-header">
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.8;"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title portal-modal-title" style="font-weight: 800;"><i class="fa fa-info-circle text-warning"></i> Detail Rincian Pemesanan Armada</h4>
            </div>
            <div class="modal-body portal-modal-body" style="color: #e2e8f0; font-size: 13px;">
                <div class="text-center" style="margin-bottom: 20px;">
                    <div id="detailVehImageContainer" style="display: flex; gap: 10px; justify-content: center; overflow-x: auto; padding-bottom: 10px;">
                        <img id="detailVehImage" class="img-responsive" src="" alt="Armada" style="max-height: 180px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08);">
                    </div>
                    <div id="detailVehName" style="width:100%; margin-top: 12px; margin-bottom: 4px;"></div>
                    <p style="font-size: 14px; color: var(--gold); font-weight: 800; margin-top: 8px;" id="detailVehPrice"></p>
                </div>
                
                <table class="table" style="background: transparent; margin-bottom: 0;">
                    <tbody>
                        <tr>
                            <td style="border-top: none; color: var(--text-muted); font-weight: 700; width: 140px; padding: 8px 0;">Kode Booking:</td>
                            <td style="border-top: none; color: white; font-weight: 800;" id="detailKode">#BK-2025-0042</td>
                        </tr>
                        <tr id="detailNopolRow" style="display: none;">
                            <td style="border-top: none; color: var(--text-muted); font-weight: 700; padding: 8px 0;">No. Polisi:</td>
                            <td style="border-top: none; color: white; font-weight: 800;" id="detailNopol">Plat Nomor</td>
                        </tr>
                        <tr>
                            <td style="border-top: none; color: var(--text-muted); font-weight: 700; padding: 8px 0;">Masa Penyewaan:</td>
                            <td style="border-top: none;" id="detailDates">01 Jun – 30 Jun 2025</td>
                        </tr>
                        <tr>
                            <td style="border-top: none; color: var(--text-muted); font-weight: 700; padding: 8px 0;">Durasi Sewa:</td>
                            <td style="border-top: none;" id="detailDuration">30 Hari</td>
                        </tr>
                        <tr>
                            <td style="border-top: none; color: var(--text-muted); font-weight: 700; padding: 8px 0;">Metode Penyerahan:</td>
                            <td style="border-top: none;" id="detailPickup">Site Muara Enim</td>
                        </tr>
                        <tr>
                            <td style="border-top: none; color: var(--text-muted); font-weight: 700; padding: 8px 0;">Biaya Armada:</td>
                            <td style="border-top: none;" id="detailArmadaCost">Rp 22.500.000</td>
                        </tr>
                        <tr>
                            <td style="border-top: none; color: var(--text-muted); font-weight: 700; padding: 8px 0;">Biaya Driver:</td>
                            <td style="border-top: none;" id="detailDriverCost">Rp 0</td>
                        </tr>
                        <tr id="detailMobDemobRow" style="display: none;">
                            <td style="border-top: none; color: var(--text-muted); font-weight: 700; padding: 8px 0;">Biaya Mob Demob:</td>
                            <td style="border-top: none;" id="detailMobDemobCost">Rp 0</td>
                        </tr>
                        <tr>
                            <td style="border-top: none; color: var(--gold); font-weight: 800; padding: 8px 0;">Total Pembayaran:</td>
                            <td style="border-top: none; color: var(--gold); font-weight: 800; font-size: 15px;" id="detailTotalCost">Rp 22.500.000</td>
                        </tr>
                        <tr id="detailBuktiRow" style="display: none;">
                            <td style="border-top: none; color: var(--text-muted); font-weight: 700; padding: 8px 0;">Bukti Pembayaran:</td>
                            <td style="border-top: none;">
                                <a id="detailBuktiLink" href="#" style="color: var(--gold); font-weight: 700; text-decoration: underline;">
                                    <i class="fa fa-file-image-o"></i> Lihat Bukti Transfer
                                </a>
                            </td>
                        </tr>
                        <tr id="detailContractRow" style="display: none;">
                            <td style="border-top: none; color: var(--text-muted); font-weight: 700; padding: 8px 0;">Kontrak Awal (SPA):</td>
                            <td style="border-top: none;">
                                <a id="detailContractLink" href="#" style="color: var(--gold); font-weight: 700; text-decoration: underline;" target="_blank">
                                    <i class="fa fa-file-pdf-o"></i> Unduh Kontrak Kerja
                                </a>
                            </td>
                        </tr>
                        <tr id="detailContractSignedRow" style="display: none;">
                            <td style="border-top: none; color: var(--text-muted); font-weight: 700; padding: 8px 0;">Kontrak Bermaterai:</td>
                            <td style="border-top: none;">
                                <a id="detailContractSignedLink" href="#" style="color: var(--gold); font-weight: 700; text-decoration: underline;" target="_blank">
                                    <i class="fa fa-file-pdf-o"></i> Unduh Kontrak Bermaterai (Signed)
                                </a>
                            </td>
                        </tr>
                    </tbody>
                </table>
                
                <!-- Signed Contract Upload Box -->
                <div id="detailUploadContractRow" style="display: none; background: rgba(251, 191, 36, 0.05); border: 1px solid rgba(251, 191, 36, 0.15); border-radius: 8px; padding: 15px; margin-top: 15px;">
                    <h5 style="color: white; font-weight: 800; font-size: 13px; margin: 0 0 8px; text-transform: uppercase; display: flex; align-items: center; gap: 8px;">
                        <i class="fa fa-upload text-warning"></i> Unggah Kontrak Kerja Bermaterai
                    </h5>
                    <p style="color: #94a3b8; font-size: 11px; font-weight: 600; line-height: 1.4; margin-bottom: 12px;">
                        Silakan unduh dokumen kontrak awal di atas, cetak dan tandatangani secara fisik di atas materai, lalu pindai/foto dokumen lengkap tersebut dan unggah di bawah ini untuk lanjut ke pembayaran.
                    </p>
                    <form method="post" enctype="multipart/form-data" action="corporate-dashboard?tab=bookings">
                        <input type="hidden" name="contract_ref_id" id="detailContractRefId" value="">
                        <div class="form-group" style="margin-bottom: 15px;">
                            <div class="upload-container-box" style="padding: 15px; min-height: 100px;">
                                <i class="fa fa-cloud-upload" style="font-size: 24px; margin-bottom: 5px;"></i>
                                <div class="upload-box-text" style="font-size: 11.5px;">Ketuk & Pilih File Kontrak Bermaterai</div>
                                <div class="upload-box-subtext" style="font-size: 9.5px;">PDF / Word / Gambar (Max 5MB)</div>
                                <input type="file" class="upload-hidden-input" name="bukti_kontrak" accept="image/*,application/pdf,.doc,.docx" onchange="previewDocInput(this, 'contractModalPreviewArea')" required>
                            </div>
                            <div id="contractModalPreviewArea" style="display: none;"></div>
                        </div>
                        <button type="submit" name="submit_signed_contract" class="portal-btn portal-btn-sm" style="width: 100%; justify-content: center;"><i class="fa fa-check-circle"></i> Unggah &amp; Setujui Kontrak</button>
                    </form>
                </div>
            </div>
            <div class="modal-footer portal-modal-footer" style="display: flex; justify-content: space-between;">
                <button type="button" class="portal-btn-secondary portal-btn-sm" data-dismiss="modal">Tutup</button>
                <div style="display: flex; gap: 8px;">
                    <a href="" target="_blank" class="portal-btn-secondary portal-btn-sm" id="detailPrintLink"><i class="fa fa-print"></i> Cetak</a>
                    <button type="button" class="portal-btn portal-btn-sm" id="detailPayBtn"><i class="fa fa-credit-card"></i> Bayar Sekarang</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload Contract -->
<div class="modal fade" id="uploadContractModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content portal-modal-content">
            <div class="modal-header portal-modal-header">
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.8;"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title portal-modal-title" style="font-weight: 800;"><i class="fa fa-upload text-warning"></i> Unggah Kontrak Bermaterai</h4>
            </div>
            <div class="modal-body portal-modal-body" style="color: #e2e8f0; font-size: 13px;">
                <p style="color: #94a3b8; font-size: 12px; font-weight: 600; line-height: 1.5; margin-bottom: 15px;">
                    Silakan cetak draft kontrak awal yang telah dikirimkan oleh Admin, tandatangani secara fisik di atas materai, kemudian scan atau foto dokumen tersebut dan unggah di sini.
                </p>
                <form method="post" enctype="multipart/form-data" action="corporate-dashboard?tab=bookings">
                    <input type="hidden" name="contract_ref_id" id="uploadContractRefId" value="">
                    <div class="portal-form-group" style="margin-bottom: 15px;">
                        <label>Pilih File Kontrak Bermaterai (Signed)</label>
                        <div class="upload-container-box" style="padding: 20px; min-height: 120px;">
                            <i class="fa fa-cloud-upload" style="font-size: 32px; margin-bottom: 8px;"></i>
                            <div class="upload-box-text">Ketuk & Pilih File Kontrak Bermaterai</div>
                            <div class="upload-box-subtext">PDF / Word / Gambar (Max 5MB)</div>
                            <input type="file" class="upload-hidden-input" name="bukti_kontrak" id="modalContractUploadInput" accept="image/*,application/pdf,.doc,.docx" onchange="previewDocInput(this, 'contractModalPreviewArea2')" required>
                        </div>
                        <div id="contractModalPreviewArea2" style="display: none; margin-top: 10px;"></div>
                    </div>
                    <div class="text-right" style="margin-top: 20px;">
                        <button type="button" class="portal-btn-secondary portal-btn-sm" data-dismiss="modal" style="margin-right: 10px;">Batal</button>
                        <button type="submit" name="submit_signed_contract" class="portal-btn portal-btn-sm"><i class="fa fa-check-circle"></i> Unggah &amp; Setujui Kontrak</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Document Viewer -->
<div class="modal fade" id="docViewerModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content portal-modal-content">
            <div class="modal-header portal-modal-header">
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.8;"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title portal-modal-title" id="docViewerTitle">Detail Dokumen</h4>
            </div>
            <div class="modal-body portal-modal-body text-center">
                <div id="docViewerContent"></div>
            </div>
        </div>
    </div>
</div>

<!-- Footer Global -->
<?php include('includes/footer.php'); ?>

<!-- Scripts -->
<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>

<script>
// Sleek Client-side tab navigation (With clean back-and-forth toggles without reloads!)
$(document).ready(function() {
    // Read the query tab parameter or use local state
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab');
    
    if (tabParam) {
        switchTab(tabParam);
    }

    // Auto-open booking details modal if 'kode' query param is present
    const kodeParam = urlParams.get('kode');
    if (kodeParam) {
        setTimeout(function() {
            // Switch tab to bookings first
            switchTab('bookings');
            // Trigger ajax details modal popup
            const trigger = $(`.view-booking-trigger[data-kode="${kodeParam}"]`).first();
            if (trigger.length) {
                trigger.click();
            } else {
                // If not found in the immediate recent list, we can manually trigger the AJAX
                $('<a class="view-booking-trigger" data-kode="' + kodeParam + '"></a>').appendTo('body').click().remove();
            }
        }, 300);
    }

    // Auto-select and fill payment if ref query param is present
    const refParam = urlParams.get('ref');
    const amountParam = urlParams.get('amount');
    if (refParam) {
        setTimeout(function() {
            switchTab('payment');
            $('#paymentRef').val(refParam).change();
            if (amountParam) {
                $('#paymentAmount').val(formatRupiahJS(amountParam));
            }
        }, 300);
    }
    
    // SPA-friendly click triggers on sidebar menu links
    $('.portal-nav-link').click(function(e) {
        const href = $(this).attr('href');
        const match = href.match(/\?tab=([^&]+)/);
        if (match) {
            e.preventDefault();
            const tabName = match[1];
            switchTab(tabName);
            window.history.pushState(null, '', href);
        }
    });

    // Auto-update price when selecting billing option in Upload Pembayaran
    $('#paymentRef').on('change', function() {
        const option = $(this).find('option:selected');
        const amount = option.data('amount');
        if (amount) {
            $('#paymentAmount').val(formatRupiahJS(amount.toString()));
        } else {
            $('#paymentAmount').val('');
        }
    });
    
    // Quick-Pay action in tables to fill in uploader details
    $(document).on('click', '.quick-pay-trigger', function(e) {
        e.preventDefault();
        const ref = $(this).data('ref');
        const amount = $(this).data('amount');
        
        switchTab('payment');
        $('#paymentRef').val(ref).change();
        $('#paymentAmount').val(formatRupiahJS(amount.toString()));
        
        // Save history state
        window.history.pushState(null, '', `corporate-dashboard.php?tab=payment&ref=${ref}&amount=${amount}`);
    });
    
    // Drag-and-drop / upload handle for payments with file size constraints (Max 5MB)
    $('#receiptUpload').change(function(e) {
        const file = e.target.files[0];
        if (file) {
            if (file.size > 5 * 1024 * 1024) {
                alert("Ukuran file terlalu besar! Maksimal diperbolehkan adalah 5MB.");
                clearReceiptUpload();
                return;
            }
            
            $('#receiptName').text(file.name);
            $('#receiptSize').text((file.size / (1024 * 1024)).toFixed(2) + ' MB');
            
            const reader = new FileReader();
            reader.onload = function(event) {
                if (file.type.match('image.*')) {
                    $('#receiptPreviewImg').attr('src', event.target.result).show();
                    $('#receiptFallback').hide();
                } else {
                    $('#receiptPreviewImg').hide();
                    $('#receiptFallback').show();
                }
            };
            reader.readAsDataURL(file);
            $('#receiptPreviewContainer').fadeIn();
        }
    });
    
    // Upload contract modal trigger
    $(document).on('click', '.upload-contract-trigger', function(e) {
        e.preventDefault();
        const kode = $(this).data('kode');
        $('#uploadContractRefId').val(kode);
        $('#modalContractUploadInput').val('');
        $('#contractModalPreviewArea2').hide().html('');
        $('#uploadContractModal').modal('show');
    });

    // AJAX-powered booking detail modal triggers
    $(document).on('click', '.view-booking-trigger', function(e) {
        e.preventDefault();
        const kode = $(this).data('kode');
        
        // Open the details loading state
        $.ajax({
            url: 'corporate-dashboard',
            type: 'GET',
            data: { action: 'get_booking_details', kode: kode },
            success: function(data) {
                const imgContainer = $('#detailVehImageContainer');
                imgContainer.empty();
                
                if (data.is_batch && data.images_list) {
                    const images = data.images_list.split(',');
                    images.forEach(img => {
                        if(img.trim() !== '') {
                            imgContainer.append('<img class="img-responsive" src="admin/img/vehicleimages/' + img.trim() + '" alt="Armada" style="height: 140px; width: auto; object-fit: cover; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08);">');
                        }
                    });
                    $('#detailVehName').html(data.nama_mobil_html);
                    $('#detailVehPrice').text('Total ' + data.total_units + ' Unit Armada');
                } else {
                    imgContainer.append('<img id="detailVehImage" class="img-responsive" src="admin/img/vehicleimages/' + data.image1 + '" alt="Armada" style="max-height: 180px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08);">');
                    $('#detailVehName').html("<h4 style='font-weight:800; color:white; margin:0;'>" + data.nama_merek + ' ' + data.nama_mobil + "</h4><div style='color:#94a3b8; font-size:12px; margin-top:4px;'>Tahun: " + data.tahun + "</div>");
                    $('#detailVehPrice').text(data.formatted_harga + ' / Hari');
                }

                $('#detailKode').text('#' + data.kode_booking);
                
                // Show plate number only if status is approved by admin
                if (data.status !== 'Menunggu Persetujuan' && data.status !== 'Batal' && data.status !== 'Cancel') {
                    $('#detailNopolRow').show();
                    $('#detailNopol').text(data.nopol);
                } else {
                    $('#detailNopolRow').hide();
                }

                $('#detailDates').text(data.tgl_mulai_formatted + ' – ' + data.tgl_selesai_formatted);
                $('#detailDuration').text(data.durasi + ' Hari');
                $('#detailPickup').text(data.pickup);
                
                if (data.is_batch) {
                    $('#detailArmadaCost').text(data.formatted_mobil_cost + ' (' + data.total_units + ' Unit)');
                } else {
                    $('#detailArmadaCost').text(data.formatted_mobil_cost);
                }
                
                $('#detailDriverCost').text(data.formatted_driver);
                
                // Show/hide mob demob row
                if (data.mob_demob && Number(data.mob_demob) > 0) {
                    $('#detailMobDemobRow').show();
                    $('#detailMobDemobCost').text(data.formatted_mob_demob);
                } else {
                    $('#detailMobDemobRow').hide();
                }
                
                $('#detailTotalCost').text(data.formatted_total);
                
                // Check if signed contract is blocking
                const isContractBlocking = (data.file_kontrak && data.file_kontrak.trim() !== '' && (!data.file_kontrak_signed || data.file_kontrak_signed.trim() === ''));

                // Show/hide print invoice link (Hidden from modal, available in Invoice tab)
                $('#detailPrintLink').hide();
                
                // Show/hide initial unsigned contract link (Hidden from modal, available in Kontrak tab)
                $('#detailContractRow').hide();
                
                // Show/hide signed stamped contract link (Hidden from modal, available in Kontrak tab)
                $('#detailContractSignedRow').hide();
                
                // Show/hide signed contract uploader form (Hidden from modal, available in Kontrak tab)
                $('#detailUploadContractRow').hide();
                
                // Show/hide proof of payment link if uploaded
                if (data.bukti_bayar && data.bukti_bayar.trim() !== '') {
                    $('#detailBuktiRow').show();
                    $('#detailBuktiLink').off('click').on('click', function(e) {
                        e.preventDefault();
                        $('#bookingDetailModal').modal('hide');
                        viewDoc('image/bukti/' + data.bukti_bayar, 'Bukti Transfer Sewa #' + data.kode_booking);
                    });
                } else {
                    $('#detailBuktiRow').hide();
                }
                
                // Show/hide payment button inside detail modal depending on status
                if (data.status === 'Menunggu Pembayaran' && !isContractBlocking) {
                    $('#detailPayBtn').show().off('click').on('click', function() {
                        $('#bookingDetailModal').modal('hide');
                        switchTab('payment');
                        $('#paymentRef').val(data.kode_booking).change();
                        
                        // Set and format the amount
                        const rawTotal = (data.durasi * data.harga) + Number(data.driver) + Number(data.mob_demob);
                        $('#paymentAmount').val(formatRupiahJS(rawTotal.toString()));
                    });
                } else {
                    $('#detailPayBtn').hide();
                }
                
                $('#bookingDetailModal').modal('show');
            },
            error: function() {
                alert('Gagal mengambil detail pemesanan.');
            }
        });
    });
});

function switchTab(tabName) {
    if (tabName === 'sewa') tabName = 'bookings';
    // Update active highlight classes on sidebar links
    $('.portal-nav-link').removeClass('active');
    $(`.portal-nav-link[href="?tab=${tabName}"]`).addClass('active');
    $(`.portal-nav-link[href="?tab=sewa"]`).addClass('active');
    
    // Toggle corresponding panels instantly
    $('.portal-section').removeClass('active');
    $(`#section-${tabName}`).addClass('active');
}

function clearReceiptUpload() {
    $('#receiptUpload').val('');
    $('#receiptPreviewContainer').fadeOut();
}

// Rupiah JS formatting logic
function formatRupiahJS(angka, prefix = 'Rp ') {
    let number_string = angka.replace(/[^,\d]/g, '').toString(),
        split = number_string.split(','),
        sisa = split[0].length % 3,
        rupiah = split[0].substr(0, sisa),
        ribuan = split[0].substr(sisa).match(/\d{3}/gi);

    if (ribuan) {
        let separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
    }

    rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
    return prefix == undefined ? rupiah : (rupiah ? prefix + rupiah : '');
}

$(document).on('keyup', '.rupiah-input', function(e) {
    $(this).val(formatRupiahJS($(this).val(), 'Rp '));
});

// Interactive Document Modal Viewer
function viewDoc(path, title) {
    $('#docViewerTitle').text(title);
    const ext = path.split('.').pop().toLowerCase();
    
    let content = '';
    if (ext === 'pdf') {
        content = `<iframe src="${path}" class="document-viewer-frame"></iframe>`;
    } else if (ext === 'doc' || ext === 'docx') {
        content = `
            <div style="padding: 40px 20px; text-align: center; color: white;">
                <i class="fa fa-file-word-o" style="font-size: 64px; color: var(--gold); margin-bottom: 20px;"></i>
                <h4 style="font-weight: 700; margin-bottom: 10px;">Dokumen Microsoft Word</h4>
                <p style="color: #94a3b8; font-size: 13px; margin-bottom: 25px;">Dokumen ini menggunakan format Word. Silakan unduh dokumen untuk membuka atau mencetak.</p>
                <a href="${path}" download class="portal-btn" style="display: inline-block; width: auto; padding: 12px 30px; font-weight: 800;"><i class="fa fa-download"></i> UNDUH KONTRAK</a>
            </div>
        `;
    } else {
        content = `<img src="${path}" class="img-responsive" style="max-height: 480px; margin: 0 auto; border-radius: 6px; border: 1px solid rgba(255,255,255,0.08);"/>`;
    }
    
    $('#docViewerContent').html(content);
    $('#docViewerModal').modal('show');
}

// Instant file upload preview in profile tab (Validating <= 5MB)
function previewDocInput(input, targetId) {
    const file = input.files[0];
    if (file) {
        if (file.size > 5 * 1024 * 1024) {
            alert("Ukuran file dokumen terlalu besar! Maksimal 5MB.");
            $(input).val('');
            $(`#${targetId}`).hide().html('');
            return;
        }
        
        const sizeMb = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
        let previewHtml = `
            <div class="uploaded-preview-container" style="margin-top: 8px; border-color: var(--gold);">
                <div class="uploaded-preview-fallback"><i class="fa fa-file-image-o"></i></div>
                <div class="uploaded-preview-info">
                    <div class="uploaded-preview-name">${file.name}</div>
                    <div class="uploaded-preview-size">File terpilih (${sizeMb})</div>
                </div>
            </div>
        `;
        
        $(`#${targetId}`).html(previewHtml).fadeIn();
    }
}
</script>

</body>
</html>
