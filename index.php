<?php
declare(strict_types=1);

// === debugging temporar (poți comenta după) ===
ini_set('display_errors', '1');
error_reporting(E_ALL);
// ==============================================

session_name('crm_session');
session_start();

require __DIR__ . '/config/helpers.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Audit.php';

require __DIR__ . '/src/LeadRepository.php';
require __DIR__ . '/src/EmployeeRepository.php';

require __DIR__ . '/src/ProjectRepository.php';
require __DIR__ . '/src/ProjectTimesheetRepository.php';
require __DIR__ . '/src/EmployeeFinanceRepository.php';
require __DIR__ . '/src/EmployeeRateService.php';

/**
 * Middleware CSRF: rulează pentru orice POST.
 * (dacă ai și csrf_check() în helpers, îl poți păstra; asta e plasă de siguranță globală)
 */
function verify_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;

    $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(419);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Sesiunea a expirat sau token CSRF invalid.';
        exit;
    }
}

/**
 * Guard pentru roluri — tolerant:
 * - role (string) sau roles (array)
 * - flaguri: is_admin / is_hr / is_sales / is_manager / is_staff / is_finance
 * - OPȚIONAL: tratează emailul "admin@ducon.ro" ca admin (utile pentru test)
 */
function require_role(array $allowed): void
{
    if (!Auth::user()) { header('Location: /login'); exit; }

    $user = Auth::user();

    // OPȚIONAL: email „superadmin” pentru test. Scoate asta în producție.
    $superEmails = ['admin@ducon.ro'];
    if (isset($user['email']) && in_array(strtolower($user['email']), array_map('strtolower', $superEmails), true)) {
        return; // consideră acces permis
    }

    // normalizează lista permisă
    $allowedNorm = array_map(static fn($r) => strtolower(trim((string)$r)), $allowed);

    // 1) role (string)
    $role = $user['role'] ?? null;
    $roleNorm = is_string($role) ? strtolower(trim($role)) : null;
    if ($roleNorm && in_array($roleNorm, $allowedNorm, true)) return;

    // 2) roles (array)
    if (!empty($user['roles']) && is_array($user['roles'])) {
        $rolesArr = array_map(static fn($r) => strtolower(trim((string)$r)), $user['roles']);
        if (count(array_intersect($rolesArr, $allowedNorm)) > 0) return;
    }

    // 3) flaguri booleene
    $flags = [
        'admin'   => (bool)($user['is_admin']   ?? false),
        'hr'      => (bool)($user['is_hr']      ?? false),
        'sales'   => (bool)($user['is_sales']   ?? false),
        'manager' => (bool)($user['is_manager'] ?? false),
        'staff'   => (bool)($user['is_staff']   ?? false),
        'finance' => (bool)($user['is_finance'] ?? false),
    ];
    foreach ($allowedNorm as $r) {
        if (!empty($flags[$r])) return;
    }

    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden: nu ai permisiunea necesară.';
    exit;
}

verify_csrf();

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$method = $_SERVER['REQUEST_METHOD'];

/** view loader */
function view(string $tpl, array $vars = []) {
    extract($vars);
    require __DIR__ . '/views/layout.php';
}

/* ---- DEBUG: /me — vezi utilizatorul curent (dezactivează după ce termini) ---- */
if ($uri === '/me') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(Auth::user(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// ===================== ROUTES =====================

// ----- LEADS -----
if ($uri === '/' || $uri === '/leads') {
    if (!Auth::user()) { header("Location: /login"); exit; }
    require_role(['admin','sales']);
    $repo  = new LeadRepository();
    $leads = $repo->all(100, 0);
    view('leads/index', compact('leads'));
    exit;
}

if ($uri === '/leads/create') {
    require_role(['admin','sales']);

    if ($method === 'GET') { view('leads/create'); exit; }

    if ($method === 'POST') {
        $repo = new LeadRepository();
        $payload = [
            'title'         => trim($_POST['title'] ?? ''),
            'contact_name'  => trim($_POST['contact_name'] ?? ''),
            'contact_email' => strtolower(trim($_POST['contact_email'] ?? '')) ?: null,
            'contact_phone' => trim($_POST['contact_phone'] ?? ''),
            'source'        => trim($_POST['source'] ?? ''),
            'status'        => $_POST['status'] ?? 'New',
            'owner_id'      => Auth::user()['id'] ?? null,
            'notes'         => trim($_POST['notes'] ?? ''),
        ];
        if ($payload['contact_email'] && !filter_var($payload['contact_email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Email de contact invalid.';
            view('leads/create', compact('error', 'payload')); exit;
        }

        try {
            $id = $repo->create($payload);
            Audit::log('create','lead',$id,['title'=>$payload['title']]);
            header("Location: /leads"); exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'Există deja un lead cu aceleași date unice (de ex. email).';
                view('leads/create', compact('error','payload')); exit;
            }
            throw $e;
        }
    }
}

if (preg_match('#^/leads/(\d+)/edit$#', $uri, $m)) {
    require_role(['admin','sales']);
    $repo = new LeadRepository();
    $id   = (int)$m[1];

    if ($method === 'GET') {
        $lead = $repo->find($id);
        view('leads/edit', compact('lead')); exit;
    } else if ($method === 'POST') {
        $payload = [
            'title'         => trim($_POST['title'] ?? ''),
            'contact_name'  => trim($_POST['contact_name'] ?? ''),
            'contact_email' => strtolower(trim($_POST['contact_email'] ?? '')) ?: null,
            'contact_phone' => trim($_POST['contact_phone'] ?? ''),
            'source'        => trim($_POST['source'] ?? ''),
            'status'        => $_POST['status'] ?? 'New',
            'owner_id'      => Auth::user()['id'] ?? null,
            'notes'         => trim($_POST['notes'] ?? ''),
        ];
        if ($payload['contact_email'] && !filter_var($payload['contact_email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Email de contact invalid.';
            $lead  = $repo->find($id);
            view('leads/edit', compact('error','lead')); exit;
        }

        try {
            $repo->update($id, $payload);
            Audit::log('update','lead',$id,['title'=>$payload['title']]);
            header("Location: /leads"); exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'Nu poți salva: există deja un lead cu aceleași date unice.';
                $lead  = $repo->find($id);
                view('leads/edit', compact('error','lead')); exit;
            }
            throw $e;
        }
    }
}

if (preg_match('#^/leads/(\d+)/delete$#', $uri, $m) && $method==='POST') {
    require_role(['admin']);
    $repo = new LeadRepository();
    $repo->delete((int)$m[1]);
    Audit::log('delete','lead',(int)$m[1]);
    header("Location: /leads"); exit;
}

// ----- EMPLOYEES -----
if ($uri === '/employees') {
    if (!Auth::user()) { header("Location: /login"); exit; }
    require_role(['admin','hr']);
    $repo = new EmployeeRepository();
    $employees = $repo->all(200, 0);
    view('employees/index', compact('employees'));
    exit;
}

if ($uri === '/employees/create') {
    require_role(['admin','hr']);

    if ($method === 'GET') { view('employees/create'); exit; }

    if ($method === 'POST') {
        $repo = new EmployeeRepository();

        $payload = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'email'     => strtolower(trim($_POST['email'] ?? '')),
            'phone'     => trim($_POST['phone'] ?? ''),
            'position'  => trim($_POST['position'] ?? ''),
            'department'=> trim($_POST['department'] ?? ''),
            'hire_date' => trim($_POST['hire_date'] ?? ''),
            'status'    => $_POST['status'] ?? 'Active',
            'notes'     => trim($_POST['notes'] ?? ''),
        ];

        if ($payload['email'] !== '' && !filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Email invalid.';
            view('employees/create', compact('error','payload')); exit;
        }

        try {
            $id = $repo->create($payload);
            Audit::log('create','employee',$id,['full_name'=>$payload['full_name']]);
            header("Location: /employees"); exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'Această adresă de e-mail este deja înregistrată.';
                view('employees/create', compact('error','payload')); exit;
            }
            throw $e;
        }
    }
}

if (preg_match('#^/employees/(\d+)/edit$#', $uri, $m)) {
    require_role(['admin','hr']);
    $repo = new EmployeeRepository();
    $id   = (int)$m[1];

    if ($method === 'GET') {
        $employee = $repo->find($id);
        view('employees/edit', compact('employee')); exit;
    } else if ($method === 'POST') {

        $payload = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'email'     => strtolower(trim($_POST['email'] ?? '')),
            'phone'     => trim($_POST['phone'] ?? ''),
            'position'  => trim($_POST['position'] ?? ''),
            'department'=> trim($_POST['department'] ?? ''),
            'hire_date' => trim($_POST['hire_date'] ?? ''),
            'status'    => $_POST['status'] ?? 'Active',
            'notes'     => trim($_POST['notes'] ?? ''),
        ];

        if ($payload['email'] !== '' && !filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            $error    = 'Email invalid.';
            $employee = $repo->find($id);
            view('employees/edit', compact('error','employee')); exit;
        }

        try {
            $repo->update($id, $payload);
            Audit::log('update','employee',$id,['full_name'=>$payload['full_name']]);
            header("Location: /employees"); exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error    = 'Această adresă de e-mail este deja înregistrată.';
                $employee = $repo->find($id);
                view('employees/edit', compact('error','employee')); exit;
            }
            throw $e;
        }
    }
}

