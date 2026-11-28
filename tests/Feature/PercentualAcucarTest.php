<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PercentualAcucarTest extends TestCase
{
    private const PAYLOAD = ['og' => '1.050', 'percentual' => '10.0'];

    public function test_calcula_percentual_com_o_payload_da_tela(): void
    {
        $resposta = $this->postJson(route('percentual-acucar.calcular'), self::PAYLOAD)
            ->assertOk()
            ->assertJsonStructure(['densidade_grist', 'densidade_acucar', 'og']);

        $this->assertEqualsWithDelta(1.045, $resposta->json('densidade_grist'), 1e-9);
        $this->assertEqualsWithDelta(1.005, $resposta->json('densidade_acucar'), 1e-9);
        $this->assertEqualsWithDelta(1.05, $resposta->json('og'), 1e-9);
    }

    /** @return array<string, array{string, string}> */
    public static function camposObrigatorios(): array
    {
        return [
            'og' => ['og', 'Informe a densidade desejada (OG).'],
            'percentual' => ['percentual', 'Informe o percentual de açúcar.'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_vazio_retorna_422(string $campo, string $mensagem): void
    {
        $this->postJson(route('percentual-acucar.calcular'), [$campo => ''] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo => $mensagem]);
    }
}
