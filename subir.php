<?php
// Subida de fotografías del vehículo que trae el cliente.
declare(strict_types=1);
include_once __DIR__ . '/config.php';
include_once __DIR__ . '/seguridad.php';

tm_exigir_login();

const TIPOS_IMAGEN = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const MAX_BYTES = 5 * 1024 * 1024;       // 5 MB, coherente con Apache/PHP
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto'])) {
    tm_verificar_csrf();
    $foto = $_FILES['foto'];

    if ($foto['error'] !== UPLOAD_ERR_OK) {
        $mensaje = 'Error al subir el fichero';
    } elseif ($foto['size'] <= 0 || $foto['size'] > MAX_BYTES) {
        $mensaje = 'La imagen supera el tamaño permitido (5 MB)';
    } else {
        // El tipo se decide por el CONTENIDO (no por el nombre ni el Content-Type del cliente).
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($foto['tmp_name']);
        if (!isset(TIPOS_IMAGEN[$mime])) {
            $mensaje = 'Solo se admiten imágenes JPG, PNG o WEBP';
        } else {
            // Nombre aleatorio con extensión segura: nunca .php y nunca el nombre del cliente.
            $nombre = bin2hex(random_bytes(16)) . '.' . TIPOS_IMAGEN[$mime];
            if (move_uploaded_file($foto['tmp_name'], RUTA_UPLOADS . '/' . $nombre)) {
                $mensaje = 'Foto guardada correctamente (' . $nombre . ')';
            } else {
                $mensaje = 'No se pudo guardar la foto';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>Subir foto — Taller Moreno</title></head>
<body>
  <h2>Foto del vehiculo</h2>
  <?php if ($mensaje) { echo '<p>' . h($mensaje) . '</p>'; } ?>
  <form method="post" action="subir.php" enctype="multipart/form-data">
    <?= tm_campo_csrf() ?>
    <label for="foto">Imagen:</label>
    <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
    <button type="submit">Guardar</button>
  </form>
  <p><a href="panel.php">Volver al panel</a></p>
</body>
</html>
