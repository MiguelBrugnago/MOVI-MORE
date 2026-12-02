# Banco de dados do MOVI+

Leia os diagramas por módulo. A barra dupla indica exatamente um, o círculo indica participação opcional e o pé de galinha indica muitos. As arestas mostram relações selecionadas para a apresentação. A definição física completa começa na [migration 001](../../database/migrations/001_estrutura_completa.sql) e evolui nos [arquivos seguintes](../../database/migrations).

## Contas, consentimento e propostas

~~~mermaid
erDiagram
    usuario ||--o| profissional : possui
    profissional ||--o{ vinculo_profissional : acompanha
    usuario ||--o{ vinculo_profissional : participa_como_aluno
    vinculo_profissional ||--o{ permissao_acesso : delimita
    vinculo_profissional ||--o{ proposta_rotina : recebe
    rotina ||--o{ proposta_rotina : origina_modelo
    proposta_rotina ||--o{ proposta_exercicio : inclui
~~~

A PK `usuario.id` identifica a conta. O perfil profissional tem PK própria e FK única `profissional.usuario_id`. A tabela associativa `vinculo_profissional` resolve a relação muitos-para-muitos e guarda estado e datas. O par profissional/aluno é único. Cada vínculo admite uma autorização por categoria. Uma proposta aceita pode referenciar a rotina criada para o aluno. A proposta mantém seu conteúdo mesmo se o modelo for editado. [Propostas e restrições](../../database/migrations/018_propostas_rotina.sql)

## Catálogo, planejamento e execução

~~~mermaid
erDiagram
    exercicio ||--o{ exercicio_musculo : trabalha
    musculo ||--o{ exercicio_musculo : participa
    usuario ||--o{ rotina : planeja
    rotina ||--o{ rotina_exercicio : ordena
    exercicio ||--o{ rotina_exercicio : integra
    rotina_exercicio ||--o{ rotina_serie : prescreve
    rotina |o--o{ treino : origina
    usuario ||--o{ treino : executa
    treino ||--o{ treino_exercicio : contem
    exercicio ||--o{ treino_exercicio : identifica
    treino_exercicio ||--o{ serie : registra
~~~

`rotina_exercicio.id` identifica uma ocorrência, cuja ordem é única dentro da rotina. O mesmo exercício pode ocupar outra posição. No treino, as repetições realizadas pertencem à série de um item específico. A FK opcional `treino.rotina_id` admite treino livre. A tabela `exercicio_musculo` descreve o papel do músculo naquela associação.

**Normalização aplicada.** Nome e identidade do músculo ficam no catálogo. As associações guardam referências e os atributos que dependem da relação. Cada série é uma linha, o que permite acrescentar séries sem criar colunas numeradas no exercício. Há duplicação deliberada para registrar o passado: o item executado guarda `nome_snapshot` e a série guarda as metas daquele início em JSON. Assim uma edição do planejamento preserva a interpretação histórica. [Estrutura da execução](../../database/migrations/015_execucao_treinos.sql)

## Avaliações, metas e nutrição

~~~mermaid
erDiagram
    usuario ||--o| perfil : possui
    usuario ||--o{ avaliacao : realiza
    usuario ||--o{ medida : registra
    avaliacao |o--o{ medida : agrupa
    usuario ||--o{ meta : estabelece
~~~

O esquema permite `medida.avaliacao_id` nulo. No CRUD de avaliações, cada medida gravada recebe o ID da avaliação e o da conta. O histórico reúne as duas chaves no JOIN, respeita a unidade cadastrada e usa a data da avaliação para a ordenação. [Histórico e gravação](../../app/Repositories/PerfilFisicoRepository.php) · [Índices de avaliação](../../database/migrations/017_perfil_fisico.sql)

~~~mermaid
erDiagram
    usuario ||--o{ plano_alimentar : organiza
    plano_alimentar ||--o{ refeicao : contem
    refeicao ||--o{ refeicao_alimento : inclui
    alimento ||--o{ refeicao_alimento : compoe
    usuario ||--o{ registro_alimentar : consome
    alimento |o--o{ registro_alimentar : referencia
~~~

A quantidade em gramas pertence à associação entre refeição e alimento. O diário guarda a quantidade consumida e os totais daquela porção. A publicação do plano conserva nome e composição do rótulo em cada item. [Nutrição](../../database/migrations/019_nutricao.sql) · [Composição publicada](../../database/migrations/020_composicao_plano_publicado.sql)

## Do PHP ao SQL

`Database::conectar` cria e reutiliza o PDO configurado para MySQL, UTF-8, exceções e resultados associativos. A preparação nativa separa a estrutura SQL dos valores. Tome o CRUD de avaliações como percurso completo. [Conexão](../../app/Config/Database.php) · [PerfilFisicoRepository](../../app/Repositories/PerfilFisicoRepository.php)

| Operação | Método | Efeito |
|---|---|---|
| Criar | `salvarAvaliacao` com ID nulo | Insere a avaliação e as medidas informadas na mesma transação. |
| Ler | `avaliacao` e `historico` | Filtram pela conta e agrupam medidas por ID da avaliação. |
| Atualizar | `salvarAvaliacao` com ID | Verifica autoria, atualiza o cabeçalho e substitui as medidas dos tipos reconhecidos pelo módulo. Tipos legados desconhecidos são preservados. |
| Excluir | `excluir` | Verifica e bloqueia a avaliação própria, remove as medidas associadas e depois a avaliação. |

**Leitura de duas consultas.** Em `historico`, o LEFT JOIN conserva avaliações sem uma medida correspondente. Em `TreinoRepository::anterior`, a primeira expressão de tabela comum (CTE) encontra a última data finalizada por exercício com série concluída. A segunda resolve empates pela ordem decrescente do ID do treino com `DENSE_RANK`. Todas as séries concluídas do treino escolhido podem assim alimentar a referência anterior. [Consulta de desempenho anterior](../../app/Repositories/TreinoRepository.php)

**Contagem na lista de rotinas.** Em `listarRotinas`, siga uma rotina com dois itens. O primeiro tem duas séries e o segundo ainda está vazio. Os dois `LEFT JOIN` produzem três linhas antes do agrupamento. [Consulta da lista](../../app/Repositories/TreinoRepository.php)

| Item | Série encontrada |
|---|---|
| A | 1 |
| A | 2 |
| B | `NULL` |

`COUNT(DISTINCT item.id)` devolve dois exercícios. `COUNT(serie.id)` conta os dois valores preenchidos. Uma rotina recém-criada também aparece, com zero nas duas contagens. O filtro por dono, modo do editor e estado da rotina é aplicado antes de formar os grupos.

## Integridade, índice e transação

- A FK `serie.treino_exercicio_id` exige um item existente. O índice único `(treino_exercicio_id, numero)` impede duas séries com o mesmo número naquele item. A chave única adicional `(treino_exercicio_id, chave)` protege inclusões com a mesma chave de envio.
- `ix_treino_historico (usuario_id, status, finalizado_em, id)` organiza colunas usadas para filtrar o dono e o estado e percorrer o histórico por data e ID. Um índice tem custo de manutenção em cada escrita.
- Ao iniciar o treino, o serviço bloqueia a linha do usuário com `FOR UPDATE`, verifica a sessão ativa e grava cabeçalho, itens e séries dentro da mesma transação. O commit confirma o conjunto. Uma exceção provoca rollback. O bloqueio resolve a disputa entre operações e a FK garante a existência das referências. [TreinoService](../../app/Services/TreinoService.php) · [TreinoRepository](../../app/Repositories/TreinoRepository.php)

## Como o esquema e o catálogo chegam ao ambiente de teste

O migrador ordena os arquivos SQL e consulta `schema_migracao`, que registra arquivo, assinatura e estado. Isso permite reconhecer versões aplicadas e detectar alterações ou execuções interrompidas. O importador de seeds percorre os arquivos na ordem dos nomes, executa o lote em transação e verifica a existência de exercícios públicos ativos antes do commit. Migrations descrevem a evolução da estrutura e correções versionadas. Seeds fornecem os dados de referência utilizados pela aplicação. [Migrador](../../database/scripts/migrar.php) · [Importador](../../database/scripts/popular_exercicios.php)

Para reproduzir o experimento, use a sequência **isolada de testes** no [README](../../README.md). O Compose de testes mantém o MySQL em memória e o executor de integração exige o banco `movi_treinos_teste`. A importação observada nesta revisão encontrou 623 exercícios públicos ativos.
