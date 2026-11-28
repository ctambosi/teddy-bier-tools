<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CorTest extends TestCase
{
    /** @return array<string, array{array{ebc: string, srm: string, lovibond: string}, string, float, float, float}> */
    public static function camposInformados(): array
    {
        return [
            'EBC' => [['ebc' => '20.0', 'srm' => '', 'lovibond' => ''], 'ebc', 20.0, 10.16, 8.061420345489443],
            'SRM' => [['ebc' => '', 'srm' => '10.0', 'lovibond' => ''], 'srm', 19.7, 10.0, 7.9433042964712826],
            'Lovibond' => [['ebc' => '', 'srm' => '', 'lovibond' => '5.0'], 'lovibond', 11.84561, 6.013, 5.0],
        ];
    }

    /** @param array{ebc: string, srm: string, lovibond: string} $payload */
    #[DataProvider('camposInformados')]
    public function test_converte_a_partir_do_campo_informado(array $payload, string $campo, float $ebc, float $srm, float $lovibond): void
    {
        $resposta = $this->postJson(route('cor.calcular'), $payload)
            ->assertOk()
            ->assertJsonStructure(['ebc', 'srm', 'lovibond', 'campo_informado']);

        // O campo informado volta como chegou (string); a tela reaplica com set().
        $this->assertSame($payload[$campo], $resposta->json($campo));
        $this->assertEqualsWithDelta($ebc, (float) $resposta->json('ebc'), 1e-9);
        $this->assertEqualsWithDelta($srm, (float) $resposta->json('srm'), 1e-9);
        $this->assertEqualsWithDelta($lovibond, (float) $resposta->json('lovibond'), 1e-9);
        $this->assertSame($campo, $resposta->json('campo_informado'));
    }

    /** @return array<string, array{array{ebc: string, srm: string, lovibond: string}, string}> */
    public static function regrasDePreenchimento(): array
    {
        return [
            'nenhum campo' => [['ebc' => '', 'srm' => '', 'lovibond' => ''], 'Preencha um dos campos para calcular.'],
            'mais de um campo' => [['ebc' => '20.0', 'srm' => '10.0', 'lovibond' => ''], 'Preencha apenas um campo por vez.'],
        ];
    }

    /** @param array{ebc: string, srm: string, lovibond: string} $payload */
    #[DataProvider('regrasDePreenchimento')]
    public function test_exige_exatamente_um_campo(array $payload, string $mensagem): void
    {
        $this->postJson(route('cor.calcular'), $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['geral' => $mensagem]);
    }
}
