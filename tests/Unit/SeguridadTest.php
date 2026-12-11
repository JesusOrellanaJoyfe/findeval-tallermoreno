<?php
declare(strict_types=1);

namespace TallerMoreno\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../seguridad.php';

/**
 * Tests de regresión de seguridad del saneado de rutas de presupuesto.php.
 * Garantizan que el path traversal corregido no pueda volver a aparecer.
 */
final class SeguridadTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = realpath(__DIR__ . '/../../presupuestos');
        self::assertNotFalse($this->base, 'No existe la carpeta presupuestos');
    }

    #[TestDox('Un nombre legítimo (.txt existente) devuelve su ruta real')]
    public function testNombreLegitimo(): void
    {
        $ruta = tm_ruta_presupuesto_segura('PRES-2026-001.txt', $this->base);
        $this->assertNotNull($ruta);
        $this->assertStringEndsWith('PRES-2026-001.txt', $ruta);
    }

    public static function payloadsTraversal(): array
    {
        return [
            'subir a config'    => ['../config.php'],
            'ruta de sistema'   => ['../../../../etc/passwd'],
            'con barra windows' => ['..\\config.php'],
            'absoluta'          => ['/etc/passwd'],
            'php directo'       => ['PRES-2026-001.php'],
            'oculto'            => ['.env'],
            'vacio'             => [''],
        ];
    }

    #[DataProvider('payloadsTraversal')]
    #[TestDox('Se rechaza el payload de traversal: $payload')]
    public function testRechazaTraversal(string $payload): void
    {
        $this->assertNull(tm_ruta_presupuesto_segura($payload, $this->base));
    }

    #[TestDox('h() escapa el XSS: <script> se convierte en entidades')]
    public function testEscapeXss(): void
    {
        $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', h('<script>alert(1)</script>'));
    }
}
