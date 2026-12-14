<?php

/** @var array{q: string, grupo: string, equipamento: string, modalidade: string, ambiente: string, favoritos: string, ordem: string, pagina: int} $filtros */
/** @var array<string, list<array{id: int|string, nome: string}>> $opcoes */
/** @var array{total: int, pagina: int, paginas: int, itens: list<array<string, mixed>>} $resultado */

$escapar = static fn (mixed $valor): string => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$filtrosDeSelecao = [
    'grupo' => 'Grupo muscular',
    'equipamento' => 'Equipamento',
    'modalidade' => 'Modalidade',
    'ambiente' => 'Ambiente',
];
$opcoesAtivas = array_filter(array_intersect_key($filtros, $filtrosDeSelecao)) || $filtros['favoritos'] === '1' || $filtros['ordem'] === 'za';
?>

<section class="biblioteca-exercicios" aria-labelledby="titulo-biblioteca-exercicios">
    
<?php
$urlFiltro = static function (array $alteracoes) use ($filtros): string {
    return '/exercicios?' . http_build_query(
        array_merge($filtros, $alteracoes, ['pagina' => 1])
    );
};
?>

<header class="biblioteca-topo">
    <span class="biblioteca-identidade">MOVI+ / EXERCÍCIOS</span>

    <h1 id="titulo-biblioteca-exercicios">
        Biblioteca de exercícios
    </h1>

    <p>Encontre os movimentos ideais para seu treino.</p>
</header>

<form method="get" class="filtros biblioteca-busca">

    <div class="biblioteca-barra-pesquisa">

        <label class="biblioteca-input-busca">

            <svg viewBox="0 0 24 24" width="22" height="22"
                 fill="none" stroke="currentColor"
                 stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/>
                <path d="m16 16 5 5"/>
            </svg>

            <input type="search"
                   name="q"
                   aria-label="Buscar exercício por nome"
                   maxlength="150"
                   value="<?= $escapar($filtros['q']) ?>"
                   placeholder="Buscar por nome...">

        </label>

        <button type="submit">Buscar</button>

    </div>

    <details class="catalogo-filtros biblioteca-filtros-avancados"
             <?= $opcoesAtivas ? 'open' : '' ?>>

        <summary>Filtros avançados e ordenação</summary>

        <div class="treino-campos">

            <?php foreach ($filtrosDeSelecao as $campoFiltro => $rotuloFiltro): ?>

                <label>
                    <?= $escapar($rotuloFiltro) ?>

                    <select name="<?= $escapar($campoFiltro) ?>">

                        <option value="">Todos</option>

                        <?php foreach ($opcoes[$campoFiltro] as $opcaoFiltro): ?>

                            <option
                                value="<?= $escapar($opcaoFiltro['id']) ?>"
                                <?= (string) $opcaoFiltro['id'] === $filtros[$campoFiltro] ? 'selected' : '' ?>>

                                <?= $escapar($opcaoFiltro['nome']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>
                </label>

            <?php endforeach; ?>

            <label>
                Ordenar

                <select name="ordem">
                    <option value="az">Nome A–Z</option>
                    <option value="za"
                        <?= $filtros['ordem'] === 'za' ? 'selected' : '' ?>>
                        Nome Z–A
                    </option>
                </select>
            </label>

            <label class="biblioteca-filtro-favoritos">

                <input type="checkbox"
                       name="favoritos"
                       value="1"
                       <?= $filtros['favoritos'] === '1' ? 'checked' : '' ?>>

                Somente favoritos

            </label>

        </div>

        <button type="submit">Aplicar filtros</button>

    </details>

    <?php if ($opcoesAtivas || $filtros['q'] !== ''): ?>
        <a class="biblioteca-limpar" href="/exercicios">
            Limpar todos os filtros
        </a>
    <?php endif; ?>

</form>

<section class="biblioteca-filtros-rapidos">

    <div class="biblioteca-categorias-topo">

        <h2>Grupos musculares</h2>

        <a class="biblioteca-chip <?= $filtros['favoritos'] === '1' ? 'chip-ativo' : '' ?>"
           href="<?= $escapar($urlFiltro([
               'favoritos' => $filtros['favoritos'] === '1' ? '' : '1'
           ])) ?>">

            <?= $filtros['favoritos'] === '1' ? '♥' : '♡' ?>
            Favoritos

        </a>

    </div>

    <nav class="biblioteca-categorias"
         aria-label="Filtrar por grupo muscular">

        <a class="biblioteca-chip <?= $filtros['grupo'] === '' ? 'chip-ativo' : '' ?>"
           href="<?= $escapar($urlFiltro(['grupo' => ''])) ?>"
           <?= $filtros['grupo'] === '' ? 'aria-current="true"' : '' ?>>

            Todos

        </a>

        <?php foreach ($opcoes['grupo'] as $grupo): ?>

            <?php $ativo = (string) $grupo['id'] === $filtros['grupo']; ?>

            <a class="biblioteca-chip <?= $ativo ? 'chip-ativo' : '' ?>"
               href="<?= $escapar($urlFiltro(['grupo' => $grupo['id']])) ?>"
               <?= $ativo ? 'aria-current="true"' : '' ?>>

                <?= $escapar($grupo['nome']) ?>

            </a>

        <?php endforeach; ?>

    </nav>

</section>

