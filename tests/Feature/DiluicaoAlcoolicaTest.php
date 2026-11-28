<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DiluicaoAlcoolicaTest extends TestCase
{
    private const PAYLOAD = ['quantidade' => '1', 'graduacao_alcool' => '96', 'graduacao_desejada' => '40', 'unidade' => 'L'];

    public function test_calcula_diluicao_com_o_payload_da_tela(): void
    {
        $resposta = $this->postJson(route('diluicao-alcoolica.calcular'), self::PAYLOAD)
            ->assertOk()
            ->assertJsonStructure(['volume_adicionar', 'volume_total', 'unidade']);

        $this->assertEqualsWithDelta(1.4, $resposta->json('volume_adicionar'), 1e-9);
        $this->assertEqualsWithDelta(2.4, $resposta->json('volume_total'), 1e-9);
        $this->assertSame('L', $resposta->json('unidade'));
    }

    /** @return array<string, array{string, string}> */
    public static function camposObrigatorios(): array
    {
        return [
            'quantidade' => ['quantidade', 'Informe a quantidade de álcool.'],
            'graduacao_alcool' => ['graduacao_alcool', 'Informe a graduação do álcool.'],
            'graduacao_desejada' => ['graduacao_desejada', 'Informe a graduação desejada.'],
            'unidade' => ['unidade', 'Selecione a unidade de medida.'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_vazio_retorna_422(string $campo, string $mensagem): void
    {
        $this->postJson(route('diluicao-alcoolica.calcular'), [$campo => ''] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo => $mensagem]);
    }

    public function test_graduacao_desejada_nao_menor_que_a_do_alcool_retorna_422(): void
    {
        $this->postJson(route('diluicao-alcoolica.calcular'), ['graduacao_desejada' => '96'] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'graduacao_desejada' => 'A graduação desejada deve ser menor que a graduação do álcool.',
            ]);
    }
}
