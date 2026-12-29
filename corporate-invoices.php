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

$invoices_query = "SELECT * FROM invoices WHERE id_corporate = $id_corporate ORDER BY tgl_invoice DESC";
$invoices_result = mysqli_query($koneksidb, $invoices_query);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>My Invoices - Fleet Rental B2B</title>
    <link href="admin/css/bootstrap.min.css" rel="stylesheet" />
    <link href="admin/css/font-awesome.min.css" rel="stylesheet" />
    
    <link href="assets/css/corporate-invoices.css" rel="stylesheet" />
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
        <h3><i class="fa fa-credit-card"></i> Invoice Saya</h3>
        <table class="table table-hover">
            <thead class="bg-light">
                <tr><th>No Invoice</th><th>Periode</th><th>Total</th><th>Dibayar</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                <?php 
                if (mysqli_num_rows($invoices_result) > 0) {
                    while ($invoice = mysqli_fetch_assoc($invoices_result)): 
                ?>
                <tr>
                    <td><?php echo $invoice['no_invoice']; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($invoice['periode_mulai'])) . ' - ' . date('d/m/Y', strtotime($invoice['periode_selesai'])); ?></td>
                    <td>Rp <?php echo number_format($invoice['total_bayar'], 0, ',', '.'); ?></td>
                    <td>Rp <?php echo number_format($invoice['total_dibayar'], 0, ',', '.'); ?></td>
                    <td><span class="badge badge-info"><?php echo $invoice['status_invoice']; ?></span></td>
                    <td><a href="#" class="btn btn-sm btn-primary"><i class="fa fa-download"></i> Download</a></td>
                </tr>
                <?php endwhile; } else { ?>
                <tr><td colspan="6" class="text-center text-muted">Tidak ada invoice</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<script src="admin/js/jquery.min.js"></script>
<script src="admin/js/bootstrap.min.js"></script>
</body>
</html>
