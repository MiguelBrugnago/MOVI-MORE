'use strict';

const section = document.querySelector('[data-sessao]');
const start = document.querySelector('[data-inicio]');
const rest = document.querySelector('[data-descanso]');
const statusRest = document.querySelector('[data-rest-status]');
const restSummary = document.querySelector('[data-rest-summary]');
const restVisual = document.querySelector('[data-rest-visual]');
const restRing = document.querySelector('[data-rest-ring]');
const restPercent = document.querySelector('[data-rest-percent]');
const restState = document.querySelector('[data-rest-state]');
const pauseButton = document.querySelector('[data-rest-pause]');
const endButton = document.querySelector('[data-rest-end]');
const restartButton = document.querySelector('[data-rest-restart]');
const soundButton = document.querySelector('[data-rest-sound]');
const presets = document.querySelectorAll('[data-rest-preset]');
const totalSeries = section?.querySelector('[data-total-series]');
const prefixoRascunho = 'movi-treino:' + (section?.dataset.sessao ?? '') + ':';
/** Formata segundos inteiros para o relógio do treino ou do descanso.
 * @param {number} seconds Tempo restante ou decorrido em segundos.
 * @param {boolean} [showHours=false] Exibe as horas mesmo antes da primeira hora.
 * @returns {string} Tempo com os componentes separados por dois-pontos. */
const format = (seconds, showHours = false) => {
    const n = Math.max(0, Math.floor(seconds));
    const minutes = Math.floor(n / 60);
    const sections = [showHours ? minutes % 60 : minutes, n % 60];
    if (showHours) sections.unshift(Math.floor(minutes / 60));
    return sections.map((value) => String(value).padStart(2, '0')).join(':');
};
// Os prazos do controller vêm em segundos Unix. Date.now() mede milissegundos.
const agoraEmSegundos = () => Math.floor(Date.now() / 1000);
let prazoDescanso = Number(rest?.dataset.descanso ?? 0);
let segundosPausados = 0;
let duracaoDescanso = 0;
let duracaoPredefinida = 0;
let descansoConcluido = prazoDescanso > 0 && prazoDescanso <= agoraEmSegundos();
let enviandoDescanso = false;
let salvamentoEmAndamento = false;
let soundEnabled = false;
let audioContext;

function playRestSound() {
    if (!soundEnabled || audioContext?.state !== 'running') return;
    try {
        const startAt = audioContext.currentTime;
        [660, 880].forEach((frequency, index) => {
            const oscillator = audioContext.createOscillator();
            const volume = audioContext.createGain();
            const at = startAt + index * 0.22;
            oscillator.frequency.value = frequency;
            volume.gain.setValueAtTime(0, at);
            volume.gain.linearRampToValueAtTime(0.15, at + 0.03);
            volume.gain.exponentialRampToValueAtTime(0.001, at + 0.18);
            oscillator.connect(volume);
            volume.connect(audioContext.destination);
            oscillator.start(at);
            oscillator.stop(at + 0.2);
        });
    } catch {
        // O relógio continua funcionando se o áudio falhar.
    }
}

const chaveVisualDescanso = prefixoRascunho + 'rest-visual';
function guardarDuracaoVisual() {
    // A aba guarda apenas a duração visual. O prazo continua vindo do servidor.
    if (prazoDescanso > agoraEmSegundos() && duracaoDescanso) {
        guardarRascunho(chaveVisualDescanso, { end: prazoDescanso, duration: duracaoDescanso, preset: duracaoPredefinida });
    } else {
        removerRascunho(chaveVisualDescanso);
    }
}

/** Atualiza os relógios a partir dos instantes absolutos e anuncia o fim do descanso uma única vez. */
function atualizarRelogios() {
    const current = agoraEmSegundos();
    if (start) start.textContent = format(current - Number(start.dataset.inicio), true);
    if (!rest) return;
    const remaining = segundosPausados || Math.max(0, prazoDescanso - current);
    if (prazoDescanso && !remaining && !descansoConcluido && !enviandoDescanso) {
        descansoConcluido = true;
        guardarDuracaoVisual();
        statusRest.textContent = 'Descanso concluído.';
        playRestSound();
    }

    const clock = format(remaining);
    rest.textContent = clock;
    restSummary.textContent = clock;

    const progress = duracaoDescanso ? Math.min(1, remaining / duracaoDescanso) : 0;
    restRing.style.strokeDashoffset = String(100 * (1 - progress));
    restPercent.hidden = remaining > 0 && !duracaoDescanso;
    restPercent.textContent = `${Math.round(100 * progress)}% restante`;
    let estadoVisual = 'idle';
    if (segundosPausados) {
        estadoVisual = 'paused';
    } else if (remaining) {
        estadoVisual = 'running';
    } else if (descansoConcluido) {
        estadoVisual = 'finished';
    }
    restVisual.dataset.state = estadoVisual;
    restState.textContent = { paused: 'Pausado', running: 'Em andamento', finished: 'Concluído', idle: 'Aguardando' }[restVisual.dataset.state];

    pauseButton.textContent = segundosPausados ? 'Retomar' : 'Pausar';
    pauseButton.disabled = !remaining;
    endButton.disabled = !remaining;
    restartButton.disabled = !duracaoDescanso;
    for (const button of presets) {
        button.setAttribute('aria-pressed', String(remaining > 0 && Number(button.value) === duracaoPredefinida));
    }
}

