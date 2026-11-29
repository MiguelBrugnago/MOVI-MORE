'use strict';

const section = document.querySelector('[data-sessao]');
const start = document.querySelector('[data-inicio]');
const rest = document.querySelector('[data-descanso]');
const statusRest = document.querySelector('[data-rest-status]');
const family = 'movi-treino:' + (section?.dataset.sessao ?? '') + ':';
/** Formata segundos inteiros para o relógio do treino ou do descanso.
 * @param {number} seconds Tempo restante ou decorrido em segundos.
 * @param {boolean} [showHours=false] Exibe as horas mesmo antes da primeira hora.
 * @returns {string} Tempo com os componentes separados por dois-pontos. */
const format = (seconds, showHours = false) => {
    const n = Math.max(0, Math.floor(seconds));
    const sections = [Math.floor(n / 60) % 60, n % 60];
    if (showHours || n >= 3600) sections.unshift(Math.floor(n / 3600));
    return sections.map((value) => String(value).padStart(2, '0')).join(':');
};
// Os prazos do controller vêm em segundos Unix. Date.now() mede milissegundos.
const now = () => Math.floor(Date.now() / 1000);
let end = Number(rest?.dataset.descanso ?? 0);
let paused = 0;
let activeRequest = false;

// Elementos visuais do cronômetro de descanso.
const restVisual = document.querySelector('[data-rest-visual]');
const restRing = document.querySelector('[data-rest-ring]');
const restState = document.querySelector('[data-rest-state]');
const restPercent = document.querySelector('[data-rest-percent]');
const restSound = document.querySelector('[data-rest-sound]');

let restDuration = Math.max(0, end - now());
let restPreset = null;
let restFinished = false;
let soundEnabled = false;
let audioContext = null;

// Guarda a referência visual do descanso na aba atual.
const restVisualKey = family + 'rest-visual';

try {
    const savedRest = JSON.parse(
        sessionStorage.getItem(restVisualKey) || 'null'
    );

    if (savedRest && savedRest.end === end && end > now()) {
        restDuration = Math.max(
            restDuration,
            Number(savedRest.duration) || 0
        );

        restPreset = savedRest.preset;
    }
} catch {
    // O cronômetro funciona mesmo sem armazenamento local.
}

function salvarReferenciaDescanso() {
    try {
        if (end > now()) {
            sessionStorage.setItem(
                restVisualKey,
                JSON.stringify({
                    end: end,
                    duration: restDuration,
                    preset: restPreset
                })
            );
        } else {
            sessionStorage.removeItem(restVisualKey);
        }
    } catch {
        // O armazenamento local é opcional.
    }
}

// Atualiza o círculo, as cores e o estado do descanso.
function atualizarVisualDescanso(remaining) {
    if (!restVisual || !restRing || !restState) return;

    const progress = restDuration > 0
        ? Math.min(1, Math.max(0, remaining / restDuration))
        : 0;

    restRing.style.strokeDashoffset =
        String(100 - progress * 100);

// Converte o progresso restante em porcentagem.
if (restPercent) {
    const porcentagem = Math.round(progress * 100);

    restPercent.textContent =
        `${porcentagem}% restante`;
}

    let state = 'idle';
    let label = 'Aguardando';

    if (paused > 0) {
        state = 'paused';
        label = 'Pausado';
    } else if (remaining > 0 && end > 0) {
        state = 'running';
        label = 'Em andamento';
    } else if (restFinished) {
        state = 'finished';
        label = 'Concluído!';
    }

    restVisual.dataset.state = state;
    restState.textContent = label;

    document.querySelectorAll('[data-rest-preset]')
        .forEach((button) => {
            const selected =
                Number(button.value) === restPreset &&
                remaining > 0;

            button.setAttribute(
                'aria-pressed',
                String(selected)
            );
        });

    const pauseControl = document.querySelector(
        '[data-rest-pause]'
    );

    if (pauseControl) {
        pauseControl.setAttribute(
            'aria-pressed',
            String(paused > 0)
        );
    }
}

// Ativa ou desativa o alerta sonoro por escolha do usuário.
if (restSound) {
    restSound.hidden = false;

    restSound.addEventListener('click', async () => {
        if (soundEnabled) {
            soundEnabled = false;
        } else {
            try {
                const AudioAPI =
                    window.AudioContext ||
                    window.webkitAudioContext;

                if (!AudioAPI) {
                    throw new Error('Áudio indisponível.');
                }

                if (!audioContext) {
                    audioContext = new AudioAPI();
                }


await audioContext.resume();

if (audioContext.state !== 'running') {
    throw new Error('O navegador bloqueou o áudio.');
}

soundEnabled = true;

// Reproduz uma prévia para confirmar a ativação.
tocarAlertaDescanso();

statusRest.textContent = 'Alerta sonoro ativado.';


            } catch {
                statusRest.textContent =
                    'Não foi possível ativar o som.';
                return;
            }
        }

        restSound.textContent = soundEnabled
            ? 'Desativar som'
            : 'Ativar som';

        restSound.setAttribute(
            'aria-pressed',
            String(soundEnabled)
        );
    });
}

