<?php
// Estado del servidor para el soporte (sin phpinfo: no se exponen versiones ni configuración).
declare(strict_types=1);
include_once __DIR__ . '/seguridad.php';

tm_exigir_login();

header('Content-Type: text/plain; charset=utf-8');
echo "Taller Moreno - estado del servicio\n";
echo "Aplicacion: OK\n";
echo "Fecha: " . date('Y-m-d H:i:s') . "\n";
