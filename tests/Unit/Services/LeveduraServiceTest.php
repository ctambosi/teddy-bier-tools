<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\LeveduraService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LeveduraServiceTest extends TestCase
{
    /** @return array<string, array{float, float, int}> */
    public static function casos(): array
    {
        return [
            '200 bi a 2 bi/ml' => [200.0, 2.0, 109],
            '100 bi a 1 bi/ml' => [100.0, 1.0, 109],
        ];
    }

    #[DataProvider('casos')]
    public function test_calcula_gramas_arredondando_para_cima(float $celulas, float $concentracao, int $esperado): void
    {
        $this->assertSame($esperado, LeveduraService::calcularLevedura($celulas, $concentracao));
    }

    /** @return array<string, array{float, float, int}> */
    public static function caracterizacao(): array
    {
        return [
            '1 bi a 0,1 bi/ml (mínimos)' => [1.0, 0.1, 11],
            '1 bi a 10 bi/ml (concentração máxima)' => [1.0, 10.0, 1],
            '200 bi a 10 bi/ml' => [200.0, 10.0, 22],
        ];
    }

    #[DataProvider('caracterizacao')]
    public function test_calcula_gramas_nos_limites_do_request(float $celulas, float $concentracao, int $esperado): void
    {
        $this->assertSame($esperado, LeveduraService::calcularLevedura($celulas, $concentracao));
    }
}
