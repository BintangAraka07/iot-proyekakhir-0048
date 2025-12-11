<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Realtime Monitoring - NIM G.231.23.0048</title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; padding: 20px; }
  .box { padding: 12px; border-radius: 8px; background:#f4f4f4; margin-bottom:12px; max-width:600px; }
  .warn { color: #b33; font-weight: bold; }
</style>
</head>
<body>
  <h2>Monitoring Suhu & Kelembaban (Realtime)</h2>
  <div class="box">
    <div><strong>Waktu:</strong> <span id="waktu">-</span></div>
    <div><strong>Suhu:</strong> <span id="suhu">-</span> °C</div>
    <div><strong>Kelembaban:</strong> <span id="hum">-</span> %</div>
    <div id="statusText"></div>
  </div>

<script>
// beep helper using Web Audio API
const audioCtx = new (window.AudioContext || window.webkitAudioContext)();

function beep(times){
  // beep 'times' times, 200ms each, 150ms gap
  let t = 0;
  for (let i=0;i<times;i++){
    setTimeout(()=>{ beepOnce(200); }, t);
    t += 350;
  }
}

function beepOnce(duration){
  const o = audioCtx.createOscillator();
  const g = audioCtx.createGain();
  o.connect(g); g.connect(audioCtx.destination);
  o.type = 'sine';
  o.frequency.value = 1000;
  g.gain.value = 0.1;
  o.start();
  setTimeout(()=>{ o.stop(); }, duration);
}

// logic per dosen
function evaluateAndBeep(temp, hum){
  // suhu rules
  if (temp < 29) {
    // no beep
  } else if (temp > 29 && temp < 30) {
    beep(1);
  } else if (temp >= 30 && temp <= 31) {
    beep(2);
  } else if (temp > 31) {
    beep(3);
  }

  // kelembaban rules
  if (hum >= 30 && hum < 60) {
    // Kering/Aman
    return "Kelembaban: Kering / Aman";
  } else if (hum >=60 && hum < 70) {
    beep(1);
    return "Kelembaban: Mulai banyak uap air / Normal";
  } else if (hum >= 70) {
    beep(3);
    return "Kelembaban: Terdapat banyak uap air";
  } else {
    return "";
  }
}

let lastSuhu = null;
let lastHum = null;

function update(){
  fetch('ambildata.php')
    .then(r=>r.json())
    .then(d=>{
      document.getElementById('waktu').innerText = d.waktu || '-';
      document.getElementById('suhu').innerText = d.suhu ?? '-';
      document.getElementById('hum').innerText = d.kelembaban ?? '-';
      let st = evaluateAndBeep(parseFloat(d.suhu), parseFloat(d.kelembaban));
      document.getElementById('statusText').innerText = st;

      // small guard to avoid repeated beep every poll: beep only when value changed more than threshold or first time
      // but evaluateAndBeep already issues beeps; to reduce repetitions, we compare
      if (lastSuhu !== d.suhu || lastHum !== d.kelembaban) {
        // already beeped inside evaluateAndBeep
        lastSuhu = d.suhu; lastHum = d.kelembaban;
      }
    })
    .catch(err=>{ console.error(err); });
}

// start polling
update();
setInterval(update, 3000); // tiap 3s sesuai node baca
</script>
</body>
</html>
