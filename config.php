<?php
// ======= CONFIG =======
// ubah sesuai environment kamu
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "iot_db";

// MQTT server (sesuai tugas)
$mqtt_server = "x2.revolusi-it.com";
$mqtt_port   = 1883;
$mqtt_user   = "usm";
$mqtt_pass   = "usmjaya25";

// NIM (PASTIKAN isi NIM kamu sesuai ketentuan)
$NIM = "G.231.23.0048";

// koneksi DB
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$conn) {
    die("DB connection failed: " . mysqli_connect_error());
}
?>
