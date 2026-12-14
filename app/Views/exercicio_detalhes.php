
<?php

$escapar = static fn (mixed $valor): string =>
    htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$camposOpcionais = [
    'nome_ingles' => 'Nome em inglês',
    'tipo' => 'Tipo',
    'categoria' => 'Categoria',
    'dificuldade' => 'Dificuldade',
];

?>

<section class="exercicio-detalhes detalhes-moderno"
         aria-labelledby="titulo-exercicio">

    <a class="detalhe-voltar" href="/exercicios">
        ← Voltar à biblioteca
    </a>

    <header class="detalhe-cabecalho">
        <div>
            <span class="detalhe-grupo">
                <?= $escapar($exercicio['grupo']) ?>
            </span>

            <h1 id="titulo-exercicio">
                <?= $escapar($exercicio['nome']) ?>
            </h1>

            <?php if (!empty($exercicio['nome_ingles'])): ?>
                <p class="detalhe-subtitulo">
                    <?= $escapar($exercicio['nome_ingles']) ?>
                </p>
            <?php endif; ?>
        </div>

        <form method="post" action="/exercicios/favorito"
              class="detalhe-favorito">

            <input type="hidden" name="csrf_token"
                   value="<?= $escapar(App\Security\Csrf::gerarToken()) ?>">

            <input type="hidden" name="id"
                   value="<?= (int) $exercicio['id'] ?>">

            <button type="submit"
                    name="favorito"
                    value="<?= $favorito ? '0' : '1' ?>"
                    class="<?= $favorito ? 'favorito-ativo' : '' ?>"
                    aria-pressed="<?= $favorito ? 'true' : 'false' ?>">

                <?= $favorito ? '♥ Favoritado' : '♡ Favoritar' ?>

            </button>
        </form>
    </header>

    <div class="detalhe-grid">

        <section class="detalhe-painel">

            <?php $temMidia = false; ?>

            <?php foreach ($midias as $midia): ?>

                <?php
                $enderecoMidia = $midia['localizacao'];

                if (!preg_match('~^(?:https://[^/]|/(?!/))[^\x00-\x20\\\\]*$~D', $enderecoMidia)) {
                    continue;
                }

                $temMidia = true;
                ?>

                <img class="exercicio-midia detalhe-midia"
                     src="<?= $escapar($enderecoMidia) ?>"
                     alt="<?= $escapar($midia['descricao_acessivel']) ?>"
                     loading="lazy"
                     decoding="async">

            <?php endforeach; ?>

            <?php if (!$temMidia): ?>
                <div class="detalhe-sem-midia">

                    <svg viewBox="0 0 24 24"
                         width="64" height="64"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.5"
                         stroke-linecap="round"
                         aria-hidden="true">

                        <path d="M2 10v4 M6 6v12 M6 12h12 M18 6v12 M22 10v4"/>

                    </svg>

                    <span>Demonstração indisponível</span>
                    <small>Este exercício ainda não possui mídia.</small>

                </div>
            <?php endif; ?>

            <?php if (!empty($exercicio['descricao'])
                && trim($exercicio['descricao']) !== trim($exercicio['instrucoes'] ?? '')): ?>

                <h2>Sobre o exercício</h2>
                <p><?= $escapar($exercicio['descricao']) ?></p>

            <?php endif; ?>

            <?php if (!empty($exercicio['instrucoes'])): ?>

                <h2>Como executar</h2>
                <p><?= $escapar($exercicio['instrucoes']) ?></p>

            <?php endif; ?>

        </section>

        <section class="detalhe-painel">

            <h2>Informações do exercício</h2>

            <dl class="detalhe-ficha">

                <dt>Grupo principal</dt>
                <dd><?= $escapar($exercicio['grupo']) ?></dd>

                <dt>Equipamento</dt>
                <dd><?= $escapar($exercicio['equipamento']) ?></dd>

                <?php if ($acessorios): ?>
                    <dt>Equipamentos adicionais</dt>
                    <dd>
                        <?php foreach ($acessorios as $acessorio): ?>
                            <div>
                                <?= $escapar($acessorio['nome']) ?>
                                <?= $escapar($acessorio['observacao']) ?>
                            </div>
                        <?php endforeach; ?>
                    </dd>
                <?php endif; ?>

                <dt>Ambientes</dt>
                <dd><?= $escapar(implode(', ', $ambientes) ?: 'Não informado') ?></dd>

                <dt>Modalidade</dt>
                <dd><?= $escapar($exercicio['modalidade']) ?></dd>

                <?php foreach ($camposOpcionais as $campo => $rotulo): ?>

                    <?php if (!empty($exercicio[$campo])): ?>
                        <dt><?= $escapar($rotulo) ?></dt>
                        <dd><?= $escapar($exercicio[$campo]) ?></dd>
                    <?php endif; ?>

                <?php endforeach; ?>

                <dt>Execução unilateral</dt>
                <dd><?= $exercicio['unilateral'] ? 'Sim' : 'Não' ?></dd>

                <dt>Registro</dt>
                <dd><?= $escapar($exercicio['registro']) ?></dd>

            </dl>

        </section>

        <section class="detalhe-painel">

            <h2>Músculos trabalhados</h2>

            <ul class="detalhe-musculos">

                <?php foreach ($musculos as $musculo): ?>

                    <li class="<?= $musculo['papel'] === 'primario' ? 'musculo-primario' : '' ?>">

                        <small><?= $escapar($musculo['papel']) ?></small>

                        <strong>
                            <?= $escapar($musculo['nome']) ?>
                        </strong>

                    </li>

                <?php endforeach; ?>

            </ul>

        </section>

        <section class="detalhe-painel">

            <h2>Adicionar à rotina</h2>

            <?php if ($rotinas): ?>

                <p>Selecione uma rotina para adicionar este exercício.</p>

                <form method="post" action="/rotinas/adicionar">

                    <input type="hidden" name="csrf_token"
                           value="<?= $escapar(App\Security\Csrf::gerarToken()) ?>">

                    <input type="hidden" name="exercicio_id"
                           value="<?= (int) $exercicio['id'] ?>">

                    <label>
                        Minha rotina

                        <select name="rotina_id" required>

                            <?php foreach ($rotinas as $rotina): ?>

                                <option value="<?= (int) $rotina['id'] ?>">
                                    <?= $escapar($rotina['nome']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </label>

                    <button type="submit">
                        + Adicionar exercício
                    </button>

                </form>

            <?php else: ?>

                <p>Crie uma rotina para selecionar este exercício.</p>

            <?php endif; ?>

            <a href="/rotinas">Minhas rotinas →</a>

        </section>

        <?php if ($exercicio['criterio_carga'] || $exercicio['criterio_repeticoes']): ?>

            <section class="detalhe-painel detalhe-orientacoes">

                <h2>Orientações de registro</h2>

                <?php if ($exercicio['criterio_carga']): ?>
                    <p><?= $escapar($exercicio['criterio_carga']) ?></p>
                <?php endif; ?>

                <?php if ($exercicio['criterio_repeticoes']): ?>
                    <p><?= $escapar($exercicio['criterio_repeticoes']) ?></p>
                <?php endif; ?>

            </section>

        <?php endif; ?>

    </div>

</section>
