<?php
error_reporting(E_ALL); ini_set('display_errors','1');
$code = file_get_contents(__DIR__ . '/index.php');
$needles = [
    "require __DIR__ . '/src/EmployeeRepository.php';",
    "if ($uri === '/employees') {",
    "if ($uri === '/employees/create') {",
    "preg_match('#^/employees/(\\\\d+)/edit$#'",
    "preg_match('#^/employees/(\\\\d+)/delete$#'",
];
foreach ($needles as $n) {
    echo (strpos($code, $n) !== false ? "✅ " : "❌ ") . htmlspecialchars($n) . "<br>";
}
