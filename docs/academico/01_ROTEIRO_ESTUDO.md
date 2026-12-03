# Roteiro de estudo do MOVI+

Acompanhe uma série de um treino desde o clique até o histórico. Em cada etapa, encontre a instrução no arquivo indicado, preveja o resultado do exemplo e responda à pergunta antes de ler a resposta.

## 1. Do endereço ao método PHP · básico

**Conceito e finalidade.** Uma rota associa um verbo e um caminho à operação que atende a requisição. Isso permite consultar e gravar usando o mesmo endereço com verbos diferentes.

**Onde ler.** Ponto de entrada de [public/index.php](../../public/index.php), após a carga de [routes/web.php](../../routes/web.php).

~~~php
[$classe, $metodo] = $rotas[$metodoHttp][$caminho];
~~~

**Percurso.** 1. O PHP lê o verbo. 2. Extrai apenas o caminho da URI. 3. Localiza o par na tabela, instancia o controller e chama o método. Em `GET /treinos/ver?id=12`, o caminho é `/treinos/ver` e o ID continua disponível para a consulta.

**Pergunta da banca.** O que ocorre se o caminho existir apenas para outro verbo? A combinação consultada fica ausente e o ponto de entrada devolve a página 404.

## 2. Objeto, estado e encapsulamento · básico

**Conceito e finalidade.** Um objeto reúne dados e operações. O encapsulamento concentra as mudanças permitidas no próprio objeto. Veja [Treino::finalizar](../../app/Models/Treino.php).

~~~php
if (!$possuiSerieConcluida) {
    throw new DomainException('Conclua pelo menos uma série para finalizar.', 422);
}
~~~

**Percurso.** 1. O serviço reconstrói o estado da sessão. 2. O modelo verifica a transição e o resultado da consulta às séries. 3. Só então muda seu estado privado. Experimente prever o resultado de finalizar um treino livre recém-aberto.

**Pergunta da banca.** Quem grava o novo estado? O modelo decide se a ação é válida. O serviço chama o repositório, que grava estado e horário no MySQL.

## 3. Seleção de exercícios e agregação · básico a intermediário

**Conceito e finalidade.** Uma agregação reúne entidades que têm existência independente. Uma rotina precisa manter a ordem dos exercícios selecionados. Veja [Rotina::adicionar](../../app/Models/Rotina.php) e [TreinoService::adicionarExercicios](../../app/Services/TreinoService.php).

~~~php
$this->exercicios[] = $exercicio;
~~~

**Percurso.** 1. O serviço procura cada exercício disponível. 2. Cria a referência com ID e nome e chama o método da rotina. 3. Percorre a seleção validada e grava as posições. Se o aluno escolher o mesmo exercício duas vezes, surgem dois itens com o mesmo exercício de catálogo.

**Pergunta da banca.** O que deve desaparecer ao remover uma posição? A ocorrência e seu planejamento. O exercício pode continuar em outras rotinas. Compare com a composição no [guia de POO](02_PROGRAMACAO_ORIENTADA_OBJETOS.md).

## 4. Interface, abstração e polimorfismo · intermediário

**Conceito e finalidade.** Uma interface descreve uma operação comum. Uma classe abstrata reúne o comportamento compartilhado. O polimorfismo permite que a validação use a implementação apropriada ao tipo de medição. Veja [MetricaNumerica::__construct](../../app/Models/Metricas/MetricaNumerica.php) e [SerieExecutada::paraPersistencia](../../app/Models/SerieExecutada.php).

~~~php
$this->valor = $this->converter($valor);
~~~

**Percurso.** 1. A série cria suas métricas, escolhendo a classe inteira ou decimal pela precisão do campo. 2. O construtor herdado valida a entrada e chama a conversão da subclasse. 3. A série lê todas por `valor()`. Uma carga de 12.5 kg admite fração. Uma contagem de 12.5 repetições gera exceção.

**Pergunta da banca.** Onde se observa a escolha da implementação em tempo de execução? Nas chamadas a `formato()` e `converter()` pelo construtor da classe base. O método público `valor()` devolve o resultado já validado.

**Da composição à persistência.** Composição é a relação em que o objeto controla suas partes. Abra `RegistroTreino::execucao` e acompanhe estas duas linhas. [RegistroTreino](../../app/Services/RegistroTreino.php) · [SerieExecutada](../../app/Models/SerieExecutada.php)

~~~php
$serie = new SerieExecutada($post, $registro, $estado);
return $serie->paraPersistencia();
~~~

1. No construtor, acompanhe a entrada `peso = "12.50"` de um exercício que aceita carga. A série cria a métrica decimal e a guarda em sua coleção privada.
2. Volte a `paraPersistencia()`. O método percorre as medições e entrega ao serviço o valor de cada campo. Se a carga estiver em branco, o valor permanece nulo.
3. Por que a rotina e a série tratam suas partes de modos diferentes? A rotina recebe referências a exercícios do catálogo. Cada série cria suas próprias medições a partir daquele registro.

## 5. Relações, PDO e CRUD · intermediário

**Conceito e finalidade.** CRUD compreende criação, leitura, atualização e exclusão. PDO envia instruções e seus parâmetros ao MySQL. Uma chave estrangeira identifica a entidade à qual a linha pertence. Veja [PerfilFisicoRepository::salvarAvaliacao, historico e excluir](../../app/Repositories/PerfilFisicoRepository.php).

~~~php
$sql .= ' AND avaliacao.id = ?';
$parametros[] = $id;
~~~

**Percurso.** 1. A leitura começa filtrada pelo dono. 2. Se houver ID, o método acrescenta o filtro e o valor na mesma ordem. 3. O LEFT JOIN devolve as medidas e o PHP as agrupa por avaliação. Registre peso e cintura na mesma avaliação para observar duas medidas ligadas ao mesmo registro. A altura é cadastrada no perfil físico.