// Reproduz dois sinais sonoros curtos ao concluir o descanso.
function tocarAlertaDescanso() {
    if (!soundEnabled || !audioContext) return;
    if (audioContext.state !== 'running') return;

    try {
        const inicio = audioContext.currentTime;

        [660, 880].forEach((frequencia, indice) => {
            const oscillator =
                audioContext.createOscillator();

            const volume =
                audioContext.createGain();

            const momento = inicio + indice * 0.22;

            oscillator.type = 'sine';
            oscillator.frequency.value = frequencia;

            volume.gain.setValueAtTime(0, momento);
            volume.gain.linearRampToValueAtTime(
                0.15, momento + 0.03
            );

            volume.gain.exponentialRampToValueAtTime(
                0.001, momento + 0.18
            );

            oscillator.connect(volume);
            volume.connect(audioContext.destination);

            oscillator.start(momento);
            oscillator.stop(momento + 0.20);
        });

    } catch {
        // Uma falha no áudio não interrompe o treino.
    }
}



// Atualiza o contador após o salvamento de uma série.
function atualizarContadoresTreino() {
    if (!section) return;

    const contadorSeries = section.querySelector(
        '[data-total-series]'
    );

    const contadorExercicios = section.querySelector(
        '[data-total-exercicios]'
    );

    if (contadorSeries) {
        contadorSeries.textContent = section.querySelectorAll(
            '[data-serie-card][data-estado="concluida"]'
        ).length;
    }

    if (contadorExercicios) {
        contadorExercicios.textContent = section.querySelectorAll(
            'article[id^="exercicio-"]'
        ).length;
    }
}


/** Atualiza os relógios a partir dos instantes absolutos e anuncia o fim do descanso uma única vez. */


function tick() {
    // Mantém o cronômetro principal do treino.
    if (start) {
        start.textContent = format(
            now() - Number(start.dataset.inicio),
            true
        );
    }

    if (!rest) return;

    const remaining = Math.max(
        0,
        paused || end - now()
    );

    rest.textContent = format(remaining);

    // Detecta quando o descanso termina naturalmente.
    if (end && end <= now()) {
        end = 0;
        restFinished = true;

        statusRest.textContent =
            'Descanso concluído! Hora da próxima série.';

        // Reproduz o alerta sonoro.
        if (restDuration > 0) {
            tocarAlertaDescanso();
        }

        salvarReferenciaDescanso();
    }

    // Atualiza o círculo, a porcentagem e as cores.
    atualizarVisualDescanso(remaining);
}

// O navegador redesenha o relógio a cada meio segundo. O prazo absoluto evita acumular atrasos.
if (start || rest) window.setInterval(tick, 500);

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

/** Salva a duração e usa o prazo devolvido pelo servidor para sincronizar o relógio desta página.
 * @param {HTMLFormElement} form Formulário da sessão.
 * @param {HTMLElement|null} submitter Botão acionado, quando houver.
 * @param {number} seconds Segundos de descanso; zero encerra a contagem. */

async function setRest(form, submitter, seconds) {
    if (activeRequest) return;

    activeRequest = true;

    const retomando =
        submitter === null &&
        paused > 0 &&
        seconds === paused;

    try {
        const data = await post(
            form,
            submitter,
            { segundos: String(seconds) }
        );

        end = Number(data.descanso ?? 0);

        if (!retomando) {
            restDuration = seconds;

            restPreset = submitter?.hasAttribute(
                'data-rest-preset'
            ) ? seconds : null;
        }

        paused = 0;
        restFinished = false;

        statusRest.textContent = seconds
            ? 'Cronômetro atualizado.'
            : 'Descanso encerrado.';

        pauseButton.textContent = 'Pausar';

        salvarReferenciaDescanso();
        tick();

    } catch (error) {
        statusRest.textContent = error.message;

    } finally {
        activeRequest = false;
    }
}

const pauseButton = document.querySelector('[data-rest-pause]');
if (pauseButton) {
    pauseButton.hidden = false;
    pauseButton.addEventListener('click', async () => {
        const form = pauseButton.closest('form');
        if (paused) return setRest(form, null, paused);
        const remaining = Math.max(0, end - now());
        if (!remaining || activeRequest) return;
        activeRequest = true;
        try {
            // Pausar limpa o prazo no servidor; só esta página guarda o restante para uma retomada.
            await post(form, null, { segundos: '0' });
            end = 0;
            paused = remaining;
            pauseButton.textContent = 'Retomar';
            statusRest.textContent = 'Descanso pausado nesta página.';
            tick();
        } catch (error) {
            statusRest.textContent = error.message;
        } finally {
            activeRequest = false;
        }
    });
}
document.querySelectorAll('[data-rest-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const values = new FormData(form, event.submitter ?? undefined);
        const seconds = Number(values.get('segundos'));
        if (Number.isInteger(seconds) && seconds >= 0) setRest(form, event.submitter, seconds);
    });
});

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
/** Guarda os valores da série na aba, incluindo a chave necessária para repetir o envio. */
const setDraft = (key, values) => {
    try {
        sessionStorage.setItem(key, JSON.stringify(values));
    } catch {
        /* O salvamento no servidor continua disponível. */
    }
};
/** Remove a cópia local depois da confirmação do servidor. */
const removeDraft = (key) => {
    try {
        sessionStorage.removeItem(key);
    } catch {
        /* O armazenamento local é opcional. */
    }
};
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
                atualizarContadoresTreino();
                if (rest) {
                    const updatedEnd = Number(data.descanso ?? 0);

if (updatedEnd && updatedEnd !== end) {
    paused = 0;

    restDuration = Math.max(
        0,
        updatedEnd - now()
    );

    restPreset = null;
    restFinished = false;

    pauseButton.textContent = 'Pausar';
    statusRest.textContent = 'Descanso iniciado.';
}

end = updatedEnd;

salvarReferenciaDescanso();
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
