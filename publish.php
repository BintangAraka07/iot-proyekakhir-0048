<?php
require("config.php");
require("phpMQTT.php");

$pin = isset($_GET['pin']) ? preg_replace('/[^A-Za-z0-9]/','',$_GET['pin']) : '';
$val = isset($_GET['val']) ? intval($_GET['val']) : 0;

if ($pin === '') {
    http_response_code(400);
    echo "Invalid pin";
    exit;
}

$topic = "iot/".$NIM;
$payload = $pin . "=" . ($val ? "1" : "0");

$clientid = $NIM . "-webpub-" . rand(1000,9999);
$mqtt = new phpMQTT($mqtt_server, $mqtt_port, $clientid);

if ($mqtt->connect(true, NULL, $mqtt_user, $mqtt_pass)) {
    $mqtt->publish($topic, $payload, 0);
    $mqtt->close();
    echo "OK";
} else {
    http_response_code(500);
    echo "MQTT connect failed";
}
?>
