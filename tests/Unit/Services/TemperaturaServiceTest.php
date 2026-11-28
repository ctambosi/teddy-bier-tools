<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\TemperaturaService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TemperaturaServiceTest extends TestCase
{
    /**
     * Definição da escala Fahrenheit: °F = 9×°C/5 + 32.
     *
     * @return array<string, array{float, float}>
     */
    public static function referenciaDefinicao(): array
    {
        return [
            'congelamento da água' => [0.0, 32.0],
            'ebulição da água' => [100.0, 212.0],
            'ponto em que as escalas coincidem' => [-40.0, -40.0],
        ];
    }

    #[DataProvider('referenciaDefinicao')]
    public function test_converte_celsius_para_fahrenheit(float $celsius, float $fahrenheit): void
    {
        $this->assertEqualsWithDelta($fahrenheit, TemperaturaService::celsiusParaFahrenheit($celsius), 1e-9);
    }

    #[DataProvider('referenciaDefinicao')]
    public function test_converte_fahrenheit_para_celsius(float $celsius, float $fahrenheit): void
    {
        $this->assertEqualsWithDelta($celsius, TemperaturaService::fahrenheitParaCelsius($fahrenheit), 1e-9);
    }

    /** @return array<string, array{array{celsius: ?string, fahrenheit: ?string}, float, float, string}> */
    public static function caracterizacao(): array
    {
        return [
            'informa Celsius' => [['celsius' => '20.0', 'fahrenheit' => null], 20.0, 68.0, 'celsius'],
            'informa Fahrenheit' => [['celsius' => null, 'fahrenheit' => '68.0'], 20.0, 68.0, 'fahrenheit'],
            'Celsius mínimo do Request' => [['celsius' => '-273.0', 'fahrenheit' => null], -273.0, -459.4, 'celsius'],
            'Celsius máximo do Request' => [['celsius' => '1000', 'fahrenheit' => null], 1000.0, 1832.0, 'celsius'],
            'Fahrenheit mínimo do Request' => [['celsius' => null, 'fahrenheit' => '-459'], -272.77777777777777, -459.0, 'fahrenheit'],
            'Fahrenheit máximo do Request' => [['celsius' => null, 'fahrenheit' => '2000'], 1093.3333333333333, 2000.0, 'fahrenheit'],
        ];
    }

    /** @param array{celsius: ?string, fahrenheit: ?string} $input */
    #[DataProvider('caracterizacao')]
    public function test_calcula_temperatura_a_partir_do_campo_informado(
        array $input,
        float $celsius,
        float $fahrenheit,
        string $campo,
    ): void {
        $resultado = TemperaturaService::calcularTemperatura($input);

        $this->assertEqualsWithDelta($celsius, $resultado['celsius'], 1e-9);
        $this->assertEqualsWithDelta($fahrenheit, $resultado['fahrenheit'], 1e-9);
        $this->assertSame($campo, $resultado['campo_informado']);
    }
}
