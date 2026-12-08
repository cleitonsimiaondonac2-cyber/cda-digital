<div class="assistente" data-assistente>
    <button type="button" class="assistente-botao" data-assistente-abrir aria-expanded="false" aria-controls="assistente-janela" title="Assistente CDA">
        <img src="{{ asset('img/cda-logo.jpg') }}" alt="">
        <span class="sr-only">Assistente CDA</span>
    </button>

    <section id="assistente-janela" class="assistente-janela" role="dialog" aria-modal="false" aria-labelledby="assistente-titulo" hidden>
        <header class="assistente-topo">
            <span class="assistente-avatar" aria-hidden="true"><img src="{{ asset('img/cda-logo.jpg') }}" alt=""></span>
            <div class="assistente-topo-texto">
                <h2 id="assistente-titulo">Assistente CDA</h2>
                <p>Documentos, circulares e informação do site</p>
            </div>
            <button type="button" class="assistente-icone-botao" data-assistente-limpar title="Nova conversa">
                <svg class="icone" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M17.65 6.35A7.95 7.95 0 0 0 12 4a8 8 0 1 0 7.73 10h-2.08A6 6 0 1 1 12 6a5.9 5.9 0 0 1 4.22 1.78L13 11h7V4Z"/></svg>
                <span class="sr-only">Nova conversa</span>
            </button>
            <button type="button" class="assistente-icone-botao" data-assistente-fechar title="Fechar">
                <svg class="icone" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M18.3 5.71 12 12l6.3 6.29-1.41 1.42L10.59 13.4 4.3 19.7 2.89 18.29 9.18 12 2.89 5.71 4.3 4.3l6.29 6.29 6.3-6.29Z"/></svg>
                <span class="sr-only">Fechar</span>
            </button>
        </header>

        <div class="assistente-mensagens" data-assistente-mensagens aria-live="polite">
            <div class="assistente-mensagem assistente-mensagem-bot">
                <p>Olá! Sou o assistente da CDA. Posso procurar documentos (circulares, ordens de serviço, boletins) e responder com a informação publicada neste site.</p>
            </div>
            <div class="assistente-sugestoes" data-assistente-sugestoes>
                @foreach (['Circulares de 2023', 'Como ser despachante aduaneiro?', 'Estatuto da CDA', 'Contactos e horário', 'Último boletim'] as $sugestao)
                    <button type="button" data-assistente-sugestao>{{ $sugestao }}</button>
                @endforeach
            </div>
        </div>

        <form class="assistente-formulario" data-assistente-formulario>
            <label for="assistente-pergunta" class="sr-only">A sua pergunta</label>
            <textarea id="assistente-pergunta" rows="1" maxlength="500" placeholder="Escreva a sua pergunta…" data-assistente-pergunta required></textarea>
            <button type="submit" class="assistente-enviar" data-assistente-enviar>
                <svg class="icone" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M2 21 23 12 2 3v7l15 2-15 2Z"/></svg>
                <span class="sr-only">Enviar</span>
            </button>
        </form>
        <p class="assistente-nota">Respostas baseadas no conteúdo publicado no site. Confirme sempre no documento original.</p>
    </section>
</div>
