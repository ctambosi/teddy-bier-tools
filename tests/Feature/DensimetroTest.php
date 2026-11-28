<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DensimetroTest extends TestCase
{
    private const PAYLOAD = ['sg' => '1.050', 'temperatura' => '25.0', 'calibracao' => '20'];

    public function test_corrige_densidade_com_o_payload_da_tela(): void
    {
        // Referência NBS (calculator.academy): 1,050 a 77 °F, calibrado a 68 °F → 1,051.
        $resposta = $this->postJson(route('densimetro.calcular'), self::PAYLOAD)
            ->assertOk()
            ->assertJsonStructure(['sg_corrigido']);

        $this->assertEqualsWithDelta(1.051, $resposta->json('sg_corrigido'), 0.0005);
    }

    /** @return array<string, array{string, string}> */
    public static function camposObrigatorios(): array
    {
        return [
            'sg' => ['sg', 'Informe a densidade medida.'],
            'temperatura' => ['temperatura', 'Informe a temperatura da amostra.'],
            'calibracao' => ['calibracao', 'Selecione a temperatura de calibração do densímetro.'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_vazio_retorna_422(string $campo, string $mensagem): void
    {
        $this->postJson(route('densimetro.calcular'), [$campo => ''] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo => $mensagem]);
    }

    public function test_calibracao_fora_de_15_ou_20_retorna_422(): void
    {
        $this->postJson(route('densimetro.calcular'), ['calibracao' => '18'] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['calibracao' => 'Temperatura de calibração inválida.']);
    }
}
