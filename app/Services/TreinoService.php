<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

use App\Repositories\TreinoRepository;
use App\Models\Exercicio;
use App\Models\Rotina;
use App\Models\Treino;
use DomainException;

/**
 * Coordena as alterações de rotinas, exercícios privados e sessões. Recebe o dono autenticado do
 * controller, consulta os modelos de domínio e agrupa as gravações relacionadas em uma transação do
 * TreinoRepository.
 */
final class TreinoService
{
    /**
     * Recebe o repositório que mantém as operações de cada treino na mesma conexão.
     *
     * @param TreinoRepository $db Repositório usado para executar as operações de persistência.
     */
    public function __construct(private TreinoRepository $db)
    {
    }

    /**
     * Localiza um exercício ativo e acessível ao dono. Um usuário nulo restringe a seleção ao catálogo
     * público.
     *
     * @param int $exercicioId Identificador do exercício no catálogo.
     * @param ?int $usuarioId ID da conta proprietária dos dados.
     * @return array<string,scalar|null>
     * @throws DomainException Exercício indisponível.
     */
    private function exercicio(int $exercicioId, ?int $usuarioId): array
    {
        return $this->db->exercicioDisponivel($exercicioId, $usuarioId)
            ?? throw new DomainException('Exercício indisponível.', 404);
    }

    /**
     * Lê uma chave obrigatória do formulário como inteiro positivo dentro da faixa aceita para os IDs.
     *
     * @param array<string,mixed> $p Campos de entrada identificados pelo nome no formulário ou na URL.
     * @param string $k Chave do identificador dentro dos campos de entrada.
     * @return int
     * @throws InvalidArgumentException Identificador ausente.
     */
    public static function id(array $p, string $k): int
    {
        return RegistroTreino::numero($p[$k] ?? null, 1, 2147483647)
            ?? throw new InvalidArgumentException('Identificador ausente.');
    }

    /**
     * Cria, edita, duplica, arquiva ou restaura a rotina do dono. Na edição, bloqueia a rotina e confere
     * se o editor está em modo pessoal ou profissional.
     *
     * @param int $u ID da conta proprietária dos dados.
     * @param array $p Campos de entrada identificados pelo nome no formulário ou na URL.
     * @param string $acao Operação solicitada pelo formulário.
     * @param bool $modelo Indica se o editor trabalha com modelos profissionais.
     * @return int
     * @throws DomainException Quando propriedade, perfil, disponibilidade ou estado impedem a alteração da rotina.
     * @throws InvalidArgumentException Selecione exercícios.
     */
    public function rotina(int $u, array $p, string $acao, bool $modelo = false): int
    {
        return $this->db->transacao(function () use ($u, $p, $acao, $modelo) {
            // O servidor decide se o editor está criando um modelo ou uma rotina pessoal.
            $dono = ['usuario_id' => $u, 'modelo_profissional' => (int) $modelo];
            if ($modelo) {
                $dono['profissional_id'] = $this->db->profissionalAtivo($u, true)
                    ?? throw new DomainException('Perfil profissional inativo.', 403);
            }
            if ($acao === 'criar') {
                return $this->db->inserir('rotina', $dono + $this->cabecalhoRotina($p));
            }
            $id = self::id($p, 'rotina_id');
            // O dono vem da sessão. O bloqueio mantém o planejamento estável enquanto exercícios ou séries mudam de posição.
            $rotinaSalva = $this->db->rotina($id, $u, true) ?? throw new DomainException('Rotina não encontrada.', 404);
            // O profissional pode aproveitar uma rotina que já usava na própria conta.
            $copiarPessoal = $modelo && $acao === 'copiar_pessoal' && !$rotinaSalva['modelo_profissional'];
            if ((bool) $rotinaSalva['modelo_profissional'] !== $modelo && !$copiarPessoal) {
                throw new DomainException('Rotina não encontrada.', 404);
            }
            if ($acao === 'arquivar' || $acao === 'restaurar') {
                $this->db->atualizar('rotina', $id, ['ativa' => (int)($acao === 'restaurar')]);
                return $id;
            }
            if ($acao === 'duplicar' || $copiarPessoal) {
                return $this->duplicarRotina($rotinaSalva, $dono, $copiarPessoal);
            }
            if (!$rotinaSalva['ativa']) {
                throw new DomainException('Restaure a rotina para editá-la.', 409);
            }
            if ($acao === 'editar') {
                $this->db->atualizar('rotina', $id, $this->cabecalhoRotina($p, $rotinaSalva['objetivo']));
            } elseif ($acao === 'adicionar') {
                $this->adicionarExercicios($id, $rotinaSalva, $p, $modelo ? null : $u);
            } else {
                $this->itemRotina($id, $modelo ? null : $u, $p, $acao);
            }
            return $id;
        });
    }

