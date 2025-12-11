<?php
// dashboard.php
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>IoT Dashboard - Monitoring & Kendali (NIM <?php echo isset($NIM)?htmlspecialchars($NIM):'G.231.23.0048'; ?>)</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  :root{
    --bg:#f4f7fb; --card:#fff; --muted:#7a8799; --accent:#2563eb;
    --success:#16a34a; --warn:#f59e0b; --danger:#ef4444;
  }
  body{font-family:Inter,system-ui,Arial;margin:0;background:var(--bg);color:#0f172a}
  .wrap{max-width:1100px;margin:28px auto;padding:18px}
  .grid{display:grid;grid-template-columns: 1fr 420px;gap:18px}
  .card{background:var(--card);border-radius:12px;padding:16px;box-shadow:0 6px 20px rgba(2,6,23,.06)}
  h1{font-size:18px;margin:0 0 8px}
  .small{color:var(--muted);font-size:13px}
  .row{display:flex;gap:12px;align-items:center}
  .value{font-weight:700;font-size:28px}
  .sub{font-size:13px;color:var(--muted)}
  .status-pill{padding:8px 12px;border-radius:999px;font-weight:600}
  .green{background:#ecfdf5;color:var(--success);border:1px solid rgba(22,163,74,.08)}
  .yellow{background:#fff7ed;color:var(--warn);border:1px solid rgba(245,158,11,.08)}
  .red{background:#fff1f2;color:var(--danger);border:1px solid rgba(239,68,68,.08)}
  #chartWrap {height:360px}
  .controls{display:flex;gap:8px;margin-top:10px;flex-wrap:wrap}
  .btn{border:0;padding:8px 12px;border-radius:8px;cursor:pointer;font-weight:600}
  .btn-primary{background:var(--accent);color:#fff}
  .btn-outline{background:transparent;border:1px solid #e6eefc;color:var(--accent)}
  .led-on{background:#10b981;color:#fff}
  .led-off{background:#94a3b8;color:#fff}
  table{width:100%;border-collapse:collapse;margin-top:10px}
  th,td{padding:8px;text-align:left;border-bottom:1px solid #f1f5f9;font-size:13px}
  th{color:var(--muted);font-weight:600}
  footer{margin-top:14px;color:var(--muted);font-size:13px;text-align:center}
  @media(max-width:940px){ .grid{grid-template-columns:1fr} }
</style>
</head>
<body>

<div class="wrap">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
    <div>
      <h1>Monitoring Suhu &amp; Kelembaban (Realtime)</h1>
      <div class="small">Broker: x2.revolusi-it.com · Topik: <code id="topicLabel">iot/G.231.23.0048</code></div>
    </div>
    <div class="small">Client ID: <span id="clientId">-</span></div>
  </div>

  <div class="grid">
    <!-- LEFT SECTION -->
    <div>
      <div class="card">
        <div class="row" style="justify-content:space-between">
          <div>
            <div class="small">Waktu</div>
            <div id="waktuNow" class="sub">-</div>
          </div>
          <div style="text-align:right">
            <div class="small">Suhu</div>
            <div id="suhuNow" class="value">- °C</div>
          </div>
          <div style="text-align:right">
            <div class="small">Kelembaban</div>
            <div id="humNow" class="value">- %</div>
          </div>
        </div>

        <div style="margin-top:12px">
          <div id="statusMain" class="status-pill green">Status: -</div>
        </div>

        <div id="chartWrap" style="margin-top:14px">
          <canvas id="chartTemp"></canvas>
        </div>

        <div style="margin-top:12px" class="small">Menampilkan data historis terakhir (±50 data)</div>
      </div>

      <div class="card" style="margin-top:12px">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <div><strong>Riwayat Terbaru</strong><div class="small">Update otomatis</div></div>
          <button class="btn btn-outline" onclick="refreshAll()">Refresh</button>
        </div>
        <table id="historyTable">
          <thead><tr><th>Waktu</th><th>Suhu (°C)</th><th>Kelembaban (%)</th></tr></thead>
          <tbody></tbody>
        </table>
      </div>
    </div>

    <!-- RIGHT SECTION -->
    <div>
      <div class="card">
        <h1 style="font-size:16px">Kontrol LED (D6, D7, D8)</h1>

        <div class="controls" style="margin-top:12px">
          <div>
            <div class="small">D6</div>
            <button class="btn led-off" id="btnD6" onclick="toggleLed('D6')" data-pin="D6">OFF</button>
          </div>
          <div>
            <div class="small">D7</div>
            <button class="btn led-off" id="btnD7" onclick="toggleLed('D7')" data-pin="D7">OFF</button>
          </div>
          <div>
            <div class="small">D8</div>
            <button class="btn led-off" id="btnD8" onclick="toggleLed('D8')" data-pin="D8">OFF</button>
          </div>
        </div>

        <div style="margin-top:14px">
          <strong>Koneksi</strong>
          <div class="small" id="connState">Memeriksa...</div>
        </div>

        <div style="margin-top:12px">
          <button class="btn btn-primary" onclick="beepTest()">Tes Beep</button>
        </div>
      </div>
    </div>
  </div>

  <footer>Yanuar Bintang Araka · G.231.23.0048 · <?php echo date('Y'); ?></footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
/********** CONFIG ****************/
const NIM = "<?php echo isset($NIM)?addslashes($NIM):'G.231.23.0048'; ?>";
document.getElementById('topicLabel').innerText = `iot/${NIM}`;
const TOPIC = `iot/${NIM}`;

const API_LATEST = 'ambildata.php';
const API_HISTORY = 'tampildata_realtime.php';
const API_PUBLISH = 'publish.php';

/******** STATE ********/
let lastAlertTempLevel = 0;
let lastAlertHumLevel = 0;
let ledState = {D6:0,D7:0,D8:0};

/******** BEEP ********/
const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
function tone(ms){
  const o = audioCtx.createOscillator();
  const g = audioCtx.createGain();
  o.connect(g); g.connect(audioCtx.destination);
  o.type='sine'; o.frequency.value=1000;
  g.gain.value=0.12;
  o.start();
  setTimeout(()=>o.stop(),ms);
}
function beep(times){
  let t=0;
  for(let i=0;i<times;i++){
    setTimeout(()=>tone(180),t);
    t+=350;
  }
}

/******** FETCH LATEST ********/
async function fetchLatest(){
  try{
    const res = await fetch(API_LATEST+'?_'+Date.now());
    const data = await res.json();
    const row = Array.isArray(data)?data[0]:data;

    const waktu = row.waktu || "-";
    const suhu = parseFloat(row.suhu ?? row.temp ?? 0);
    const hum  = parseFloat(row.kelembaban ?? row.hum ?? 0);

    document.getElementById('waktuNow').innerText = waktu;
    document.getElementById('suhuNow').innerText = (isNaN(suhu)?"-":suhu.toFixed(1))+" °C";
    document.getElementById('humNow').innerText  = (isNaN(hum)?"-":hum.toFixed(0))+" %";

    // LED state update from payload
    ['D6','D7','D8'].forEach(pin=>{
      if(row[pin] !== undefined){
        ledState[pin] = parseInt(row[pin])?1:0;
        updateLedButton(pin);
      }
    });

    // TEMP status
    let tempLevel = 0;
    if(suhu > 31) tempLevel = 3;
    else if(suhu >= 30) tempLevel = 2;
    else if(suhu > 29) tempLevel = 1;

    // HUM status
    let humLevel = 0;
    if(hum >= 70) humLevel = 3;
    else if(hum >= 60) humLevel = 1;

    if(tempLevel !== lastAlertTempLevel && tempLevel>0) beep(tempLevel);
    if(humLevel  !== lastAlertHumLevel  && humLevel>0) beep(humLevel);
    lastAlertTempLevel=tempLevel;
    lastAlertHumLevel=humLevel;

    // Status badge
    let statusClass='green';
    let statusMsg = [];

    if(tempLevel===0) statusMsg.push("Suhu Normal");
    if(tempLevel===1){statusMsg.push(">29°C (Beep 1x)");statusClass='yellow';}
    if(tempLevel===2){statusMsg.push("30–31°C (Beep 2x)");statusClass='red';}
    if(tempLevel===3){statusMsg.push(">31°C (Beep 3x)");statusClass='red';}

    if(humLevel===0) statusMsg.push("Kelembaban Aman");
    if(humLevel===1){statusMsg.push("Kelembaban Tinggi (Beep 1x)"); if(statusClass!=='red')statusClass='yellow';}
    if(humLevel===3){statusMsg.push("Banyak Uap Air (Beep 3x)"); statusClass='red';}

    const st=document.getElementById('statusMain');
    st.className="status-pill "+statusClass;
    st.innerText=statusMsg.join(" | ");

    document.getElementById('connState').innerText="Connected";
  }
  catch(e){
    console.error(e);
    document.getElementById('connState').innerText="Connection Error";
  }
}

/******** HISTORY ********/
let chart=null;
async function fetchHistory(){
  try{
    const res = await fetch(API_HISTORY+'?_'+Date.now());
    const arr = await res.json();
    let data = Array.isArray(arr)?arr.slice(0,50):[];
    data = data.reverse();

    const labels = data.map(r=>r.waktu||"-");
    const temps  = data.map(r=>parseFloat(r.suhu ?? 0));
    const hums   = data.map(r=>parseFloat(r.kelembaban ?? 0));

    if(!chart){
      chart = new Chart(document.getElementById('chartTemp'),{
        type:'line',
        data:{
          labels,
          datasets:[
            {label:'Suhu (°C)',data:temps,borderColor:'#ef4444',fill:false,tension:0.2},
            {label:'Kelembaban (%)',data:hums,borderColor:'#0369a1',fill:false,tension:0.2,yAxisID:'y2'}
          ]
        },
        options:{
          scales:{
            y:{title:{display:true,text:'Suhu'}},
            y2:{position:'right',title:{display:true,text:'Kelembaban'},min:0,max:100,grid:{display:false}}
          }
        }
      });
    } else {
      chart.data.labels = labels;
      chart.data.datasets[0].data = temps;
      chart.data.datasets[1].data = hums;
      chart.update();
    }

    const tbody=document.querySelector('#historyTable tbody');
    tbody.innerHTML="";
    data.slice(-10).reverse().forEach(r=>{
      tbody.innerHTML+=`<tr><td>${r.waktu}</td><td>${r.suhu}</td><td>${r.kelembaban}</td></tr>`;
    });
  }
  catch(e){console.error(e);}
}

/******** LED CONTROL ********/
function updateLedButton(pin){
  const el=document.getElementById('btn'+pin);
  const on = ledState[pin]==1;
  el.innerText=on?"ON":"OFF";
  el.className = "btn "+(on?"led-on":"led-off");
}

async function toggleLed(pin){
  const newVal = ledState[pin]?0:1;
  await fetch(`${API_PUBLISH}?pin=${pin}&val=${newVal}`);
  ledState[pin]=newVal;
  updateLedButton(pin);
}

/******** INITIAL ********/
function beepTest(){ beep(2); }
document.getElementById('clientId').innerText = NIM+"-"+Math.floor(Math.random()*90000+1000);

async function refreshAll(){
  await Promise.all([fetchLatest(),fetchHistory()]);
}

refreshAll();
setInterval(fetchLatest,3000);
setInterval(fetchHistory,8000);
</script>

</body>
</html>