**Pergunta da banca.** Por que filtrar pelo usuário se a avaliação já tem chave primária? A chave distingue registros. O filtro pelo dono restringe quais deles a conta pode consultar.

## 6. Autenticação e proteção de formulários · intermediário

**Conceito e finalidade.** A autenticação identifica a conta. A validação CSRF confere se a operação apresenta o segredo associado à sessão. Veja [AuthController::login](../../app/Controllers/AuthController.php) e [Csrf::validarToken](../../app/Security/Csrf.php).

~~~php
return is_string($tokenSalvo)
    && hash_equals($tokenSalvo, $token);
~~~

**Percurso.** 1. O formulário recebe um token da sessão. 2. O POST o devolve junto dos campos. 3. O controller prossegue após a verificação. No editor de rotinas, enviar um formulário com token ausente produz 403 antes da alteração.

**Pergunta da banca.** Um token válido autoriza a edição da rotina de outra conta? A operação ainda depende da consulta da rotina pelo ID e pelo dono autenticado. Veja o [guia de segurança](05_SEGURANCA_E_VALIDACOES.md).

## 7. Transação, concorrência e exceções · avançado

**Conceito e finalidade.** Uma transação confirma em conjunto as escritas de uma operação. Um bloqueio impede que duas transações façam escolhas concorrentes a partir do mesmo estado. Veja [TreinoService::iniciar](../../app/Services/TreinoService.php) e [TreinoRepository::bloquearUsuario e transacao](../../app/Repositories/TreinoRepository.php).

~~~php
$this->um('SELECT id FROM usuario WHERE id=? FOR UPDATE', [$usuario]);
~~~

**Percurso.** 1. A transação bloqueia a conta. 2. O serviço verifica a rotina e procura um treino ativo. 3. Cria e copia o planejamento, ou retorna o treino encontrado. Se duas abas iniciarem o treino, a segunda pode reutilizar a sessão já criada.

**Pergunta da banca.** O que ocorre se uma série planejada falhar durante a cópia? A exceção volta ao repositório, que executa rollback da transação aberta e propaga a falha. O cabeçalho também faz parte da operação.

## 8. Estado no navegador e salvamento assíncrono · avançado

**Conceito e finalidade.** Uma requisição assíncrona permite continuar na página durante a gravação. O rascunho local protege a edição enquanto a resposta está em trânsito. Veja [ativarFormulariosDeSerie e salvarRascunhoPendente](../../public/assets/js/treinos.js).

~~~js
const valoresEnviados = lerCamposEditaveis();
~~~

**Percurso.** 1. Digitar guarda os campos na aba. 2. Uma série pendente existente em treino ativo agenda o envio após 950 ms sem nova edição. 3. A resposta só limpa o rascunho local se os campos ainda coincidirem com os enviados. Exemplo: editar de 8 para 10 repetições enquanto o primeiro envio está em trânsito.

**Pergunta da banca.** Para que serve a chave da série nova? O servidor reconhece o reenvio da mesma inclusão pelo par item e chave. O intervalo entre teclas resolve outro problema, o excesso de requisições.

## 9. Cálculo e interpretação do mapa · avançado

**Conceito e finalidade.** Agregar significa reunir registros que compartilham uma chave. A participação muscular pondera cada série pelo papel do músculo. Veja [AnaliseTreinoService::atribuirSeries](../../app/Services/AnaliseTreinoService.php) e [MapaMuscular::resumir](../../app/Services/MapaMuscular.php).

~~~php
$musculo['equivalentes'] += $quantidade * $fator;
~~~

**Percurso.** 1. A análise seleciona séries de trabalho. 2. Relaciona o exercício aos músculos do catálogo. 3. Aplica o fator de cada papel. Quatro séries com um músculo secundário somam duas séries equivalentes para ele.

**Pergunta da banca.** É possível somar todas as contribuições musculares para obter o total de séries da sessão? Uma série pode contribuir para vários músculos. O total da sessão é contado sobre as execuções antes dessa distribuição.

## 10. Histórico anterior e empates · avançado

Uma função de janela classifica linhas relacionadas e permite que cada série continue no resultado. O editor usa isso para recuperar as referências do último treino concluído por exercício. Leia `TreinoRepository::anterior`, em especial a seleção feita em `candidatos`. [Consulta do histórico anterior](../../app/Repositories/TreinoRepository.php)

~~~sql
DENSE_RANK() OVER (PARTITION BY item.exercicio_id ORDER BY treino.id DESC) AS pos
~~~

1. A primeira consulta dá a última data e hora elegível por exercício. Considere dois treinos do aluno com o mesmo exercício, ambos encerrados às 18h do mesmo dia.
2. Suponha que o treino 40 tenha uma série concluída e o treino 41 tenha duas. Naquele horário, a ordenação decrescente põe as duas linhas do treino 41 na posição 1.
3. O filtro `pos = 1` conserva ambas. O PHP agrupa as linhas por exercício para o editor poder mostrar a referência de cada número de série.

**Pergunta da banca.** O que se perderia com um único `LIMIT 1` no resultado? O banco devolveria uma linha para toda a consulta. O editor precisa recuperar várias séries e pode mostrar exercícios vindos de treinos anteriores diferentes.

Para ensaiar, siga os [fluxos HTTP](03_ARQUITETURA_E_FLUXOS.md), desenhe o [modelo de dados](04_BANCO_DE_DADOS.md) e explique as [regras de cada módulo](06_FUNCIONALIDADES_E_REGRAS.md). Termine com as [perguntas da banca](07_PERGUNTAS_DA_BANCA.md) e o [roteiro de apresentação](08_ROTEIRO_SEMINARIO.md).
