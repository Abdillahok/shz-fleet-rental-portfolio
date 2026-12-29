<?php
session_start();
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

// Set filenames
$filename = "Laporan_Transaksi_SHZ_" . $awal . "_s_d_" . $akhir . ".xls";

// Headers to prompt download of Excel file
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Query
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
    WHERE b.tgl_booking BETWEEN '$awal' AND '$akhir'
    ORDER BY b.tgl_booking DESC, b.kode_booking DESC
";
$query = mysqli_query($koneksidb, $sqlsewa);
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<style>
  body { font-family: sans-serif; }
  .title { font-size: 16px; font-weight: bold; text-align: center; }
  .subtitle { font-size: 12px; text-align: center; margin-bottom: 20px; }
  table { border-collapse: collapse; width: 100%; }
  th { background-color: #e2e8f0; border: 1px solid #475569; font-weight: bold; text-align: center; font-size: 11px; padding: 6px; }
  td { border: 1px solid #94a3b8; padding: 6px; font-size: 11px; }
  .text-center { text-align: center; }
  .text-right { text-align: right; }
  .number { mso-number-format:"\#\,\#\#0"; }
</style>
</head>
<body>
  <div class="title">CV. SETIA HATI ZIKIR</div>
  <div class="title">LAPORAN TRANSAKSI PENYEUAN ARMADA</div>
  <div class="subtitle">Periode: <?php echo IndonesiaTgl($awal); ?> s/d <?php echo IndonesiaTgl($akhir); ?></div>
  
  <table>
    <thead>
      <tr>
        <th>No</th>
        <th>Kode Sewa</th>
        <th>Tanggal Pengajuan</th>
        <th>Penyewa / Perusahaan</th>
        <th>Merek & Tipe Kendaraan (No Polisi)</th>
        <th>Periode Sewa</th>
        <th>Durasi</th>
        <th>Biaya Sewa Unit (Rp)</th>
        <th>Biaya Driver (Rp)</th>
        <th>Biaya Mob/Demob (Rp)</th>
        <th>Grand Total (Rp)</th>
        <th>Status Pembayaran</th>
        <th>Status Booking</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $no = 0;
      $sum_sewa = 0;
      $sum_driver = 0;
      $sum_mob = 0;
      $sum_total = 0;
      
      while ($row = mysqli_fetch_assoc($query)) {
          $biaya_unit = ($row['durasi'] / 30) * $row['harga_mobil'];
          $biaya_driver = $row['driver'];
          $biaya_mob = $row['mob_demob'] ?? 0;
          $grand_total = $biaya_unit + $biaya_driver + $biaya_mob;
          
          // Get payment status details
          $stmt_pay = $koneksidb->prepare("SELECT SUM(jumlah) as total_paid FROM payment_tracking WHERE kode_booking = ? AND status_verifikasi = 'verified'");
          $stmt_pay->bind_param("s", $row['kode_booking']);
          $stmt_pay->execute();
          $pay_res = $stmt_pay->get_result()->fetch_assoc();
          $total_paid = $pay_res['total_paid'] ?? 0;
          $stmt_pay->close();
          
          $stmt_pay_details = $koneksidb->prepare("SELECT tgl_pembayaran, metode FROM payment_tracking WHERE kode_booking = ? AND status_verifikasi = 'verified' ORDER BY tgl_pembayaran DESC LIMIT 1");
          $stmt_pay_details->bind_param("s", $row['kode_booking']);
          $stmt_pay_details->execute();
          $pay_details = $stmt_pay_details->get_result()->fetch_assoc();
          $tgl_bayar = $pay_details['tgl_pembayaran'] ?? '-';
          $metode_bayar = $pay_details['metode'] ?? '-';
          $stmt_pay_details->close();
          
          // Payment status (only Lunas / Belum Lunas)
          $payment_status = "Belum Lunas";
          if ($total_paid >= $grand_total) {
              $payment_status = "Lunas";
          }
          
          // Booking status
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

          // Passed filter
          $no++;
          $sum_sewa += $biaya_unit;
          $sum_driver += $biaya_driver;
          $sum_mob += $biaya_mob;
          $sum_total += $grand_total;

          $penyewa_str = htmlspecialchars($row['nama_user']);
          if (!empty($row['id_corporate'])) {
              $penyewa_str .= " (PERUSAHAAN - " . htmlspecialchars($row['nama_perusahaan']) . ")";
          } else {
              $penyewa_str .= " (PERORANGAN)";
          }
          
          $bayar_str = $payment_status;
          if ($payment_status !== 'Belum Lunas' && $payment_status !== '-' && $tgl_bayar !== '-') {
              $bayar_str .= " (" . htmlspecialchars($metode_bayar) . " " . date('d/m/Y', strtotime($tgl_bayar)) . ")";
          }

          echo "<tr>";
          echo "<td class='text-center'>$no</td>";
          echo "<td class='text-center'>{$row['kode_booking']}</td>";
          echo "<td class='text-center'>" . date('d/m/Y', strtotime($row['tgl_booking'])) . "</td>";
          echo "<td>$penyewa_str</td>";
          echo "<td>" . htmlspecialchars($row['nama_merek'] . " " . $row['nama_mobil'] . " (" . $row['nopol'] . ")") . "</td>";
          echo "<td class='text-center'>" . date('d/m/Y', strtotime($row['tgl_mulai'])) . " - " . date('d/m/Y', strtotime($row['tgl_selesai'])) . "</td>";
          echo "<td class='text-center'>{$row['durasi']} Hari</td>";
          echo "<td class='text-right number'>$biaya_unit</td>";
          echo "<td class='text-right number'>$biaya_driver</td>";
          echo "<td class='text-right number'>$biaya_mob</td>";
          echo "<td class='text-right number'>$grand_total</td>";
          echo "<td class='text-center'>$bayar_str</td>";
          echo "<td class='text-center'>$booking_status</td>";
          echo "</tr>";
      }
      ?>
    </tbody>
    <tfoot>
      <tr style="font-weight: bold; background-color: #e2e8f0;">
        <td colspan="7" class="text-center">TOTAL</td>
        <td class="text-right number"><?php echo $sum_sewa; ?></td>
        <td class="text-right number"><?php echo $sum_driver; ?></td>
        <td class="text-right number"><?php echo $sum_mob; ?></td>
        <td class="text-right number"><?php echo $sum_total; ?></td>
        <td colspan="2"></td>
      </tr>
    </tfoot>
  </table>
</body>
</html>