if (preg_match('#^/employees/(\d+)/delete$#', $uri, $m) && $method==='POST') {
    require_role(['admin']);
    $repo = new EmployeeRepository();
    $repo->delete((int)$m[1]);
    Audit::log('delete','employee',(int)$m[1]);
    header("Location: /employees"); exit;
}

// ----- AUTH -----
if ($uri === '/login') {
    if ($method === 'GET') { view('auth/login'); exit; }
    if ($method === 'POST') {
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        if (!$email || !$password) {
            $error = 'Completează email și parolă.';
            view('auth/login', compact('error')); exit;
        }
        $ok = Auth::attempt($email, $password);
        if ($ok) { header("Location: /leads"); exit; }
        $error = 'Email sau parolă incorecte.'; view('auth/login', compact('error')); exit;
    }
}

if ($uri === '/logout') {
    Auth::logout();
    header("Location: /login"); exit;
}

// ===================== PROJECTS MODULE =====================

// LIST projects
if ($method === 'GET' && $uri === '/projects') {
    if (!Auth::user()) { header("Location: /login"); exit; }
    require_role(['admin','manager','staff']); // ajustează după nevoie

    $repo = new ProjectRepository();
    $projects = $repo->all([
        'status'     => $_GET['status'] ?? null,
        'manager_id' => isset($_GET['manager_id']) ? (int)$_GET['manager_id'] : null,
        'q'          => $_GET['q'] ?? null
    ], 200, 0);
    view('projects/index', compact('projects')); exit;
}

// CREATE PROJECT (GET+POST) — acceptă input dd.mm.yyyy și salvează Y-m-d
if ($uri === '/projects/create') {
    if (!Auth::user()) { header("Location: /login"); exit; }
    require_role(['admin','manager']);

    if ($method === 'GET') {
        view('projects/create'); 
        exit;
    }

    if ($method === 'POST') {
        $payload = [
            'name'        => trim($_POST['name'] ?? ''),
            'code'        => trim($_POST['code'] ?? ''),
            'client'      => trim($_POST['client'] ?? ''),
            'status'      => $_POST['status'] ?? 'draft',
            'manager_id'  => !empty($_POST['manager_id']) ? (int)$_POST['manager_id'] : null,
            'description' => trim($_POST['description'] ?? ''),
        ];

        // conversie date dd.mm.yyyy -> Y-m-d
        foreach (['start_date','end_date'] as $field) {
            if (!empty($_POST[$field])) {
                $d = DateTime::createFromFormat('d.m.Y', $_POST[$field]);
                $payload[$field] = $d ? $d->format('Y-m-d') : null;
            } else {
                $payload[$field] = null;
            }
        }

        if ($payload['name'] === '') {
            $error = 'Numele proiectului este obligatoriu.';
            view('projects/create', compact('error','payload')); exit;
        }

        try {
            $repo = new ProjectRepository();
            $id = $repo->create($payload);
            Audit::log('create','project',$id,['name'=>$payload['name']]);
            header("Location: /projects/$id"); exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'Nu s-a putut salva: codul proiectului există deja sau datele încalcă o regulă.';
            } else {
                $error = 'Eroare la salvare: ' . $e->getMessage();
            }
            view('projects/create', compact('error','payload')); exit;
        }
    }
}

