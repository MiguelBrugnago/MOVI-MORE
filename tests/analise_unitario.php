<?php
// Usa períodos e séries conhecidos para conferir fatores musculares, frequência, percentuais e ausência de dados comparáveis.

declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
use App\Services\AnaliseTreinoService as A;
use App\Services\MapaMuscular;

/**
 * Interrompe a suíte ao encontrar uma condição falsa, identificando o cenário que falhou.
 *
 * @param bool $ok Resultado da afirmação testada.
 * @param string $nome Nome do cenário no relatório.
 * @throws RuntimeException Se a expectativa da suíte não for atendida.
 */
function conferirAnalise(bool $ok, string $nome): void
{
    if (!$ok) {
        throw new RuntimeException($nome);
    }
}
$hoje = new DateTimeImmutable('2026-11-18', new DateTimeZone('America/Sao_Paulo'));
foreach (['7' => 7, '30' => 30, '90' => 90, 'semana' => 3] as $p => $dias) {
    conferirAnalise(A::periodo(['periodo' => (string)$p], $hoje)['dias'] === $dias, 'Duração de período');
}
$p = A::periodo(['periodo' => 'personalizado', 'de' => '2026-11-01', 'ate' => '2026-11-18'], $hoje);
conferirAnalise($p['dias'] === 18 && A::data($p['anterior_fim'] - 1) === '31/10/2026', 'Comparação contígua');
foreach ([['periodo' => []], ['periodo' => 'personalizado', 'de' => '2026-02-30', 'ate' => '2026-03-02'], ['periodo' => 'personalizado', 'de' => '2026-11-19', 'ate' => '2026-11-19'], ['periodo' => 'personalizado', 'de' => [], 'ate' => '2026-11-18'], ['periodo' => 'personalizado', 'de' => '2024-01-01', 'ate' => '2026-11-18'], ['periodo' => 'personalizado', 'de' => '2026-11-18', 'ate' => '2026-11-01']] as $f) {
    try {
        A::periodo($f, $hoje);
        throw new RuntimeException('Filtro inválido aceito');
    } catch (InvalidArgumentException) {
    }
}
conferirAnalise(A::comparar(10, 0) === ['absoluta' => 10.0, 'percentual' => null], 'Divisão por zero');
conferirAnalise(A::comparar(null, 2)['absoluta'] === null && A::comparar(15, 10)['percentual'] === 50.0, 'Ausência e porcentagem');
foreach ([0 => 0, 1 => 1, 5 => 2, 10 => 3, 20 => 4] as $v => $nivel) {
    conferirAnalise(A::nivel($v) === $nivel, 'Limite de cor');
}
foreach ([4.5, 9.5, 19.5] as $i => $v) {
    conferirAnalise(A::nivel($v) === $i + 1, 'Valor fracionário abaixo do corte');
}
conferirAnalise(A::nivel(3, [2, 4, 6]) === 2, 'Faixas configuráveis');
$catalogo = [];
foreach ([1 => 'peitoral_maior', 2 => 'triceps_braquial', 3 => 'reto_abdominal', 4 => 'soleo'] as $id => $codigo) {
    $catalogo[] = ['id' => $id, 'codigo' => $codigo, 'svg_id' => '', 'nome' => $codigo, 'grupo' => ''];
}
$relacoes = [];
foreach ([1 => 'primario', 2 => 'secundario', 3 => 'estabilizador'] as $id => $papel) {
    $relacoes[] = ['exercicio_id' => 1, 'musculo_id' => $id, 'papel' => $papel, 'peso_estimado' => null];
}
$s = [['id' => 1, 'fim' => $p['inicio'], 'duracao' => 120]];
$x = ['treino_id' => 1, 'fim' => $p['inicio'], 'exercicio_id' => 1, 'nome' => 'Supino', 'grupo' => 'Peito', 'lado' => 'conjunto', 'equipamento' => 'Barra', 'series' => 3, 'repeticoes' => 30, 'volume' => 600, 'carga' => 20];
$v = A::calcular($catalogo, $relacoes, $s, [$x], 7);
conferirAnalise($v['total']['series'] === 3 && $v['musculos'][1]['diretas'] === 3 && $v['musculos'][2]['indiretas'] === 3, 'Multiarticular não duplica totais');
conferirAnalise($v['musculos'][2]['equivalentes'] === 1.5 && $v['musculos'][3]['equivalentes'] === 0.0, 'Ponderação');
conferirAnalise($v['musculos'][2]['volumes']['1:conjunto']['volume'] === 300.0, 'Volume atribuído');
conferirAnalise($v['musculos'][4]['series'] === 0 && $v['musculos'][1]['frequencia'] === 1, 'Músculo vazio e frequência');
$x['exercicio_id'] = 2;
$repetido = A::calcular($catalogo, $relacoes, $s, [$x, $x], 7);
conferirAnalise($repetido['volumes']['2:conjunto']['series'] === 6, 'Soma as séries de todos os registros com volume');
$x['volume'] = null;
$x['repeticoes'] = null;
$v = A::calcular($catalogo, $relacoes, $s, [$x], 7);
conferirAnalise(count($v['semRelacao']) === 1 && !$v['volumes'] && $v['total']['repeticoes'] === null, 'Ausência não vira zero');
$v = A::calcular($catalogo, [], [], [], 7);
conferirAnalise($v['total']['treinos'] === 0 && count($v['musculos']) === 4, 'Estado vazio');
$catalogoMapa = [
    ['id' => 1, 'codigo' => 'gastrocnemio'],
    ['id' => 2, 'codigo' => 'soleo'],
    ['id' => 3, 'codigo' => 'deltoide'],
    ['id' => 4, 'codigo' => 'trapezio'],
    ['id' => 5, 'codigo' => 'gluteo_maximo'],
];
$relacoesMapa = [];
foreach ([1 => 'secundario', 2 => 'primario', 3 => 'primario', 4 => 'primario', 5 => 'estabilizador'] as $id => $papel) {
    $relacoesMapa[] = ['exercicio_id' => 1, 'musculo_id' => $id, 'papel' => $papel];
}
$relacoesMapa[] = ['exercicio_id' => 2, 'musculo_id' => 2, 'papel' => 'secundario'];
$execucoes = [array_replace($x, ['exercicio_id' => 1, 'series' => 3, 'volume' => 60]),
    array_replace($x, ['exercicio_id' => 2, 'series' => 2])];
