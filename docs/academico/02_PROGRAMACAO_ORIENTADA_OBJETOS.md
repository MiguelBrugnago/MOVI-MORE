# Programação orientada a objetos no MOVI+

Para a demonstração, escolha um exercício que aceite carga e repetições. A inclusão dele na rotina mostra como os objetos se relacionam. O registro de uma série mostra como regras diferentes de validação compartilham uma interface.

## Planejar e executar

~~~mermaid
classDiagram
    class TreinoService {
        +rotina()
        +iniciar()
        +sessao()
    }
    class Rotina {
        -exercicios
        +adicionar(Exercicio exercicio)
        +exercicios()
    }
    class Exercicio {
        -id
        -nome
        +id()
        +nome()
    }
    class Treino {
        -status
        +autorizar(acao)
        +finalizar(possuiSerieConcluida)
    }
    TreinoService --> TreinoRepository : consulta e grava
    TreinoService ..> Rotina : monta selecao
    TreinoService ..> Treino : valida transicao
    Rotina "0..*" o-- "0..*" Exercicio : agrega referencias
~~~

**Encapsulamento.** O ID e o nome de `Exercicio` são privados e imutáveis. O serviço lê o ID pelo método público. Em `Treino`, o estado pode mudar, mas a operação de conclusão exige ao menos uma série concluída. O controller recebe o resultado dessa regra sem alterar diretamente o atributo. [Exercicio](../../app/Models/Exercicio.php) · [Treino::finalizar](../../app/Models/Treino.php)

**Associação.** `TreinoService` recebe e guarda um `TreinoRepository` no construtor. A associação indica que o serviço conhece esse colaborador e o usa em várias operações. É possível identificar quem fornece o objeto em `RotinaController::treinos`. [Controller](../../app/Controllers/RotinaController.php) · [Serviço](../../app/Services/TreinoService.php)

**Agregação.** A rotina reúne referências a exercícios já existentes. O serviço verifica sua disponibilidade, chama `Rotina::adicionar` e percorre a coleção para gravar as posições. O mesmo exercício pode aparecer em duas posições de uma rotina ou em rotinas diferentes. O losango vazio aponta o todo. O ciclo de vida independente aqui é o da entidade do catálogo, mesmo que o objeto PHP que a representa tenha sido criado para esta requisição. [Rotina](../../app/Models/Rotina.php) · [TreinoService::adicionarExercicios](../../app/Services/TreinoService.php)

## Validar uma série

~~~mermaid
classDiagram
    class MetricaInterface {
        <<interface>>
        +valor()
    }
    class MetricaNumerica {
        <<abstract>>
        -valor
        +valor()
        #formato()
        #converter(valor)
    }
    class MetricaInteira
    class MetricaDecimal
    class SerieExecutada {
        -metricas
        -detalhes
        +paraPersistencia()
    }
    MetricaInterface <|.. MetricaNumerica
    MetricaNumerica <|-- MetricaInteira
    MetricaNumerica <|-- MetricaDecimal
    SerieExecutada *-- MetricaInterface : possui medicoes
    RegistroTreino ..> SerieExecutada : constroi
~~~

**Composição.** `SerieExecutada::__construct` escolhe, cria e guarda as métricas daquela série. Até um campo desabilitado recebe uma métrica com valor nulo. `paraPersistencia()` expõe os valores. Os objetos de medição ficam privados e sua existência está ligada àquela instância. O losango cheio representa essa relação de todo e partes. [SerieExecutada](../../app/Models/SerieExecutada.php)

**Interface e abstração.** `MetricaInterface` estabelece a assinatura `valor(): int|float|null`. `MetricaNumerica` implementa o contrato, preserva o vazio como nulo e centraliza a verificação de limites e formato. Os métodos protegidos abstratos reservam duas decisões para as subclasses. [Contrato](../../app/Contracts/MetricaInterface.php) · [Classe abstrata](../../app/Models/Metricas/MetricaNumerica.php)

**Herança e polimorfismo.** As duas classes concretas herdam esse algoritmo. A inteira aceita dígitos e converte para inteiro. A decimal aceita uma parte fracionária dentro da precisão configurada e converte para ponto flutuante. O construtor da base chama `$this->formato()` e `$this->converter($valor)` e o PHP seleciona a implementação da instância. Depois a série lê cada objeto pela mesma operação `valor()`. [MetricaInteira](../../app/Models/Metricas/MetricaInteira.php) · [MetricaDecimal](../../app/Models/Metricas/MetricaDecimal.php)

**Percurso para mostrar na IDE.** Em `TreinoService::salvarSerie`, siga `RegistroTreino::execucao` até o construtor de `SerieExecutada`. Para “8 repetições com 12.5 kg”, acompanhe o campo, a flag da modalidade, a precisão e o valor que chega à persistência. Um fracionário no campo de repetições interrompe o fluxo antes da gravação. [RegistroTreino](../../app/Services/RegistroTreino.php)

| Entrada no formulário | Classe instanciada pela série | Resultado de `valor()` |
|---|---|---|
| `repeticoes = "8"` em exercício com contagem | `MetricaInteira` | Inteiro 8 |
| `peso = "12.50"` em exercício com carga | `MetricaDecimal` | Número 12,5 |
| `peso = ""` no mesmo exercício | `MetricaDecimal` | `null`, inclusive ao concluir a série |

O serviço entrega o resultado ao repositório. Assim é possível seguir a mesma medição desde a criação do objeto até a coluna correspondente da tabela `serie`. [Validação da série](../../app/Models/SerieExecutada.php) · [Gravação pelo serviço](../../app/Services/TreinoService.php)

## Outro exemplo de encapsulamento

No diário alimentar, `NutricaoRepository::alimento` carrega o rótulo acessível à conta e constrói um `Alimento`. `totaisDaPorcao` calcula e arredonda os nutrientes da porção a partir de atributos privados por 100 g. Um rótulo de 200 kcal por 100 g resulta em 150 kcal para 75 g. O chamador recebe o total e o modelo verifica a faixa persistível. [Alimento](../../app/Models/Alimento.php) · [NutricaoRepository](../../app/Repositories/NutricaoRepository.php)

**Critério para a banca.** Pergunte quem conhece o colaborador, quem reúne as partes e quem controla sua criação e seu uso. Uma referência, uma coleção ou uma chave estrangeira, isoladamente, é insuficiente para classificar a relação. Os dois diagramas descrevem os objetos em execução. Os vínculos persistentes aparecem no [guia de banco de dados](04_BANCO_DE_DADOS.md).