/** Envia o formulário com CSRF e o botão acionado. Uma resposta HTML pode indicar expiração da sessão.
 * @param {HTMLFormElement} form Formulário que fornece os campos e a URL.
 * @param {HTMLElement|null} [submitter] Botão que identifica a ação escolhida.
 * @param {Object<string,string>} [fields] Campos que substituem os valores do formulário.
 * @returns {Promise<Object>} Resposta JSON do controller, ou rejeição com a mensagem de falha. */
async function enviarFormulario(form, submitter, fields) {
    const body = new FormData(form, submitter ?? undefined);
    for (const [key, value] of Object.entries(fields ?? {})) body.set(key, value);
    const response = await fetch(form.action, {
        method: 'POST',
        body,
        headers: { Accept: 'application/json' },
        redirect: 'follow',
    });
    if (!response.headers.get('content-type')?.includes('application/json')) {
        throw new Error('A sessão pode ter expirado. Reabra esta página antes de tentar novamente.');
    }
    const data = await response.json();
    if (!response.ok) throw new Error(data.erro ?? 'Falha ao salvar.');
    return data;
}

/** Usa o prazo devolvido pelo servidor. A pausa guarda o restante apenas nesta página. */
async function enviarDescanso(form, seconds, action, preset = 0) {
    if (salvamentoEmAndamento) {
        statusRest.textContent = 'Aguarde o salvamento atual.';
        return;
    }
    salvamentoEmAndamento = true;
    enviandoDescanso = true;
    let message;
    try {
        const data = await enviarFormulario(form, null, { segundos: String(action === 'pause' ? 0 : seconds) });
        prazoDescanso = Number(data.descanso ?? 0);
        segundosPausados = action === 'pause' ? seconds : 0;
        descansoConcluido = false;
        if (action === 'start' || action === 'restart') {
            duracaoDescanso = seconds;
            duracaoPredefinida = preset;
        }
        guardarDuracaoVisual();
        message = {
            start: 'Descanso iniciado.', restart: 'Descanso reiniciado.', resume: 'Descanso retomado.',
            pause: 'Descanso pausado nesta página.', end: 'Descanso encerrado.',
        }[action];
    } catch (error) {
        message = error.message;
    } finally {
        salvamentoEmAndamento = false;
        enviandoDescanso = false;
    }
    statusRest.textContent = message;
    atualizarRelogios();
}

/** Seleciona somente controles editáveis que participam do rascunho da série. */
const editable = (form) =>
    Array.from(form.elements).filter(
        (field) => field.name && ['number', 'textarea', 'select-one'].includes(field.type),
    );
/** Recupera o JSON da aba. Conteúdo inválido ou armazenamento indisponível resulta em null. */
const lerRascunho = (key) => {
    try {
        return JSON.parse(sessionStorage.getItem(key) ?? 'null');
    } catch {
        return null;
    }
};
/** Guarda dados da sessão que podem ser recuperados na mesma aba. */
const guardarRascunho = (key, values) => {
    try {
        sessionStorage.setItem(key, JSON.stringify(values));
    } catch {
        /* O salvamento no servidor continua disponível. */
    }
};
/** Remove dados locais que não precisam mais ser recuperados. */
const removerRascunho = (key) => {
    try {
        sessionStorage.removeItem(key);
    } catch {
        /* O armazenamento local é opcional. */
    }
};