    /** Copia o cabeçalho e o planejamento na transação que já bloqueou a rotina de origem. */
    private function duplicarRotina(array $origem, array $dono, bool $converterEmModelo): int
    {
        $itens = $this->db->planejamento((int) $origem['id']);
        if ($converterEmModelo) {
            foreach ($itens as $item) {
                if (!$this->db->exercicioDisponivel((int) $item['exercicio_id'], null, true)) {
                    throw new DomainException('A rotina contém um exercício privado ou inativo. Use apenas exercícios públicos ativos no modelo.', 422);
                }
            }
        }
        $novaRotinaId = $this->db->inserir('rotina', $dono + [
            'nome' => $origem['nome'],
            'descricao' => $origem['descricao'],
            'objetivo' => $origem['objetivo'],
            'dia_semana' => $origem['dia_semana'],
        ]);
        $this->db->copiarPlanejamento($novaRotinaId, $itens);
        return $novaRotinaId;
    }

    /** Formulários antigos de edição podem omitir o objetivo já salvo. */
    private function cabecalhoRotina(array $campos, ?string $objetivoAtual = null): array
    {
        return [
            'nome' => RegistroTreino::texto($campos['nome'] ?? null, 150, 2),
            'descricao' => RegistroTreino::texto($campos['descricao'] ?? null, 4000),
            'dia_semana' => RegistroTreino::numero($campos['dia_semana'] ?? null, 1, 7),
            'objetivo' => RegistroTreino::texto($campos['objetivo'] ?? $objetivoAtual, 80),
        ];
    }

    /** Valida a seleção inteira antes de gravar suas posições na transação da rotina. */
    private function adicionarExercicios(int $rotinaId, array $rotinaSalva, array $campos, ?int $usuarioId): void
    {
        $selecionados = $campos['exercicios'] ?? [$campos['exercicio_id'] ?? null];
        if (!is_array($selecionados) || !$selecionados) {
            throw new InvalidArgumentException('Selecione exercícios.');
        }
        $rotina = new Rotina((bool) $rotinaSalva['ativa']);
        foreach ($selecionados as $selecionado) {
            $exercicioId = self::id(['exercicio_id' => $selecionado], 'exercicio_id');
            $dados = $this->exercicio($exercicioId, $usuarioId);
            $rotina->adicionar(new Exercicio((int) $dados['id'], $dados['nome']));
        }
        foreach ($rotina->exercicios() as $exercicio) {
            $this->db->anexar('rotina_exercicio', 'rotina_id', $rotinaId, 'ordem', ['exercicio_id' => $exercicio->id()]);
        }
    }

    /**
     * Localiza o exercício dentro da rotina bloqueada e aplica mudanças de ordem, descanso, metas ou
     * séries somente nesse item.
     *
     * @param int $rotinaId ID da rotina já bloqueada na transação.
     * @param ?int $usuarioId Um ID permite exercícios privados do dono. Um modelo usa somente o catálogo público.
     * @param array $campos Dados do formulário.
     * @param string $acao Operação solicitada pelo formulário.
     * @throws DomainException Item não encontrado.
     * @throws InvalidArgumentException Ação inválida.
     */
    private function itemRotina(int $rotinaId, ?int $usuarioId, array $campos, string $acao): void
    {
        $itemId = self::id($campos, 'item_id');
        // A busca combina item e rotina para impedir que uma edição atinja o exercício de outro planejamento.
        $item = $this->db->item($itemId, $rotinaId, true)
            ?? throw new DomainException('Item não encontrado.', 404);
        switch ($acao) {
            case 'item_salvar':
                $this->db->atualizar('rotina_exercicio', $itemId, [
                    'descanso_segundos' => RegistroTreino::numero($campos['descanso_segundos'] ?? null, 0, 86400),
                    'grupo' => RegistroTreino::numero($campos['grupo'] ?? null, 1, 99999),
                    'observacao' => RegistroTreino::texto($campos['observacao'] ?? null, 4000),
                ]);
                break;
            case 'item_substituir':
                $exercicioId = self::id($campos, 'exercicio_id');
                $novoExercicio = $this->exercicio($exercicioId, $usuarioId);
                if ($exercicioId === (int) $item['exercicio_id']) {
                    break;
                }
                $this->db->atualizar('rotina_exercicio', $itemId, ['exercicio_id' => $exercicioId]);
                $metasParaLimpar = [];
                foreach (RegistroTreino::METAS as $campo => [$permissao]) {
                    // Mesmo entre exercícios da mesma modalidade, a carga alvo precisa ser revista.
                    if ($campo === 'carga_alvo' || empty($novoExercicio[$permissao])) {
                        $metasParaLimpar[] = $campo;
                    }
                }
                $this->db->limparMetas($itemId, $metasParaLimpar);
                break;
            case 'item_remover':
                $this->db->removerItemRotina($itemId);
                break;
            case 'item_subir':
            case 'item_descer':
                $this->db->mover('rotina_exercicio', 'rotina_id', $rotinaId, 'ordem', $item, $acao === 'item_subir');
                break;
            case 'serie_adicionar':
                $this->db->anexar('rotina_serie', 'rotina_exercicio_id', $itemId, 'numero', RegistroTreino::metas($campos, $item));
                break;
            default:
                $this->editarSeriePlanejada($itemId, $item, $campos, $acao);
        }
    }

