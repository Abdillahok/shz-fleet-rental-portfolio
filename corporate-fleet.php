<?php
session_start();
include('includes/config.php');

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

$fleet_query = "SELECT fa.*, m.nama_mobil, m.nopol FROM fleet_assignments fa LEFT JOIN mobil m ON fa.id_mobil = m.id_mobil WHERE fa.id_corporate = $id_corporate ORDER BY fa.tgl_mulai_assignment DESC";
$fleet_result = mysqli_query($koneksidb, $fleet_query);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>Fleet Assignment - Fleet Rental B2B</title>
    <link href="admin/css/bootstrap.min.css" rel="stylesheet" />
    <link href="admin/css/font-awesome.min.css" rel="stylesheet" />
    
    <link href="assets/css/corporate-fleet.css" rel="stylesheet" />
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
        <h3><i class="fa fa-truck"></i> Fleet Assignment</h3>
        <table class="table table-hover">
            <thead class="bg-light">
                <tr><th>Kendaraan</th><th>NOPOL</th><th>Tgl Mulai</th><th>Tgl Selesai</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php 
                if (mysqli_num_rows($fleet_result) > 0) {
                    while ($fleet = mysqli_fetch_assoc($fleet_result)): 
                ?>
                <tr>
                    <td><?php echo $fleet['nama_mobil']; ?></td>
                    <td><?php echo $fleet['nopol']; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($fleet['tgl_mulai_assignment'])); ?></td>
                    <td><?php echo $fleet['tgl_selesai_assignment'] ? date('d/m/Y', strtotime($fleet['tgl_selesai_assignment'])) : '-'; ?></td>
                    <td><span class="badge badge-success"><?php echo $fleet['status_assignment']; ?></span></td>
                </tr>
                <?php endwhile; } else { ?>
                <tr><td colspan="5" class="text-center text-muted">Tidak ada fleet assignment</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<script src="admin/js/jquery.min.js"></script>
<script src="admin/js/bootstrap.min.js"></script>
</body>
</html>
