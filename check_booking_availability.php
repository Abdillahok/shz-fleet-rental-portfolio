<?php
session_start();
header('Content-Type: application/json');
include('includes/config.php');

if (!isset($_SESSION['ulogin']) || empty($_SESSION['ulogin'])) {
    echo json_encode(['available' => false, 'message' => 'Silakan login terlebih dahulu untuk menyewa kendaraan.']);
    exit;
}

// ─── CHECK CART MODE ───
if (isset($_POST['action']) && $_POST['action'] == 'check_cart') {
    if (!isset($_POST['cart_data']) || !isset($_POST['fromdate']) || !isset($_POST['duration'])) {
        echo json_encode(['available' => false, 'message' => 'Parameter keranjang tidak lengkap.']);
        exit;
    }
    
    $cart_data = json_decode($_POST['cart_data'], true);
    $fromdate = $_POST['fromdate'];
    $duration = intval($_POST['duration']);
    
    if (!$cart_data || !is_array($cart_data) || count($cart_data) === 0) {
        echo json_encode(['available' => false, 'message' => 'Keranjang kosong.']);
        exit;
    }
    
    if (empty($fromdate) || $duration < 1 || $duration > 3) {
        echo json_encode(['available' => false, 'message' => 'Tanggal mulai atau durasi sewa tidak valid.']);
        exit;
    }
    
    $durasi_days = $duration * 30;
    $tgl_mulai = $fromdate;
    $tgl_selesai = date('Y-m-d', strtotime($fromdate . ' +' . ($durasi_days - 1) . ' days'));
    
    $errors = [];
    
    foreach ($cart_data as $item) {
        $nama_merek = $item['nama_merek'];
        $nama_mobil = $item['nama_mobil'];
        $quantity = intval($item['quantity']);
        
        if ($quantity < 1) continue;
        
        $tahun = isset($item['tahun']) ? $item['tahun'] : '';
        
        if (!empty($tahun)) {
            // Find all matching vehicles with status_kendaraan = 'available' and matching tahun
            $stmt_find = $koneksidb->prepare("
                SELECT m.id_mobil 
                FROM mobil m 
                JOIN merek mk ON mk.id_merek = m.id_merek 
                WHERE mk.nama_merek = ? 
                AND m.nama_mobil = ? 
                AND m.tahun = ?
                AND m.status_kendaraan = 'available'
            ");
            $stmt_find->bind_param("sss", $nama_merek, $nama_mobil, $tahun);
        } else {
            // Fallback for items without tahun
            $stmt_find = $koneksidb->prepare("
                SELECT m.id_mobil 
                FROM mobil m 
                JOIN merek mk ON mk.id_merek = m.id_merek 
                WHERE mk.nama_merek = ? 
                AND m.nama_mobil = ? 
                AND m.status_kendaraan = 'available'
            ");
            $stmt_find->bind_param("ss", $nama_merek, $nama_mobil);
        }
        $stmt_find->execute();
        $res_find = $stmt_find->get_result();
        
        $free_count = 0;
        while ($unit = $res_find->fetch_assoc()) {
            $uid = $unit['id_mobil'];
            // Check if blocked in booking table directly using date overlap (excluding pending approval, cancelled, completed and rejected)
            $stmt_cek = $koneksidb->prepare("SELECT kode_booking FROM booking WHERE id_mobil = ? AND tgl_mulai <= ? AND tgl_selesai >= ? AND status NOT IN ('Cancel', 'Batal', 'Ditolak', 'Selesai', 'Menunggu Persetujuan') LIMIT 1");
            $stmt_cek->bind_param("iss", $uid, $tgl_selesai, $tgl_mulai);
            $stmt_cek->execute();
            $res_cek = $stmt_cek->get_result();
            
            if ($res_cek->num_rows == 0) {
                $free_count++;
            }
            $stmt_cek->close();
        }
        $stmt_find->close();
        
        if ($free_count < $quantity) {
            $errors[] = htmlspecialchars($nama_merek . " " . $nama_mobil) . ": " . ($free_count == 0 ? "Tidak tersedia" : "Hanya tersedia $free_count unit");
        }
    }
    
    if (count($errors) > 0) {
        echo json_encode([
            'available' => false,
            'message' => implode("\n", $errors)
        ]);
    } else {
        echo json_encode([
            'available' => true,
            'message' => 'Semua unit dalam keranjang tersedia untuk tanggal yang dipilih!'
        ]);
    }
    exit;
}

// ─── DEFAULT SINGLE VEHICLE CHECK ───
if (!isset($_POST['fromdate']) || !isset($_POST['todate']) || !isset($_POST['vid'])) {
    echo json_encode(['available' => false, 'message' => 'Parameter tidak lengkap.']);
    exit;
}

$fromdate = $_POST['fromdate'];
$todate = $_POST['todate'];
$vid = $_POST['vid'];

// Validate dates format or values
if (empty($fromdate) || empty($todate) || empty($vid)) {
    echo json_encode(['available' => false, 'message' => 'Tanggal sewa dan kendaraan tidak boleh kosong.']);
    exit;
}

$start = strtotime($fromdate);
$end = strtotime($todate);

if ($end < $start) {
    echo json_encode(['available' => false, 'message' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai.']);
    exit;
}

$durasi = ($end - $start) / 86400 + 1;
if ($durasi < 30) {
    echo json_encode(['available' => false, 'message' => 'Ooops! Pemesanan sewa minimal adalah 30 hari (1 bulan).']);
    exit;
}

$email = $_SESSION['ulogin'];
$stmt_user = $koneksidb->prepare("SELECT id_corporate FROM users WHERE email = ?");
$stmt_user->bind_param("s", $email);
$stmt_user->execute();
$res_user = $stmt_user->get_result()->fetch_assoc();
$id_corporate = ($res_user && isset($res_user['id_corporate'])) ? $res_user['id_corporate'] : null;
$stmt_user->close();

if (!$id_corporate && $durasi > 30) {
    echo json_encode(['available' => false, 'message' => 'Perhatian! Batas maksimal sewa perorangan adalah 30 hari. Silakan mendaftar sebagai Akun Korporat B2B jika ingin menyewa lebih lama.']);
    exit;
}

// Prepared Statement to check availability in booking table directly using date overlap (excluding pending approval, cancelled, completed and rejected)
$stmt_check = $koneksidb->prepare("SELECT kode_booking FROM booking WHERE id_mobil = ? AND tgl_mulai <= ? AND tgl_selesai >= ? AND status NOT IN ('Cancel', 'Batal', 'Ditolak', 'Selesai', 'Menunggu Persetujuan')");
$stmt_check->bind_param("iss", $vid, $todate, $fromdate);
$stmt_check->execute();
$query_check = $stmt_check->get_result();

if ($query_check->num_rows > 0) {
    echo json_encode(['available' => false, 'message' => 'Mobil tidak tersedia di tanggal yang anda pilih, silahkan pilih tanggal lain!']);
} else {
    echo json_encode(['available' => true, 'message' => 'Mobil tersedia! Silakan klik sewa sekarang untuk memproses data pemesanan.']);
}

$stmt_check->close();
?>
