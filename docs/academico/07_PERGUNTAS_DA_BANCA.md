# Perguntas para a banca

## Básicas

**1. Qual é a diferença entre rotina e treino?** A rotina guarda um plano ordenado. Ao começar um treino a partir dela, o serviço copia o planejamento para a sessão, que passa a ter estado e séries próprias. Mostre o método que faz a cópia. [TreinoService::copiarRotinaParaTreino](../../app/Services/TreinoService.php)

**2. Como o PHP sabe o que executar ao abrir uma página?** O ponto de entrada extrai o caminho da URI e consulta uma tabela por verbo e caminho. Para `GET /treinos/ver`, encontra `RotinaController::treino`. O ID vem na query string. [Entrada](../../public/index.php) · [Rotas](../../routes/web.php)

**3. Onde existe encapsulamento além de atributos privados?** O treino controla a conclusão a partir do estado e da presença de uma série concluída. O chamador recebe uma operação de domínio que protege essa condição. [Treino::finalizar](../../app/Models/Treino.php)

**4. Como uma porção de alimento vira calorias e macros?** O modelo multiplica cada valor do rótulo pelos gramas consumidos, divide por 100, arredonda a duas casas e confere o intervalo. O repositório guarda os totais do consumo. [Alimento](../../app/Models/Alimento.php) · [Gravação do diário](../../app/Repositories/NutricaoRepository.php)

## Intermediárias

**5. Como distinguir associação, agregação e composição usando o editor?** O serviço conhece o repositório, a rotina reúne referências independentes do catálogo e a série cria e guarda suas próprias medições. Use o ciclo de vida e a responsabilidade de criação para justificar cada relação. [Diagramas de classes](02_PROGRAMACAO_ORIENTADA_OBJETOS.md)

**6. Onde as subclasses realmente mudam a execução?** A classe abstrata chama o formato e a conversão da classe concreta. Uma carga decimal e uma contagem inteira passam pelo mesmo fluxo de limites, com formatos e tipos resultantes diferentes. A série lê ambas pela assinatura do contrato. [Classe base](../../app/Models/Metricas/MetricaNumerica.php) · [Série](../../app/Models/SerieExecutada.php)

**7. Como demonstrar as quatro operações do CRUD?** Cadastre uma avaliação, consulte seu histórico, altere uma medida e exclua a avaliação. A mesma verificação de autoria protege atualização e exclusão. O histórico combina avaliação e medidas. [PerfilFisicoRepository](../../app/Repositories/PerfilFisicoRepository.php)

**8. Por que os placeholders de PDO convivem com verificações de propriedade?** Os parâmetros mantêm os dados separados do SQL. Filtrar pelo dono e pelos IDs dos pais resolve quem pode acessar cada linha. Um inteiro válido ainda pode identificar a rotina de outra conta. [TreinoRepository::rotina e item](../../app/Repositories/TreinoRepository.php)

**9. O que acontece se o vínculo profissional for renovado?** A leitura exige concessão válida para o período do vínculo atual, categoria permitida e ausência de revogação. O filtro também confere o estado das contas. [VinculoProfissionalRepository::autorizado](../../app/Repositories/VinculoProfissionalRepository.php)

**10. Como se calcula a progressão de nível?** A tela multiplica por dez o número de sessões elegíveis e calcula `1 + intdiv($xpTotal, 100)`. Dez sessões elegíveis geram nível 2. Uma sessão com várias séries continua valendo dez pontos. [Contagem](../../app/Repositories/ProgressoRepository.php) · [Fórmula](../../app/Views/metas.php)

**Exercício de leitura de SQL.** Uma rotina tem dois itens. O primeiro possui três séries e o segundo ainda está vazio. Quantos exercícios e séries o aluno verá? Dois exercícios e três séries. O agrupamento conta cada ID de item distinto e somente IDs de série preenchidos. Mostre onde o segundo item permanece no resultado. [TreinoRepository::listarRotinas](../../app/Repositories/TreinoRepository.php)

## Avançadas

**11. Que problema o bloqueio da conta resolve antes de procurar o treino ativo?** Sem serializar essa decisão, duas requisições poderiam consultar o mesmo estado inicial. A transação bloqueia a conta, verifica a sessão e cria o treino apenas quando necessário. [TreinoService::iniciar](../../app/Services/TreinoService.php)

**12. Como tratar dois envios da mesma série e uma edição feita durante o envio?** A inclusão usa uma chave por item e um índice único. No navegador, o rascunho pendente compara os campos atuais aos valores enviados antes de apagar a cópia local. Se a série já mudou de estado no banco, o serviço pode recusar o rascunho atrasado. [Cliente](../../public/assets/js/treinos.js) · [Serviço](../../app/Services/TreinoService.php) · [Índice](../../database/migrations/015_execucao_treinos.sql)

**13. Por que o cronômetro calcula a diferença entre instantes?** A frequência dos callbacks pode diminuir quando a aba está em segundo plano. Recalcular o restante a partir do prazo devolvido pelo banco evita acumular o atraso de cada atualização. A exibição ainda depende do relógio do navegador. [Cálculo do prazo](../../app/Repositories/TreinoRepository.php) · [Atualização da tela](../../public/assets/js/treinos.js)

**14. Como o banco escolhe todas as séries do último treino anterior quando dois treinos terminam no mesmo instante?** A consulta encontra a data máxima elegível por exercício, ordena os candidatos empatados pelo ID do treino e seleciona a primeira posição de `DENSE_RANK`. Séries do mesmo treino recebem a mesma posição. [TreinoRepository::anterior](../../app/Repositories/TreinoRepository.php)

**15. Por que quatro séries podem aparecer como duas equivalentes para um músculo?** Um papel secundário recebe fator 0,5. O cálculo aplica esse peso à quantidade. O mapa regional usa o maior fator do exercício por região para evitar contar a mesma região várias vezes por suas porções. [Análise](../../app/Services/AnaliseTreinoService.php) · [MapaMuscular](../../app/Services/MapaMuscular.php)

**16. Como sustentar que o trabalho preservou o comportamento?** Compare os contratos das rotas, os arquivos alterados e as execuções das mesmas suítes antes e depois. Por exemplo, uma resposta 422 para treino vazio testa uma regra de domínio, enquanto o teste de rollback consulta se as escritas parciais foram desfeitas. A cobertura de HTTP e MySQL tem escopo diferente de uma inspeção visual no navegador. [Executor](../../tests/executar.php) · [Integração de POO](../../tests/poo_integracao.php) · [HTTP de treinos](../../tests/treinos_http.php)
