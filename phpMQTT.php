<?php
/*
 Minimal phpMQTT client (derived for classroom use)
 Note: untuk produksi, gunakan library yang lengkap.
*/
class phpMQTT {
    public $socket;
    public $clientid;
    private $username;
    private $password;
    private $keepalive = 10;
    private $host;
    private $port;
    private $topics = [];

    public function __construct($host, $port, $clientid) {
        $this->host = $host; $this->port = $port; $this->clientid = $clientid;
    }

    public function connect($clean = true, $will = NULL, $username = NULL, $password = NULL) {
        $this->username = $username; $this->password = $password;
        $address = sprintf("tcp://%s:%d", $this->host, $this->port);
        $this->socket = stream_socket_client($address, $errno, $errstr, 3);
        if (!$this->socket) return false;

        $buffer = "";
        // CONNECT packet
        $protocol = "MQTT";
        $protocolLevel = chr(4); // 3.1.1
        $connectFlags = chr($clean ? 2 : 0);
        if ($this->username) $connectFlags = chr(ord($connectFlags) | 0x80);
        if ($this->password) $connectFlags = chr(ord($connectFlags) | 0x40);

        $varHeader = $this->strwrite($protocol) . $protocolLevel . $connectFlags . pack("n", $this->keepalive);
        $payload = $this->strwrite($this->clientid);
        if ($this->username) $payload .= $this->strwrite($this->username);
        if ($this->password) $payload .= $this->strwrite($this->password);
        $packet = chr(0x10) . $this->encodeLength(strlen($varHeader . $payload)) . $varHeader . $payload;
        fwrite($this->socket, $packet);
        // read CONNACK
        $hdr = fread($this->socket, 4);
        if (strlen($hdr) < 4) return false;
        return true;
    }

    private function strwrite($s) {
        return pack("n", strlen($s)) . $s;
    }

    private function encodeLength($len) {
        $str = "";
        do {
            $digit = $len % 128;
            $len = intval($len / 128);
            if ($len > 0) $digit = $digit | 0x80;
            $str .= chr($digit);
        } while($len > 0);
        return $str;
    }

    public function publish($topic, $message, $qos = 0, $retain = false) {
        $fixed = chr(0x30 | ($retain?1:0));
        $var = $this->strwrite($topic);
        $payload = $message;
        $packet = $fixed . $this->encodeLength(strlen($var . $payload)) . $var . $payload;
        fwrite($this->socket, $packet);
        return true;
    }

    public function subscribe($topics) {
        // topics => array(topic => ["qos"=>0,"function"=>callback])
        $this->topics = $topics;
        // SUBSCRIBE packet simplified (only supporting multiple subscriptions)
        $id = 1;
        $payload = "";
        foreach($topics as $t => $opt) {
            $payload .= $this->strwrite($t) . chr($opt['qos']);
        }
        $var = pack("n", $id);
        $packet = chr(0x82) . $this->encodeLength(strlen($var.$payload)) . $var.$payload;
        fwrite($this->socket, $packet);
    }

    public function proc() {
        // read single incoming message (blocking small timeout)
        stream_set_timeout($this->socket, 0, 200000);
        $header = fread($this->socket, 2);
        if (!$header) return true;
        $byte1 = ord($header[0]);
        $msgtype = $byte1 >> 4;
        if ($msgtype == 3) { // PUBLISH
            // remaining length (simple)
            $rem = ord($header[1]);
            $rest = fread($this->socket, $rem);
            $topic_len = (ord($rest[0])<<8) + ord($rest[1]);
            $topic = substr($rest, 2, $topic_len);
            $payload = substr($rest, 2 + $topic_len);
            // call handler if exists (take first matching)
            foreach($this->topics as $t => $opt) {
                if ($t == $topic && isset($opt['function'])) {
                    call_user_func($opt['function'], $topic, $payload);
                }
            }
        } else {
            // ignore other types (PINGREQ/PINGRESP etc)
            $skip = fread($this->socket, 10);
        }
        return true;
    }

    public function close() {
        fclose($this->socket);
    }
}
?>
