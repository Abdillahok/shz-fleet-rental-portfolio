<?php 
session_start();
include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Fetch daily driver fee from tblpages
$sqldriver = "SELECT detail FROM tblpages WHERE id='0'";
$querydriver = mysqli_query($koneksidb, $sqldriver);
$resultdriver = mysqli_fetch_array($querydriver);
$driver_fee = intval($resultdriver['detail']);

// Calculate H+1 minimum rental date
$now_h1 = date("Y-m-d", strtotime(date('Y-m-d') . ' +1 day'));

// Read search query params
$search_jenis = isset($_GET['jenis']) ? trim($_GET['jenis']) : '';
$search_tahun = isset($_GET['tahun']) ? trim($_GET['tahun']) : '';

// Fetch unique years from database for the filter dropdown
$years_query = mysqli_query($koneksidb, "SELECT DISTINCT tahun FROM mobil ORDER BY tahun DESC");
$list_years = [];
while ($yr = mysqli_fetch_assoc($years_query)) {
    $list_years[] = $yr['tahun'];
}

// Build query with filter conditions
$where_clauses = [];
$params = [];
$types = "";

if (!empty($search_jenis)) {
    $where_clauses[] = "(mobil.nama_mobil LIKE ? OR merek.nama_merek LIKE ?)";
    $search_term = "%$search_jenis%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

if (!empty($search_tahun)) {
    $where_clauses[] = "mobil.tahun = ?";
    $params[] = $search_tahun;
    $types .= "s";
}

$sql_query = "SELECT mobil.*, merek.nama_merek FROM mobil JOIN merek ON merek.id_merek = mobil.id_merek";
if (count($where_clauses) > 0) {
    $sql_query .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql_query .= " ORDER BY mobil.nama_mobil ASC, mobil.tahun DESC";

$stmt_list = $koneksidb->prepare($sql_query);
if (count($params) > 0) {
    $stmt_list->bind_param($types, ...$params);
}
$stmt_list->execute();
$query1 = $stmt_list->get_result();

$grouped_vehicles = [];
$all_units = []; // Store individual units for per-unit view
while($row = $query1->fetch_assoc()) {
  $group_key = $row['nama_merek'] . ' ' . $row['nama_mobil'];
  if (!isset($grouped_vehicles[$group_key])) {
    $grouped_vehicles[$group_key] = [
      'nama_merek' => $row['nama_merek'],
      'nama_mobil' => $row['nama_mobil'],
      'seating' => $row['seating'],
      'bb' => $row['bb'],
      'variants' => []
    ];
  }
  
  $tahun = $row['tahun'];
  if (!isset($grouped_vehicles[$group_key]['variants'][$tahun])) {
    $grouped_vehicles[$group_key]['variants'][$tahun] = [
       'tahun' => $tahun,
       'harga' => intval($row['harga']),
       'image' => $row['image1'],
       'id_mobil' => $row['id_mobil'],
       'available_units' => 0
    ];
  }
  
  if ($row['status_kendaraan'] == 'available') {
    $grouped_vehicles[$group_key]['variants'][$tahun]['available_units']++;
  }

  // Collect individual units that are available
  if ($row['status_kendaraan'] == 'available') {
    $all_units[] = [
      'id_mobil' => $row['id_mobil'],
      'nama_merek' => $row['nama_merek'],
      'nama_mobil' => $row['nama_mobil'],
      'nopol' => $row['nopol'],
      'tahun' => $row['tahun'],
      'harga' => intval($row['harga']),
      'seating' => $row['seating'],
      'bb' => $row['bb'],
      'image1' => $row['image1'],
      'category' => strtoupper(trim($row['nama_mobil']))
    ];
  }
}

// Build lookup: how many available units per model+year group
$unit_group_counts = [];
foreach ($all_units as $u) {
    $ukey = $u['nama_merek'] . ' ' . $u['nama_mobil'] . ' (' . $u['tahun'] . ')';
    if (!isset($unit_group_counts[$ukey])) $unit_group_counts[$ukey] = 0;
    $unit_group_counts[$ukey]++;
}

$unique_models = [];
foreach ($grouped_vehicles as $gd) {
  $cat = strtoupper(trim($gd['nama_mobil']));
  if (!in_array($cat, $unique_models)) $unique_models[] = $cat;
}
$total_fleet = count($unique_models);
$is_logged_in = isset($_SESSION['ulogin']) && strlen($_SESSION['ulogin']) > 0;
?>

<!DOCTYPE HTML>
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Daftar Armada Industri - CV. Setia Hati Zikir</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css" type="text/css">
<link rel="stylesheet" href="assets/css/style.css" type="text/css">
<link rel="stylesheet" href="assets/css/owl.carousel.css" type="text/css">
<link rel="stylesheet" href="assets/css/owl.transitions.css" type="text/css">
<link href="assets/css/slick.css" rel="stylesheet">
<link href="assets/css/bootstrap-slider.min.css" rel="stylesheet">
<link href="assets/css/font-awesome.min.css" rel="stylesheet">
<link rel="shortcut icon" href="assets/images/shz.jpeg">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="assets/css/car-listing.css" rel="stylesheet" />
<link href="assets/css/car-listing-cart.css" rel="stylesheet" />
</head>
<body class="body-dark">

<?php include('includes/header.php');?>

<!--Page Header-->
<section class="page-header listing_page" style="position: relative; padding: 80px 0; background: linear-gradient(rgba(12, 16, 26, 0.75), rgba(12, 16, 26, 0.85)), url('assets/images/shz_hero_hilux.png') no-repeat center center / cover; text-align: center;">
  <div class="container" style="max-width: 1450px; width: 95%; position: relative; z-index: 2;">
    <h1 style="font-weight: 900; font-size: 38px; text-transform: uppercase; color: white; letter-spacing: -0.5px; margin: 0 0 12px; line-height: 1.2;">Daftar Armada Industri</h1>
    <ul style="list-style: none; padding: 0; margin: 0; display: flex; gap: 10px; font-weight: 700; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; align-items: center; justify-content: center;">
      <li style="margin: 0 !important; padding: 0 !important;"><a href="index.php" style="color: var(--industrial-gold); text-decoration: none;">Home</a></li>
      <li style="color: rgba(255, 255, 255, 0.4); font-size: 10px; margin: 0 !important; padding: 0 !important;"><i class="fa fa-chevron-right"></i></li>
      <li style="color: white; opacity: 0.8; margin: 0 !important; padding: 0 !important;">Daftar Armada Industri</li>
    </ul>
  </div>
</section>

<!--Listing + Cart-->
<section class="listing-page" style="padding: 70px 0; background-color: #0c101a;">
  <div class="container" style="max-width: 1450px; width: 95%;">

    <!-- Top Info Bar -->
    <div style="background-color: #1a2232; border-radius: 8px; border: 1px solid rgba(255,255,255,0.05); padding: 15px 25px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center;">
      <span style="font-weight: 700; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--industrial-gold);"><?php echo $total_fleet; ?> Model Armada</span>
      <span style="color: #64748b; font-size: 13px; font-weight: 500;">CV. Setia Hati Zikir</span>
    </div>

    <div style="color: #94a3b8; font-size: 14px; margin-bottom: 25px; line-height: 1.6;">
      Pilih armada sesuai kebutuhan proyek Anda. Tambahkan unit ke pesanan, atur durasi sewa, lalu ajukan pemesanan dalam satu langkah.
    </div>

    <div class="row">
      <!-- ═══ MAIN LISTING (col-md-8) ═══ -->
      <div class="col-md-8">

        <!-- ── Search Bar + Category Tabs ── -->
        <div style="margin-bottom: 22px;">
          <div style="position: relative; margin-bottom: 14px;">
            <input type="text" id="shzSearchInput" placeholder="Cari armada..." style="width: 100%; height: 44px; background-color: #1a2232; border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 0 16px 0 42px; color: white; font-size: 13px; font-weight: 500; outline: none; transition: var(--transition-smooth);" onfocus="this.style.borderColor='var(--industrial-gold)'" onblur="this.style.borderColor='rgba(255,255,255,0.08)'" />
            <i class="fa fa-search" style="position: absolute; left: 15px; top: 14px; color: #475569; font-size: 14px;"></i>
          </div>
          <div class="shz-tab-scroll">
            <?php
            $categories = [];
            foreach ($grouped_vehicles as $gn => $gd) {
              $cat = strtoupper(trim($gd['nama_mobil']));
              if (!in_array($cat, $categories)) $categories[] = $cat;
            }
            ?>
            <button class="shz-tab active" onclick="shzFilterTab(this, 'all')">Semua</button>
            <?php foreach ($categories as $cat) { ?>
              <button class="shz-tab" onclick="shzFilterTab(this, '<?php echo htmlspecialchars(addslashes($cat)); ?>')"><?php echo htmlspecialchars($cat); ?></button>
            <?php } ?>
          </div>
        </div>

        <!-- ── Vehicle Grid ── -->
        <?php if(count($grouped_vehicles) > 0) { ?>
        <div class="listing-grid" id="shzListingGrid">
        <?php
          $card_index = 0;
          foreach($grouped_vehicles as $group_name => $data) {
            $variants = $data['variants'];
            krsort($variants);
            $variants = array_values($variants);
            $available_variants = array_filter($variants, function($v) { return $v['available_units'] > 0; });
            $available_variants = array_values($available_variants);
            $total_avail = 0;
            foreach($variants as $v) $total_avail += $v['available_units'];
            if ($total_avail == 0) { $card_index++; continue; }
            $first_variant = count($available_variants) > 0 ? $available_variants[0] : $variants[0];
            $card_id = 'fleet_' . $card_index;
            $card_cat = strtoupper(trim($data['nama_mobil']));
        ?>
          <div class="listing-card" id="<?php echo $card_id; ?>" data-category="<?php echo htmlspecialchars($card_cat); ?>" data-name="<?php echo htmlspecialchars(strtolower($group_name)); ?>" data-avail="<?php echo $total_avail; ?>">
            <div class="listing-img-box">
              <a href="vehical-details.php?vhid=<?php echo htmlentities($first_variant['id_mobil']);?>" id="detail_img_link_<?php echo $card_id; ?>">
                <img src="admin/img/vehicleimages/<?php echo htmlentities($first_variant['image']);?>" alt="<?php echo htmlentities($group_name); ?>" id="img_<?php echo $card_id; ?>" />
              </a>
            </div>
            <div class="listing-details">
              <h5><a href="vehical-details.php?vhid=<?php echo htmlentities($first_variant['id_mobil']);?>" id="detail_title_link_<?php echo $card_id; ?>"><?php echo htmlentities($group_name);?></a></h5>
              <p class="listing-price" id="price_<?php echo $card_id; ?>"><?php echo format_rupiah($first_variant['harga']); ?> / Bulan</p>
              <ul class="listing-specs">
                <li><i class="fa fa-user"></i> <span><?php echo htmlentities($data['seating']);?> Seats</span></li>
                <li><i class="fa fa-cogs"></i> <span><?php echo htmlentities($data['bb']);?></span></li>
                <li>
                  <?php if ($total_avail > 0) { ?>
                    <select class="year-dropdown" id="year_select_<?php echo $card_id; ?>" onchange="updateCardVariant('<?php echo $card_id; ?>')" style="background: rgba(34, 197, 94, 0.1); border: 1px solid rgba(34, 197, 94, 0.3); color: #4ade80; font-size: 11px; font-weight: 700; padding: 3px 6px; border-radius: 4px; outline: none; cursor: pointer;">
                      <?php foreach($available_variants as $idx => $v) { ?>
                        <option value="<?php echo $idx; ?>" data-harga="<?php echo $v['harga']; ?>" data-avail="<?php echo $v['available_units']; ?>" data-id="<?php echo $v['id_mobil']; ?>" data-img="admin/img/vehicleimages/<?php echo htmlentities($v['image']); ?>" data-tahun="<?php echo $v['tahun']; ?>">Tahun <?php echo $v['tahun']; ?></option>
                      <?php } ?>
                    </select>
                  <?php } else { ?>
                    <span class="units-badge none"><i class="fa fa-times-circle"></i> Armada sedang tidak tersedia</span>
                  <?php } ?>
                </li>
              </ul>
              <div class="card-actions">
                <?php if ($total_avail > 0) { ?>
                <button type="button" class="btn-add-cart" id="btn_<?php echo $card_id; ?>"
                  onclick="addVariantToCart('<?php echo $card_id; ?>', '<?php echo addslashes($group_name); ?>', '<?php echo addslashes($data['nama_merek']); ?>', '<?php echo addslashes($data['nama_mobil']); ?>')">
                  <i class="fa fa-plus"></i> Tambah
                </button>
                <?php } ?>
                <a href="vehical-details.php?vhid=<?php echo htmlentities($first_variant['id_mobil']);?>" id="detail_link_<?php echo $card_id; ?>" class="btn-detail-link">
                  Detail <i class="fa fa-chevron-right" style="font-size:9px;"></i>
                </a>
              </div>
            </div>
          </div>
        <?php $card_index++; } ?>
        </div>

        <!-- ── Per-Variant Grid (shown when specific model tab is active) ── -->
        <div class="listing-grid" id="shzVariantGrid" style="display:none;">
        <?php
          $variant_index = 0;
          foreach($grouped_vehicles as $group_name => $data) {
            $variants = $data['variants'];
            krsort($variants);
            foreach($variants as $tahun => $v) {
              if ($v['available_units'] <= 0) continue;
              $var_card_id = 'var_' . $variant_index;
              $var_cat = strtoupper(trim($data['nama_mobil']));
              $var_group_key = $data['nama_merek'] . ' ' . $data['nama_mobil'] . ' (' . $v['tahun'] . ')';
        ?>
          <div class="listing-card variant-card" id="<?php echo $var_card_id; ?>" data-category="<?php echo htmlspecialchars($var_cat); ?>" data-name="<?php echo htmlspecialchars(strtolower($group_name . ' ' . $v['tahun'])); ?>">
            <div class="listing-img-box">
              <a href="vehical-details.php?vhid=<?php echo htmlentities($v['id_mobil']);?>">
                <img src="admin/img/vehicleimages/<?php echo htmlentities($v['image']);?>" alt="<?php echo htmlentities($group_name); ?>" />
              </a>
              <span style="position:absolute; top:8px; right:8px; background:rgba(34,197,94,0.9); color:#fff; font-size:11px; font-weight:700; padding:3px 10px; border-radius:4px;">
                <?php echo $v['available_units']; ?> unit tersedia
              </span>
            </div>
            <div class="listing-details">
              <h5><a href="vehical-details.php?vhid=<?php echo htmlentities($v['id_mobil']);?>"><?php echo htmlentities($group_name);?></a></h5>
              <p class="listing-price"><?php echo format_rupiah($v['harga']); ?> / Bulan</p>
              <ul class="listing-specs">
                <li><i class="fa fa-user"></i> <span><?php echo htmlentities($data['seating']);?> Seats</span></li>
                <li><i class="fa fa-calendar"></i> <span><?php echo $v['tahun']; ?></span></li>
                <li><i class="fa fa-cogs"></i> <span><?php echo htmlentities($data['bb']);?></span></li>
              </ul>
              <div class="card-actions">
                <button type="button" class="btn-add-cart" id="btn_<?php echo $var_card_id; ?>"
                  onclick="addToCart('<?php echo addslashes($var_group_key); ?>', '<?php echo addslashes($data['nama_merek']); ?>', '<?php echo addslashes($data['nama_mobil']); ?>', <?php echo $v['harga']; ?>, <?php echo $v['available_units']; ?>, '<?php echo addslashes($v['image']); ?>', '<?php echo $v['id_mobil']; ?>', '<?php echo $v['tahun']; ?>')">
                  <i class="fa fa-plus"></i> Tambah
                </button>
                <a href="vehical-details.php?vhid=<?php echo htmlentities($v['id_mobil']);?>" class="btn-detail-link">
                  Detail <i class="fa fa-chevron-right" style="font-size:9px;"></i>
                </a>
              </div>
            </div>
          </div>
        <?php $variant_index++; } } ?>
        </div>

        <div id="shzNoResults" style="display:none; text-align:center; padding: 60px 0; color: #64748b;">
          <i class="fa fa-search" style="font-size:48px; color:rgba(245,158,11,0.15); display:block; margin-bottom:15px;"></i>
          <p style="font-weight:700; font-size:15px;">Armada sedang tidak tersedia</p>
        </div>
        <?php } else {
          echo '<div style="text-align:center; padding: 60px 0; color: #64748b;"><i class="fa fa-truck" style="font-size:48px; color:rgba(245,158,11,0.15); display:block; margin-bottom:15px;"></i><p style="font-weight:700; font-size:15px;">Belum ada armada terdaftar</p></div>';
        } ?>
      </div>

      <!-- ═══ CART PANEL (col-md-4) ═══ -->
      <div class="col-md-4 cart-panel-col">
        <?php include('includes/cart_ui.php'); ?>
      </div>
    </div>
  </div>
</section>


<?php include('includes/footer.php');?>

<div id="back-top" class="back-top"><a href="#top"><i class="fa fa-angle-up" aria-hidden="true"></i></a></div>

<?php include('includes/login.php');?>
<?php include('includes/registration.php');?>
<?php include('includes/forgotpassword.php');?>

<!-- Scripts -->
<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<script src="assets/js/interface.js"></script>
<script src="assets/switcher/js/switcher.js"></script>
<script src="assets/js/bootstrap-slider.min.js"></script>
<script src="assets/js/slick.min.js"></script>
<script src="assets/js/owl.carousel.min.js"></script>

<?php include('includes/cart_script.php'); ?>

<script>
function formatRpLocal(n) {
  var s = n.toString().split('').reverse().join('');
  var r = s.match(/\d{1,3}/g);
  if (!r) return 'Rp 0';
  return 'Rp. ' + r.join('.').split('').reverse().join('');
}

function updateCardVariant(cardId) {
  var selectEl = document.getElementById('year_select_' + cardId);
  var selectedOpt = selectEl.options[selectEl.selectedIndex];
  
  var harga = selectedOpt.getAttribute('data-harga');
  var img = selectedOpt.getAttribute('data-img');
  var idMobil = selectedOpt.getAttribute('data-id');
  
  // Update Price
  document.getElementById('price_' + cardId).innerText = formatRpLocal(harga) + ' / Bulan';
  
  // Update Image
  document.getElementById('img_' + cardId).src = img;
  
  // Update Detail Links
  var detailUrl = 'vehical-details.php?vhid=' + idMobil;
  document.getElementById('detail_img_link_' + cardId).href = detailUrl;
  document.getElementById('detail_title_link_' + cardId).href = detailUrl;
  document.getElementById('detail_link_' + cardId).href = detailUrl;
  
  // Re-evaluate button state
  if (typeof updateAddButtons === 'function') {
    updateAddButtons();
  }
}

function addVariantToCart(cardId, groupName, namaMerek, namaMobil) {
  var selectEl = document.getElementById('year_select_' + cardId);
  var selectedOpt = selectEl.options[selectEl.selectedIndex];
  
  var harga = parseInt(selectedOpt.getAttribute('data-harga'));
  var img = selectedOpt.getAttribute('data-img');
  var idMobil = selectedOpt.getAttribute('data-id');
  var avail = parseInt(selectedOpt.getAttribute('data-avail'));
  var tahun = selectedOpt.getAttribute('data-tahun');
  
  // Append year to groupName to make it unique per year
  var uniqueGroupName = groupName + ' (' + tahun + ')';
  
  addToCart(uniqueGroupName, namaMerek, namaMobil, harga, avail, img.split('/').pop(), idMobil, tahun);
}

// ═══ TAB FILTER + SEARCH ═══
var shzActiveCategory = 'all';

function shzFilterTab(btn, category) {
  var tabs = document.querySelectorAll('.shz-tab');
  for (var i = 0; i < tabs.length; i++) tabs[i].classList.remove('active');
  btn.classList.add('active');
  shzActiveCategory = category;
  shzApplyFilters();
}

function shzApplyFilters() {
  var searchVal = (document.getElementById('shzSearchInput').value || '').toLowerCase().trim();
  var groupedGrid = document.getElementById('shzListingGrid');
  var variantGrid = document.getElementById('shzVariantGrid');
  var visibleCount = 0;

  if (shzActiveCategory === 'all') {
    // Tab SEMUA: show grouped view (1 card per model, with year dropdown)
    groupedGrid.style.display = '';
    if (variantGrid) variantGrid.style.display = 'none';

    var cards = groupedGrid.querySelectorAll('.listing-card');
    for (var i = 0; i < cards.length; i++) {
      var card = cards[i];
      var name = card.getAttribute('data-name');
      var avail = parseInt(card.getAttribute('data-avail') || '0');
      var matchSearch = (!searchVal || name.indexOf(searchVal) !== -1);
      if (matchSearch && avail > 0) {
        card.style.display = '';
        visibleCount++;
      } else {
        card.style.display = 'none';
      }
    }
  } else {
    // Tab kategori spesifik: show variant view (1 card per year variant)
    groupedGrid.style.display = 'none';
    if (variantGrid) variantGrid.style.display = '';

    var varCards = variantGrid.querySelectorAll('.variant-card');
    for (var i = 0; i < varCards.length; i++) {
      var card = varCards[i];
      var cat = card.getAttribute('data-category');
      var name = card.getAttribute('data-name');
      var matchCat = (cat === shzActiveCategory);
      var matchSearch = (!searchVal || name.indexOf(searchVal) !== -1);
      if (matchCat && matchSearch) {
        card.style.display = '';
        visibleCount++;
      } else {
        card.style.display = 'none';
      }
    }
  }

  var noResults = document.getElementById('shzNoResults');
  if (noResults) {
    noResults.style.display = visibleCount === 0 ? 'block' : 'none';
  }
  
  // Re-evaluate button states after filter change
  if (typeof updateAddButtons === 'function') updateAddButtons();
}

document.getElementById('shzSearchInput').addEventListener('input', function() {
  shzApplyFilters();
});
</script>

</body>
</html>
