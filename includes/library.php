<?php
# Pengaturan tanggal komputer
date_default_timezone_set("Asia/Jakarta");

# Fungsi untuk membuat kode automatis
if (!function_exists('buatKode')) {
	function buatKode($tabel, $inisial){
		global $koneksidb;
		
		// Buat kode dengan kombinasi timestamp dan random (max 8 chars total)
		// Format: TRX + 5 char (dari timestamp milliseconds)
		do {
			// Ambil 5 digit terakhir dari timestamp untuk membuat unique code
			$timepart = substr(time() . rand(10000, 99999), -5);
			$kode = $inisial . $timepart;
			
			// Pastikan tidak lebih dari 8 karakter
			if(strlen($kode) > 8) {
				$kode = substr($kode, 0, 8);
			}
			
			// Cek apakah kode sudah ada
			$cek = mysqli_query($koneksidb, "SELECT * FROM $tabel WHERE kode_booking='$kode'");
		} while(mysqli_num_rows($cek) > 0 || strlen($kode) < 8);
		
		return $kode;
	}
}

# Fungsi untuk membalik tanggal dari format Indo (d-m-Y) -> English (Y-m-d)
if (!function_exists('InggrisTgl')) {
	function InggrisTgl($tanggal){
		$tgl=substr($tanggal,0,2);
		$bln=substr($tanggal,3,2);
		$thn=substr($tanggal,6,4);
		$tanggal="$thn-$bln-$tgl";
		return $tanggal;
	}
}

# Fungsi untuk membalik tanggal dari format English (Y-m-d) -> Indo (d-m-Y)
if (!function_exists('IndonesiaTgl')) {
	function IndonesiaTgl($tanggal){
		$tgl=substr($tanggal,8,2);
		$bln=substr($tanggal,5,2);
		$thn=substr($tanggal,0,4);
		$tanggal="$tgl-$bln-$thn";
		return $tanggal;
	}
}

# Fungsi untuk membalik tanggal dari format English (Y-m-d) -> Indo (d-m-Y)
if (!function_exists('Indonesia2Tgl')) {
	function Indonesia2Tgl($tanggal){
		$namaBln = array("01" => "Januari", "02" => "Februari", "03" => "Maret", "04" => "April", "05" => "Mei", "06" => "Juni", 
						 "07" => "Juli", "08" => "Agustus", "09" => "September", "10" => "Oktober", "11" => "November", "12" => "Desember");
						 
		$tgl=substr($tanggal,8,2);
		$bln=substr($tanggal,5,2);
		$thn=substr($tanggal,0,4);
		$tanggal ="$tgl ".$namaBln[$bln]." $thn";
		return $tanggal;
	}
}

if (!function_exists('hitungHari')) {
	function hitungHari($myDate1, $myDate2){
		$myDate1 = strtotime($myDate1);
		$myDate2 = strtotime($myDate2);
 
		return ($myDate2 - $myDate1)/ (24 *3600);
	}
}

# Fungsi untuk membuat format rupiah pada angka (uang)
if (!function_exists('format_angka')) {
	function format_angka($angka) {
		$hasil =  number_format($angka,0, ",",".");
		return $hasil;
	}
}

# Fungsi untuk format tanggal, dipakai plugins Callendar
if (!function_exists('form_tanggal')) {
	function form_tanggal($nama,$value=''){
		echo" <input type='text' name='$nama' id='$nama' size='11' maxlength='20' value='$value'/>&nbsp;
		<img src='images/calendar-add-icon.png' align='top' style='cursor:pointer; margin-top:7px;' alt='kalender'onclick=\"displayCalendar(document.getElementById('$nama'),'dd-mm-yyyy',this)\"/>			
		";
	}
}

if (!function_exists('angkaTerbilang')) {
	function angkaTerbilang($x){
		$abil = array("", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas");
		if ($x < 12)
			return " " . $abil[$x];
		elseif ($x < 20)
			return angkaTerbilang($x - 10) . " belas";
		elseif ($x < 100)
			return angkaTerbilang($x / 10) . " puluh" . angkaTerbilang($x % 10);
		elseif ($x < 200)
			return " seratus" . angkaTerbilang($x - 100);
		elseif ($x < 1000)
			return angkaTerbilang($x / 100) . " ratus" . angkaTerbilang($x % 100);
		elseif ($x < 2000)
			return " seribu" . angkaTerbilang($x - 1000);
		elseif ($x < 1000000)
			return angkaTerbilang($x / 1000) . " ribu" . angkaTerbilang($x % 1000);
		elseif ($x < 1000000000)
			return angkaTerbilang($x / 1000000) . " juta" . angkaTerbilang($x % 1000000);
	}
}
?>