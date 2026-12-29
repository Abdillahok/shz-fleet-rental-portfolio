<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include('includes/config.php');
include('includes/library.php');
include('includes/format_rupiah.php');
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Must be logged in
if (!isset($_SESSION['ulogin']) || empty($_SESSION['ulogin'])) {
    $_SESSION['flash_alert'] = "Silakan login terlebih dahulu!";
header("Location: car-listing.php");
exit;
    exit;
}

$email = $_SESSION['ulogin'];

// Validate POST data
if (!isset($_POST['cart_data']) || !isset($_POST['fromdate']) || !isset($_POST['duration'])) {
    $_SESSION['flash_alert'] = "Data pesanan tidak lengkap!";
header("Location: car-listing.php");
exit;
    exit;
}

$cart_data = json_decode($_POST['cart_data'], true);
$fromdate = $_POST['fromdate'];
$duration = intval($_POST['duration']);

if (!$cart_data || !is_array($cart_data) || count($cart_data) === 0) {
    $_SESSION['flash_alert'] = "Keranjang kosong!";
header("Location: car-listing.php");
exit;
    exit;
}

if (empty($fromdate) || $duration < 1 || $duration > 3) {
    $_SESSION['flash_alert'] = "Tanggal mulai atau durasi tidak valid!";
header("Location: car-listing.php");
exit;
    exit;
}

// Validate fromdate is at least H+1
$min_date = date('Y-m-d', strtotime('+1 day'));
if ($fromdate < $min_date) {
    $_SESSION['flash_alert'] = "Tanggal mulai sewa minimal H+1 (besok)!";
header("Location: car-listing.php");
exit;
    exit;
}

// Calculate dates
$durasi = $duration * 30; // days
$tgl_mulai = $fromdate;
$tgl_selesai = date('Y-m-d', strtotime($fromdate . ' +' . ($durasi - 1) . ' days'));
$tgl_booking = date('Y-m-d');

// Get user corporate ID (if B2B)
$stmt_user = $koneksidb->prepare("SELECT id_corporate FROM users WHERE email = ?");
$stmt_user->bind_param("s", $email);
$stmt_user->execute();
$res_user = $stmt_user->get_result()->fetch_assoc();
$id_corporate = ($res_user && !empty($res_user['id_corporate'])) ? $res_user['id_corporate'] : null;
$stmt_user->close();

// Enforce max 30 days (1 month) for B2C users in backend
if (!$id_corporate && $duration > 1) {
    $_SESSION['flash_alert'] = "Perhatian! Batas maksimal sewa perorangan adalah 1 Bulan (30 Hari). Jika Anda ingin menyewa lebih lama, silakan mendaftar sebagai Akun Korporat B2B.";
header("Location: car-listing.php");
exit;
    exit;
}

// Fetch driver fee
$sqldriver = "SELECT detail FROM tblpages WHERE id='0'";
$querydriver = mysqli_query($koneksidb, $sqldriver);
$resultdriver = mysqli_fetch_array($querydriver);
$driver_fee_per_day = intval($resultdriver['detail']);

$status = "Menunggu Persetujuan";
$error_messages = [];
$success_count = 0;

// Generate a unique batch_id for this cart checkout
$batch_id = "TRX-" . strtoupper(substr(md5(time() . rand(100, 999)), 0, 8));