    /** A rotina já está bloqueada. A consulta restringe a edição às séries do item escolhido. */
    private function editarSeriePlanejada(int $itemId, array $item, array $campos, string $acao): void
    {
        $serieId = self::id($campos, 'serie_id');
        $serie = $this->db->serieDoItem($serieId, $itemId, true)
            ?? throw new DomainException('Série não encontrada.', 404);
        switch ($acao) {
            case 'serie_salvar':
                $this->db->atualizar('rotina_serie', $serieId, RegistroTreino::metas($campos, $item));
                break;
            case 'serie_remover':
                $this->db->removerSerieRotina($serieId);
                break;
            case 'serie_duplicar':
                // O banco gera o ID e anexar atribui o item e a próxima posição.
                unset($serie['id'], $serie['numero'], $serie['rotina_exercicio_id']);
                $this->db->anexar('rotina_serie', 'rotina_exercicio_id', $itemId, 'numero', $serie);
                break;
            case 'serie_subir':
            case 'serie_descer':
                $this->db->mover('rotina_serie', 'rotina_exercicio_id', $itemId, 'numero', $serie, $acao === 'serie_subir');
                break;
            default:
                throw new InvalidArgumentException('Ação inválida.');
        }
    }

    /**
     * Cria ou edita um exercício da conta, valida as classificações e preserva o tipo de registro nos
     * exercícios já cadastrados.
     *
     * @param int $u ID da conta proprietária dos dados.
     * @param array $p Campos de entrada identificados pelo nome no formulário ou na URL.
     * @return int
     * @throws DomainException Exercício não encontrado.
     */
    public function personalizado(int $u, array $p): int
    {
        $id = RegistroTreino::numero($p['id'] ?? null, 1, 2147483647);
        return $this->db->transacao(function () use ($u, $p, $id) {
            $this->db->bloquearUsuario($u);
            $atual = $id ? $this->db->personalizado($id, $u) : null;
            if ($id && !$atual) {
                throw new DomainException('Exercício não encontrado.', 404);
            }
            $dados = [
                'nome' => RegistroTreino::texto($p['nome'] ?? null, 150, 2),
                'descricao' => RegistroTreino::texto($p['descricao'] ?? null, 4000) ?? '',
                'instrucoes' => RegistroTreino::texto($p['instrucoes'] ?? null, 4000),
            ];
            if ((!$atual || $atual['nome'] !== $dados['nome']) && $this->db->um(
                'SELECT id FROM exercicio WHERE ativo=1 AND (usuario_id IS NULL OR usuario_id=?)
                 AND nome=? AND id<>? LIMIT 1', [$u, $dados['nome'], $id ?? 0]
            )) {
                throw new DomainException('Já existe um exercício com esse nome na sua biblioteca.', 409);
            }
            foreach (['equipamento', 'grupo_muscular', 'tipo_registro'] as $tabela) {
                $campo = $tabela . '_id';
                // Preserva a modalidade dos históricos e das metas já registradas.
                if ($atual && $tabela === 'tipo_registro') {
                    continue;
                }
                $ref = self::id($p, $campo);
                if (!$this->db->classificacaoExiste($tabela, $ref)) {
                    throw new DomainException('Classificação indisponível.', 422);
                }
                $dados[$campo] = $ref;
            }
            if ($id) {
                $this->db->atualizar('exercicio', $id, $dados);
                return $id;
            }
            return $this->db->inserir('exercicio', $dados + ['usuario_id' => $u, 'codigo' => 'movi_usuario_' . bin2hex(random_bytes(16))]);
        });
    }

