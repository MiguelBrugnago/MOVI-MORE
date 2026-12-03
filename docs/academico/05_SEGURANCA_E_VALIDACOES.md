# Segurança e validações

Use o salvamento de uma série para distinguir três perguntas. Quem enviou o pedido? Essa conta pode alterar esse treino? A série é válida nesse estado e nessa modalidade?

## Identidade e sessão

- **Cadastro.** O controller confere token, tipos, confirmação de senha, formato de e-mail e limites de tamanho. A senha passa por `password_hash(..., PASSWORD_DEFAULT)` antes da inserção em `senha_hash`. A restrição de e-mail único trata também cadastros simultâneos. [AuthController::cadastrar](../../app/Controllers/AuthController.php) · [UsuarioRepository::cadastrar](../../app/Repositories/UsuarioRepository.php)
- **Login.** A busca usa o e-mail normalizado. O controller exige conta ativa e usa `password_verify`. O limitador consulta falhas recentes para e-mail/IP e para IP na janela de 900 segundos, com limites de 5 e 30, respectivamente. Ao atingir o limite, o controller devolve 429. [AuthController::login](../../app/Controllers/AuthController.php) · [LoginLimiter::bloqueado](../../app/Security/LoginLimiter.php)
- **Sessão.** O login regenera o identificador. O cookie `MOVISESSID` usa HttpOnly, SameSite=Lax, caminho raiz e Secure quando o servidor identifica HTTPS. O PHP usa cookies e modo estrito. A verificação encerra a sessão após 1.800 segundos de inatividade. `Auth::usuario` também relê a conta para detectar desativação. O logout destrói os dados e expira o cookie. [Session](../../app/Security/Session.php) · [Auth](../../app/Security/Auth.php) · [LogoutController](../../app/Controllers/LogoutController.php)

## Da entrada à saída

| Mecanismo | Onde conferir | Exemplo do fluxo |
|---|---|---|
| CSRF | [Csrf::gerarToken e validarToken](../../app/Security/Csrf.php) | A sessão guarda 32 bytes aleatórios em hexadecimal. O token volta em campo oculto. A comparação usa `hash_equals`. No editor, falha gera 403 antes da operação. |
| Consultas parametrizadas | [Database::conectar](../../app/Config/Database.php) e [TreinoRepository::consultar](../../app/Repositories/TreinoRepository.php) | A conexão usa preparo nativo. ID, texto e valores de filtros são parâmetros. Identificadores SQL interpolados precisam de tratamento próprio: o repositório valida seus nomes e restringe combinações nas operações de ordenação. |
| Saída HTML | [Auxiliares das views](../../app/Views/treinos/campos.php) e [cartão de série](../../app/Views/treinos/serie.php) | O auxiliar de escape usa `htmlspecialchars` com aspas e UTF-8 ao renderizar texto e atributos. O cartão que volta ao navegador em JSON é produzido por essa mesma view. A serialização JSON, sozinha, não fornece escape para HTML. |
| Validação de domínio | [RegistroTreino::metas](../../app/Services/RegistroTreino.php) e [SerieExecutada](../../app/Models/SerieExecutada.php) | A modalidade define campos permitidos. Repetições mínimas acima das máximas geram erro. Ao concluir uma série, as métricas habilitadas são exigidas, com exceção da carga. |
| Tratamento de erros | [RotinaController::post e erro](../../app/Controllers/RotinaController.php) | Entrada inválida recebe 422. A exceção de domínio traz o status, como 404 ou 409. Uma exceção PDO gera log e mensagem genérica com 503 neste fluxo. |

**SQL injection e XSS ocorrem em etapas distintas.** Ao salvar o perfil, `salvarPerfil` percorre uma lista de colunas definida no repositório. O nome de cada coluna compõe a instrução SQL e o conteúdo correspondente segue como parâmetro de PDO. Ao exibir o nome de uma rotina, a proteção relevante passa a ser o escape na saída HTML. A suíte HTTP confere a resposta renderizada. [Gravação do perfil](../../app/Repositories/PerfilFisicoRepository.php) · [Auxiliar de escape](../../app/Views/treinos/campos.php) · [Teste HTTP](../../tests/treinos_http.php)

## Propriedade e acesso profissional

A rotina e o treino são buscados com **ID do registro e ID da conta autenticada**. Depois, a busca do item usa seu ID e o ID do pai. Na edição de série, a consulta ainda exige a série dentro do item. Assim o escopo atravessa todas as relações da escrita. [TreinoService::sessao e salvarSerie](../../app/Services/TreinoService.php) · [TreinoRepository::treino, item e serieDoItem](../../app/Repositories/TreinoRepository.php)

Para uma leitura profissional, a consulta `autorizado` exige perfil profissional ativo, duas contas ativas, vínculo ativo, categoria concedida e ausência de revogação. A data da concessão deve alcançar o início do vínculo atual. Renovar um vínculo exige consentimento aplicável ao novo período. `permitir` aceita as categorias físico, saúde, treinos e nutrição e bloqueia o vínculo do aluno ao alterá-las. Os fluxos que chamam `registrarLeitura` deixam registro do leitor, do aluno e do recurso consultado. [Vínculos e auditoria](../../app/Repositories/VinculoProfissionalRepository.php) · [Leitura do aluno](../../app/Controllers/AlunoController.php)

Por exemplo, ao revogar a categoria de treinos, `permitir` grava zero em `permitido`, limpa `concedido_em` e preenche `revogado_em` com o horário do banco. No próximo pedido do mapa daquele aluno, `AnaliseTreinoController::index` consulta a categoria e devolve 403. O vínculo pode continuar ativo para as demais categorias concedidas. [Gravação e consulta da permissão](../../app/Repositories/VinculoProfissionalRepository.php) · [Controller da análise](../../app/Controllers/AnaliseTreinoController.php)

Enviar um modelo ao aluno exige vínculo ativo. Consultar o histórico dele requer a permissão correspondente. No aceite, o serviço também verifica destinatário, estado da proposta e disponibilidade do catálogo antes de criar a rotina. [PropostaService](../../app/Services/PropostaService.php)

## Concorrência e reenvio

1. Duas abas podem pedir um início ao mesmo tempo. O bloqueio da conta precede a consulta do treino ativo. A segunda transação pode devolver o ID criado pela primeira.
2. Alterações de séries bloqueiam o treino do dono. Um rascunho atrasado encontra a série já concluída ou ignorada e recebe 409. Se uma alteração deixaria um treino concluído sem nenhuma série concluída, a exceção reverte a escrita.
3. Uma nova série recebe chave de 32 caracteres hexadecimais. A consulta pelo par item/chave reconhece o reenvio e o índice único reforça o controle na persistência. Só uma nova conclusão em treino ativo com descanso configurado inicia o prazo automático. [Serviço](../../app/Services/TreinoService.php) · [Índice único](../../database/migrations/015_execucao_treinos.sql)

**Como sustentar a explicação.** Abra os cenários de [HTTP de treinos](../../tests/treinos_http.php), [HTTP de perfil](../../tests/perfil_http.php) e [integração de POO](../../tests/poo_integracao.php). Identifique pré-condição, resposta ou exceção esperada e o estado que o teste consulta depois. Essas verificações exercitam os fluxos descritos e têm o alcance dos casos implementados.
