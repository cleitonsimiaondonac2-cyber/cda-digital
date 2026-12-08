// Mega menu, aviso de cookies e janela do Assistente CDA.

// Mega menu: abre com clique/teclado (e com hover via CSS no ecrã grande)
const megaLista = document.getElementById('mega-lista');
const megaToggle = document.querySelector('[data-mega-toggle]');
const megaItens = document.querySelectorAll('[data-mega-item]');
const megaBotao = (item) => item.querySelector('.mega-botao');
const megaFechar = (excepto = null) => megaItens.forEach((i) => {
    if (i === excepto) return;
    i.classList.remove('aberto');
    megaBotao(i).setAttribute('aria-expanded', 'false');
});
megaToggle?.addEventListener('click', () => {
    const aberto = megaLista.classList.toggle('aberto');
    megaToggle.setAttribute('aria-expanded', aberto);
    if (!aberto) megaFechar();
});
megaItens.forEach((item) => {
    const botao = megaBotao(item);
    botao.addEventListener('click', () => {
        const abrir = !item.classList.contains('aberto');
        megaFechar();
        item.classList.toggle('aberto', abrir);
        botao.setAttribute('aria-expanded', abrir);
    });
    item.addEventListener('mouseenter', () => megaFechar(item));
    botao.addEventListener('keydown', (e) => {
        if (e.key !== 'ArrowDown') return;
        e.preventDefault();
        megaFechar();
        item.classList.add('aberto');
        botao.setAttribute('aria-expanded', 'true');
        item.querySelector('.mega-painel a, .mega-painel input')?.focus();
    });
    item.addEventListener('focusout', (e) => {
        if (!item.contains(e.relatedTarget) && e.relatedTarget) megaFechar();
    });
});
document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    const aberto = document.querySelector('[data-mega-item].aberto');
    if (aberto && aberto.contains(document.activeElement)) megaBotao(aberto).focus();
    megaFechar();
});
document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-mega-item]')) megaFechar();
});

// Aviso de cookies: a escolha fica guardada 180 dias no cookie "cda_cookies"
const avisoCookies = document.querySelector('[data-cookies]');
if (avisoCookies) {
    const lerEscolha = () => document.cookie.split('; ').find((c) => c.startsWith('cda_cookies='))?.split('=')[1];
    if (!lerEscolha()) avisoCookies.hidden = false;
    avisoCookies.querySelectorAll('[data-cookies-escolha]').forEach((botao) => botao.addEventListener('click', () => {
        const seguro = location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `cda_cookies=${botao.dataset.cookiesEscolha}; Max-Age=${180 * 24 * 60 * 60}; Path=/; SameSite=Lax${seguro}`;
        avisoCookies.hidden = true;
    }));
    document.querySelectorAll('[data-cookies-abrir]').forEach((botao) => botao.addEventListener('click', () => {
        avisoCookies.hidden = false;
        avisoCookies.querySelector('button')?.focus();
    }));
}

// Assistente CDA: abrir e fechar a janela
const assistente = document.querySelector('[data-assistente]');
if (assistente) {
    const janela = assistente.querySelector('#assistente-janela');
    const abrir = assistente.querySelector('[data-assistente-abrir]');
    const definir = (aberto) => {
        janela.hidden = !aberto;
        abrir.setAttribute('aria-expanded', String(aberto));
    };
    abrir?.addEventListener('click', () => definir(janela.hidden));
    assistente.querySelector('[data-assistente-fechar]')?.addEventListener('click', () => {
        definir(false);
        abrir?.focus();
    });
    assistente.querySelector('[data-assistente-limpar]')?.addEventListener('click', () => {
        const mensagens = assistente.querySelector('[data-assistente-mensagens]');
        if (mensagens) mensagens.querySelectorAll('.assistente-mensagem:not(:first-child)').forEach((m) => m.remove());
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !janela.hidden) {
            definir(false);
            abrir?.focus();
        }
    });
}