    /**
     * Bloqueia o usuário, reaproveita uma sessão em andamento ou inicia outra. Com rotina, copia nome,
     * ordem e metas para a sessão.
     *
     * @param int $u ID da conta proprietária dos dados.
     * @param array $p Campos de entrada identificados pelo nome no formulário ou na URL.
     * @return int
     * @throws DomainException Rotina indisponível.
     */
    public function iniciar(int $u, array $p): int
    {
        $rotinaId = RegistroTreino::numero($p['rotina_id'] ?? null, 1, 2147483647);
        return $this->db->transacao(function () use ($u, $rotinaId, $p) {
            // O bloqueio antecede a busca do treino ativo para que duas abas não iniciem sessões simultâneas da mesma conta.
            $this->db->bloquearUsuario($u);
            $rotina = $rotinaId ? $this->db->rotina($rotinaId, $u, true) : null;
            if ($rotinaId && (!$rotina || !$rotina['ativa'] || $rotina['modelo_profissional'])) {
                throw new DomainException('Rotina indisponível.', 404);
            }
            if ($ativo = $this->db->ativo($u)) {
                return (int)$ativo['id'];
            }
            $nome = $rotina['nome'] ?? RegistroTreino::texto($p['nome'] ?? null, 150) ?? 'Treino livre';
            $treinoId = $this->db->iniciarTreino($u, $rotinaId, $nome);
            if ($rotinaId) {
                $this->copiarRotinaParaTreino($rotinaId, $treinoId);
            }
            return $treinoId;
        });
    }

    /** Copia o planejamento na transação de abertura. Edições futuras da rotina só afetam os próximos treinos. */
    private function copiarRotinaParaTreino(int $rotinaId, int $treinoId): void
    {
        $seriesPorItem = $this->db->series($rotinaId, true);
        foreach ($this->db->itens($rotinaId, true) as $item) {
            $camposPlanejados = array_intersect_key($item, array_flip([
                'exercicio_id', 'ordem', 'descanso_segundos', 'grupo', 'observacao',
            ]));
            $itemTreinoId = $this->db->inserir('treino_exercicio', [
                'treino_id' => $treinoId,
                'nome_snapshot' => $item['nome'],
            ] + $camposPlanejados);

            foreach ($seriesPorItem[$item['id']] ?? [] as $serie) {
                // A cópia mantém o tipo original. Metas antigas sem um tipo reconhecido usam a validação da série normal.
                $camposDasMetas = $serie;
                if (!isset(RegistroTreino::TIPOS[$serie['tipo'] ?? ''])) {
                    $camposDasMetas['tipo'] = 'normal';
                }
                $metas = RegistroTreino::metas($camposDasMetas, $item);
                $this->db->inserir('serie', [
                    'treino_exercicio_id' => $itemTreinoId,
                    'numero' => $serie['numero'],
                    'tipo' => $serie['tipo'],
                    'metas' => json_encode($metas, JSON_THROW_ON_ERROR),
                ]);
            }
        }
    }

    /**
     * Bloqueia o treino do usuário, consulta a transição em Treino e grava o resultado da ação. Um
     * reenvio da mesma transição devolve o ID existente.
     *
     * @param int $u ID da conta proprietária dos dados.
     * @param array $p Campos de entrada identificados pelo nome no formulário ou na URL.
     * @param string $acao Operação solicitada pelo formulário.
     * @param int|null $descansoIniciado Duração do descanso iniciado automaticamente, quando houver.
     * @return int
     * @throws DomainException Treino não encontrado.
     * @throws InvalidArgumentException Ação inválida.
     */
    public function sessao(int $u, array $p, string $acao, ?int &$descansoIniciado = null): int
    {
        $id = self::id($p, 'treino_id');
        $descansoIniciado = $this->db->transacao(function () use ($u, $p, $acao, $id): ?int {
            $sessaoSalva = $this->db->treino($id, $u, true) ?? throw new DomainException('Treino não encontrado.', 404);
            // O objeto de domínio decide quais transições o estado admite. Só depois o repositório atualiza o banco.
            $treino = new Treino($sessaoSalva['status']);
            $status = $treino->status();
            if (!$treino->autorizar($acao)) {
                return null;
            }
            switch ($acao) {
                case 'finalizar':
                    $treino->finalizar($this->db->possuiSerieConcluida($id));
                    $this->db->finalizarTreino($id, RegistroTreino::texto($p['observacao'] ?? $sessaoSalva['observacao'], 4000));
                    break;
                case 'cancelar':
                    $this->db->cancelarTreino($id);
                    break;
                case 'excluir':
                    $this->db->atualizar('treino', $id, ['status' => 'excluido']);
                    break;
                case 'notas':
                    $this->db->atualizar('treino', $id, ['observacao' => RegistroTreino::texto($p['observacao'] ?? null, 4000)]);
                    break;
                case 'exercicio':
                    $e = self::id($p, 'exercicio_id');
                    $ex = $this->exercicio($e, $u);
                    $this->db->anexar('treino_exercicio', 'treino_id', $id, 'ordem', ['exercicio_id' => $e, 'nome_snapshot' => $ex['nome']]);
                    break;
                case 'descanso':
                    $tempo = RegistroTreino::numero($p['segundos'] ?? null, 0, 86400) ?? 0;
                    $this->db->descanso($id, $tempo);
                    break;
                case 'serie':
                case 'item_notas':
                    $item = self::id($p, 'item_id');
                    $x = $this->db->item($item, $id, false) ?? throw new DomainException('Exercício não encontrado.', 404);
                    if ($acao === 'item_notas') {
                        $this->db->atualizar('treino_exercicio', $item, [
                            'observacao' => RegistroTreino::texto($p['observacao'] ?? null, 4000),
                            'descanso_segundos' => RegistroTreino::numero($p['descanso_segundos'] ?? null, 0, 86400)
                        ]);
                        break;
                    }
                    return $this->salvarSerie($id, $item, $x, $p, $status);
                default:
                    throw new InvalidArgumentException('Ação inválida.');
            }
            return null;
        });
        return $id;
    }