$mapa = MapaMuscular::resumir($catalogoMapa, $relacoesMapa, $execucoes);
$grupos = MapaMuscular::equivalentesPorGrupo($catalogoMapa, $relacoesMapa, $execucoes);
conferirAnalise($mapa['soleo']['diretas'] === 3 && $mapa['soleo']['indiretas'] === 2
    && $mapa['soleo']['equivalentes'] === 4.0 && $mapa['gastrocnemio']['equivalentes'] === 1.5,
    'Sóleo e gastrocnêmio têm métricas próprias');
conferirAnalise($grupos['Panturrilhas'] === 4.0 && $grupos['Ombros'] === 3.0 && $grupos['Trapézio'] === 3.0,
    'Resumo pelo maior fator, com registros genéricos incluídos apenas no grupo');
conferirAnalise(count($mapa['soleo']['dias']) === 1 && $mapa['gastrocnemio']['volumes']['1:conjunto']['volume'] === 30.0,
    'Frequência por data e volume regional ponderado por exercício e lado');
conferirAnalise($mapa === MapaMuscular::resumir($catalogoMapa, array_reverse($relacoesMapa), $execucoes), 'Ordem das relações');
conferirAnalise($mapa['gluteo_maximo']['series'] === 3 && $mapa['gluteo_maximo']['equivalentes'] === 0.0, 'Estabilizador registrado');
foreach (['deltoide_anterior', 'deltoide_lateral', 'deltoide_posterior', 'trapezio_superior', 'trapezio_medio', 'trapezio_inferior'] as $porcao) {
    conferirAnalise($mapa[$porcao]['series'] === 0, 'Relação genérica não altera as séries de ' . $porcao);
}
$vazio = MapaMuscular::resumir($catalogoMapa, $relacoesMapa, []);
$contornos = require dirname(__DIR__) . '/app/Views/treinos/contornos_mapa.php';
conferirAnalise(array_keys($contornos) === array_keys($vazio) && array_sum(array_column($vazio, 'series')) === 0,
    'Mapa vazio com geometria para cada região');
foreach (MapaMuscular::REGIOES as $regiao => [$nome, $codigos]) {
    conferirAnalise(!empty($contornos[$regiao]['segmentos']) && in_array($contornos[$regiao]['vista'], ['frente', 'costas'], true),
        'Contorno de ' . $nome);
    conferirAnalise($codigos || isset(MapaMuscular::MUSCULOS_INTEIROS[$regiao]), 'Associação de ' . $nome);
    foreach ($codigos as $codigo) {
        $resultado = MapaMuscular::resumir([['id' => 1, 'codigo' => $codigo]], [$relacoesMapa[0]], $execucoes);
        conferirAnalise($resultado[$regiao]['indiretas'] === 3 && array_sum(array_column($resultado, 'series')) === 3, $codigo);
    }
}
$catalogo = [];
foreach (['peitoral_maior', 'peitoral_menor', 'reto_abdominal', 'obliquo_externo', 'obliquo_interno'] as $id => $codigo) {
    $catalogo[] = ['id' => $id, 'codigo' => $codigo];
}
$relacoes = [];
foreach (['primario', 'secundario', 'primario', 'secundario', 'secundario'] as $id => $papel) {
    $relacoes[] = ['exercicio_id' => 1, 'musculo_id' => $id, 'papel' => $papel];
}
$quatroSeries = [array_replace($execucoes[0], ['series' => 4])];
$mapa = MapaMuscular::resumir($catalogo, $relacoes, $quatroSeries);
$grupos = MapaMuscular::equivalentesPorGrupo($catalogo, $relacoes, $quatroSeries);
conferirAnalise($grupos['Peitoral'] === 4.0 && $mapa['peitoral_clavicular']['series'] === 0
    && $mapa['peitoral_esternocostal']['series'] === 0, 'Peitoral sem porção identificada só entra no grupo');
conferirAnalise($grupos['Abdômen'] === 4.0 && $mapa['reto_abdominal']['diretas'] === 4
    && $mapa['obliquos']['indiretas'] === 4 && $mapa['obliquos']['equivalentes'] === 2.0,
    'Reto abdominal e oblíquos independentes, sem duplicação por contorno ou por músculo associado');
echo "OK: períodos, cálculo muscular, cores, nulos, comparação e agrupamento regional.\n";
