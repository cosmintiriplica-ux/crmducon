<?php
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
</div>
