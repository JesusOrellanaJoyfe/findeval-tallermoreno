<?php
// Utilidades de seguridad compartidas (sesión, CSRF, escape y saneado de rutas).
declare(strict_types=1);

/** Arranca la sesión con cookies seguras (refuerza lo que ya aplica el pool PHP-FPM). */
function tm_iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_start([
        'cookie_httponly' => true,
        'cookie_secure'   => true,
        'cookie_samesite' => 'Strict',
        'use_strict_mode' => true,
        'use_only_cookies' => true,
    ]);
}

/** Exige sesión iniciada; si no, redirige al login. */
function tm_exigir_login(): void
{
    tm_iniciar_sesion();
    if (empty($_SESSION['usuario'])) {
        header('Location: login.php');
        exit;
    }
}

/** Devuelve (y crea si hace falta) el token anti-CSRF de la sesión. */
function tm_token_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Campo oculto con el token, listo para incrustar en un formulario. */
function tm_campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . h(tm_token_csrf()) . '">';
}

/** Corta la petición si el token CSRF no es válido (comparación en tiempo constante). */
function tm_verificar_csrf(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $enviado)) {
        http_response_code(403);
        exit('Peticion no autorizada (CSRF)');
    }
}

/** Escape de salida HTML (contra XSS). */
function h(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/**
 * Devuelve la ruta segura de un presupuesto dentro de $base, o null si el nombre
 * intenta salir del directorio o no es un fichero permitido (.txt/.pdf).
 * Evita el path traversal: se queda solo con el nombre de fichero (basename) y
 * comprueba que la ruta final sigue dentro de $base.
 */
function tm_ruta_presupuesto_segura(string $nombre, string $base): ?string
{
    $nombre = basename($nombre);                 // descarta ../ y rutas absolutas
    if ($nombre === '' || $nombre[0] === '.') {
        return null;
    }
    if (!preg_match('/^[A-Za-z0-9._-]+\.(txt|pdf)$/', $nombre)) {
        return null;                             // solo nombres simples .txt/.pdf
    }
    $ruta = $base . DIRECTORY_SEPARATOR . $nombre;
    $real = realpath($ruta);
    $baseReal = realpath($base);
    if ($real === false || $baseReal === false || !str_starts_with($real, $baseReal . DIRECTORY_SEPARATOR)) {
        return null;                             // fuera del directorio permitido
    }
    return $real;
}
