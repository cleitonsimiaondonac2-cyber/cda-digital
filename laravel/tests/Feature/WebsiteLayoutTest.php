<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class WebsiteLayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        Route::middleware('web')->get('/__layout-teste', function () {
            $factory = view();
            $factory->startSection('titulo', 'Página de teste');
            $factory->startSection('conteudo', '<p>Conteúdo dummy</p>');

            return view('website.layouts.app');
        });
    }

    public function test_layout_publico_renderiza_topo_nav_rodape_cookies_e_assistente(): void
    {
        $resposta = $this->get('/__layout-teste');

        $resposta->assertOk();
        $resposta->assertSee('<title>Página de teste - Câmara dos Despachantes Aduaneiros de Moçambique</title>', false);
        $resposta->assertSee('nav class="mega" aria-label="Principal"', false);
        $resposta->assertSee('<footer class="mega-rodape">', false);
        $resposta->assertSee('data-cookies', false);
        $resposta->assertSee('data-assistente-abrir', false);
    }
}
