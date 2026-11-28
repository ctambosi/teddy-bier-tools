<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PressaoTest extends TestCase
{
    public function test_converte_bar_para_psi_com_o_payload_da_tela(): void
    {
        $resposta = $this->postJson(route('pressao.calcular'), ['bar' => '2.00', 'psi' => ''])
            ->assertOk()
            ->assertJsonStructure(['bar', 'psi', 'campo_informado']);

        // O campo informado volta como chegou (string).
        $this->assertSame('2.00', $resposta->json('bar'));
        $this->assertEqualsWithDelta(29.0075476014, $resposta->json('psi'), 1e-9);
        $this->assertSame('bar', $resposta->json('campo_informado'));
    }

    public function test_converte_psi_para_bar_com_o_payload_da_tela(): void
    {
        $resposta = $this->postJson(route('pressao.calcular'), ['bar' => '', 'psi' => '30.00'])->assertOk();

        $this->assertEqualsWithDelta(2.068427184003111, $resposta->json('bar'), 1e-9);
        $this->assertSame('30.00', $resposta->json('psi'));
        $this->assertSame('psi', $resposta->json('campo_informado'));
    }

    /** @return array<string, array{array{bar: string, psi: string}, string}> */
    public static function regrasDePreenchimento(): array
    {
        return [
            'nenhum campo' => [['bar' => '', 'psi' => ''], 'Preencha um dos campos para calcular.'],
            'os dois campos' => [['bar' => '2.00', 'psi' => '30.00'], 'Preencha apenas um campo por vez.'],
        ];
    }

    /** @param array{bar: string, psi: string} $payload */
    #[DataProvider('regrasDePreenchimento')]
    public function test_exige_exatamente_um_campo(array $payload, string $mensagem): void
    {
        $this->postJson(route('pressao.calcular'), $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['geral' => $mensagem]);
    }
}
