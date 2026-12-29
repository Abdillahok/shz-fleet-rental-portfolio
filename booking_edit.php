<?php
session_start();
$kode = isset($_GET['kode']) ? trim($_GET['kode']) : '';
header('location:corporate-dashboard.php?tab=payment' . (!empty($kode) ? '&ref=' . urlencode($kode) : ''));
exit();
?>