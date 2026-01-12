<header>
  <h1>Angajați</h1>
  <a class="contrast" href="/employees/create">+ Adaugă</a>
</header>

<?php
// Normalizează $employees ca listă de rânduri
$rows = $employees ?? [];

// Dacă vine un singur rând (array asociativ) în loc de listă:
if (is_array($rows) && !empty($rows)) {
    $isAssoc = array_keys($rows) !== range(0, count($rows) - 1);
    if ($isAssoc && isset($rows['id'])) {
        $rows = [$rows];
    }
}
?>

<table class="table-modern">
  <thead>
    <tr>
      <th>#</th>
      <th>Nume</th>
      <th>Email</th>
      <th>Telefon</th>
      <th>Funcție</th>
      <th>Departament</th>
      <th>Status</th>
      <th>Acțiuni</th>
    </tr>
  </thead>
  <tbody>
  <?php if (empty($rows)): ?>
    <tr>
      <td colspan="8">Nu există angajați înregistrați.</td>
    </tr>
  <?php else: ?>
    <?php foreach ($rows as $i => $emp): ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($emp['full_name'] ?? '') ?></td>
        <td><?= e($emp['email'] ?? '') ?></td>
        <td><?= e($emp['phone'] ?? '') ?></td>
        <td><?= e($emp['position'] ?? '') ?></td>
        <td><?= e($emp['department'] ?? '') ?></td>
        <td>
          <?php
            $status = $emp['status'] ?? '';
            $statusClass = 'status-' . preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($status));
          ?>
          <span class="status-badge <?= $statusClass ?>">
            <?= e($status) ?>
          </span>
        </td>
        <td class="table-actions">
          <a href="/employees/<?= (int)($emp['id'] ?? 0) ?>/edit">Edit</a>
          <a href="/employees/<?= (int)($emp['id'] ?? 0) ?>/delete" class="danger"
             onclick="return confirm('Sigur ștergi acest angajat?');">Șterge</a>
        </td>
      </tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody>
</table>
