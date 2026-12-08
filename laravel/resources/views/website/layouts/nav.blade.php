@php
    // Grupos estáticos do menu. Cada grupo: resumo, ligação principal, colunas e atalho em destaque.
    $grupos = [
        'A CDA' => [
            'resumo' => 'Conheça a instituição que representa os despachantes aduaneiros de Moçambique.',
            'principal' => ['Quem somos', url('/instituicao')],
            'colunas' => [
                'Instituição' => [['Quem somos', url('/instituicao')], ['História', url('/historia')], ['Órgãos sociais', url('/orgaos')]],
                'Enquadramento' => [['Estatutos', url('/estatutos')], ['Parceiros e ligações', url('/parceiros')]],
            ],
            'atalho' => ['Fale com a CDA', 'Sede em Maputo e delegações em Nampula e na Beira.', 'Contactos', url('/contactos')],
        ],
        'Documentação' => [
            'resumo' => 'Legislação, circulares e formulários oficiais num só lugar.',
            'principal' => ['Todos os documentos', url('/documentos')],
            'colunas' => [
                'Legislação' => [['Leis', url('/documentos?tipo=Lei')], ['Decretos', url('/documentos?tipo=Decreto')], ['Regulamentos', url('/documentos?tipo=Regulamento')], ['Estatutos', url('/documentos?tipo=Estatuto')]],
                'Comunicação oficial' => [['Circulares', url('/documentos?tipo=Circular')], ['Comunicados', url('/documentos?tipo=Comunicado')], ['Convocatórias', url('/documentos?tipo=Convocatória')], ['Ordens de serviço', url('/documentos?tipo=Ordem de Serviço')]],
                'Publicações' => [['Relatórios', url('/documentos?tipo=Relatório')], ['Boletins', url('/documentos?tipo=Boletim')], ['Revista O Despachante', url('/revista')]],
            ],
            'pesquisa' => true,
        ],
        'Notícias' => [
            'resumo' => 'Acompanhe a vida da Câmara e do sector aduaneiro.',
            'principal' => ['Todas as notícias', url('/noticias')],
            'colunas' => [
                'Actualidade' => [['Últimas notícias', url('/noticias')], ['Actividades', url('/actividades')]],
                'Agenda' => [['Eventos', url('/eventos')]],
            ],
            'atalho' => ['Newsletter CDA', 'Receba notícias, circulares e comunicados no seu email.', 'Subscrever', url('/').'#newsletter-email'],
        ],
        'Membros' => [
            'resumo' => 'Área reservada aos despachantes e directório público.',
            'principal' => ['Área do membro', url('/membro')],
            'colunas' => [
                'Acesso' => [['Entrar', url('/entrar')], ['Criar conta', url('/registar')], ['Recuperar a senha', url('/recuperar-senha')]],
                'Serviços' => [['Quotas e pagamentos', url('/membro/quotas')], ['Requerimentos', url('/membro/requerimentos')], ['Documentos', url('/membro/documentos')]],
            ],
            'atalho' => ['Procura um despachante?', 'Consulte o directório público dos despachantes registados.', 'Abrir o directório', url('/directorio')],
        ],
    ];
@endphp

<nav class="mega" aria-label="Principal">
    <button type="button" class="mega-toggle" data-mega-toggle aria-expanded="false" aria-controls="mega-lista">
        <span class="mega-toggle-icone" aria-hidden="true"></span> Menu
    </button>
    <ul id="mega-lista" class="mega-lista">
        <li class="mega-item"><a href="{{ url('/') }}" class="mega-botao {{ request()->is('/') ? 'activo' : '' }}" @if (request()->is('/')) aria-current="page" @endif>Página inicial</a></li>
        @foreach ($grupos as $titulo => $g)
            @php $id = 'mega-painel-'.$loop->index; @endphp
            <li class="mega-item" data-mega-item>
                <button type="button" class="mega-botao" aria-expanded="false" aria-controls="{{ $id }}">{{ $titulo }} <span class="mega-seta" aria-hidden="true"></span></button>
                <div class="mega-painel" id="{{ $id }}">
                    <div class="mega-conteudo">
                        <div class="mega-intro">
                            <strong>{{ $titulo }}</strong>
                            <p>{{ $g['resumo'] }}</p>
                            <a href="{{ $g['principal'][1] }}" class="mega-intro-botao">{{ $g['principal'][0] }} &rarr;</a>
                        </div>
                        <div class="mega-colunas">
                            @foreach ($g['colunas'] as $cabecalho => $ligacoes)
                                <div class="mega-coluna">
                                    <h3>{{ $cabecalho }}</h3>
                                    <ul>
                                        @foreach ($ligacoes as [$rotulo, $destino])
                                            <li><a href="{{ $destino }}">{{ $rotulo }}</a></li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                        @if (! empty($g['pesquisa']) || ! empty($g['atalho']))
                        <div class="mega-atalho">
                            @if (! empty($g['pesquisa']))
                                <h3>Pesquisar documentos</h3>
                                <form method="GET" action="{{ url('/documentos') }}" role="search">
                                    <label class="sr-only" for="mega-pesquisa">Título do documento</label>
                                    <input id="mega-pesquisa" type="search" name="q" placeholder="Título do documento">
                                    <button>Procurar</button>
                                </form>
                            @else
                                <h3>{{ $g['atalho'][0] }}</h3>
                                <p>{{ $g['atalho'][1] }}</p>
                                <a href="{{ $g['atalho'][3] }}" class="mega-atalho-botao">{{ $g['atalho'][2] }}</a>
                            @endif
                        </div>
                        @endif
                    </div>
                </div>
            </li>
        @endforeach
        <li class="mega-item"><a href="{{ url('/eventos') }}" class="mega-botao {{ request()->is('eventos*') ? 'activo' : '' }}">Eventos</a></li>
        <li class="mega-item"><a href="{{ url('/contactos') }}" class="mega-botao {{ request()->is('contactos') ? 'activo' : '' }}">Contactos</a></li>
    </ul>
</nav>