// SHOW project (include fișa de prezență editabilă în pagină)
if ($method === 'GET' && preg_match('#^/projects/(\d+)$#', $uri, $m)) {
    if (!Auth::user()) { header("Location: /login"); exit; }
    require_role(['admin','manager','staff']);

    $id     = (int)$m[1];
    $pRepo  = new ProjectRepository();
    $tsRepo = new ProjectTimesheetRepository();
    // Tab dispatcher (expenses / vehicles) while preserving original overview
    $tab = $_GET['tab'] ?? 'overview';
    if ($tab === 'expenses') {
        if (function_exists('ensure_proj_ev_tables')) { ensure_proj_ev_tables(); }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("SELECT id, doc_no, details, amount, expense_date FROM expenses WHERE project_id = :pid ORDER BY expense_date DESC, id DESC");
        $stmt->execute([':pid'=>$id]);
        $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $projectId = $id;
        
        $__isPartial = (($_SERVER['HTTP_X_TAB_PARTIAL'] ?? '') === '1') || isset($_GET['partial']);
        if ($__isPartial) {
            extract(compact('projectId','expenses'));
            require __DIR__ . '/views/projects/expenses.php';
            exit;
        }
        
$__isPartial = (($_SERVER['HTTP_X_TAB_PARTIAL'] ?? '') === '1') || isset($_GET['partial']);
if ($__isPartial) {
    extract(compact('projectId','expenses'));
    require __DIR__ . '/views/projects/expenses.php';
    exit;
}
// fallthrough: non-partial -> render main layout later

    } elseif ($tab === 'vehicles') {
        if (function_exists('ensure_proj_ev_tables')) { ensure_proj_ev_tables(); }
        $pdo = Database::pdo();

        $stmt = $pdo->prepare("
        SELECT
            v.id,
            v.plate_no     AS plateNo,
            v.make_model   AS makeModel,
            pv.driver_employee_id AS driverEmployeeId,
            e.full_name    AS driverName,   -- <- folosește coloana existentă
            pv.assigned_at AS assignedAt
        FROM project_vehicles pv
        JOIN vehicles v
          ON v.id = pv.vehicle_id
        LEFT JOIN employees e
          ON e.id = pv.driver_employee_id
        WHERE pv.project_id = :pid
        ORDER BY v.plate_no ASC, v.id ASC
    ");
        $stmt->execute([':pid' => $id]);

        $vehicles  = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $projectId = $id;
        
        $__isPartial = (($_SERVER['HTTP_X_TAB_PARTIAL'] ?? '') === '1') || isset($_GET['partial']);
        if ($__isPartial) {
            extract(compact('projectId', 'vehicles'));
            require __DIR__ . '/views/projects/vehicles.php';
            exit;
        }
        
$__isPartial = (($_SERVER['HTTP_X_TAB_PARTIAL'] ?? '') === '1') || isset($_GET['partial']);
if ($__isPartial) {
    extract(compact('projectId', 'vehicles'));
    require __DIR__ . '/views/projects/vehicles.php';
    exit;
}
// fallthrough: non-partial -> render main layout later

    }




    $project = $pRepo->find($id);
    if (!$project) { http_response_code(404); echo 'Project not found'; exit; }

    $employees     = $pRepo->employees($id);                 // alocați în proiect
    $allEmployees  = (new EmployeeRepository())->all(500, 0);

    // Lista clasică timesheets (filtre din query)
    $timesheets = $tsRepo->list($id, [
        'from'        => $_GET['from'] ?? null,
        'to'          => $_GET['to'] ?? null,
        'employee_id' => $_GET['employee_id'] ?? null,
        'status'      => $_GET['status'] ?? null,
    ]);
    $totals = $tsRepo->totals($id, $_GET['from'] ?? null, $_GET['to'] ?? null);

    // === Fișa de prezență (lună selectată în pagină) ===
    $month = $_GET['month'] ?? date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) { $month = date('Y-m'); }
    $firstDay    = $month.'-01';
    $lastDay     = date('Y-m-t', strtotime($firstDay));
    $daysInMonth = (int)date('t', strtotime($firstDay));

    // preluăm doar intrările din luna activă
    $attEntries = $tsRepo->list($id, ['from'=>$firstDay, 'to'=>$lastDay]);

    // $attGrid[employee_id][Y-m-d] = total ore
    $attGrid = [];
    foreach ($attEntries as $row) {
        $eid = (int)$row['employee_id'];
        $d   = $row['work_date'];
        $h   = (float)$row['hours'] + (float)$row['overtime_hours'];
        if (!isset($attGrid[$eid])) $attGrid[$eid] = [];
        $attGrid[$eid][$d] = ($attGrid[$eid][$d] ?? 0.0) + $h;
    }

    view('projects/show', compact(
        'project','employees','timesheets','totals','allEmployees',
        'month','firstDay','lastDay','daysInMonth','attGrid'
    ));
    exit;
}

// ATTENDANCE SHEET (per proiect) — GET /projects/{id}/attendance?month=YYYY-MM
if ($method === 'GET' && preg_match('#^/projects/(\d+)/attendance$#', $uri, $m)) {
    if (!Auth::user()) { header("Location: /login"); exit; }
    require_role(['admin','manager','staff']);

    $projectId = (int)$m[1];

    $pRepo  = new ProjectRepository();
    $tsRepo = new ProjectTimesheetRepository();

    $project = $pRepo->find($projectId);
    if (!$project) { http_response_code(404); echo 'Project not found'; exit; }

    // angajați alocați pe proiect (doar ei apar în fișă)
    $employees = $pRepo->employees($projectId);

    // luna curentă sau ?month=YYYY-MM
    $month = $_GET['month'] ?? date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) { $month = date('Y-m'); }

    // interval [first,last] al lunii
    $firstDay = $month.'-01';
    $lastDay  = date('Y-m-t', strtotime($firstDay));

    // pontaje doar pt proiect și interval
    $entries = $tsRepo->list($projectId, [
        'from' => $firstDay,
        'to'   => $lastDay,
    ]);

    // $grid[employee_id][Y-m-d] = total ore (hours + overtime_hours)
    $grid = [];
    foreach ($entries as $row) {
        $eid = (int)$row['employee_id'];
        $d   = $row['work_date'];
        $h   = (float)$row['hours'] + (float)$row['overtime_hours'];
        if (!isset($grid[$eid])) $grid[$eid] = [];
        if (!isset($grid[$eid][$d])) $grid[$eid][$d] = 0.0;
        $grid[$eid][$d] += $h;
    }

    $daysInMonth = (int)date('t', strtotime($firstDay));

    view('projects/attendance', compact('project','employees','grid','month','firstDay','lastDay','daysInMonth')); exit;
}



// CREATE timesheet
if ($method === 'POST' && preg_match('#^/projects/(\d+)/timesheets$#', $uri, $m)) {
    if (!Auth::user()) { header("Location: /login"); exit; }
    // deja avem verify_csrf global; dacă ai și csrf_check(), îl folosim suplimentar:
    if (function_exists('csrf_check') && !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }

    $projectId = (int)$m[1];

    // conversie opțională dd.mm.yyyy -> Y-m-d pentru work_date
    if (!empty($_POST['work_date']) && preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $_POST['work_date'])) {
        $d = DateTime::createFromFormat('d.m.Y', $_POST['work_date']);
        if ($d) $_POST['work_date'] = $d->format('Y-m-d');
    }

    $tsRepo = new ProjectTimesheetRepository();

    $tsRepo->create($projectId, (int)$_POST['employee_id'], [
        'work_date'      => $_POST['work_date'], // acum e Y-m-d
        'hours'          => (float)($_POST['hours'] ?? 8),
        'overtime_hours' => (float)($_POST['overtime_hours'] ?? 0),
        'task'           => $_POST['task'] ?? null,
        'status'         => $_POST['status'] ?? 'submitted',
        'notes'          => $_POST['notes'] ?? null
    ]);

    header('Location: /projects/'.$projectId); exit;
}

// APPROVE timesheet
if ($method === 'POST' && preg_match('#^/timesheets/(\d+)/approve$#', $uri, $m)) {
    if (!Auth::user()) { header("Location: /login"); exit; }
    if (function_exists('csrf_check') && !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }

    $tsRepo = new ProjectTimesheetRepository();
    $tsRepo->approve((int)$m[1]);

    header('Location: '.($_SERVER['HTTP_REFERER'] ?? '/projects')); exit;
}

