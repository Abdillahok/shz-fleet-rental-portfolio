<?php
session_start();
error_reporting(0);
include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');

if(isset($_GET['batch_id']) || isset($_GET['code'])) {
	$batch_id = isset($_GET['batch_id']) ? $_GET['batch_id'] : null;
    $kode_booking = isset($_GET['code']) ? $_GET['code'] : null;
    
    if ($batch_id) {
        $sqlsewa = "SELECT booking.*, mobil.*, merek.*, users.*, cp.nama_perusahaan, cp.email_perusahaan, cp.no_telepon as telp_perusahaan, cp.alamat as alamat_perusahaan, cp.npwp, cp.siup 
                    FROM booking
                    INNER JOIN mobil ON booking.id_mobil=mobil.id_mobil
                    INNER JOIN merek ON merek.id_merek=mobil.id_merek
                    INNER JOIN users ON users.email=booking.email
                    LEFT JOIN corporate_profiles cp ON booking.id_corporate=cp.id_corporate
                    WHERE booking.batch_id='$batch_id'";
    } else {
        $sqlsewa = "SELECT booking.*, mobil.*, merek.*, users.*, cp.nama_perusahaan, cp.email_perusahaan, cp.no_telepon as telp_perusahaan, cp.alamat as alamat_perusahaan, cp.npwp, cp.siup 
                    FROM booking
                    INNER JOIN mobil ON booking.id_mobil=mobil.id_mobil
                    INNER JOIN merek ON merek.id_merek=mobil.id_merek
                    INNER JOIN users ON users.email=booking.email
                    LEFT JOIN corporate_profiles cp ON booking.id_corporate=cp.id_corporate
                    WHERE booking.kode_booking='$kode_booking'";
    }
    
	$querysewa = mysqli_query($koneksidb,$sqlsewa);
    $bookings = [];
    $grand_total = 0;
    
    while ($row = mysqli_fetch_array($querysewa)) {
        $bookings[] = $row;
        $grand_total += (($row['durasi']/30) * $row['harga']) + $row['driver'] + $row['mob_demob'];
    }
    
    if (count($bookings) == 0) {
        echo "Data tidak ditemukan."; exit;
    }
    
    $rep = $bookings[0]; // representative data for user/status
} else {
	echo "ID Tidak Terbaca";
	exit;
}
?>
<html>
<head>
<link rel="stylesheet" href="css/printing.css">
<style>
.batch-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
.batch-table th, .batch-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
.batch-table th { background-color: #f5f5f5; font-weight: bold; }
</style>
</head>
<body>
<div id="section-to-print">
<div id="only-on-print">
	<h2>Detail Pesanan Grup (Batch)</h2>
</div>
<div class="modal-header">
	<button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">×</span></button>
	<h4 class="modal-title" id="myModalLabel">Detail Pesanan Grup: <?php echo $rep['batch_id'] ?: $rep['kode_booking']; ?></h4>
</div>
<div><br/></div>

<table width="100%">
	<tr>
		<td width="20%"><b>ID Batch / Referensi</b></td>
		<td width="2%"><b>:</b></td>
		<td width="78%"><b><?php echo $rep['batch_id'] ?: $rep['kode_booking'];?></b></td>
	</tr>
	<tr>
		<td width="20%"><b>Tanggal Mulai</b></td>
		<td width="2%"><b>:</b></td>
		<td width="78%"><?php echo IndonesiaTgl($rep['tgl_mulai']);?></td>
	</tr>
	<tr>
		<td width="20%"><b>Tanggal Selesai</b></td>
		<td width="2%"><b>:</b></td>
		<td width="78%"><?php echo IndonesiaTgl($rep['tgl_selesai']);?></td>
	</tr>
	<tr>
		<td width="20%"><b>Status Pesanan</b></td>
		<td width="2%"><b>:</b></td>
		<td width="78%"><b><?php echo $rep['status'];?></b></td>
	</tr>
	<tr><td colspan="3">&nbsp;</td></tr>
	<tr>
		<td width="20%"><b>Penyewa</b></td>
		<td width="2%"><b>:</b></td>
		<td width="78%">
			<?php 
			if (!empty($rep['nama_perusahaan'])) {
				echo "<b>" . $rep['nama_perusahaan'] . "</b> <span style='color:#666;'>(PIC: " . $rep['nama_user'] . ")</span>";
			} else {
				echo $rep['nama_user'];
			}
			?>
		</td>
	</tr>
	<?php if (!empty($rep['nama_perusahaan'])) { ?>
	<tr>
		<td width="20%"><b>Detail Perusahaan</b></td>
		<td width="2%"><b>:</b></td>
		<td width="78%">
			<div style="background: #f9f9f9; border: 1px solid #eee; padding: 10px; font-size: 13px;">
				<b>Email Kantor:</b> <?php echo $rep['email_perusahaan']; ?><br/>
				<b>Telp Kantor:</b> <?php echo $rep['telp_perusahaan']; ?><br/>
				<b>Alamat Kantor:</b> <?php echo $rep['alamat_perusahaan']; ?><br/>
				<b>NPWP:</b> <?php echo $rep['npwp']; ?><br/>
				<b>SIUP:</b> <?php echo $rep['siup']; ?>
			</div>
		</td>
	</tr>
	<?php } ?>
</table>

<hr style="margin:20px 0; border:0; border-top:1px solid #eee;" />
<h4>Rincian Armada & Biaya</h4>
<table class="batch-table">
    <thead>
        <tr>
            <th>No</th>
            <th>Kode TRX</th>
            <th>Armada (Bulanan)</th>
            <th>Durasi</th>
            <th>Subtotal Unit</th>
            <th>Biaya Driver</th>
            <th>Mob Demob</th>
            <th>Total Row</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $no = 1;
        foreach($bookings as $b): 
            $bulanan = $b['durasi'] / 30;
            $sub_unit = $bulanan * $b['harga'];
            $row_tot = $sub_unit + $b['driver'] + $b['mob_demob'];
        ?>
        <tr>
            <td><?php echo $no++; ?></td>
            <td><small>#<?php echo $b['kode_booking']; ?></small></td>
            <td><?php echo $b['nama_merek']." ".$b['nama_mobil']; ?><br><small class="text-muted"><?php echo format_rupiah($b['harga']); ?>/bln</small></td>
            <td><?php echo $b['durasi']; ?> Hari (<?php echo round($bulanan,1); ?> Bln)</td>
            <td><?php echo format_rupiah($sub_unit); ?></td>
            <td><?php echo format_rupiah($b['driver']); ?></td>
            <td><?php echo format_rupiah($b['mob_demob']); ?></td>
            <td><b><?php echo format_rupiah($row_tot); ?></b></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <th colspan="7" style="text-align:right; font-size:16px;">GRAND TOTAL KESELURUHAN:</th>
            <th style="font-size:16px; color:#d97706;"><?php echo format_rupiah($grand_total); ?></th>
        </tr>
    </tfoot>
</table>

<div style="margin-top: 20px; text-align: center;" id="only-on-print">
    <button onClick="window.print()" class="btn btn-primary" style="padding: 8px 20px; cursor: pointer;">Cetak Detail</button>
</div>
</div>
</body>
</html>