    /**
     * Distingue edição, rascunho e nova série e a chave do formulário evita inserção dupla. Uma nova
     * conclusão pode iniciar o descanso do exercício.
     *
     * @param int $treinoId Identificador do registro consultado ou alterado.
     * @param int $itemId Identificador da ocorrência do exercício na rotina ou sessão.
     * @param array $exercicio Dados do exercício ou série já localizados no banco.
     * @param array $campos Campos de entrada identificados pelo nome no formulário ou na URL.
     * @param string $status Estado persistido da sessão.
     * @return int|null Duração iniciada automaticamente na conclusão da série.
     * @throws InvalidArgumentException Estado inválido.
     * @throws DomainException Rascunhos exigem séries pendentes em treino ativo.
     */
    private function salvarSerie(int $treinoId, int $itemId, array $exercicio, array $campos, string $status): ?int
    {
        $serieId = RegistroTreino::numero($campos['serie_id'] ?? null, 1, 2147483647);
        $estado = $campos['estado'] ?? 'concluida';
        if (!in_array($estado, ['pendente', 'concluida', 'ignorada'], true)) {
            throw new InvalidArgumentException('Estado inválido.');
        }
        $rascunho = ($campos['modo'] ?? null) === 'rascunho';
        if ($rascunho && (!$serieId || $estado !== 'pendente' || $status !== 'em_andamento')) {
            throw new DomainException('Rascunhos exigem séries pendentes em treino ativo.', 409);
        }
        $dados = RegistroTreino::execucao($campos, $exercicio, $estado);
        if ($serieId) {
            $antiga = $this->db->serieDoItem($serieId, $itemId)
                ?? throw new DomainException('Série não encontrada.', 404);
            if ($rascunho && ($antiga['concluida'] || $antiga['ignorada'])) {
                throw new DomainException('O estado da série mudou. Reabra o treino para atualizar.', 409);
            }
            $this->db->atualizar('serie', $serieId, $dados);
            if ($status === 'concluido' && !$dados['concluida'] && !$this->db->possuiSerieConcluida($treinoId)) {
                throw new DomainException('Mantenha uma série concluída ou exclua o treino do histórico.', 409);
            }
            // Editar uma série já concluída não reinicia o descanso. O cronômetro depende da passagem para concluída.
            $novaConclusao = !$antiga['concluida'];
        } else {
            if ($status !== 'em_andamento') {
                throw new DomainException('Edite uma série existente.', 409);
            }
            $chave = $campos['chave'] ?? null;
            if (!is_string($chave) || !preg_match('/^[a-f0-9]{32}$/D', $chave)) {
                throw new InvalidArgumentException('Identificador da requisição inválido.');
            }
            // A chave evita inserir novamente uma série enviada pela mesma requisição.
            if ($this->db->seriePorChave($itemId, $chave)) {
                return null;
            }
            $this->db->anexar('serie', 'treino_exercicio_id', $itemId, 'numero', $dados + ['chave' => $chave]);
            $novaConclusao = true;
        }
        if ($status === 'em_andamento' && $dados['concluida'] && $novaConclusao && $exercicio['descanso_segundos']) {
            $duracao = (int) $exercicio['descanso_segundos'];
            $this->db->descanso($treinoId, $duracao);
            return $duracao;
        }
        return null;
    }
}
