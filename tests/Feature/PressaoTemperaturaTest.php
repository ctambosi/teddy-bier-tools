<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PressaoTemperaturaTest extends TestCase
{
    private const PAYLOAD = ['volume_co2' => '2.5', 'temperatura' => '4.0'];

    public function test_calcula_pressao_com_o_payload_da_tela(): void
    {
        $resposta = $this->postJson(route('pressao-temperatura.calcular'), self::PAYLOAD)
            ->assertOk()
            ->assertJsonStructure(['bar', 'psi']);

        $this->assertEqualsWithDelta(0.8139567202737679, $resposta->json('bar'), 1e-9);
        $this->assertEqualsWithDelta(11.805444154410372, $resposta->json('psi'), 1e-9);
    }

    /** @return array<string, array{string, string}> */
    public static function camposObrigatorios(): array
    {
        return [
            'volume_co2' => ['volume_co2', 'Informe o volume de CO₂ desejado.'],
            'temperatura' => ['temperatura', 'Informe a temperatura da cerveja.'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_vazio_retorna_422(string $campo, string $mensagem): void
    {
        $this->postJson(route('pressao-temperatura.calcular'), [$campo => ''] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo => $mensagem]);
    }
}