<div class="biblioteca-resultados">

    <span>
        <strong><?= (int) $resultado['total'] ?></strong>

        <?= $resultado['total'] === 1
            ? 'exercício encontrado'
            : 'exercícios encontrados' ?>
    </span>

    <?php if ($resultado['total']): ?>

        <span>
            Página <?= (int) $resultado['pagina'] ?>
            de <?= (int) $resultado['paginas'] ?>
        </span>

    <?php endif; ?>

</div>



<div class="biblioteca-visualizacao"
     role="group"
     aria-label="Modo de visualização"
     hidden>

    <button type="button"
            data-visualizacao="grade"
            aria-pressed="true"
            class="visualizacao-ativa">

        <svg viewBox="0 0 24 24" width="20" height="20"
             fill="none" stroke="currentColor"
             stroke-width="2" aria-hidden="true">
            <rect x="3" y="3" width="7" height="7" rx="1"/>
            <rect x="14" y="3" width="7" height="7" rx="1"/>
            <rect x="3" y="14" width="7" height="7" rx="1"/>
            <rect x="14" y="14" width="7" height="7" rx="1"/>
        </svg>

        Grade
    </button>

    <button type="button"
            data-visualizacao="lista"
            aria-pressed="false">

        <svg viewBox="0 0 24 24" width="20" height="20"
             fill="none" stroke="currentColor"
             stroke-width="2" aria-hidden="true">
            <path d="M4 6h16 M4 12h16 M4 18h16"/>
        </svg>

        Lista
    </button>

</div>

    
<div class="catalogo catalogo-moderno">
    <?php foreach ($resultado['itens'] as $exercicio): ?>
        <article class="exercicio-card">

            <div class="exercicio-card-imagem">
                <svg viewBox="0 0 24 24" width="48" height="48"
                     fill="none" stroke="currentColor"
                     stroke-width="1.5" stroke-linecap="round"
                     aria-hidden="true">
                    <path d="M2 10v4 M6 6v12 M6 12h12 M18 6v12 M22 10v4"/>
                </svg>
            </div>

            <div class="exercicio-card-conteudo">

                
<div class="exercicio-card-topo">

    <span class="exercicio-card-grupo">
        <?= $escapar($exercicio['grupo']) ?>
    </span>

    <?php $favoritado = (bool) $exercicio['favorito']; ?>

    <form method="post"
          action="/exercicios/favorito"
          class="exercicio-favorito-form">

        <input type="hidden" name="csrf_token"
               value="<?= $escapar(App\Security\Csrf::gerarToken()) ?>">

        <input type="hidden" name="id"
               value="<?= (int) $exercicio['id'] ?>">

        <input type="hidden" name="origem"
               value="biblioteca">

        <?php foreach ($filtros as $campo => $valor): ?>
            <input type="hidden"
                   name="<?= $escapar($campo) ?>"
                   value="<?= $escapar($valor) ?>">
        <?php endforeach; ?>

        <button type="submit"
                name="favorito"
                value="<?= $favoritado ? '0' : '1' ?>"
                class="exercicio-favorito-btn <?= $favoritado ? 'favorito-ativo' : '' ?>"
                aria-pressed="<?= $favoritado ? 'true' : 'false' ?>"
                aria-label="Favorito: <?= $escapar($exercicio['nome']) ?>"
                title="<?= $favoritado ? 'Remover dos favoritos' : 'Adicionar aos favoritos' ?>">

            <svg viewBox="0 0 24 24"
                 width="22" height="22"
                 fill="<?= $favoritado ? 'currentColor' : 'none' ?>"
                 stroke="currentColor"
                 stroke-width="1.8"
                 aria-hidden="true">

                <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>

            </svg>

        </button>

    </form>

</div>


                <h2><?= $escapar($exercicio['nome']) ?></h2>

                <p><?= $escapar($exercicio['equipamento']) ?></p>

                <p><?= $escapar($exercicio['registro']) ?></p>

                <span class="exercicio-card-modalidade">
                    <?= $escapar($exercicio['modalidade']) ?>
                </span>

                <a class="exercicio-card-botao"
                   href="/exercicios/ver?id=<?= (int) $exercicio['id'] ?>">
                    Ver exercício →
                </a>

            </div>

        </article>
    <?php endforeach; ?>
</div>


    <?php if (!$resultado['total']): ?>
        <p><?= $opcoesAtivas || $filtros['q'] !== '' ? 'Nenhum exercício corresponde à busca. Tente outro nome ou ajuste os filtros.' : 'Nenhum exercício disponível na biblioteca.' ?></p>
    <?php endif; ?>

    <?php if ($resultado['paginas'] > 1): ?>
        <nav aria-label="Paginação" class="paginacao">
            <?php for (
                $numeroPagina = max(1, $resultado['pagina'] - 2);
                $numeroPagina <= min($resultado['paginas'], $resultado['pagina'] + 2);
                $numeroPagina++
            ): ?>
                <a
                    <?= $numeroPagina === $resultado['pagina'] ? 'aria-current="page"' : '' ?>
                    href="?<?= $escapar(http_build_query(array_merge($filtros, ['pagina' => $numeroPagina]))) ?>"
                ><?= $numeroPagina ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif ?>
</section>

<!-- Conectando o JS da biblioteca de exercícios -->
<script src="/assets/js/biblioteca.js" defer></script>