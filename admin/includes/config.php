<?php
// Secure Session Settings
if (session_status() == PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.use_strict_mode', 1);
    if (isset($_SERVER['HTTPS']) && ($_SERVER['HTTPS'] === 'on' || $_SERVER['HTTPS'] === 1 || $_SERVER['SERVER_PORT'] == 443)) {
        ini_set('session.cookie_secure', 1);
    }
}

# Konek ke Web Server Lokal
$myHost	= "localhost";
$myUser	= "root";
$myPass	= "";
$myDbs	= "rental_shz";

$koneksidb = mysqli_connect( $myHost, $myUser, $myPass, $myDbs);
if (! $koneksidb) {
  echo "Failed Connection !";
} else {
  // Sync vehicle statuses dynamically based on active bookings today
  $today_date = date('Y-m-d');
  
  // 1. Reset vehicles that are 'booked' but have no active bookings today back to 'available'
  $query_reset = "UPDATE mobil SET status_kendaraan = 'available' 
                  WHERE status_kendaraan = 'booked' 
                  AND id_mobil NOT IN (
                      SELECT DISTINCT id_mobil FROM booking 
                      WHERE tgl_mulai <= '$today_date' 
                      AND tgl_selesai >= '$today_date' 
                      AND status NOT IN ('Batal', 'Cancel', 'Selesai', 'Ditolak', 'Menunggu Persetujuan')
                  )";
  mysqli_query($koneksidb, $query_reset);

  // 2. Set vehicles to 'booked' if they have an active booking today and are not under maintenance
  $query_set_booked = "UPDATE mobil SET status_kendaraan = 'booked' 
                       WHERE status_kendaraan != 'maintenance' 
                       AND id_mobil IN (
                           SELECT DISTINCT id_mobil FROM booking 
                           WHERE tgl_mulai <= '$today_date' 
                           AND tgl_selesai >= '$today_date' 
                           AND status NOT IN ('Batal', 'Cancel', 'Selesai', 'Ditolak', 'Menunggu Persetujuan')
                       )";
  mysqli_query($koneksidb, $query_set_booked);
}

?>