<?php /** @var array $projects */ ?>
<style>
  /* App-like font: Inter (weights: 400/500/700) */
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap');
  :root{
    --bg:#f7fafc; --card:#ffffff; --ink:#0f172a; --muted:#6b7280;
    --mint:#b8f2e6; --peach:#ffd6a5; --lav:#e9d5ff; --sky:#bae6fd; --rose:#fecdd3;
  }
  @media (prefers-color-scheme: dark){
    :root{ --bg:#0b1220; --card:#0f172a; --ink:#e5e7eb; --muted:#9aa4b2; }
  }
  /* Global app-like typography */
  html, body {
    font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Ubuntu, Cantarell, 'Noto Sans', Helvetica, Arial, 'Apple Color Emoji', 'Segoe UI Emoji';
    font-size: 15.5px;
    line-height: 1.6;
    letter-spacing: 0.1px;
    color: var(--ink);
    background: var(--bg);
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
  }
  .page-header{
    display:flex;align-items:center;justify-content:space-between;margin:0 0 14px;
    background: linear-gradient(135deg,var(--sky),transparent 60%), var(--bg);
    padding:16px 18px;border-radius:18px;border:1px solid rgba(2,6,23,.06);
  }
  .page-header h1{margin:0;font-weight:800;display:flex;gap:10px;align-items:center;letter-spacing:.2px}
  .page-header h1 .ic{width:22px;height:22px;opacity:.85}
  .toolbar{display:flex;gap:10px;flex-wrap:wrap}
  .toolbar input[type=search], .toolbar select, .toolbar button, .toolbar a[role=button]{
    height:42px;border-radius:12px;border:1px solid rgba(2,6,23,.08);background:var(--card);color:var(--ink);padding:0 12px;
    font-size: 14.75px;
  }
  .toolbar input[type=search]:focus,.toolbar select:focus{outline:none;box-shadow:0 0 0 4px rgba(14,165,233,.25)}
  .toolbar a[role=button]{display:inline-flex;align-items:center;gap:8px;text-decoration:none;font-weight:600}
  .table-modern{width:100%;border-collapse:separate;border-spacing:0 8px}
  .table-modern th{color:var(--muted);font-weight:700;text-align:left;padding:10px 12px;font-size:13.75px;letter-spacing:.2px}
  .table-modern td{background:var(--card);border:1px solid rgba(2,6,23,.06);border-left:none;border-right:none;padding:12px;font-size:14.75px}
  .table-modern tr td:first-child{border-top-left-radius:14px;border-bottom-left-radius:14px;border-left:1px solid rgba(2,6,23,.06)}
  .table-modern tr td:last-child{border-top-right-radius:14px;border-bottom-right-radius:14px;border-right:1px solid rgba(2,6,23,.06)}
  .status-badge{
    --dot:#9ca3af; --bg:#f3f4f6;
    padding:5px 11px;border:1px solid #e4e8f1;border-radius:999px;background:var(--bg);font-size:.86rem;display:inline-flex;align-items:center;gap:7px;
    font-weight:600;
  }
  .status-badge .dot{width:9px;height:9px;border-radius:999px;background:var(--dot)}
  /* Culori dinamice după status (pastel) */
  .status-badge[data-status="active"]{ --dot:#22c55e; --bg:#b8f2e6; }
  .status-badge[data-status="on_hold"]{ --dot:#facc15; --bg:#ffd6a5; }
  .status-badge[data-status="completed"]{ --dot:#38bdf8; --bg:#bae6fd; }
  .status-badge[data-status="cancelled"]{ --dot:#ef4444; --bg:#fecdd3; }
  .muted{color:var(--muted)}
  /* App-like link weight */
  a{color:inherit}
  a:hover{text-decoration:underline}

  /* Name (Proiect) as normal text, still clickable */
  .name-link{
    font-size:16px;
    font-weight:700;
    text-decoration:none !important;
    color: inherit;
    cursor: pointer;
  }
  .name-link:hover{ text-decoration:none; opacity:.95 }
  /* Row action: Detalii as plain text link */
  .row-link{
    text-decoration:none !important;
    color: inherit;
    cursor: pointer;
    font-weight:600;
  }
  .row-link:hover{ text-decoration:none; opacity:.95 }

</style>

<div class="page-header">
  <h1 title="Lista proiectelor">
    <!-- grid icon -->
    <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
    Proiecte Ducon
  </h1>
  <div class="toolbar">
    <form method="get" action="/projects" style="display:flex;gap:10px;">
      <input type="search" name="q" placeholder="Caută proiecte, clienți, coduri…" value="<?= e($_GET['q'] ?? '') ?>" title="Caută după nume, client sau cod">
      <select name="status" title="Filtrează după status">
        <option value="">— Toate statusurile —</option>
        <?php foreach(['draft'=>'Draft','active'=>'În derulare','on_hold'=>'Pauză','completed'=>'Finalizat','cancelled'=>'Anulat'] as $k=>$v): ?>
          <option value="<?= $k ?>" <?= (($_GET['status'] ?? '')===$k)?'selected':''; ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
      <button title="Aplică filtrele">Aplică filtre</button>
    </form>
    <a href="/projects/create" role="button" title="Creează un proiect nou">
      <!-- plus icon -->
      <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Adaugă proiect
    </a>
  </div>
</div>

<?php if (empty($projects)): ?>
  <p class="muted">Încă nu există proiecte. Creează primul proiect pentru a începe.</p>
<?php else: ?>
  <table class="table-modern" aria-label="Tabel proiecte">
    <thead>
      <tr>
        <th>#</th><th>Proiect</th><th>Cod</th><th>Client</th><th>Perioada</th><th>Status</th><th>Responsabil</th><th style="width:1%"></th>
      </tr>
    </thead>
    <tbody>
    <?php foreach($projects as $p): ?>
      <?php 
        $sd = !empty($p['start_date']) ? date('d.m.Y', strtotime($p['start_date'])) : '—';
        $ed = !empty($p['end_date']) ? date('d.m.Y', strtotime($p['end_date'])) : '—';
        $status = $p['status'] ?? 'draft';
        $status_label = match($status){
          'active' => 'În derulare',
          'on_hold' => 'Pauză',
          'completed' => 'Finalizat',
          'cancelled' => 'Anulat',
          default => 'Draft'
        };
      ?>
      <tr>
        <td><?= (int)$p['id'] ?></td>
        <td>
          <a href="/projects/<?= (int)$p['id'] ?>" class="name-link" title="Deschide proiectul"><?= e($p['name']) ?></a>
        </td>
        <td><?= e($p['code'] ?? '') ?></td>
        <td><?= e($p['client'] ?? '') ?></td>
        <td><?= $sd ?> — <?= $ed ?></td>
        <td>
          <span class="status-badge" data-status="<?= e($status) ?>" title="Statusul proiectului: <?= e($status_label) ?>">
            <span class="dot" aria-hidden="true"></span>
            <?= e($status_label) ?>
          </span>
        </td>
        <td><?= e($p['manager_name'] ?? '') ?></td>
        <td><a href="/projects/<?= (int)$p['id'] ?>" class="row-link" title="Deschide detalii proiect">Detalii</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>