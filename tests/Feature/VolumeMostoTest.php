<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VolumeMostoTest extends TestCase
{
    // A tela manda a altura já calculada como número e omite a perda quando vazia.
    private const PAYLOAD = ['diametro' => '40', 'altura_liquido' => 30];

    public function test_calcula_volume_sem_perda_com_o_payload_da_tela(): void
    {
        // Geometria: π × 20² × 30 / 1000 = 37,70 L.
        $this->postJson(route('volume-mosto.calcular'), self::PAYLOAD)
            ->assertOk()
            ->assertExactJson(['volume' => 37.7]);
    }

    public function test_calcula_volume_descontando_a_perda(): void
    {
        // Geometria: π × 15² × 20 / 1000 − 2 = 12,14 L.
        $this->postJson(route('volume-mosto.calcular'), ['diametro' => '30', 'altura_liquido' => 20, 'perda' => '2'])
            ->assertOk()
            ->assertExactJson(['volume' => 12.14]);
    }

    /** @return array<string, array{string, string}> */
    public static function camposObrigatorios(): array
    {
        return [
            'diametro' => ['diametro', 'Informe o diâmetro da panela.'],
            'altura_liquido' => ['altura_liquido', 'Informe a altura do líquido na panela.'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_vazio_retorna_422(string $campo, string $mensagem): void
    {
        $this->postJson(route('volume-mosto.calcular'), [$campo => ''] + self::PAYLOAD)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo => $mensagem]);
    }
}