if (rest) {
    const saved = lerRascunho(chaveVisualDescanso);
    if (prazoDescanso > agoraEmSegundos() && saved?.end === prazoDescanso && Number.isInteger(saved.duration) && saved.duration > 0) {
        duracaoDescanso = saved.duration;
        duracaoPredefinida = saved.preset;
    }

    for (const element of [pauseButton, restartButton, soundButton, restState]) element.hidden = false;
    pauseButton.addEventListener('click', () => {
        const form = pauseButton.form;
        if (segundosPausados) return enviarDescanso(form, segundosPausados, 'resume');
        const remaining = prazoDescanso - agoraEmSegundos();
        if (remaining > 0) enviarDescanso(form, remaining, 'pause');
    });
    restartButton.addEventListener('click', () => enviarDescanso(restartButton.form, duracaoDescanso, 'restart', duracaoPredefinida));
    document.querySelectorAll('[data-rest-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const values = new FormData(form, event.submitter ?? undefined);
            const seconds = Number(values.get('segundos'));
            const ending = event.submitter === endButton;
            const preset = event.submitter?.hasAttribute('data-rest-preset') ? seconds : 0;
            if (ending || (Number.isInteger(seconds) && seconds >= 1 && seconds <= 86400)) {
                enviarDescanso(form, seconds, ending ? 'end' : 'start', preset);
            }
        });
    });
    soundButton.addEventListener('click', async () => {
        soundButton.disabled = true;
        try {
            if (!soundEnabled) {
                const AudioAPI = window.AudioContext || window.webkitAudioContext;
                if (!AudioAPI) throw new Error('Áudio indisponível.');
                audioContext ??= new AudioAPI();
                await audioContext.resume();
                if (audioContext.state !== 'running') throw new Error('Áudio indisponível.');
                soundEnabled = true;
                playRestSound();
            } else {
                soundEnabled = false;
            }
            soundButton.setAttribute('aria-pressed', String(soundEnabled));
            statusRest.textContent = soundEnabled ? 'Alerta sonoro ativado.' : 'Alerta sonoro desativado.';
        } catch {
            statusRest.textContent = 'Não foi possível ativar o som.';
        } finally {
            soundButton.disabled = false;
        }
    });
}

if (start || rest) {
    atualizarRelogios();
    // O prazo absoluto evita acumular atrasos quando a aba fica em segundo plano.
    window.setInterval(atualizarRelogios, 500);
    window.addEventListener('pageshow', atualizarRelogios);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) atualizarRelogios();
    });
}

/** Uma edição que devolve o mesmo prazo preserva a pausa e a duração exibidas nesta página. */
function atualizarDescansoAposSerie(resposta) {
    if (!rest) return;
    const prazoRecebido = Number(resposta.descanso ?? 0);
    if (resposta.descansoIniciado || prazoRecebido !== prazoDescanso) {
        prazoDescanso = prazoRecebido;
        segundosPausados = 0;
        duracaoDescanso = Number(resposta.descansoIniciado ?? 0);
        duracaoPredefinida = 0;
        descansoConcluido = !resposta.descansoIniciado && prazoRecebido > 0 && prazoRecebido <= agoraEmSegundos();
        guardarDuracaoVisual();
        if (resposta.descansoIniciado) statusRest.textContent = 'Descanso iniciado.';
    }
    atualizarRelogios();
}

/** Liga eventos nos cartões novos ou já existentes e recupera o rascunho de cada série pelo treino, item e série.
 * @param {Document|DocumentFragment} [root=document] Página inicial ou fragmento HTML devolvido pelo servidor. */
