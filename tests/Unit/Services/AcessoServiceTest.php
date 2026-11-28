<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Acesso;
use App\Services\AcessoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Exceção ao Unit puro: o Service grava e conta no banco.
class AcessoServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-28 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_primeiro_acesso_do_ip_e_gravado(): void
    {
        AcessoService::registrar('203.0.113.7');

        $this->assertSame(['203.0.113.7'], Acesso::pluck('ip')->all());
    }

    public function test_mesmo_ip_antes_de_15_minutos_nao_grava_de_novo(): void
    {
        AcessoService::registrar('203.0.113.7');
        Carbon::setTestNow('2026-11-28 12:14:59');
        AcessoService::registrar('203.0.113.7');

        $this->assertSame(1, Acesso::count());
    }

    public function test_mesmo_ip_com_exatos_15_minutos_ainda_nao_grava(): void
    {
        AcessoService::registrar('203.0.113.7');
        Carbon::setTestNow('2026-11-28 12:15:00');
        AcessoService::registrar('203.0.113.7');

        $this->assertSame(1, Acesso::count());
    }

    public function test_mesmo_ip_depois_de_15_minutos_grava_de_novo(): void
    {
        AcessoService::registrar('203.0.113.7');
        Carbon::setTestNow('2026-11-28 12:15:01');
        AcessoService::registrar('203.0.113.7');

        $this->assertSame(2, Acesso::count());
    }

    public function test_ip_diferente_grava_mesmo_dentro_da_janela(): void
    {
        AcessoService::registrar('203.0.113.7');
        AcessoService::registrar('198.51.100.9');

        $this->assertSame(2, Acesso::count());
    }

    public function test_total_conta_os_acessos_gravados(): void
    {
        $this->assertSame(0, AcessoService::total());

        AcessoService::registrar('203.0.113.7');
        AcessoService::registrar('198.51.100.9');

        $this->assertSame(2, AcessoService::total());
    }
}
