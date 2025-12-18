<?php
// init_devices.php
$db = new PDO('sqlite:database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Create devices table
$db->exec("
CREATE TABLE IF NOT EXISTS devices (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name_model TEXT NOT NULL,
    type TEXT NOT NULL,          -- NVR or DVR
    max_channels INTEGER NOT NULL,
    max_mbps_per_channel REAL NOT NULL,
    price REAL NOT NULL
)");

echo "Devices table created successfully.\n";
?>
