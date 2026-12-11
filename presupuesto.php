<?php
// Descarga de presupuestos (texto/PDF) generados por el taller.
declare(strict_types=1);
include_once __DIR__ . '/config.php';
include_once __DIR__ . '/seguridad.php';

tm_exigir_login();                       // ahora requiere sesión (antes era público)

$nombre = (string) ($_GET['f'] ?? 'PRES-2026-001.txt');
$ruta = tm_ruta_presupuesto_segura($nombre, RUTA_PRESUPUESTOS);   // bloquea el path traversal
if ($ruta === null) {
    http_response_code(404);
    exit('Presupuesto no encontrado');
}

$tipo = str_ends_with($ruta, '.pdf') ? 'application/pdf' : 'text/plain; charset=utf-8';
header('Content-Type: ' . $tipo);
header('Content-Disposition: inline; filename="' . basename($ruta) . '"');
header('X-Content-Type-Options: nosniff');
readfile($ruta);
