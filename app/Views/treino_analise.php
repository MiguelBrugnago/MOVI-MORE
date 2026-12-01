<?php
/**
 * @var array $periodo
 * @var string $metricaSelecionada
 * @var int|null $aluno
 * @var bool $profissional
 * @var int $usuarioId
 * @var array $dados
 * @var array $anterior
 * @var array $opcoes
 * @var array $progressao
 * @var array $recordes
 * @var array $melhores
 * @var bool $maisSeries
 * @var array $series
 * @var int|null $exercicio
 */
use App\Services\AnaliseTreinoService as A;
use App\Services\MapaMuscular;


/** Escapa o valor no momento de inseri-lo em texto ou em um atributo HTML. */
$esc = static fn ($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
/** Apresenta números com uma casa decimal e marca as medições ausentes com um travessão. */
$num = static fn ($v) => $v === null ? '—' : number_format((float)$v, 1, ',', '.');
$rotuloVolume = static fn (array $v) => $v['nome'] . ' · ' . ($v['lado'] === 'nao_informado' ? 'lado não informado' : $v['lado']);
// Quando uma das medições está ausente ou a base percentual é zero, o formatador preserva a informação de indisponibilidade.
/** Formata a diferença absoluta e a variação percentual calculadas pelo serviço, preservando medidas ausentes. */
$delta = static function ($a, $b) use ($num): string {
    $d = A::comparar($a === null ? null : (float)$a, $b === null ? null : (float)$b);
    return $num($d['absoluta']) . ' (' . ($d['percentual'] === null ? '% não aplicável' : $num($d['percentual']) . '%') . ')';
};
/** Renderiza indicadores na unidade informada e usa a maior medição da série como escala. */
$barras = static function (string $titulo, array $linhas, string $unidade) use ($esc, $num): void {
    ?><details class="treino-card"><summary><?= $esc($titulo) ?></summary><?php
    if (!$linhas) {
        echo '<p>Sem registros compatíveis no período.</p>';
    }
    // A maior barra determina a escala. O mínimo de 1 mantém o elemento meter válido quando todos os totais são zero.
    $max = max([1, ...array_values($linhas)]);
    foreach ($linhas as $nome => $valor): ?>
        <div class="analise-barra"><span><?= $esc($nome) ?></span><meter min="0" max="<?= $esc($max) ?>" value="<?= $esc($valor) ?>" aria-label="<?= $esc($nome . ' — ' . $titulo) ?>"></meter><strong><?= $num($valor) ?> <?= $esc($unidade) ?></strong></div>
    <?php endforeach; ?></details><?php
};
// Todos os links carregam a janela e a métrica atuais para que a mudança de seção preserve a comparação.
$base = ['periodo' => $periodo['periodo'], 'de' => $periodo['de'], 'ate' => $periodo['ate'], 'metrica' => $metricaSelecionada];
if ($aluno) {
    $base['aluno'] = $aluno;
}
/** Combina o caminho e os filtros com a janela selecionada e escapa o endereço para o atributo HTML. */
$link = static fn ($caminho, $extra = []) => $esc($caminho . '?' . http_build_query(array_replace($base, $extra)));
$metricas = ['equivalentes' => 'Séries equivalentes estimadas', 'series' => 'Séries registradas na região',
    'diretas' => 'Séries diretas', 'indiretas' => 'Séries indiretas'];
$paginaMapa = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/treinos/mapa-muscular';
$opcoesCor = $paginaMapa
    ? ['equivalentes' => 'Equivalentes', 'series' => 'Registradas', 'diretas' => 'Diretas', 'indiretas' => 'Indiretas']
    : $metricas;
$detalhesMusculo = static function (array $m, array $previo, bool $resumido = false) use ($esc, $num, $delta, $barras, $rotuloVolume): void {
?>
<?php if (!$resumido): ?><p>Grupo: <?= $esc($m['grupo_visual']) ?></p><?php endif ?>
<dl><dt>Séries registradas</dt><dd><?= (int)$m['series'] ?></dd>
<?php if (!$resumido): ?>
<dt>Séries diretas / indiretas</dt><dd><?= (int)$m['diretas'] ?> / <?= (int)$m['indiretas'] ?></dd>
<?php endif ?>
<dt>Séries estabilizadoras</dt><dd><?= (int)$m['estabilizadoras'] ?></dd>
<?php if (!$resumido): ?>
<dt>Séries equivalentes estimadas</dt><dd><?= $num($m['equivalentes']) ?></dd>
<dt>Frequência (dias com estímulo / semana)</dt><dd><?= $num($m['frequencia']) ?></dd><?php endif ?>
<dt>Variação de séries equivalentes</dt><dd><?= $delta($m['equivalentes'], $previo['equivalentes']) ?></dd></dl>
<p>Exercícios realizados: <?= $esc(implode(', ', $m['exercicios']) ?: 'Nenhum no período') ?></p>
<?php if ($m['volumes'] && !$resumido): ?><p>Volume externo atribuído (estimativa)</p>
<ul><?php foreach ($m['volumes'] as $v): ?><li><?= $esc($rotuloVolume($v)) ?> · <?= $num($v['volume']) ?> kg × rep.</li><?php endforeach ?></ul>
<?php endif ?>
<?php $barras('Séries equivalentes por semana', $m['semanas'], 'séries'); ?>
<?php
};
?>
<link rel="stylesheet" href="/assets/css/analise.css">
<script src="/assets/js/analise.js" defer></script>
<section class="treino-area analise<?= $paginaMapa ? ' analise-pagina-mapa' : '' ?>">
<nav class="treino-nav" aria-label="Análises"><a href="<?= $link('/treinos/analise') ?>">Resumo</a><a href="<?= $link('/treinos/mapa-muscular') ?>"<?= $paginaMapa ? ' aria-current="page"' : '' ?>>Mapa muscular</a><a href="<?= $link('/treinos/progressao') ?>#progressao">Progressão</a><a href="<?= $profissional ? '/alunos/visualizar?id=' . (int)$usuarioId : '/rotinas' ?>">Voltar</a></nav>
<h1><?= $paginaMapa ? 'Análise muscular' : 'Análise de treinamento' ?></h1>
<?php if ($profissional): ?><p>Acompanhamento autorizado do aluno #<?= (int)$usuarioId ?> · somente leitura.</p><?php endif ?>
<?php if (!$paginaMapa): ?><p>Estímulo estimado a partir dos seus registros. Não mede hipertrofia, recuperação ou desequilíbrio clínico.</p><?php endif ?>
<form method="get" class="treino-campos<?= $paginaMapa ? ' mapa-filtros' : '' ?>" action="<?= $paginaMapa ? '/treinos/mapa-muscular' : '/treinos/analise' ?>">
<?php if ($aluno): ?><input type="hidden" name="aluno" value="<?= (int)$aluno ?>"><?php endif ?>
<label>Período<select name="periodo"><?php foreach (['7' => 'Últimos 7 dias', '30' => 'Últimos 30 dias', '90' => 'Últimos 90 dias', 'semana' => 'Semana atual', 'personalizado' => 'Personalizado'] as $k => $v): ?><option value="<?= $k ?>" <?= (string)$k === $periodo['periodo'] ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></label>
<label class="mapa-data">De (personalizado)<input type="date" name="de" value="<?= $esc($periodo['de']) ?>"></label>
<label class="mapa-data">Até (personalizado)<input type="date" name="ate" value="<?= $esc($periodo['ate']) ?>"></label>
<label>Coloração<select name="metrica"><?php foreach ($opcoesCor as $k => $v): ?><option value="<?= $k ?>" <?= $metricaSelecionada === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></label>
<?php if ($exercicio): ?><input type="hidden" name="exercicio" value="<?= (int)$exercicio ?>"><?php endif ?>
<button>Aplicar filtros</button></form>
<?php if (!$paginaMapa): ?>
<p><?= $esc($periodo['de']) ?> a <?= $esc($periodo['ate']) ?> · comparação: <?= A::data($periodo['anterior_inicio']) ?> a <?= A::data($periodo['anterior_fim'] - 1) ?> (São Paulo).</p>
<?php if (!$dados['total']['treinos']): ?><article class="treino-card"><h2>Nenhum treino concluído neste período</h2><p>Conclua um treino com séries executadas ou amplie o intervalo para consultar sua evolução.</p></article><?php endif ?>
<div class="analise-resumo">
<?php foreach (['treinos' => 'Treinos concluídos', 'sessoes_semana' => 'Sessões / semana', 'series' => 'Séries de trabalho', 'repeticoes' => 'Repetições registradas', 'minutos' => 'Tempo de sessão (min)', 'frequencia' => 'Dias de treino / semana'] as $k => $v): ?>
<article class="treino-card"><h2><?= $v ?></h2><strong><?= $num($dados['total'][$k]) ?></strong><p>Variação: <?= $delta($dados['total'][$k], $anterior['total'][$k]) ?></p></article>
<?php endforeach ?></div>
<details class="treino-card"><summary>Como os dados são calculados</summary><p>Somente treinos concluídos e séries concluídas, não ignoradas. Aquecimento e preparatórias são excluídos. A média semanal usa dias do intervalo ÷ 7; semanas nas extremidades podem ser parciais. Tempo inclui descansos.</p><p>Fatores heurísticos: primário = 1; secundário = 0,5; estabilizador = 0. Séries equivalentes = séries × fator. Estabilização é contabilizada separadamente. O campo peso_estimado não é interpretado como carga ou fator por não ter semântica documentada. Não há soma automática de músculos pais e filhos.</p><p>Volume externo = carga em kg × repetições; apenas natureza externa e unidade repetições. Carga ausente permanece indisponível. Peso corporal, carga adicional e assistência não entram nesse volume. Valores ficam separados por exercício e lado; não são equivalentes entre máquinas ou técnicas. A atribuição muscular aplica os mesmos fatores, sem conservar o total entre músculos.</p></details>
<?php endif ?>
<section id="mapa"<?= $paginaMapa ? ' aria-label="Mapa muscular"' : ' class="treino-card" aria-labelledby="titulo-mapa"' ?>>
<?php if (!$paginaMapa): ?><h2 id="titulo-mapa">Mapa muscular</h2><?php endif ?>
<?php
$faixas = A::FAIXAS;
$classeCalor = static fn (array $m) => (int)$m['series'] === 0
    ? 'calor-ausente' : 'calor-' . A::nivel((float)$m[$metricaSelecionada]);
$musculosPorCodigo = array_column($dados['musculos'], null, 'codigo');
$musculosInteiros = $coresDoMusculoInteiro = [];
foreach (MapaMuscular::MUSCULOS_INTEIROS as $chave => $codigo) {
    $inteiro = $musculosPorCodigo[$codigo] ?? null;
    if (!$inteiro || !$inteiro['series']) {
        continue;
    }
    $musculosInteiros[$chave] = $inteiro;
    $porcao = $regioesMapa[$chave];
    if (!$porcao['series'] || (!$porcao[$metricaSelecionada] && $inteiro[$metricaSelecionada] > 0)) {
        $coresDoMusculoInteiro[$chave] = $inteiro;
    }
}
$contornos = require __DIR__ . '/treinos/contornos_mapa.php';
$fibras = require __DIR__ . '/treinos/fibras_mapa.php';
?>
<div class="mapa-distribuicao">
<div class="mapa-anatomia">
<div class="mapa-prancha">
<div class="mapa-escala">
    <h3 id="titulo-escala"><?= $esc($metricas[$metricaSelecionada]) ?></h3>
    <ul class="analise-legenda" aria-labelledby="titulo-escala">
        <li><i class="calor-ausente"></i>Sem registros</li>
        <li><i class="calor-0"></i>Zero na métrica</li>
        <?php foreach (['Acima de 0 e abaixo de ' . $faixas[0], $faixas[0] . ' a menos de ' . $faixas[1],
            $faixas[1] . ' a menos de ' . $faixas[2], $faixas[2] . ' ou mais'] as $i => $texto): ?>
        <li><i class="calor-<?= $i + 1 ?>"></i><?= $esc($texto) ?></li>
        <?php endforeach ?>
    </ul>
</div>
<fieldset class="mapa-vistas">
    <legend>Vista do mapa muscular</legend>
    <label><input type="radio" name="mapa-vista" value="frente" checked> Frente</label>
    <label><input type="radio" name="mapa-vista" value="costas"> Costas</label>
</fieldset>
<div class="analise-corpos">
<?php foreach (['frente' => 'Frente', 'costas' => 'Costas'] as $vista => $rotulo): ?>
<figure class="analise-corpo" data-vista="<?= $vista ?>">
<svg viewBox="-320 -12 640 1280" role="group" aria-label="<?= $rotulo ?> — regiões musculares selecionáveis">
<image href="/assets/img/mapa-muscular/<?= $vista ?>.webp" x="-320" y="0" width="640" height="1254" aria-hidden="true"/>
<?php foreach ($contornos as $chave => $regiao):
    if ($regiao['vista'] !== $vista) {
        continue;
    }
    $resumo = $regioesMapa[$chave];
    $referencia = $coresDoMusculoInteiro[$chave] ?? $resumo;
    $rotuloRegiao = $resumo['nome'] . ' · ' . ($referencia['series'] === 0 ? 'Sem registros específicos' : $num($referencia[$metricaSelecionada]) . ' séries');
    if (isset($coresDoMusculoInteiro[$chave])) {
        $rotuloRegiao .= ' no músculo inteiro (' . $referencia['nome'] . ')';
    }
?>
<defs>
    <path id="feixe-<?= $esc($chave) ?>" d="<?= $esc($fibras[$chave]) ?>"/>
    <mask id="limite-<?= $esc($chave) ?>"><use href="#forma-<?= $esc($chave) ?>" fill="white"/></mask>
</defs>
<a href="#regiao-<?= $esc($chave) ?>" aria-label="<?= $esc($rotuloRegiao) ?>" class="regiao <?= $classeCalor($referencia) ?>" data-regiao="<?= $esc($chave) ?>" aria-controls="regiao-<?= $esc($chave) ?>">
<title><?= $esc($rotuloRegiao) ?></title>
<defs><g id="forma-<?= $esc($chave) ?>">
<?php foreach ([1, -1] as $sinal): ?>
<g transform="scale(<?= $sinal ?> 1)">
<?php foreach ($regiao['segmentos'] as $segmento): ?>
<path d="<?= $esc($segmento) ?>"/>
<?php endforeach ?>
</g><?php endforeach ?></g>
<?php if ($chave === 'reto_abdominal'): ?>
<mask id="recorte-reto-abdominal"><use href="#forma-reto_abdominal" fill="white"/></mask>
<?php endif ?></defs>
<use class="cor-regiao" href="#forma-<?= $esc($chave) ?>"/>
<g class="fibras-regiao" mask="url(#limite-<?= $esc($chave) ?>)" aria-hidden="true">
    <use href="#feixe-<?= $esc($chave) ?>"/>
    <use href="#feixe-<?= $esc($chave) ?>" transform="scale(-1 1)"/>
</g>
<?php if ($chave === 'reto_abdominal'): ?><g mask="url(#recorte-reto-abdominal)"><?php endif ?>
<use class="borda-regiao" href="#forma-<?= $esc($chave) ?>" aria-hidden="true"/>
<?php if ($chave === 'reto_abdominal'): ?></g><?php endif ?>
</a>
<?php endforeach ?></svg>
<figcaption><?= $rotulo ?></figcaption>
</figure><?php endforeach ?></div>
</div>
<div id="mapa-status" role="status" class="mapa-status">
    <span data-mapa-instrucao><?= $dados['total']['treinos'] ? 'Selecione uma região para consultar as séries no período.' : 'Nenhum treino concluído neste período.' ?></span>
    <span class="mapa-anuncio" data-mapa-anuncio></span>
</div>
<div class="mapa-painel">
<?php foreach ($regioesMapa as $chave => $resumo):
    $musculos = array_intersect_key($musculosPorCodigo, array_flip(MapaMuscular::REGIOES[$chave][1]));
    $musculoUnico = count($musculos) === 1;
?>
<section id="regiao-<?= $esc($chave) ?>" class="mapa-regiao-detalhe" aria-labelledby="nome-regiao-<?= $esc($chave) ?>">
    <div class="mapa-painel-cabecalho">
        <h3 id="nome-regiao-<?= $esc($chave) ?>"><?= $esc($resumo['nome']) ?></h3>
        <a href="#mapa" data-limpar-selecao>Limpar seleção</a>
    </div>
    <?php if (isset($musculosInteiros[$chave])): $inteiro = $musculosInteiros[$chave]; ?>
    <p><strong><?= $esc($inteiro['nome']) ?> sem porção identificada</strong> · <?= $num($inteiro[$metricaSelecionada]) ?> séries na métrica selecionada.
        <?php if (isset($coresDoMusculoInteiro[$chave])): ?>A cor representa o músculo inteiro.<?php endif ?>
    </p>
    <?php endif ?>
    <?php if (!$musculos): ?>
    <p>O catálogo não distingue esta porção nos registros de treino.</p>
    <?php else: ?>
    <?php if (!$resumo['series']): ?><p>Sem séries registradas nesta região no período.</p><?php endif ?>
    <dl class="mapa-medidas">
        <div><dt>Séries diretas</dt><dd><?= (int)$resumo['diretas'] ?></dd></div>
        <div><dt>Séries indiretas</dt><dd><?= (int)$resumo['indiretas'] ?></dd></div>
        <div><dt>Séries equivalentes</dt><dd><?= $num($resumo['equivalentes']) ?></dd></div>
        <div><dt>Dias com estímulo / semana</dt><dd><?= $num(count($resumo['dias']) * 7 / $periodo['dias']) ?></dd></div>
    </dl>
    <?php if (count($resumo['volumes']) === 1): $volume = reset($resumo['volumes']); ?>
        <p class="mapa-volume">Volume externo atribuído (estimativa) · <?= $esc($rotuloVolume($volume)) ?> · <strong><?= $num($volume['volume']) ?> kg × rep.</strong></p>
    <?php endif ?>
    <details class="mapa-analise-detalhada">
        <summary>Análise detalhada</summary>
        <?php if (count($resumo['volumes']) > 1): ?>
        <p>Volume externo atribuído à região (estimativa)</p>
        <ul><?php foreach ($resumo['volumes'] as $v): ?><li><?= $esc($rotuloVolume($v)) ?> · <?= $num($v['volume']) ?> kg × rep.</li><?php endforeach ?></ul>
        <?php endif ?>
        <?php foreach ($musculos as $m): ?>
        <?php if (!$musculoUnico): ?><details class="mapa-musculo-associado"><summary><?= $esc($m['nome']) ?></summary><?php endif ?>
        <?php $detalhesMusculo($m, $anterior['musculos'][$m['id']], $musculoUnico); ?>
        <?php if (!$musculoUnico): ?></details><?php endif ?>
        <?php endforeach ?>
    </details>
    <?php endif ?>
</section>
<?php endforeach ?>
</div>
</div>
<section class="mapa-grupos" aria-labelledby="titulo-grupos">
    <h2 id="titulo-grupos">Volume por grupo muscular</h2>
    <p>Séries equivalentes no período</p>
    <?php $maxGrupo = $gruposMapa ? max($gruposMapa) : 0; ?>
    <?php if (!$maxGrupo): ?><p>Sem volume no período.</p><?php endif ?>
    <ul>
    <?php foreach ($gruposMapa as $grupo => $valor): ?>
        <li><span><?= $esc($grupo) ?></span>
            <meter min="0" max="<?= $esc($maxGrupo ?: 1) ?>" value="<?= $esc($valor) ?>" aria-hidden="true"></meter>
            <strong><?= $num($valor) ?></strong></li>
    <?php endforeach ?>
    </ul>
</section>
</div>
</section>
<?php if (!$paginaMapa): ?>
<details class="treino-card"><summary>Séries planejadas e realizadas por grupo</summary>
<p>Nas sessões concluídas do período, cada série copiada da rotina conta como planejada. Uma série concluída sem meta copiada conta como extra. Esta comparação inclui aquecimento e preparatórias.</p>
<?php if (!$planejamento): ?><p>Sem séries no período.</p><?php endif; ?>
<?php foreach ($planejamento as $grupo): ?>
    <p><?= $esc($grupo['grupo']) ?> · Planejadas: <?= (int)$grupo['planejadas'] ?> · Realizadas do plano: <?= (int)$grupo['realizadas'] ?> · Extras realizadas: <?= (int)$grupo['extras'] ?></p>
<?php endforeach; ?></details>
<?php $barras('Distribuição de séries por grupo do exercício', $dados['grupos'], 'séries'); ?>
<p>Uma série conta uma vez no grupo cadastrado do exercício. Na análise por músculo ela pode aparecer em várias regiões. Diferenças entre grupos descrevem os registros e não constituem diagnóstico.</p>
<?php $barras('Frequência de treino por semana', array_map(static fn ($s) => $s['treinos'], $dados['semanas']), 'sessões'); ?>
<details class="treino-card"><summary>Volume externo no período e comparação</summary>
<?php if (!$dados['volumes']): ?><p>Sem carga externa e repetições compatíveis.</p><?php endif ?>
<?php foreach ($dados['volumes'] as $key => $v): ?><p><?= $esc($v['nome'] . ' · ' . $v['equipamento'] . ' · ' . $v['lado']) ?>: <strong><?= $num($v['volume']) ?> kg × rep.</strong> · variação <?= $delta($v['volume'], $anterior['volumes'][$key]['volume'] ?? null) ?></p><?php endforeach ?></details>
<details class="treino-card"><summary>Volume semanal por grupo (separado por exercício e lado)</summary>
<?php foreach ($dados['semanas'] as $semana => $s): foreach ($s['grupos'] as $grupo => $volumes): $linhas = [];
    foreach ($volumes as $v) {
        $linhas[$v['nome'] . ' · ' . $v['lado']] = $v['volume'];
    } $barras($semana . ' · ' . $grupo, $linhas, 'kg × rep.'); endforeach; endforeach ?></details>
<article class="treino-card" id="progressao"><h2>Progressão por exercício</h2>
<form method="get" action="/treinos/progressao#progressao" class="treino-campos">
<?php foreach ($base as $k => $v): ?><input type="hidden" name="<?= $esc($k) ?>" value="<?= $esc($v) ?>"><?php endforeach ?>
<label>Exercício realizado<select name="exercicio" required><option value="">Selecione</option><?php foreach ($opcoes as $id => $nome): ?><option value="<?= (int)$id ?>" <?= (int)$id === $exercicio ? 'selected' : '' ?>><?= $esc($nome) ?></option><?php endforeach ?></select></label><button>Consultar progressão</button></form>
<?php if (!$progressao): ?><p>Selecione um exercício com séries de trabalho no período.</p><?php else:
    $cargas = $vs = $prs = [];
    foreach ($progressao as $x) {
        $rotulo = A::data((int)$x['fim']) . ' #' . $x['treino_id'] . ' · ' . $x['lado'];
        if ($x['carga'] !== null) {
            $cargas[$rotulo] = (float)$x['carga'];
        } if ($x['volume'] !== null) {
            $vs[$rotulo] = (float)$x['volume'];
        }
    }
    foreach ($recordes as $x) {
        $prs[A::data((int)$x['fim']) . ' #' . $x['treino_id'] . ' · ' . $x['lado']] = (float)$x['carga'];
    }
    $barras('Progressão da maior carga por sessão', $cargas, 'kg');
    $barras('Volume por sessão', $vs, 'kg × rep.');
    $barras('Evolução dos recordes pessoais de carga', $prs, 'kg'); ?>
<p>Melhor carga no período: <?= $num($cargas ? max($cargas) : null) ?> kg. Recordes comparam cada lado ao histórico anterior completo. Carga adicional é apenas o peso adicionado; assistência não é recorde de carga.</p>
<h3>Melhor carga por número de repetições e lado</h3><div class="analise-tabela"><table><thead><tr><th>Repetições</th><th>Lado</th><th>Carga (kg)</th></tr></thead><tbody><?php foreach ($melhores as $v): ?><tr><td><?= (int)$v['repeticoes'] ?></td><td><?= $esc($v['lado']) ?></td><td><?= $num($v['carga']) ?></td></tr><?php endforeach ?></tbody></table></div>
<h3>Séries de trabalho registradas</h3><?php if ($maisSeries): ?><p>Exibindo as 500 séries mais recentes; reduza o período para consultar as demais. Os gráficos e recordes incluem todo o intervalo.</p><?php endif ?>
<div class="analise-tabela"><table><thead><tr><th>Sessão</th><th>Série</th><th>Carga (kg)</th><th>Contagem / unidade</th><th>Lado</th></tr></thead><tbody>
<?php foreach ($series as $s): ?><tr><td><?= A::data((int)$s['fim']) ?> #<?= (int)$s['treino_id'] ?></td><td><?= (int)$s['numero'] ?></td><td><?= $num($s['peso']) ?> (<?= $esc($s['natureza_carga']) ?>)</td><td><?= $num($s['repeticoes']) ?> <?= $esc($s['unidade_contagem']) ?></td><td><?= $esc($s['lado'] ?? 'não informado') ?></td></tr><?php endforeach ?></tbody></table></div>
<?php endif ?></article>
<?php if ($dados['semRelacao'] || $dados['revisao']): ?><details class="treino-card"><summary>Qualidade dos dados</summary><p>Sem associação muscular: <?= $esc(implode(', ', $dados['semRelacao']) ?: 'nenhum exercício realizado') ?>. Esses exercícios contam nos totais, mas não recebem estímulo muscular inventado.</p><p>Relações com fator legado ou papel a revisar: <?= $esc(implode(', ', $dados['revisao']) ?: 'nenhuma') ?>.</p></details><?php endif ?>
<?php endif ?>
</section>
