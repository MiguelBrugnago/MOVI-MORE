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


$id = (int)$treino['id'];
$ativo = $treino['status'] === 'em_andamento';
$finalizado = $treino['status'] === 'concluido';
$editavel = $ativo || $finalizado;
$navegacaoCompacta = $ativo;
require __DIR__ . '/treinos/comum.php';
require __DIR__ . '/treinos/resumo_serie.php';
$primeiraSerieAberta = false;
$totalSeriesConcluidas = 0;
foreach ($series as $seriesDoExercicio) {
    foreach ($seriesDoExercicio as $serie) {
        if ($serie['concluida'] && !$serie['ignorada']) {
            $totalSeriesConcluidas++;
        }
    }
}
$prazoDescanso = (int) $treino['descanso'];
$restanteDescanso = max(0, $prazoDescanso - time());
$relogioDescanso = sprintf('%02d:%02d', intdiv($restanteDescanso, 60), $restanteDescanso % 60);
?>
<section class="treino-area sessao-treino" data-sessao="<?= $id ?>">
    <h1><?= $esc($treino['nome'] ?? 'Treino') ?></h1>
    <p class="sessao-periodo">Início: <?= $esc($dataHora($treino['inicio'])) ?><?php if ($treino['fim']): ?> · Fim: <?= $esc($dataHora($treino['fim'])) ?><?php endif ?></p>
    <?php if ($ativo): ?>
        <div class="sessao-tempo">
            <div>Tempo total de treino <strong data-inicio="<?= (int)$treino['inicio'] ?>"><?= $duracao(time() - (int)$treino['inicio']) ?></strong></div>
            <a class="treino-link" href="#finalizar-treino">Ir para a finalização</a>
        </div>
    <?php else: ?>
        <p><?= $finalizado ? 'Treino concluído' : 'Treino descartado' ?> · Duração: <?= $duracao($treino['duracao']) ?></p>
    <?php endif ?>
    <dl class="sessao-progresso">
        <div><dt>Exercícios adicionados</dt><dd data-total-exercicios><?= count($itens) ?></dd></div>
        <div><dt>Séries concluídas</dt><dd data-total-series aria-live="polite"><?= $totalSeriesConcluidas ?></dd></div>
    </dl>
    <?php if ($ativo): ?>
        <details class="treino-card sessao-descanso">
            <summary>Descanso entre séries <strong data-rest-summary><?= $relogioDescanso ?></strong></summary>
            <div class="sessao-descanso-conteudo">
                <div class="sessao-descanso-relogio" data-rest-visual data-state="idle">
                    <svg viewBox="0 0 120 120" aria-hidden="true">
                        <circle cx="60" cy="60" r="55"/>
                        <circle cx="60" cy="60" r="55" pathLength="100" transform="rotate(-90 60 60)" data-rest-ring/>
                    </svg>
                    <div class="sessao-descanso-centro">
                        <strong data-descanso="<?= $prazoDescanso ?>"><?= $relogioDescanso ?></strong>
                        <small data-rest-percent hidden></small>
                        <small data-rest-state hidden></small>
                    </div>
                </div>
                <div class="sessao-descanso-controles">
                    <form method="post" action="/treinos/salvar" data-rest-form>
                        <?php $hidden(['treino_id' => $id, 'acao' => 'descanso']); ?>
                        <div class="treino-acoes" role="group" aria-label="Tempos predefinidos">
                            <?php foreach ([30, 60, 90, 120, 180] as $tempo): ?>
                                <button name="segundos" value="<?= $tempo ?>" class="botao-secundario" data-rest-preset aria-pressed="false"><?= $tempo ?> s</button>
                            <?php endforeach ?>
                        </div>
                        <div class="treino-acoes">
                            <button name="segundos" value="0" class="botao-secundario" data-rest-end>Encerrar</button>
                            <button type="button" class="botao-secundario" data-rest-pause hidden>Pausar</button>
                            <button type="button" class="botao-secundario" data-rest-restart hidden>Reiniciar</button>
                            <button type="button" class="botao-secundario" data-rest-sound aria-pressed="false" hidden>Som do descanso</button>
                        </div>
                    </form>
                    <form method="post" action="/treinos/salvar" class="sessao-descanso-personalizado" data-rest-form>
                        <?php $hidden(['treino_id' => $id, 'acao' => 'descanso']); ?>
                        <label>Personalizado (s)
                            <input type="number" name="segundos" inputmode="numeric" min="1" max="86400" required>
                        </label>
                        <button>Iniciar</button>
                    </form>
                </div>
            </div>
        </details>
        <p data-rest-status role="status"></p>
        <?php if (!$itens): ?><p>Adicione o primeiro exercício para registrar suas séries.</p><?php endif ?>
        <p><a class="botao-principal" href="/treinos/exercicios?treino=<?= $id ?>">Adicionar exercício</a></p>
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
            <?php if ($x['descanso_segundos'] !== null): ?><p class="sessao-descanso-exercicio">Descanso entre séries · <?= (int) $x['descanso_segundos'] ?> s</p><?php endif ?>
            <?php if ($x['observacao']): ?><p class="treino-nota"><?= $esc($x['observacao']) ?></p><?php endif ?>
            <?php
            $seriesDoItem = $series[$x['id']] ?? [];
            $proximoNumero = 1 + max([0, ...array_column($seriesDoItem, 'numero')]);
            $anterioresPorNumero = array_column($anterior[$x['exercicio_id']] ?? [], null, 'numero');
            foreach ($ativo ? [...$seriesDoItem, []] : $seriesDoItem as $s):
                $abrirSerie = $ativo && !$primeiraSerieAberta && ($s ? !$s['concluida'] && !$s['ignorada'] : empty($series[$x['id']]));
                $primeiraSerieAberta = $primeiraSerieAberta || $abrirSerie;
                require __DIR__ . '/treinos/serie.php';
            endforeach ?>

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
        </article>
    <?php endforeach ?>

    <?php if ($editavel): ?>
        <form method="post" action="/treinos/salvar" class="treino-card">
            <?php $hidden(['treino_id' => $id]);
        $texto('observacao', 'Observações do treino', $treino['observacao']); ?>
            <div class="treino-acoes">
                <button name="acao" value="notas" class="botao-secundario">Salvar observações</button>
                <?php if ($ativo): ?>
                    <button id="finalizar-treino" name="acao" value="finalizar" class="botao-principal" data-confirm="Finalizar o treino? Séries pendentes não entram nas estatísticas.">Finalizar treino</button>
                <?php endif ?>
            </div>
        </form>
        <form method="post" action="/treinos/salvar"><?php $hidden(['treino_id' => $id]); ?>
            <button name="acao" value="<?= $ativo ? 'cancelar' : 'excluir' ?>" class="botao-perigo" data-confirm="<?= $ativo ? 'Descartar o treino em andamento?' : 'Excluir este treino do histórico e das estatísticas?' ?>"><?= $ativo ? 'Descartar treino' : 'Excluir do histórico' ?></button>
        </form>
    <?php endif ?>
</section>
