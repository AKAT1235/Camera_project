<?php
$db = new PDO('sqlite:database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$results = [];
$quantity = 1;
$mp = 0;
$keyword = '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 5;

/* =========================
   READ INPUT
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['mp'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $quantity = max(1, intval($_POST['quantity'] ?? 1));
        $mp = floatval($_POST['mp'] ?? 0);
        $keyword = trim($_POST['keyword'] ?? '');
    } else {
        $quantity = max(1, intval($_GET['quantity'] ?? 1));
        $mp = floatval($_GET['mp'] ?? 0);
        $keyword = trim($_GET['keyword'] ?? '');
    }

    /* =========================
       FETCH PACKAGES (FILTERED)
    ========================= */
    $sql = "
        SELECT p.*, 
               c.name_model AS cam_name, c.megapixels, c.resolution, c.location,
               c.building_type, c.price AS cam_price,
               d.name_model AS dev_name, d.channels, d.price AS dev_price
        FROM packages p
        JOIN cameras c ON p.camera_id = c.id
        JOIN devices d ON p.device_id = d.id
        WHERE c.megapixels = ?
          AND d.channels >= ?
    ";

    $params = [$mp, $quantity];

    if ($keyword !== '') {
        $sql .= " AND c.name_model LIKE ? ";
        $params[] = '%' . $keyword . '%';
    }

    $sql .= " ORDER BY d.channels ASC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /* =========================
       APPLY BUSINESS LOGIC
    ========================= */
    if (!empty($packages)) {
        $min_channels = min(array_column($packages, 'channels'));

        foreach ($packages as $p) {
            if ($p['channels'] != $min_channels) continue;

            $gb_per_camera_per_day = 15 * $p['megapixels'];
            $total_gb = $gb_per_camera_per_day * 30 * $quantity;
            $storage_tb = round($total_gb / 1024, 2);
            $bandwidth_mbps = $p['megapixels'] * 2 * $quantity;

            $camera_price_single = $p['cam_price'];
            $camera_price_total  = $p['cam_price'] * $quantity;

            $results[] = [
                'package_type' => $p['cam_name'] . ' + ' . $p['dev_name'],
                'quantity' => $quantity,
                'camera' => $p['cam_name'],
                'camera_price_single' => $camera_price_single,
                'camera_price_total' => $camera_price_total,
                'megapixels' => $p['megapixels'],
                'resolution' => $p['resolution'],
                'location' => $p['location'],
                'building_type' => $p['building_type'],
                'device' => $p['dev_name'],
                'channels' => $p['channels'],
                'required_devices' => 1,
                'device_price' => $p['dev_price'],
                'required_storage_tb' => $storage_tb,
                'required_bandwidth_mbps' => $bandwidth_mbps,
                'total_price' => $camera_price_total + $p['dev_price']
            ];
        }
    }
}

/* =========================
   SORT BY CHEAPEST
========================= */
usort($results, function ($a, $b) {
    return $a['total_price'] <=> $b['total_price'];
});

/* =========================
   PAGINATION
========================= */
$total_results = count($results);
$total_pages = ceil($total_results / $per_page);
$results_page = array_slice($results, ($page - 1) * $per_page, $per_page);

