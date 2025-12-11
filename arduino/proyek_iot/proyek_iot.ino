#include <EEPROM.h>
#include <ESP8266WiFi.h>
#include <PubSubClient.h>
#include <Wire.h>
#include <LiquidCrystal_I2C.h>
#include "DHT.h"

// ---------- KONFIG ----------
#define DHTPIN D5
#define DHTTYPE DHT11
DHT dht(DHTPIN, DHTTYPE);

LiquidCrystal_I2C lcd(0x27, 16, 2);

const char* ssid = "OPPO A5s";
const char* password = "11111111";

const char* mqtt_server = "x2.revolusi-it.com";
const uint16_t mqtt_port = 1883;
const char* mqtt_user = "usm";
const char* mqtt_pass = "usmjaya25";

const char* NIM = "G.231.23.0048";
char topic_pub[64];
char topic_sub[64];

WiFiClient espClient;
PubSubClient client(espClient);

// pin LED yang digunakan
const uint8_t PIN_D0 = D0;
const uint8_t PIN_D1 = D1;
const uint8_t PIN_D2 = D2;
const uint8_t PIN_D3 = D3;
const uint8_t PIN_D4 = D4;
const uint8_t PIN_D5 = D5; // dipakai DHT -> jangan set OUTPUT
const uint8_t PIN_D6 = D6; // LED
const uint8_t PIN_D7 = D7; // LED
const uint8_t PIN_D8 = D8; // LED

// status pin disimpan di EEPROM (offset 0..8)
uint8_t pinStatus[9]; // index 0->D0 ... 8->D8

// timing
unsigned long lastPublish = 0;
const unsigned long publishInterval = 10000; // heartbeat tiap 10s
float lastTemp = NAN, lastHum = NAN;

void saveEEPROM() {
  for (int i=0;i<9;i++) {
    EEPROM.write(i, pinStatus[i]);
  }
  EEPROM.commit();
}

void loadEEPROM() {
  for (int i=0;i<9;i++) {
    pinStatus[i] = EEPROM.read(i);
    if (pinStatus[i] > 1) pinStatus[i] = 0; // safety
  }
}

void applyPinsFromStatus() {
  // set pinMode yg aman: jangan ubah D5 (DHT)
  pinMode(PIN_D0, OUTPUT); digitalWrite(PIN_D0, pinStatus[0]);
  pinMode(PIN_D1, OUTPUT); digitalWrite(PIN_D1, pinStatus[1]);
  pinMode(PIN_D2, OUTPUT); digitalWrite(PIN_D2, pinStatus[2]);
  pinMode(PIN_D3, OUTPUT); digitalWrite(PIN_D3, pinStatus[3]);
  pinMode(PIN_D4, OUTPUT); digitalWrite(PIN_D4, pinStatus[4]);
  // PIN_D5 -> DHT, tidak dijadikan OUTPUT
  pinMode(PIN_D6, OUTPUT); digitalWrite(PIN_D6, pinStatus[6]);
  pinMode(PIN_D7, OUTPUT); digitalWrite(PIN_D7, pinStatus[7]);
  pinMode(PIN_D8, OUTPUT); digitalWrite(PIN_D8, pinStatus[8]);
}

WiFiClient espClient2;

String payloadFromSensors(float t, float h) {
  char buf[200];
  // JSON lengkap termasuk status pin
  snprintf(buf, sizeof(buf),
    "{\"nim\":\"%s\",\"temp\":%.1f,\"hum\":%.1f,\"D0\":%d,\"D1\":%d,\"D2\":%d,\"D3\":%d,\"D4\":%d,\"D5\":%d,\"D6\":%d,\"D7\":%d,\"D8\":%d}",
    NIM, t, h,
    pinStatus[0],pinStatus[1],pinStatus[2],pinStatus[3],pinStatus[4],pinStatus[5],pinStatus[6],pinStatus[7],pinStatus[8]
  );
  return String(buf);
}

void callback(char* topic, byte* payload, unsigned int length) {
  String msg;
  for (unsigned int i=0;i<length;i++) msg += (char)payload[i];
  Serial.print("[MQTT RX] "); Serial.println(msg);

  // terima format sederhana: "D6=1" atau JSON. Kita implementasi sederhana.
  if (msg.indexOf('=') > 0) {
    int eq = msg.indexOf('=');
    String pinStr = msg.substring(0, eq);
    int val = msg.substring(eq+1).toInt();
    // pinStr seperti "D6"
    if (pinStr.startsWith("D")) {
      int pinNum = pinStr.substring(1).toInt(); // 6
      if (pinNum >=0 && pinNum <=8) {
        pinStatus[pinNum] = (val==0)?0:1;
        // apply to hardware
        switch(pinNum) {
          case 0: digitalWrite(PIN_D0, pinStatus[0]); break;
          case 1: digitalWrite(PIN_D1, pinStatus[1]); break;
          case 2: digitalWrite(PIN_D2, pinStatus[2]); break;
          case 3: digitalWrite(PIN_D3, pinStatus[3]); break;
          case 4: digitalWrite(PIN_D4, pinStatus[4]); break;
          case 5: /*D5 dipakai DHT, ignore output*/ break;
          case 6: digitalWrite(PIN_D6, pinStatus[6]); break;
          case 7: digitalWrite(PIN_D7, pinStatus[7]); break;
          case 8: digitalWrite(PIN_D8, pinStatus[8]); break;
        }
        saveEEPROM();
        // acknowledge by publishing new full status
        String ack = payloadFromSensors(lastTemp, lastHum);
        client.publish(topic_pub, ack.c_str(), true);
      }
    }
  } else {
    // jika recv JSON handling diperlukan, bisa ditambahkan
  }
}

