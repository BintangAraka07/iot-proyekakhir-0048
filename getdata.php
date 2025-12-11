<?php
require("config.php");

// Ambil 1 data terakhir berdasarkan ID terbesar
$sql = "SELECT waktu, suhu, kelembaban 
        FROM sensor 
        WHERE nim='".mysqli_real_escape_string($conn, $NIM)."' 
        ORDER BY id DESC 
        LIMIT 1";

$res = mysqli_query($conn, $sql);

$data = mysqli_fetch_assoc($res);

// Antisipasi jika database masih kosong
if (!$data) {
    $data = [
        "waktu" => "-",
        "suhu" => 0,
        "kelembaban" => 0
    ];
}

header("Content-Type: application/json");
echo json_encode($data);
?>
