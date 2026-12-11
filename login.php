<?php
// Acceso al panel del taller.
declare(strict_types=1);
include_once __DIR__ . '/db.php';
include_once __DIR__ . '/seguridad.php';

tm_iniciar_sesion();            // ya NO se acepta el id de sesión por ?sid= (fijación de sesión)

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tm_verificar_csrf();

    $email    = (string) ($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    // Consulta preparada: el email no se concatena en el SQL (evita inyección).
    $stmt = $conn->prepare('SELECT id, nombre, password FROM personal WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();

    $ok = false;
    if ($fila) {
        $hash = (string) $fila['password'];
        if (preg_match('/^[a-f0-9]{32}$/i', $hash)) {
            // Hash heredado en MD5: se acepta una vez y se migra a password_hash.
            if (hash_equals($hash, md5($password))) {
                $ok = true;
                $nuevo = password_hash($password, PASSWORD_DEFAULT);
                $up = $conn->prepare('UPDATE personal SET password = ? WHERE id = ?');
                $up->bind_param('si', $nuevo, $fila['id']);
                $up->execute();
            }
        } elseif (password_verify($password, $hash)) {
            $ok = true;
        }
    }

    if ($ok) {
        session_regenerate_id(true);           // nuevo id tras autenticar (evita fijación)
        $_SESSION['usuario'] = $fila['nombre'];
        $_SESSION['usuario_id'] = $fila['id'];
        header('Location: panel.php');
        exit;
    }
    $error = 'Credenciales incorrectas';
}
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>Acceso — Taller Moreno</title></head>
<body>
  <h2>Panel del taller — acceso</h2>
  <?php if ($error) { echo '<p style="color:red">' . h($error) . '</p>'; } ?>
  <form method="post" action="login.php">
    <?= tm_campo_csrf() ?>
    <label for="email">Email:</label> <input type="text" id="email" name="email"><br><br>
    <label for="password">Clave:</label> <input type="password" id="password" name="password"><br><br>
    <button type="submit">Entrar</button>
  </form>
</body>
</html>
