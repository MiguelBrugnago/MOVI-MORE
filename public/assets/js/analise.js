'use strict';

const mapaMuscular = document.getElementById('mapa');

if (mapaMuscular) {
    const anuncio = mapaMuscular.querySelector('[data-mapa-anuncio]');
    const links = new Map();
    for (const link of mapaMuscular.querySelectorAll('[data-regiao]')) {
        const id = link.getAttribute('aria-controls');
        if (!links.has(id)) links.set(id, []);
        links.get(id).push(link);
    }
    let selecionado = null;
    let origem = null;
    let hover = null;
    let saida;

    function destacar(id) {
        clearTimeout(saida);
        if (hover === id) return;
        for (const link of links.get(hover) ?? []) link.removeAttribute('data-hover');
        for (const link of links.get(id) ?? []) link.setAttribute('data-hover', '');
        hover = id;
    }

    function linkDoAlvo(alvo) {
        return alvo?.closest?.('[data-regiao]');
    }

    mapaMuscular.addEventListener('pointerover', evento => {
        if (evento.pointerType === 'touch') return;
        const link = linkDoAlvo(evento.target);
        if (link) destacar(link.getAttribute('aria-controls'));
    });

    mapaMuscular.addEventListener('pointerout', evento => {
        if (evento.pointerType === 'touch' || !linkDoAlvo(evento.target)) return;
        const proximo = linkDoAlvo(evento.relatedTarget);
        if (proximo) destacar(proximo.getAttribute('aria-controls'));
        // Atravessar o pequeno espaço entre gomos não deve reiniciar a transição.
        else saida = setTimeout(() => destacar(null), 70);
    });

    function selecionar(id) {
        if (selecionado === id) return;

        if (selecionado) {
            const anterior = document.getElementById(selecionado);
            anterior.removeAttribute('data-selecionada');
            for (const detalhe of anterior.querySelectorAll('details[open]')) detalhe.open = false;
            for (const link of links.get(selecionado)) link.removeAttribute('aria-current');
        }

        selecionado = id;
        if (id) {
            const detalhe = document.getElementById(id);
            detalhe.setAttribute('data-selecionada', '');
            for (const link of links.get(id)) link.setAttribute('aria-current', 'location');
            anuncio.textContent = 'Região selecionada: ' + detalhe.querySelector('h3').textContent + '.';
        } else {
            anuncio.textContent = 'Seleção removida.';
        }
    }

    function cancelar() {
        selecionar(null);
        if (links.has(window.location.hash.slice(1))) {
            history.replaceState(history.state, '', window.location.pathname + window.location.search);
        }
        const vistaVisivel = mapaMuscular.querySelector('[name="mapa-vista"]:checked');
        (origem?.getClientRects().length ? origem : vistaVisivel)?.focus({ preventScroll: true });
    }

    function ativar(evento) {
        const link = linkDoAlvo(evento.target);
        if (!link || evento.altKey || evento.ctrlKey || evento.metaKey || evento.shiftKey) return;
        evento.preventDefault();
        origem = link;
        const id = link.getAttribute('aria-controls');
        if (selecionado === id) cancelar();
        else selecionar(id);
    }
    mapaMuscular.addEventListener('click', ativar);

    for (const limpar of mapaMuscular.querySelectorAll('[data-limpar-selecao]')) {
        limpar.addEventListener('click', evento => {
            evento.preventDefault();
            cancelar();
        });
    }

    mapaMuscular.addEventListener('keydown', evento => {
        if (evento.key === ' ') ativar(evento);
        if (evento.key === 'Escape' && selecionado) cancelar();
    });

    function abrirDestino() {
        const id = window.location.hash.slice(1);
        const link = links.get(id)?.[0];
        if (link) {
            origem = link;
            const vista = link.closest('[data-vista]').dataset.vista;
            mapaMuscular.querySelector(`[name="mapa-vista"][value="${vista}"]`).checked = true;
        }
        selecionar(link ? id : null);
    }

    mapaMuscular.setAttribute('data-mapa-interativo', '');
    window.addEventListener('hashchange', abrirDestino);
    abrirDestino();
}
