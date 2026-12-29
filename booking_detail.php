<?php
session_start();
$kode = isset($_GET['kode']) ? trim($_GET['kode']) : '';
header('location:corporate-dashboard.php?tab=bookings' . (!empty($kode) ? '&kode=' . urlencode($kode) : ''));
exit();
?>