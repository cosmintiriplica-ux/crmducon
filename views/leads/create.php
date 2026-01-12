<h2>Creare Lead</h2>
<form method="post" action="/leads/create">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <label>Titlu
    <input name="title" required>
  </label>
  <label>Nume contact
    <input name="contact_name">
  </label>
  <label>Email contact
    <input type="email" name="contact_email">
  </label>
  <label>Telefon
    <input name="contact_phone">
  </label>
  <label>Sursa
    <input name="source" placeholder="Facebook / Website / Telefon">
  </label>
  <label>Status
    <select name="status">
      <option>New</option>
      <option>Qualified</option>
      <option>Quoted</option>
      <option>Won</option>
      <option>Lost</option>
    </select>
  </label>
  <label>Note
    <textarea name="notes" rows="3"></textarea>
  </label>
  <button type="submit">Salvează</button>
  <a href="/leads">Renunță</a>
</form>
