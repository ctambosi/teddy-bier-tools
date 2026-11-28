<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TemperaturaTest extends TestCase
{
    /** @return array<string, array{array{celsius: string, fahrenheit: string}, string}> */
    public static function camposInformados(): array
    {
        return [
            'Celsius' => [['celsius' => '20.0', 'fahrenheit' => ''], 'celsius'],
            'Fahrenheit' => [['celsius' => '', 'fahrenheit' => '68.0'], 'fahrenheit'],
        ];
    }

    /** @param array{celsius: string, fahrenheit: string} $payload */
    #[DataProvider('camposInformados')]
    public function test_converte_a_partir_do_campo_informado(array $payload, string $campo): void
    {
        // Definição: 20 °C = 68 °F.
        $resposta = $this->postJson(route('temperatura.calcular'), $payload)
            ->assertOk()
            ->assertJsonStructure(['celsius', 'fahrenheit', 'campo_informado']);

        $this->assertEqualsWithDelta(20.0, $resposta->json('celsius'), 1e-9);
        $this->assertEqualsWithDelta(68.0, $resposta->json('fahrenheit'), 1e-9);
        $this->assertSame($campo, $resposta->json('campo_informado'));
    }

    /** @return array<string, array{array{celsius: string, fahrenheit: string}, string}> */
    public static function regrasDePreenchimento(): array
    {
        return [
            'nenhum campo' => [['celsius' => '', 'fahrenheit' => ''], 'Preencha um dos campos para calcular.'],
            'os dois campos' => [['celsius' => '20.0', 'fahrenheit' => '68.0'], 'Preencha apenas um campo por vez.'],
        ];
    }

    /** @param array{celsius: string, fahrenheit: string} $payload */
    #[DataProvider('regrasDePreenchimento')]
    public function test_exige_exatamente_um_campo(array $payload, string $mensagem): void
    {
        $this->postJson(route('temperatura.calcular'), $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['geral' => $mensagem]);
    }
}
