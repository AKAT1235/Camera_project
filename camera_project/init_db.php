<?php
$db = new PDO('sqlite:database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

/* =========================
   DROP OLD TABLES
========================= */
$db->exec("DROP TABLE IF EXISTS packages");
$db->exec("DROP TABLE IF EXISTS devices");
$db->exec("DROP TABLE IF EXISTS cameras");

/* =========================
   CAMERAS TABLE
========================= */
$db->exec("
CREATE TABLE cameras (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name_model TEXT,
    megapixels REAL,
    resolution TEXT,
    location TEXT,
    building_type TEXT,
    detection TEXT,
    identification TEXT,
    price REAL,
    bandwidth REAL
)
");

/* =========================
   DEVICES TABLE
========================= */
$db->exec("
CREATE TABLE devices (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name_model TEXT,
    type TEXT,
    channels INTEGER,
    channel_mbps REAL,
    total_mbps REAL,
    mp_supported REAL,
    price REAL,
    storage_tb REAL DEFAULT 0,
    bandwidth_mbps REAL DEFAULT 0
)
");

/* =========================
   PACKAGES TABLE
========================= */
$db->exec("
CREATE TABLE packages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    camera_id INTEGER,
    device_id INTEGER,
    package_type TEXT,
    camera_price REAL,
    device_price REAL,
    total_price REAL,
    FOREIGN KEY(camera_id) REFERENCES cameras(id),
    FOREIGN KEY(device_id) REFERENCES devices(id)
)
");

echo "✅ Empty database created. Ready for REAL data entry.\n";
?>
