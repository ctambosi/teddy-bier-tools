<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\CarbonacaoService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CarbonacaoServiceTest extends TestCase
{
    /** @return array<string, array{array{bar: ?float, psi: ?float}, float, float, string}> */
    public static function caracterizacaoPressao(): array
    {
        return [
            '2 bar' => [['bar' => 2.0, 'psi' => null], 2.0, 29.0075476014, 'bar'],
            '30 psi' => [['bar' => null, 'psi' => 30.0], 2.0684271840031112, 30.0, 'psi'],
            '0 bar (mínimo)' => [['bar' => 0.0, 'psi' => null], 0.0, 0.0, 'bar'],
        ];
    }

    /** @param array{bar: ?float, psi: ?float} $input */
    #[DataProvider('caracterizacaoPressao')]
    public function test_converte_pressao(array $input, float $bar, float $psi, string $campo): void
    {
        $resultado = CarbonacaoService::calcularPressao($input);

        $this->assertEqualsWithDelta($bar, $resultado['bar'], 1e-9);
        $this->assertEqualsWithDelta($psi, $resultado['psi'], 1e-9);
        $this->assertSame($campo, $resultado['campo_informado']);
    }

    /** @return array<string, array{float, float, float, float}> */
    public static function caracterizacaoPressaoCarbonatacao(): array
    {
        return [
            '2,5 vol a 4 °C' => [2.5, 4.0, 0.81395672027376786, 11.805444154410372],
            '2,4 vol a 10 °C' => [2.4, 10.0, 1.1231253356082695, 16.289555817497614],
            // Abaixo do equilíbrio a pressão manométrica sai negativa.
            'mínimos 0,5 vol a -5 °C' => [0.5, -5.0, -0.74467204614235594, -10.800554912953164],
            'máximos 5 vol a 50 °C' => [5.0, 50.0, 10.727651529010032, 155.59143118949498],
        ];
    }

    #[DataProvider('caracterizacaoPressaoCarbonatacao')]
    public function test_calcula_pressao_de_carbonatacao(float $volumeCO2, float $tempCelsius, float $bar, float $psi): void
    {
        $resultado = CarbonacaoService::calcularPressaoCarbonatacao($volumeCO2, $tempCelsius);

        $this->assertEqualsWithDelta($bar, $resultado['bar'], 1e-9);
        $this->assertEqualsWithDelta($psi, $resultado['psi'], 1e-9);
    }

    /**
     * Saída atual. Diverge da tabela de CO₂ residual da BYO (ex.: 10 °C → 1,15 vol): ver #32.
     *
     * @return array<string, array{float, float}>
     */
    public static function caracterizacaoCo2Residual(): array
    {
        return [
            '-5 °C (mínimo)' => [-5.0, 2.02684995],
            '0 °C' => [0.0, 1.7077392],
            '10 °C' => [10.0, 1.198575],
            '20 °C' => [20.0, 0.8614872],
            '35 °C (máximo)' => [35.0, 0.67849875],
        ];
    }

    #[DataProvider('caracterizacaoCo2Residual')]
    public function test_calcula_co2_residual(float $tempC, float $esperado): void
    {
        $this->assertEqualsWithDelta($esperado, CarbonacaoService::co2Residual($tempC), 1e-9);
    }

    public function test_priming_modo_co2_com_volume_do_lote(): void
    {
        $resultado = CarbonacaoService::calcularPriming('co2', 'sucrose', 20.0, null, 2.4, 20.0);

        $this->assertResultado([
            'modo' => 'co2',
            'tipo_acucar' => 'sucrose',
            'co2_residual' => 0.861,
            'co2_adicional' => 1.539,
            'gramas_por_litro' => 5.94,
            'gramas_total' => 118.8,
            'volume_solucao_sugerido_ml' => 237.5,
            'volume_solucao_final_sugerido_ml' => 169.7,
            'ml_por_litro' => 8.5,
            'concentracao_g_por_ml' => 0.7,
            'concentracao_real' => false,
            'distribuicao' => [
                ['tamanho' => 250, 'ml_solucao' => 2.1],
                ['tamanho' => 275, 'ml_solucao' => 2.3],
                ['tamanho' => 310, 'ml_solucao' => 2.6],
                ['tamanho' => 330, 'ml_solucao' => 2.8],
                ['tamanho' => 355, 'ml_solucao' => 3.0],
                ['tamanho' => 500, 'ml_solucao' => 4.2],
                ['tamanho' => 600, 'ml_solucao' => 5.1],
            ],
        ], $resultado);
    }

    public function test_priming_modo_co2_sem_volume_nao_traz_totais(): void
    {
        $resultado = CarbonacaoService::calcularPriming('co2', 'dme', null, null, 2.4, 20.0);

        $this->assertEqualsWithDelta(8.08, $resultado['gramas_por_litro'], 1e-9);
        $this->assertEqualsWithDelta(11.5, $resultado['ml_por_litro'], 1e-9);
        $this->assertArrayNotHasKey('gramas_total', $resultado);
        $this->assertArrayNotHasKey('volume_solucao_sugerido_ml', $resultado);
        $this->assertArrayNotHasKey('volume_solucao_final_sugerido_ml', $resultado);
    }

    public function test_priming_modo_co2_com_alvo_abaixo_do_residual_zera_o_acucar(): void
    {
        $resultado = CarbonacaoService::calcularPriming('co2', 'sucrose', 20.0, null, 0.5, -5.0);

        $this->assertEqualsWithDelta(2.027, $resultado['co2_residual'], 1e-9);
        $this->assertEqualsWithDelta(0.0, $resultado['co2_adicional'], 1e-9);
        $this->assertEqualsWithDelta(0.0, $resultado['gramas_por_litro'], 1e-9);
        $this->assertEqualsWithDelta(0.0, $resultado['gramas_total'], 1e-9);
        $this->assertEqualsWithDelta(0.0, $resultado['ml_por_litro'], 1e-9);
        foreach ($resultado['distribuicao'] as $garrafa) {
            $this->assertEqualsWithDelta(0.0, $garrafa['ml_solucao'], 1e-9);
        }
    }

    public function test_priming_modo_manual_com_volumes_medidos_usa_concentracao_real(): void
    {
        $resultado = CarbonacaoService::calcularPriming('manual', 'mel', 10.0, 7.0, null, null, 200.0, 150.0);

        $this->assertResultado([
            'modo' => 'manual',
            'tipo_acucar' => 'mel',
            'gramas_por_litro' => 7.0,
            'gramas_total' => 70.0,
            'volume_solucao_sugerido_ml' => 140.0,
            'volume_solucao_final_sugerido_ml' => 100.0,
            'ml_por_litro' => 10.5,
            'concentracao_g_por_ml' => 0.6667,
            'concentracao_real' => true,
            'distribuicao' => [
                ['tamanho' => 250, 'ml_solucao' => 2.6],
                ['tamanho' => 275, 'ml_solucao' => 2.9],
                ['tamanho' => 310, 'ml_solucao' => 3.3],
                ['tamanho' => 330, 'ml_solucao' => 3.5],
                ['tamanho' => 355, 'ml_solucao' => 3.7],
                ['tamanho' => 500, 'ml_solucao' => 5.3],
                ['tamanho' => 600, 'ml_solucao' => 6.3],
            ],
        ], $resultado);
    }

    public function test_priming_modo_manual_sem_volumes_usa_concentracao_padrao(): void
    {
        $resultado = CarbonacaoService::calcularPriming('manual', 'sucrose', null, 7.0);

        $this->assertEqualsWithDelta(7.0, $resultado['gramas_por_litro'], 1e-9);
        $this->assertEqualsWithDelta(10.0, $resultado['ml_por_litro'], 1e-9);
        $this->assertEqualsWithDelta(0.7, $resultado['concentracao_g_por_ml'], 1e-9);
        $this->assertFalse($resultado['concentracao_real']);
        $this->assertArrayNotHasKey('co2_residual', $resultado);
    }

    /** @return array<string, array{string, float}> */
    public static function caracterizacaoTipoAcucar(): array
    {
        return [
            'sacarose' => ['sucrose', 5.94],
            'dextrose mono' => ['dextrose_mono', 6.89],
            'dextrose anidra' => ['dextrose_anidra', 6.26],
            'DME' => ['dme', 8.08],
            'mel' => ['mel', 7.62],
        ];
    }

    #[DataProvider('caracterizacaoTipoAcucar')]
    public function test_priming_aplica_o_fator_do_tipo_de_acucar(string $tipo, float $gramasPorLitro): void
    {
        $resultado = CarbonacaoService::calcularPriming('co2', $tipo, null, null, 2.4, 20.0);

        $this->assertEqualsWithDelta($gramasPorLitro, $resultado['gramas_por_litro'], 1e-9);
    }

    /** @return array<string, array{array<int, mixed>, array<string, float|bool>}> */
    public static function caracterizacaoLimitesPriming(): array
    {
        return [
            'manual nos mínimos (0,1 L, 0,1 g/L)' => [
                ['manual', 'sucrose', 0.1, 0.1],
                ['gramas_por_litro' => 0.1, 'gramas_total' => 0.0, 'volume_solucao_sugerido_ml' => 0.0, 'volume_solucao_final_sugerido_ml' => 0.0, 'ml_por_litro' => 0.1, 'concentracao_g_por_ml' => 0.7],
            ],
            'manual nos máximos (10.000 L, 20 g/L)' => [
                ['manual', 'sucrose', 10000.0, 20.0],
                ['gramas_por_litro' => 20.0, 'gramas_total' => 200000.0, 'volume_solucao_sugerido_ml' => 400000.0, 'volume_solucao_final_sugerido_ml' => 285714.3, 'ml_por_litro' => 28.6, 'concentracao_g_por_ml' => 0.7],
            ],
            'co2 nos máximos (5 vol, 35 °C)' => [
                ['co2', 'sucrose', null, null, 5.0, 35.0],
                ['co2_residual' => 0.678, 'co2_adicional' => 4.322, 'gramas_por_litro' => 16.68, 'ml_por_litro' => 23.8, 'concentracao_g_por_ml' => 0.7],
            ],
            // Saída atual: o Request aceita 100.000 ml virando 1 ml, o que dá concentração impossível (#34).
            'volumes antes/depois nos extremos' => [
                ['manual', 'sucrose', null, 7.0, null, null, 100000.0, 1.0],
                ['gramas_por_litro' => 7.0, 'ml_por_litro' => 0.0, 'concentracao_g_por_ml' => 50000.0, 'concentracao_real' => true],
            ],
        ];
    }

    /**
     * @param  array<int, mixed>  $argumentos
     * @param  array<string, float|bool>  $esperado
     */
    #[DataProvider('caracterizacaoLimitesPriming')]
    public function test_priming_nos_limites_do_request(array $argumentos, array $esperado): void
    {
        $resultado = CarbonacaoService::calcularPriming(...$argumentos);

        foreach ($esperado as $chave => $valor) {
            is_bool($valor)
                ? $this->assertSame($valor, $resultado[$chave])
                : $this->assertEqualsWithDelta($valor, $resultado[$chave], 1e-9, $chave);
        }
    }

    /**
     * Compara chave a chave: float com delta, o resto com assertSame.
     *
     * @param  array<array-key, mixed>  $esperado
     * @param  array<array-key, mixed>  $obtido
     */
    private function assertResultado(array $esperado, array $obtido): void
    {
        $this->assertSame(array_keys($esperado), array_keys($obtido));

        foreach ($esperado as $chave => $valor) {
            match (true) {
                is_array($valor) => $this->assertResultado($valor, $obtido[$chave]),
                is_float($valor) => $this->assertEqualsWithDelta($valor, $obtido[$chave], 1e-9, (string) $chave),
                default => $this->assertSame($valor, $obtido[$chave], (string) $chave),
            };
        }
    }
}
