<?php
require("config.php");
$sql = "SELECT * FROM sensor WHERE nim='".mysqli_real_escape_string($conn,$NIM)."' ORDER BY id DESC LIMIT 10";
$res = mysqli_query($conn, $sql);
$data = [];
while($r = mysqli_fetch_assoc($res)) $data[] = $r;
header('Content-Type: application/json');
echo json_encode($data);
?>
