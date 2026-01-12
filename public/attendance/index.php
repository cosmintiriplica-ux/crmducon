<?php
/***** DEBUG (poți elimina în producție) *****/
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

/***** CONFIG DB (PĂSTRAT EXACT CUM AI) *****/
if (!defined('DB_DSN'))  define('DB_DSN',  'mysql:host=localhost;dbname=tuningma_crm_db;charset=utf8mb4');
if (!defined('DB_USER')) define('DB_USER', 'tuningma_tuningma');
if (!defined('DB_PASS')) define('DB_PASS', 'b?*2esJ95@#Okc7L');

/***** PDO (folosește DOAR constantele de mai sus) *****/
function pdo() {
  static $pdoLocal = null;
  if ($pdoLocal instanceof PDO) return $pdoLocal;
  try {
    $pdoLocal = new PDO(DB_DSN, DB_USER, DB_PASS, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdoLocal;
  } catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok'=>false,'error'=>'Eroare conexiune DB','info'=>$e->getMessage()]);
    exit;
  }
}

/***** CSRF *****/
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
function check_csrf() {
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['csrf']) || $_POST['csrf'] !== $_SESSION['csrf']) {
      http_response_code(403);
      echo json_encode(['ok'=>false,'error'=>'CSRF']); exit;
    }
  }
}

/***** API: LIST, UPSERT (hours), UPSERT_AMOUNT, EXPORT_CSV *****/
$action = $_GET['action'] ?? null;

if ($action === 'list') {
  header('Content-Type: application/json');
  try {
    $start = $_GET['start'] ?? date('Y-m-01');
    $end   = $_GET['end']   ?? date('Y-m-t');

    $pdo = pdo();
    $emps = $pdo->query("
      SELECT id, full_name AS name, department
      FROM employees
      WHERE status = 'Active'
      ORDER BY full_name
    ")->fetchAll();

    $stmt = $pdo->prepare("
      SELECT employee_id, work_date, hours
      FROM attendance
      WHERE work_date BETWEEN ? AND ?
      ORDER BY employee_id, work_date
    ");
    $stmt->execute([$start, $end]);
    $rows = $stmt->fetchAll();

    $stmt2 = $pdo->prepare("
      SELECT employee_id, work_date, amount
      FROM attendance_payments
      WHERE work_date BETWEEN ? AND ?
      ORDER BY employee_id, work_date
    ");
    $stmt2->execute([$start, $end]);
    $pays = $stmt2->fetchAll();

    echo json_encode(['ok'=>true,'employees'=>$emps,'entries'=>$rows,'payments'=>$pays,'start'=>$start,'end'=>$end]);
  } catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
  }
  exit;
}

if ($action === 'upsert') {
  header('Content-Type: application/json');
  check_csrf();
  try {
    $employee_id = (int)($_POST['employee_id'] ?? 0);
    $work_date   = $_POST['work_date'] ?? null;
    $hours_raw   = $_POST['hours'] ?? '';

    if ($employee_id <= 0 || !$work_date) {
      echo json_encode(['ok'=>false,'error'=>'Missing employee_id or work_date']); exit;
    }

    if ($hours_raw === '' || $hours_raw === null) {
      $stmt = pdo()->prepare("DELETE FROM attendance WHERE employee_id=? AND work_date=?");
      $stmt->execute([$employee_id, $work_date]);
      echo json_encode(['ok'=>true,'deleted'=>true]); exit;
    }

    $s = str_replace(',', '.', trim($hours_raw));
    if (preg_match('/^\d{1,2}:\d{2}$/', $s)) {
      [$h,$m] = explode(':', $s);
      $hours = (float)$h + ((int)$m)/60.0;
    } else {
      $hours = (float)$s;
    }
    if ($hours < 0 || $hours > 24) { echo json_encode(['ok'=>false,'error'=>'Hours out of range']); exit; }

    $sql = "INSERT INTO attendance (employee_id, work_date, hours)
            VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE hours=VALUES(hours)";
    $stmt = pdo()->prepare($sql);
    $stmt->execute([$employee_id, $work_date, $hours]);

    echo json_encode(['ok'=>true,'employee_id'=>$employee_id,'work_date'=>$work_date,'hours'=>$hours]);
  } catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
  }
  exit;
}

if ($action === 'upsert_amount') {
  header('Content-Type: application/json');
  check_csrf();
  try {
    $employee_id = (int)($_POST['employee_id'] ?? 0);
    $work_date   = $_POST['work_date'] ?? null;
    $amount_raw  = $_POST['amount'] ?? '';

    if ($employee_id <= 0 || !$work_date) {
      echo json_encode(['ok'=>false,'error'=>'Missing employee_id or work_date']); exit;
    }

    if ($amount_raw === '' || $amount_raw === null) {
      $stmt = pdo()->prepare("DELETE FROM attendance_payments WHERE employee_id=? AND work_date=?");
      $stmt->execute([$employee_id, $work_date]);
      echo json_encode(['ok'=>true,'deleted'=>true]); exit;
    }

    $amount = (float)str_replace(',', '.', trim($amount_raw));
    if ($amount < 0) { echo json_encode(['ok'=>false,'error'=>'Amount must be >= 0']); exit; }

    $sql = "INSERT INTO attendance_payments (employee_id, work_date, amount)
            VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE amount=VALUES(amount)";
    $stmt = pdo()->prepare($sql);
    $stmt->execute([$employee_id, $work_date, $amount]);

    echo json_encode(['ok'=>true,'employee_id'=>$employee_id,'work_date'=>$work_date,'amount'=>$amount]);
  } catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
  }
  exit;
}

