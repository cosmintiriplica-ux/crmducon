<?php
declare(strict_types=1);

/**
 * RUTE Modul Proiecte + Prezență + Financiar Angajat (single DB)
 * Compatibil cu Auth::user() din src/Auth.php (fără requireLogin/allow).
 *
 * Instalare:
 *   1) Salvează acest fișier ca /routes_projects.php în rădăcina proiectului.
 *   2) În /index.php (original), înainte de 404, adaugă:
 *        require __DIR__ . '/routes_projects.php';
 */

// ------------------------------------
// Bootstrap minim (helpers + sesiune + dependențe)
// (le includem aici ca să nu depindem de ordinea din index.php)
// ------------------------------------
$root = __DIR__;

// Helpers (view(), redirect(), csrf_check(), e(), etc.)
if (!function_exists('view') || !function_exists('redirect') || !function_exists('csrf_check')) {
    @require_once $root . '/config/helpers.php';
}

// Auth și DB (folosesc aceleași credențiale ca aplicația)
if (!class_exists('Auth'))     { @require_once $root . '/src/Auth.php'; }
if (!class_exists('Database')) { @require_once $root . '/src/Database.php'; }

// Pornim sesiunea dacă nu e deja pornită (Auth::user() folosește $_SESSION)
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Repo-urile modulului
require_once $root . '/src/ProjectRepository.php';
require_once $root . '/src/ProjectTimesheetRepository.php';
require_once $root . '/src/EmployeeFinanceRepository.php';
require_once $root . '/src/EmployeeRateService.php';

