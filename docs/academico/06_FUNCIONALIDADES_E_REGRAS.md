# Funcionalidades e regras de negócio

## Rotinas, biblioteca e treinos

O aluno monta uma sequência de ocorrências de exercícios. Pode repetir o mesmo exercício em posições diferentes, planejar séries, mover itens e arquivar a rotina. Uma rotina arquivada exige restauração para edição. A rotina pessoal usa exercícios públicos ativos e os privados disponíveis ao dono. No modelo profissional, a seleção restringe o catálogo aos públicos ativos. [Rotina](../../app/Models/Rotina.php) · [TreinoService::rotina](../../app/Services/TreinoService.php)

Ao abrir um treino pela rotina, a sessão copia as metas, a ordem dos itens e o nome do exercício. Alterar a rotina depois afeta o planejamento futuro. O usuário pode iniciar um treino livre, acrescentar exercícios e registrar séries pendentes, concluídas ou ignoradas. A modalidade determina quais valores podem ser preenchidos. O treino exige ao menos uma série concluída para finalizar. Uma edição posterior deve conservar pelo menos uma. [Cópia, gravação e finalização](../../app/Services/TreinoService.php) · [Treino::autorizar](../../app/Models/Treino.php)

No editor, duplicar uma série planejada conserva seu tipo e suas metas. A cópia ganha um novo número ao fim do item. Ao substituir o exercício daquele item, a carga alvo é limpa e as metas incompatíveis com a nova modalidade também são apagadas. Selecionar novamente o mesmo exercício conserva o planejamento. Ao converter uma rotina pessoal em modelo profissional, a presença de um exercício privado ou inativo interrompe a cópia inteira. [TreinoService::editarSeriePlanejada, itemRotina e duplicarRotina](../../app/Services/TreinoService.php)

## Cronômetro e rascunhos

| Ação | Efeito observável e fonte do estado |
|---|---|
| Iniciar o descanso | O MySQL calcula `descanso_ate` a partir do horário do banco. O navegador recebe o prazo e calcula a diferença em segundos. |
| Deixar a aba em segundo plano | O relógio recalcula pelo prazo absoluto ao voltar. O intervalo de atualização de 500 ms serve para redesenhar. |
| Pausar e retomar | A pausa envia zero para limpar o prazo remoto e conserva o restante na página. Retomar envia esse restante e recebe um novo prazo. |
| Concluir uma série | Uma nova conclusão pode iniciar o descanso do item. Reeditar uma série já concluída preserva o prazo em curso. |
| Editar um rascunho | Os valores ficam em `sessionStorage` por treino, item e série. O envio automático atende a séries pendentes já existentes em treino ativo. Uma série nova aguarda envio explícito. |

A aba também guarda a duração visual associada ao prazo para recompor o anel de progresso. A resposta assíncrona distingue falha de gravação, possível expiração da sessão e sucesso. Uma edição feita durante o envio conserva os novos valores na aba. [Relógios e formulários](../../public/assets/js/treinos.js) · [TreinoRepository::descanso](../../app/Repositories/TreinoRepository.php)

## Mapa e análise muscular

- A análise considera sessões concluídas e séries de trabalho concluídas e não ignoradas. Aquecimento e preparatórias ficam fora desse cálculo. Cada série vale 1 para o músculo primário, 0,5 para o secundário e 0 em séries equivalentes para o estabilizador. A participação estabilizadora também tem contagem própria.
- Para uma região com várias porções envolvidas pelo mesmo exercício, prevalece o maior fator uma vez por região. Quatro séries com participação primária e secundária em duas porções da mesma região resultam em quatro equivalentes regionais.
- O volume externo em kg × repetições exige carga externa informada e unidade de contagem compatível. As somas conservam exercício e lado. A métrica escolhida determina a cor. A view distingue ausência de séries de um resultado igual a zero e aplica os cortes 5, 10 e 20 aos níveis de calor.
- Os contornos e as fibras vêm das views do mapa. O JavaScript reúne os elementos que controlam o mesmo detalhe por `aria-controls`, permitindo destacar e selecionar conjuntamente as partes bilaterais. [Cálculo](../../app/Services/AnaliseTreinoService.php) · [Regiões](../../app/Services/MapaMuscular.php) · [View do mapa](../../app/Views/treino_analise.php) · [Seleção](../../public/assets/js/analise.js)

## Nutrição

O diário calcula os nutrientes da porção com base no rótulo por 100 g, arredonda e guarda o resultado com o nome do alimento. A chave por usuário e envio impede que repetir a mesma inclusão duplique o consumo. O planejamento associa alimentos e gramas a refeições. Ao publicar, o repositório copia a composição disponível para os itens publicados. O aluno pode registrar preferências e restrições e controlar o acesso profissional à categoria de nutrição. [Alimento::totaisDaPorcao](../../app/Models/Alimento.php) · [NutricaoRepository](../../app/Repositories/NutricaoRepository.php)

## Perfil e avaliações físicas

Cada avaliação tem data, observação e ao menos uma medida válida. O servidor verifica os limites e as unidades por tipo. O histórico mostra o que foi informado. Quando há peso e percentual de gordura, calcula massa gorda e massa magra. Com 80 kg e 20%, os resultados são 16 e 64 kg. A edição pessoal exige avaliação do próprio usuário com autoria profissional nula. [Validação e composição](../../app/Services/PerfilFisicoService.php) · [Persistência e autoria](../../app/Repositories/PerfilFisicoRepository.php)

## Gamificação e metas

Cada treino concluído com horário final e ao menos uma série concluída e não ignorada conta uma vez. A tela deriva 10 XP por sessão, um nível a cada 100 XP e conquistas em 1, 5 e 20 sessões. Com dez sessões elegíveis, mostra 100 XP e nível 2. Uma meta de sessões considera o intervalo em dias civis de São Paulo. Metas de peso consultam a medida em kg mais recente dentro do período. [Contagem de sessões e metas](../../app/Repositories/ProgressoRepository.php) · [XP, nível e conquistas](../../app/Views/metas.php)

## Acompanhamento profissional

A origem da solicitação determina quem pode responder. O vínculo ativo identifica a relação entre aluno e profissional. As permissões concedidas pelo aluno delimitam as categorias de leitura. Para propor uma rotina, o profissional envia uma cópia do modelo. O aluno pode aceitar ou recusar, e o remetente pode cancelar. No aceite, a cópia pessoal e a resposta são gravadas em conjunto. Repetir o mesmo aceite conserva a rotina já criada. [Vínculo](../../app/Repositories/VinculoProfissionalRepository.php) · [Propostas](../../app/Services/PropostaService.php)

**Exercício para a apresentação.** Mostre uma sessão no histórico, sua contribuição para a meta e sua participação no mapa. Uma série de aquecimento concluída pode satisfazer a regra de finalização e ainda ficar fora das séries de trabalho da análise. Cada tela seleciona os registros de acordo com a pergunta que pretende responder.
