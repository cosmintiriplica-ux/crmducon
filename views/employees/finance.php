<?php
/** @var array $data */
/** structure așteptată:
 * $data = [
 *   'total_earned' => float,
 *   'total_paid' => float,
 *   'total_adjustments' => float,
 *   'balance' => float,
 *   'per_project' => [ ['project_name'=>string, 'earned'=>float], ... ],
 *   'payments' => [ ['paid_at'=>date,'project_id'=>int|null,'amount'=>float,'method'=>string,'reference'=>string|null,'notes'=>string|null], ... ],
 *   'adjustments' => [ ['effective_date'=>date,'project_id'=>int|null,'amount'=>float,'reason'=>string|null], ... ],
 * ];
 */
?>
<header>
  <h1>Financiar angajat</h1>
</header>

<div class="grid" style="margin:16px 0;">
  <article>
    <header>Total câștigat</header>
    <strong><?= number_format((float)($data['total_earned'] ?? 0), 2) ?> RON</strong>
  </article>
  <article>
    <header>Total plătit</header>
    <strong><?= number_format((float)($data['total_paid'] ?? 0), 2) ?> RON</strong>
  </article>
  <article>
    <header>Ajustări</header>
    <strong><?= number_format((float)($data['total_adjustments'] ?? 0), 2) ?> RON</strong>
  </article>
  <article>
    <header>Sold</header>
    <strong><?= number_format((float)($data['balance'] ?? 0), 2) ?> RON</strong>
  </article>
</div>

<h3>Sold pe proiecte</h3>
<table class="table-modern">
  <thead>
    <tr><th>Proiect</th><th>Câștigat (aprobat)</th></tr>
  </thead>
  <tbody>
  <?php if (!empty($data['per_project'])): ?>
    <?php foreach ($data['per_project'] as $r): ?>
      <tr>
        <td><?= e($r['project_name'] ?? ('#'.(string)($r['project_id'] ?? ''))) ?></td>
        <td><?= number_format((float)($r['earned'] ?? 0), 2) ?> RON</td>
      </tr>
    <?php endforeach; ?>
  <?php else: ?>
      <tr><td colspan="2">Nu există încă sume aprobate.</td></tr>
  <?php endif; ?>
  </tbody>
</table>

<h3 style="margin-top:24px;">Plată nouă</h3>
<form method="post" action="">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <div class="grid">
    <input type="number" name="project_id" placeholder="ID proiect (opțional)">
    <input type="number" step="0.01" name="amount" placeholder="Sumă" required>
    <input type="date" name="paid_at" required>
    <select name="method">
      <option value="bank">Transfer</option>
      <option value="cash">Cash</option>
      <option value="card">Card</option>
      <option value="other">Altul</option>
    </select>
    <input type="text" name="reference" placeholder="Referință">
    <input type="text" name="notes" placeholder="Note">
    <button type="submit">Înregistrează</button>
  </div>
</form>

<h3>Istoric plăți</h3>
<table class="table-modern">
  <thead>
    <tr><th>Data</th><th>Proiect</th><th>Sumă</th><th>Metodă</th><th>Ref</th><th>Note</th></tr>
  </thead>
  <tbody>
  <?php if (!empty($data['payments'])): ?>
    <?php foreach ($data['payments'] as $p): ?>
      <tr>
        <td><?= e($p['paid_at'] ?? '') ?></td>
        <td><?= e(isset($p['project_id']) ? (string)$p['project_id'] : '') ?></td>
        <td><?= number_format((float)($p['amount'] ?? 0), 2) ?> RON</td>
        <td><?= e($p['method'] ?? '') ?></td>
        <td><?= e($p['reference'] ?? '') ?></td>
        <td><?= e($p['notes'] ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
  <?php else: ?>
      <tr><td colspan="6">Nu există plăți înregistrate.</td></tr>
  <?php endif; ?>
  </tbody>
</table>

<h3>Ajustări</h3>
<table class="table-modern">
  <thead>
    <tr><th>Data</th><th>Proiect</th><th>Sumă</th><th>Motiv</th></tr>
  </thead>
  <tbody>
  <?php if (!empty($data['adjustments'])): ?>
    <?php foreach ($data['adjustments'] as $a): ?>
      <tr>
        <td><?= e($a['effective_date'] ?? '') ?></td>
        <td><?= e(isset($a['project_id']) ? (string)$a['project_id'] : '') ?></td>
        <td><?= number_format((float)($a['amount'] ?? 0), 2) ?> RON</td>
        <td><?= e($a['reason'] ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
  <?php else: ?>
      <tr><td colspan="4">Nu există ajustări.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
