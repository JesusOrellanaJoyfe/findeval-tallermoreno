<?php
// Conexión a la base de datos.
declare(strict_types=1);
include_once __DIR__ . '/config.php';

// Los errores de mysqli lanzan excepciones (se registran, no se muestran en pantalla).
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// En producción los errores se registran, nunca se muestran al usuario
// (display_errors lo fuerza a Off el pool PHP-FPM; aquí se deja explícito).
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
mysqli_set_charset($conn, 'utf8mb4');
