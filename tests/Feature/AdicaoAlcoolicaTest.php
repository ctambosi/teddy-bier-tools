<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdicaoAlcoolicaTest extends TestCase
{
    private const PAYLOAD = ['volume_base' => '1', 'graduacao_alcool' => '96', 'graduacao_desejada' => '10', 'unidade' => 'L'];

    public function test_calcula_adicao_com_o_payload_da_tela(): void
    {
        $this->postJson(route('adicao-alcoolica.calcular'), self::PAYLOAD)
            ->assertOk()
            ->assertExactJson(['volume_adicionar' => 0.116, 'unidade' => 'L']);
    }

    /** @return array<string, array{string, string}> */
    public static function camposObrigatorios(): array
    {
        return [
            'volume_base' => ['volume_base', 'Informe o volume da base.'],
            'graduacao_alcool' => ['graduacao_alcool', 'Informe a graduação do álcool.'],
            'graduacao_desejada' => ['graduacao_desejada', 'Informe a graduação desejada.'],
            'unidade' => ['unidade', 'Selecione a unidade de medida.'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_vazio_retorna_422(string $campo, string $mensagem): void
    {
        $this->postJson(route('adicao-alcoolica.calcular'), [$campo => ''] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo => $mensagem]);
    }

    public function test_graduacao_desejada_nao_menor_que_a_do_alcool_retorna_422(): void
    {
        $this->postJson(route('adicao-alcoolica.calcular'), ['graduacao_desejada' => '96'] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'graduacao_desejada' => 'A graduação desejada deve ser menor que a graduação do álcool.',
            ]);
    }
}
