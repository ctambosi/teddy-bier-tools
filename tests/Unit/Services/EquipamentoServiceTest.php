<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\EquipamentoService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EquipamentoServiceTest extends TestCase
{
    /**
     * Geometria do cilindro: V = π·r²·h; cm³ / 1000 = L, menos a perda, arredondado a 2 casas.
     *
     * @return array<string, array{float, float, float, float}>
     */
    public static function referenciaGeometria(): array
    {
        return [
            'diâmetro 40 cm, altura 30 cm' => [40.0, 30.0, 0.0, 37.70],
            'diâmetro 30 cm, altura 20 cm, perda 2 L' => [30.0, 20.0, 2.0, 12.14],
        ];
    }

    #[DataProvider('referenciaGeometria')]
    public function test_calcula_volume_do_mosto_pela_geometria(float $diametro, float $altura, float $perda, float $esperado): void
    {
        $this->assertEqualsWithDelta($esperado, EquipamentoService::calcularVolumeMosto($diametro, $altura, $perda), 1e-9);
    }

    /** @return array<string, array{float, float, float, float}> */
    public static function caracterizacaoVolume(): array
    {
        return [
            'perda maior que o volume vira zero' => [10.0, 1.0, 5.0, 0.0],
            'mínimos do Request arredondam para zero' => [1.0, 0.1, 0.0, 0.0],
            'máximos do Request' => [500.0, 1000.0, 0.0, 196349.54],
        ];
    }

    #[DataProvider('caracterizacaoVolume')]
    public function test_calcula_volume_do_mosto_nos_limites(float $diametro, float $altura, float $perda, float $esperado): void
    {
        $this->assertEqualsWithDelta($esperado, EquipamentoService::calcularVolumeMosto($diametro, $altura, $perda), 1e-9);
    }

    /**
     * Relação de polias: n₁·D₁ = n₂·D₂. Motor de 1750 RPM, polia de 100 mm movendo polia de 200 mm → 875 RPM.
     *
     * @return array<string, array{?float, ?float, ?float, ?float, array{campo: string, valor: int|float, unidade: string}}>
     */
    public static function referenciaPolias(): array
    {
        return [
            'calcula n2' => [1750.0, 100.0, null, 200.0, ['campo' => 'n2', 'valor' => 875, 'unidade' => 'RPM']],
            'calcula n1' => [null, 100.0, 875.0, 200.0, ['campo' => 'n1', 'valor' => 1750, 'unidade' => 'RPM']],
            'calcula d1' => [1750.0, null, 875.0, 200.0, ['campo' => 'd1', 'valor' => 100.0, 'unidade' => 'mm']],
            'calcula d2' => [1750.0, 100.0, 875.0, null, ['campo' => 'd2', 'valor' => 200.0, 'unidade' => 'mm']],
        ];
    }

    /** @param array{campo: string, valor: int|float, unidade: string} $esperado */
    #[DataProvider('referenciaPolias')]
    public function test_calcula_o_campo_em_branco_da_relacao_de_polias(?float $n1, ?float $d1, ?float $n2, ?float $d2, array $esperado): void
    {
        $this->assertPolia($esperado, EquipamentoService::calcularPolia($n1, $d1, $n2, $d2));
    }

    /** @return array<string, array{?float, ?float, ?float, ?float, array{campo: string, valor: int|float, unidade: string}}> */
    public static function caracterizacaoPolias(): array
    {
        return [
            'RPM arredonda para inteiro' => [1450.0, 63.0, null, 180.0, ['campo' => 'n2', 'valor' => 508, 'unidade' => 'RPM']],
            'diâmetro arredonda para 1 casa' => [1450.0, null, 500.0, 180.0, ['campo' => 'd1', 'valor' => 62.1, 'unidade' => 'mm']],
            // Saída atual: nos limites do Request a rotação pode arredondar para 0 RPM (#34).
            'mínimo: n1 arredonda para 0 RPM' => [null, 10000.0, 1.0, 1.0, ['campo' => 'n1', 'valor' => 0, 'unidade' => 'RPM']],
            'máximo: n2' => [100000.0, 10000.0, null, 1.0, ['campo' => 'n2', 'valor' => 1000000000, 'unidade' => 'RPM']],
            'máximo: d1' => [1.0, null, 100000.0, 1.0, ['campo' => 'd1', 'valor' => 100000.0, 'unidade' => 'mm']],
        ];
    }

    /** @param array{campo: string, valor: int|float, unidade: string} $esperado */
    #[DataProvider('caracterizacaoPolias')]
    public function test_arredonda_o_resultado_das_polias(?float $n1, ?float $d1, ?float $n2, ?float $d2, array $esperado): void
    {
        $this->assertPolia($esperado, EquipamentoService::calcularPolia($n1, $d1, $n2, $d2));
    }

    /**
     * RPM volta inteiro e diâmetro volta float: a tela exibe o valor como chega.
     *
     * @param  array{campo: string, valor: int|float, unidade: string}  $esperado
     * @param  array{campo: string, valor: int|float, unidade: string}  $obtido
     */
    private function assertPolia(array $esperado, array $obtido): void
    {
        $this->assertSame($esperado['campo'], $obtido['campo']);
        $this->assertSame($esperado['unidade'], $obtido['unidade']);
        $this->assertEqualsWithDelta($esperado['valor'], $obtido['valor'], 1e-9);
        $esperado['unidade'] === 'RPM' ? $this->assertIsInt($obtido['valor']) : $this->assertIsFloat($obtido['valor']);
    }
}
