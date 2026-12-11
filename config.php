<?php
// Configuración de la aplicación — Taller Moreno S.L.
// Los secretos se leen del entorno (variables o ficheros de secreto de Docker),
// NO se escriben en el código. Valores por defecto solo para desarrollo local.
declare(strict_types=1);

/** Lee un secreto de un fichero (DB_PASS_FILE) o de una variable de entorno, con valor por defecto. */
function tm_secreto(string $var, string $varFichero, string $porDefecto): string
{
    $fichero = getenv($varFichero);
    if ($fichero !== false && is_readable($fichero)) {
        return trim((string) file_get_contents($fichero));
    }
    $valor = getenv($var);
    return $valor !== false ? $valor : $porDefecto;
}

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_USER', getenv('DB_USER') ?: 'tallermoreno');
define('DB_PASS', tm_secreto('DB_PASS', 'DB_PASS_FILE', 'cambiame_en_desarrollo'));
define('DB_NAME', getenv('DB_NAME') ?: 'tallermoreno');
define('APP_SECRET', tm_secreto('APP_SECRET', 'APP_SECRET_FILE', 'cambiame_en_desarrollo'));
define('RUTA_PRESUPUESTOS', __DIR__ . '/presupuestos');
define('RUTA_UPLOADS', __DIR__ . '/uploads');