function page_link($page_num, $quantity, $mp, $keyword) {
    return "?page=$page_num&quantity=$quantity&mp=$mp&keyword=" . urlencode($keyword);
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Camera Package Chatbot</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
/* ===== HEADER LOGO ===== */
.header {
    position: relative;
    padding: 20px;
}

.logo {
    position: absolute;
    top: 20px;
    right: 20px;
}

.logo img {
    height: 60px;
}

/* ===== FOOTER ===== */
.footer {
    margin-top: 40px;
    padding: 15px 0;
    text-align: center;
    color: #555;
    font-size: 14px;
    border-top: 1px solid #ddd;
}

body { font-family:'Roboto', sans-serif; background: linear-gradient(to right, #e6f2ff, #ffffff); margin:0; padding:0;}
h1 { text-align:center; padding:20px 0; color:#1e3a8a;}
.nav-wrapper { text-align:center; margin-top:20px; }
.nav-link {
    display:inline-block;
    padding:10px 18px;
    background:#1e3a8a;
    color:#fff;
    text-decoration:none;
    border-radius:6px;
    font-weight:500;
}
.nav-link:hover { background:#3b82f6; }
form { max-width:520px; margin:20px auto 30px auto; background:#ffffffcc; padding:20px; border-radius:10px; box-shadow:0 8px 15px rgba(0,0,0,0.1);}
label { display:block; margin:15px 0 5px;}
input.inline { width:100%; padding:8px; border-radius:5px; border:1px solid #ccc; font-size:16px;}
button { margin-top:15px; width:100%; padding:10px; background:#1e3a8a; color:#fff; border:none; border-radius:5px; cursor:pointer;}
button:hover { background:#3b82f6;}
table { width:95%; margin:0 auto 20px auto; border-collapse:collapse; box-shadow:0 8px 15px rgba(0,0,0,0.1);}
th, td { padding:12px; text-align:center;}
th { background:#1e3a8a; color:#fff;}
tr:nth-child(even) { background:#f3f6f9;}
.green { background:#d4edda; font-weight:bold; }
.pagination { text-align:center; margin:20px 0;}
.pagination a { margin:0 5px; padding:8px 12px; background:#1e3a8a; color:#fff; text-decoration:none; border-radius:5px;}
.pagination a:hover { background:#3b82f6;}
h3 { text-align:center; color:#c53030; margin-top:20px;}
</style>
</head>
<body>
<div class="header">
    <div class="logo">
        <img src="clouds zone logo.png" alt="Clouds Zone Logo">
    </div>
</div>

<div class="nav-wrapper">
    <a href="index.php" class="nav-link">← Back to Packages</a>
</div>

<h1>Camera Package Chatbot</h1>

<form method="post">
<label>Quantity of Cameras Needed:
<input type="number" name="quantity" value="<?= $quantity ?>" min="1" class="inline" required></label>

<label>Megapixels (MP):
<input type="number" step="0.01" name="mp" value="<?= $mp ?>" min="0" class="inline" required></label>

<label>Camera Keyword (optional):
<input type="text" name="keyword" value="<?= htmlspecialchars($keyword) ?>" class="inline" placeholder="e.g. PTZ"></label>

<button type="submit">Find Packages</button>
</form>

<?php if (!empty($results_page)): ?>
<table>
<tr>
<th>Package</th>
<th>Qty</th>
<th>Camera</th>
<th>Camera Price</th>
<th>Total Camera Price</th>
<th>MP</th>
<th>Resolution</th>
<th>Location</th>
<th>Building</th>
<th>Device</th>
<th>Channels</th>
<th># Devices</th>
<th>Device Price</th>
<th>Storage (TB)</th>
<th>Bandwidth (Mbps)</th>
<th>Total Price</th>
</tr>

<?php foreach($results_page as $r): ?>
<tr class="green">
<td><?= htmlspecialchars($r['package_type']) ?></td>
<td><?= $r['quantity'] ?></td>
<td><?= htmlspecialchars($r['camera']) ?></td>
<td><?= $r['camera_price_single'] ?></td>
<td><?= $r['camera_price_total'] ?></td>
<td><?= $r['megapixels'] ?></td>
<td><?= htmlspecialchars($r['resolution']) ?></td>
<td><?= htmlspecialchars($r['location']) ?></td>
<td><?= htmlspecialchars($r['building_type']) ?></td>
<td><?= htmlspecialchars($r['device']) ?></td>
<td><?= $r['channels'] ?></td>
<td><?= $r['required_devices'] ?></td>
<td><?= $r['device_price'] ?></td>
<td><?= $r['required_storage_tb'] ?></td>
<td><?= $r['required_bandwidth_mbps'] ?></td>
<td><?= $r['total_price'] ?></td>
</tr>
<?php endforeach; ?>
</table>

<div class="pagination">

<?php if ($page > 1): ?>
    <a href="<?= page_link($page - 1, $quantity, $mp, $keyword) ?>">&laquo; Prev</a>
<?php endif; ?>

<?php
$maxVisible = 20;
$half = floor($maxVisible / 2);

$start = max(1, $page - $half);
$end   = min($total_pages, $start + $maxVisible - 1);

if ($end - $start < $maxVisible) {
    $start = max(1, $end - $maxVisible + 1);
}
?>

<?php if ($start > 1): ?>
    <a href="<?= page_link(1, $quantity, $mp, $keyword) ?>">1</a>
    <span>...</span>
<?php endif; ?>

<?php for ($i = $start; $i <= $end; $i++): ?>
    <a href="<?= page_link($i, $quantity, $mp, $keyword) ?>"
       class="<?= $i == $page ? 'active' : '' ?>">
        <?= $i ?>
    </a>
<?php endfor; ?>

<?php if ($end < $total_pages): ?>
    <span>...</span>
    <a href="<?= page_link($total_pages, $quantity, $mp, $keyword) ?>">
        <?= $total_pages ?>
    </a>
<?php endif; ?>

<?php if ($page < $total_pages): ?>
    <a href="<?= page_link($page + 1, $quantity, $mp, $keyword) ?>">Next &raquo;</a>
<?php endif; ?>

</div>

<?php else: ?>
    
<h3>No packages found for the specified criteria.</h3>
<?php endif; ?>

<div class="footer">
    Version 1.0 © Clouds Zone
</div>

</body>
</html>