function ativarFormulariosDeSerie(root = document) {
    for (const form of root.querySelectorAll('[data-serie-form]')) {
        const chaveRascunho = prefixoRascunho + form.dataset.item + ':' + form.dataset.serie;
        const fields = editable(form);
        const status = form.querySelector('[data-save-status]');
        const chave = form.elements.namedItem('chave');
        const card = form.closest('[data-serie-card]');
        const autosave = start && form.dataset.serie !== '0' && card.dataset.estado === 'pendente';
        let envioAgendado;
        // A comparação usa apenas os valores editáveis para reconhecer alterações feitas durante o envio.
        function lerCamposEditaveis() {
            const valores = {};
            for (const campo of fields) {
                valores[campo.name] = campo.value;
            }
            return valores;
        }
        const rascunho = lerRascunho(chaveRascunho);
        if (rascunho) {
            for (const campo of fields) {
                if (typeof rascunho[campo.name] === 'string') campo.value = rascunho[campo.name];
            }
            if (chave && /^[a-f0-9]{32}$/.test(rascunho.chave ?? '')) chave.value = rascunho.chave;
            form.closest('details').open = true;
            status.textContent = 'Rascunho recuperado nesta aba. Salve para enviar ao servidor.';
        }
        function guardarEdicaoLocal() {
            const valores = lerCamposEditaveis();
            if (chave) valores.chave = chave.value;
            guardarRascunho(chaveRascunho, valores);
        }
        // Só séries pendentes já existentes têm salvamento automático. Uma série nova aguarda o envio explícito.
        async function salvarRascunhoPendente() {
            if (!form.isConnected || !form.checkValidity()) return;
            if (salvamentoEmAndamento) {
                envioAgendado = window.setTimeout(salvarRascunhoPendente, 600);
                return;
            }
            salvamentoEmAndamento = true;
            const valoresEnviados = lerCamposEditaveis();
            status.textContent = 'Salvando rascunho…';
            try {
                await enviarFormulario(form, null, { estado: 'pendente', modo: 'rascunho' });
                // Se houve outra edição durante o envio, a aba ainda precisa do rascunho.
                if (fields.every((campo) => campo.value === valoresEnviados[campo.name])) {
                    removerRascunho(chaveRascunho);
                    status.textContent = 'Rascunho salvo no treino.';
                }
            } catch (error) {
                status.textContent = error.message + ' O rascunho continua nesta aba.';
            } finally {
                salvamentoEmAndamento = false;
            }
        }
        function registrarEdicao() {
            guardarEdicaoLocal();
            if (autosave) {
                window.clearTimeout(envioAgendado);
                // O intervalo depois da última edição evita uma requisição a cada tecla.
                envioAgendado = window.setTimeout(salvarRascunhoPendente, 950);
            }
        }
        form.addEventListener('input', registrarEdicao);
        for (const botao of form.querySelectorAll('[data-preencher]')) {
            botao.addEventListener('click', () => {
                const valores = JSON.parse(botao.dataset.preencher);
                for (const [name, value] of Object.entries(valores)) {
                    const input = form.elements.namedItem(name);
                    if (input) input.value = value;
                }
                registrarEdicao();
            });
        }
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (salvamentoEmAndamento) {
                status.textContent = 'Aguarde o salvamento atual.';
                return;
            }
            salvamentoEmAndamento = true;
            window.clearTimeout(envioAgendado);
            guardarEdicaoLocal();
            status.textContent = 'Salvando…';
            try {
                const request = enviarFormulario(form, event.submitter);
                form.inert = true;
                const data = await request;
                removerRascunho(chaveRascunho);
                if (!data.serie) {
                    window.location.reload();
                    return;
                }
                const template = document.createElement('template');
                // O fragmento vem das views do próprio servidor, que escapam os dados do usuário.
                template.innerHTML = data.serie + (data.novaSerie ?? '');
                const updated = template.content.firstElementChild;
                updated.open = updated.dataset.estado === 'pendente';
                ativarFormulariosDeSerie(template.content);
                card.replaceWith(template.content);
                if (totalSeries) {
                    totalSeries.textContent = section.querySelectorAll('[data-serie-card][data-estado="concluida"]').length;
                }
                atualizarDescansoAposSerie(data);
                updated.querySelector('summary')?.focus({ preventScroll: true });
            } catch (error) {
                status.textContent = error.message + ' Seus valores continuam no formulário.';
            } finally {
                form.inert = false;
                salvamentoEmAndamento = false;
            }
        });
    }
}
ativarFormulariosDeSerie();
const confirmation = document.createElement('dialog');
confirmation.className = 'treino-dialogo';
confirmation.setAttribute('aria-labelledby', 'treino-dialogo-titulo');
confirmation.setAttribute('aria-describedby', 'treino-dialogo-mensagem');
confirmation.innerHTML =
    '<h2 id="treino-dialogo-titulo">Confirmar ação</h2><p id="treino-dialogo-mensagem"></p>' +
    '<form method="dialog" class="treino-acoes"><button value="cancelar" autofocus>Voltar</button>' +
    '<button value="confirmar">Confirmar</button></form>';
if (document.querySelector('[data-confirm]')) document.body.append(confirmation);
let pendingConfirmation;
confirmation.addEventListener('close', () => {
    if (confirmation.returnValue === 'confirmar' && pendingConfirmation?.form.isConnected) {
        const { form, button } = pendingConfirmation;
        // Retoma o mesmo botão confirmado para preservar a ação original e as validações do formulário.
        form.requestSubmit(button);
    }
    pendingConfirmation = undefined;
});
document.addEventListener('submit', (event) => {
    const button = event.submitter;
    const message = button?.dataset.confirm;
    if (!message || pendingConfirmation?.button === button) return;
    if (typeof confirmation.showModal !== 'function') {
        if (!window.confirm(message)) event.preventDefault();
        return;
    }
    event.preventDefault();
    if (confirmation.open) return;
    pendingConfirmation = { form: event.target, button };
    confirmation.querySelector('p').textContent = message;
    confirmation.returnValue = 'cancelar';
    confirmation.showModal();
});
