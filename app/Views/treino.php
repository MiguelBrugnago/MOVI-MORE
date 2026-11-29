<?php
// O estado da sessão controla os botões de execução e edição. Séries e resultados anteriores são agrupados por exercício.

/**
 * @var array $treino
 * @var array $itens
 * @var array<int,list<array>> $series Séries executadas ou pendentes por ID do item.
 * @var array $anterior
 * @var string|int|float|false|null $volume
 * @var array $recordesSessao
 * @var Closure $esc
 * @var Closure $hidden
 * @var Closure $texto
 * @var Closure $num
 * @var Closure $duracao
 * @var Closure $dataHora
 * @var Closure $resumo
 */


require __DIR__ . '/treinos/comum.php';
$id = (int)$treino['id'];
$ativo = $treino['status'] === 'em_andamento';
$finalizado = $treino['status'] === 'concluido';
$editavel = $ativo || $finalizado;

// Contadores de progresso da sessão.
$totalExercicios = count($itens);
$totalSeriesConcluidas = 0;

foreach ($series as $seriesExercicio) {
    foreach ($seriesExercicio as $serie) {
        if (!empty($serie['concluida']) && empty($serie['ignorada'])) {
            $totalSeriesConcluidas++;
        }
    }
}

require __DIR__ . '/treinos/resumo_serie.php';
?>

<section class="treino-area treino-sessao" data-sessao="<?= $id ?>">

    <div class="sessao-cabecalho">
        <div>
            <span class="sessao-categoria">ROTINAS E TREINOS / SESSÃO</span>
            <h1><?= $esc($treino['nome'] ?? 'Treino') ?></h1>
        </div>

        <?php if ($ativo): ?>
            <span class="sessao-status">
                <span class="sessao-status-ponto"></span>
                Em andamento
            </span>
        <?php endif ?>
    </div>

    <p class="sessao-data">
        Início: <?= $esc($dataHora($treino['inicio'])) ?>
        <?php if ($treino['fim']): ?>
            · Fim: <?= $esc($dataHora($treino['fim'])) ?>
        <?php endif ?>
    </p>

    <?php if ($ativo): ?>
        <div class="treino-destaque sessao-cronometro">
            <span class="sessao-rotulo">TEMPO TOTAL DE TREINO</span>

            <strong data-inicio="<?= (int)$treino['inicio'] ?>">
                <?= $duracao(time() - (int)$treino['inicio']) ?>
            </strong>

            <span class="sessao-cronometro-legenda">
                Seu tempo também faz parte da sua evolução.
            </span>
        </div>

<div class="sessao-contadores">

    <div class="sessao-contador">
        <div class="sessao-contador-icone" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round"
                 stroke-linejoin="round">
                <path d="m6.5 6.5 11 11"/>
                <path d="m21 21-1-1"/>
                <path d="m3 3 1 1"/>
                <path d="m18 22 4-4"/>
                <path d="m2 6 4-4"/>
                <path d="m3 10 7-7"/>
                <path d="m14 21 7-7"/>
            </svg>
        </div>

        <strong data-total-exercicios>
            <?= $totalExercicios ?>
        </strong>

        <span>Exercícios adicionados</span>
    </div>

    <div class="sessao-contador">
        <div class="sessao-contador-icone" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round"
                 stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <path d="m8 12 3 3 5-6"/>
            </svg>
        </div>

        <strong data-total-series aria-live="polite">
            <?= $totalSeriesConcluidas ?>
        </strong>

        <span>Séries concluídas</span>
    </div>

</div>


<details class="treino-card sessao-descanso" open>

    <summary class="sessao-descanso-cabecalho">
        <span class="sessao-descanso-icone" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round">
                <circle cx="12" cy="13" r="8"/>
                <path d="M12 9v4l3 2M9 2h6M12 2v3"/>
            </svg>
        </span>

        <span class="sessao-descanso-titulo">
            <strong>Descanso entre séries</strong>
            <small>Recupere-se para a próxima série.</small>
        </span>
    </summary>

    <div class="sessao-descanso-relogio"
         data-rest-visual data-state="idle">

        <svg class="sessao-descanso-circulo"
             viewBox="0 0 220 220" aria-hidden="true">

            <circle class="descanso-circulo-fundo"
                    cx="110" cy="110" r="96"/>

            <circle class="descanso-circulo-progresso"
                    cx="110" cy="110" r="96"
                    pathLength="100"
                    transform="rotate(-90 110 110)"
                    data-rest-ring/>
        </svg>

        <div class="sessao-descanso-centro">
            <span>DESCANSO</span>

            <strong data-descanso="<?= (int)$treino['descanso'] ?>">
                00:00
            </strong>

            <span class="sessao-descanso-percentual"
      data-rest-percent>
    0% restante
</span>

