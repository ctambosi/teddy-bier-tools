<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Acesso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustProxiesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_teste/proxy', fn (Request $request) => [
            'ip' => $request->ip(),
            'secure' => $request->isSecure(),
            'host' => $request->getHost(),
            'port' => $request->getPort(),
            'prefix' => $request->getBaseUrl(),
        ]);
    }

    public function test_acesso_grava_ip_do_x_forwarded_for(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->get('/', ['X-Forwarded-For' => '203.0.113.7'])
            ->assertOk();

        $this->assertSame(['203.0.113.7'], Acesso::pluck('ip')->all());
    }

    public function test_header_forwarded_nao_e_confiavel(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->get('/', ['Forwarded' => 'for=198.51.100.9'])
            ->assertOk();

        $this->assertSame(['10.0.0.1'], Acesso::pluck('ip')->all());
    }

    public function test_confia_nos_headers_x_forwarded(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->get('/_teste/proxy', [
                'X-Forwarded-For' => '203.0.113.7',
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'cerveja.example.com',
                'X-Forwarded-Port' => '8443',
                'X-Forwarded-Prefix' => '/app',
            ])
            ->assertOk()
            ->assertExactJson([
                'ip' => '203.0.113.7',
                'secure' => true,
                'host' => 'cerveja.example.com',
                'port' => 8443,
                'prefix' => '/app',
            ]);
    }
}
