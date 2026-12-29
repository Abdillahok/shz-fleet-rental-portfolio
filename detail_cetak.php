<?php
include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');
$kode = isset($_GET['kode']) ? mysqli_real_escape_string($koneksidb, trim($_GET['kode'])) : '';
if (empty($kode)) { die('Parameter tidak valid.'); }

// Dapatkan batch_id dari kode_booking ini
$q_batch = mysqli_query($koneksidb, "SELECT batch_id FROM booking WHERE kode_booking='$kode'");
$r_batch = mysqli_fetch_assoc($q_batch);
$batch_id = ($r_batch && !empty($r_batch['batch_id'])) ? $r_batch['batch_id'] : null;

if ($batch_id) {
    $sql1 = "SELECT b.batch_id, 
                    MAX(b.kode_booking) as kode_booking,
                    MAX(b.tgl_booking) as tgl_booking,
                    MAX(b.tgl_mulai) as tgl_mulai,
                    MAX(b.tgl_selesai) as tgl_selesai,
                    MAX(b.durasi) as durasi,
                    MAX(b.status) as status,
                    MAX(b.pickup) as pickup,
                    MAX(users.nama_user) as nama_user,
                    MAX(users.telp) as telp,
                    MAX(users.alamat) as user_alamat,
                    MAX(cp.nama_perusahaan) as nama_perusahaan,
                    MAX(cp.no_telepon) as corp_telp,
                    MAX(cp.alamat) as corp_alamat,
                    SUM(IFNULL(b.driver, 0)) as total_driver,
                    SUM(IFNULL(b.mob_demob, 0)) as total_mob_demob,
                    SUM((b.durasi / 30) * mobil.harga) as total_biayamobil
                FROM booking b
                INNER JOIN mobil ON b.id_mobil=mobil.id_mobil
                INNER JOIN users ON users.email=b.email
                LEFT JOIN corporate_profiles cp ON b.id_corporate=cp.id_corporate
                WHERE b.batch_id ='$batch_id'";
} else {
    $sql1   = "SELECT booking.*, mobil.harga, mobil.nama_mobil, mobil.nopol, merek.nama_merek, users.nama_user, users.telp, users.alamat as user_alamat, cp.nama_perusahaan, cp.no_telepon as corp_telp, cp.alamat as corp_alamat,
                ((booking.durasi / 30) * mobil.harga) as total_biayamobil
                FROM booking
                INNER JOIN mobil ON booking.id_mobil=mobil.id_mobil
                INNER JOIN merek ON merek.id_merek=mobil.id_merek
                INNER JOIN users ON users.email=booking.email
                LEFT JOIN corporate_profiles cp ON booking.id_corporate=cp.id_corporate
                WHERE booking.kode_booking='$kode'";
}

$query1 = mysqli_query($koneksidb, $sql1);
$result = mysqli_fetch_array($query1);

if (!$result || empty($result['kode_booking'])) {
    echo "Invoice tidak ditemukan.";
    exit;
}

if ($batch_id) {
    $totalmobil = $result['total_biayamobil'];
    $drivercharges = $result['total_driver'];
    $mob_demob = isset($result['total_mob_demob']) ? intval($result['total_mob_demob']) : 0;
} else {
    $totalmobil = $result['total_biayamobil'];
    $drivercharges = isset($result['driver']) ? intval($result['driver']) : 0;
    $mob_demob = isset($result['mob_demob']) ? intval($result['mob_demob']) : 0;
}

$totalsewa = $totalmobil + $drivercharges + $mob_demob;

$penerima = !empty($result['nama_perusahaan']) ? $result['nama_perusahaan'] : $result['nama_user'];

// Rincian Kendaraan String
$vehicles_str = "";
$total_units = 0;
if ($batch_id) {
    $q_cars = mysqli_query($koneksidb, "SELECT m.nama_mobil, mk.nama_merek, m.tahun, m.nopol, COUNT(b.id_mobil) as qty, MAX(b.driver) as is_driver, MAX(b.mob_demob) as is_mob_demob FROM booking b JOIN mobil m ON b.id_mobil = m.id_mobil JOIN merek mk ON m.id_merek = mk.id_merek WHERE b.batch_id = '$batch_id' GROUP BY m.id_mobil");
    $arr_cars = [];
    while($c = mysqli_fetch_assoc($q_cars)) {
        $arr_cars[] = $c['nama_merek'] . " " . $c['nama_mobil'] . " (" . $c['nopol'] . ")";
        $total_units += $c['qty'];
    }
    $vehicles_str = implode(", ", $arr_cars);
} else {
    $vehicles_str = $result['nama_merek'] . ' ' . $result['nama_mobil'] . ' (' . $result['nopol'] . ')';
    $total_units = 1;
}

$deskripsi_invoice = "Pembayaran Rental $total_units Unit $vehicles_str";
if ($drivercharges > 0) $deskripsi_invoice .= " + Driver";
$deskripsi_invoice .= " Periode " . date('d M Y', strtotime($result['tgl_mulai'])) . " &ndash; " . date('d M Y', strtotime($result['tgl_selesai']));
if ($mob_demob > 0) $deskripsi_invoice .= " (+ Mob Demob)";

// Bank Details - Hardcoded to match the authentic CV Setia Hati Zikir physical invoice
$bank_info = "<strong>Bank : MANDIRI</strong><br><strong>No.Rekening : 110-00-1898313-7</strong><br><strong>Atas Nama : Setia Hati Zikir</strong>";
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>INVOICE & KWITANSI - <?php echo !empty($result['batch_id']) ? $result['batch_id'] : $result['kode_booking']; ?></title>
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
                    <tr><td>No.</td><td>: <strong><?php echo !empty($result['batch_id']) ? $result['batch_id'] : $result['kode_booking']; ?></strong></td></tr>
                    <tr><td>Tanggal</td><td>: <?php echo date('d M Y', strtotime($result['tgl_booking'])); ?></td></tr>
                    <tr><td>Mata Uang</td><td>: IDR</td></tr>
                    <tr><td>No.PO</td><td>: <?php echo !empty($result['batch_id']) ? $result['batch_id'] : $result['kode_booking']; ?></td></tr>
                    <tr><td>Tgl PO</td><td>: <?php echo date('d M Y', strtotime($result['tgl_booking'])); ?></td></tr>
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
                        PO Number : <strong><?php echo !empty($result['batch_id']) ? $result['batch_id'] : $result['kode_booking']; ?></strong>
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
        
        <div style="font-weight:bold; margin-bottom:15px;">No.KW/<?php echo !empty($result['batch_id']) ? $result['batch_id'] : $result['kode_booking']; ?></div>
        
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
                <td><span class="dotted-line">Invoice <?php echo !empty($result['batch_id']) ? $result['batch_id'] : $result['kode_booking']; ?> <?php echo $deskripsi_invoice; ?></span></td>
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