<?php
$db = new PDO('sqlite:database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

/* =========================
   REBUILD PACKAGES FUNCTION
========================= */
function rebuild_packages($db) {
    $db->exec("DELETE FROM packages");

    $cameras = $db->query("SELECT * FROM cameras")->fetchAll(PDO::FETCH_ASSOC);
    $devices = $db->query("SELECT * FROM devices")->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $db->prepare("
        INSERT INTO packages
        (camera_id, device_id, package_type, camera_price, device_price, total_price)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($cameras as $c) {
        foreach ($devices as $d) {

            $is4k = $d['channel_mbps'] >= 16;

            if ($c['megapixels'] >= 8 && !$is4k) continue;
            if ($c['megapixels'] < 8 && $is4k) continue;

            $package_name = $c['name_model'] . ' + ' . $d['name_model'];
            $total = $c['price'] + $d['price'];

            $stmt->execute([
                $c['id'],
                $d['id'],
                $package_name,
                $c['price'],
                $d['price'],
                $total
            ]);
        }
    }
}

/* =========================
   ADD CAMERA
========================= */
if (isset($_POST['add_camera'])) {
    $name_model = $_POST['cam_name_model'] ?? '';
    $megapixels = floatval($_POST['cam_megapixels'] ?? 0);
    $resolution = $_POST['cam_resolution'] ?? '';
    $location = $_POST['cam_location'] ?? '';
    $building_type = $_POST['cam_building_type'] ?? '';
    $detection = $_POST['cam_detection'] ?? '';
    $identification = $_POST['cam_identification'] ?? '';
    $price = floatval($_POST['cam_price'] ?? 0);

    if (preg_match('/(\d+)x(\d+)/', $resolution, $m)) {
        $bandwidth = ($m[1] * $m[2] * 30 * 3) / 1000000;
    } else {
        $bandwidth = $megapixels * 0.1;
    }

    $stmt = $db->prepare("
        INSERT INTO cameras
        (name_model, megapixels, resolution, location, building_type, detection, identification, price, bandwidth)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $name_model,
        $megapixels,
        $resolution,
        $location,
        $building_type,
        $detection,
        $identification,
        $price,
        $bandwidth
    ]);

    rebuild_packages($db);
}

/* =========================
   ADD DEVICE
========================= */
if (isset($_POST['add_device'])) {
    $name_model = $_POST['dev_name_model'] ?? '';
    $type = $_POST['dev_type'] ?? '';
    $channels = intval($_POST['dev_channels'] ?? 0);
    $channel_mbps = floatval($_POST['dev_channel_mbps'] ?? 0);
    $mp_supported = floatval($_POST['dev_mp_supported'] ?? 0);
    $total_mbps = $channels * $channel_mbps;
    $price = floatval($_POST['dev_price'] ?? 0);

    $stmt = $db->prepare("
        INSERT INTO devices
        (name_model, type, channels, channel_mbps, mp_supported, total_mbps, price)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $name_model,
        $type,
        $channels,
        $channel_mbps,
        $mp_supported,
        $total_mbps,
        $price
    ]);

    rebuild_packages($db);
}

/* =========================
   PAGINATION
========================= */
$perPage = 5;
$totalPackages = $db->query("SELECT COUNT(*) FROM packages")->fetchColumn();
$totalPages = ceil($totalPackages / $perPage);
$currentPage = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$start = ($currentPage - 1) * $perPage;

