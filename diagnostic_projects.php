<?php
declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');

echo "DUCON CRM – Projects Module Diagnostics\n";
echo "======================================\n\n";

$root = __DIR__;
echo "Document root (this file location): $root\n";

// 1) Check index.php presence and content
$indexPath = $root . '/index.php';
if (!is_file($indexPath)) {
  echo "\n[ERROR] index.php NOT found next to this file. Upload this diagnostic into the SAME folder as your app's index.php.\n";
  exit;
}
$index = file_get_contents($indexPath);
$hasRoutes = (strpos($index, 'Projects module routes') !== false) || (strpos($index, 'BEGIN: Projects module wiring') !== false);
echo "\n[INDEX]\n- Path: $indexPath\n- Size: ".strlen($index)." bytes\n- Contains projects routes snippet: ".($hasRoutes ? 'YES' : 'NO')."\n";

// 2) Check required repo/service files
$need = [
  '/src/ProjectRepository.php',
  '/src/ProjectTimesheetRepository.php',
  '/src/EmployeeFinanceRepository.php',
  '/src/EmployeeRateService.php',
  '/views/projects/index.php',
  '/views/projects/show.php',
  '/views/employees/finance.php',
];
echo "\n[FILES]\n";
foreach ($need as $rel) {
  $p = $root . $rel;
  echo (is_file($p) ? "[OK] " : "[MISS] ") . $rel . "\n";
}

// 3) Check .htaccess rewrite vs. front controller
$ht = $root.'/.htaccess';
if (is_file($ht)) {
  $htc = file_get_contents($ht);
  $usesFront = (strpos($htc, 'RewriteRule ^ index.php') !== false);
  echo "\n[.htaccess]\n- Present: YES\n- Has front controller rule to index.php: ".($usesFront?'YES':'NO/UNKNOWN')."\n";
} else {
  echo "\n[.htaccess]\n- Present: NO (if requests bypass index.php, routes won't work)\n";
}

// 4) Try DB and tables (if Database.php exists)
require_once $root.'/config/helpers.php';
if (is_file($root.'/src/Database.php')) {
  require_once $root.'/src/Database.php';
  echo "\n[DATABASE]\n";
  try {
    $pdo = Database::pdo();
    echo "- Connected: YES\n";
    $tables = ['projects','project_employees','project_timesheets','employee_project_rates','employee_payments','employee_adjustments'];
    foreach ($tables as $t) {
      $exists = false;
      try {
        $pdo->query("SELECT 1 FROM `$t` LIMIT 1");
        $exists = true;
      } catch (Throwable $e) { $exists = false; }
      echo ($exists ? "[OK] " : "[MISS] ") . $t . "\n";
    }
  } catch (Throwable $e) {
    echo "- Connected: NO -> ".$e->getMessage()."\n";
  }
} else {
  echo "\n[DATABASE]\n- src/Database.php not found; cannot test DB.\n";
}

// 5) Quick request simulation – see if /projects route likely matches
$routesHint = ($hasRoutes ? "Routes snippet found in index.php – /projects should render if tables+views exist." : "Routes snippet NOT found – you likely didn't replace or patch the correct index.php.");
echo "\n[ROUTER]\n- $routesHint\n";

echo "\n[TIPS]\n";
echo "1) If FILES show [MISS], re-upload those files into the exact paths.\n";
echo "2) If DATABASE tables are [MISS], import database/003_projects_module.sql.\n";
echo "3) If .htaccess lacks front-controller rule, ensure requests hit index.php (or add RewriteRule to index.php).\n";
echo "4) After fixes, open /projects and /employees/{id}/finance in the browser.\n";
