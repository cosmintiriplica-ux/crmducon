<?php
// public/employees/create.php — controller pentru creare angajat
declare(strict_types=1);

require __DIR__ . '/../../config/db.php';
require __DIR__ . '/../../lib/helpers.php';

// Variabile transmise către view
$old = [];
$errorMessage = null;

// Dacă este POST -> procesăm formularul
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // 1) CSRF
  if (!csrf_check($_POST['csrf'] ?? null)) {
    $old = $_POST;
    $errorMessage = 'Sesiunea a expirat. Reîncarcă pagina și încearcă din nou.';
    require __DIR__ . '/../../views/employees_create.php';
    exit;
  }

  // 2) Colectare + normalizare input
  $input = [
    'full_name'  => trim($_POST['full_name'] ?? ''),
    'email'      => trim($_POST['email'] ?? ''),
    'phone'      => trim($_POST['phone'] ?? ''),
    'position'   => trim($_POST['position'] ?? ''),
    'department' => trim($_POST['department'] ?? ''),
    'hire_date'  => trim($_POST['hire_date'] ?? ''),
    'status'     => trim($_POST['status'] ?? 'Active'),
    'notes'      => trim($_POST['notes'] ?? ''),
  ];

  // 3) Validări de bază
  $errors = [];
  if ($input['full_name'] === '') $errors[] = 'Numele complet este obligatoriu.';
  if ($input['email'] === '' || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Adresa de e-mail nu este validă.';
  }
  if ($input['hire_date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['hire_date'])) {
    $errors[] = 'Data angajării trebuie să fie în format YYYY-MM-DD.';
  }

  // 4) Verificare email dublat
  if (empty($errors)) {
    $stmt = $pdo->prepare('SELECT 1 FROM employees WHERE email = ? LIMIT 1');
    $stmt->execute([$input['email']]);
    if ($stmt->fetchColumn()) {
      // Exact mesajul cerut + rămânem pe aceeași pagină
      $old = $input;
      $errorMessage = 'Această adresă de e-mail este deja înregistrată.';
      require __DIR__ . '/../../views/employees_create.php';
      exit;
    }
  }

  // 5) Dacă sunt alte erori, le afișăm într-un modal generic
  if (!empty($errors)) {
    $old = $input;
    $errorMessage = implode("\n", $errors);
    require __DIR__ . '/../../views/employees_create.php';
    exit;
  }

  // 6) Inserare în DB
  $stmt = $pdo->prepare(
    'INSERT INTO employees (full_name, email, phone, position, department, hire_date, status, notes)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
  );
  $stmt->execute([
    $input['full_name'],
    $input['email'],
    $input['phone'],
    $input['position'],
    $input['department'],
    $input['hire_date'] !== '' ? $input['hire_date'] : null,
    $input['status'] !== '' ? $input['status'] : 'Active',
    $input['notes'],
  ]);

  // 7) Redirect la listă (PRG)
  header('Location: /employees?created=1');
  exit;
}

// Dacă e GET simplu -> afișăm formularul gol
require __DIR__ . '/../../views/employees_create.php';
