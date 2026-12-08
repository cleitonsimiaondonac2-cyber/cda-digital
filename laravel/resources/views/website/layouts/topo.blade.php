<div class="barra-topo">
    <div class="max-w-6xl mx-auto px-4 barra-topo-conteudo">
        <ul class="barra-topo-contactos">
            <li>
                <svg class="icone" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.24 11.4 11.4 0 0 0 3.6.58 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.4 11.4 0 0 0 .58 3.6 1 1 0 0 1-.25 1Z"/></svg>
                <a href="tel:+25821305504">+258 21 305 504</a>
            </li>
            <li class="barra-topo-local">
                <svg class="icone" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 14.5 9 2.5 2.5 0 0 1 12 11.5Z"/></svg>
                <span>Maputo, Moçambique</span>
            </li>
        </ul>
        <div class="barra-topo-conta">
            @auth
                <a href="{{ url('/membro') }}" class="barra-topo-ligacao" title="Área do membro">
                    <span class="barra-topo-nome">{{ auth()->user()->name }}</span>
                </a>
                <form method="POST" action="{{ url('/sair') }}">@csrf
                    <button class="barra-topo-sair" title="Terminar sessão"><span>Sair</span></button>
                </form>
            @else
                <a href="{{ url('/entrar') }}" class="barra-topo-ligacao"><span>Entrar</span></a>
                <a href="{{ url('/registar') }}" class="botao-topo"><span>Registar</span></a>
            @endauth
        </div>
    </div>
</div>
