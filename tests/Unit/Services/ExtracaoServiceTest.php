<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\ExtracaoService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ExtracaoServiceTest extends TestCase
{
    /** @return array<string, array{float, float}> */
    public static function caracterizacao(): array
    {
        return [
            '1 g (mínimo)' => [1.0, 0.004185022026431718],
            '454 g' => [454.0, 1.9],
            '100.000 g (máximo)' => [100000.0, 418.50220264317181],
        ];
    }

    #[DataProvider('caracterizacao')]
    public function test_calcula_litros_de_agua(float $gramas, float $litros): void
    {
        $this->assertEqualsWithDelta($litros, ExtracaoService::calcularExtracaoFrio($gramas), 1e-9);
    }
}