/* =========================
   FETCH PACKAGES
========================= */
$packages = $db->query("
SELECT p.id, p.package_type, p.camera_price, p.device_price, p.total_price,
       c.name_model AS camera_name, c.megapixels, c.resolution, c.location, c.building_type,
       c.detection, c.identification, c.bandwidth,
       d.name_model AS device_name, d.type AS device_type, d.channels,
       d.channel_mbps, d.mp_supported, d.total_mbps
FROM packages p
JOIN cameras c ON p.camera_id = c.id
JOIN devices d ON p.device_id = d.id
ORDER BY p.total_price ASC
LIMIT $perPage OFFSET $start
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<title>Camera + Device Packages</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
body { font-family:'Roboto', sans-serif; background: linear-gradient(to right, #f0f4f8, #ffffff); margin:0; padding:0;}
.container { max-width:1200px; margin:0 auto; padding:20px; }
h1,h2 { text-align:center; color:#1e3a8a; }
form { background:#ffffffcc; padding:20px; border-radius:10px; box-shadow:0 8px 15px rgba(0,0,0,0.1); margin-bottom:30px; }
form label { display:block; margin:10px 0 5px; }
form input { width:100%; padding:8px; border-radius:5px; border:1px solid #ccc; font-size:16px; }
form button { margin-top:15px; width:100%; padding:10px; background:#1e3a8a; color:#fff; border:none; border-radius:5px; cursor:pointer; font-size:16px; }
table { width:100%; border-collapse: collapse; }
th, td { padding:10px; text-align:center; }
th { background:#1e3a8a; color:#fff; }
.pagination { text-align:center; margin:20px 0; }
.pagination a { margin:0 5px; padding:8px 12px; text-decoration:none; border-radius:5px; border:1px solid #ccc; color:#1e3a8a; }
.pagination a.active { background:#1e3a8a; color:#fff; border-color:#1e3a8a; }
.pagination a:hover { background:#3b82f6; color:#fff; border-color:#3b82f6; }
.nav-link {
    display: inline-block;
    margin: 20px auto;
    padding: 12px 20px;
    background: #1e3a8a;
    color: #fff;
    text-decoration: none;
    border-radius: 6px;
    font-size: 16px;
    font-weight: 500;
}
.nav-link:hover {
    background: #3b82f6;
}
.nav-wrapper {
    text-align: center;
}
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

</style>
</head>
<body>
    <div class="header">
    <div class="logo">
        <img src="clouds zone logo.png" alt="Clouds Zone Logo">
    </div>
</div>

<div class="container">
<div class="nav-wrapper">
    <a href="chatbot.php" class="nav-link">Go to Camera Package Chatbot</a>
</div>
<h1>Add New Camera</h1>
<form method="post">
<input type="hidden" name="add_camera">
<label>Name & Model:<input type="text" name="cam_name_model" required></label>
<label>Megapixels:<input type="number" step="0.01" name="cam_megapixels" required></label>
<label>Resolution:<input type="text" name="cam_resolution" required></label>
<label>Location:<input type="text" name="cam_location" required></label>
<label>Building Type:<input type="text" name="cam_building_type" required></label>
<label>Detection:<input type="text" name="cam_detection" required></label>
<label>Identification:<input type="text" name="cam_identification" required></label>
<label>Price:<input type="number" step="0.01" name="cam_price" required></label>
<button type="submit">Add Camera</button>
</form>

<h2>Add New Device (NVR/DVR)</h2>
<form method="post">
<input type="hidden" name="add_device">
<label>Name & Model:<input type="text" name="dev_name_model" required></label>
<label>Type (NVR/DVR):<input type="text" name="dev_type" required></label>
<label>Channels:<input type="number" name="dev_channels" required></label>
<label>Mbps per Channel:<input type="number" step="0.01" name="dev_channel_mbps" required></label>
<label>MP Supported:<input type="number" step="0.01" name="dev_mp_supported" required></label>
<label>Price:<input type="number" step="0.01" name="dev_price" required></label>
<button type="submit">Add Device</button>
</form>

<h2>All Camera + Device Packages</h2>
<table>
<tr>
<th>ID</th>
<th>Package</th>
<th>Camera Price</th>
<th>Camera</th>
<th>MP</th>
<th>Resolution</th>
<th>Location</th>
<th>Building</th>
<th>Detection</th>
<th>Identification</th>
<th>Bandwidth</th>
<th>Device</th>
<th>Type</th>
<th>Channels</th>
<th>Mbps/Ch</th>
<th>Total Mbps</th>
<th>MP Supported</th>
<th>Device Price</th>
<th>Total Price</th>
</tr>
<?php foreach($packages as $p): ?>
<tr>
<td><?= $p['id'] ?></td>
<td><?= htmlspecialchars($p['package_type']) ?></td>
<td><?= $p['camera_price'] ?></td>
<td><?= htmlspecialchars($p['camera_name']) ?></td>
<td><?= $p['megapixels'] ?></td>
<td><?= htmlspecialchars($p['resolution']) ?></td>
<td><?= htmlspecialchars($p['location']) ?></td>
<td><?= htmlspecialchars($p['building_type']) ?></td>
<td><?= htmlspecialchars($p['detection']) ?></td>
<td><?= htmlspecialchars($p['identification']) ?></td>
<td><?= round($p['bandwidth'],2) ?></td>
<td><?= htmlspecialchars($p['device_name']) ?></td>
<td><?= $p['device_type'] ?></td>
<td><?= $p['channels'] ?></td>
<td><?= $p['channel_mbps'] ?></td>
<td><?= $p['total_mbps'] ?></td>
<td><?= $p['mp_supported'] ?></td>
<td><?= $p['device_price'] ?></td>
<td><?= $p['total_price'] ?></td>
</tr>
<?php endforeach; ?>
</table>

<!-- Pagination Links -->
<div class="pagination">

<?php if ($currentPage > 1): ?>
    <a href="?page=<?= $currentPage - 1 ?>">&laquo; Prev</a>
<?php endif; ?>

<?php
$maxVisible = 20;
$half = floor($maxVisible / 2);

$start = max(1, $currentPage - $half);
$end   = min($totalPages, $start + $maxVisible - 1);

if ($end - $start < $maxVisible) {
    $start = max(1, $end - $maxVisible + 1);
}
?>

<?php if ($start > 1): ?>
    <a href="?page=1">1</a>
    <span>...</span>
<?php endif; ?>

<?php for ($i = $start; $i <= $end; $i++): ?>
    <a href="?page=<?= $i ?>" class="<?= $i == $currentPage ? 'active' : '' ?>">
        <?= $i ?>
    </a>
<?php endfor; ?>

<?php if ($end < $totalPages): ?>
    <span>...</span>
    <a href="?page=<?= $totalPages ?>"><?= $totalPages ?></a>
<?php endif; ?>

<?php if ($currentPage < $totalPages): ?>
    <a href="?page=<?= $currentPage + 1 ?>">Next &raquo;</a>
<?php endif; ?>

</div>

</div>
<div class="footer">
    Version 1.0 © Clouds Zone
</div>

</body>
</html>
