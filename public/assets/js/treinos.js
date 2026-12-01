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
const family = 'movi-treino:' + (section?.dataset.sessao ?? '') + ':';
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
const now = () => Math.floor(Date.now() / 1000);
let end = Number(rest?.dataset.descanso ?? 0);
let paused = 0;
let restDuration = 0;
let restPreset = 0;
let restFinished = end > 0 && end <= now();
let restRequest = false;
let activeRequest = false;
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

const restKey = family + 'rest-visual';
function rememberRest() {
    // A aba guarda apenas a duração visual. O prazo continua vindo do servidor.
    if (end > now() && restDuration) {
        setDraft(restKey, { end, duration: restDuration, preset: restPreset });
    } else {
        removeDraft(restKey);
    }
}

/** Atualiza os relógios a partir dos instantes absolutos e anuncia o fim do descanso uma única vez. */
function tick() {
    const current = now();
    if (start) start.textContent = format(current - Number(start.dataset.inicio), true);
    if (!rest) return;
    const remaining = paused || Math.max(0, end - current);
    if (end && !remaining && !restFinished && !restRequest) {
        restFinished = true;
        rememberRest();
        statusRest.textContent = 'Descanso concluído.';
        playRestSound();
    }

    const clock = format(remaining);
    rest.textContent = clock;
    restSummary.textContent = clock;

    const progress = restDuration ? Math.min(1, remaining / restDuration) : 0;
    restRing.style.strokeDashoffset = String(100 * (1 - progress));
    restPercent.hidden = remaining > 0 && !restDuration;
    restPercent.textContent = `${Math.round(100 * progress)}% restante`;
    restVisual.dataset.state = paused ? 'paused' : remaining ? 'running' : restFinished ? 'finished' : 'idle';
    restState.textContent = { paused: 'Pausado', running: 'Em andamento', finished: 'Concluído', idle: 'Aguardando' }[restVisual.dataset.state];

    pauseButton.textContent = paused ? 'Retomar' : 'Pausar';
    pauseButton.disabled = !remaining;
    endButton.disabled = !remaining;
    restartButton.disabled = !restDuration;
    for (const button of presets) {
        button.setAttribute('aria-pressed', String(remaining > 0 && Number(button.value) === restPreset));
    }
}

/** Envia o formulário com CSRF e o botão acionado. Uma resposta HTML pode indicar expiração da sessão.
 * @param {HTMLFormElement} form Formulário que fornece os campos e a URL.
 * @param {HTMLElement|null} [submitter] Botão que identifica a ação escolhida.
 * @param {Object<string,string>} [fields] Campos que substituem os valores do formulário.
 * @returns {Promise<Object>} Resposta JSON do controller, ou rejeição com a mensagem de falha. */
async function post(form, submitter, fields) {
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
async function setRest(form, seconds, action, preset = 0) {
    if (activeRequest) {
        statusRest.textContent = 'Aguarde o salvamento atual.';
        return;
    }
    activeRequest = true;
    restRequest = true;
    let message;
    try {
        const data = await post(form, null, { segundos: String(action === 'pause' ? 0 : seconds) });
        end = Number(data.descanso ?? 0);
        paused = action === 'pause' ? seconds : 0;
        restFinished = false;
        if (action === 'start' || action === 'restart') {
            restDuration = seconds;
            restPreset = preset;
        }
        rememberRest();
        message = {
            start: 'Descanso iniciado.', restart: 'Descanso reiniciado.', resume: 'Descanso retomado.',
            pause: 'Descanso pausado nesta página.', end: 'Descanso encerrado.',
        }[action];
    } catch (error) {
        message = error.message;
    } finally {
        activeRequest = false;
        restRequest = false;
    }
    statusRest.textContent = message;
    tick();
}

/** Seleciona somente controles editáveis que participam do rascunho da série. */
const editable = (form) =>
    Array.from(form.elements).filter(
        (field) => field.name && ['number', 'textarea', 'select-one'].includes(field.type),
    );
/** Recupera o JSON da aba. Conteúdo inválido ou armazenamento indisponível resulta em null. */
const getDraft = (key) => {
    try {
        return JSON.parse(sessionStorage.getItem(key) ?? 'null');
    } catch {
        return null;
    }
};
/** Guarda dados da sessão que podem ser recuperados na mesma aba. */
const setDraft = (key, values) => {
    try {
        sessionStorage.setItem(key, JSON.stringify(values));
    } catch {
        /* O salvamento no servidor continua disponível. */
    }
};
/** Remove dados locais que não precisam mais ser recuperados. */
const removeDraft = (key) => {
    try {
        sessionStorage.removeItem(key);
    } catch {
        /* O armazenamento local é opcional. */
    }
};

if (rest) {
    const saved = getDraft(restKey);
    if (end > now() && saved?.end === end && Number.isInteger(saved.duration) && saved.duration > 0) {
        restDuration = saved.duration;
        restPreset = saved.preset;
    }

    for (const element of [pauseButton, restartButton, soundButton, restState]) element.hidden = false;
    pauseButton.addEventListener('click', () => {
        const form = pauseButton.form;
        if (paused) return setRest(form, paused, 'resume');
        const remaining = end - now();
        if (remaining > 0) setRest(form, remaining, 'pause');
    });
    restartButton.addEventListener('click', () => setRest(restartButton.form, restDuration, 'restart', restPreset));
    document.querySelectorAll('[data-rest-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const values = new FormData(form, event.submitter ?? undefined);
            const seconds = Number(values.get('segundos'));
            const ending = event.submitter === endButton;
            const preset = event.submitter?.hasAttribute('data-rest-preset') ? seconds : 0;
            if (ending || (Number.isInteger(seconds) && seconds >= 1 && seconds <= 86400)) {
                setRest(form, seconds, ending ? 'end' : 'start', preset);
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
    tick();
    // O prazo absoluto evita acumular atrasos quando a aba fica em segundo plano.
    window.setInterval(tick, 500);
    window.addEventListener('pageshow', tick);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) tick();
    });
}

