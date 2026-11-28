<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\DensidadeService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DensidadeServiceTest extends TestCase
{
    private const DELTA_SG = 0.0005;

    /** @return array<string, array{float, float, float}> */
    public static function caracterizacaoSg(): array
    {
        return [
            'SG 0,8 (mínimo)' => [0.8, -62.355652800000144, -61.699615999999992],
            'SG 1,0' => [1.0, -0.0048000000000456566, -0.0029999999999859028],
            'SG 1,050' => [1.050, 12.387028012500082, 12.387647125000029],
            'SG 1,4 (máximo)' => [1.4, 78.66255840000008, 76.570647999999892],
        ];
    }

    #[DataProvider('caracterizacaoSg')]
    public function test_converte_sg_para_brix(float $sg, float $brix, float $plato): void
    {
        $this->assertEqualsWithDelta($brix, DensidadeService::sgParaBrix($sg), 1e-9);
    }

    #[DataProvider('caracterizacaoSg')]
    public function test_converte_sg_para_plato(float $sg, float $brix, float $plato): void
    {
        $this->assertEqualsWithDelta($plato, DensidadeService::sgParaPlato($sg), 1e-9);
    }

    /** @return array<string, array{float, float}> */
    public static function caracterizacaoBrix(): array
    {
        return [
            '0 °Bx (mínimo)' => [0.0, 1.0],
            '12 °Bx' => [12.0, 1.0483782421572725],
            '100 °Bx (máximo)' => [100.0, 1.5860121487444996],
        ];
    }

    #[DataProvider('caracterizacaoBrix')]
    public function test_converte_brix_para_sg(float $brix, float $sg): void
    {
        $this->assertEqualsWithDelta($sg, DensidadeService::brixParaSg($brix), 1e-9);
    }

    /** @return array<string, array{float, float}> */
    public static function caracterizacaoPlato(): array
    {
        return [
            '0 °P (mínimo)' => [0.0, 1.0],
            '12 °P' => [12.0, 1.0483782421572725],
            '80 °P (máximo)' => [80.0, 1.4249985391703968],
        ];
    }

    #[DataProvider('caracterizacaoPlato')]
    public function test_converte_plato_para_sg(float $plato, float $sg): void
    {
        $this->assertEqualsWithDelta($sg, DensidadeService::platoParaSg($plato), 1e-9);
    }

    /** @return array<string, array{array{sg: ?string, brix: ?string, plato: ?string}, float, float, float, string}> */
    public static function caracterizacaoDensidade(): array
    {
        return [
            'informa SG' => [['sg' => '1.050', 'brix' => null, 'plato' => null], 1.05, 12.387028012500082, 12.387647125000029, 'sg'],
            'informa Brix' => [['sg' => null, 'brix' => '12.0', 'plato' => null], 1.0483782421572725, 12.0, 12.002144520538366, 'brix'],
            'informa Plato' => [['sg' => null, 'brix' => null, 'plato' => '12.0'], 1.0483782421572725, 12.001600857163339, 12.0, 'plato'],
        ];
    }

    /** @param array{sg: ?string, brix: ?string, plato: ?string} $input */
    #[DataProvider('caracterizacaoDensidade')]
    public function test_calcula_densidade_a_partir_do_campo_informado(
        array $input,
        float $sg,
        float $brix,
        float $plato,
        string $campo,
    ): void {
        $resultado = DensidadeService::calcularDensidade($input);

        $this->assertEqualsWithDelta($sg, $resultado['sg'], 1e-9);
        $this->assertEqualsWithDelta($brix, $resultado['brix'], 1e-9);
        $this->assertEqualsWithDelta($plato, $resultado['plato'], 1e-9);
        $this->assertSame($campo, $resultado['campo_informado']);
    }

    /**
     * Fonte NBS (polinômio em °F). Exemplos publicados:
     * - calculator.academy (https://calculator.academy/hydrometer-correction-calculator/): 1,050 a 77 °F, calibrado a 68 °F → 1,051.
     * - Brewfather (https://docs.brewfather.app/tools/hydrometer-correction): 1,048 a 80 °F, calibrado a 60 °F → 1,050.
     *
     * @return array<string, array{float, float, float, float}>
     */
    public static function referenciaNbs(): array
    {
        return [
            'calculator.academy: 1,050 a 25 °C, calibrado a 20 °C' => [1.050, 25.0, 20.0, 1.051],
            'Brewfather: 1,048 a 80 °F, calibrado a 60 °F' => [1.048, (80 - 32) / 1.8, (60 - 32) / 1.8, 1.050],
        ];
    }

    #[DataProvider('referenciaNbs')]
    public function test_corrige_densimetro_pela_referencia_nbs(float $sg, float $temp, float $calibracao, float $esperado): void
    {
        $this->assertEqualsWithDelta($esperado, DensidadeService::corrigirDensimetro($sg, $temp, $calibracao), self::DELTA_SG);
    }

    /** @return array<string, array{float, float, float, float}> */
    public static function caracterizacaoDensimetro(): array
    {
        return [
            'na temperatura de calibração 20 °C não corrige' => [1.050, 20.0, 20.0, 1.05],
            'na temperatura de calibração 15 °C não corrige' => [1.050, 15.0, 15.0, 1.05],
            'calibrado a 15 °C, amostra a 30 °C' => [1.050, 30.0, 15.0, 1.0535159494487987],
            'temperatura mínima -10 °C' => [1.050, -10.0, 20.0, 1.0489143998113557],
            'temperatura máxima 100 °C' => [1.050, 100.0, 20.0, 1.0934569859224827],
        ];
    }

    #[DataProvider('caracterizacaoDensimetro')]
    public function test_corrige_densimetro(float $sg, float $temp, float $calibracao, float $esperado): void
    {
        $this->assertEqualsWithDelta($esperado, DensidadeService::corrigirDensimetro($sg, $temp, $calibracao), 1e-9);
    }

    /**
     * Saída atual. Diverge da fórmula linear de Novotný e não aplica o WCF: ver #31.
     *
     * @return array<string, array{float, float, float}>
     */
    public static function caracterizacaoRefratometro(): array
    {
        return [
            'OG 1,050, leitura 1,020' => [1.050, 1.020, 1.0022426734425742],
            'OG 1,080, leitura 1,035' => [1.080, 1.035, 1.0081180893188253],
            'leitura igual à OG' => [1.040, 1.040, 1.0390751070609918],
            'mínimos 0,8 / 0,8' => [0.8, 0.8, 0.76559563241599959],
            'máximos 1,4 / 1,4' => [1.4, 1.4, 1.2986444707520004],
            'OG máxima, leitura mínima' => [1.4, 0.8, 0.41305010441599899],
            'OG mínima, leitura máxima' => [0.8, 1.4, 1.6511899987520009],
        ];
    }

    #[DataProvider('caracterizacaoRefratometro')]
    public function test_corrige_refratometro(float $og, float $leitura, float $esperado): void
    {
        $this->assertEqualsWithDelta($esperado, DensidadeService::corrigirRefratometro($og, $leitura), 1e-9);
    }

    /** @return array<string, array{float, float, float, float, float}> */
    public static function caracterizacaoPercentualAcucar(): array
    {
        return [
            'OG 1,050 com 10% de açúcar' => [1.050, 10.0, 1.045, 1.005, 1.05],
            'percentual 0 (mínimo)' => [1.050, 0.0, 1.05, 1.0, 1.05],
            'percentual 100 (máximo)' => [1.050, 100.0, 1.0, 1.05, 1.05],
            'OG 1,4 (máximo) com 25%' => [1.4, 25.0, 1.3, 1.1, 1.4],
            // Saída atual: com OG abaixo de 1 as densidades saem abaixo da água (#34).
            'OG 0,8 (mínimo) com 10%' => [0.8, 10.0, 0.82, 0.98, 0.8],
        ];
    }

    #[DataProvider('caracterizacaoPercentualAcucar')]
    public function test_calcula_percentual_de_acucar(float $og, float $percentual, float $grist, float $acucar, float $ogFinal): void
    {
        $resultado = DensidadeService::calcularPercentualAcucar($og, $percentual);

        $this->assertEqualsWithDelta($grist, $resultado['densidade_grist'], 1e-9);
        $this->assertEqualsWithDelta($acucar, $resultado['densidade_acucar'], 1e-9);
        $this->assertEqualsWithDelta($ogFinal, $resultado['og'], 1e-9);
    }

    /**
     * PPG tradicional: 1 lb (0,4536 kg) em 1 gal (3,785 L) sobe 46 pontos com sacarose e 44 com DME.
     *
     * @return array<string, array{float, string}>
     */
    public static function referenciaPpg(): array
    {
        return [
            'sacarose: 1 lb em 1 gal → 1,046' => [1.046, 'acucar_kg'],
            'DME: 1 lb em 1 gal → 1,044' => [1.044, 'extrato_kg'],
        ];
    }

    #[DataProvider('referenciaPpg')]
    public function test_correcao_de_mosto_segue_o_ppg(float $densidadeDesejada, string $chave): void
    {
        $resultado = DensidadeService::calcularCorrecaoMosto(3.785411784, 1.000, $densidadeDesejada);

        $this->assertSame('fermentavel', $resultado['tipo']);
        $this->assertEqualsWithDelta(0.45359237, $resultado[$chave], 0.001);
    }

    /** @return array<string, array{float, float, float, float, float}> */
    public static function caracterizacaoFermentavel(): array
    {
        return [
            '20 L de 1,040 para 1,050' => [20.0, 1.040, 1.050, 0.52083333333333381, 0.54495912806539559],
            'mínimos 0,001 L de 1,001 para 1,002' => [0.001, 1.001, 1.002, 2.604166666666958e-6, 2.7247956403272804e-6],
            'máximos 10.000 L de 1,001 para 1,4' => [10000.0, 1.001, 1.4, 10390.625, 10871.934604904633],
        ];
    }

    #[DataProvider('caracterizacaoFermentavel')]
    public function test_correcao_de_mosto_fermentavel(float $volume, float $atual, float $desejada, float $acucar, float $extrato): void
    {
        $resultado = DensidadeService::calcularCorrecaoMosto($volume, $atual, $desejada);

        $this->assertSame('fermentavel', $resultado['tipo']);
        $this->assertEqualsWithDelta($acucar, $resultado['acucar_kg'], max(1e-9, $acucar * 1e-12));
        $this->assertEqualsWithDelta($extrato, $resultado['extrato_kg'], max(1e-9, $extrato * 1e-12));
    }

    /** @return array<string, array{float, float, float, float, float}> */
    public static function caracterizacaoDiluicao(): array
    {
        return [
            '20 L de 1,060 para 1,050' => [20.0, 1.060, 1.050, 4.0, 24.0],
            'limites 0,001 L de 1,4 para 1,001' => [0.001, 1.4, 1.001, 0.399, 0.4],
            'máximos 10.000 L de 1,4 para 1,001' => [10000.0, 1.4, 1.001, 3990000.0, 4000000.0],
        ];
    }

    #[DataProvider('caracterizacaoDiluicao')]
    public function test_correcao_de_mosto_com_agua(float $volume, float $atual, float $desejada, float $agua, float $final): void
    {
        $resultado = DensidadeService::calcularCorrecaoMosto($volume, $atual, $desejada);

        $this->assertSame('agua', $resultado['tipo']);
        $this->assertEqualsWithDelta($agua, $resultado['volume_agua_litros'], 1e-6);
        $this->assertEqualsWithDelta($final, $resultado['volume_final_litros'], 1e-6);
    }
}
