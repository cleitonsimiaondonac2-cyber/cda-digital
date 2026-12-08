<div class="cabecalho">
    <div class="max-w-6xl mx-auto px-4 cabecalho-conteudo">
        <a href="{{ url('/') }}" class="cabecalho-marca">
            <img src="{{ asset('img/cda-logo.jpg') }}" alt="Logotipo da CDA" class="cabecalho-logo">
            <span class="cabecalho-texto">
                <span class="cabecalho-nome">Câmara dos Despachantes<br>Aduaneiros de Moçambique</span>
                <span class="cabecalho-lema">&ldquo;Por uma câmara coesa, interventiva e próspera&rdquo;</span>
            </span>
        </a>
        <form method="GET" action="{{ url('/documentos') }}" class="pesquisa" role="search">
            <label class="sr-only" for="pesquisa-topo">Pesquisar documentos</label>
            <svg class="icone pesquisa-icone" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M15.5 14h-.79l-.28-.27a6.5 6.5 0 1 0-.7.7l.27.28v.79l5 4.99L20.49 19Zm-6 0A4.5 4.5 0 1 1 14 9.5 4.5 4.5 0 0 1 9.5 14Z"/></svg>
            <input id="pesquisa-topo" type="search" name="q" placeholder="Pesquisar documentos">
            <button>Procurar</button>
        </form>
    </div>
</div>
