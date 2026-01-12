<?php
error_reporting(E_ALL); ini_set('display_errors','1');
function ok($label,$cond){ echo ($cond?"✅ ":"❌ ").$label.($cond?"":" (lipsește)")."<br>"; }
$base = __DIR__;
ok("src/EmployeeRepository.php", file_exists("$base/src/EmployeeRepository.php"));
ok("views/employees/index.php", file_exists("$base/views/employees/index.php"));
ok("views/employees/create.php", file_exists("$base/views/employees/create.php"));
ok("views/employees/edit.php", file_exists("$base/views/employees/edit.php"));
require "$base/config/helpers.php";
try {
  $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', env('DB_HOST','localhost'), env('DB_PORT','3306'), env('DB_NAME',''));
  $pdo = new PDO($dsn, env('DB_USER',''), env('DB_PASS',''), [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  echo "✅ Conexiune DB<br>";
  $pdo->query("SELECT 1 FROM employees LIMIT 1");
  echo "✅ Tabela employees există<br>";
} catch(Throwable $e){ echo "❌ ".$e->getMessage()."<br>"; }
