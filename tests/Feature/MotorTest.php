<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MotorTest extends TestCase
{
    /**
     * Relação de polias n₁·D₁ = n₂·D₂: 1750 RPM com polia de 100 mm movendo polia de 200 mm → 875 RPM.
     * A tela manda null no campo em branco.
     *
     * @return array<string, array{array<string, ?string>, array{campo: string, valor: int|float, unidade: string}}>
     */
    public static function campoEmBranco(): array
    {
        $mm = ['unidade_d1' => 'mm', 'unidade_d2' => 'mm'];

        return [
            'n1' => [['n1' => null, 'd1' => '100', 'n2' => '875', 'd2' => '200'] + $mm, ['campo' => 'n1', 'valor' => 1750, 'unidade' => 'RPM']],
            'd1' => [['n1' => '1750', 'd1' => null, 'n2' => '875', 'd2' => '200'] + $mm, ['campo' => 'd1', 'valor' => 100, 'unidade' => 'mm']],
            'n2' => [['n1' => '1750', 'd1' => '100', 'n2' => null, 'd2' => '200'] + $mm, ['campo' => 'n2', 'valor' => 875, 'unidade' => 'RPM']],
            'd2' => [['n1' => '1750', 'd1' => '100', 'n2' => '875', 'd2' => null] + $mm, ['campo' => 'd2', 'valor' => 200, 'unidade' => 'mm']],
            'polias em cm' => [['n1' => '1750', 'd1' => '10', 'n2' => null, 'd2' => '20', 'unidade_d1' => 'cm', 'unidade_d2' => 'cm'], ['campo' => 'n2', 'valor' => 875, 'unidade' => 'RPM']],
            'unidades misturadas' => [['n1' => '1750', 'd1' => null, 'n2' => '875', 'd2' => '20', 'unidade_d1' => 'mm', 'unidade_d2' => 'cm'], ['campo' => 'd1', 'valor' => 100, 'unidade' => 'mm']],
        ];
    }

    /**
     * @param  array<string, ?string>  $payload
     * @param  array{campo: string, valor: int|float, unidade: string}  $esperado
     */
    #[DataProvider('campoEmBranco')]
    public function test_calcula_o_campo_em_branco(array $payload, array $esperado): void
    {
        $this->postJson(route('motor.calcular'), $payload)
            ->assertOk()
            ->assertExactJson($esperado);
    }

    /** @return array<string, array{string}> */
    public static function unidadesObrigatorias(): array
    {
        return ['unidade_d1' => ['unidade_d1'], 'unidade_d2' => ['unidade_d2']];
    }

    // Sem mensagem própria no MotorRequest: confere só o campo (a tela sempre manda mm ou cm).
    #[DataProvider('unidadesObrigatorias')]
    public function test_unidade_vazia_retorna_422(string $campo): void
    {
        $payload = ['n1' => '1750', 'd1' => '100', 'n2' => null, 'd2' => '200', 'unidade_d1' => 'mm', 'unidade_d2' => 'mm'];

        $this->postJson(route('motor.calcular'), [$campo => ''] + $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo]);
    }

    /** @return array<string, array{array<string, ?string>, string}> */
    public static function regrasDePreenchimento(): array
    {
        $mm = ['unidade_d1' => 'mm', 'unidade_d2' => 'mm'];

        return [
            'nenhum em branco' => [['n1' => '1750', 'd1' => '100', 'n2' => '875', 'd2' => '200'] + $mm, 'Deixe exatamente um dos quatro campos em branco para ser calculado.'],
            'dois em branco' => [['n1' => '1750', 'd1' => null, 'n2' => null, 'd2' => '200'] + $mm, 'Preencha três dos quatro campos. Apenas um pode ficar em branco.'],
        ];
    }

    /** @param array<string, ?string> $payload */
    #[DataProvider('regrasDePreenchimento')]
    public function test_exige_exatamente_um_campo_em_branco(array $payload, string $mensagem): void
    {
        $this->postJson(route('motor.calcular'), $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['geral' => $mensagem]);
    }
}
