
const catalogo = document.querySelector('.catalogo-moderno');
const botoes = document.querySelectorAll('[data-visualizacao]');
const controles = document.querySelector('.biblioteca-visualizacao');

function alterarVisualizacao(modo) {
    catalogo.classList.toggle('modo-lista', modo === 'lista');

    botoes.forEach(botao => {
        const ativo = botao.dataset.visualizacao === modo;

        botao.classList.toggle('visualizacao-ativa', ativo);
        botao.setAttribute('aria-pressed', String(ativo));
    });

    try {
        localStorage.setItem('movi-visualizacao', modo);
    } catch {
        // A alternância funciona mesmo sem armazenamento.
    }
}

if (catalogo && controles && botoes.length) {
    let modoSalvo = 'grade';

    try {
        modoSalvo = localStorage.getItem('movi-visualizacao') === 'lista'
            ? 'lista'
            : 'grade';
    } catch {
        // Mantém a grade como padrão.
    }

    alterarVisualizacao(modoSalvo);

    botoes.forEach(botao => {
        botao.addEventListener('click', () => {
            alterarVisualizacao(botao.dataset.visualizacao);
        });
    });

    controles.hidden = false;
}
