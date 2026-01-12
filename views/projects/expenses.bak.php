<?php
/**
 * View: projects/expenses.php
 * Vars: $projectId, $expenses
 */
?>
<section class="tab-inner">
  <article class="card">
    <header style="display:flex;justify-content:space-between;align-items:center;">
      <h2>Cheltuieli proiect</h2>
    </header>

    <table role="grid" id="expensesTable" data-project-id="<?= (int)$projectId ?>">
      <thead>
        <tr><th>Doc</th><th>Detalii</th><th>Suma</th><th>Data</th><th>Actiuni</th></tr>
      </thead>
      <tbody>
      <?php foreach (($expenses ?? []) as $exp): ?>
        <tr data-id="<?= (int)$exp['id'] ?>">
          <td><?= htmlspecialchars($exp['doc_no'] ?? '') ?></td>
          <td><?= htmlspecialchars($exp['details'] ?? '') ?></td>
          <td><?= number_format((float)($exp['amount'] ?? 0), 2) ?></td>
          <td><?= htmlspecialchars($exp['expense_date'] ?? '') ?></td>
          <td>
            <button class="btn-edit" data-id="<?= (int)$exp['id'] ?>">Editeaza</button>
            <button class="btn-del"  data-id="<?= (int)$exp['id'] ?>">Sterge</button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <hr>
    <form method="post" action="/projects/<?= (int)$projectId ?>/expenses" class="grid-4 mt8" id="addExpenseForm">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <label>Nr document <input type="text" name="doc_no" required></label>
      <label>Detalii <input type="text" name="details" required></label>
      <label>Sumă (RON) <input type="number" step="0.01" name="amount" required></label>
      <label>Data <input type="date" name="expense_date" required></label>
      <button type="submit">Adaugă</button>
    </form>
  </article>
</section>

<!-- dialog edit -->
<dialog id="dlgExpEdit">
  <form method="dialog" id="frmExpEdit" class="grid-4">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="id">
    <label>Nr document <input type="text" name="doc_no" required></label>
    <label>Detalii <input type="text" name="details" required></label>
    <label>Sumă (RON) <input type="number" step="0.01" name="amount" required></label>
    <label>Data <input type="date" name="expense_date" required></label>
    <menu style="display:flex;gap:8px;justify-content:flex-end;">
      <button value="cancel">Renunță</button>
      <button id="btnExpSave" value="default">Salvează</button>
    </menu>
  </form>
</dialog>

<script>
(function(){
  const table = document.getElementById('expensesTable');
  const pid   = table?.dataset.projectId;
  const dlg   = document.getElementById('dlgExpEdit');
  const frm   = document.getElementById('frmExpEdit');

  table?.addEventListener('click', async (e)=>{
    const id = e.target.dataset.id;
    if (e.target.classList.contains('btn-del')){
      if (!confirm('Sigur ștergi această cheltuială?')) return;
      const form = new FormData(); form.append('csrf', '<?= csrf_token() ?>');
      const res = await fetch(`/projects/${pid}/expenses/${id}/delete`, { method:'POST', body:form, headers:{'X-Requested-With':'fetch'} });
      if (!res.ok){ alert('Eroare la ștergere'); return; }
      e.target.closest('tr').remove();
      return;
    }
    if (e.target.classList.contains('btn-edit')){
      // Prefill din row
      const tr = e.target.closest('tr'); const tds = tr.querySelectorAll('td');
      frm.id.value          = id;
      frm.doc_no.value      = tds[0].textContent.trim();
      frm.details.value     = tds[1].textContent.trim();
      frm.amount.value      = parseFloat(tds[2].textContent.replace(',', '.'));
      frm.expense_date.value= tds[3].textContent.trim();
      dlg.showModal();
      return;
    }
  });
  document.getElementById('btnExpSave')?.addEventListener('click', async (ev)=>{
    ev.preventDefault();
    const id = frm.id.value;
    const data = new FormData(frm);
    const res = await fetch(`/projects/${pid}/expenses/${id}`, { method:'POST', body:data, headers:{'X-Requested-With':'fetch'} });
    if (!res.ok){ alert('Eroare la salvare'); return; }
    location.reload(); // simplu & sigur
  });
})();
</script>
