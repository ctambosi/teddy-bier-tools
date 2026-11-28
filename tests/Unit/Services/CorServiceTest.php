<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\CorService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CorServiceTest extends TestCase
{
    /** @return array<string, array{array{ebc: ?float, srm: ?float, lovibond: ?float}, float, float, float, string}> */
    public static function caracterizacao(): array
    {
        return [
            'EBC 20' => [['ebc' => 20.0, 'srm' => null, 'lovibond' => null], 20.0, 10.16, 8.0614203454894433, 'ebc'],
            'SRM 10' => [['ebc' => null, 'srm' => 10.0, 'lovibond' => null], 19.7, 10.0, 7.9433042964712826, 'srm'],
            'Lovibond 5' => [['ebc' => null, 'srm' => null, 'lovibond' => 5.0], 11.84561, 6.013, 5.0, 'lovibond'],
            'EBC 0 (mínimo)' => [['ebc' => 0.0, 'srm' => null, 'lovibond' => null], 0.0, 0.0, 0.56105123283626157, 'ebc'],
            'SRM 0 (mínimo)' => [['ebc' => null, 'srm' => 0.0, 'lovibond' => null], 0.0, 0.0, 0.56105123283626157, 'srm'],
            // Saída atual: Lovibond abaixo de ~0,561 dá SRM e EBC negativos (#34).
            'Lovibond 0 (mínimo)' => [['ebc' => null, 'srm' => null, 'lovibond' => 0.0], -1.4972, -0.76, 0.0, 'lovibond'],
        ];
    }

    /** @param array{ebc: ?float, srm: ?float, lovibond: ?float} $input */
    #[DataProvider('caracterizacao')]
    public function test_converte_a_partir_do_campo_informado(
        array $input,
        float $ebc,
        float $srm,
        float $lovibond,
        string $campo,
    ): void {
        $resultado = CorService::calcularCor($input);

        $this->assertEqualsWithDelta($ebc, $resultado['ebc'], 1e-9);
        $this->assertEqualsWithDelta($srm, $resultado['srm'], 1e-9);
        $this->assertEqualsWithDelta($lovibond, $resultado['lovibond'], 1e-9);
        $this->assertSame($campo, $resultado['campo_informado']);
    }
}