if ($action === 'export_csv') {
  $start = $_GET['start'] ?? date('Y-m-01');
  $end   = $_GET['end']   ?? date('Y-m-t');

  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="attendance_'.$start.'_'.$end.'.csv"');

  $out = fopen('php://output', 'w');
  fputcsv($out, ['employee_id','name','work_date','hours','amount']);

  $pdo = pdo();
  $empMap = [];
  foreach ($pdo->query("SELECT id, full_name AS name FROM employees WHERE status='Active'") as $r) {
    $empMap[$r['id']] = $r['name'];
  }

  $stmtPay = $pdo->prepare("SELECT employee_id, work_date, amount FROM attendance_payments WHERE work_date BETWEEN ? AND ?");
  $stmtPay->execute([$start,$end]);
  $payMap = [];
  while($p = $stmtPay->fetch()){ $payMap[$p['employee_id'].'|'.$p['work_date']] = $p['amount']; }

  $stmt = $pdo->prepare("SELECT employee_id, work_date, hours FROM attendance WHERE work_date BETWEEN ? AND ? ORDER BY employee_id, work_date");
  $stmt->execute([$start,$end]);
  while($r = $stmt->fetch()) {
    $key = $r['employee_id'].'|'.$r['work_date'];
    $amount = $payMap[$key] ?? '';
    fputcsv($out, [$r['employee_id'], $empMap[$r['employee_id']] ?? '', $r['work_date'], $r['hours'], $amount]);
  }
  fclose($out);
  exit;
}

