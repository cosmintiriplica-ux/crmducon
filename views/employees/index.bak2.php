
<style>
  /* Ducon Employees – modern pastel theme (no font size change) */
  :root{
    --bg:#f7fafc; --card:#ffffff; --ink:#0f172a; --muted:#6b7280;
    --sky:#bae6fd; --lav:#e9d5ff; --rose:#fecdd3; --peach:#ffd6a5; --mint:#b8f2e6;
  }
  @media (prefers-color-scheme: dark){
    :root{ --bg:#0b1220; --card:#0f172a; --ink:#e5e7eb; --muted:#9aa4b2; }
  }
  /* Page background with soft gradient */
  body{
    background:
      radial-gradient(1200px 600px at 10% -10%, var(--sky) 0%, transparent 60%),
      radial-gradient(900px 500px at 110% -20%, var(--lav) 0%, transparent 60%),
      var(--bg);
    color: var(--ink);
  }
  /* Optional header container if present */
  .page-header, header.employees-header{
    display:flex;gap:12px;align-items:center;justify-content:space-between;
    padding:14px 16px;margin:0 0 14px;
    background: linear-gradient(135deg,var(--sky),transparent 60%), var(--bg);
    border:1px solid rgba(2,6,23,.06); border-radius:16px;
  }
  .page-header h1, header.employees-header h1{margin:0;font-weight:800;letter-spacing:.2px}
  /* Toolbar */
  .toolbar{display:flex;gap:8px;flex-wrap:wrap}
  .toolbar input[type=search], .toolbar select, .toolbar button, .toolbar a[role=button]{
    height:40px;border-radius:12px;border:1px solid rgba(2,6,23,.08);
    background:var(--card);color:var(--ink);padding:0 12px;
    box-shadow: 0 10px 25px rgba(2,6,23,.08);
  }
  .toolbar input[type=search]:focus,.toolbar select:focus{outline:none;box-shadow:0 0 0 4px rgba(14,165,233,.25)}
  /* Table as carded rows */
  table{width:100%;border-collapse:separate;border-spacing:0 8px}
  thead th{color:var(--muted);font-weight:700;text-align:left;padding:8px 10px}
  tbody td{background:var(--card);border:1px solid rgba(2,6,23,.06);border-left:none;border-right:none;padding:10px}
  tbody tr td:first-child{border-top-left-radius:14px;border-bottom-left-radius:14px;border-left:1px solid rgba(2,6,23,.06)}
  tbody tr td:last-child{border-top-right-radius:14px;border-bottom-right-radius:14px;border-right:1px solid rgba(2,6,23,.06)}
  /* Badges for status if elements use classes .status or .badge */
  .badge, .status{
    display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;
    background: rgba(2,6,23,.04); color: var(--ink); font-weight:600; border:1px solid rgba(2,6,23,.06);
  }
  /* Soft icon style */
  .ic{width:18px;height:18px;opacity:.85}
  /* Plain clickable links (no underline, theme color) */
  a{color:inherit}
  a:hover{text-decoration:underline}
  .plain-link, .row-link, .name-link{
    text-decoration:none; color:inherit; cursor:pointer;
  }
  .plain-link:hover, .row-link:hover, .name-link:hover{ text-decoration:none; opacity:.95 }
</style>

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

<style>
/* Scoped styles for Employees header box (minimal impact) */
.employees-header-box{
  margin: 10px 0 14px;
  border-radius: 16px;
  border:1px solid rgba(2,6,23,.08);
  background:
    linear-gradient(135deg, rgba(186,230,253,.8), rgba(233,213,255,.35)),
    #fff;
  box-shadow: 0 10px 25px rgba(2,6,23,.08);
  padding: 14px 16px;
}
.employees-header-box .eh-row{
  display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;
}
.employees-header-box .eh-title{
  margin:0; display:flex; align-items:center; gap:10px; font-weight:800; letter-spacing:.2px;
}
.employees-header-box .eh-title .ic{ width:20px; height:20px; opacity:.9 }
.employees-header-box .eh-toolbar{
  display:flex; gap:8px; flex-wrap:wrap;
  background:#ffffffaa; padding:8px; border-radius:12px; border:1px solid rgba(2,6,23,.06);
}
.eh-toolbar input[type=search], .eh-toolbar select, .eh-toolbar button, .eh-toolbar a[role=button]{
  height:40px; border-radius:12px; border:1px solid rgba(2,6,23,.08);
  background:#fff; padding:0 12px; color:inherit;
}
.eh-toolbar input[type=search]:focus, .eh-toolbar select:focus{
  outline:none; box-shadow:0 0 0 4px rgba(14,165,233,.25);
}
.eh-toolbar a[role=button]{ display:inline-flex; align-items:center; gap:8px; text-decoration:none; font-weight:700 }
</style>


<!-- Employees Header (rounded, gradient, consistent with Projects) -->
<div class="employees-header-box" role="region" aria-label="Filtre angajați">
  <div class="eh-row">
    <h1 class="eh-title">
      <!-- users icon -->
      <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
        <circle cx="9" cy="7" r="4"/>
        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
      </svg>
      Angajați Ducon
    </h1>
    <div class="eh-toolbar">
      <form method="get" action="/employees" style="display:flex; gap:8px; flex-wrap:wrap;">
        <input type="search" name="q" placeholder="Caută angajați, email, rol…" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Caută">
        <select name="status" aria-label="Status">
          <option value="">— Toate statusurile —</option>
          <?php foreach(['active'=>'Activ','inactive'=>'Inactiv','on_leave'=>'Concediu'] as $k=>$v): ?>
            <option value="<?= $k ?>" <?= (($_GET['status'] ?? '')===$k)?'selected':''; ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit">Aplică filtre</button>
      </form>
      <a href="/employees/create" role="button" title="Adaugă angajat">
        <!-- plus icon -->
        <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Adaugă angajat
      </a>
    </div>
  </div>
</div>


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
