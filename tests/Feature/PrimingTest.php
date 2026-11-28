<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PrimingTest extends TestCase
{
    // Como construirPayloadBase() da tela: volume_litros só quando preenchido.
    private const PAYLOAD_CO2 = [
        'modo' => 'co2',
        'tipo_acucar' => 'sucrose',
        'volume_litros' => '20.00',
        'temp_fermentacao' => '20.0',
        'target_co2' => '2.4',
    ];

    private const PAYLOAD_MANUAL = [
        'modo' => 'manual',
        'tipo_acucar' => 'mel',
        'gramas_por_litro' => '7.0',
    ];

    public function test_calcula_priming_modo_co2_com_o_payload_da_tela(): void
    {
        $this->postJson(route('priming.calcular'), self::PAYLOAD_CO2)
            ->assertOk()
            ->assertJson([
                'modo' => 'co2',
                'tipo_acucar' => 'sucrose',
                'co2_residual' => 0.841,
                'co2_adicional' => 1.559,
                'gramas_por_litro' => 6.02,
                'gramas_total' => 120.3,
                'volume_solucao_sugerido_ml' => 240.7,
                'volume_solucao_final_sugerido_ml' => 171.9,
                'ml_por_litro' => 8.6,
                'concentracao_g_por_ml' => 0.7,
                'concentracao_real' => false,
            ])
            ->assertJsonCount(7, 'distribuicao')
            ->assertJsonPath('distribuicao.0', ['tamanho' => 250, 'ml_solucao' => 2.1]);
    }

    public function test_recalcula_com_os_volumes_medidos_antes_e_depois_de_ferver(): void
    {
        $payload = self::PAYLOAD_MANUAL + ['volume_solucao_inicial_ml' => '200', 'volume_solucao_final_ml' => '150'];

        $this->postJson(route('priming.calcular'), $payload)
            ->assertOk()
            ->assertJson([
                'modo' => 'manual',
                'gramas_por_litro' => 7,
                'ml_por_litro' => 10.5,
                'concentracao_g_por_ml' => 0.6667,
                'concentracao_real' => true,
            ])
            ->assertJsonMissingPath('gramas_total');
    }

    /** @return array<string, array{array<string, string>, string, string}> */
    public static function camposObrigatorios(): array
    {
        return [
            'modo' => [['modo' => ''] + self::PAYLOAD_CO2, 'modo', 'Selecione como deseja calcular a dosagem.'],
            'tipo_acucar' => [['tipo_acucar' => ''] + self::PAYLOAD_CO2, 'tipo_acucar', 'Selecione o tipo de açúcar.'],
            'temp_fermentacao no modo co2' => [['temp_fermentacao' => ''] + self::PAYLOAD_CO2, 'temp_fermentacao', 'Informe a temperatura de fermentação/lagering.'],
            'target_co2 no modo co2' => [['target_co2' => ''] + self::PAYLOAD_CO2, 'target_co2', 'Informe o volume de CO₂ desejado.'],
            'gramas_por_litro no modo manual' => [['gramas_por_litro' => ''] + self::PAYLOAD_MANUAL, 'gramas_por_litro', 'Informe quantos gramas de açúcar por litro deseja usar.'],
            'volume antes de ferver sem o de depois' => [self::PAYLOAD_MANUAL + ['volume_solucao_inicial_ml' => '200'], 'volume_solucao_final_ml', 'Informe também o volume da solução depois de ferver.'],
            'volume depois de ferver sem o de antes' => [self::PAYLOAD_MANUAL + ['volume_solucao_final_ml' => '150'], 'volume_solucao_inicial_ml', 'Informe também o volume da solução antes de ferver.'],
        ];
    }

    /** @param array<string, string> $payload */
    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_vazio_retorna_422(array $payload, string $campo, string $mensagem): void
    {
        $this->postJson(route('priming.calcular'), $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo => $mensagem]);
    }

    public function test_volume_depois_de_ferver_maior_que_o_de_antes_retorna_422(): void
    {
        $payload = self::PAYLOAD_MANUAL + ['volume_solucao_inicial_ml' => '100', 'volume_solucao_final_ml' => '150'];

        $this->postJson(route('priming.calcular'), $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'volume_solucao_final_ml' => 'O volume depois de ferver não pode ser maior que o volume antes de ferver — a fervura só evapora água.',
            ]);
    }
}
