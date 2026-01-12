<?php
/**
 * config/db.php
 * Conexiune PDO la baza de date MySQL
 */

putenv('APP_DEBUG=1'); // lasă 1 cât testezi; pune 0 după

// Variabile de mediu
putenv('DB_HOST=localhost');
putenv('DB_PORT=3306');
putenv('DB_NAME=tuningma_crm_db');
putenv('DB_USER=tuningma_tuningma');
putenv('DB_PASS=b?*2esJ95@#Okc7L');
putenv('DB_CHARSET=utf8mb4');

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

    $host = getenv('DB_HOST');
    $port = getenv('DB_PORT');
    $db   = getenv('DB_NAME');
    $user = getenv('DB_USER');
    $pass = getenv('DB_PASS');
    $charset = getenv('DB_CHARSET') ?: 'utf8mb4';

    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo "<h3>Eroare conectare DB:</h3>";
        echo "<p>Host: $host<br>Port: $port<br>DB: $db<br>User: $user</p>";
        echo "<p><strong>Detaliu:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
        exit;
    }

    return $pdo;
}
