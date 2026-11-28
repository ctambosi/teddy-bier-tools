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

    /** @return array<string, array{float}> */
    public static function temperaturasDeReferencia(): array
    {
        return ['0 °C' => [0.0], '10 °C' => [10.0], '20 °C' => [20.0]];
    }

    // Com o CO₂ que o priming estima para a temperatura, a cerveja está em equilíbrio a 1 atm: 0 bar no manômetro.
    #[DataProvider('temperaturasDeReferencia')]
    public function test_pressao_de_carbonatacao_zera_no_co2_residual_do_priming(float $tempC): void
    {
        $resultado = CarbonacaoService::calcularPressaoCarbonatacao(CarbonacaoService::co2Residual($tempC), $tempC);

        $this->assertEqualsWithDelta(0.0, $resultado['bar'], 1e-9);
    }

    // Lei de Henry: o dobro do CO₂ a 1 atm pede 2 atm absolutas, 1 atm (1,01325 bar) no manômetro.
    #[DataProvider('temperaturasDeReferencia')]
    public function test_pressao_de_carbonatacao_segue_a_lei_de_henry(float $tempC): void
    {
        $resultado = CarbonacaoService::calcularPressaoCarbonatacao(2 * CarbonacaoService::co2Residual($tempC), $tempC);

        $this->assertEqualsWithDelta(1.01325, $resultado['bar'], 1e-9);
    }

    // 1,669 vol a 0 °C é o CO₂ do priming sem pressão nenhuma.
    public function test_pressao_de_carbonatacao_zera_em_1669_vol_a_0_graus(): void
    {
        $resultado = CarbonacaoService::calcularPressaoCarbonatacao(1.669, 0.0);

        $this->assertEqualsWithDelta(0.0, $resultado['bar'], 0.001);
    }

    /**
     * Saída de Weiss × 0,960 × pressão absoluta. Os limites do Request (−5 e 50 °C) ficam fora dos dados de Weiss.
     *
     * @return array<string, array{float, float, float, float}>
     */
    public static function caracterizacaoPressaoCarbonatacao(): array
    {
        return [
            '2,5 vol a 4 °C' => [2.5, 4.0, 0.7571, 10.980],
            '2,4 vol a 10 °C' => [2.4, 10.0, 1.0928, 15.850],
            // Abaixo do equilíbrio a pressão manométrica sai negativa.
            'mínimos 0,5 vol a -5 °C' => [0.5, -5.0, -0.7662, -11.113],
            'máximos 5 vol a 50 °C' => [5.0, 50.0, 11.0416, 160.144],
        ];
    }

    #[DataProvider('caracterizacaoPressaoCarbonatacao')]
    public function test_calcula_pressao_de_carbonatacao(float $volumeCO2, float $tempCelsius, float $bar, float $psi): void
    {
        $resultado = CarbonacaoService::calcularPressaoCarbonatacao($volumeCO2, $tempCelsius);

        $this->assertEqualsWithDelta($bar, $resultado['bar'], 0.0005);
        $this->assertEqualsWithDelta($psi, $resultado['psi'], 0.005);
    }

    /**
     * Tabela B do Carbonation Priming Chart da BYO (°F → vol de CO₂).
     *
     * @return array<string, array{float, float}>
     */
    public static function tabelaByoCo2Residual(): array
    {
        $tabela = [
            47 => 1.21, 50 => 1.15, 53 => 1.09, 56 => 1.04, 59 => 0.988, 62 => 0.940, 65 => 0.894,
            68 => 0.850, 71 => 0.807, 74 => 0.767, 77 => 0.728, 80 => 0.691, 83 => 0.655,
        ];

        $casos = [];
        foreach ($tabela as $tempF => $volumes) {
            $casos["{$tempF} °F"] = [($tempF - 32) * 5 / 9, $volumes];
        }

        return $casos;
    }

    // A curva da BYO não acompanha a da água nas pontas (razão BYO/água de 0,939 a 0,971):
    // um único fator de cerveja fica a até 0,015 vol da tabela.
    #[DataProvider('tabelaByoCo2Residual')]
    public function test_co2_residual_segue_a_tabela_da_byo(float $tempC, float $esperado): void
    {
        $this->assertEqualsWithDelta($esperado, CarbonacaoService::co2Residual($tempC), 0.015);
    }

    /**
     * Weiss (1974), Marine Chemistry 2:203–215, Tabela II, salinidade 0: K₀ em 10⁻² mol/L·atm.
     *
     * @return array<string, array{float, float}>
     */
    public static function tabelaWeissCo2Residual(): array
    {
        return [
            '0 °C' => [0.0, 7.758],
            '10 °C' => [10.0, 5.366],
            '20 °C' => [20.0, 3.910],
            '30 °C' => [30.0, 2.983],
            '34 °C' => [34.0, 2.708],
        ];
    }

    #[DataProvider('tabelaWeissCo2Residual')]
    public function test_co2_residual_segue_a_solubilidade_de_weiss_com_o_fator_de_cerveja(float $tempC, float $k0): void
    {
        // 22,414 L/mol (gás ideal) × 0,960 (fator de cerveja): literais para o teste pegar mudança nas constantes.
        $esperado = $k0 / 100 * 22.414 * 0.960;

        $this->assertEqualsWithDelta($esperado, CarbonacaoService::co2Residual($tempC), 0.0005);
    }

    /**
     * Limites do Request. −5 °C fica fora dos dados de Weiss (−1 a 40 °C): saída da equação extrapolada.
     *
     * @return array<string, array{float, float}>
     */
    public static function caracterizacaoLimitesCo2Residual(): array
    {
        return [
            '-5 °C (mínimo)' => [-5.0, 2.051],
            '35 °C (máximo)' => [35.0, 0.569],
        ];
    }

    #[DataProvider('caracterizacaoLimitesCo2Residual')]
    public function test_co2_residual_nos_limites_do_request(float $tempC, float $esperado): void
    {
        $this->assertEqualsWithDelta($esperado, CarbonacaoService::co2Residual($tempC), 0.0005);
    }

    public function test_priming_modo_co2_com_volume_do_lote(): void
    {
        $resultado = CarbonacaoService::calcularPriming('co2', 'sucrose', 20.0, null, 2.4, 20.0);

        $this->assertResultado([
            'modo' => 'co2',
            'tipo_acucar' => 'sucrose',
            'co2_residual' => 0.841,
            'co2_adicional' => 1.559,
            'gramas_por_litro' => 6.02,
            'gramas_total' => 120.3,
            'volume_solucao_sugerido_ml' => 240.7,
            'volume_solucao_final_sugerido_ml' => 171.9,
            'ml_por_litro' => 8.6,
            'concentracao_g_por_ml' => 0.7,
            'concentracao_real' => false,
            'distribuicao' => [
                ['tamanho' => 250, 'ml_solucao' => 2.1],
                ['tamanho' => 275, 'ml_solucao' => 2.4],
                ['tamanho' => 310, 'ml_solucao' => 2.7],
                ['tamanho' => 330, 'ml_solucao' => 2.8],
                ['tamanho' => 355, 'ml_solucao' => 3.1],
                ['tamanho' => 500, 'ml_solucao' => 4.3],
                ['tamanho' => 600, 'ml_solucao' => 5.2],
            ],
        ], $resultado);
    }

    public function test_priming_modo_co2_sem_volume_nao_traz_totais(): void
    {
        $resultado = CarbonacaoService::calcularPriming('co2', 'dme', null, null, 2.4, 20.0);

        $this->assertEqualsWithDelta(8.18, $resultado['gramas_por_litro'], 1e-9);
        $this->assertEqualsWithDelta(11.7, $resultado['ml_por_litro'], 1e-9);
        $this->assertArrayNotHasKey('gramas_total', $resultado);
        $this->assertArrayNotHasKey('volume_solucao_sugerido_ml', $resultado);
        $this->assertArrayNotHasKey('volume_solucao_final_sugerido_ml', $resultado);
    }

    public function test_priming_modo_co2_com_alvo_abaixo_do_residual_zera_o_acucar(): void
    {
        $resultado = CarbonacaoService::calcularPriming('co2', 'sucrose', 20.0, null, 0.5, -5.0);

        $this->assertEqualsWithDelta(2.051, $resultado['co2_residual'], 1e-9);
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
            'sacarose' => ['sucrose', 6.02],
            'dextrose mono' => ['dextrose_mono', 6.98],
            'dextrose anidra' => ['dextrose_anidra', 6.34],
            'DME' => ['dme', 8.18],
            'mel' => ['mel', 7.72],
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
                ['co2_residual' => 0.569, 'co2_adicional' => 4.431, 'gramas_por_litro' => 17.1, 'ml_por_litro' => 24.4, 'concentracao_g_por_ml' => 0.7],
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
