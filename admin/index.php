<?php
session_start();
include('includes/config.php');
if(isset($_POST['login']))
{
$email=trim($_POST['username']);
$password_raw=$_POST['password'];

// Prepared statement untuk mencegah SQL Injection pada halaman admin
$stmt = $koneksidb->prepare("SELECT * FROM admin WHERE UserName = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$query = $stmt->get_result();

if($query->num_rows > 0){
	$results = $query->fetch_assoc();
	$db_password = $results['Password'];
	
	// Verifikasi password menggunakan Bcrypt dengan fallback ke MD5
	if(password_verify($password_raw, $db_password) || md5($password_raw) === $db_password){
		$_SESSION['alogin']=$_POST['username'];
		$_SESSION['flash_alert'] = 'Selamat datang kembali, Administrator!';
		echo "<script type='text/javascript'> document.location = 'dashboard.php'; </script>";
	} else {
		echo "<script>document.addEventListener('DOMContentLoaded', function() { alert('Invalid Details'); });</script>";
	}
} else {
	echo "<script>document.addEventListener('DOMContentLoaded', function() { alert('Invalid Details'); });</script>";
}
$stmt->close();
}

?>
<!doctype html>
<html lang="en" class="no-js">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1">
	<meta name="description" content="">
	<meta name="author" content="">

	<title>Rental Mobil | Admin Login</title>
	<link rel="stylesheet" href="css/font-awesome.min.css">
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="css/dataTables.bootstrap.min.css">
	<link rel="stylesheet" href="css/bootstrap-social.css">
	<link rel="stylesheet" href="css/bootstrap-select.css">
	<link rel="stylesheet" href="css/fileinput.min.css">
	<link rel="stylesheet" href="css/awesome-bootstrap-checkbox.css">
	<link rel="stylesheet" href="css/style.css">
</head>

<body>
	
	<style>
		body, html {
			margin: 0; padding: 0; height: 100%; font-family: 'Inter', sans-serif;
		}
		
		/* Keyframes for gear rotation */
		@keyframes gearRotate {
			0% { transform: rotate(0deg); }
			100% { transform: rotate(360deg); }
		}

		.admin-top-bar {
			background: #111827;
			padding: 15px 30px;
			border-bottom: 1px solid #1f2937;
			position: absolute;
			top: 0; left: 0; right: 0;
			z-index: 10;
		}
		.admin-top-bar-title {
			color: #d97706;
			font-weight: 700;
			font-size: 1.1rem;
			letter-spacing: 1.5px;
		}
		
		/* Outer wrapper to contain the scaling background */
		.login-page-wrapper {
			position: relative;
			height: 100vh;
			width: 100vw;
			overflow: hidden;
			background-color: #000;
		}

		.login-page-premium {
			background-image: linear-gradient(rgba(17, 24, 39, 0.65), rgba(17, 24, 39, 0.8)), url('img/bg_login.png');
			background-size: cover;
			background-position: center;
			position: absolute;
			top: 0; left: 0; right: 0; bottom: 0;
			animation: bgZoom 30s infinite ease-in-out;
			z-index: 1;
		}
		
		.login-content-overlay {
			position: absolute;
			top: 0; left: 0; width: 100%; height: 100%;
			display: flex;
			align-items: center;
			justify-content: center;
			z-index: 2;
			pointer-events: none; /* Let background be clickable if needed, but card needs pointer events */
		}

		.login-card-premium {
			background: #27272a;
			padding: 40px;
			border-radius: 4px;
			width: 100%;
			max-width: 400px;
			margin: auto; /* Fallback centering */
			position: relative;
			overflow: hidden;
			border: 1px solid #3f3f46;
			pointer-events: auto; /* Re-enable pointer events for the card */
			animation: cardFloat 6s infinite ease-in-out;
		}
		.watermark-icon {
			position: absolute;
			top: -15px;
			right: -15px;
			font-size: 130px;
			color: rgba(255, 255, 255, 0.05); /* Made more visible */
			z-index: 0;
			animation: gearRotate 10s linear infinite; /* Made 4x faster */
		}
		.login-header {
			position: relative;
			z-index: 1;
			margin-bottom: 35px;
			text-align: center;
		}
		.auth-subtitle {
			color: #d97706;
			font-size: 0.65rem;
			font-weight: 800;
			text-transform: uppercase;
			letter-spacing: 1.5px;
			margin-bottom: 8px;
			display: inline-block;
			border-left: 3px solid #d97706;
			padding-left: 8px;
		}
		.auth-title {
			color: #ffffff;
			font-size: 2rem;
			font-weight: 800;
			margin: 0;
			letter-spacing: 1.5px;
		}
		.premium-form-group {
			position: relative;
			z-index: 1;
			margin-bottom: 20px;
		}
		.premium-label {
			display: block;
			color: #a1a1aa;
			font-size: 0.65rem;
			font-weight: 800;
			text-transform: uppercase;
			letter-spacing: 1px;
			margin-bottom: 8px;
			text-align: center;
		}
		.premium-input-wrapper {
			display: flex;
			background: #18181b;
			border: 1px solid #3f3f46;
			border-radius: 2px;
			overflow: hidden;
			transition: all 0.3s ease;
		}
		.premium-input-wrapper:focus-within {
			border-color: #d97706;
			box-shadow: 0 0 0 1px #d97706;
		}
		.premium-input-icon {
			padding: 12px 15px;
			color: #a1a1aa;
			background: #18181b;
			border-right: 1px solid #3f3f46;
			display: flex;
			align-items: center;
			justify-content: center;
		}
		.premium-input {
			flex: 1;
			background: #18181b;
			border: none;
			padding: 12px 15px;
			color: #ffffff;
			font-size: 0.85rem;
			outline: none;
		}
		.premium-input::placeholder {
			color: #52525b;
		}
		.premium-btn {
			width: 100%;
			background: #f97316;
			color: #111827;
			border: none;
			padding: 14px;
			font-size: 0.8rem;
			font-weight: 800;
			text-transform: uppercase;
			letter-spacing: 1px;
			border-radius: 2px;
			cursor: pointer;
			transition: background 0.3s ease, transform 0.1s ease;
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 8px;
			position: relative;
			z-index: 1;
			margin-top: 30px;
		}
		.premium-btn:hover {
			background: #ea580c;
		}
		.premium-btn:active {
			transform: scale(0.98);
		}
	</style>

	<div class="admin-top-bar">
		<div class="admin-top-bar-title">CV. SETIA HATI ZIKIR</div>
	</div>

	<div class="login-page-wrapper">
		<div class="login-page-premium"></div>
		
		<div class="login-content-overlay">
			<div class="login-card-premium">
				<i class="fa fa-cogs watermark-icon"></i>
			
			<div class="login-header">
				<div class="auth-subtitle">SYSTEM AUTHENTICATION</div>
				<h1 class="auth-title">LOGIN</h1>
			</div>

			<form method="post">
				<div class="premium-form-group">
					<label for="username" class="premium-label">USERNAME</label>
					<div class="premium-input-wrapper">
						<div class="premium-input-icon"><i class="fa fa-id-badge"></i></div>
						<input type="text" id="username" placeholder="Enter Username" name="username" class="premium-input" required autocomplete="off">
					</div>
				</div>

				<div class="premium-form-group">
					<label for="password" class="premium-label">PASSWORD</label>
					<div class="premium-input-wrapper">
						<div class="premium-input-icon"><i class="fa fa-lock"></i></div>
						<input type="password" id="password" placeholder="••••••••" name="password" class="premium-input" required>
					</div>
				</div>

				<button class="premium-btn" name="login" type="submit">
					ACCESS DASHBOARD <i class="fa fa-arrow-right"></i>
				</button>
			</form>
		</div>
	</div>
</div>
	
	<!-- Loading Scripts -->
	<script src="js/jquery.min.js"></script>
	<script src="js/bootstrap-select.min.js"></script>
	<script src="js/bootstrap.min.js"></script>
	<script src="js/jquery.dataTables.min.js"></script>
	<script src="js/dataTables.bootstrap.min.js"></script>
	<script src="js/Chart.min.js"></script>
	<script src="js/fileinput.js"></script>
	<script src="js/chartData.js"></script>
	<script src="js/main.js"></script>

	<!-- Premium 3D Alert Override for Login Page -->
	<script>
	(function() {
	  let alertQueue = [];
	  let isAlertOpen = false;

	  window.alert = function(message) {
	    if (!message) return;
	    alertQueue.push(message);
	    processQueue();
	  };

	  function processQueue() {
	    if (isAlertOpen || alertQueue.length === 0) return;
	    
	    const currentMsg = alertQueue.shift();
	    isAlertOpen = true;
	    
	    let overlay = document.getElementById('shz-custom-alert-overlay');
	    if (!overlay) {
	      const html = `
	        <div id="shz-custom-alert-overlay">
	          <div id="shz-custom-alert-card">
	            <div id="shz-custom-alert-icon-container">
	              <div id="shz-custom-alert-icon-inner">
	                <i id="shz-custom-alert-icon" class="fa fa-check"></i>
	              </div>
	            </div>
	            <h3 id="shz-custom-alert-title">Done!</h3>
	            <p id="shz-custom-alert-message"></p>
	            <button id="shz-custom-alert-btn" type="button">TUTUP</button>
	          </div>
	        </div>
	      `;
	      document.body.insertAdjacentHTML('beforeend', html);
	      overlay = document.getElementById('shz-custom-alert-overlay');
	    }
	    
	    const card = document.getElementById('shz-custom-alert-card');
	    const iconInner = document.getElementById('shz-custom-alert-icon-inner');
	    const icon = document.getElementById('shz-custom-alert-icon');
	    const titleEl = document.getElementById('shz-custom-alert-title');
	    const messageEl = document.getElementById('shz-custom-alert-message');
	    const btn = document.getElementById('shz-custom-alert-btn');
	    
	    messageEl.textContent = currentMsg;
	    
	    const msgLower = currentMsg.toLowerCase();
	    const warningKeywords = [
	      'gagal', 'salah', 'error', 'already', 'terlalu besar', 'ops', 'tidak sama', 'invalid',
	      'tidak valid', 'tidak ditemukan', 'tidak cocok', 'wrong', 'limit', 'ukuran', 'oops', 'ooops',
	      'minimal', 'tidak tersedia', 'ditolak', 'invalid details'
	    ];
	    const isWarning = warningKeywords.some(keyword => msgLower.includes(keyword));
	    
	    if (isWarning) {
	      titleEl.textContent = 'Perhatian!';
	      titleEl.style.setProperty('color', '#ef4444', 'important');
	      
	      iconInner.style.background = 'linear-gradient(135deg, #f87171, #ef4444)';
	      iconInner.style.boxShadow = 'inset 0 -4px 10px rgba(0,0,0,0.2), 0 8px 24px rgba(239, 68, 68, 0.4)';
	      icon.className = 'fa fa-exclamation-triangle';
	      
	      btn.style.background = 'linear-gradient(135deg, #f87171, #ef4444)';
	      btn.style.color = '#ffffff';
	      btn.style.boxShadow = '0 6px 20px rgba(239, 68, 68, 0.3)';
	    } else {
	      titleEl.textContent = 'Done!';
	      titleEl.style.setProperty('color', '#ffffff', 'important');
	      
	      iconInner.style.background = 'linear-gradient(135deg, #10b981, #059669)';
	      iconInner.style.boxShadow = 'inset 0 -4px 10px rgba(0,0,0,0.2), 0 8px 24px rgba(16, 185, 129, 0.4)';
	      icon.className = 'fa fa-check';
	      
	      btn.style.background = 'linear-gradient(135deg, #fbbf24, #f59e0b)';
	      btn.style.color = '#121824';
	      btn.style.boxShadow = '0 6px 20px rgba(245, 158, 11, 0.3)';
	    }
	    
	    overlay.style.setProperty('display', 'flex', 'important');
	    void overlay.offsetWidth;
	    overlay.classList.add('shz-active');
	    
	    const closeAlert = (e) => {
	      if (e) {
	        e.preventDefault();
	        e.stopPropagation();
	      }
	      overlay.classList.remove('shz-active');
	      setTimeout(() => {
	        overlay.style.setProperty('display', 'none', 'important');
	        isAlertOpen = false;
	        processQueue();
	      }, 350);
	    };
	    
	    btn.onclick = closeAlert;
	    overlay.onclick = function(e) {
	      if (e.target === overlay) {
	        closeAlert(e);
	      }
	    };
	  }
	})();
	</script>

</body>

</html>