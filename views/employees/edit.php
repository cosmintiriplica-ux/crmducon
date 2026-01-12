<?php if (!$employee): ?>
  <p>Angajat inexistent.</p>
<?php else: ?>

<header>
  <h2>Editare angajat #<?= (int)$employee['id'] ?></h2>
  <a class="contrast" href="/employees">← Înapoi la listă</a>
</header>

<form method="post" action="/employees/<?= (int)$employee['id'] ?>/edit">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

  <table class="form-table">
    <tbody>
      <tr>
        <th><label for="full_name">Nume complet</label></th>
        <td><input id="full_name" name="full_name" value="<?= e($employee['full_name']) ?>" required></td>
      </tr>
      <tr>
        <th><label for="email">Email</label></th>
        <td><input id="email" type="email" name="email" value="<?= e($employee['email'] ?: '') ?>"></td>
      </tr>
      <tr>
        <th><label for="phone">Telefon</label></th>
        <td><input id="phone" name="phone" value="<?= e($employee['phone'] ?: '') ?>"></td>
      </tr>
      <tr>
        <th><label for="position">Funcție</label></th>
        <td><input id="position" name="position" value="<?= e($employee['position'] ?: '') ?>"></td>
      </tr>
      <tr>
        <th><label for="department">Departament</label></th>
        <td><input id="department" name="department" value="<?= e($employee['department'] ?: '') ?>"></td>
      </tr>
      <tr>
        <th><label for="hire_date">Data angajării</label></th>
        <td><input id="hire_date" type="date" name="hire_date" value="<?= e($employee['hire_date'] ?: '') ?>"></td>
      </tr>
      <tr>
        <th><label for="status">Status</label></th>
        <td>
          <select id="status" name="status">
            <?php foreach (['Active','On Leave','Inactive'] as $s): ?>
              <option <?= $employee['status']===$s?'selected':'' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </td>
      </tr>
      <tr>
        <th><label for="notes">Note</label></th>
        <td><textarea id="notes" name="notes" rows="4"><?= e($employee['notes'] ?: '') ?></textarea></td>
      </tr>
    </tbody>
  </table>

  <div class="form-actions">
    <button type="submit" class="primary">Actualizează</button>
    <a href="/employees" role="button" class="secondary">Înapoi</a>
  </div>
</form>

<?php endif; ?>
