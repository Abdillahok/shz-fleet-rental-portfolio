<?php
session_start();
include('includes/config.php');
include('includes/format_rupiah.php');

if (!isset($_SESSION['ulogin'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

if (!isset($_GET['batch_id'])) {
    echo json_encode(['error' => 'Missing batch_id']);
    exit;
}

$batch_id = $_GET['batch_id'];

$stmt = $koneksidb->prepare("
    SELECT b.kode_booking, b.durasi, b.driver, b.mob_demob, b.status, m.nama_mobil, m.harga, m.nopol, mk.nama_merek 
    FROM booking b 
    JOIN mobil m ON b.id_mobil = m.id_mobil 
    JOIN merek mk ON m.id_merek = mk.id_merek 
    WHERE b.batch_id = ?
");
$stmt->bind_param("s", $batch_id);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
$total_all = 0;
while ($row = $result->fetch_assoc()) {
    $row_total = (($row['durasi'] / 30) * $row['harga']) + $row['driver'] + $row['mob_demob'];
    $total_all += $row_total;
    $row['harga_bulanan_format'] = format_rupiah($row['harga']);
    $row['total_format'] = format_rupiah($row_total);
    $data[] = $row;
}

echo json_encode([
    'items' => $data,
    'grand_total_format' => format_rupiah($total_all)
]);
?>
