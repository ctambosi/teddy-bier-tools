<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RefratometroTest extends TestCase
{
    private const PAYLOAD = ['og' => '1.050', 'leitura_atual' => '1.020'];

    public function test_corrige_leitura_com_o_payload_da_tela(): void
    {
        // Caracterização: diverge de Novotný e não aplica o WCF (#31).
        $resposta = $this->postJson(route('refratometro.calcular'), self::PAYLOAD)
            ->assertOk()
            ->assertJsonStructure(['sg_corrigido']);

        $this->assertEqualsWithDelta(1.0022426734425742, $resposta->json('sg_corrigido'), 1e-9);
    }

    /** @return array<string, array{string, string}> */
    public static function camposObrigatorios(): array
    {
        return [
            'og' => ['og', 'Informe a densidade original (OG).'],
            'leitura_atual' => ['leitura_atual', 'Informe a leitura atual do refratômetro.'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_vazio_retorna_422(string $campo, string $mensagem): void
    {
        $this->postJson(route('refratometro.calcular'), [$campo => ''] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo => $mensagem]);
    }
}
