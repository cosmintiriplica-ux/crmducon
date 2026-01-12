<?php
<?php
// BEGIN added: fetch project-specific rates (server-side only, no JS)
try {
  $pdo = \src\Database::pdo();
  $stmt = $pdo->prepare('SELECT e1.employee_id, e1.pay_rate FROM employee_project_rates e1 JOIN (SELECT employee_id, MAX(valid_from) AS vf FROM employee_project_rates WHERE project_id = :pid AND valid_from <= CURDATE() GROUP BY employee_id) t ON t.employee_id = e1.employee_id AND t.vf = e1.valid_from WHERE e1.project_id = :pid');
  $stmt->execute([':pid' => (int)$project['id']]);
  $ratesByEmp = [];
  foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) { $ratesByEmp[(int)$r['employee_id']] = (float)$r['pay_rate']; }
} catch (\Throwable $e) { $ratesByEmp = []; }
// END added
?>

/** @var array $project */
/** @var array $employees */   // angajați alocați în proiect
/** @var array $grid */        // $grid[employee_id][Y-m-d] = total ore
/** @var string $month */      // YYYY-MM
/** @var string $firstDay */
/** @var string $lastDay */
/** @var int    $daysInMonth */

$y  = (int)substr($month, 0, 4);
$m  = (int)substr($month, 5, 2);
$prev = date('Y-m', strtotime("$firstDay -1 month"));
$next = date('Y-m', strtotime("$firstDay +1 month"));

