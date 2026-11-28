<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AbvTest extends TestCase
{
    private const PAYLOAD = ['og' => '1.050', 'fg' => '1.010'];

    public function test_calcula_abv_com_o_payload_da_tela(): void
    {
        $this->postJson(route('abv.calcular'), self::PAYLOAD)
            ->assertOk()
            ->assertExactJson(['abv' => 5.24]);
    }

    /** @return array<string, array{string, string}> */
    public static function camposObrigatorios(): array
    {
        return [
            'og' => ['og', 'Informe a densidade original (OG).'],
            'fg' => ['fg', 'Informe a densidade final (FG).'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_vazio_retorna_422(string $campo, string $mensagem): void
    {
        $this->postJson(route('abv.calcular'), [$campo => ''] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo => $mensagem]);
    }
}
