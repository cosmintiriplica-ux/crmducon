<?php
/**
 * config/helpers.php — funcții ajutătoare globale
 */
declare(strict_types=1);

// Pornim sesiunea dacă nu e pornită deja
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * Funcție pentru citirea variabilelor de mediu (fallback la valoare implicită)
 */
if (!function_exists('env')) {
    function env(string $key, $default = null) {
        $value = getenv($key);
        return $value === false ? $default : $value;
    }
}

/**
 * Escapare HTML sigură (pentru output în pagină)
 */
if (!function_exists('e')) {
    function e(?string $value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Token CSRF simplu, stocat în sesiune
 */
if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

/**
 * Verificare token CSRF
 */
if (!function_exists('csrf_check')) {
    function csrf_check(?string $token): bool {
        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}