<small data-rest-state>Aguardando</small>
        </div>
    </div>

    <form method="post" action="/treinos/salvar" data-rest-form>
        <?php $hidden([
            'treino_id' => $id,
            'acao' => 'descanso'
        ]); ?>

        <p class="sessao-descanso-rotulo">
            SELECIONE O TEMPO DE DESCANSO
        </p>

        <div class="sessao-descanso-tempos">
            <?php foreach ([30, 60, 90, 120, 180] as $tempo): ?>
                <button name="segundos"
                        value="<?= $tempo ?>"
                        data-rest-preset
                        aria-pressed="false">
                    <?= $tempo ?> s
                </button>
            <?php endforeach ?>
        </div>

        <button class="sessao-descanso-encerrar"
                name="segundos" value="0" data-rest-end>
            Encerrar descanso
        </button>
    </form>

    <form method="post" action="/treinos/salvar" data-rest-form>
        <?php $hidden([
            'treino_id' => $id,
            'acao' => 'descanso'
        ]); ?>

        <div class="sessao-descanso-personalizado">
            <?php $num(
                'segundos',
                'Tempo personalizado (s)',
                null,
                1,
                86400
            ); ?>

            <button data-rest-custom>
                Iniciar / reiniciar
            </button>

            <button type="button" data-rest-pause hidden>
                Pausar
            </button>
        </div>
    </form>

    <div class="sessao-descanso-audio">
        <span>Alerta sonoro ao finalizar</span>

        <button type="button" data-rest-sound
                aria-pressed="false" hidden>
            Ativar som
        </button>
    </div>

    <p class="sessao-descanso-mensagem"
       data-rest-status role="status"></p>

</details>

        <p><a class="treino-link" href="/treinos/exercicios?treino=<?= $id ?>">Adicionar exercício</a></p>
    <?php else: ?>
        <p><?= $finalizado ? 'Treino concluído' : 'Treino descartado' ?> · Duração: <?= $duracao($treino['duracao']) ?></p>
    <?php endif ?>
    <?php if ($volume !== null && $volume !== false): ?>
        <p>Volume de trabalho com carga externa: <?= number_format((float)$volume, 2, ',', '.') ?> kg × rep.</p>
    <?php endif ?>

    <?php if ($recordesSessao): ?>
        <details class="treino-card">
            <summary>Recordes na data da sessão (<?= count($recordesSessao) ?>)</summary>
            <ul><?php foreach ($recordesSessao as $r): ?>
                    <li><?= $esc($r['nome']) ?> · <?= $esc($r['valor']) ?> <?= ['carga' => 'kg', 'repeticoes' => 'rep.', 'duracao' => 's', 'distancia' => 'm', 'volume' => 'kg × rep.'][$r['metrica']] ?>
                        <?= $r['anterior'] === null ? ' · primeira marca' : ' · anterior: ' . $esc($r['anterior']) ?></li>
                <?php endforeach ?>
            </ul>
        </details>
    <?php endif ?>

    <?php foreach ($itens as $x): $ids = ['treino_id' => $id, 'item_id' => $x['id']]; ?>
        <article class="treino-card" id="exercicio-<?= (int)$x['id'] ?>">
            <h2><?= $esc($x['nome']) ?><?= $x['grupo'] ? ' · Superset ' . (int)$x['grupo'] : '' ?></h2>
            <?php if ($x['observacao']): ?><p class="treino-nota"><?= $esc($x['observacao']) ?></p><?php endif ?>
            <?php if ($ativo): ?>
                <details>
                    <summary>Ajustar descanso e observações</summary>
                    <form method="post" action="/treinos/salvar">
                        <?php $hidden($ids + ['acao' => 'item_notas']);
                $num('descanso_segundos', 'Descanso (s)', $x['descanso_segundos'], 0, 86400);
                $texto('observacao', 'Observações', $x['observacao']); ?>
                        <button>Salvar exercício</button>
                    </form>
                </details>
                <?php if ($ultimas = ($anterior[$x['exercicio_id']] ?? [])): ?>
                    <details>
                        <summary>Última execução</summary>
                        <ol>
                            <?php foreach ($ultimas as $prev): ?><li><?= $resumo($prev, $x) ?> <?= $esc($prev['lado']) ?></li><?php endforeach ?>
                        </ol>
                        <div class="treino-acoes"><a href="/treinos/estatisticas?exercicio=<?= (int)$x['exercicio_id'] ?>#evolucao">Ver evolução</a><a href="/treinos/historico?exercicio=<?= $esc(rawurlencode($x['nome'])) ?>">Ver sessões anteriores</a></div>
                    </details>
            <?php endif;
            endif ?>

            <?php foreach ($ativo ? [...($series[$x['id']] ?? []), []] : ($series[$x['id']] ?? []) as $s):
                require __DIR__ . '/treinos/serie.php';
            endforeach ?>
        </article>
    <?php endforeach ?>

    <?php if ($editavel): ?>
        <form method="post" action="/treinos/salvar" class="treino-card">
            <?php $hidden(['treino_id' => $id]);
        $texto('observacao', 'Observações do treino', $treino['observacao']); ?>
            <div class="treino-acoes">
                <button name="acao" value="notas">Salvar observações</button>
                <?php if ($ativo): ?>
                    <button name="acao" value="finalizar" data-confirm="Finalizar o treino? Séries pendentes não entram nas estatísticas.">Finalizar treino</button>
                <?php endif ?>
            </div>
        </form>
        <form method="post" action="/treinos/salvar"><?php $hidden(['treino_id' => $id]); ?>
            <button name="acao" value="<?= $ativo ? 'cancelar' : 'excluir' ?>" data-confirm="<?= $ativo ? 'Descartar o treino em andamento?' : 'Excluir este treino do histórico e das estatísticas?' ?>"><?= $ativo ? 'Descartar treino' : 'Excluir do histórico' ?></button>
        </form>
    <?php endif ?>
</section>