<?php
declare(strict_types=1);

namespace TallerMoreno\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../tarifas.php';

/**
 * Tests unitarios de tarifas.php (funciones puras, sin BD ni red).
 * Patrón AAA: Arrange (datos) - Act (llamada) - Assert (comprobación).
 */
final class TarifasTest extends TestCase
{
    private const DELTA = 0.001;

    public static function tarifasConocidas(): array
    {
        return [
            'revisión'    => ['revision', 45.00],
            'frenos'      => ['frenos', 90.00],
            'emisión'     => ['emision', 35.00],
            'diagnóstico' => ['diagnostico', 55.00],
        ];
    }

    #[DataProvider('tarifasConocidas')]
    #[TestDox('La tarifa base de $tipo es $esperada EUR')]
    public function testTarifaBasePorTipo(string $tipo, float $esperada): void
    {
        // Act
        $tarifa = tarifa_por_tipo($tipo);

        // Assert
        $this->assertEqualsWithDelta($esperada, $tarifa, self::DELTA);
    }

    #[TestDox('Un tipo desconocido tiene tarifa 0')]
    public function testTipoDesconocidoTieneTarifaCero(): void
    {
        $this->assertEqualsWithDelta(0.0, tarifa_por_tipo('chapa'), self::DELTA);
    }

    #[TestDox('El tipo distingue mayúsculas: "Frenos" no es "frenos" (comportamiento actual)')]
    public function testTipoDistingueMayusculas(): void
    {
        $this->assertEqualsWithDelta(0.0, tarifa_por_tipo('Frenos'), self::DELTA);
    }

    #[TestDox('Sin minutos de mano de obra el precio es solo la tarifa base')]
    public function testSinManoDeObraSoloTarifaBase(): void
    {
        // Arrange
        $tipo = 'revision';
        $minutos = 0;

        // Act
        $precio = calcular_precio($tipo, $minutos);

        // Assert
        $this->assertEqualsWithDelta(45.00, $precio, self::DELTA);
    }

    public static function preciosDelPanel(): array
    {
        // Mismos valores que muestra panel.php: calcular_precio(tipo, 60, 2)
        return [
            'frenos'   => ['frenos', 118.00],
            'revisión' => ['revision', 73.00],
            'emisión'  => ['emision', 63.00],
        ];
    }

    #[DataProvider('preciosDelPanel')]
    #[TestDox('Con 60 min y 2 años, $tipo cuesta $esperado EUR (lo que muestra el panel)')]
    public function testPrecioCoincideConElPanel(string $tipo, float $esperado): void
    {
        $this->assertEqualsWithDelta($esperado, calcular_precio($tipo, 60, 2), self::DELTA);
    }

    #[TestDox('La mano de obra se cobra a 28 EUR/hora en proporción (30 min = 14 EUR)')]
    public function testManoDeObraProporcional(): void
    {
        $this->assertEqualsWithDelta(104.00, calcular_precio('frenos', 30), self::DELTA);
    }

    #[TestDox('Los minutos negativos se tratan como 0')]
    public function testMinutosNegativosComoCero(): void
    {
        $this->assertEqualsWithDelta(45.00, calcular_precio('revision', -30), self::DELTA);
    }

    #[TestDox('Los minutos llegados como texto numérico se convierten ("60")')]
    public function testMinutosComoTexto(): void
    {
        $this->assertEqualsWithDelta(73.00, calcular_precio('revision', '60'), self::DELTA);
    }

    #[TestDox('Los minutos no numéricos cuentan como 0')]
    public function testMinutosNoNumericos(): void
    {
        $this->assertEqualsWithDelta(45.00, calcular_precio('revision', 'abc'), self::DELTA);
    }

    #[TestDox('Con 2 años de fidelidad no hay descuento')]
    public function testSinDescuentoConDosAnios(): void
    {
        $this->assertEqualsWithDelta(73.00, calcular_precio('revision', 60, 2), self::DELTA);
    }

    #[TestDox('A partir de 3 años de fidelidad se aplica un 10 % de descuento')]
    public function testDescuentoConTresAnios(): void
    {
        // 73,00 x 0,9 = 65,70
        $this->assertEqualsWithDelta(65.70, calcular_precio('revision', 60, 3), self::DELTA);
    }

    #[TestDox('El descuento no crece con más años (10 años = mismo 10 %)')]
    public function testDescuentoNoAcumulativo(): void
    {
        $this->assertEqualsWithDelta(65.70, calcular_precio('revision', 60, 10), self::DELTA);
    }

    #[TestDox('El precio se redondea a 2 decimales (7 min de revisión = 48,27)')]
    public function testRedondeoADosDecimales(): void
    {
        // 45 + 7 x 28 / 60 = 48,2666... -> 48,27
        $this->assertSame(48.27, calcular_precio('revision', 7));
    }

    #[TestDox('Un tipo desconocido solo cobra la mano de obra (comportamiento actual, ver informe)')]
    public function testTipoDesconocidoSoloManoDeObra(): void
    {
        $this->assertEqualsWithDelta(28.00, calcular_precio('chapa', 60), self::DELTA);
    }
}
