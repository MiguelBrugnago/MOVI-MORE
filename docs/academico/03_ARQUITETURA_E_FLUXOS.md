# Arquitetura e fluxos de requisição

O ponto de entrada público carrega o autoload do Composer. O mapeamento PSR-4 associa o prefixo `App\` ao diretório `app/`. A aplicação usa PHP para rotear, renderizar HTML e servir respostas JSON aos formulários que atualizam parte da página. [Entrada](../../public/index.php) · [Autoload](../../composer.json) · [Tabela de rotas](../../routes/web.php)

| Peça | Responsabilidade que se pode observar |
|---|---|
| Roteador | `public/index.php` separa caminho e query string e resolve o par verbo/caminho. |
| Controller | `RotinaController::post` exige sessão e CSRF, executa a operação e traduz o resultado para HTTP. |
| Service | `TreinoService::iniciar` coordena proprietário, rotina, treino ativo, cópia e transação. |
| Model | `Treino::finalizar` decide a transição. `SerieExecutada` valida os valores da série. |
| Repository | `TreinoRepository::series` consulta as linhas por PDO e as agrupa pelo item de origem. |
| View | `app/Views/treinos/serie.php` usa os dados preparados para renderizar um cartão. O mesmo template atende a página e a atualização parcial. |

As camadas variam com a operação. O cadastro chama diretamente o repositório de usuários. Um treino envolve várias escritas dependentes e passa pelo serviço.

~~~mermaid
sequenceDiagram
    actor Aluno
    participant Entrada as index.php
    participant C as RotinaController
    participant S as TreinoService
    participant R as TreinoRepository
    participant BD as MySQL
    Aluno->>Entrada: POST /treinos/serie
    Entrada->>C: serie()
    C->>C: identificar usuario e conferir CSRF
    C->>S: sessao com acao serie
    S->>R: abrir transacao e buscar treino do dono
    R->>BD: SELECT com FOR UPDATE
    S->>S: validar estado e campos da serie
    S->>R: salvar serie e eventual descanso
    R->>BD: confirmar transacao
    C->>R: reler treino para a resposta JSON
    C-->>Aluno: prazo e cartoes, conforme o modo
~~~

## Cadastro e login

1. `GET /cadastro` abre a tela. `POST /cadastro` chama `AuthController::cadastrar`, que verifica CSRF, nome, e-mail, senha e confirmação. O e-mail é normalizado.
2. O controller verifica se a conta existe e calcula o hash. `UsuarioRepository::cadastrar` insere o registro. A resposta de sucesso usa HTTP 201 e a view de confirmação.
3. `POST /login` valida o formulário, verifica as tentativas recentes e consulta a conta por e-mail. O controller exige conta ativa e confere o hash.
4. No sucesso, o controller registra o sucesso no limitador, regenera a sessão, guarda o ID e os horários e devolve 303 para `/painel`. Pedidos seguintes recuperam a identidade pela sessão. [Controller de autenticação](../../app/Controllers/AuthController.php) · [Usuários](../../app/Repositories/UsuarioRepository.php)

## Criar e preencher uma rotina

1. Em `GET /rotinas`, a tela permite criar uma rotina própria. `POST /rotinas` fixa a ação `criar`, chama `salvar` e entra em `TreinoService::rotina`.
2. O serviço compõe o dono a partir da sessão e valida o cabeçalho. O repositório insere a rotina em transação. O ID permite reabrir seu editor.
3. Na edição de uma rotina pessoal, o seletor de exercícios envia `POST /rotinas/salvar` com `acao=adicionar`. A rota alternativa `POST /rotinas/adicionar` fixa essa mesma ação. O serviço localiza e bloqueia a rotina do dono, verifica o modo de edição e se ela está ativa. `adicionarExercicios` valida o lote e grava as posições.
4. No editor, a ação `serie_adicionar` localiza o item da rotina. `RegistroTreino::metas` filtra campos pela modalidade e a série planejada recebe o próximo número. [Controller](../../app/Controllers/RotinaController.php) · [Serviço](../../app/Services/TreinoService.php) · [Validação](../../app/Services/RegistroTreino.php)

Ao duplicar uma série planejada em `POST /rotinas/salvar`, o serviço bloqueia a rotina do dono, procura o item dentro dela e entrega a operação a `editarSeriePlanejada`. A busca da série exige o ID do item. A cópia conserva as metas, recebe novo ID e ocupa a próxima posição desse item. Ao voltar à lista, `RotinaController::index` pede ao repositório as quantidades de exercícios e séries para a view. [Edição](../../app/Services/TreinoService.php) · [Listagem](../../app/Repositories/TreinoRepository.php)

## Iniciar o treino e registrar uma série

1. `POST /treinos/iniciar` bloqueia a conta dentro da transação. Após validar a rotina, o serviço reaproveita o treino em andamento, se houver. Ao iniciar pela rotina, copia itens, nome e metas. O treino livre também pode começar sem planejamento.
2. `GET /treinos/ver?id=…` carrega o treino próprio, seus itens e séries. Ao salvar, `POST /treinos/serie` chega ao método `serie`, que fixa a ação antes de chamar `sessao`.
3. O serviço bloqueia o treino, consulta `Treino::autorizar` e verifica se o item pertence à sessão. `RegistroTreino::execucao` cria o objeto de domínio. Para uma edição, a consulta exige série e item. Para uma inclusão, a chave do formulário identifica um possível reenvio.
4. O rascunho exige série pendente existente e treino ativo. Uma nova conclusão pode iniciar o descanso configurado no item. O serviço devolve a duração que acabou de iniciar.
5. O formulário convencional segue o redirecionamento 303. Quando o navegador solicita JSON, `enviarRespostaJson` relê o prazo do dono. Um envio explícito de série pode receber o cartão salvo e um novo formulário. O rascunho recebe confirmação sem substituir o cartão em edição. [Serviço de treino](../../app/Services/TreinoService.php) · [Controller de rotina](../../app/Controllers/RotinaController.php) · [Cliente JavaScript](../../public/assets/js/treinos.js)

## Finalizar e consultar o histórico

O formulário de finalização envia `POST /treinos/salvar` com `acao=finalizar`. A rota alternativa `POST /treinos/finalizar` fixa essa mesma ação. Ambas passam pelas verificações de sessão, token e propriedade. O serviço consulta `possuiSerieConcluida`. Um treino ativo sem série concluída recebe 422. Na conclusão válida, `finalizarTreino` grava o horário do banco, a observação e limpa o descanso. Uma segunda finalização encontra a transição já aplicada. O treino concluído passa a atender ao filtro da consulta de histórico. [Modelo](../../app/Models/Treino.php) · [Persistência e histórico](../../app/Repositories/TreinoRepository.php)

**Percurso de erro para ensaiar.** Tente finalizar um treino vazio. Observe a mensagem, retorne ao treino e conclua uma série. Essa sequência permite explicar a diferença entre o modelo lançar uma exceção, a transação reverter e o controller atribuir um status HTTP.
