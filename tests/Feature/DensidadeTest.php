<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DensidadeTest extends TestCase
{
    /** @return array<string, array{array{sg: string, brix: string, plato: string}, string, float, float, float}> */
    public static function camposInformados(): array
    {
        return [
            'SG' => [['sg' => '1.050', 'brix' => '', 'plato' => ''], 'sg', 1.05, 12.387028012500082, 12.38764712500003],
            'Brix' => [['sg' => '', 'brix' => '12.0', 'plato' => ''], 'brix', 1.0483782421572725, 12.0, 12.002144520538366],
            'Plato' => [['sg' => '', 'brix' => '', 'plato' => '12.0'], 'plato', 1.0483782421572725, 12.001600857163339, 12.0],
        ];
    }

    /** @param array{sg: string, brix: string, plato: string} $payload */
    #[DataProvider('camposInformados')]
    public function test_converte_a_partir_do_campo_informado(array $payload, string $campo, float $sg, float $brix, float $plato): void
    {
        $resposta = $this->postJson(route('densidade.calcular'), $payload)
            ->assertOk()
            ->assertJsonStructure(['sg', 'brix', 'plato', 'campo_informado']);

        $this->assertEqualsWithDelta($sg, $resposta->json('sg'), 1e-9);
        $this->assertEqualsWithDelta($brix, $resposta->json('brix'), 1e-9);
        $this->assertEqualsWithDelta($plato, $resposta->json('plato'), 1e-9);
        $this->assertSame($campo, $resposta->json('campo_informado'));
    }

    /** @return array<string, array{array{sg: string, brix: string, plato: string}, string}> */
    public static function regrasDePreenchimento(): array
    {
        return [
            'nenhum campo' => [['sg' => '', 'brix' => '', 'plato' => ''], 'Preencha um dos campos para calcular.'],
            'mais de um campo' => [['sg' => '1.050', 'brix' => '12.0', 'plato' => ''], 'Preencha apenas um campo por vez.'],
        ];
    }

    /** @param array{sg: string, brix: string, plato: string} $payload */
    #[DataProvider('regrasDePreenchimento')]
    public function test_exige_exatamente_um_campo(array $payload, string $mensagem): void
    {
        $this->postJson(route('densidade.calcular'), $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['geral' => $mensagem]);
    }
}
