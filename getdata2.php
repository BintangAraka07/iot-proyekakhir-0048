<?php
require("config.php");

$limit = intval($_GET['limit'] ?? 50);
$sql = "SELECT waktu, kelembaban FROM sensor WHERE nim='".mysqli_real_escape_string($conn,$NIM)."' ORDER BY id DESC LIMIT $limit";
$res = mysqli_query($conn, $sql);
$data = [];
while ($r = mysqli_fetch_assoc($res)) {
    $data[] = $r;
}
$data = array_reverse($data);
header('Content-Type: application/json');
echo json_encode($data);
?>