// Process each cart item
foreach ($cart_data as $item) {
    $nama_merek = mysqli_real_escape_string($koneksidb, $item['nama_merek']);
    $nama_mobil = mysqli_real_escape_string($koneksidb, $item['nama_mobil']);
    $quantity = intval($item['quantity']);
    $driver_option = intval($item['driver']);
    $pickup = mysqli_real_escape_string($koneksidb, $item['pickup']);

    if ($quantity < 1) continue;

    $tahun = isset($item['tahun']) ? mysqli_real_escape_string($koneksidb, $item['tahun']) : '';

    // Find available units for this vehicle type
    if (!empty($tahun)) {
        $stmt_find = $koneksidb->prepare("
            SELECT m.id_mobil, m.harga 
            FROM mobil m 
            JOIN merek mk ON mk.id_merek = m.id_merek 
            WHERE mk.nama_merek = ? 
            AND m.nama_mobil = ? 
            AND m.tahun = ?
            AND m.status_kendaraan = 'available'
            ORDER BY m.id_mobil ASC
        ");
        $stmt_find->bind_param("sss", $nama_merek, $nama_mobil, $tahun);
    } else {
        $stmt_find = $koneksidb->prepare("
            SELECT m.id_mobil, m.harga 
            FROM mobil m 
            JOIN merek mk ON mk.id_merek = m.id_merek 
            WHERE mk.nama_merek = ? 
            AND m.nama_mobil = ? 
            AND m.status_kendaraan = 'available'
            ORDER BY m.tahun DESC, m.id_mobil ASC
        ");
        $stmt_find->bind_param("ss", $nama_merek, $nama_mobil);
    }
    $stmt_find->execute();
    $res_find = $stmt_find->get_result();

    $available_units = [];
    while ($unit = $res_find->fetch_assoc()) {
        // Double-check availability directly on booking table using date overlap
        $uid = $unit['id_mobil'];
        $stmt_cek = $koneksidb->prepare("SELECT kode_booking FROM booking WHERE id_mobil = ? AND tgl_mulai <= ? AND tgl_selesai >= ? AND status NOT IN ('Cancel', 'Batal', 'Ditolak', 'Selesai', 'Menunggu Persetujuan') LIMIT 1");
        $stmt_cek->bind_param("iss", $uid, $tgl_selesai, $tgl_mulai);
        $stmt_cek->execute();
        $res_cek = $stmt_cek->get_result();

        if ($res_cek->num_rows == 0) {
            $available_units[] = $unit;
        }
        $stmt_cek->close();

        if (count($available_units) >= $quantity) break;
    }
    $stmt_find->close();

    // Check if enough units available
    if (count($available_units) < $quantity) {
        $avail = count($available_units);
        $error_messages[] = $nama_merek . " " . $nama_mobil . ": " . ($avail == 0 ? "Tidak tersedia" : "Hanya tersedia $avail unit");
        continue;
    }

    // Allocate units and create booking records
    for ($u = 0; $u < $quantity; $u++) {
        $unit = $available_units[$u];
        $id_mobil = $unit['id_mobil'];

        $biayadriver = ($driver_option == 1) ? ($driver_fee_per_day * $durasi) : 0;
        $mob_demob = ($pickup == 'Diantar Sesuai Alamat') ? 1000000 : 0;
        $kode = buatKode("booking", "TRX");

        // Insert booking record with batch_id
        $stmt_insert = $koneksidb->prepare("INSERT INTO booking (kode_booking, batch_id, id_mobil, tgl_mulai, tgl_selesai, durasi, driver, status, email, id_corporate, pickup, tgl_booking, mob_demob) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt_insert->bind_param("sssssisssissi", $kode, $batch_id, $id_mobil, $tgl_mulai, $tgl_selesai, $durasi, $biayadriver, $status, $email, $id_corporate, $pickup, $tgl_booking, $mob_demob);

        if ($stmt_insert->execute()) {
            $success_count++;
        } else {
            $error_messages[] = "Gagal menyimpan booking untuk " . $nama_merek . " " . $nama_mobil;
        }
        $stmt_insert->close();
    }
}

// Clear cart from session after processing
// (Frontend sessionStorage will be cleared via redirect)

// Response
if ($success_count > 0 && count($error_messages) === 0) {
    $_SESSION['flash_alert'] = "pengajuan sewa armada berhasil. lanjutkan proses sewa di portal anda.";
    echo "<script>
        sessionStorage.removeItem('shz_cart');
        sessionStorage.removeItem('shz_cart_fromdate');
        sessionStorage.removeItem('shz_cart_duration');
        window.location='corporate-dashboard.php?tab=sewa';
    </script>";
} elseif ($success_count > 0 && count($error_messages) > 0) {
    $errStr = addslashes(implode("\\n", $error_messages));
    $_SESSION['flash_alert'] = "pengajuan sewa armada berhasil untuk " . $success_count . " unit, namun ada kendala:\\n" . $errStr . "\\nLanjutkan proses sewa di portal Anda.";
    echo "<script>
        sessionStorage.removeItem('shz_cart');
        sessionStorage.removeItem('shz_cart_fromdate');
        sessionStorage.removeItem('shz_cart_duration');
        window.location='corporate-dashboard.php?tab=sewa';
    </script>";
} else {
    $errStr = addslashes(implode("\\n", $error_messages));
    $_SESSION['flash_alert'] = "Pesanan gagal diproses:\\n" . $errStr . "";
header("Location: car-listing.php");
exit;
}
?>
