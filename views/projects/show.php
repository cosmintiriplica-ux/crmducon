<?php
/**
 * Project Show – Pastel & Elegant UI
 *
 * Variabile necesare:
 * - $project, $employees, $timesheets, $totals, $allEmployees
 * - $month, $firstDay, $lastDay, $daysInMonth, $attGrid
 */
$sd = !empty($project['start_date']) ? date('d.m.Y', strtotime($project['start_date'])) : '—';
$ed = !empty($project['end_date']) ? date('d.m.Y', strtotime($project['end_date'])) : '—';
$y = (int)substr($month ?? date('Y-m'), 0, 4);
$m = (int)substr($month ?? date('Y-m'), 5, 2);
$prev = date('Y-m', strtotime(($firstDay ?? date('Y-m-01')).' -1 month'));
$next = date('Y-m', strtotime(($firstDay ?? date('Y-m-01')).' +1 month'));
function isWeekendLocal($y, $m, $d) {
  $w = (int)date('N', strtotime(sprintf('%04d-%02d-%02d', $y, $m, $d))); // 6=Sat, 7=Sun
  return $w >= 6;
}

?>
<style>
  :root {
    --acc: #f9a8d4; /* Roz pastel pentru accente */
    --bg: #f8fafc; /* Fundal light gri-albăstrui */
    --card-bg: #ffffff; /* Fundal card curat */
    --border: #e2e8f0; /* Bordură subtilă gri pastel */
    --text: #1e293b; /* Culoare text principal */
    --muted: #6b7280; /* Text secundar gri cald */
    --success-bg: #ecfdf5; /* Verde mentă pentru succes */
    --success-br: #6ee7b7; /* Bordură verde mentă */
    --success-fg: #047857; /* Text verde închis */
    --error-bg: #fff1f2; /* Roz pastel pentru eroare */
    --error-br: #fecdd3; /* Bordură roz pastel */
    --weekend-bg: #fefce8; /* Galben pastel pentru weekend */
    --tab-active: #f5f3ff; /* Lila pastel pentru file active */
    --tab-active-br: #ddd6fe; /* Bordură lila pastel */
    --shadow: 0 4px 12px rgba(0, 0, 0, 0.05); /* Umbră subtilă */
    --hover: #ec4899; /* Roz mai închis pentru hover */
  }

  body {
    background: var(--bg);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    color: var(--text);
    line-height: 1.6;
  }

  .page-wrap {
    display: flex;
    flex-direction: column;
    gap: 24px;
    padding: 16px;
    max-width: 1200px;
    margin: 0 auto;
  }

  .hero {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 24px;
    box-shadow: var(--shadow);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
  }

  .hero .title {
    margin: 0;
    font-size: 1.875rem;
    font-weight: 600;
  }

  .hero .meta {
    color: var(--muted);
    font-size: 0.9rem;
  }

  .status-chip {
    display: inline-flex;
    align-items: center;
    padding: 6px 14px;
    border-radius: 999px;
    background: #fdf2f8;
    border: 1px solid #fbcfe8;
    color: #be185d;
    font-weight: 500;
    font-size: 0.9rem;
  }

  .quick {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
  }

  @media (max-width: 1100px) {
    .quick {
      grid-template-columns: repeat(2, 1fr);
    }
  }

  @media (max-width: 700px) {
    .quick {
      grid-template-columns: 1fr;
    }
  }

  .card {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 24px;
    box-shadow: var(--shadow);
  }

  .card header {
    font-size: 1.125rem;
    font-weight: 600;
    margin-bottom: 12px;
  }

  .muted {
    color: var(--muted);
    font-size: 0.9rem;
  }

  .grid-3 {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 16px;
  }

  @media (max-width: 900px) {
    .grid-3 {
      grid-template-columns: 1fr;
    }
  }

  .two-col {
    display: grid;
    grid-template-columns: 1.25fr 0.75fr;
    gap: 24px;
  }

  @media (max-width: 1100px) {
    .two-col {
      grid-template-columns: 1fr;
    }
  }

  .subnav {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    position: sticky;
    top: 64px;
    z-index: 9;
    background: var(--bg);
    padding: 12px 0;
  }

  .tab {
    background: var(--card-bg);
    border: 1px solid var(--border);
    padding: 8px 16px;
    border-radius: 999px;
    text-decoration: none;
    font-weight: 500;
    color: var(--text);
    transition: all 0.2s ease;
  }

  .tab:hover {
    background: #f1f5f9;
  }

  .tab.active {
    background: var(--tab-active);
    border-color: var(--tab-active-br);
    color: #5b21b6;
  }

  .table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.9rem;
  }

  .table th,
  .table td {
    padding: 12px;
    border-bottom: 1px solid var(--border);
    text-align: left;
  }

  .table th {
    background: #f8fafc;
    position: sticky;
    top: 0;
    z-index: 1;
    font-weight: 600;
  }

  .pill {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 999px;
    border: 1px solid var(--border);
    background: #f1f5f9;
    font-size: 0.85rem;
    color: var(--text);
  }

  .sheet {
    overflow: auto;
  }

  table.att {
    border-collapse: separate;
    border-spacing: 0;
    width: 100%;
    min-width: 960px;
    font-size: 0.9rem;
  }

  table.att th,
  table.att td {
    padding: 8px;
    text-align: center;
    border-bottom: 1px solid var(--border);
  }

  table.att thead th {
    position: sticky;
    top: 0;
    background: #f8fafc;
    z-index: 2;
    font-weight: 600;
  }

  table.att th.emp,
  table.att td.emp {
    text-align: left;
    position: sticky;
    left: 0;
    min-width: 300px;
    background: var(--card-bg);
    z-index: 3;
    box-shadow: 8px 0 12px -10px rgba(0, 0, 0, 0.1);
  }

  table.att td.weekend,
  table.att th.weekend {
    background: var(--weekend-bg);
  }

  table.att td.today {
    outline: 2px solid var(--acc);
    outline-offset: -2px;
  }

  .cell-input {
    width: 65px;
    text-align: center;
    padding: 6px 8px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: #fff;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.2s ease;
  }

  .cell-input:focus {
    outline: none;
    border-color: var(--acc);
    box-shadow: 0 0 0 3px rgba(249, 168, 212, 0.1);
  }

  .cell-input.filled {
    background: var(--success-bg);
    border-color: var(--success-br);
    color: var(--success-fg);
  }

  .cell-input.error {
    background: var(--error-bg);
    border-color: var(--error-br);
  }

  .row-total,
  .day-total {
    font-weight: 600;
  }

  .legend {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 12px;
  }

  .add-form {
    display: grid;
    grid-template-columns: 1.2fr 1fr 1fr 1fr;
    gap: 16px;
  }

  @media (max-width: 900px) {
    .add-form {
      grid-template-columns: 1fr;
    }
  }

  label {
    display: block;
    font-size: 0.9rem;
    font-weight: 500;
    margin-bottom: 8px;
  }

  input[type="text"],
  input[type="number"],
  select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 0.9rem;
    color: var(--text);
    background: #fff;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
  }

  input:focus,
  select:focus {
    outline: none;
    border-color: var(--acc);
    box-shadow: 0 0 0 3px rgba(249, 168, 212, 0.1);
  }

  button,
  a[role="button"] {
    padding: 10px 16px;
    border-radius: 8px;
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  button[type="submit"],
  a[role="button"]:not(.secondary) {
    background: var(--acc);
    border: 1px solid var(--acc);
    color: #fff;
  }

  button[type="submit"]:hover,
  a[role="button"]:not(.secondary):hover {
    background: var(--hover);
    transform: translateY(-1px);
  }

  button.secondary,
  a.secondary {
    background: #fff;
    border: 1px solid var(--border);
    color: var(--text);
  }

  button.secondary:hover,
  a.secondary:hover {
    background: #f1f5f9;
    transform: translateY(-1px);
  }

  .hstack {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
  }

  .right {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
  }

  .mt8 { margin-top: 8px; }
  .mb8 { margin-bottom: 8px; }
  .mb12 { margin-bottom: 12px; }
</style>
<div class="page-wrap">

<?php
$pdo = Database::pdo();
$stmt = $pdo->prepare("SELECT id, employee_id, total_hr FROM employee_project_rates WHERE project_id = ?");
$stmt->execute([$project['id']]);
$totalHrRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalHrData = [];

foreach ($totalHrRows as $row) {
    $employeeId = $row['employee_id'];
    $recordId   = $row['id'];
    $employee_id   = $row['employee_id'];
    $totalHrArr = json_decode($row['total_hr'], true);

    $totalHrData[$employeeId] = [
        'id'   => $recordId,
        'employee_id'   => $employee_id,
        'data' => $totalHrArr
    ];
}

// echo '<pre>';
// print_r($totalHrData);
// echo '</pre>';



?>

  <!-- HERO -->
  <section class="hero">
    <div>
      <div class="hstack">
        <a href="/projects" class="muted" style="text-decoration:none;">⟵ Înapoi</a>
        <span class="pill">#<?= (int)$project['id'] ?></span>
      </div>
      <h1 class="title"><?= e($project['name'] ?? ('Proiect #'.(int)$project['id'])) ?></h1>
      <div class="meta">
        <?= e($project['code'] ?? '') ?> <?= !empty($project['client']) ? '• Client: '.e($project['client']) : '' ?>
      </div>
    </div>
    <div class="hstack">
      <span class="status-chip">
        <?= e(match ($project['status'] ?? 'draft') {
          'active' => 'Activ', 'on_hold' => 'Pauză', 'completed' => 'Finalizat', 'cancelled' => 'Anulat', default => 'Draft'
        }) ?>
      </span>
    </div>
  </form>
</section>
  <!-- QUICK METRICS -->
  <section class="quick">
    <article class="card"><header>Perioadă</header><strong><?= $sd ?> — <?= $ed ?></strong></article>
    <article class="card"><header>Echipă</header><strong><?= count($employees) ?> membri</strong></article>
    <article class="card"><header>Ore aprobate</header><strong><?= number_format((float)($totals['approved_hours'] ?? 0), 2) ?></strong></article>
    <article class="card"><header>Cost estimat</header><strong><?= number_format((float)($totals['approved_cost'] ?? 0), 2) ?> RON</strong></article>
  </section>
  <!-- SUBNAV TABS -->
  <nav class="subnav">
    <a class="tab active" data-tab="overview" href="javascript:void(0)">Overview</a>
    <a class="tab" data-tab="attendance" href="javascript:void(0)">Fișă prezență</a>
    <a class="tab" data-tab="timesheets" href="javascript:void(0)">Pontaje</a>
    <a class="tab" data-tab="expenses" href="/projects/<?= (int)$project['id'] ?>?tab=expenses">Cheltuieli</a>
    <a class="tab" data-tab="vehicles" href="/projects/<?= (int)$project['id'] ?>?tab=vehicles">Vehicule</a>
  </nav>
  <!-- CONTENT -->
  <section id="tab-overview" class="tab-panel">
    <div class="two-col">
      <!-- LEFT -->
      <div class="stack" style="display:flex;flex-direction:column;gap:24px;">
        <!-- ECHIPĂ -->
        <article class="card">
          <header style="display:flex;justify-content:space-between;align-items:center;">
            <span>Echipă proiect</span>
            <span class="pill"><?= count($employees) ?> membri</span>
          </header>
          <?php if (empty($employees)): ?>
            <p class="muted mb8">Nu sunt angajați alocați încă.</p>
          <?php else: ?>
          <table class="table">
            <thead><tr><th style="width:1%">#</th><th>Nume</th><th>Rol</th><th style="width:1%"></th></tr></thead>
            <tbody>
              <?php foreach ($employees as $e): ?>
              <tr>
                <td><?= (int)$e['employee_id'] ?></td>
                <td><?= e($e['employee_name'] ?? '') ?></td>
                <td><?= e($e['role'] ?? '') ?></td>
                <td>
                  <form method="post" action="/projects/<?= (int)$project['id'] ?>/employees/<?= (int)$e['employee_id'] ?>/remove"
                        onsubmit="return confirm('Scoți acest angajat din proiect?');" class="right">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    <button class="secondary">Șterge</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
          <details class="mt8">
            <summary><strong>+ Adaugă angajat în proiect</strong></summary>
            <form method="post" action="/projects/<?= (int)$project['id'] ?>/employees" class="grid-3 mt8">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <label>Angajat
                <select name="employee_id" required>
                  <option value="">— Selectează —</option>
                  <?php foreach ($allEmployees as $opt): ?>
                    <option value="<?= (int)$opt['id'] ?>"><?= e($opt['full_name'] ?? ('#'.$opt['id'])) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>Rol în proiect
                <input type="text" name="role" placeholder="Ex: Electrician / Șef echipă">
              </label>
              <div style="grid-column:1/-1" class="right">
                <button type="submit">Adaugă</button>
              </div>
            </form>
          </details>
        </article>
        <!-- INFO PROIECT -->
        <article class="card">
          <header>Informații proiect</header>
          <div class="muted"><small>ID:</small> <?= (int)$project['id'] ?></div>
          <div class="muted"><small>Manager:</small> <?= e($project['manager_name'] ?? '') ?></div>
          <div class="muted"><small>Client:</small> <?= e($project['client'] ?? '') ?></div>
        </article>
      </div>
      <!-- RIGHT -->
      <div class="stack" style="display:flex;flex-direction:column;gap:24px;">
        <!-- SCURT PREZENȚE (sumar) -->
        <article class="card">
          <header>Sumar prezență (luna curentă)</header>
          <div class="muted">Folosește tab-ul „Fișă prezență” pentru editare pe zile.</div>
        </article>
        <!-- NOTE / TODO -->
        <article class="card">
          <header>Note interne</header>
          <p class="muted">Poți adăuga aici detalii despre proiect, pașii următori, materiale, etc.</p>
        </article>
      </div>
    </div>
  </section>
  <!-- FIȘĂ PREZENȚĂ -->
  <section id="tab-attendance" class="tab-panel" style="display:none">
<form id="rates-form" method="POST" action="/projects/<?= (int)$project['id'] ?>/rates">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
    <article class="card">
      <header style="display:flex;justify-content:space-between;align-items:center;">
        <div class="hstack">
          <strong>Fișă prezență</strong>
          <span class="pill"><?= date('m.Y', strtotime($firstDay ?? date('Y-m-01'))) ?></span>
        </div>
        <div class="hstack">
          <a role="button" class="secondary" href="?month=<?= $prev ?>">◀ <?= date('m.Y', strtotime($prev.'-01')) ?></a>
          <a role="button" href="?month=<?= date('Y-m') ?>">Luna curentă</a>
          <a role="button" class="secondary" href="?month=<?= $next ?>"><?= date('m.Y', strtotime($next.'-01')) ?> ▶</a>
        </div>
      </header>
      <!-- ADDED (financial toggle) -->
      <div class="hstack mt8 mb8" id="financialToggleWrap">
        <label class="pill" style="display:inline-flex;align-items:center;gap:8px;">
          <input id="toggleFinancial" type="checkbox">
          Afișează rândurile financiare
        </label>
        <small class="muted">Tarif (RON) + sume/zi (editabile manual)</small>

<div class="hstack" style="gap:8px;align-items:center;margin:8px 0;"><button type="submit" form="rates-form" class="btn primary">Salvează tarife</button></div>
      </div>
      <style>
        /* ADDED (financial styles) */
        .hidden{display:none!important}
        tr.financial-row td{background:#ECFDF5;border-bottom:1px solid var(--border);height:55px}
        tr.financial-row td.emp{font-weight:600;text-align:left}
        td.fin-cell[contenteditable="true"]{cursor:text;outline:none}
        td.fin-cell.overridden{box-shadow:inset 0 -2px 0 0 rgba(250,204,21,.8)}
        .rate-input{width:80px;height:38px;text-align:right}
      </style>

      <div class="legend mb8">
        <span class="pill">Weekend evidențiat</span>
        <span class="pill">Editează direct celulele</span>
        <span class="pill">Gol = 0 (șterge pontarea)</span>
      </div>
      <div class="sheet">
        <table class="att" id="attTable" data-project-id="<?= (int)$project['id'] ?>" data-csrf="<?= csrf_token() ?>">
          <thead>
            <tr>
              <th class="emp">Angajat</th>
              <?php
              $today = date('Y-m-d');
              for ($d = 1; $d <= ($daysInMonth ?? (int)date('t')); $d++):
                $iso = sprintf('%04d-%02d-%02d', $y, $m, $d);
                $wkend = isWeekendLocal($y,$m,$d) ? 'weekend' : '';
                $isToday = ($iso === $today) ? 'today' : '';
              ?>
                <th class="<?= $wkend ?> <?= $isToday ?>"><?= $d ?></th>
              <?php endfor; ?>
              <th class="row-total">Total</th>
            </tr>
          </thead>
          <tbody>
          <?php
            $dayTotals = array_fill(1, ($daysInMonth ?? (int)date('t')), 0.0);
            foreach ($employees as $e):
              $eid = (int)$e['employee_id'];
              $rowTotal = 0.0;
          ?>
            <tr data-employee-id="<?= $eid ?>">
              <td class="emp"><?= e($e['employee_name']) ?></td>
              <?php for ($d = 1; $d <= ($daysInMonth ?? (int)date('t')); $d++):
                $iso = sprintf('%04d-%02d-%02d', $y, $m, $d);
                $val = isset($attGrid[$eid][$iso]) ? (float)$attGrid[$eid][$iso] : 0.0;
                $rowTotal += $val;
                $dayTotals[$d] += $val;
                $cls = isWeekendLocal($y,$m,$d) ? 'weekend' : '';
                $disp = $val > 0 ? number_format($val, 2, '.', '') : '';
              ?>
                <td class="<?= $cls ?>">
                  <input class="cell-input <?= $disp!==''?'filled':'' ?>"
                         type="number" step="0.25" min="0" inputmode="decimal"
                         data-date="<?= $iso ?>" value="<?= $disp ?>">
                </td>
              <?php endfor; ?>
              <td class="row-total" data-row-total><?= number_format($rowTotal, 2) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <th class="emp">Total/zi</th>
              <?php for ($d = 1; $d <= ($daysInMonth ?? (int)date('t')); $d++): ?>
                <th class="day-total" data-day-total="<?= $d ?>"><?= number_format((float)$dayTotals[$d], 2) ?></th>
              <?php endfor; ?>
              <th><!-- total general --></th>
            </tr>
          </tfoot>
        </table>
      </div>
      <p class="muted mt8"><small>* Salvare instant. Dacă apare roșu, înseamnă că nu s-a putut salva (verifică rețeaua).</small></p>
    </article>
  </section>
  <!-- PONTAJE LISTĂ -->
  <section id="tab-timesheets" class="tab-panel" style="display:none">
    <article class="card">
      <header>Pontaje</header>
      <form method="get" action="" class="grid-3 mb12">
        <input type="hidden" name="month" value="<?= e($month ?? date('Y-m')) ?>">
        <label>De la
          <input type="text" name="from" placeholder="zz.ll.aaaa"
                 value="<?= !empty($_GET['from']) ? e($_GET['from']) : '' ?>">
        </label>
        <label>Până la
          <input type="text" name="to" placeholder="zz.ll.aaaa"
                 value="<?= !empty($_GET['to']) ? e($_GET['to']) : '' ?>">
        </label>
        <label>Angajat
          <select name="employee_id">
            <option value="">— Toți —</option>
            <?php foreach ($employees as $e): ?>
              <option value="<?= (int)$e['employee_id'] ?>" <?= (isset($_GET['employee_id']) && (int)$_GET['employee_id']===(int)$e['employee_id'])?'selected':''; ?>>
                <?= e($e['employee_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="right" style="grid-column:1/-1">
          <button type="submit">Filtrează</button>
          <a href="?month=<?= e($month ?? date('Y-m')) ?>" role="button" class="secondary">Resetează</a>
        </div>
      </form>
      <table class="table">
        <thead><tr><th>Data</th><th>Angajat</th><th>Ore</th><th>Ore supl.</th><th>Task</th><th>Status</th></tr></thead>
        <tbody>
          <?php if (!empty($timesheets)): ?>
            <?php foreach ($timesheets as $t): ?>
              <tr>
                <td><?= !empty($t['work_date']) ? date('d.m.Y', strtotime($t['work_date'])) : '' ?></td>
                <td><?= e($t['employee_name'] ?? ('#'.(int)$t['employee_id'])) ?></td>
                <td><?= number_format((float)($t['hours'] ?? 0), 2) ?></td>
                <td><?= number_format((float)($t['overtime_hours'] ?? 0), 2) ?></td>
                <td><?= e($t['task'] ?? '') ?></td>
                <td><span class="pill"><?= e(ucfirst($t['status'] ?? 'submitted')) ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="6" class="muted">Nu există pontări pentru criteriile selectate.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </article>
  </section>
  <!-- CHELTUIELI -->
  <section id="tab-expenses" class="tab-panel" style="display:none"></section>
  <!-- VEHICULE -->
  <section id="tab-vehicles" class="tab-panel" style="display:none"></section>

</div>

<!-- Scriptul TĂU inițial de tab-uri (PĂSTRAT 1:1), dar făcut inert prin guard -->
<script>
(function(){
  if (window.__UNIFIED_TABS__) return; // guard: lasă controllerul unic să decidă
  // Tabs
  const tabs = document.querySelectorAll('.tab');
  const panels = {
    overview: document.getElementById('tab-overview'),
    attendance: document.getElementById('tab-attendance'),
    timesheets: document.getElementById('tab-timesheets')
  };
  tabs.forEach(t=>{
    t.addEventListener('click', ()=>{
      tabs.forEach(x=>x.classList.remove('active'));
      t.classList.add('active');
      const id = t.dataset.tab;
      Object.keys(panels).forEach(k => panels[k].style.display = (k===id?'block':'none'));
    });
  });
})();
</script>

<!-- IIFE 1: Attendance live-save (păstrat integral) -->
<script>
(function(){
  const table = document.getElementById('attTable');
  if (!table) return; // dacă nu e pe tabul de prezență, nu face nimic

  const projectId = table.dataset.projectId;
  const csrf = table.dataset.csrf;

  function parseFloatSafe(v){
    if(v===null || v===undefined) return 0;
    v = (''+v).replace(',','.');
    const n = parseFloat(v);
    return isNaN(n) ? 0 : n;
  }
  function recalcRow(row){
    let sum = 0;
    row.querySelectorAll('input.cell-input').forEach(inp=>{
      const val = parseFloatSafe(inp.value);
      if (val>0) sum += val;
    });
    const td = row.querySelector('[data-row-total]');
    if (td) td.textContent = sum.toFixed(2);
  }
  function recalcDay(colIndex){
    let total = 0;
    table.querySelectorAll('tbody tr').forEach(tr=>{
      const td = tr.children[colIndex];
      if(!td) return;
      const inp = td.querySelector('input.cell-input');
      if(!inp) return;
      const val = parseFloatSafe(inp.value);
      if(val>0) total += val;
    });
    const tfootRow = table.tFoot?.rows[0];
    if (tfootRow && tfootRow.children[colIndex]) {
      tfootRow.children[colIndex].textContent = total.toFixed(2);
    }
  }
  async function saveCell(inp){
    const tr = inp.closest('tr');
    const employeeId = tr?.dataset.employeeId;
    const dateIso = inp.dataset.date;
    const hours = parseFloatSafe(inp.value);
    inp.classList.remove('error');
    if (hours > 0) inp.classList.add('filled'); else inp.classList.remove('filled');
    try {
      const form = new FormData();
      form.append('csrf', csrf);
      form.append('employee_id', employeeId);
      form.append('date', dateIso);
      form.append('hours', hours.toString());
      const res = await fetch(`/projects/${projectId}/attendance/save`, {
        method: 'POST',
        body: form,
        headers: { 'X-CSRF-Token': csrf }
      });
      if (!res.ok) throw new Error('Save failed '+res.status);
      await res.json();
      recalcRow(tr);
      const td = inp.closest('td');
      const colIndex = Array.prototype.indexOf.call(tr.children, td);
      recalcDay(colIndex);
    } catch(e){
      inp.classList.add('error');
      console.error(e);
    }
  }
  table.querySelectorAll('input.cell-input').forEach(inp=>{
    inp.addEventListener('change', ()=> saveCell(inp));
    inp.addEventListener('blur', ()=> saveCell(inp));
    inp.addEventListener('keyup', (ev)=> { if(ev.key==='Enter') { inp.blur(); } });
  });
})();
</script>

<!-- IIFE 2: Controller unic de tab-uri (toate 5), cu partial pentru expenses/vehicles -->
<script>
window.__UNIFIED_TABS__ = true; // activează controllerul unic și dezactivează scriptul vechi
(function(){
  const panels = {
    overview:   document.getElementById('tab-overview'),
    attendance: document.getElementById('tab-attendance'),
    timesheets: document.getElementById('tab-timesheets'),
    expenses:   document.getElementById('tab-expenses'),
    vehicles:   document.getElementById('tab-vehicles'),
  };

  // Derivare sigură a projectId
  const pidEl = document.querySelector('#attTable,[data-project-id]');
  const projectId = pidEl
    ? (pidEl.dataset.projectId || pidEl.getAttribute('data-project-id'))
    : (<?= isset($project['id']) ? (int)$project['id'] : 0 ?>);

  function showTab(id){
    Object.keys(panels).forEach(k => { if (panels[k]) panels[k].style.display = (k===id?'block':'none'); });
    document.querySelectorAll('[data-tab]').forEach(a=>a.classList.toggle('active', a.dataset.tab===id));
  }

  async function loadPartial(id){
    const url = `/projects/${projectId}?tab=${id}&partial=1`;
    const res = await fetch(url, { headers: { 'X-Tab-Partial': '1', 'X-Requested-With': 'fetch' } });
    if (!res.ok) throw new Error('HTTP '+res.status);
    const html = await res.text();
    panels[id].innerHTML = html;
    // re-exec inline scripts dacă există
    panels[id].querySelectorAll('script').forEach(old=>{
      const s = document.createElement('script');
      if (old.src) s.src = old.src; else s.textContent = old.textContent;
      document.body.appendChild(s); s.remove();
    });
  }

  async function activate(id, push = true){
    if (id==='expenses' || id==='vehicles'){ await loadPartial(id); }
    showTab(id);
    if (push) history.pushState({tab:id}, '', `/projects/${projectId}?tab=${id}`);
  }

  // Interceptează click pe TOATE tab-urile (nu doar ultimele 2)
  document.addEventListener('click', (e)=>{
    const a = e.target.closest('[data-tab]');
    if (!a) return;
    const id = a.dataset.tab;
    if (!id) return;
    e.preventDefault();
    activate(id, true).catch(err=>alert('Nu am putut încărca tab-ul: '+err.message));
  }, true);

  // Init din URL sau default overview
  const init = new URLSearchParams(location.search).get('tab') || 'overview';
  if (panels[init]) { activate(init, false).catch(()=>showTab(init)); } else { showTab('overview'); }

  // Back/forward
  window.addEventListener('popstate', (e)=>{
    const id = (e.state && e.state.tab) ? e.state.tab : (new URLSearchParams(location.search).get('tab') || 'overview');
    if (panels[id]) activate(id, false).catch(()=>showTab(id));
  });
})();
</script>

<!-- Centrare conținut panouri (fără a centra textul din tabele/formuri) -->
<style>
  .tab-panel { 
    width: 100%;
    padding-left: 0;
    padding-right: 0;
    text-align: initial;
  }
  .tab-panel > .tab-inner,
  .tab-panel > .card,
  .tab-panel > article,
  .tab-panel > section,
  .tab-panel > form,
  .tab-panel > div {
    max-width: 1200px;
    margin-left: auto;
    margin-right: auto;
  }
  .tab-panel table[role="grid"],
  .tab-panel table {
    width: 100%;
  }
   table.att tbody td:not(.emp){
    height: 0px !important;
  line-height: 0px !important;
  }
  tr.financial-row td{
      height: 15px;
  }
</style>

<!-- ADDED (financial rows logic) -->
<script>
(function(){
  const table = document.getElementById('attTable');
  if (!table) return;
  const projectId = table.dataset.projectId;
  const csrf = table.dataset.csrf;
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
  const toNum = v => { const n = parseFloat(String(v??'').replace(',','.')); return isNaN(n)?0:n; };
  const fmt2 = n => (Math.round(n*100)/100).toFixed(2);
  function collectDayCells(row){
    const cells=[];
    row.querySelectorAll('td').forEach(td=>{
      const inp = td.querySelector('input[data-date]');
      if (!inp) return;
      cells.push({td, date: inp.dataset.date, input: inp});
    });
    return cells;
  }
  function buildFinancialRow(employeeRow){
    const empId = employeeRow.dataset.employeeId;
    const fin = document.createElement('tr');
    fin.className = 'financial-row hidden';
    fin.dataset.employeeId = empId;
    const first = document.createElement('td');
    first.className = 'emp';
    first.innerHTML = `<div style="display:flex;align-items:center;gap:8px;justify-content:space-between;height:23px;">
        <span>Rand financiar</span>
        <label style="display:flex;align-items:center;gap:6px;margin:0;">
          <span>Tarif (RON)</span>
          <input class="rate-input" type="number" step="0.01" min="0" inputmode="decimal"
                 data-employee-id="${empId}" placeholder="0.00">
                 <input type="hidden" name="ms_employee_id" value="${empId}">
        </label>
      </div>`;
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
    const rate = toNum(finRow.querySelector('.rate-input').value);
    const dayPairs = collectDayCells(employeeRow);
    const finCells = finRow.querySelectorAll('td.fin-cell');
    dayPairs.forEach((pair, idx)=>{
      const hours = toNum(pair.input.value);
      const cell = finCells[idx];
      if (!cell) return;
      if (!cell.classList.contains('overridden')) {
        const amt = hours * rate;
        cell.textContent = (hours>0 && rate>0) ? fmt2(amt) : '';
      }
    });
    let sum=0; finRow.querySelectorAll('td.fin-cell').forEach(td=> sum += toNum(td.textContent));
    const total = finRow.querySelector('[data-fin-row-total]');
    if (total) total.textContent = fmt2(sum);
  }
  async function postRate(empId, rate){
    const form = new FormData();
    form.append('csrf', csrf);
    form.append('employee_id', empId);
    form.append('hourly_rate', String(rate));
    const res = await fetch(`/projects/${projectId}/attendance/rate`, { method:'POST', body:form, headers:{'X-CSRF-Token': csrf} });
    if (!res.ok) throw new Error('rate save failed '+res.status);
  }
  async function postDailyOverride(empId, dateIso, amount){
    const form = new FormData();
    form.append('csrf', csrf);
    form.append('employee_id', empId);
    form.append('work_date', dateIso);
    form.append('amount', String(amount));
    form.append('is_manual_override', '1');
    const res = await fetch(`/projects/${projectId}/attendance/daily`, { method:'POST', body:form, headers:{'X-CSRF-Token': csrf} });
    if (!res.ok) throw new Error('daily save failed '+res.status);
  }
  const empRows = table.querySelectorAll('tbody tr[data-employee-id]');
  empRows.forEach(empRow=>{
    const fin = buildFinancialRow(empRow);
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
      try{ await postRate(empRow.dataset.employeeId, rate); }catch(e){ console.warn(e); }
    });
    fin.querySelectorAll('td.fin-cell').forEach(cell=>{
      cell.addEventListener('focus', ()=> { cell.dataset.prev = cell.textContent.trim(); });
      cell.addEventListener('blur', async ()=>{
        const before = cell.dataset.prev || '';
        const after = cell.textContent.trim();
        if (after !== before) {
          cell.classList.toggle('overridden', after !== '');
          try{ await postDailyOverride(empRow.dataset.employeeId, cell.dataset.date, toNum(after)); }catch(e){ console.warn(e); }
          let s=0; fin.querySelectorAll('td.fin-cell').forEach(c=> s += toNum(c.textContent));
          const total = fin.querySelector('[data-fin-row-total]');
          if (total) total.textContent = fmt2(s);
        }
      });
      cell.addEventListener('keydown', (e)=>{ if(e.key==='Enter'){ e.preventDefault(); cell.blur(); } });
    });
    recalcRowAmounts(empRow, fin);
  });
  // apply toggle visibility at init
  if (toggle) document.querySelectorAll('tr.financial-row').forEach(tr=> tr.classList.toggle('hidden', !toggle.checked));
})();
</script> 
<script>
document.addEventListener('DOMContentLoaded', function() {
  const form = document.getElementById('rates-form');
  if (form) {
    form.addEventListener('submit', function(e) {
      form.querySelectorAll('input[name^="total_hr"], input[name^="rate"]').forEach(el => el.remove());

      document.querySelectorAll('tr[data-employee-id]').forEach(row => {
        const employeeId = row.getAttribute('data-employee-id');
        const finCells = row.querySelectorAll('.fin-cell');
        const rateInput = row.querySelector('.rate-input');

        if (rateInput) {
          const rateValue = parseFloat(rateInput.value.trim()) || 0;
          const rateHidden = document.createElement('input');
          rateHidden.type = 'hidden';
          rateHidden.name = `rate[${employeeId}]`;
          rateHidden.value = rateValue.toFixed(2);
          form.appendChild(rateHidden);
        }

        finCells.forEach((cell, index) => {
          const value = parseFloat(cell.textContent.trim()) || 0;
          if (value > 0) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = `total_hr[${employeeId}][${index}]`;
            input.value = value.toFixed(2);
            form.appendChild(input);
          }
        });
      });
    });
  }
});
</script>



<script>
document.addEventListener("DOMContentLoaded", () => {
  const TotalHrData = <?= json_encode($totalHrData) ?>; 

  // Loop through all employees
  Object.entries(TotalHrData).forEach(([empId, empData]) => {
    const row = document.querySelector(`.financial-row[data-employee-id="${empId}"]`);
    if (!row || !empData.data) return;

    const data = empData.data;
    const payRate = data["pay_rate"] ?? null; // ✅ get pay_rate if exists

    // Fill cells with values
    Object.entries(data).forEach(([dayIndex, value]) => {
      if (dayIndex === "pay_rate") return; // skip pay_rate for cells
      const cells = row.querySelectorAll(".fin-cell");
      const targetCell = cells[parseInt(dayIndex) - 0]; 
      if (targetCell) {
        targetCell.textContent = value;
        targetCell.dataset.prev = value;
      }
    });

    // ✅ Auto-fill pay_rate into input
    if (payRate !== null) {
      const rateInput = row.querySelector(".rate-input");
      if (rateInput) {
        rateInput.value = parseFloat(payRate).toFixed(2);
      }
    }
  });
});
</script>

