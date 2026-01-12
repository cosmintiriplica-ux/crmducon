<?php if (!$lead): ?>
<p>Lead inexistent.</p>
<?php else: ?>
<h2>Editare Lead #<?= (int)$lead['id'] ?></h2>
<form method="post" action="/leads/<?= (int)$lead['id'] ?>/edit">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <label>Titlu
    <input name="title" value="<?= e($lead['title']) ?>" required>
  </label>
  <label>Nume contact
    <input name="contact_name" value="<?= e($lead['contact_name'] ?: '') ?>">
  </label>
  <label>Email contact
    <input type="email" name="contact_email" value="<?= e($lead['contact_email'] ?: '') ?>">
  </label>
  <label>Telefon
    <input name="contact_phone" value="<?= e($lead['contact_phone'] ?: '') ?>">
  </label>
  <label>Sursa
    <input name="source" value="<?= e($lead['source'] ?: '') ?>">
  </label>
  <label>Status
    <select name="status">
      <?php foreach (['New','Qualified','Quoted','Won','Lost'] as $s): ?>
      <option <?= $lead['status']===$s?'selected':'' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Note
    <textarea name="notes" rows="3"><?= e($lead['notes'] ?: '') ?></textarea>
  </label>
  <button type="submit">Actualizează</button>
  <a href="/leads">Înapoi</a>
</form>
<?php endif; ?>
