<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Monitoring Suhu & Kelembaban</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #eef2f7;
            display: flex;
            justify-content: center;
            padding-top: 40px;
        }

        .card {
            background: white;
            width: 420px;
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        h2 {
            margin-top: 0;
            text-align: center;
        }

        .value-box {
            padding: 18px;
            background: #f8f8f8;
            border-radius: 15px;
            margin-bottom: 15px;
            font-size: 18px;
        }

        .status {
            padding: 15px;
            border-radius: 15px;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            margin-top: 10px;
        }

        .green { background: #d4ffd4; color: #006600; }
        .yellow { background: #fff5c2; color: #8a6d00; }
        .red { background: #ffd6d6; color: #8a0000; }

        .footer {
            margin-top: 20px;
            font-size: 12px;
            text-align: center;
            color: #666;
        }
    </style>
</head>
<body>

<div class="card">
    <h2>Monitoring Suhu & Kelembaban (Realtime)</h2>

    <div id="waktu" class="value-box">Waktu: -</div>
    <div id="suhu" class="value-box">Suhu: -</div>
    <div id="kelembaban" class="value-box">Kelembaban: -</div>
    <div id="statusKelembaban" class="status">Status: -</div>

    <div class="footer">CV. Lintang Adhiaksa | IoT Project</div>
</div>

<script>
function updateData() {
    fetch("getdata.php")
        .then(response => response.json())
        .then(data => {
            document.getElementById("waktu").innerHTML = "Waktu: " + data.waktu;
            document.getElementById("suhu").innerHTML = "Suhu: " + data.suhu + " °C";
            document.getElementById("kelembaban").innerHTML = "Kelembaban: " + data.kelembaban + " %";

            let statusDiv = document.getElementById("statusKelembaban");

            // STATUS KELEMBABAN SESUAI KETENTUAN DOSEN
            if (data.kelembaban >= 30 && data.kelembaban < 60) {
                statusDiv.className = "status green";
                statusDiv.innerHTML = "Tingkat Kelembaban: Kering / Aman";
            }
            else if (data.kelembaban >= 60 && data.kelembaban < 70) {
                statusDiv.className = "status yellow";
                statusDiv.innerHTML = "Mulai banyak uap air / Normal (Beep 1x)";
            }
            else if (data.kelembaban >= 70) {
                statusDiv.className = "status red";
                statusDiv.innerHTML = "Banyak uap air (Beep 3x)";
            }
        });
}

// Update tiap 1 detik
setInterval(updateData, 1000);
updateData();
</script>

</body>
</html>