function isWeekend($y, $m, $d) {
    $w = (int)date('N', strtotime(sprintf('%04d-%02d-%02d', $y, $m, $d))); // 6-7 = weekend
    return $w >= 6;
}
?>
<style>
  .page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
  .page-header h1{margin:0;font-weight:700}
  .muted{opacity:.75}
  .card{background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:14px;padding:16px;box-shadow:0 6px 18px rgba(0,0,0,.06)}
  .toolbar{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
  .month-nav{display:flex;gap:6px;align-items:center}
  .sheet{overflow:auto}
  table.att{border-collapse:separate;border-spacing:0;width:100%;min-width:860px}
  table.att th, table.att td{padding:8px 10px; text-align:center; border-bottom:1px solid #eef0f6}
  table.att thead th{position:sticky; top:0; background:#fbfcff; z-index:2}
  table.att th.emp, table.att td.emp{text-align:left; position:sticky; left:0; background:#fff; z-index:3; box-shadow: 8px 0 12px -10px rgba(0,0,0,.12)}
  table.att td.weekend, table.att th.weekend { background: #fafbff }
  table.att td.today{outline:2px solid #4c6fff}
  .pill{display:inline-block;padding:4px 10px;border-radius:999px;border:1px solid #e4e8f1;background:#f5f7fb;font-size:.85rem}
  .legend{display:flex;gap:10px;flex-wrap:wrap}
  .tiny{font-size:.85rem}
  .right{display:flex;gap:8px;justify-content:flex-end}
  .add-form{display:grid;grid-template-columns: 1.4fr 1fr 1fr 1fr; gap:10px}
  @media(max-width:900px){ .add-form{grid-template-columns:1fr} }
</style>
<!-- BEGIN: Financial rows styles (inserted) -->
<style>
  .hidden{ display:none !important; }
  tr.financial-row td { background:#fff7ed; }
  tr.financial-row td.emp { font-weight:600; text-align:left; position:sticky; left:0; background:#fff7ed; z-index:2; }
  td.fin-cell[contenteditable="true"]{ cursor:text; outline: none; min-width:68px; }
  td.fin-cell.overridden { box-shadow: inset 0 -2px 0 0 rgba(250, 204, 21, .8); }
  input.rate-input{ width:110px; text-align:right; }
</style>
<!-- END: Financial rows styles -->

<div class="page-header">
  <div>
    <a href="/projects/<?= (int)$project['id'] ?>" class="muted" style="text-decoration:none;">⟵ Înapoi la proiect</a>
    <h1>Fișă prezență — <?= e($project['name']) ?></h1>
    <div class="muted">
      <small>Proiect #<?= (int)$project['id'] ?> • Lună: <?= date('m.Y', strtotime($firstDay)) ?></small>
    </div>
  </div>
  <div class="toolbar">
    <div class="month-nav">
      <a role="button" class="secondary" href="/projects/<?= (int)$project['id'] ?>/attendance?month=<?= $prev ?>">◀ <?= date('m.Y', strtotime($prev.'-01')) ?></a>
      <strong><?= date('F Y', strtotime($firstDay)) ?></strong>
      <a role="button" class="secondary" href="/projects/<?= (int)$project['id'] ?>/attendance?month=<?= $next ?>"><?= date('m.Y', strtotime($next.'-01')) ?> ▶</a>
    </div>
    <a role="button" href="/projects/<?= (int)$project['id'] ?>/attendance?month=<?= date('Y-m') ?>">Luna curentă</a>
  </div>
</div>

<article class="card" style="margin-bottom:14px;">
  <div <!-- BEGIN: Financial toggle (inserted) -->
<div class="hstack mt8 mb8" id="financialToggleContainer" style="display:flex;align-items:center;gap:12px;">
  <label class="pill" style="display:inline-flex;align-items:center;gap:8px;margin:0;">
    <input id="toggleFinancial" type="checkbox">
    Afișează rândurile financiare
  </label>
  <small class="muted">„Tarif (RON)” + sume/zi (editabile manual)</small>
</div>
<!-- END: Financial toggle -->
<div class="legend">
    <span class="pill">Weekend evidențiat</span>
    <span class="pill">Total/zi și Total/angajat</span>
    <span class="pill">Adaugă pontaj rapid mai jos</span>
  </div>
</article>

<!-- Adăugare rapidă pontaj (folosește /projects/{id}/timesheets) -->
<article class="card" style="margin-bottom:14px;">
  <form method="post" action="/projects/<?= (int)$project['id'] ?>/timesheets" class="add-form">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <label>Angajat
      <select name="employee_id" required>
        <?php foreach ($employees as $e): ?>
          <option value="<?= (int)$e['employee_id'] ?>"><?= e($e['employee_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Data (dd.mm.yyyy)
      <input type="text" name="work_date" placeholder="zz.ll.aaaa" required>
    </label>
    <label>Ore
      <input type="number" name="hours" step="0.25" value="8">
    </label>
    <div class="right">
      <button type="submit">Adaugă pontaj</button>
    </div>
    <input type="hidden" name="overtime_hours" value="0">
    <input type="hidden" name="task" value="Prezență">
    <input type="hidden" name="status" value="submitted">
  </form>
  <p class="tiny muted" style="margin-top:6px;">* Data poate fi <strong>dd.mm.yyyy</strong>; serverul convertește automat.</p>
</article>

<div class="card sheet">
  
<form method="POST" action="/projects/<?= (int)$project['id'] ?>/rates">
<input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
<table class="att">
    <thead>
      <tr>
        <th class="emp">Angajat</th>
        <?php
        $today = date('Y-m-d');
        for ($d = 1; $d <= $daysInMonth; $d++):
            $iso = sprintf('%04d-%02d-%02d', $y, $m, $d);
            $wkend = isWeekend($y,$m,$d) ? 'weekend' : '';
            $isToday = ($iso === $today) ? 'today' : '';
        ?>
          <th class="<?= $wkend ?> <?= $isToday ?>"><?= $d ?></th>
        <?php endfor; ?>
        <th>Total</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $dayTotals = array_fill(1, $daysInMonth, 0.0);
      foreach ($employees as $e):
          $eid = (int)$e['employee_id'];
          $rowTotal = 0.0;
      ?>
      <tr>
        <td class="emp"><?= e($e['employee_name']) ?></td>
        <?php for ($d = 1; $d <= $daysInMonth; $d++):
            $iso = sprintf('%04d-%02d-%02d', $y, $m, $d);
            $val = isset($grid[$eid][$iso]) ? (float)$grid[$eid][$iso] : 0.0;
            $rowTotal += $val;
            $dayTotals[$d] += $val;
            $cls = isWeekend($y,$m,$d) ? 'weekend' : '';
        ?>
          <td class="<?= $cls ?>"><?= $val > 0 ? number_format($val, 2) : '—' ?></td>
        <?php endfor; ?>
        <td><strong><?= number_format($rowTotal, 2) ?></strong></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr>
        <th class="emp">Total/zi</th>
        <?php for ($d = 1; $d <= $daysInMonth; $d++): ?>
          <th><?= number_format((float)$dayTotals[$d], 2) ?></th>
        <?php endfor; ?>
        <th><!-- total general la nevoie --></th>
      </tr>
    </tfoot>
  </table>
<div style="margin-top:10px;"><button type="submit" class="btn primary">Salvează tarife</button></div>
</form>

</div>

<!-- BEGIN: Financial rows script (inserted) -->
<script>
(function(){
  const table = document.getElementById('attTable');
  if (!table) return;

  const projectId = table.dataset.projectId || '';
  const csrf = table.dataset.csrf || '';

  // Preferință vizibilitate per proiect
  const LS_KEY = `ducon:${projectId}:showFinancial`;
  const toggle = document.getElementById('toggleFinancial');
  if (toggle) {
    const saved = localStorage.getItem(LS_KEY);
    toggle.checked = saved === '1';
    toggle.addEventListener('change', () => {
      localStorage.setItem(LS_KEY, toggle.checked ? '1' : '0');
      document.querySelectorAll('tr.financial-row').forEach(tr=>{
        tr.classList.toggle('hidden', !toggle.checked);
      });
    });
  }

  const toNum = v => {
    if (v==null) return 0;
    const n = parseFloat(String(v).replace(',', '.'));
    return isNaN(n) ? 0 : n;
  };
  const fmt2 = n => (Math.round(n*100)/100).toFixed(2);

  function collectDayCells(row){
    const cells = [];
    row.querySelectorAll('td').forEach(td=>{
      const inp = td.querySelector('input[data-date]');
      if (!inp) return;
      cells.push({td, date: inp.dataset.date, input: inp});
    });
    return cells;
  }

  function buildFinancialRow(employeeRow){
    const empId = employeeRow.dataset.employeeId;
    if (!empId) return null;

    const fin = document.createElement('tr');
    fin.className = 'financial-row hidden';
    fin.dataset.employeeId = empId;

    const first = document.createElement('td');
    first.className = 'emp';
    first.innerHTML = `
      <div style="display:flex;align-items:center;gap:8px;justify-content:space-between;">
        <span>Rand financiar</span>
        <label style="display:flex;align-items:center;gap:6px;">
          <span>Tarif (RON)</span>
          <input class="rate-input" type="number" step="0.01" min="0" inputmode="decimal" name="rate[<?php $__eid = isset($emp['id']) ? (int)$emp['id'] : (isset($employee['id']) ? (int)$employee['id'] : 0); echo $__eid; ?>]" value="<?php $r = $ratesByEmp[$__eid] ?? null; echo $r !== null ? number_format((float)$r, 2, '.', '') : ''; ?>">">
        </label>
      </div>
    `;
    fin.appendChild(first);

    const cells = collectDayCells(employeeRow);
    cells.forEach(({date})=>{
      const td = document.createElement('td');
      td.className = 'fin-cell';
      td.dataset.date = date;
      td.contentEditable = 'true';
      td.title = 'Click pentru override manual';
      td.textContent = '';
      fin.appendChild(td);
    });

    const totalTd = document.createElement('td');
    totalTd.className = 'row-total';
    totalTd.dataset.finRowTotal = '1';
    totalTd.textContent = '0.00';
    fin.appendChild(totalTd);

    employeeRow.parentNode.insertBefore(fin, employeeRow.nextSibling);
    return fin;
  }

  function recalcRowAmounts(employeeRow, finRow){
    const rateInput = finRow.querySelector('.rate-input');
    const rate = toNum(rateInput.value);
    let sum = 0;

    const dayPairs = collectDayCells(employeeRow);
    const finCells = finRow.querySelectorAll('td.fin-cell');
    dayPairs.forEach((pair, idx)=>{
      const hours = toNum(pair.input.value);
      if (!finCells[idx]) return;
      const cell = finCells[idx];
      if (!cell.classList.contains('overridden')) {
        const amt = hours * rate;
        cell.textContent = (hours>0 && rate>0) ? fmt2(amt) : '';
      }
    });

    finRow.querySelectorAll('td.fin-cell').forEach(td=>{
      const a = toNum(td.textContent);
      if (a>0) sum += a;
    });
    const total = finRow.querySelector('[data-fin-row-total]');
    if (total) total.textContent = fmt2(sum);
  }

  async function postRate(empId, rate){
    try{
      const form = new FormData();
      form.append('csrf', csrf);
      form.append('employee_id', empId);
      form.append('pay_rate', String(rate));
      const res = await fetch(`/projects/${projectId}/attendance/rate`, {
        method:'POST', body:form, headers:{'X-CSRF-Token': csrf}
      });
      if(!res.ok) throw new Error('HTTP '+res.status);
      await res.text(); // ignore payload
    }catch(e){ console.warn('rate save failed', e); }
  }

  async function postDailyOverride(empId, dateIso, amount){
    try{
      const form = new FormData();
      form.append('csrf', csrf);
      form.append('employee_id', empId);
      form.append('work_date', dateIso);
      form.append('amount', String(amount));
      form.append('is_manual_override', '1');
      const res = await fetch(`/projects/${projectId}/attendance/daily`, {
        method:'POST', body:form, headers:{'X-CSRF-Token': csrf}
      });
      if(!res.ok) throw new Error('HTTP '+res.status);
      await res.text();
    }catch(e){ console.warn('daily save failed', e); }
  }

  const empRows = table.querySelectorAll('tbody tr[data-employee-id]');
  empRows.forEach(empRow=>{
    const fin = buildFinancialRow(empRow);
    if (!fin) return;

    if (toggle && toggle.checked) fin.classList.remove('hidden');

    empRow.querySelectorAll('input.cell-input').forEach(inp=>{
      ['change','blur','keyup'].forEach(ev=>{
        inp.addEventListener(ev, ()=> recalcRowAmounts(empRow, fin));
      });
    });

    const rateInput = fin.querySelector('.rate-input');
    rateInput.addEventListener('change', async ()=>{
      const rate = toNum(rateInput.value);
      recalcRowAmounts(empRow, fin);
      await postRate(empRow.dataset.employeeId, rate);
    });

    fin.querySelectorAll('td.fin-cell').forEach(cell=>{
      cell.addEventListener('focus', ()=> { cell.dataset.prev = cell.textContent.trim(); });
      cell.addEventListener('blur', async ()=>{
        const before = cell.dataset.prev || '';
        const after = cell.textContent.trim();
        if (after !== before) {
          cell.classList.toggle('overridden', after !== '');
          const empId = empRow.dataset.employeeId;
          await postDailyOverride(empId, cell.dataset.date, toNum(after));
          let s = 0; fin.querySelectorAll('td.fin-cell').forEach(c=>{ s += toNum(c.textContent); });
          const total = fin.querySelector('[data-fin-row-total]');
          if (total) total.textContent = fmt2(s);
        }
      });
      cell.addEventListener('keydown', (e)=>{ if(e.key==='Enter'){ e.preventDefault(); cell.blur(); } });
    });

    recalcRowAmounts(empRow, fin);
  });

  if (toggle) {
    document.querySelectorAll('tr.financial-row').forEach(tr=>{
      tr.classList.toggle('hidden', !toggle.checked);
    });
  }
})();
</script>
<!-- END: Financial rows script -->
