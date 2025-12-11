<?php
require("config.php");
$sql = "SELECT * FROM sensor WHERE nim='".mysqli_real_escape_string($conn,$NIM)."' ORDER BY id DESC LIMIT 200";
$res = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Data Sensor</title></head>
<body>
<h2>Riwayat Data</h2>
<table border="1" cellpadding="6" cellspacing="0">
<tr><th>ID</th><th>Waktu</th><th>Suhu</th><th>Kelembaban</th></tr>
<?php while($r = mysqli_fetch_assoc($res)){ ?>
<tr>
  <td><?php echo $r['id']?></td>
  <td><?php echo $r['waktu']?></td>
  <td><?php echo $r['suhu']?></td>
  <td><?php echo $r['kelembaban']?></td>
</tr>
<?php } ?>
</table>
</body>
</html>