// Dacă index-ul tău nu a setat deja $uri/$method, le normalizăm aici
$uri    = isset($uri)    ? $uri    : (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$method = isset($method) ? $method : ($_SERVER['REQUEST_METHOD'] ?? 'GET');

// ------------------------------------
// Helpers de securitate (folosesc Auth::user())
// ------------------------------------
function ensure_auth(): void {
    if (!class_exists('Auth') || !method_exists('Auth', 'user') || !Auth::user()) {
        header('Location: /login');
        exit;
    }
}

/**
 * @param array $allowed Exemple: ['admin','manager','finance']
 * Dacă vrei să forțezi roluri, decomentează apelurile din rutele de mai jos.
 */
function ensure_roles(array $allowed): void {
    $u = class_exists('Auth') && method_exists('Auth','user') ? Auth::user() : null;
    if (!$u) { header('Location: /login'); exit; }
    $roles = $u['roles'] ?? [];
    foreach ($roles as $r) {
        if (in_array($r, $allowed, true)) return;
    }
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

// ------------------------------------
// LIST /projects
// ------------------------------------
if ($method === 'GET' && $uri === '/projects') {
    ensure_auth();
    // ensure_roles(['admin','manager','staff']); // ← opțional, dacă vrei control pe roluri

    $repo = new ProjectRepository();
    $projects = $repo->all([
        'status'     => $_GET['status'] ?? null,
        'manager_id' => isset($_GET['manager_id']) ? (int)$_GET['manager_id'] : null,
        'q'          => $_GET['q'] ?? null
    ], 200, 0);

    view('projects/index', compact('projects')); exit;
}

// ------------------------------------
// SHOW /projects/{id}
// ------------------------------------
if ($method === 'GET' && preg_match('#^/projects/(\d+)$#', $uri, $m)) {
    ensure_auth();
    // ensure_roles(['admin','manager','staff']); // ← opțional

    $id     = (int)$m[1];
    $pRepo  = new ProjectRepository();
    $tsRepo = new ProjectTimesheetRepository();

    $project = $pRepo->find($id);
    if (!$project) { http_response_code(404); echo 'Project not found'; exit; }

    $employees  = $pRepo->employees($id);
    $timesheets = $tsRepo->list($id, [
        'from'        => $_GET['from'] ?? null,
        'to'          => $_GET['to'] ?? null,
        'employee_id' => $_GET['employee_id'] ?? null,
        'status'      => $_GET['status'] ?? null,
    ]);
    $totals = $tsRepo->totals($id, $_GET['from'] ?? null, $_GET['to'] ?? null);

    view('projects/show', compact('project','employees','timesheets','totals')); exit;
}

// ------------------------------------
// CREATE timesheet: POST /projects/{id}/timesheets
// ------------------------------------
if ($method === 'POST' && preg_match('#^/projects/(\d+)/timesheets$#', $uri, $m)) {
    ensure_auth();
    if (!function_exists('csrf_check') || !csrf_check($_POST['csrf'] ?? null)) {
        http_response_code(400); echo 'Bad CSRF'; exit;
    }

    $projectId = (int)$m[1];
    $tsRepo = new ProjectTimesheetRepository();

    $tsRepo->create($projectId, (int)$_POST['employee_id'], [
        'work_date'      => $_POST['work_date'],
        'hours'          => (float)($_POST['hours'] ?? 8),
        'overtime_hours' => (float)($_POST['overtime_hours'] ?? 0),
        'task'           => $_POST['task'] ?? null,
        'status'         => $_POST['status'] ?? 'submitted',
        'notes'          => $_POST['notes'] ?? null
    ]);

    redirect('/projects/'.$projectId); exit;
}

// ------------------------------------
// APPROVE timesheet: POST /timesheets/{id}/approve
// ------------------------------------
if ($method === 'POST' && preg_match('#^/timesheets/(\d+)/approve$#', $uri, $m)) {
    ensure_auth();
    if (!function_exists('csrf_check') || !csrf_check($_POST['csrf'] ?? null)) {
        http_response_code(400); echo 'Bad CSRF'; exit;
    }

    $tsRepo = new ProjectTimesheetRepository();
    $tsRepo->approve((int)$m[1]);

    redirect($_SERVER['HTTP_REFERER'] ?? '/projects'); exit;
}

// ------------------------------------
—
// EMPLOYEE finance (GET): /employees/{id}/finance
// ------------------------------------
if ($method === 'GET' && preg_match('#^/employees/(\d+)/finance$#', $uri, $m)) {
    ensure_auth();
    // ensure_roles(['admin','finance','manager']); // ← opțional

    $empId = (int)$m[1];
    $repo  = new EmployeeFinanceRepository();
    $data  = $repo->balance($empId, $_GET['from'] ?? null, $_GET['to'] ?? null);

    view('employees/finance', compact('data')); exit;
}

// ------------------------------------
// EMPLOYEE payment (POST): /employees/{id}/finance
// ------------------------------------
if ($method === 'POST' && preg_match('#^/employees/(\d+)/finance$#', $uri, $m)) {
    ensure_auth();
    // ensure_roles(['admin','finance']); // ← opțional
    if (!function_exists('csrf_check') || !csrf_check($_POST['csrf'] ?? null)) {
        http_response_code(400); echo 'Bad CSRF'; exit;
    }

    $empId = (int)$m[1];
    $stmt = Database::pdo()->prepare("INSERT INTO employee_payments
        (employee_id, project_id, amount, paid_at, method, reference, notes)
        VALUES (:eid, :pid, :amount, :paid_at, :method, :reference, :notes)");
    $stmt->execute([
        ':eid'       => $empId,
        ':pid'       => !empty($_POST['project_id']) ? (int)$_POST['project_id'] : null,
        ':amount'    => (float)$_POST['amount'],
        ':paid_at'   => $_POST['paid_at'],
        ':method'    => $_POST['method'] ?? 'bank',
        ':reference' => $_POST['reference'] ?? null,
        ':notes'     => $_POST['notes'] ?? null
    ]);

    redirect('/employees/'.$empId.'/finance'); exit;
}


// ------------------------------------
// SET hourly rate: POST /projects/{id}/attendance/rate
// ------------------------------------
if ($method === 'POST' && preg_match('#^/projects/(\d+)/attendance/rate$#', $uri, $m)) {
    ensure_auth();
    $projectId = (int)$m[1];
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    $token = $data['csrf'] ?? ($_POST['csrf'] ?? null);
    if (!function_exists('csrf_check') || !csrf_check($token)) { http_response_code(400); echo 'Bad CSRF'; exit; }
    $eid   = (int)($data['employee_id'] ?? 0);
    $rate  = (float)($data['pay_rate'] ?? 0);
    $curr  = $data['currency'] ?? 'RON';
    if ($eid<=0) { http_response_code(422); echo 'Invalid employee'; exit; }
    $vf = date('Y-m-d');
    $pdo = Database::pdo();
    $stmt = $pdo->prepare("INSERT INTO employee_project_rates (employee_id, project_id, valid_from, pay_rate, currency)
                           VALUES (:eid, :pid, :vf, :rate, :curr)");
    $stmt->execute([':eid'=>$eid, ':pid'=>$projectId, ':vf'=>$vf, ':rate'=>$rate, ':curr'=>$curr]);
    http_response_code(204); exit;
}

// ------------------------------------
// SET daily override (amount -> pay_rate): POST /projects/{id}/attendance/daily
// ------------------------------------
if ($method === 'POST' && preg_match('#^/projects/(\d+)/attendance/daily$#', $uri, $m)) {
    ensure_auth();
    $projectId = (int)$m[1];
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    $token = $data['csrf'] ?? ($_POST['csrf'] ?? null);
    if (!function_exists('csrf_check') || !csrf_check($token)) { http_response_code(400); echo 'Bad CSRF'; exit; }

    $eid   = (int)($data['employee_id'] ?? 0);
    $date  = $data['work_date'] ?? null;
    $amount= isset($data['amount']) ? (float)$data['amount'] : null;

    if ($eid<=0 || !$date) { http_response_code(422); echo 'Invalid payload'; exit; }

    $pdo = Database::pdo();
    // get total hours that day
    $st = $pdo->prepare("SELECT COALESCE(SUM(hours),0) AS h FROM project_timesheets WHERE project_id=:pid AND employee_id=:eid AND work_date=:d");
    $st->execute([':pid'=>$projectId, ':eid'=>$eid, ':d'=>$date]);
    $h = (float)($st->fetch()['h'] ?? 0);
    if ($h <= 0) { http_response_code(409); echo 'No hours on date'; exit; }

    $rate = $amount !== null ? ($amount / $h) : null;
    if ($rate === null) { http_response_code(422); echo 'Amount required'; exit; }

    $up = $pdo->prepare("UPDATE project_timesheets
                         SET pay_rate = :rate
                         WHERE project_id=:pid AND employee_id=:eid AND work_date=:d");
    $up->execute([':rate'=>$rate, ':pid'=>$projectId, ':eid'=>$eid, ':d'=>$date]);

    http_response_code(204); exit;
}

// === BEGIN: rate-per-project endpoint (server-side form save) ===
if ($method === 'POST' && preg_match('#^/projects/(\d+)/rates$#', $uri, $m)) {
    Auth::check();
    $token = $_POST['_token'] ?? $_POST['csrf'] ?? $_POST['csrf_token'] ?? null;if (!$token) { csrf_check(); }$projectId  = (int)$m[1];

    $pdo = \src\Database::pdo();
    $pdo->exec("CREATE TABLE IF NOT EXISTS employee_project_rates (
        project_id INT NOT NULL,
        employee_id INT NOT NULL,
        pay_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (project_id, employee_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    if (isset($_POST['rate']) && is_array($_POST['rate'])) {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO employee_project_rates (employee_id, project_id, valid_from, pay_rate) VALUES (:eid, :pid, CURDATE(), :rate) ON DUPLICATE KEY UPDATE pay_rate=VALUES(pay_rate), valid_to=NULL;
        foreach ($_POST['rate'] as $eid => $rval) {
            $stmt->execute([':pid'=>$projectId, ':eid'=>(int)$eid, ':rate'=>(float)$rval]);
        }
        $pdo->commit();
        header('Location: /projects/'.$projectId.'?tab=attendance&saved=1');
        exit;
    } else {
        // Single pair fallback
        $employeeId = (int)($_POST['employee_id'] ?? 0);
        $rate       = (float)($_POST['rate'] ?? 0);
        $stmt = $pdo->prepare('INSERT INTO employee_project_rates (employee_id, project_id, valid_from, pay_rate) VALUES (:eid, :pid, CURDATE(), :rate) ON DUPLICATE KEY UPDATE pay_rate=VALUES(pay_rate), valid_to=NULL;
        $stmt->execute([':pid'=>$projectId, ':eid'=>$employeeId, ':rate'=>$rate]);
        header('Location: /projects/'.$projectId.'?tab=attendance&saved=1');
        exit;
    }
}
// === END: rate-per-project endpoint (server-side form save) ===