// ADD employee to project (fără assigned_at)
if ($method === 'POST' && preg_match('#^/projects/(\d+)/employees$#', $uri, $m)) {
    if (!Auth::user()) { header('Location: /login'); exit; }
    require_role(['admin','manager']);
    if (function_exists('csrf_check') && !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }

    $projectId  = (int)$m[1];
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $role       = trim($_POST['role'] ?? '');

    if ($employeeId <= 0) { header('Location: /projects/'.$projectId); exit; }

    $pdo = Database::pdo();
    try {
        $stmt = $pdo->prepare("INSERT INTO project_employees (project_id, employee_id, role)
                               VALUES (:pid, :eid, :role)");
        $stmt->execute([
            ':pid'  => $projectId,
            ':eid'  => $employeeId,
            ':role' => $role !== '' ? $role : null,
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            // există deja: facem update doar la rol
            $up = $pdo->prepare("UPDATE project_employees
                                 SET role = :role
                                 WHERE project_id = :pid AND employee_id = :eid");
            $up->execute([
                ':pid'=>$projectId, ':eid'=>$employeeId,
                ':role'=> $role !== '' ? $role : null,
            ]);
        } else {
            throw $e;
        }
    }

    header('Location: /projects/'.$projectId); exit;
}

// === SAVE ATTENDANCE CELL (AJAX) ===
// POST /projects/{id}/attendance/save
// body: employee_id, date (YYYY-MM-DD), hours (float), overtime_hours (optional float)
if ($method === 'POST' && preg_match('#^/projects/(\d+)/attendance/save$#', $uri, $m)) {
    if (!Auth::user()) { http_response_code(401); echo 'Unauthorized'; exit; }
    require_role(['admin','manager','staff']);
    // CSRF: acceptăm fie hidden field, fie header
    $csrf = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (function_exists('csrf_check') && !csrf_check($csrf)) { http_response_code(419); echo 'Bad CSRF'; exit; }

    header('Content-Type: application/json; charset=utf-8');

    $projectId  = (int)$m[1];
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $dateIn     = trim($_POST['date'] ?? ''); // poate veni dd.mm.yyyy sau Y-m-d
    $hours      = isset($_POST['hours']) ? (float)$_POST['hours'] : 0.0;
    $overtime   = isset($_POST['overtime_hours']) ? (float)$_POST['overtime_hours'] : 0.0;

    if ($employeeId <= 0) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'employee_id invalid']); exit; }

    // normalizăm data la Y-m-d
    if (preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $dateIn)) {
        $d = DateTime::createFromFormat('d.m.Y', $dateIn);
        $workDate = $d ? $d->format('Y-m-d') : null;
    } else {
        // așteptăm Y-m-d
        $d = DateTime::createFromFormat('Y-m-d', $dateIn);
        $workDate = $d ? $d->format('Y-m-d') : null;
    }
    if (!$workDate) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'date invalid']); exit; }

    $pdo = Database::pdo();
    // există deja o pontare pentru (project, employee, date)?
    $stmt = $pdo->prepare("SELECT id FROM project_timesheets 
                           WHERE project_id = :pid AND employee_id = :eid AND work_date = :d 
                           LIMIT 1");
    $stmt->execute([':pid'=>$projectId, ':eid'=>$employeeId, ':d'=>$workDate]);
    $ts = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($hours <= 0 && $overtime <= 0) {
        // dacă 0 ore -> ștergem înregistrarea (curățenie)
        if ($ts) {
            $del = $pdo->prepare("DELETE FROM project_timesheets WHERE id = :id");
            $del->execute([':id' => (int)$ts['id']]);
        }
        echo json_encode(['ok'=>true,'action'=>'deleted']); exit;
    }

    if ($ts) {
        $upd = $pdo->prepare("UPDATE project_timesheets 
                              SET hours = :h, overtime_hours = :oh, task = :task, status = :status 
                              WHERE id = :id");
        $upd->execute([
            ':h'=>$hours, ':oh'=>$overtime,
            ':task'=>'Prezență', ':status'=>'submitted',
            ':id'=>(int)$ts['id']
        ]);
        echo json_encode(['ok'=>true,'action'=>'updated']); exit;
    } else {
        $ins = $pdo->prepare("INSERT INTO project_timesheets
            (project_id, employee_id, work_date, hours, overtime_hours, task, status, notes)
            VALUES (:pid, :eid, :d, :h, :oh, :task, :status, NULL)");
        $ins->execute([
            ':pid'=>$projectId, ':eid'=>$employeeId, ':d'=>$workDate,
            ':h'=>$hours, ':oh'=>$overtime, ':task'=>'Prezență', ':status'=>'submitted'
        ]);
        echo json_encode(['ok'=>true,'action'=>'inserted','id'=>$pdo->lastInsertId()]); exit;
    }
}



// REMOVE employee from project
if ($method === 'POST' && preg_match('#^/projects/(\d+)/employees/(\d+)/remove$#', $uri, $m)) {
    if (!Auth::user()) { header('Location: /login'); exit; }
    require_role(['admin','manager']);
    if (function_exists('csrf_check') && !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }

    $projectId  = (int)$m[1];
    $employeeId = (int)$m[2];

    $stmt = Database::pdo()->prepare("DELETE FROM project_employees WHERE project_id = :pid AND employee_id = :eid");
    $stmt->execute([':pid'=>$projectId, ':eid'=>$employeeId]);

    header('Location: /projects/'.$projectId); exit;
}

// EMPLOYEE finance (GET)
if ($method === 'GET' && preg_match('#^/employees/(\d+)/finance$#', $uri, $m)) {
    if (!Auth::user()) { header("Location: /login"); exit; }
    require_role(['admin','finance','manager']);

    $empId = (int)$m[1];
    $repo  = new EmployeeFinanceRepository();
    $data  = $repo->balance($empId, $_GET['from'] ?? null, $_GET['to'] ?? null);

    view('employees/finance', compact('data')); exit;
}

// EMPLOYEE payment create (POST)
if ($method === 'POST' && preg_match('#^/employees/(\d+)/finance$#', $uri, $m)) {
    if (!Auth::user()) { header("Location: /login"); exit; }
    require_role(['admin','finance']);
    if (function_exists('csrf_check') && !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }

    $empId = (int)$m[1];
    $stmt = Database::pdo()->prepare("INSERT INTO employee_payments
        (employee_id, project_id, amount, paid_at, method, reference, notes)
        VALUES (:eid, :pid, :amount, :paid_at, :method, :reference, :notes)");
    $stmt->execute([
        ':eid'       => $empId,
        ':pid'       => !empty($_POST['project_id']) ? (int)$_POST['project_id'] : null,
        ':amount'    => (float)$_POST['amount'],
        ':paid_at'   => $_POST['paid_at'], // așteptat Y-m-d; dacă vrei dd.mm.yyyy, convertește ca la /projects/create
        ':method'    => $_POST['method'] ?? 'bank',
        ':reference' => $_POST['reference'] ?? null,
        ':notes'     => $_POST['notes'] ?? null
    ]);

    header('Location: /employees/'.$empId.'/finance'); exit;
}

// Fallback 404 (ultimul bloc din router)
http_response_code(404);
// header('Content-Type: text/plain; charset=utf-8');
// echo '404 Not Found';
// exit; // IMPORTANT: oprește execuția după ce ai scris output



// ===================== PROJECT EXPENSES & VEHICLES =====================
// API-style endpoints returning JSON.
// Permissions: expenses => admin, manager, finance; vehicles => admin, manager.

function json_response($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// -- Helpers: ensure tables exist (idempotent, runs only if missing) --
function ensure_proj_ev_tables(): void {
    try {
        $pdo = Database::pdo();

        // === MySQL-compatible tables (InnoDB) for VEHICLES area ===

        // vehicles
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS vehicles (
              id            BIGINT AUTO_INCREMENT PRIMARY KEY,
              plate_no      VARCHAR(32)  NOT NULL,
              make_model    VARCHAR(128) NOT NULL,
              year          SMALLINT NULL,
              created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              UNIQUE KEY uq_vehicles_plate_no (plate_no)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // project_vehicles (project <-> vehicle + required driver)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS project_vehicles (
              project_id         INT NOT NULL,
              vehicle_id         BIGINT NOT NULL,
              driver_employee_id INT NOT NULL,
              assigned_at        DATE NOT NULL,
              PRIMARY KEY (project_id, vehicle_id),
              KEY idx_pv_project (project_id),
              KEY idx_pv_vehicle (vehicle_id),
              KEY idx_pv_driver  (driver_employee_id),
              CONSTRAINT fk_pv_project
                FOREIGN KEY (project_id) REFERENCES projects(id)
                ON UPDATE CASCADE ON DELETE RESTRICT,
              CONSTRAINT fk_pv_vehicle
                FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)
                ON UPDATE CASCADE ON DELETE RESTRICT,
              CONSTRAINT fk_pv_driver
                FOREIGN KEY (driver_employee_id) REFERENCES employees(id)
                ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // vehicle_odometer
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS vehicle_odometer (
              id           BIGINT AUTO_INCREMENT PRIMARY KEY,
              project_id   INT    NOT NULL,
              vehicle_id   BIGINT NOT NULL,
              reading_date DATE   NOT NULL,
              km           INT    NOT NULL,
              note         VARCHAR(255) NULL,
              created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              KEY idx_vo_vehicle_date (vehicle_id, reading_date),
              KEY idx_vo_project (project_id),
              CONSTRAINT fk_vo_project
                FOREIGN KEY (project_id) REFERENCES projects(id)
                ON UPDATE CASCADE ON DELETE RESTRICT,
              CONSTRAINT fk_vo_vehicle
                FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)
                ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // vehicle_fuel (used by code)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS vehicle_fuel (
              id           BIGINT AUTO_INCREMENT PRIMARY KEY,
              project_id   INT    NOT NULL,
              vehicle_id   BIGINT NOT NULL,
              receipt_no   VARCHAR(64)  NULL,
              liters       DECIMAL(10,2) NULL,
              amount       DECIMAL(12,2) NOT NULL DEFAULT 0,
              fuel_date    DATE NOT NULL,
              created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              KEY idx_vf_project (project_id),
              KEY idx_vf_vehicle (vehicle_id),
              KEY idx_vf_project_date (project_id, fuel_date),
              CONSTRAINT fk_vf_project
                FOREIGN KEY (project_id) REFERENCES projects(id)
                ON UPDATE CASCADE ON DELETE RESTRICT,
              CONSTRAINT fk_vf_vehicle
                FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)
                ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    } catch (Throwable $e) {
        // error_log('ensure_proj_ev_tables error: ' . $e->getMessage());
    }
}

// ---- GET /projects/{id}?tab=expenses ----
if ($method === 'GET' && preg_match('#^/projects/(\\d+)$#', $uri, $m) && (($_GET['tab'] ?? '') === 'expenses')) {
    if (!Auth::user()) { header('Location: /login'); exit; }
    require_role(['admin','manager','finance']);
    ensure_proj_ev_tables();

    $pid = (int)$m[1];
    $pdo = Database::pdo();
    $stmt = $pdo->prepare("SELECT id, doc_no AS docNo, details, amount, expense_date AS date 
                           FROM expenses WHERE project_id = :pid ORDER BY expense_date DESC, id DESC");
    $stmt->execute([':pid'=>$pid]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    json_response(['ok'=>true,'project_id'=>$pid,'expenses'=>$rows]);
}

// ---- POST /projects/{id}/expenses ----
if ($method === 'POST' && preg_match('#^/projects/(\\d+)/expenses$#', $uri, $m)) {
  
    if (!Auth::user()) { header('Location: /login'); exit; }
    require_role(['admin','manager','finance']);
    if (function_exists('csrf_check') && !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }
    ensure_proj_ev_tables();

    $pid = (int)$m[1];
    $docNo   = trim($_POST['doc_no'] ?? '');
    $details = trim($_POST['details'] ?? '');
    $amount  = (float)($_POST['amount'] ?? 0);
    $dateStr = trim($_POST['date'] ?? '');
    $date    = $dateStr ?: date('Y-m-d');

    $stmt = Database::pdo()->prepare("INSERT INTO expenses (project_id, doc_no, details, amount, expense_date, created_by) 
                                      VALUES (:pid, :doc, :det, :amt, :dt, :uid)");
    $stmt->execute([
        ':pid'=>$pid, ':doc'=>$docNo, ':det'=>$details, ':amt'=>$amount, ':dt'=>$date,
        ':uid'=> Auth::user()['id'] ?? null
    ]);
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) { json_response(['ok'=>true,'id'=> (int)Database::pdo()->lastInsertId()]); } else { header('Location: /projects/'.$pid.'?tab=expenses'); }
}

// ---- POST /projects/{id}/expenses/{expenseId}/delete ----
if ($method === 'POST' && preg_match('#^/projects/(\\d+)/expenses/(\\d+)/delete$#', $uri, $m)) {
    if (!Auth::user()) { header('Location: /login'); exit; }
    require_role(['admin','manager','finance']);
    if (function_exists('csrf_check') && !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }

    $pid = (int)$m[1]; $eid = (int)$m[2];
    $stmt = Database::pdo()->prepare("DELETE FROM expenses WHERE id = :id AND project_id = :pid");
    $stmt->execute([':id'=>$eid, ':pid'=>$pid]);
    json_response(['ok'=>true, 'deleted'=>$eid]);
}

// ---- GET /projects/{id}?tab=vehicles ----
if ($method === 'GET' && preg_match('#^/projects/(\\d+)$#', $uri, $m) && (($_GET['tab'] ?? '') === 'vehicles')) {
    if (!Auth::user()) { header('Location: /login'); exit; }
    require_role(['admin','manager']);
    ensure_proj_ev_tables();

    $pid = (int)$m[1];
    $pdo = Database::pdo();
    $sql = "SELECT
  v.id,
  v.plate_no AS plateNo,
  v.make_model AS makeModel,
  pv.driver_employee_id AS driverEmployeeId,
  COALESCE(e.full_name, CONCAT_WS(' ', e.first_name, e.last_name)) AS driverName
FROM project_vehicles pv
JOIN vehicles v ON v.id = pv.vehicle_id
LEFT JOIN employees e ON e.id = pv.driver_employee_id
WHERE pv.project_id = :pid
ORDER BY v.plate_no ASC";
    $stmt = $pdo->prepare($sql); $stmt->execute([':pid'=>$pid]);
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $totalFuel = (float)($pdo->query("SELECT IFNULL(SUM(amount),0) FROM vehicle_fuel WHERE project_id = ".(int)$pid)->fetchColumn() ?: 0);
    json_response(['ok'=>true,'project_id'=>$pid,'vehicles'=>$vehicles,'total_fuel_amount'=>$totalFuel]);
}

// ---- POST /projects/{id}/vehicles ----
// Attach existing vehicle (vehicle_id) OR create+attach (plate_no, make_model, driver)
// if ($method === 'POST' && preg_match('#^/projects/(\\d+)/vehicles$#', $uri, $m)) {
 
//     if (!Auth::user()) { header('Location: /login'); exit; }
//     require_role(['admin','manager']);
//     if (function_exists('csrf_check') && !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }
//     ensure_proj_ev_tables();

//     $pid = (int)$m[1];
//     $pdo = Database::pdo();
//     $pdo->beginTransaction();
//     try {
//         $vehicleId = isset($_POST['vehicle_id']) ? (int)$_POST['vehicle_id'] : 0;
//         if ($vehicleId <= 0) {
//             $plate = trim($_POST['plate_no'] ?? '');
//             $make  = trim($_POST['make_model'] ?? '');
//             $driver= trim($_POST['driver'] ?? ''); // legacy (unused)
//             $driverId = (int)($_POST['driver_employee_id'] ?? ($_POST['driver_id'] ?? 0));
//             if ($driverId <= 0) { throw new Exception('Șoferul este obligatoriu. Alege un angajat.'); } // legacy text, unused
//             $driverId = (int)($_POST['driver_employee_id'] ?? ($_POST['driver_id'] ?? 0));
//             if ($driverId <= 0) { $driverId = null; }
//             if ($plate === '') { throw new Exception('Număr de înmatriculare lipsă'); }

//             // Try find by plate
//             $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE plate_no = :p");
//             $stmt->execute([':p'=>$plate]);
//             $vehicleId = (int)($stmt->fetchColumn() ?: 0);
//             if ($vehicleId <= 0) {
//                 $stmt = $pdo->prepare("INSERT INTO vehicles (plate_no, make_model) VALUES (:p,:m)");
//                 $stmt->execute([':p'=>$plate, ':m'=>$make]);
//                 $vehicleId = (int)$pdo->lastInsertId();
//             }
//         }

//         // Attach to project (idempotent)
//         $stmt = $pdo->prepare("
//     INSERT INTO project_vehicles (project_id, vehicle_id, driver_employee_id, assigned_at)
//     VALUES (:pid,:vid,:driver_id,CURDATE())
//     ON DUPLICATE KEY UPDATE
//       driver_employee_id = VALUES(driver_employee_id),
//       assigned_at        = VALUES(assigned_at)
// ");
// $stmt->execute([':pid'=>$pid, ':vid'=>$vehicleId, ':driver_id'=>$driverId]);

//         $pdo->commit();
//         json_response(['ok'=>true, 'vehicle_id'=>$vehicleId]);
//     } catch (Throwable $e) {
//         $pdo->rollBack();
//         json_response(['ok'=>false, 'error'=>$e->getMessage()], 400);
//     }
// }


if ($method === 'POST' && preg_match('#^/projects/(\d+)/vehicles$#', $uri, $m)) {
    if (!Auth::user()) { header('Location: /login'); exit; }
    require_role(['admin','manager']);
    if (function_exists('csrf_check') && !csrf_check($_POST['csrf'] ?? null)) {
        http_response_code(400);
        echo 'Bad CSRF';
        exit;
    }

    ensure_proj_ev_tables();
    $pid = (int)$m[1];
    $pdo = Database::pdo();
    $pdo->beginTransaction();

    try {
        $plate = trim($_POST['plate_no'] ?? '');
        $make  = trim($_POST['make_model'] ?? '');
        $driverId = (int)($_POST['driver_employee_id'] ?? 0);
        if ($driverId <= 0) throw new Exception('Șoferul este obligatoriu.');
        if ($plate === '') throw new Exception('Număr de înmatriculare lipsă');

        // vehicle insert or find
        $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE plate_no = :p");
        $stmt->execute([':p'=>$plate]);
        $vehicleId = (int)($stmt->fetchColumn() ?: 0);
        if ($vehicleId <= 0) {
            $stmt = $pdo->prepare("INSERT INTO vehicles (plate_no, make_model) VALUES (:p,:m)");
            $stmt->execute([':p'=>$plate, ':m'=>$make]);
            $vehicleId = (int)$pdo->lastInsertId();
        }

        // project_vehicles link
        $stmt = $pdo->prepare("
            INSERT INTO project_vehicles (project_id, vehicle_id, driver_employee_id, assigned_at)
            VALUES (:pid,:vid,:driver_id,CURDATE())
            ON DUPLICATE KEY UPDATE driver_employee_id = VALUES(driver_employee_id)
        ");
        $stmt->execute([':pid'=>$pid, ':vid'=>$vehicleId, ':driver_id'=>$driverId]);
        $pdo->commit();

        $stmt = $pdo->prepare("
            SELECT v.plate_no AS plateNo, v.make_model AS makeModel,
                   e.full_name AS driverName, pv.assigned_at AS assignedAt
            FROM project_vehicles pv
            JOIN vehicles v ON v.id = pv.vehicle_id
            JOIN employees e ON e.id = pv.driver_employee_id
            WHERE pv.project_id = :pid AND pv.vehicle_id = :vid
        ");
        $stmt->execute([':pid'=>$pid, ':vid'=>$vehicleId]);
        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

        json_response(['ok'=>true,'vehicle'=>$vehicle]);
        exit; // 🧠 very important
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['ok'=>false,'error'=>$e->getMessage()], 400);
        exit; // 🧠 stop rendering HTML
    }
}




// ---- GET /projects/{id}/vehicles/{vehId} ----
if ($method === 'GET' && preg_match('#^/projects/(\\d+)/vehicles/(\\d+)$#', $uri, $m)) {
    if (!Auth::user()) { header('Location: /login'); exit; }
    require_role(['admin','manager']);
    ensure_proj_ev_tables();

    $pid = (int)$m[1]; $vid = (int)$m[2];
    $pdo = Database::pdo();

    $veh = null;
    $stmt = $pdo->prepare("SELECT v.id, v.plate_no AS plateNo, v.make_model AS makeModel,
       pv.driver_employee_id AS driverEmployeeId,
       COALESCE(e.full_name, CONCAT_WS(' ', e.first_name, e.last_name)) AS driverName
FROM vehicles v
LEFT JOIN project_vehicles pv ON pv.vehicle_id = v.id AND pv.project_id = :pid
LEFT JOIN employees e ON e.id = pv.driver_employee_id
WHERE v.id = :id");
    $stmt->execute([':id'=>$vid, ':pid'=>$pid]);
    $veh = $stmt->fetch(PDO::FETCH_ASSOC);

    // verify attached
    $chk = $pdo->prepare("SELECT 1 FROM project_vehicles WHERE project_id = :pid AND vehicle_id = :vid");
    $chk->execute([':pid'=>$pid, ':vid'=>$vid]);
    if (!$chk->fetchColumn()) { json_response(['ok'=>false,'error'=>'Vehiculul nu este atașat proiectului.'], 404); }

    $odo = $pdo->prepare("SELECT id, km, reading_date AS date FROM vehicle_odometer 
                          WHERE project_id = :pid AND vehicle_id = :vid ORDER BY reading_date DESC, id DESC");
    $odo->execute([':pid'=>$pid, ':vid'=>$vid]);
    $odometer = $odo->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $fuel = $pdo->prepare("SELECT id, receipt_no AS receiptNo, liters, amount, fuel_date AS date 
                           FROM vehicle_fuel WHERE project_id = :pid AND vehicle_id = :vid ORDER BY fuel_date DESC, id DESC");
    $fuel->execute([':pid'=>$pid, ':vid'=>$vid]);
    $fuels = $fuel->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $totalFuel = 0.0; foreach ($fuels as $f) { $totalFuel += (float)$f['amount']; }

    json_response(['ok'=>true,'vehicle'=>$veh,'odometer'=>$odometer,'fuel'=>$fuels,'total_fuel_amount'=>$totalFuel]);
}

// ---- POST /projects/{id}/vehicles/{vehId}/odometer ----
if ($method === 'POST' && preg_match('#^/projects/(\\d+)/vehicles/(\\d+)/odometer$#', $uri, $m)) {
    if (!Auth::user()) { header('Location: /login'); exit; }
    require_role(['admin','manager']);
    if (function_exists('csrf_check') && !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }
    ensure_proj_ev_tables();

    $pid = (int)$m[1]; $vid = (int)$m[2];
    $km  = (int)($_POST['km'] ?? 0);
    $date= trim($_POST['date'] ?? '') ?: date('Y-m-d');

    $stmt = Database::pdo()->prepare("INSERT INTO vehicle_odometer (project_id, vehicle_id, km, reading_date) 
                                      VALUES (:pid,:vid,:km,:dt)");
    $stmt->execute([':pid'=>$pid, ':vid'=>$vid, ':km'=>$km, ':dt'=>$date]);
    json_response(['ok'=>true, 'id'=>(int)Database::pdo()->lastInsertId()]);
}

// ---- POST /projects/{id}/vehicles/{vehId}/fuel ----
// Also creates an expense automatically.
if ($method === 'POST' && preg_match('#^/projects/(\\d+)/vehicles/(\\d+)/fuel$#', $uri, $m)) {
    if (!Auth::user()) { header('Location: /login'); exit; }
    require_role(['admin','manager']);
    if (function_exists('csrf_check') && !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }
    ensure_proj_ev_tables();

    $pid = (int)$m[1]; $vid = (int)$m[2];
    $receipt = trim($_POST['receipt_no'] ?? '');
    $liters  = (float)($_POST['liters'] ?? 0);
    $amount  = (float)($_POST['amount'] ?? 0);
    $date    = trim($_POST['date'] ?? '') ?: date('Y-m-d');

    $pdo = Database::pdo();
    $pdo->beginTransaction();
    try {
        // Insert fuel
        $stmt = $pdo->prepare("INSERT INTO vehicle_fuel (project_id, vehicle_id, receipt_no, liters, amount, fuel_date)
                               VALUES (:pid,:vid,:rc,:lt,:amt,:dt)");
        $stmt->execute([':pid'=>$pid, ':vid'=>$vid, ':rc'=>$receipt, ':lt'=>$liters, ':amt'=>$amount, ':dt'=>$date]);

        // Determine plate for details
        $plate = $pdo->query("SELECT plate_no FROM vehicles WHERE id = ".(int)$vid)->fetchColumn();
        $details = 'Combustibil ' . ($plate ?: ('vehicul #' . $vid)) . ($receipt ? (' / bon ' . $receipt) : '');

        // Insert expense mirror
        $stmt2 = $pdo->prepare("INSERT INTO expenses (project_id, doc_no, details, amount, expense_date, created_by)
                                VALUES (:pid, :doc, :det, :amt, :dt, :uid)");
        $stmt2->execute([
            ':pid'=>$pid, ':doc'=>$receipt, ':det'=>$details, ':amt'=>$amount, ':dt'=>$date, ':uid'=>Auth::user()['id'] ?? null
        ]);

        $pdo->commit();
        json_response(['ok'=>true]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['ok'=>false,'error'=>$e->getMessage()], 400);
    }
}




// === Vehicles routes (added) ===
if (isset($method, $uri) && $method === 'POST' && preg_match('#^/projects/(\d+)/vehicles/?$#', $uri, $m)) {
    $projectId = (int)$m[1];

    // Optional CSRF check (only if token present)
    if (isset($_POST['csrf_token'], $_SESSION['csrf_token'])) {
        if (!hash_equals((string)$_SESSION['csrf_token'], (string)$_POST['csrf_token'])) {
            $_SESSION['flash_error'] = 'Sesiunea a expirat sau token CSRF invalid.';
            header("Location: /projects/{$projectId}?tab=vehicles");
            exit;
        }
    }

    // TODO: introduce aici logica ta de atașare (create/find vehicle + attach la proiect)

    // Redirect înapoi la tabul Vehicles
    header("Location: /projects/{$projectId}?tab=vehicles");
    exit;
}

if (isset($method, $uri) && $method === 'GET' && preg_match('#^/projects/(\d+)/vehicles/?$#', $uri, $m)) {
    $projectId = (int)$m[1];
    header("Location: /projects/{$projectId}?tab=vehicles");
    exit;
}
// === end Vehicles routes ===





// --- BEGIN EV CRUD ---
if ($method === 'POST' && preg_match('#^/projects/(\d+)/expenses/(\d+)/delete$#', $uri, $m)) {
    if (!Auth::user()) { header("Location: /login"); exit; }
    if (!function_exists('csrf_check') || !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }
    $pid = (int)$m[1]; $eid = (int)$m[2];
    $pdo = Database::pdo();
    $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = :eid AND project_id = :pid");
    $stmt->execute([':eid'=>$eid, ':pid'=>$pid]);
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) { json_response(['ok'=>true]); exit; }
    header("Location: /projects/{$pid}?tab=expenses"); exit;
}
if ($method === 'POST' && preg_match('#^/projects/(\d+)/expenses/(\d+)$#', $uri, $m)) {
    if (!Auth::user()) { header("Location: /login"); exit; }
    if (!function_exists('csrf_check') || !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }
    $pid = (int)$m[1]; $eid = (int)$m[2];
    $pdo = Database::pdo();
    $stmt = $pdo->prepare("UPDATE expenses SET doc_no = :doc, details = :det, amount = :amt, expense_date = :dt WHERE id = :eid AND project_id = :pid");
    $stmt->execute([':doc'=>$_POST['doc_no'] ?? null, ':det'=>$_POST['details'] ?? null, ':amt'=>(float)($_POST['amount'] ?? 0), ':dt'=>$_POST['expense_date'] ?? null, ':eid'=>$eid, ':pid'=>$pid]);
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) { json_response(['ok'=>true]); exit; }
    header("Location: /projects/{$pid}?tab=expenses"); exit;
}
// Attach vehicle to project
if ($method === 'POST' && preg_match('#^/projects/(\d+)/vehicles/attach$#', $uri, $m)) {
    if (!Auth::user()) { header("Location: /login"); exit; }
    if (!function_exists('csrf_check') || !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }
    $pid = (int)$m[1];
    $plate = trim($_POST['plate_no'] ?? '');
    $makeModel = trim($_POST['make_model'] ?? '');
    $driverId = isset($_POST['driver_employee_id']) && $_POST['driver_employee_id'] !== '' ? (int)$_POST['driver_employee_id'] : null;

    $pdo = Database::pdo();
    $pdo->beginTransaction();
    try {
        // Ensure vehicle exists by plate_no; create if not
        $vehId = null;
        if ($plate !== '') {
            $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE plate_no = :p LIMIT 1");
            $stmt->execute([':p' => $plate]);
            $vehId = $stmt->fetchColumn();
        }
        if (!$vehId) {
            $stmt = $pdo->prepare("INSERT INTO vehicles (plate_no, make_model) VALUES (:p, :m)");
            $stmt->execute([':p' => $plate, ':m' => $makeModel]);
            $vehId = (int)$pdo->lastInsertId();
        } else {
            if ($makeModel !== '') {
                $stmt = $pdo->prepare("UPDATE vehicles SET make_model = :m WHERE id = :vid");
                $stmt->execute([':m' => $makeModel, ':vid' => $vehId]);
            }
        }

        // Link in project_vehicles if missing; else update driver
        $stmt = $pdo->prepare("SELECT 1 FROM project_vehicles WHERE project_id = :pid AND vehicle_id = :vid");
        $stmt->execute([':pid' => $pid, ':vid' => $vehId]);
        $exists = (bool)$stmt->fetchColumn();
        if (!$exists) {
            $stmt = $pdo->prepare("INSERT INTO project_vehicles (project_id, vehicle_id, driver_employee_id) VALUES (:pid, :vid, :drv)");
            $stmt->execute([':pid' => $pid, ':vid' => $vehId, ':drv' => $driverId]);
        } else {
            $stmt = $pdo->prepare("UPDATE project_vehicles SET driver_employee_id = :drv WHERE project_id = :pid AND vehicle_id = :vid");
            $stmt->execute([':pid' => $pid, ':vid' => $vehId, ':drv' => $driverId]);
        }

        $pdo->commit();
    } catch (\Throwable $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo 'Eroare atașare vehicul';
        exit;
    }

    // Redirect to unified layout (no partial)
    header("Location: /projects/{$pid}?tab=vehicles");
    exit;
}

if ($method === 'POST' && preg_match('#^/projects/(\d+)/vehicles/(\d+)/detach$#', $uri, $m)) {
    if (!Auth::user()) { header("Location: /login"); exit; }
    if (!function_exists('csrf_check') || !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }
    $pid = (int)$m[1]; $vid = (int)$m[2];
    $pdo = Database::pdo();
    $stmt = $pdo->prepare("DELETE FROM project_vehicles WHERE project_id = :pid AND vehicle_id = :vid");
    $stmt->execute([':pid'=>$pid, ':vid'=>$vid]);
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) { json_response(['ok'=>true]); exit; }
    header("Location: /projects/{$pid}?tab=vehicles"); exit;
}
if ($method === 'POST' && preg_match('#^/projects/(\d+)/vehicles/(\d+)$#', $uri, $m)) {
    if (!Auth::user()) { header("Location: /login"); exit; }
    if (!function_exists('csrf_check') || !csrf_check($_POST['csrf'] ?? null)) { http_response_code(400); echo 'Bad CSRF'; exit; }
    $pid = (int)$m[1]; $vid = (int)$m[2];
    $pdo = Database::pdo();
    $stmt = $pdo->prepare("UPDATE vehicles SET plate_no = :p, make_model = :m WHERE id = :vid");
    $stmt->execute([':p'=>($_POST['plate_no'] ?? ''), ':m'=>($_POST['make_model'] ?? ''), ':vid'=>$vid]);
    if (isset($_POST['driver_employee_id']) && $_POST['driver_employee_id']!=='') {
        $stmt2 = $pdo->prepare("UPDATE project_vehicles SET driver_employee_id = :drv WHERE project_id = :pid AND vehicle_id = :vid");
        $stmt2->execute([':drv'=>(int)$_POST['driver_employee_id'], ':pid'=>$pid, ':vid'=>$vid]);
    }
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) { json_response(['ok'=>true]); exit; }
    header("Location: /projects/{$pid}?tab=vehicles"); exit;
}
// --- END EV CRUD ---



// ADDED: set hourly rate per employee+project
if ($method === 'POST' && preg_match('#^/projects/(\d+)/rates$#', $uri, $m)) {
    if (!Auth::user()) { 
        http_response_code(401); 
        echo 'Unauthorized'; 
        exit; 
    }

    require_role(['admin', 'manager']);

    $projectId = (int)$m[1]; 
    $totalHrs  = $_POST['total_hr'] ?? [];
    $rates     = $_POST['rate'] ?? [];

    if (!is_array($totalHrs) || empty($totalHrs)) {
        http_response_code(400);
        echo json_encode(['error' => 'Bad input']);
        exit;
    }

    $pdo = Database::pdo();

    // prepare once for efficiency
    $stmt = $pdo->prepare("
        INSERT INTO employee_project_rates (employee_id, project_id, valid_from, total_hr)
        VALUES (:eid, :pid, CURDATE(), :total_hr)
        ON DUPLICATE KEY UPDATE total_hr = VALUES(total_hr)
    ");

    foreach ($totalHrs as $employeeId => $empData) {
        // Skip if no employee id or invalid data
        if (!$employeeId || !is_array($empData)) continue;

        $payRate = isset($rates[$employeeId]) ? (float)$rates[$employeeId] : 0;

        // Only process if rate > 0 or hours exist
        if ($payRate <= 0 && empty($empData)) continue;

        // Add pay_rate into structure
        $empData['pay_rate'] = $payRate;

        // Encode as JSON
        $totalHrJson = json_encode($empData, JSON_UNESCAPED_UNICODE);

        // Save to DB
        $stmt->execute([
            ':eid'      => $employeeId,
            ':pid'      => $projectId,
            ':total_hr' => $totalHrJson
        ]);
    }

    $_SESSION['success'] = 'Rate updated successfully';
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit;
}





if ($method === 'POST' && preg_match('#^/projects/(\d+)/attendance/daily$#', $uri, $m)) {
    if (!Auth::user()) { http_response_code(401); echo 'Unauthorized'; exit; }
    require_role(['admin','manager']);
    $projectId = (int)$m[1];
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $workDate = $_POST['work_date'] ?? '';
    $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : null;
    if ($employeeId<=0 || !$workDate) { http_response_code(400); echo json_encode(['error'=>'Bad input']); exit; }
    $pdo = Database::pdo();
    // total hours that day
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(hours + overtime_hours),0) AS th FROM project_timesheets
                           WHERE project_id=:pid AND employee_id=:eid AND work_date=:d");
    $stmt->execute([':pid'=>$projectId, ':eid'=>$employeeId, ':d'=>$workDate]);
    $th = (float)($stmt->fetchColumn() ?: 0);
    $rate = null;
    if ($amount !== null && $th > 0) { $rate = $amount / $th; }
    // apply pay_rate (can be null if amount empty -> clears override)
    $stmt = $pdo->prepare("UPDATE project_timesheets
                           SET pay_rate = :rate, updated_at = NOW()
                           WHERE project_id=:pid AND employee_id=:eid AND work_date=:d");
    $stmt->execute([':rate'=>$rate, ':pid'=>$projectId, ':eid'=>$employeeId, ':d'=>$workDate]);
    echo json_encode(['ok'=>1,'hours'=>$th,'rate'=>$rate]); exit;
}