/** Liga eventos nos cartões novos ou já existentes e recupera o rascunho de cada série pelo treino, item e série.
 * @param {Document|DocumentFragment} [root=document] Página inicial ou fragmento HTML devolvido pelo servidor. */
function bindSeries(root = document) {
    for (const form of root.querySelectorAll('[data-serie-form]')) {
        const key = family + form.dataset.item + ':' + form.dataset.serie;
        const fields = editable(form);
        const status = form.querySelector('[data-save-status]');
        const chave = form.elements.namedItem('chave');
        const card = form.closest('[data-serie-card]');
        const autosave = start && form.dataset.serie !== '0' && card.dataset.estado === 'pendente';
        let scheduled;
        // A comparação usa apenas os valores editáveis para reconhecer alterações feitas durante o envio.
        const valuesNow = () => Object.fromEntries(fields.map((field) => [field.name, field.value]));
        const draft = getDraft(key);
        if (draft) {
            for (const field of fields) if (typeof draft[field.name] === 'string') field.value = draft[field.name];
            if (chave && /^[a-f0-9]{32}$/.test(draft.chave ?? '')) chave.value = draft.chave;
            form.closest('details').open = true;
            status.textContent = 'Rascunho recuperado nesta aba. Salve para enviar ao servidor.';
        }
        const store = () => {
            const values = valuesNow();
            if (chave) values.chave = chave.value;
            setDraft(key, values);
        };
        // Só séries pendentes já existentes têm salvamento automático. Uma série nova aguarda o envio explícito.
        const savePending = async () => {
            if (!form.isConnected || !form.checkValidity()) return;
            if (activeRequest) {
                scheduled = window.setTimeout(savePending, 600);
                return;
            }
            activeRequest = true;
            const snapshot = JSON.stringify(valuesNow());
            status.textContent = 'Salvando rascunho…';
            try {
                await post(form, null, { estado: 'pendente', modo: 'rascunho' });
                // Se houve outra edição durante o envio, a aba ainda precisa do rascunho.
                if (snapshot === JSON.stringify(valuesNow())) {
                    removeDraft(key);
                    status.textContent = 'Rascunho salvo no treino.';
                }
            } catch (error) {
                status.textContent = error.message + ' O rascunho continua nesta aba.';
            } finally {
                activeRequest = false;
            }
        };
        const changed = () => {
            store();
            if (autosave) {
                window.clearTimeout(scheduled);
                // O intervalo depois da última edição evita uma requisição a cada tecla.
                scheduled = window.setTimeout(savePending, 950);
            }
        };
        form.addEventListener('input', changed);
        form.querySelectorAll('[data-preencher]').forEach((button) =>
            button.addEventListener('click', (event) => {
                for (const [name, value] of Object.entries(JSON.parse(event.currentTarget.dataset.preencher))) {
                    const input = form.elements.namedItem(name);
                    if (input) input.value = value;
                }
                changed();
            }),
        );
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (activeRequest) {
                status.textContent = 'Aguarde o salvamento atual.';
                return;
            }
            activeRequest = true;
            window.clearTimeout(scheduled);
            store();
            status.textContent = 'Salvando…';
            try {
                const request = post(form, event.submitter);
                form.inert = true;
                const data = await request;
                removeDraft(key);
                if (!data.serie) {
                    window.location.reload();
                    return;
                }
                const template = document.createElement('template');
                // O fragmento vem das views do próprio servidor, que escapam os dados do usuário.
                template.innerHTML = data.serie + (data.novaSerie ?? '');
                const updated = template.content.firstElementChild;
                updated.open = updated.dataset.estado === 'pendente';
                bindSeries(template.content);
                card.replaceWith(template.content);
                if (totalSeries) {
                    totalSeries.textContent = section.querySelectorAll('[data-serie-card][data-estado="concluida"]').length;
                }
                if (rest) {
                    const updatedEnd = Number(data.descanso ?? 0);
                    if (data.descansoIniciado || updatedEnd !== end) {
                        end = updatedEnd;
                        paused = 0;
                        restDuration = Number(data.descansoIniciado ?? 0);
                        restPreset = 0;
                        restFinished = !data.descansoIniciado && end > 0 && end <= now();
                        rememberRest();
                        if (data.descansoIniciado) statusRest.textContent = 'Descanso iniciado.';
                    }
                    tick();
                }
                updated.querySelector('summary')?.focus({ preventScroll: true });
            } catch (error) {
                status.textContent = error.message + ' Seus valores continuam no formulário.';
            } finally {
                form.inert = false;
                activeRequest = false;
            }
        });
    }
}
bindSeries();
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
