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

$contracts_query = "SELECT * FROM contracts WHERE id_corporate = $id_corporate ORDER BY tgl_mulai DESC";
$contracts_result = mysqli_query($koneksidb, $contracts_query);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>My Contracts - Fleet Rental B2B</title>
    <link href="admin/css/bootstrap.min.css" rel="stylesheet" />
    <link href="admin/css/font-awesome.min.css" rel="stylesheet" />
    
    <link href="assets/css/corporate-contracts.css" rel="stylesheet" />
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
        <h3><i class="fa fa-file-contract"></i> Kontrak Saya</h3>
        <table class="table table-hover">
            <thead class="bg-light">
                <tr><th>No Kontrak</th><th>Tgl Mulai</th><th>Tgl Selesai</th><th>Status</th><th>Total</th></tr>
            </thead>
            <tbody>
                <?php 
                if (mysqli_num_rows($contracts_result) > 0) {
                    while ($contract = mysqli_fetch_assoc($contracts_result)): 
                ?>
                <tr>
                    <td><?php echo $contract['no_kontrak']; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($contract['tgl_mulai'])); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($contract['tgl_selesai'])); ?></td>
                    <td><span class="badge badge-info"><?php echo $contract['status_kontrak']; ?></span></td>
                    <td>Rp <?php echo number_format($contract['harga_total'], 0, ',', '.'); ?></td>
                </tr>
                <?php endwhile; } else { ?>
                <tr><td colspan="5" class="text-center text-muted">Tidak ada kontrak</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<script src="admin/js/jquery.min.js"></script>
<script src="admin/js/bootstrap.min.js"></script>
</body>
</html>
