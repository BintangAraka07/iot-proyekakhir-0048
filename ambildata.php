<?php
require("config.php");

$sql = "SELECT * FROM sensor WHERE nim = '".mysqli_real_escape_string($conn, $NIM)."' ORDER BY id DESC LIMIT 1";
$res = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($res);

header('Content-Type: application/json');
if ($row) echo json_encode($row);
else echo json_encode(["id"=>0,"nim"=>$NIM,"suhu"=>0,"kelembaban"=>0,"waktu"=>null]);
?>
