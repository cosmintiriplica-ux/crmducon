<?php
// make_hash.php — generator simplu de hash pentru parole (Bcrypt)

error_reporting(E_ALL);
ini_set('display_errors', '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pwd = $_POST['pwd'] ?? '';
    if (strlen($pwd) < 1) {
        $msg = "Introduce o parolă.";
    } else {
        $hash = password_hash($pwd, PASSWORD_BCRYPT);
        $msg = "Hash generat:";
    }
}
?>
<!doctype html>
<html lang="ro">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Generează hash parolă</title>
  <style>
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial;margin:2rem;}
    label,input,button,textarea{font-size:1rem}
    textarea{width:100%;height:6rem}
  </style>
</head>
<body>
  <h1>Generează hash pentru parolă (Bcrypt)</h1>
  <form method="post">
    <label>Parola:
      <input type="text" name="pwd" placeholder="ex: admin123" required>
    </label>
    <button type="submit">Generează</button>
  </form>

  <?php if (isset($msg)): ?>
    <p><strong><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></strong></p>
    <?php if (!empty($hash)): ?>
      <textarea readonly><?= htmlspecialchars($hash, ENT_QUOTES, 'UTF-8') ?></textarea>
      <p>Poți folosi acest hash în coloana <code>password</code> din tabelul <code>users</code>.</p>
    <?php endif; ?>
  <?php endif; ?>

  <hr>
  <p style="color:#a00"><strong>Securitate:</strong> după ce termini, șterge acest fișier (<code>make_hash.php</code>) de pe server.</p>
</body>
</html>
