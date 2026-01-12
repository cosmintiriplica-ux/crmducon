<article>
  <hgroup>
    <h1>Autentificare</h1>
    <p>Introduceți datele contului</p>
  </hgroup>
  <?php if (!empty($error)): ?><mark><?= e($error) ?></mark><?php endif; ?>
  <form method="post" action="/login">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <label>Email
      <input name="email" type="email" required>
    </label>
    <label>Parolă
      <input name="password" type="password" required>
    </label>
    <button type="submit">Intră</button>
  </form>
</article>
