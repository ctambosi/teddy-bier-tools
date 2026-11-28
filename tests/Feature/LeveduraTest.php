<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LeveduraTest extends TestCase
{
    private const PAYLOAD = ['celulas' => '200', 'concentracao' => '2'];

    public function test_calcula_gramas_com_o_payload_da_tela(): void
    {
        $this->postJson(route('levedura.calcular'), self::PAYLOAD)
            ->assertOk()
            ->assertExactJson(['gramas' => 109]);
    }

    /** @return array<string, array{string, string}> */
    public static function camposObrigatorios(): array
    {
        return [
            'celulas' => ['celulas', 'Informe a quantidade de bilhões de células.'],
            'concentracao' => ['concentracao', 'Informe a concentração da lama.'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_vazio_retorna_422(string $campo, string $mensagem): void
    {
        $this->postJson(route('levedura.calcular'), [$campo => ''] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo => $mensagem]);
    }
}