/***** PAGE RENDER *****/
$year  = (int)date('Y');
$month = (int)date('m');
$start_val = sprintf('%04d-%02d-01', $year, $month);
$end_val   = date('Y-m-t');
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<title>Prezență</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{
    /* Paletă LIGHT */
    --bg: #f7f8fb;
    --bg-card: #ffffff;
    --muted: #6b7280;
    --text: #111827;
    --accent: #4f46e5;
    --accent-2:#06b6d4;
    --ok: #059669;
    --warn: #d97706;   /* sâmbătă */
    --danger:#dc2626;  /* duminică */
    --border:#e5e7eb;
    --chip:#f3f4f6;
    --chip-on:#e0e7ff;
    --shadow: 0 8px 24px rgba(17,24,39,.08);
    --radius: 14px;

    --cell-width: 35px;
    --cell-height: 30px;

    --cell-bg: #ffffff;
    --cell-hover: #f8fafc;

    --pastel-red:   #f8d7da;
    --pastel-yellow:#fff3cd;
    --pastel-green: #d4edda;

    --header-grad: linear-gradient(135deg, rgba(6,182,212,.10), rgba(79,70,229,.10));
  }
  *{box-sizing:border-box}
  html,body{height:100%}
  body{
    margin:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
    color:var(--text); background:
      radial-gradient(900px 500px at 5% -10%, rgba(6,182,212,.12), transparent 60%),
      radial-gradient(900px 500px at 110% 0%, rgba(79,70,229,.10), transparent 60%),
      var(--bg);
  }

  .container{padding:24px; display:flex; flex-direction:column; gap:16px; max-width:100vw}
  header{
    display:flex; align-items:center; gap:14px; justify-content:space-between;
    padding:14px 18px; border:1px solid var(--border); border-radius:var(--radius);
    background:var(--bg-card); box-shadow:var(--shadow); background-image: var(--header-grad);
  }
  header h1{font-size:18px; margin:0; letter-spacing:.2px}
  header .month-nav{display:flex; align-items:center; gap:8px}
  .pill{padding:8px 12px; border-radius:999px; border:1px solid var(--border); background:#ffffff; color:#111827; cursor:pointer}
  .pill:hover{border-color:#cbd5e1; background:#f8fafc}

  .toolbar{
    display:grid; grid-template-columns: repeat(12, minmax(0,1fr)); gap:12px;
    padding:16px; border:1px solid var(--border); border-radius:var(--radius);
    background:var(--bg-card); box-shadow:var(--shadow);
  }
  .group{display:flex; gap:8px; align-items:center; padding:10px; border:1px solid var(--border); border-radius:12px; background:#fff}
  .group label{font-size:12px; color:var(--muted)}
  input[type="date"], input[type="number"], button, .btn-row{
    padding:10px 12px; border-radius:12px; border:1px solid var(--border); background:#fff; color:#111827;
    outline:none;
  }
  input[type="date"]:focus, input[type="number"]:focus{border-color:#c7d2fe; box-shadow:0 0 0 3px rgba(79,70,229,.18)}
  .btn{cursor:pointer}
  .btn.primary{background: linear-gradient(135deg, rgba(79,70,229,.12), rgba(6,182,212,.12)); border-color:#cbd5e1}
  .btn.ghost{background:#fff}
  .btn.success{background: rgba(16,185,129,.12); border-color:#bbf7d0}
  .legend{font-size:12px; color:var(--muted)}

  .emp-card{grid-column: span 12; border:1px solid var(--border); border-radius:12px; background:#fff; padding:12px;}
  .emp-header{display:flex; align-items:center; justify-content:space-between; margin-bottom:10px}
  .chip-wrap{display:flex; gap:8px; flex-wrap:wrap; max-height:140px; overflow:auto; padding-right:6px}
  .chip{display:inline-flex; align-items:center; gap:8px; padding:8px 12px; border-radius:999px; background:var(--chip); border:1px solid var(--border); cursor:pointer; user-select:none}
  .chip input{appearance:none; width:16px; height:16px; border-radius:4px; border:1px solid #cbd5e1; background:#fff; position:relative}
  .chip input:checked{background:linear-gradient(135deg, var(--accent), var(--accent-2)); border-color:transparent}
  .chip input:checked::after{content:""; position:absolute; inset:3px; background:#fff; border-radius:2px; opacity:.95}

  .col-scroll{grid-column: span 12; display:flex; align-items:center; gap:10px}
  #colScroll{flex:1; appearance:none; height:6px; border-radius:999px; background:#e5e7eb; outline:none}
  #colScroll::-webkit-slider-thumb{appearance:none; width:18px; height:18px; border-radius:50%; background:linear-gradient(135deg, var(--accent), var(--accent-2)); box-shadow:0 2px 8px rgba(6,182,212,.35); cursor:pointer}
  #colScroll::-moz-range-thumb{width:18px; height:18px; border:none; border-radius:50%; background:linear-gradient(135deg, var(--accent), var(--accent-2))}
  .colScrollLabel{font-size:12px; color:var(--muted)}

  .table-card{border:1px solid var(--border); border-radius:var(--radius); background:#fff; box-shadow:var(--shadow); overflow:hidden}
  .table-wrap{overflow:auto; max-height: 65vh}
  table{border-collapse:separate; border-spacing:0; width:max-content; min-width:100%}
  thead th{position:sticky; top:0; background:#f8fafc; background-image:var(--header-grad); color:#374151; font-size:12px; font-weight:600; text-align:center; z-index:2; border-bottom:1px solid var(--border)}
  th,td{border-right:1px solid var(--border)}
  th:first-child, td:first-child{border-left:1px solid var(--border)}
  .sticky-col{position:sticky; left:0; background:#f8fafc; z-index:3}
  .sticky-col-2{position:sticky; left:160px; background:#f8fafc; z-index:3}
  .sticky-col-3{position:sticky; left:260px; background:#f8fafc; z-index:3}
  .col-id{width:100px; min-width:100px}
  .col-name{width:160px; min-width:160px; text-align:left; padding:0 10px}
  .col-actions{width:100px; min-width:100px; text-align:center}

  /* Zilele (coloanele de date) */
  .day-head{width:var(--cell-width); min-width:var(--cell-width); text-align:center; padding:6px 0}
  .day-head.sat{ color: var(--warn);  font-weight:700; }
  .day-head.sun{ color: var(--danger);font-weight:700; }

  .cell{
    width:var(--cell-width); min-width:var(--cell-width); max-width:var(--cell-width);
    height:var(--cell-height); min-height:var(--cell-height); max-height:var(--cell-height);
    text-align:center; vertical-align:middle; padding:0; background:var(--cell-bg); transition:background .15s ease
  }
  .cell:hover{background:var(--cell-hover)}

  .cell input{
    width:100%; height:100%;
    box-sizing:border-box; border:none; outline:none;
    text-align:left;
    padding-left:6px;
    font-size:13px;
    font-weight:600;
    font-variant-numeric: tabular-nums;
    background:transparent;
    color:var(--text);
  }

  /* Elimină săgețile din input[type=number] în tabel */
  .table-card input[type="number"]::-webkit-outer-spin-button,
  .table-card input[type="number"]::-webkit-inner-spin-button{ -webkit-appearance:none; margin:0; }
  .table-card input[type="number"]{ -moz-appearance:textfield; appearance:textfield; }

  .cell-0   { background: var(--pastel-red) !important; }
  .cell-1-9 { background: var(--pastel-yellow) !important; }
  .cell-10  { background: var(--pastel-green) !important; }
  .total{width:80px; min-width:80px; text-align:center; font-weight:700; background:#f8fafc}
  .holiday{background:#f1f5f9}
  .amount-row td{background:#fafafa}
  .amount-label{font-size:12px; color:#374151}
  .row-actions .btn-row{padding:6px 8px; font-size:12px; border-radius:10px; border:1px solid var(--border); background:#fff; cursor:pointer}
  .row-actions .btn-row:hover{background:#f3f4f6}
  .loading{opacity:.6}

  /* Custom scrollbars (light) */
  .table-wrap::-webkit-scrollbar, .chip-wrap::-webkit-scrollbar{height:10px; width:10px}
  .table-wrap::-webkit-scrollbar-thumb, .chip-wrap::-webkit-scrollbar-thumb{background:#d1d5db; border-radius:999px}
  .table-wrap::-webkit-scrollbar-track, .chip-wrap::-webkit-scrollbar-track{background:#f3f4f6; border-radius:999px}
</style>
</head>
<body>
<div class="container">
  <header>
    <h1>Prezență</h1>
    <div class="month-nav">
      <button id="prevMonth" class="pill">◀ Luna anterioară</button>
      <button id="thisMonth" class="pill">Luna curentă</button>
      <button id="nextMonth" class="pill">Luna următoare ▶</button>
    </div>
  </header>

  <!-- Toolbar -->
  <section class="toolbar">
    <div class="group" style="grid-column: span 6">
      <label>De la</label>
      <input id="start" type="date" value="<?= htmlspecialchars($start_val) ?>">
      <label>Până la</label>
      <input id="end" type="date" value="<?= htmlspecialchars($end_val) ?>">
      <button id="apply" class="btn primary">Aplică</button>
    </div>

    <div class="group" style="grid-column: span 3">
      <label>Preț/oră</label>
      <input id="rate" type="number" step="0.01" min="0" value="0" style="width:120px">
      <span class="legend">Se salvează în acest browser</span>
    </div>

    <div class="group" style="grid-column: span 3; justify-content:space-between; width:100%">
      <button id="exportCsv" class="btn success">Export CSV</button>
      <span class="legend">0=roșu • 1–9=galben • 10=verde</span>
    </div>

    <!-- Filtru angajați (chips) -->
    <div class="emp-card">
      <div class="emp-header">
        <strong class="legend" style="color:#111827">Angajați afișați</strong>
        <div style="display:flex; gap:8px">
          <button type="button" id="empAll"  class="btn ghost">Selectează toți</button>
          <button type="button" id="empNone" class="btn ghost">Golește</button>
        </div>
      </div>
      <div id="empFilter" class="chip-wrap"></div>
    </div>

    <!-- Slider coloane -->
    <div class="col-scroll">
      <span class="legend">Zile</span>
      <input id="colScroll" type="range" min="0" max="0" value="0" step="1">
      <span id="colScrollLabel" class="colScrollLabel"></span>
    </div>
  </section>

  <!-- Tabel -->
  <section class="table-card">
    <div id="wrap" class="table-wrap"><div style="padding:14px">Se încarcă…</div></div>
  </section>
</div>

<form id="csrfForm" style="display:none"><input type="hidden" id="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>"></form>

<script>
/* ===== CONST ===== */
const csrf  = document.getElementById('csrf').value;
const LS_EMP = 'attendance_emp_selected';

/* ===== Sărbători RO 2025 (exemplu) ===== */
const roHolidays = new Set([
  '2025-01-01','2025-01-02','2025-01-24','2025-04-20','2025-04-21',
  '2025-05-01','2025-06-08','2025-06-09','2025-08-15','2025-11-30',
  '2025-12-01','2025-12-25','2025-12-26'
]);

/* ===== Helpers ===== */
function ddmm(iso){ const [y,m,d]=iso.split('-'); return `${d}.${m}`; }
function isoDays(start, end) {
  const out = [], s = new Date(start + 'T00:00:00'), e = new Date(end + 'T00:00:00');
  for (let d = new Date(s); d <= e; d.setDate(d.getDate()+1)) out.push(d.toISOString().slice(0,10));
  return out;
}
function colorCell(td, val){
  td.classList.remove('cell-0','cell-1-9','cell-10');
  if (val === '' || val === null) return;
  const n = parseFloat(val); if (Number.isNaN(n)) return;
  if (n === 0) td.classList.add('cell-0'); else if (n === 10) td.classList.add('cell-10'); else if (n > 0 && n < 10) td.classList.add('cell-1-9');
}

/* Afișare fără zecimale implicite */
function toFixedTrim(n, dec=2){
  if (n === '' || n == null || Number.isNaN(n)) return '';
  const s = Number(n).toFixed(dec);
  return s.replace(/(\.\d*?[1-9])0+$/,'$1').replace(/\.0+$/,'');
}
function clampHours(val){
  if (val === '' || val === null) return '';
  let n = parseFloat(val); if (Number.isNaN(n)) return '';
  if (n < 0) n = 0; if (n > 24) n = 24; n = Math.round(n*4)/4;
  return toFixedTrim(n);
}
function clampMoney(val){
  if (val === '' || val === null) return '';
  let n = parseFloat(val.toString().replace(',','.'));
  if (Number.isNaN(n) || n < 0) n = 0;
  n = Math.round(n*100)/100;
  return toFixedTrim(n);
}
function cssEsc(s){ try { return CSS.escape(s); } catch(e){ return String(s).replace(/[^a-zA-Z0-9_\-]/g, '\\$&'); } }

/* ===== State ===== */
let lastData = null;
let filterBuilt = false;
let currentDays = [];
let dayHeadEls = [];
let rafSync = null;

/* ===== Rate (localStorage) ===== */
function getRate(){
  const v = localStorage.getItem('attendance_rate');
  const inp = document.getElementById('rate'); if (v != null) inp.value = v;
  return parseFloat(inp.value) || 0;
}
function setRate(v){ localStorage.setItem('attendance_rate', v); }

/* ===== Filter chips ===== */
function getSelectedEmpIds(){
  const cont = document.getElementById('empFilter');
  if (!cont) return [];
  return Array.from(cont.querySelectorAll('input[type="checkbox"]:checked')).map(cb => String(cb.value));
}
function persistEmpSelection(){ localStorage.setItem(LS_EMP, getSelectedEmpIds().join(',')); }
function buildEmpFilter(employees){
  const cont = document.getElementById('empFilter');
  cont.innerHTML = '';
  const saved = (localStorage.getItem(LS_EMP) || '').split(',').filter(Boolean);

  employees.forEach(e=>{
    const id = String(e.id);
    const chip = document.createElement('label'); chip.className='chip';

    const cb = document.createElement('input');
    cb.type='checkbox'; cb.value = id;
    cb.checked = saved.length ? saved.includes(id) : true;
    cb.addEventListener('change', ()=>{ persistEmpSelection(); renderTable(lastData); });

    const span = document.createElement('span'); span.textContent = e.name;
    chip.appendChild(cb); chip.appendChild(span);
    cont.appendChild(chip);
  });

  document.getElementById('empAll').onclick  = ()=>{ cont.querySelectorAll('input[type="checkbox"]').forEach(cb=>cb.checked=true);  persistEmpSelection(); renderTable(lastData); };
  document.getElementById('empNone').onclick = ()=>{ cont.querySelectorAll('input[type="checkbox"]').forEach(cb=>cb.checked=false); persistEmpSelection(); renderTable(lastData); };

  persistEmpSelection();
}

/* ===== Month navigation ===== */
function setMonthOffset(delta){
  const startEl = document.getElementById('start');
  const endEl   = document.getElementById('end');
  const d = new Date(startEl.value + 'T00:00:00'); if (isNaN(d)) return;
  d.setMonth(d.getMonth() + delta, 1);
  const y = d.getFullYear(); const m = String(d.getMonth()+1).padStart(2,'0');
  startEl.value = `${y}-${m}-01`;
  endEl.value   = new Date(y, d.getMonth()+1, 0).toISOString().slice(0,10);
  fetchData();
}

/* ===== Column slider ↔ table scroll sync ===== */
function setupColScroll(days){
  currentDays = days.slice();
  const col = document.getElementById('colScroll');
  const label = document.getElementById('colScrollLabel');
  const wrap = document.getElementById('wrap');
  dayHeadEls = Array.from(wrap.querySelectorAll('thead th.day-head'));

  col.min = 0; col.max = Math.max(0, dayHeadEls.length - 1); col.value = 0;
  label.textContent = dayHeadEls.length ? `Zi: ${ddmm(currentDays[0])}` : '';
  scrollToDay(0);

  col.oninput = (e)=> scrollToDay(parseInt(e.target.value,10)||0);
  wrap.onscroll = ()=>{
    if (rafSync) return;
    rafSync = requestAnimationFrame(()=>{
      rafSync = null;
      const idx = closestVisibleDayIndex();
      if (idx != null) { col.value = String(idx); label.textContent = `Zi: ${ddmm(currentDays[idx])}`; }
    });
  };

  document.getElementById('prevMonth').onclick = ()=> setMonthOffset(-1);
  document.getElementById('nextMonth').onclick = ()=> setMonthOffset(1);
}
function stickyRightPx(){
  const wrap = document.getElementById('wrap');
  const th = wrap.querySelector('thead th.sticky-col-3');
  const wr = wrap.getBoundingClientRect();
  const sr = th ? th.getBoundingClientRect().right : wr.left;
  return sr;
}
function scrollToDay(idx){
  const wrap = document.getElementById('wrap');
  const target = dayHeadEls[idx]; if (!wrap || !target) return;
  const sr = stickyRightPx();
  const tRect = target.getBoundingClientRect();
  wrap.scrollLeft += (tRect.left - sr);
  const label = document.getElementById('colScrollLabel');
  if (currentDays[idx]) label.textContent = `Zi: ${ddmm(currentDays[idx])}`;
}
function closestVisibleDayIndex(){
  if (!dayHeadEls.length) return 0;
  const sr = stickyRightPx(); let best = 0, bestDist = Infinity;
  dayHeadEls.forEach((el,i)=>{ const dist = Math.abs(el.getBoundingClientRect().left - sr); if (dist < bestDist){bestDist=dist; best=i;} });
  return best;
}

/* ===== Fetch & Render ===== */
async function fetchData(){
  const wrap = document.getElementById('wrap'); wrap.classList.add('loading');

  const start = document.getElementById('start').value;
  const end   = document.getElementById('end').value;
  const url   = `${window.location.pathname}?action=list&start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}`;

  try {
    const res = await fetch(url, { headers: { 'Accept':'application/json' } });
    const data = await res.json();
    if (!data.ok) { document.getElementById('wrap').innerHTML = `<div style="padding:14px;color:#b91c1c">Eroare: ${data.error || 'necunoscută'}</div>`; return; }
    if (!data.employees || data.employees.length === 0) {
      document.getElementById('wrap').innerHTML = '<div style="padding:14px;color:#374151">Nu există angajați activi. Adaugă cel puțin un angajat <b>Active</b> în <code>employees</code>.</div>'; return;
    }
    lastData = data;
    if (!filterBuilt) { buildEmpFilter(data.employees); filterBuilt = true; }
    renderTable(data);
  } catch (e) {
    document.getElementById('wrap').innerHTML = '<div style="padding:14px;color:#b91c1c">Eroare: răspuns invalid (nu e JSON) sau rețea.</div>';
  } finally { wrap.classList.remove('loading'); }
}

function renderTable(data){
  const wrap = document.getElementById('wrap');
  const days = isoDays(data.start, data.end);

  const selectedIds = getSelectedEmpIds();
  const employees = selectedIds.length ? data.employees.filter(e => selectedIds.includes(String(e.id))) : [];

  if (employees.length === 0) {
    wrap.innerHTML = `<div style="padding:14px;color:#374151">Bifează cel puțin un angajat în filtrul de mai sus.</div>`;
    setupColScroll(days);
    return;
  }

  // maps
  const mapHours = {};  for (const e of data.entries) { (mapHours[e.employee_id] ||= {})[e.work_date] = e.hours; }
  const mapPay   = {};  for (const p of (data.payments||[])) { (mapPay[p.employee_id] ||= {})[p.work_date] = parseFloat(p.amount); }
  const rate = getRate();

  let html = '<table><thead><tr>';
  html += '<th class="sticky-col col-id">Employee ID</th>';
  html += '<th class="sticky-col-2 col-name">Name</th>';
  html += '<th class="sticky-col-3 col-actions">Acțiuni</th>';
  for (const day of days) {
    const holiday = roHolidays.has(day) ? 'holiday' : '';
    const dow = new Date(day + 'T00:00:00').getDay(); // 0=Sun, 6=Sat
    const weekend = (dow === 6) ? 'sat' : (dow === 0 ? 'sun' : '');
    html += `<th class="day-head ${holiday} ${weekend}">${ddmm(day)}</th>`;
  }
  html += '<th class="total">Total</th>';
  html += '</tr></thead><tbody>';

  for (const emp of employees) {
    const eid = emp.id;

    /* ===== RÂND ORE ===== */
    html += '<tr class="hours-row">';
    html += `<td class="sticky-col col-id">${String(eid)}</td>`;
    html += `<td class="sticky-col-2 col-name">${String(emp.name)}</td>`;
    html += `<td class="sticky-col-3 col-actions row-actions">
      <button type="button" class="btn-row" data-act="fill7">+7</button>
      <button type="button" class="btn-row" data-act="clear">×</button>
    </td>`;
    let rowTotalHours = 0;
    for (const day of days) {
      const raw = (mapHours[eid] && mapHours[eid][day] != null) ? mapHours[eid][day] : '';
      const display = raw !== '' ? toFixedTrim(parseFloat(raw)) : '';
      const isHoliday = roHolidays.has(day) ? 'holiday' : '';
      html += `<td class="cell ${isHoliday}">
        <input class="attendance" data-emp="${String(eid)}" data-date="${day}" type="number"
          min="0" max="24" step="0.25" value="${display}"
          inputmode="decimal" aria-label="Ore ${String(emp.name)}, ${ddmm(day)}">
      </td>`;
      if (display !== '') rowTotalHours += parseFloat(display);
    }
    html += `<td class="total"><span class="row-total-hours">${toFixedTrim(rowTotalHours)}</span></td>`;
    html += '</tr>';

    /* ===== RÂND SUME ===== */
    html += '<tr class="amount-row">';
    html += `<td class="sticky-col col-id"></td>`;
    html += `<td class="sticky-col-2 col-name amount-label">Sume de plată</td>`;
    html += `<td class="sticky-col-3 col-actions"></td>`;
    let rowTotalAmount = 0;
    for (const day of days) {
      const hours = (mapHours[eid] && mapHours[eid][day] != null) ? parseFloat(mapHours[eid][day]) : '';
      const manual = (mapPay[eid] && mapPay[eid][day] != null);
      const autoVal = (!manual && hours !== '' && !Number.isNaN(hours)) ? (hours * rate) : '';
      const showVal = manual ? toFixedTrim(mapPay[eid][day]) : (autoVal===''?'':toFixedTrim(autoVal));
      html += `<td class="cell">
        <input class="amount" data-emp="${String(eid)}" data-date="${day}" data-auto="${manual ? '0' : '1'}"
          type="number" step="0.01" min="0" value="${showVal}">
      </td>`;
      const add = showVal === '' ? 0 : parseFloat(showVal); rowTotalAmount += add;
    }
    html += `<td class="total"><span class="row-total-amount">${toFixedTrim(rowTotalAmount)}</span></td>`;
    html += '</tr>';
  }

  html += '</tbody></table>';
  wrap.innerHTML = html;

  // Slider/scroll init
  setupColScroll(days);

  // Listeners ore
  document.querySelectorAll('td.cell input.attendance').forEach(inp=>{
    colorCell(inp.closest('td'), inp.value);
    inp.addEventListener('input', async (e)=>{
      const fixed = clampHours(e.target.value); if (fixed !== e.target.value) e.target.value = fixed;
      colorCell(e.target.closest('td'), e.target.value);
      recalcRowTotals(e.target.closest('tr'));
      updateLinkedAmountCell(e.target);
      await saveHours(e.target);
    });
  });

  // Listeners sume
  document.querySelectorAll('td.cell input.amount').forEach(inp=>{
    inp.addEventListener('input', async (e)=>{
      const fixed = clampMoney(e.target.value); if (fixed !== e.target.value) e.target.value = fixed;
      e.target.dataset.auto = '0';
      recalcAmountRowTotal(e.target.closest('tr'));
      await saveAmount(e.target);
    });
  });

  // Acțiuni pe rând (ore)
  document.querySelectorAll('.hours-row .btn-row').forEach(btn=>{
    btn.addEventListener('click', (e)=>{
      const tr = e.target.closest('tr'); const act = e.target.dataset.act;
      if (act === 'fill7') {
        const val = prompt('Valoare pentru zilele lucrătoare (ex: 8, 7.5):','8');
        if (val==null || val==='') return;
        const parsed = parseFloat(val.replace(',','.')); if (Number.isNaN(parsed)) return alert('Valoare invalidă');
        tr.querySelectorAll('td.cell input.attendance').forEach(inp=>{
          const day = new Date(inp.dataset.date+'T00:00:00').getDay(); if (day>=1 && day<=5) { inp.value = toFixedTrim(parsed); inp.dispatchEvent(new Event('input')); }
        });
      }
      if (act === 'clear') {
        if (!confirm('Golești toate celulele acestui rând în interval?')) return;
        tr.querySelectorAll('td.cell input.attendance').forEach(inp=>{ inp.value = ''; inp.dispatchEvent(new Event('input')); });
      }
    });
  });

  // Rate init + listener
  getRate();
  document.getElementById('rate').addEventListener('input', (e)=>{
    const r = parseFloat(e.target.value) || 0; setRate(r);
    document.querySelectorAll('input.amount[data-auto="1"]').forEach(amInp=>{
      const eid = amInp.dataset.emp; const date = amInp.dataset.date;
      const hoursInp = document.querySelector(`input.attendance[data-emp="${cssEsc(eid)}"][data-date="${cssEsc(date)}"]`);
      const h = hoursInp && hoursInp.value !== '' ? parseFloat(hoursInp.value) : NaN;
      amInp.value = (!Number.isNaN(h)) ? toFixedTrim(h * r) : '';
      recalcAmountRowTotal(amInp.closest('tr'));
    });
  });
}

function recalcRowTotals(hoursTr){
  let sumH = 0;
  hoursTr.querySelectorAll('td.cell input.attendance').forEach(inp=>{ const v = parseFloat(inp.value); if (!Number.isNaN(v)) sumH += v; });
  const outH = hoursTr.querySelector('.row-total-hours'); if (outH) outH.textContent = toFixedTrim(sumH);
  const amountTr = hoursTr.nextElementSibling; if (amountTr && amountTr.classList.contains('amount-row')) recalcAmountRowTotal(amountTr);
}
function recalcAmountRowTotal(amountTr){
  let sum = 0; amountTr.querySelectorAll('td.cell input.amount').forEach(inp=>{ const v = parseFloat(inp.value); if (!Number.isNaN(v)) sum += v; });
  const out = amountTr.querySelector('.row-total-amount'); if (out) out.textContent = toFixedTrim(sum);
}
function updateLinkedAmountCell(hoursInp){
  const eid  = hoursInp.dataset.emp; const date = hoursInp.dataset.date;
  const amInp = document.querySelector(`input.amount[data-emp="${cssEsc(eid)}"][data-date="${cssEsc(date)}"]`);
  if (!amInp) return;
  if (amInp.dataset.auto === '1') {
    const r = parseFloat(document.getElementById('rate').value) || 0;
    const h = hoursInp.value === '' ? NaN : parseFloat(hoursInp.value);
    amInp.value = (!Number.isNaN(h)) ? toFixedTrim(h * r) : '';
    recalcAmountRowTotal(amInp.closest('tr'));
  }
}

/* ===== Save API calls ===== */
async function saveHours(inp){
  const fd = new FormData();
  fd.append('csrf', '<?= htmlspecialchars($_SESSION['csrf']) ?>');
  fd.append('employee_id', inp.dataset.emp);
  fd.append('work_date',   inp.dataset.date);
  fd.append('hours',       inp.value);
  const res = await fetch('?action=upsert', { method:'POST', body: fd }); const data = await res.json();
  if (!data.ok) alert('Eroare salvare ore: ' + (data.error || ''));
}
async function saveAmount(inp){
  const fd = new FormData();
  fd.append('csrf', '<?= htmlspecialchars($_SESSION['csrf']) ?>');
  fd.append('employee_id', inp.dataset.emp);
  fd.append('work_date',   inp.dataset.date);
  fd.append('amount',      inp.value);
  const res = await fetch('?action=upsert_amount', { method:'POST', body: fd }); const data = await res.json();
  if (!data.ok) alert('Eroare salvare sumă: ' + (data.error || ''));
}

/* ===== Toolbar hooks ===== */
document.getElementById('apply').addEventListener('click', fetchData);
document.getElementById('thisMonth').addEventListener('click', ()=>{
  const d = new Date(); const y = d.getFullYear(), m = String(d.getMonth()+1).padStart(2,'0');
  document.getElementById('start').value = `${y}-${m}-01`;
  document.getElementById('end').value   = new Date(y, parseInt(m), 0).toISOString().slice(0,10);
  fetchData();
});
document.getElementById('prevMonth').addEventListener('click', ()=> setMonthOffset(-1));
document.getElementById('nextMonth').addEventListener('click', ()=> setMonthOffset(1));
document.getElementById('exportCsv').addEventListener('click', ()=>{
  const start = document.getElementById('start').value;
  const end   = document.getElementById('end').value;
  window.location = `${window.location.pathname}?action=export_csv&start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}`;
});

/* ===== Init ===== */
(function(){ const v = localStorage.getItem('attendance_rate'); if(v!=null) document.getElementById('rate').value=v; })();
fetchData();
</script>
</body>
</html>
