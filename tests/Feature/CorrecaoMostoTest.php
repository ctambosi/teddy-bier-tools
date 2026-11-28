<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CorrecaoMostoTest extends TestCase
{
    private const PAYLOAD = ['volume' => '20.0', 'densidade_atual' => '1.040', 'densidade_desejada' => '1.050'];

    public function test_calcula_fermentavel_com_o_payload_da_tela(): void
    {
        $resposta = $this->postJson(route('correcao-mosto.calcular'), self::PAYLOAD)
            ->assertOk()
            ->assertJsonStructure(['tipo', 'acucar_kg', 'extrato_kg']);

        $this->assertSame('fermentavel', $resposta->json('tipo'));
        $this->assertEqualsWithDelta(0.5208333333333338, $resposta->json('acucar_kg'), 1e-9);
        $this->assertEqualsWithDelta(0.5449591280653956, $resposta->json('extrato_kg'), 1e-9);
    }

    public function test_calcula_agua_quando_a_densidade_atual_e_maior(): void
    {
        $resposta = $this->postJson(route('correcao-mosto.calcular'), ['densidade_atual' => '1.060'] + self::PAYLOAD)
            ->assertOk()
            ->assertJsonStructure(['tipo', 'volume_agua_litros', 'volume_final_litros']);

        $this->assertSame('agua', $resposta->json('tipo'));
        $this->assertEqualsWithDelta(4.0, $resposta->json('volume_agua_litros'), 1e-9);
        $this->assertEqualsWithDelta(24.0, $resposta->json('volume_final_litros'), 1e-9);
    }

    /** @return array<string, array{string, string}> */
    public static function camposObrigatorios(): array
    {
        return [
            'volume' => ['volume', 'Informe o volume do mosto.'],
            'densidade_atual' => ['densidade_atual', 'Informe a densidade atual do mosto.'],
            'densidade_desejada' => ['densidade_desejada', 'Informe a densidade desejada.'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_vazio_retorna_422(string $campo, string $mensagem): void
    {
        $this->postJson(route('correcao-mosto.calcular'), [$campo => ''] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo => $mensagem])
            ->assertJsonMissingValidationErrors(['geral']);
    }

    public function test_densidade_atual_igual_a_desejada_retorna_422(): void
    {
        $this->postJson(route('correcao-mosto.calcular'), ['densidade_atual' => '1.050'] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'geral' => 'A densidade atual já é igual à desejada — nenhuma correção é necessária.',
            ]);
    }

    // Com as duas densidades vazias, a regra de igualdade não pode disparar.
    public function test_tudo_vazio_nao_traz_o_erro_de_densidades_iguais(): void
    {
        $this->postJson(route('correcao-mosto.calcular'), ['volume' => '', 'densidade_atual' => '', 'densidade_desejada' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'volume' => 'Informe o volume do mosto.',
                'densidade_atual' => 'Informe a densidade atual do mosto.',
                'densidade_desejada' => 'Informe a densidade desejada.',
            ])
            ->assertJsonMissingValidationErrors(['geral']);
    }

    // Só a desejada vazia: a atual "0" não pode virar igualdade com o vazio (0 = 0).
    public function test_so_desejada_vazia_nao_traz_o_erro_de_densidades_iguais(): void
    {
        $this->postJson(route('correcao-mosto.calcular'), ['volume' => '10', 'densidade_atual' => '0', 'densidade_desejada' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['densidade_desejada' => 'Informe a densidade desejada.'])
            ->assertJsonMissingValidationErrors(['geral']);
    }

    // Densidades preenchidas mas inválidas e iguais: o erro de faixa basta, sem a frase de igualdade.
    public function test_densidades_invalidas_iguais_nao_traz_o_erro_de_densidades_iguais(): void
    {
        $this->postJson(route('correcao-mosto.calcular'), ['volume' => '10', 'densidade_atual' => '0', 'densidade_desejada' => '0'])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'densidade_atual' => 'A densidade atual deve estar entre 1,001 e 1,400.',
                'densidade_desejada' => 'A densidade desejada deve estar entre 1,001 e 1,400.',
            ])
            ->assertJsonMissingValidationErrors(['geral']);
    }
}
