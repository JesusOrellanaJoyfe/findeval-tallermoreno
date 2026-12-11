<?php
declare(strict_types=1);

namespace TallerMoreno\Tests\Integration;

use mysqli;
use mysqli_sql_exception;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../tarifas.php';

/**
 * Tests de integración contra una BD MySQL 8.0 REAL de pruebas
 * (tests/compose.test.yaml), creada con los mismos scripts que producción:
 * setup.sql + deploy/db/init/02-usuario.sh.
 *
 * Se conecta con el usuario de la aplicación (no root), así que además de la
 * lógica de datos se comprueba el mínimo privilegio del req. 5.
 * Cada test corre dentro de una transacción que se deshace en tearDown:
 * los tests no dependen unos de otros ni dejan datos cambiados.
 */
final class BaseDatosTest extends TestCase
{
    /** Código MySQL "comando denegado al usuario" */
    private const ER_TABLEACCESS_DENIED = 1142;

    private static ?mysqli $conn = null;

    public static function setUpBeforeClass(): void
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $pass = trim((string) file_get_contents((string) getenv('TM_DB_PASS_FILE')));

        // La primera vez MySQL tarda en crear la BD: se reintenta hasta 60 s
        $ultimoError = null;
        for ($i = 0; $i < 30; $i++) {
            try {
                self::$conn = new mysqli(
                    (string) getenv('TM_DB_HOST'),
                    (string) getenv('TM_DB_USER'),
                    $pass,
                    (string) getenv('TM_DB_NAME')
                );
                self::$conn->set_charset('utf8mb4');
                return;
            } catch (mysqli_sql_exception $e) {
                $ultimoError = $e;
                sleep(2);
            }
        }
        self::fail('No se pudo conectar con la BD de pruebas: ' . $ultimoError?->getMessage());
    }

    public static function tearDownAfterClass(): void
    {
        self::$conn?->close();
        self::$conn = null;
    }

    protected function setUp(): void
    {
        self::$conn->begin_transaction();
    }

    protected function tearDown(): void
    {
        self::$conn->rollback();
    }

    /** Ejecuta una sentencia y devuelve el código de error MySQL (0 si no hay error). */
    private function codigoDeError(string $sql): int
    {
        try {
            self::$conn->query($sql);
            return 0;
        } catch (mysqli_sql_exception $e) {
            return $e->getCode();
        }
    }

    #[TestDox('La BD se crea con los datos de ejemplo: 3 citas, 3 clientes y 2 empleados')]
    public function testDatosDeEjemplo(): void
    {
        $citas = (int) self::$conn->query('SELECT COUNT(*) FROM citas')->fetch_row()[0];
        $clientes = (int) self::$conn->query('SELECT COUNT(*) FROM clientes')->fetch_row()[0];
        $personal = (int) self::$conn->query('SELECT COUNT(*) FROM personal')->fetch_row()[0];

        $this->assertSame([3, 3, 2], [$citas, $clientes, $personal]);
    }

    #[TestDox('La consulta del panel devuelve las citas ordenadas por fecha con el nombre del cliente')]
    public function testConsultaDelPanel(): void
    {
        // Arrange: misma consulta que panel.php
        $sql = 'SELECT c.id, c.fecha, c.matricula, c.tipo, c.estado, c.observaciones, cl.nombre AS cliente
                FROM citas c JOIN clientes cl ON cl.id = c.cliente_id
                ORDER BY c.fecha';

        // Act
        $filas = self::$conn->query($sql)->fetch_all(MYSQLI_ASSOC);

        // Assert
        $this->assertCount(3, $filas);
        $this->assertSame(['Marta Pinto', 'Luis Arroyo', 'Nerea Gil'], array_column($filas, 'cliente'));
        $this->assertSame('2026-12-01', $filas[0]['fecha']);
    }

    #[TestDox('Todas las citas tienen un tipo con tarifa (ninguna saldría a 0 EUR de base)')]
    public function testTiposDeLaBdTienenTarifa(): void
    {
        $tipos = array_column(self::$conn->query('SELECT DISTINCT tipo FROM citas')->fetch_all(MYSQLI_ASSOC), 'tipo');

        foreach ($tipos as $tipo) {
            $this->assertGreaterThan(0.0, tarifa_por_tipo($tipo), "El tipo '$tipo' no tiene tarifa");
        }
    }

    #[TestDox('El usuario de la app puede cambiar el estado de una cita (UPDATE)')]
    public function testPuedeCambiarEstado(): void
    {
        // Act
        $sentencia = self::$conn->prepare('UPDATE citas SET estado = ? WHERE id = ?');
        $estado = 'en_taller';
        $id = 1;
        $sentencia->bind_param('si', $estado, $id);
        $sentencia->execute();

        // Assert
        $this->assertSame(1, $sentencia->affected_rows);
        $leido = self::$conn->query('SELECT estado FROM citas WHERE id = 1')->fetch_row()[0];
        $this->assertSame('en_taller', $leido);
    }

    #[TestDox('El usuario de la app NO puede borrar citas (DELETE denegado)')]
    public function testNoPuedeBorrar(): void
    {
        $this->assertSame(self::ER_TABLEACCESS_DENIED, $this->codigoDeError('DELETE FROM citas WHERE id = 1'));
    }

    #[TestDox('El usuario de la app NO puede insertar filas (INSERT denegado)')]
    public function testNoPuedeInsertar(): void
    {
        $sql = "INSERT INTO personal (nombre, email, password) VALUES ('x', 'x@x.es', 'x')";
        $this->assertSame(self::ER_TABLEACCESS_DENIED, $this->codigoDeError($sql));
    }

    #[TestDox('El usuario de la app NO puede borrar tablas (DROP denegado)')]
    public function testNoPuedeBorrarTablas(): void
    {
        $this->assertSame(self::ER_TABLEACCESS_DENIED, $this->codigoDeError('DROP TABLE citas'));
    }

    #[TestDox('El usuario de la app NO puede leer la tabla de usuarios de MySQL')]
    public function testNoPuedeLeerUsuariosDeMysql(): void
    {
        $this->assertSame(self::ER_TABLEACCESS_DENIED, $this->codigoDeError('SELECT user FROM mysql.user'));
    }

    #[TestDox('El usuario de la app NO puede leer ficheros del servidor (LOAD_FILE devuelve NULL)')]
    public function testNoPuedeLeerFicheros(): void
    {
        $resultado = self::$conn->query("SELECT LOAD_FILE('/etc/passwd')")->fetch_row()[0];
        $this->assertNull($resultado);
    }
}
