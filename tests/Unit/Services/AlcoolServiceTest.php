<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\AlcoolService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AlcoolServiceTest extends TestCase
{
    /** @return array<string, array{float, float, float}> */
    public static function caracterizacaoAbv(): array
    {
        return [
            'OG 1,050 FG 1,010' => [1.050, 1.010, 5.24],
            'limites OG 1,4 FG 0,8' => [1.4, 0.8, 78.6],
            'OG igual a FG' => [1.0, 1.0, 0.0],
            // Saída atual: o Request não impede FG maior que OG (#34).
            'FG maior que OG' => [0.8, 1.4, -78.6],
        ];
    }

    #[DataProvider('caracterizacaoAbv')]
    public function test_calcula_abv(float $og, float $fg, float $esperado): void
    {
        $this->assertEqualsWithDelta($esperado, AlcoolService::calcularAbv($og, $fg), 1e-9);
    }

    /** @return array<string, array{float, float, float, float, float}> */
    public static function caracterizacaoDiluicao(): array
    {
        return [
            '1 L de 96% para 40%' => [1.0, 96.0, 40.0, 1.4, 2.4],
            'limites 0,001 de 100% para 0,1%' => [0.001, 100.0, 0.1, 0.999, 1.0],
            '500 de 70% para 46%' => [500.0, 70.0, 46.0, 260.86956521739125, 760.86956521739125],
        ];
    }

    #[DataProvider('caracterizacaoDiluicao')]
    public function test_calcula_diluicao_alcoolica(
        float $quantidade,
        float $graduacaoAlcool,
        float $graduacaoDesejada,
        float $volumeAdicionar,
        float $volumeTotal,
    ): void {
        $resultado = AlcoolService::calcularDiluicaoAlcoolica($quantidade, $graduacaoAlcool, $graduacaoDesejada);

        $this->assertEqualsWithDelta($volumeAdicionar, $resultado['volume_adicionar'], 1e-9);
        $this->assertEqualsWithDelta($volumeTotal, $resultado['volume_total'], 1e-9);
    }

    /** @return array<string, array{float, float, float, float}> */
    public static function caracterizacaoAdicao(): array
    {
        return [
            '1 L de base, álcool 96%, alvo 10%' => [1.0, 96.0, 10.0, 0.11627906976744186],
            'limites 0,001 de base, álcool 100%, alvo 0,1%' => [0.001, 100.0, 0.1, 1.0010010010010009E-6],
            '20 de base, álcool 40%, alvo 12%' => [20.0, 40.0, 12.0, 8.5714285714285712],
        ];
    }

    #[DataProvider('caracterizacaoAdicao')]
    public function test_calcula_adicao_alcoolica(
        float $volumeBase,
        float $graduacaoAlcool,
        float $graduacaoDesejada,
        float $esperado,
    ): void {
        $this->assertEqualsWithDelta(
            $esperado,
            AlcoolService::calcularAdicaoAlcoolica($volumeBase, $graduacaoAlcool, $graduacaoDesejada),
            1e-12
        );
    }
}
