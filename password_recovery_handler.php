<?php
session_start();
header('Content-Type: application/json');
include('includes/config.php');
require_once('includes/smtp_email.php');

// 1. SELF-HEALING DATABASE INITIALIZATION
$init_sql = "
CREATE TABLE IF NOT EXISTS `otp_verifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(150) NOT NULL,
  `otp_code` VARCHAR(6) NOT NULL,
  `expiry` DATETIME NOT NULL,
  `status` VARCHAR(20) DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
";
mysqli_query($koneksidb, $init_sql);

// Check request parameters
if (!isset($_POST['action'])) {
    echo json_encode(['status' => 'error', 'message' => 'Aksi tidak valid.']);
    exit;
}

$action = $_POST['action'];

// ═════════════════════════════════════════════════════════════════════════════
// ACTION: SEND OTP
// ═════════════════════════════════════════════════════════════════════════════
if ($action === 'send_otp') {
    if (!isset($_POST['email']) || empty(trim($_POST['email']))) {
        echo json_encode(['status' => 'error', 'message' => 'Alamat email tidak boleh kosong.']);
        exit;
    }
    
    $email = trim($_POST['email']);
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        echo json_encode(['status' => 'error', 'message' => 'Format email tidak valid.']);
        exit;
    }
    
    // Check if email exists in users table
    $stmt_user = $koneksidb->prepare("SELECT email, nama_user FROM users WHERE email = ?");
    $stmt_user->bind_param("s", $email);
    $stmt_user->execute();
    $res_user = $stmt_user->get_result()->fetch_assoc();
    $stmt_user->close();
    
    if (!$res_user) {
        echo json_encode(['status' => 'error', 'message' => 'Email tidak terdaftar dalam sistem kami!']);
        exit;
    }
    
    $nama_user = $res_user['nama_user'];
    
    // Generate a secure 6-digit OTP code
    $otp_code = (string)rand(100000, 999999);
    
    // Expiry time set to +10 minutes
    $expiry_time = date('Y-m-d H:i:s', time() + 600);
    
    // Delete any existing OTP records for this email
    $stmt_del = $koneksidb->prepare("DELETE FROM otp_verifications WHERE email = ?");
    $stmt_del->bind_param("s", $email);
    $stmt_del->execute();
    $stmt_del->close();
    
    // Insert new OTP record
    $stmt_ins = $koneksidb->prepare("INSERT INTO otp_verifications (email, otp_code, expiry, status) VALUES (?, ?, ?, 'pending')");
    $stmt_ins->bind_param("sss", $email, $otp_code, $expiry_time);
    $stmt_ins->execute();
    $stmt_ins->close();
    
    // Construct premium HTML Email body
    $subject = "Kode OTP Pemulihan Kata Sandi - CV. Setia Hati Zikir";
    $message = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="utf-8">
        <title>Pemulihan Kata Sandi</title>
        <style>
            body { font-family: "Inter", -apple-system, sans-serif; background-color: #0c101a; color: #cbd5e1; margin: 0; padding: 40px; }
            .container { max-width: 600px; margin: 0 auto; background-color: #121824; border: 1px solid #eab308; border-radius: 12px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
            .header { text-align: center; border-bottom: 2px solid #eab308; padding-bottom: 20px; margin-bottom: 30px; }
            .header h1 { color: #ffffff; font-size: 24px; font-weight: 800; text-transform: uppercase; margin: 0; letter-spacing: 1px; }
            .header p { color: #eab308; font-size: 11px; font-weight: 700; margin: 5px 0 0 0; letter-spacing: 2px; }
            .content p { font-size: 14px; line-height: 1.6; color: #cbd5e1; }
            .otp-box { text-align: center; background-color: #0c101a; border: 1px dashed rgba(234, 179, 8, 0.3); border-radius: 8px; padding: 20px; margin: 30px 0; }
            .otp-code { font-family: monospace; font-size: 36px; font-weight: 900; color: #eab308; letter-spacing: 8px; margin: 0; }
            .footer { text-align: center; border-top: 1px solid rgba(255,255,255,0.06); padding-top: 20px; margin-top: 40px; font-size: 11px; color: #64748b; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>CV. SETIA HATI ZIKIR</h1>
                <p>FLEET RENTAL SOLUTIONS</p>
            </div>
            <div class="content">
                <p>Halo <strong>' . htmlspecialchars($nama_user) . '</strong>,</p>
                <p>Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda. Silakan gunakan kode OTP berikut untuk melanjutkan proses pemulihan akun Anda:</p>
                <div class="otp-box">
                    <h2 class="otp-code">' . $otp_code . '</h2>
                </div>
                <p>Kode OTP ini bersifat rahasia dan **hanya berlaku selama 10 menit**. Jangan membagikan kode ini kepada pihak mana pun demi menjaga keamanan data Anda.</p>
                <p>Jika Anda tidak merasa mengajukan permintaan ini, Anda dapat mengabaikan email ini secara aman.</p>
            </div>
            <div class="footer">
                &copy; ' . date('Y') . ' CV. Setia Hati Zikir. All Rights Reserved. &bull; Remote Site & Mining Fleet Solutions
            </div>
        </div>
    </body>
    </html>
    ';
    
    // Initialize SMTP client and send
    $mailer = new SimpleSMTP(SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, SMTP_ENCRYPTION);
    $send_res = $mailer->send($email, $subject, $message, SMTP_FROM_NAME, SMTP_FROM_EMAIL);
    
    if ($send_res === 'SIMULATED') {
        echo json_encode([
            'status' => 'success',
            'mode' => 'simulated',
            'message' => 'OTP berhasil dikirim ke ' . $email . '! (Mode Simulasi aktif: Silakan periksa berkas \'scratch/otp_debug.log\' untuk menyalin kode OTP Anda)'
        ]);
    } else if ($send_res === true) {
        echo json_encode([
            'status' => 'success',
            'mode' => 'live',
            'message' => 'Kode OTP berhasil dikirim! Silakan periksa kotak masuk atau folder spam pada email ' . $email . '.'
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Gagal mengirim email verifikasi: ' . $send_res
        ]);
    }
    exit;
}

// ═════════════════════════════════════════════════════════════════════════════
// ACTION: VERIFY OTP
// ═════════════════════════════════════════════════════════════════════════════
if ($action === 'verify_otp') {
    if (!isset($_POST['email']) || !isset($_POST['otp'])) {
        echo json_encode(['status' => 'error', 'message' => 'Email dan kode OTP wajib diisi.']);
        exit;
    }
    
    $email = trim($_POST['email']);
    $otp = trim($_POST['otp']);
    
    $now = date('Y-m-d H:i:s');
    
    // Verify OTP code correctness and time expiration
    $stmt_ver = $koneksidb->prepare("SELECT id FROM otp_verifications WHERE email = ? AND otp_code = ? AND status = 'pending' AND expiry > ?");
    $stmt_ver->bind_param("sss", $email, $otp, $now);
    $stmt_ver->execute();
    $res_ver = $stmt_ver->get_result()->fetch_assoc();
    $stmt_ver->close();
    
    if ($res_ver) {
        // Mark OTP as verified
        $stmt_up = $koneksidb->prepare("UPDATE otp_verifications SET status = 'verified' WHERE id = ?");
        $stmt_up->bind_param("i", $res_ver['id']);
        $stmt_up->execute();
        $stmt_up->close();
        
        echo json_encode(['status' => 'success', 'message' => 'Kode OTP valid! Silakan masukkan kata sandi baru Anda.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Kode OTP salah, sudah tidak berlaku, atau telah kedaluwarsa!']);
    }
    exit;
}

// ═════════════════════════════════════════════════════════════════════════════
// ACTION: RESET PASSWORD
// ═════════════════════════════════════════════════════════════════════════════
if ($action === 'reset_password') {
    if (!isset($_POST['email']) || !isset($_POST['password'])) {
        echo json_encode(['status' => 'error', 'message' => 'Email dan kata sandi baru wajib diisi.']);
        exit;
    }
    
    $email = trim($_POST['email']);
    $password = md5($_POST['password']); // matching existing RENTAL login md5 hashing
    
    // Check if the OTP was successfully verified for this email
    $stmt_check = $koneksidb->prepare("SELECT id FROM otp_verifications WHERE email = ? AND status = 'verified'");
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result()->fetch_assoc();
    $stmt_check->close();
    
    if ($res_check) {
        // Update user password in users table
        $stmt_reset = $koneksidb->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt_reset->bind_param("ss", $password, $email);
        
        if ($stmt_reset->execute()) {
            // Delete verified OTP data for security
            $stmt_del = $koneksidb->prepare("DELETE FROM otp_verifications WHERE email = ?");
            $stmt_del->bind_param("s", $email);
            $stmt_del->execute();
            $stmt_del->close();
            
            echo json_encode(['status' => 'success', 'message' => 'Kata sandi Anda berhasil diperbarui! Silakan masuk kembali menggunakan kata sandi baru Anda.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Terjadi kesalahan sistem saat memperbarui kata sandi.']);
        }
        $stmt_reset->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Sesi verifikasi tidak valid atau telah kedaluwarsa. Silakan ulangi pengiriman OTP.']);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Permintaan tidak dikenal.']);
exit;
?>
