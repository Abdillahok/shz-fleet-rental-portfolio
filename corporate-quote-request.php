<?php
session_start();
include('includes/config.php');
include('includes/library.php');

// Check login
if (!isset($_SESSION['login']) || !isset($_SESSION['email'])) {
    header("location:includes/login.php");
    die();
}

$email = $_SESSION['email'];
$user_query = "SELECT u.*, c.id_corporate FROM users u LEFT JOIN corporate_profiles c ON u.id_corporate = c.id_corporate WHERE u.email = '$email'";
$user_result = mysqli_query($koneksidb, $user_query);
$user = mysqli_fetch_assoc($user_result);
$id_corporate = $user['id_corporate'];

// If not corporate user, redirect
if (!$id_corporate || $user['user_type'] != 'corporate') {
    header("location:index-b2b.php");
    die();
}

// Get vehicle types
$vehicle_types_query = "SELECT * FROM vehicle_types";
$vehicle_types_result = mysqli_query($koneksidb, $vehicle_types_query);

$msg = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tgl_mulai = mysqli_real_escape_string($koneksidb, $_POST['tgl_mulai']);
    $tgl_selesai = mysqli_real_escape_string($koneksidb, $_POST['tgl_selesai']);
    $jenis_kendaraan = mysqli_real_escape_string($koneksidb, $_POST['jenis_kendaraan']);
    $jumlah_unit = (int)$_POST['jumlah_unit'];
    $durasi_sewa = mysqli_real_escape_string($koneksidb, $_POST['durasi_sewa']);
    $deskripsi = mysqli_real_escape_string($koneksidb, $_POST['deskripsi_kebutuhan']);

    // Validasi
    if (empty($tgl_mulai) || empty($tgl_selesai) || empty($jenis_kendaraan)) {
        $msg = '<div class="alert alert-danger">Semua field wajib diisi!</div>';
    } elseif (strtotime($tgl_mulai) >= strtotime($tgl_selesai)) {
        $msg = '<div class="alert alert-danger">Tanggal mulai harus lebih awal dari tanggal selesai!</div>';
    } else {
        // Insert quote request
        $insert_query = "INSERT INTO quote_requests 
        (id_corporate, tgl_mulai_diinginkan, tgl_selesai_diinginkan, jenis_kendaraan, jumlah_unit, durasi_sewa, deskripsi_kebutuhan, status_quote) 
        VALUES 
        ($id_corporate, '$tgl_mulai', '$tgl_selesai', '$jenis_kendaraan', $jumlah_unit, '$durasi_sewa', '$deskripsi', 'sent')";

        if (mysqli_query($koneksidb, $insert_query)) {
            $quote_id = mysqli_insert_id($koneksidb);
            $msg = '<div class="alert alert-success">
                <i class="fa fa-check-circle"></i> Quote request berhasil dikirim! 
                ID: <strong>' . $quote_id . '</strong>
                <br>Admin akan menghubungi Anda dengan penawaran harga.
            </div>';
        } else {
            $msg = '<div class="alert alert-danger">Error: ' . mysqli_error($koneksidb) . '</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Quote - Fleet Rental B2B</title>
    <link href="admin/css/bootstrap.min.css" rel="stylesheet" />
    <link href="admin/css/font-awesome.min.css" rel="stylesheet" />
    
    <link href="assets/css/corporate-quote-request.css" rel="stylesheet" />
</head>
<body>
<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="index-b2b.php">
            <i class="fa fa-truck"></i> Fleet Rental B2B
        </a>
        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <a class="nav-link" href="corporate-dashboard.php">
                    <i class="fa fa-dashboard"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="logout.php">
                    <i class="fa fa-sign-out"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</nav>

<!-- Main Content -->
<div class="container">
    <div class="form-container">
        <div>
            <a href="corporate-dashboard.php" class="back-link">
                <i class="fa fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>

        <h2 class="form-title" style="margin-top: 20px;">Request Quote Kendaraan</h2>
        <p class="form-subtitle">Isi formulir di bawah untuk mendapatkan penawaran harga armada Anda</p>

        <?php echo $msg; ?>

        <form method="POST" action="">
            <!-- Schedule Section -->
            <div class="form-section">
                <h5><i class="fa fa-calendar"></i> Jadwal Kebutuhan</h5>
                <div class="form-row">
                    <div class="form-group">
                        <label for="tgl_mulai">Tanggal Mulai Diinginkan *</label>
                        <input type="date" class="form-control" id="tgl_mulai" name="tgl_mulai" required>
                    </div>
                    <div class="form-group">
                        <label for="tgl_selesai">Tanggal Selesai Diinginkan *</label>
                        <input type="date" class="form-control" id="tgl_selesai" name="tgl_selesai" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="durasi_sewa">Tipe Durasi Sewa *</label>
                    <select class="form-control" id="durasi_sewa" name="durasi_sewa" required>
                        <option value="">- Pilih Durasi -</option>
                        <option value="daily">Harian</option>
                        <option value="weekly">Mingguan</option>
                        <option value="monthly">Bulanan</option>
                        <option value="project">Project-based</option>
                    </select>
                </div>
            </div>

            <!-- Vehicle Section -->
            <div class="form-section">
                <h5><i class="fa fa-truck"></i> Kebutuhan Kendaraan</h5>
                <div class="form-row">
                    <div class="form-group">
                        <label for="jenis_kendaraan">Jenis Kendaraan Dibutuhkan *</label>
                        <select class="form-control" id="jenis_kendaraan" name="jenis_kendaraan" required>
                            <option value="">- Pilih Jenis Kendaraan -</option>
                            <?php while ($vtype = mysqli_fetch_assoc($vehicle_types_result)): ?>
                            <option value="<?php echo htmlspecialchars($vtype['nama_tipe']); ?>">
                                <?php echo htmlspecialchars($vtype['nama_tipe']); ?> 
                                (<?php echo htmlspecialchars($vtype['kategori']); ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="jumlah_unit">Jumlah Unit *</label>
                        <input type="number" class="form-control" id="jumlah_unit" name="jumlah_unit" min="1" value="1" required>
                    </div>
                </div>
            </div>

            <!-- Details Section -->
            <div class="form-section">
                <h5><i class="fa fa-list"></i> Deskripsi Kebutuhan</h5>
                <div class="form-group">
                    <label for="deskripsi_kebutuhan">Deskripsi Detail Kebutuhan</label>
                    <textarea class="form-control" id="deskripsi_kebutuhan" name="deskripsi_kebutuhan" rows="6" placeholder="Jelaskan kebutuhan spesifik Anda (lokasi operasional, kondisi jalan, kebutuhan khusus, dll)"></textarea>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fa fa-check"></i> Kirim Request Quote
            </button>
        </form>
    </div>
</div>

<script src="admin/js/jquery.min.js"></script>
<script src="admin/js/bootstrap.min.js"></script>
</body>
</html>
