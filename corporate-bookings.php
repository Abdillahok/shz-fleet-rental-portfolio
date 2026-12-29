<?php
session_start();
include('includes/config.php');
include('includes/library.php');

if (!isset($_SESSION['login'])) {
    header("location:includes/login.php");
    die();
}

$email = $_SESSION['email'];
$user_query = "SELECT u.*, c.id_corporate FROM users u LEFT JOIN corporate_profiles c ON u.id_corporate = c.id_corporate WHERE u.email = '$email'";
$user_result = mysqli_query($koneksidb, $user_query);
$user = mysqli_fetch_assoc($user_result);
$id_corporate = $user['id_corporate'];

if (!$id_corporate) {
    header("location:index-b2b.php");
    die();
}

$bookings_query = "SELECT b.*, m.nama_mobil FROM booking b LEFT JOIN mobil m ON b.id_mobil = m.id_mobil WHERE b.id_corporate = $id_corporate ORDER BY b.tgl_mulai DESC";
$bookings_result = mysqli_query($koneksidb, $bookings_query);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>My Bookings - Fleet Rental B2B</title>
    <link href="admin/css/bootstrap.min.css" rel="stylesheet" />
    <link href="admin/css/font-awesome.min.css" rel="stylesheet" />
    
    <link href="assets/css/corporate-bookings.css" rel="stylesheet" />
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="index-b2b.php"><i class="fa fa-truck"></i> Fleet Rental B2B</a>
        <a href="corporate-dashboard.php" class="ml-auto btn btn-light btn-sm"><i class="fa fa-arrow-left"></i> Back</a>
    </div>
</nav>

<div class="container">
    <div class="content-container">
        <h3><i class="fa fa-calendar"></i> Booking Saya</h3>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="bg-light">
                    <tr>
                        <th>ID Booking</th>
                        <th>Kendaraan</th>
                        <th>Tgl Mulai</th>
                        <th>Tgl Selesai</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if (mysqli_num_rows($bookings_result) > 0) {
                        while ($booking = mysqli_fetch_assoc($bookings_result)): 
                    ?>
                    <tr>
                        <td><strong><?php echo $booking['kode_booking']; ?></strong></td>
                        <td><?php echo $booking['nama_mobil'] ?? 'N/A'; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($booking['tgl_mulai'])); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($booking['tgl_selesai'])); ?></td>
                        <td><span class="badge badge-warning"><?php echo $booking['status']; ?></span></td>
                        <td><a href="#" class="btn btn-sm btn-info"><i class="fa fa-eye"></i> View</a></td>
                    </tr>
                    <?php endwhile; } else { ?>
                    <tr><td colspan="6" class="text-center text-muted">Tidak ada booking</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="admin/js/jquery.min.js"></script>
<script src="admin/js/bootstrap.min.js"></script>
</body>
</html>
