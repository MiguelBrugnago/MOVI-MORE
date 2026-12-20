# MOVI+

<p align="center">
  <img src="assets/movi-plus-banner-original.png" alt="Banner do MOVI+" width="100%">
</p>

O MOVI+ é uma plataforma acadêmica para praticantes e profissionais de uma academia comunitária. Reúne planejamento e registro de treinos, acompanhamento da evolução e propostas de treino entre alunos e profissionais vinculados.

**Ciência da Computação · UNOESC · Prática IV · 2026**

## Apresentação acadêmica

Material utilizado na apresentação final do projeto MOVI+,
desenvolvido para a disciplina de Prática IV do curso de
Ciência da Computação da UNOESC Videira.

[📄 Visualizar apresentação final (PDF)](docs/academico/09_APRESENTACAO_FINAL.pdf)

## Funcionalidades

- Catálogo de exercícios com busca, favoritos e cadastro de exercícios próprios.
- Rotinas, treinos livres, registro de séries e descanso, histórico e progressão.
- Mapa muscular interativo e gráfico por grupo, calculados a partir das séries de trabalho concluídas.
- Propostas de treino e acompanhamento profissional com permissões por categoria de dados.
- Avaliações físicas, diário alimentar, planos de refeições, metas e conquistas.

## Instalação

Use Docker com Compose v2. Na pasta do projeto, copie [.env.example](.env.example) para `.env` com `Copy-Item .env.example .env` no PowerShell ou `cp .env.example .env` no Bash. Defina senhas locais distintas para a aplicação e para a administração do MySQL.

```sh
docker compose up -d --wait db
docker compose run --build --rm --no-deps app composer install --optimize-autoloader --no-interaction
docker compose run --rm --no-deps app php database/scripts/migrar.php
docker compose run --rm --no-deps app php database/scripts/popular_exercicios.php
docker compose up -d --wait app
```

Abra [MOVI+ em localhost:8080](http://localhost:8080) e crie uma conta. Para pausar a aplicação e preservar os dados locais, use `docker compose stop`.

## Arquitetura

PHP 8.3 orientado a objetos, Apache, Composer, MySQL 8.4 com PDO, HTML, CSS e JavaScript. Os controllers recebem as requisições, os services aplicam as regras de negócio, os models representam o domínio e os repositories acessam o banco. [Entrada HTTP](public/index.php) · [Rotas](routes/web.php) · [Migrations](database/migrations/)

O mapa tem 33 regiões bilaterais sobre ilustrações próprias do MOVI+. O JS Rich Body Highlighter orientou a sobreposição de cores e o Anatomical Muscle Map serviu de referência anatômica. [Associações musculares](app/Services/MapaMuscular.php) · [Contornos SVG](app/Views/treinos/contornos_mapa.php)

## Testes

Com a aplicação instalada, use `docker compose exec -T app php tests/executar.php` para rodar as suítes unitárias. Para executar também os testes de integração e HTTP, use o [Compose de testes](tests/compose.yml), que prepara um MySQL isolado em memória.

```sh
docker compose -p movi-testes -f tests/compose.yml up -d --build --wait
docker compose -p movi-testes -f tests/compose.yml exec -T app php database/scripts/migrar.php
docker compose -p movi-testes -f tests/compose.yml exec -T app php database/scripts/popular_exercicios.php
docker compose -p movi-testes -f tests/compose.yml exec -T app php tests/executar.php --integracao
docker compose -p movi-testes -f tests/compose.yml down
```

Na validação local, as 20 migrations foram aplicadas, o catálogo foi populado com 623 exercícios ativos e as 12 suítes passaram.

## Manutenção

Para diagnosticar falhas de inicialização, use `docker compose ps` e `docker compose logs --tail=100 app db`. Antes de atualizar um banco existente, faça backup e confira o histórico em `schema_migracao`. Mantenha o arquivo `.env`, os backups e os dados pessoais fora do repositório. [Migrador](database/scripts/migrar.php) · [Validação do catálogo](database/scripts/validar_catalogo.sql)

## Equipe

- Eduardo Blank
- Bernardo D. Schmietke
- Miguel H. H. Brugnago

[Planejamento no Notion](https://app.notion.com/p/MOVI-ACADEMIA-COMUNITARIA-3e9a22d7a49f80b39f34ed7cefacf41a?source=copy_link)

