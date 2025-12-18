<?php
// compute_bandwidth.php
// Run this once to calculate camera bandwidth

$db = new PDO('sqlite:database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$stmt = $db->query("SELECT id, resolution, megapixels FROM cameras");
$cameras = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($cameras as $cam) {
    $bandwidth = 0;
    if (preg_match('/(\d+)x(\d+)/', $cam['resolution'], $m)) {
        $width = intval($m[1]);
        $height = intval($m[2]);
        $bandwidth = ($width * $height * 30 * 3) / 1000000; // Mbps
    } else {
        $bandwidth = $cam['megapixels'] * 0.1; // fallback
    }

    $update = $db->prepare("UPDATE cameras SET bandwidth=? WHERE id=?");
    $update->execute([$bandwidth, $cam['id']]);
}

echo "Bandwidth updated for all cameras.\n";
?>
