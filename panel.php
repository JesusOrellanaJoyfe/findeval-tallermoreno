<?php
// Panel de citas y presupuestos del taller.
declare(strict_types=1);
include_once __DIR__ . '/db.php';
include_once __DIR__ . '/tarifas.php';
include_once __DIR__ . '/seguridad.php';

tm_exigir_login();

const ESTADOS_VALIDOS = ['pendiente', 'en_taller', 'listo', 'entregado'];
$aviso = '';

// Cambio de estado de una cita (consulta preparada + lista blanca de estados).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cita_id'], $_POST['estado'])) {
    tm_verificar_csrf();
    $id = filter_input(INPUT_POST, 'cita_id', FILTER_VALIDATE_INT);
    $estado = (string) $_POST['estado'];
    if ($id !== false && $id !== null && in_array($estado, ESTADOS_VALIDOS, true)) {
        $stmt = $conn->prepare('UPDATE citas SET estado = ? WHERE id = ?');
        $stmt->bind_param('si', $estado, $id);
        $stmt->execute();
    } else {
        $aviso = 'Datos no válidos';
    }
}

// Añadir una observación a una cita (consulta preparada).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nota_id'], $_POST['nota'])) {
    tm_verificar_csrf();
    $id = filter_input(INPUT_POST, 'nota_id', FILTER_VALIDATE_INT);
    $nota = trim((string) $_POST['nota']);
    if ($id !== false && $id !== null && $nota !== '') {
        $stmt = $conn->prepare("UPDATE citas SET observaciones = CONCAT(observaciones, ' ', ?) WHERE id = ?");
        $stmt->bind_param('si', $nota, $id);
        $stmt->execute();
    } else {
        $aviso = 'Datos no válidos';
    }
}

$res = $conn->query('SELECT c.id, c.fecha, c.matricula, c.tipo, c.estado, c.observaciones, cl.nombre AS cliente
                     FROM citas c JOIN clientes cl ON cl.id = c.cliente_id
                     ORDER BY c.fecha');
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>Panel de citas — Taller Moreno</title></head>
<body>
  <h2>Citas de la semana — bienvenido, <?= h($_SESSION['usuario']) ?></h2>
  <?php if ($aviso) { echo '<p style="color:red">' . h($aviso) . '</p>'; } ?>
  <table border="1" cellpadding="6">
    <tr><th>Fecha</th><th>Cliente</th><th>Matrícula</th><th>Tipo</th><th>Precio</th><th>Estado</th><th>Observaciones</th></tr>
    <?php while ($fila = $res->fetch_assoc()) { ?>
    <tr>
      <td><?= h($fila['fecha']) ?></td>
      <td><?= h($fila['cliente']) ?></td>
      <td><?= h($fila['matricula']) ?></td>
      <td><?= h($fila['tipo']) ?></td>
      <td><?= h((string) calcular_precio($fila['tipo'], 60, 2)) ?> EUR</td>
      <td><?= h($fila['estado']) ?></td>
      <td><?= h($fila['observaciones']) ?></td>
    </tr>
    <?php } ?>
  </table>

  <h3>Cambiar estado de una cita</h3>
  <form method="post" action="panel.php">
    <?= tm_campo_csrf() ?>
    <label for="cita_id">Cita nº:</label> <input id="cita_id" name="cita_id" size="4">
    <label for="estado">Estado:</label>
    <select id="estado" name="estado">
      <?php foreach (ESTADOS_VALIDOS as $e) { echo '<option>' . h($e) . '</option>'; } ?>
    </select>
    <button type="submit">Actualizar</button>
  </form>

  <h3>Añadir nota a una cita</h3>
  <form method="post" action="panel.php">
    <?= tm_campo_csrf() ?>
    <label for="nota_id">Cita nº:</label> <input id="nota_id" name="nota_id" size="4">
    <label for="nota">Nota:</label> <input id="nota" name="nota" size="40">
    <button type="submit">Añadir nota</button>
  </form>

  <p><a href="subir.php">Subir foto del coche</a> · <a href="presupuesto.php">Ver presupuesto</a> · <a href="salir.php">Salir</a></p>
</body>
</html>
