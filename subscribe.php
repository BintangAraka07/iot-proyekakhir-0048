<?php
// subscribe.php
// Pastikan: composer require bluerhinos/phpmqtt sudah dijalankan
require __DIR__ . '/vendor/autoload.php';
use Bluerhinos\phpMQTT;

// ---------- CONFIG (sesuaikan jika perlu) ----------
require_once __DIR__ . '/config.php'; // config harus mendefinisikan $conn, $NIM, $mqtt_server, $mqtt_port, $mqtt_user, $mqtt_pass

// PASTIKAN $NIM ada di config.php (misal "G.231.23.0048")
if (!isset($NIM) || trim($NIM) == '') {
    die("ERROR: NIM tidak didefinisikan di config.php\n");
}

// sesuai ketentuan: clientId komputer = NIM-{angka acak}
$clientId = $NIM . '-' . rand(1000,99999);

// broker (dosen)
$server = $mqtt_server ?? 'x2.revolusi-it.com';
$port   = $mqtt_port   ?? 1883;
$user   = $mqtt_user   ?? 'usm';
$pass   = $mqtt_pass   ?? 'usmjaya25';

echo "MQTT Broker: $server:$port\n";
echo "Client ID: $clientId\n";
echo "Topic subscribe: iot/$NIM\n";

// buat instance
$mqtt = new phpMQTT($server, $port, $clientId);

// connect dengan username/password
if (!$mqtt->connect(true, NULL, $user, $pass)) {
    echo "ERROR: MQTT connect failed to $server:$port with user $user\n";
    exit(1);
}
echo "Connected to MQTT, subscribing to iot/$NIM\n";

// subscribe dengan callback (array sesuai bluerhinos)
$topic = "iot/$NIM";
$subs = [$topic => ["qos" => 0, "function" => "procmsg"]];

$mqtt->subscribe($subs);

// loop terus untuk menerima pesan
echo "Waiting for MQTT messages...\n";
while ($mqtt->proc()) {
    // terus listening
    usleep(50000);
}

// tutup koneksi
$mqtt->close();
echo "Exiting\n";

// callback saat pesan diterima
function procmsg($topic, $msg) {
    global $conn;

    echo "=== CALLBACK TRIGGERED ===\n";
    echo "[MSG] Topic: $topic\n";
    echo "[MSG] Payload: $msg\n";

    // parse JSON aman
    $data = json_decode($msg, true);
    if (!$data || !is_array($data)) {
        echo "Warning: payload bukan JSON valid, skip insert\n";
        return;
    }

    // ambil field (sesuaikan nama kolom DB: nim, suhu, kelembaban)
    $nim = mysqli_real_escape_string($conn, $data['nim'] ?? '');
    $suhu = floatval($data['temp'] ?? ($data['suhu'] ?? 0));
    $hum  = floatval($data['hum'] ?? ($data['kelembaban'] ?? 0));

    // Insert ke DB (sesuaikan nama tabel/kolom)
    $sql = "INSERT INTO sensor (nim, suhu, kelembaban) VALUES ('$nim', $suhu, $hum)";
    if (!mysqli_query($conn, $sql)) {
        echo "DB insert error: ".mysqli_error($conn)."\n";
    } else {
        echo "Saved to DB: nim=$nim suhu=$suhu kelembaban=$hum\n";
    }
}
