<header>
  <h1>Leads</h1>
  <a class="contrast" href="/leads/create">+ Adaugă</a>
</header>

<table class="table-modern">
  <thead>
    <tr>
      <th>#</th>
      <th>Titlu</th>
      <th>Contact</th>
      <th>Email</th>
      <th>Telefon</th>
      <th>Sursă</th>
      <th>Status</th>
      <th>Acțiuni</th>
    </tr>
  </thead>
  <tbody>
  <?php if (empty($leads)): ?>
    <tr>
      <td colspan="8">Nu există leads înregistrate.</td>
    </tr>
  <?php else: ?>
    <?php foreach ($leads as $lead): ?>
      <tr>
        <td><?= (int)$lead['id'] ?></td>
        <td><?= e($lead['title']) ?></td>
        <td><?= e($lead['contact_name'] ?: '') ?></td>
        <td><?= e($lead['contact_email'] ?: '') ?></td>
        <td><?= e($lead['contact_phone'] ?: '') ?></td>
        <td><?= e($lead['source'] ?: '') ?></td>
        <td>
          <?php $st = $lead['status'] ?: 'New'; ?>
          <span class="lead-badge lead-<?= str_replace(' ','-',$st) ?>">
            <?= e($st) ?>
          </span>
        </td>
        <td class="table-actions">
          <a href="/leads/<?= (int)$lead['id'] ?>/edit">Edit</a>

          <?php if (in_array('admin', $_SESSION['user']['roles'] ?? [])): ?>
          <form method="post" action="/leads/<?= (int)$lead['id'] ?>/delete" style="display:inline"
                onsubmit="return confirm('Sigur ștergi lead-ul?')">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <button type="submit" class="danger" style="border:none; border-radius:6px; padding:4px 8px; color:#fff;">Șterge</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody>
</table>