void reconnect() {
  while (!client.connected()) {
    Serial.print("Connect MQTT...");
    String cid = String(NIM); // client ID harus NIM
    if (client.connect(cid.c_str(), mqtt_user, mqtt_pass)) {
      Serial.println("OK");
      client.subscribe(topic_sub);
      // publish initial status retained
      String ini = payloadFromSensors(isnan(lastTemp)?0.0:lastTemp, isnan(lastHum)?0.0:lastHum);
      client.publish(topic_pub, ini.c_str(), true);
    } else {
      Serial.print("Fail rc=");
      Serial.print(client.state());
      Serial.println(" retry 3s");
      delay(3000);
    }
  }
}

void konek_wifi() {
  Serial.print("Connecting WiFi");
  WiFi.mode(WIFI_STA);
  WiFi.begin(ssid, password);
  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 40) {
    delay(250);
    Serial.print(".");
    attempts++;
  }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println();
    Serial.print("IP: "); Serial.println(WiFi.localIP());
  } else {
    Serial.println();
    Serial.println("WiFi failed, will retry in loop");
  }
}

void setup() {
  Serial.begin(115200);
  delay(50);
  EEPROM.begin(512);
  loadEEPROM();

  // I2C dan LCD
  Wire.begin(D2, D1);
  lcd.init();
  lcd.backlight();
  lcd.clear();
  lcd.setCursor(0,0);
  lcd.print("Booting...");
  lcd.setCursor(0,1);
  lcd.print(NIM);

  // pin awal (D5 tidak di-output)
  applyPinsFromStatus();

  // DHT
  dht.begin();

  // MQTT topics
  snprintf(topic_pub, sizeof(topic_pub), "iot/%s", NIM);
  snprintf(topic_sub, sizeof(topic_sub), "iot/%s", NIM); // subscribe ke topik sama: menerima D6=1 dsb

  // WiFi & MQTT init
  konek_wifi();
  client.setClient(espClient);
  client.setServer(mqtt_server, mqtt_port);
  client.setCallback(callback);

  lcd.clear();
  lcd.setCursor(0,0);
  lcd.print("Ready");
  lcd.setCursor(0,1);
  lcd.print("IP:");
  if (WiFi.status()==WL_CONNECTED) lcd.print(WiFi.localIP());
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    konek_wifi();
  }

  if (!client.connected()) {
    reconnect();
  }
  client.loop();

  unsigned long now = millis();

  // baca sensor tiap ~3s
  static unsigned long lastRead = 0;
  if (now - lastRead >= 3000) {
    lastRead = now;
    float h = dht.readHumidity();
    float t = dht.readTemperature();

    if (isnan(h) || isnan(t)) {
      Serial.println("DHT read failed");
      lcd.setCursor(0,0);
      lcd.print("DHT Error       ");
      // don't publish invalid values; keep last valid
    } else {
      // tampil ke LCD (ringkas)
      lcd.setCursor(0,0);
      lcd.print("S:"+String(t,1)+"C ");
      lcd.print("H:"+String(h,1)+"% ");
      lcd.setCursor(0,1);
      lcd.print("D6:"+String(pinStatus[6])+" D7:"+String(pinStatus[7])+" D8:"+String(pinStatus[8])+" ");

      // publish jika berubah atau interval heartbeat
      bool changed = false;
      if (isnan(lastTemp) || fabs(t - lastTemp) >= 0.1) changed = true;
      if (isnan(lastHum) || fabs(h - lastHum) >= 0.1) changed = true;

      if (changed || (now - lastPublish) >= publishInterval) {
        lastTemp = t; lastHum = h;
        String pay = payloadFromSensors(t, h);
        client.publish(topic_pub, pay.c_str(), true); // retained
        Serial.print("Published: "); Serial.println(pay);
        lastPublish = now;
      }
    }
  }

  // eksekusi pin LED (agar pinStatus diterapkan terus)
  // pastikan tidak mempengaruhi DHT (D5)
  digitalWrite(PIN_D0, pinStatus[0]);
  digitalWrite(PIN_D1, pinStatus[1]);
  digitalWrite(PIN_D2, pinStatus[2]);
  digitalWrite(PIN_D3, pinStatus[3]);
  digitalWrite(PIN_D4, pinStatus[4]);
  // skip D5
  digitalWrite(PIN_D6, pinStatus[6]);
  digitalWrite(PIN_D7, pinStatus[7]);
  digitalWrite(PIN_D8, pinStatus[8]);

  delay(50);
}
