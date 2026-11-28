<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ExtracaoFrioTest extends TestCase
{
    public function test_calcula_litros_com_o_payload_da_tela(): void
    {
        $this->postJson(route('extracao-frio.calcular'), ['gramas' => '454'])
            ->assertOk()
            ->assertExactJson(['litros' => 1.9]);
    }

    public function test_gramas_vazio_retorna_422(): void
    {
        $this->postJson(route('extracao-frio.calcular'), ['gramas' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['gramas' => 'Informe a quantidade de malte em gramas.']);
    }
}
