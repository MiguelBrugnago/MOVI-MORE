# Roteiro preliminar do seminário interdisciplinar

**MOVI+ · Ciência da Computação · UNOESC**

Pergunta condutora: o que acontece entre o aluno selecionar um exercício e esse esforço aparecer no histórico, nas metas e no mapa muscular?

| Etapa | O que expor | Evidência para projetar |
|---|---|---|
| Problema e justificativa | O planejamento pode mudar depois de um treino. É preciso conservar o que foi realizado e controlar quem pode acompanhar o aluno. | Uma rotina, uma sessão concluída e a tela de compartilhamento. |
| Objetivos | Registrar planejamento e execução, associar resultados ao aluno e tornar essas decisões explicáveis no código. | Uma série, seu exercício e suas metas planejadas. |
| Metodologia | Inspeção da branch, referência inicial, mudanças localizadas, repetição da mesma validação e revisão do diff. | Os sete arquivos de implementação e o executor de testes. |
| Arquitetura | Siga o POST até o serviço, o modelo, o repositório e a resposta. | [Sequência HTTP](03_ARQUITETURA_E_FLUXOS.md). |
| Modelagem | Identifique exercício de catálogo, ocorrência na rotina e ocorrência no treino. Mostre PK, FK e ordem única dentro do pai. | [Diagrama de planejamento e execução](04_BANCO_DE_DADOS.md). |
| Programação II | Demonstre agregação na seleção e composição na série. Acompanhe uma medição decimal e uma inteira pelo construtor herdado. | [Diagramas de classes e chamadas reais](02_PROGRAMACAO_ORIENTADA_OBJETOS.md). |
| Persistência | Explique por que a cópia exige transação e como a chave de reenvio protege a inclusão de série. | [Serviço](../../app/Services/TreinoService.php) e [migration da execução](../../database/migrations/015_execucao_treinos.sql). |
| Segurança | Diferencie identidade da sessão, token de formulário, propriedade do registro e consentimento profissional. | [Verificações por camada](05_SEGURANCA_E_VALIDACOES.md). |
| Demonstração | Execute o percurso abaixo e use a série concluída como fio condutor. | [Regras dos módulos](06_FUNCIONALIDADES_E_REGRAS.md). |
| Resultados e discussão | Relacione cada resultado ao teste ou método que o sustenta. | [Suítes do projeto](../../tests/executar.php) e comparação descrita abaixo. |

## Demonstração sugerida

1. Entre com uma conta de demonstração. Crie uma rotina, adicione um exercício de carga externa com repetições e configure uma série normal e um descanso. Mostre o ID do exercício e a posição que ele ocupa.
2. Inicie o treino. Antes de concluir a série, tente finalizar e explique a mensagem. Mostre onde o modelo avalia essa condição.
3. Digite as repetições na série planejada e aguarde a indicação de rascunho salvo. Informe a carga, conclua a série e acompanhe o descanso. Mostre como o cartão se atualiza na mesma página.
4. Finalize o treino e abra o histórico. Selecione no mapa um período que inclua a sessão e um exercício com relação muscular cadastrada. Compare o que a tela conta como sessão, série equivalente e volume externo.
5. Abra as metas e identifique a contribuição do treino em XP. Conforme o foco escolhido pela turma, complemente com uma avaliação contendo peso e gordura, com uma porção no diário alimentar ou com a concessão e revogação de uma categoria de leitura a um profissional vinculado.

## Resultados para defender

- **Engenharia de Software.** Projete `TreinoService::editarSeriePlanejada`. Ao duplicar, o método retira ID, número e vínculo da linha de origem. O repositório atribui a nova posição ao anexar a cópia. Mostre a verificação das metas e das duas identidades na suíte de integração. [Serviço](../../app/Services/TreinoService.php) · [Teste de duplicação](../../tests/treinos_integracao.php)
- **Programação II.** É possível seguir a série do formulário até um objeto concreto de medição e, de volta, até os campos persistidos. O exemplo usa a operação real de treino.
- **Banco de Dados II.** A suíte isolada exercitou integridade referencial, rollback, permissões, cópias e histórico. Nas versões inicial e refatorada, as 12 suítes concluíram com zero falhas. O roteador conservou 31 pares GET e 24 POST.
- **Interação.** No Chrome, o percurso incluiu pausa, retomada, reinício, recuperação do prazo após recarga e edição de um rascunho durante uma requisição anterior. Concluir a série atualizou o cartão, o contador e o descanso na mesma página. As capturas do painel de descanso encerrado coincidiram antes e depois para as larguras de 390 e 1280 pixels. A comparação visual abrangeu esse componente.

## Limitações e perspectivas

Quando um exercício aparece em duas posições do treino anterior, cada posição pode ter uma série de número 1. O cartão busca a sugestão por exercício e número de série, por isso pode mostrar os valores da última ocorrência para ambas as posições. Cada série gravada continua vinculada ao seu próprio item do treino. Uma melhoria futura seria definir como associar as ocorrências entre sessões.

O mapa distribui esforço por fatores definidos no projeto. A composição corporal resulta de dados declarados e de fórmulas. Use esses limites para explicar o significado dos números exibidos. Na arquitetura, a consulta de histórico anterior e a coordenação entre rascunho e gravação remota ainda exigem estudo mais aprofundado.

Como propostas para discussão futura, a turma pode medir a compreensão com estudantes que ainda não conhecem o código e ampliar os testes de interação em navegadores. A melhora de dificuldade apresentada nesta revisão é uma estimativa qualitativa. Encerre retomando a série demonstrada e convide a banca a escolher uma camada para examinar. [Perguntas para ensaio](07_PERGUNTAS_DA_BANCA.md)
