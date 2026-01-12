<?php
/**
 * View: projects/vehicles.php
 * Vars: $projectId, $vehicles, $employees (optional)
 */
// Ensure employees for driver select
if (!isset($employees) || !is_array($employees)) {
  try {
    $pdo = Database::pdo();
    $stmt = $pdo->query("SELECT id, full_name FROM employees WHERE status = 'active' ORDER BY full_name");
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
  } catch (Throwable $e) { $employees = []; }
}
?>
<section class="tab-inner">
  <article class="card">
    <header style="display:flex;justify-content:space-between;align-items:center;">
      <h2>Vehicule alocate</h2>
    </header>

    <table role="grid" id="vehiclesTable" data-project-id="<?= (int)$projectId ?>">
      <thead>
        <tr><th>Nr. înmatriculare</th><th>Marcă/Model</th><th>Șofer</th><th>Alocat</th><th>Acțiuni</th></tr>
      </thead>
      <tbody>
      <?php foreach (($vehicles ?? []) as $v): ?>
        <tr data-id="<?= (int)$v['id'] ?>">
          <td><?= htmlspecialchars($v['plateNo'] ?? '') ?></td>
          <td><?= htmlspecialchars($v['makeModel'] ?? '') ?></td>
          <td><?= htmlspecialchars($v['driverName'] ?? '') ?></td>
          <td><?= htmlspecialchars($v['assignedAt'] ?? '') ?></td>
          <td>
            <button class="btn-edit" data-id="<?= (int)$v['id'] ?>">Editează</button>
            <button class="btn-del"  data-id="<?= (int)$v['id'] ?>">Șterge</button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <hr>
    <form method="post" action="/projects/<?= (int)$projectId ?>/vehicles/attach" class="grid-4 mt8" id="attachVehicleForm">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <label>Nr. înmatriculare <input type="text" name="plate_no" required></label>
      <label>Marcă / Model <input type="text" name="make_model" required></label>
      <label>Șofer (angajat)
        <select name="driver_employee_id">
          <option value="">— alege șofer —</option>
          <?php foreach (($employees ?? []) as $e): ?>
            <option value="<?= (int)$e['id'] ?>"><?= htmlspecialchars($e['full_name'] ?? '') ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button type="submit">Atașează</button>
    </form>
  </article>
</section>

<!-- dialog edit vehicle -->
<dialog id="dlgVehEdit">
  <form method="dialog" id="frmVehEdit" class="grid-4">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="id">
    <label>Nr. înmatriculare <input type="text" name="plate_no" required></label>
    <label>Marcă / Model <input type="text" name="make_model" required></label>
    <label>Șofer (angajat)
      <select name="driver_employee_id">
        <option value="">— alege șofer —</option>
        <?php foreach (($employees ?? []) as $e): ?>
          <option value="<?= (int)$e['id'] ?>"><?= htmlspecialchars($e['full_name'] ?? '') ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <menu style="display:flex;gap:8px;justify-content:flex-end;">
      <button value="cancel">Renunță</button>
      <button id="btnVehSave" value="default">Salvează</button>
    </menu>
  </form>
</dialog>

<script>
(function(){
  const table = document.getElementById('vehiclesTable');
  const pid   = table?.dataset.projectId;
  const dlg   = document.getElementById('dlgVehEdit');
  const frm   = document.getElementById('frmVehEdit');

  table?.addEventListener('click', async (e)=>{
    const id = e.target.dataset.id;
    if (e.target.classList.contains('btn-del')){
      if (!confirm('Scoți vehiculul din proiect?')) return;
      const form = new FormData(); form.append('csrf', '<?= csrf_token() ?>');
      const res = await fetch(`/projects/${pid}/vehicles/${id}/detach`, { method:'POST', body:form, headers:{'X-Requested-With':'fetch'} });
      if (!res.ok){ alert('Eroare la ștergere'); return; }
      e.target.closest('tr').remove();
      return;
    }
    if (e.target.classList.contains('btn-edit')){
      const tr = e.target.closest('tr'); const tds = tr.querySelectorAll('td');
      frm.id.value      = id;
      frm.plate_no.value= tds[0].textContent.trim();
      frm.make_model.value = tds[1].textContent.trim();
      // driver preselect by text match (best-effort)
      const dname = tds[2].textContent.trim();
      if (dname){
        const opt = Array.from(frm.driver_employee_id.options).find(o => o.textContent.trim()===dname);
        if (opt) frm.driver_employee_id.value = opt.value;
      }
      dlg.showModal();
      return;
    }
  });
  document.getElementById('btnVehSave')?.addEventListener('click', async (ev)=>{
    ev.preventDefault();
    const id = frm.id.value;
    const data = new FormData(frm);
    const res = await fetch(`/projects/${pid}/vehicles/${id}`, { method:'POST', body:data, headers:{'X-Requested-With':'fetch'} });
    if (!res.ok){ alert('Eroare la salvare'); return; }
    location.reload();
  });
})();
</script>
