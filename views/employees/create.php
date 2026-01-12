<?php
// views/employees/create.php
declare(strict_types=1);

// Normalizează variabilele primite din controller
$errorMessage = $errorMessage ?? ($error ?? null);
$old = $old ?? ($payload ?? []);

// Pregătește mesajul pentru popup
$popupMessage = $errorMessage ? htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') : '';
?>
<!doctype html>
<html lang="ro">
<head>
  <meta charset="utf-8">
  <title>Adaugă angajat</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    /* —— Stiluri izolate pentru modal (prefix emodal-) —— */
    .emodal-overlay{
      position:fixed; inset:0; background:rgba(0,0,0,0.45);
      display:flex; align-items:center; justify-content:center; z-index:9999;
    }
    .emodal{
      background:#fff; width:min(92vw,420px); border-radius:12px; overflow:hidden;
      box-shadow:0 20px 60px rgba(0,0,0,0.25); animation:emodalIn .18s ease-out;
    }
    @keyframes emodalIn { from{ transform:translateY(8px); opacity:.5 } to{ transform:none; opacity:1 } }
    .emodal-header{
      padding:12px 16px; border-bottom:1px solid #eee; display:flex; justify-content:space-between; align-items:center;
    }
    .emodal-header h3{ margin:0; font-size:18px; }
    .emodal-x{
      background:transparent; border:none; font-size:22px; line-height:1; cursor:pointer; opacity:.7;
    }
    .emodal-x:hover{ opacity:1; }
    .emodal-body{ padding:18px; font-size:15px; line-height:1.5; white-space:pre-line; }
    .emodal-footer{ padding:12px 16px; display:flex; justify-content:flex-end; gap:8px; border-top:1px solid #eee; }
    .emodal-footer button{
      padding:8px 16px; border:none; border-radius:8px; cursor:pointer;
    }
    #emodal-ok{ background:#2563eb; color:#fff; }
    #emodal-ok:hover{ filter:brightness(0.95); }

    /* Asigură vizibilitatea butoanelor din formular */
    .form-actions .primary, .form-actions .secondary { visibility: visible; opacity: 1; }

    /* Stiluri de bază pentru pagină */
    body{ font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif; margin:24px; color:#111; }
    h1{ margin:0 0 8px; }
    header{ display:flex; align-items:center; justify-content:space-between; margin:12px 0 16px; }
    a.contrast{ text-decoration:none; color:#2563eb; }
    .form-table{ border-collapse:separate; border-spacing:0 8px; }
    .form-table th{ text-align:left; padding:6px 8px; vertical-align:top; width:220px; }
    .form-table td{ padding:6px 8px; }
    input, select, textarea{
      width:min(60ch, 90vw); max-width:100%;
      padding:10px 12px; border:1px solid #e5e7eb; border-radius:10px; font-size:14px; outline:none;
    }
    input:focus, select:focus, textarea:focus{ border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,.12); }
    .form-actions{ display:flex; gap:8px; align-items:center; margin-top:12px; }
    .form-actions .primary{
      background:#2563eb; color:#fff; border:none; border-radius:10px; padding:10px 16px; cursor:pointer;
    }
    .form-actions .secondary{
      text-decoration:none; background:#f3f4f6; color:#111; border-radius:10px; padding:10px 16px;
    }
  </style>
</head>
<body>

<h1>Angajați</h1>

<header>
  <h2>Adaugă angajat</h2>
  <a class="contrast" href="/employees">← Înapoi la listă</a>
</header>

<form method="post" action="/employees/create" novalidate>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <table class="form-table">
    <tbody>
      <tr>
        <th><label for="full_name">Nume complet</label></th>
        <td><input id="full_name" name="full_name" required
                   value="<?= e($old['full_name'] ?? '') ?>"></td>
      </tr>
      <tr>
        <th><label for="email">Email</label></th>
        <td><input id="email" type="email" name="email" required
                   value="<?= e($old['email'] ?? '') ?>"></td>
      </tr>
      <tr>
        <th><label for="phone">Telefon</label></th>
        <td><input id="phone" name="phone"
                   value="<?= e($old['phone'] ?? '') ?>"></td>
      </tr>
      <tr>
        <th><label for="position">Funcție</label></th>
        <td><input id="position" name="position"
                   value="<?= e($old['position'] ?? '') ?>"></td>
      </tr>
      <tr>
        <th><label for="department">Departament</label></th>
        <td><input id="department" name="department"
                   value="<?= e($old['department'] ?? '') ?>"></td>
      </tr>
      <tr>
        <th><label for="hire_date">Data angajării</label></th>
        <td><input id="hire_date" type="date" name="hire_date"
                   value="<?= e($old['hire_date'] ?? '') ?>"></td>
      </tr>
      <tr>
        <th><label for="status">Status</label></th>
        <td>
          <?php $cur = $old['status'] ?? 'Active'; ?>
          <select id="status" name="status">
            <option <?= ($cur === 'Active') ? 'selected' : '' ?>>Active</option>
            <option <?= ($cur === 'On Leave') ? 'selected' : '' ?>>On Leave</option>
            <option <?= ($cur === 'Inactive') ? 'selected' : '' ?>>Inactive</option>
          </select>
        </td>
      </tr>
      <tr>
        <th><label for="notes">Note</label></th>
        <td><textarea id="notes" name="notes" rows="4"><?= e($old['notes'] ?? '') ?></textarea></td>
      </tr>
    </tbody>
  </table>

  <div class="form-actions">
    <button type="submit" class="primary">Salvează</button>
    <a href="/employees" role="button" class="secondary">Renunță</a>
  </div>
</form>

<?php if (!empty($popupMessage)): ?>
<!-- Modal randat DOAR când există mesaj -->
<div id="emodal-overlay" class="emodal-overlay" aria-modal="true" role="dialog">
  <div class="emodal" role="document" aria-labelledby="emodal-title" aria-describedby="emodal-text">
    <div class="emodal-header">
      <h3 id="emodal-title">Atenție</h3>
      <button class="emodal-x" type="button" aria-label="Închide">&times;</button>
    </div>
    <div class="emodal-body">
      <p id="emodal-text"><?= $popupMessage ?></p>
    </div>
    <div class="emodal-footer">
      <button id="emodal-ok" type="button">OK</button>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if (!empty($popupMessage)): ?>
<script>
(function(){
  var overlay = document.getElementById('emodal-overlay');
  var okBtn   = document.getElementById('emodal-ok');
  var closeX  = document.querySelector('.emodal-x');

  function closeModal(){
    if (overlay) overlay.remove(); // elimină din DOM
  }

  if (okBtn)  okBtn.addEventListener('click', closeModal);
  if (closeX) closeX.addEventListener('click', closeModal);

  // Închide la Escape sau click pe fundal
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') closeModal();
  });
  if (overlay) {
    overlay.addEventListener('click', function(e){
      if (e.target === overlay) closeModal();
    });
  }

  // Focus pe OK la deschidere
  if (okBtn) okBtn.focus();
})();
</script>
<?php endif; ?>

</body>
</html>
