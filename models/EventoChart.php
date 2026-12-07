
<?php

require_once __DIR__ . '/../config/conexao.php';

/**
 * Representa e gerencia os eventos de execução de um chart.
 */
class EventoChart
{
    private PDO $conexao;

    private ?int $idChart = null;

    /**
     * Inicializa o model e estabelece a conexão com o banco.
     *
     * Permite receber uma conexão existente para compartilhar
     * transações entre diferentes models.
     *
     * @param PDO|null $conexao Conexão PDO existente.
     * @throws RuntimeException Caso as configurações não estejam disponíveis.
     * @throws PDOException Caso ocorra um erro na conexão.
     */
    public function __construct(?PDO $conexao = null)
    {
        $this->conexao = $conexao ?? Conexao::conectar();
    }

    /**
     * Define o ID do chart.
     *
     * @param int $idChart Identificador do chart.
     * @return void
     */
    public function setIdChart(int $idChart): void
    {
        $this->idChart = $idChart;
    }

    /**
     * Lista os eventos de um chart e suas respectivas notas.
     *
     * Os eventos são organizados cronologicamente e as notas
     * pertencentes ao mesmo evento são agrupadas.
     *
     * O LEFT JOIN permite preservar eventos mesmo que ainda
     * não possuam notas cadastradas.
     *
     * @return array Lista de eventos com suas notas.
     * @throws InvalidArgumentException Caso o ID do chart não esteja definido.
     * @throws PDOException Caso ocorra um erro na consulta.
     */
    public function listarPorChart(): array
    {
        if ($this->idChart === null || $this->idChart <= 0) {
            throw new InvalidArgumentException('O ID do chart não foi definido corretamente.');
        }

        $sql = "SELECT
                    ec.id_evento_chart,
                    ec.tempo_ms,
                    ne.id_nota_evento,
                    ne.pista,
                    ne.tipo,
                    ne.duracao_ms
                FROM evento_chart ec
                LEFT JOIN nota_evento ne
                    ON ne.id_evento_chart = ec.id_evento_chart
                WHERE ec.id_chart = :id_chart
                ORDER BY ec.tempo_ms ASC, ne.pista ASC";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bindValue(':id_chart', $this->idChart, PDO::PARAM_INT);
        $stmt->execute();

        $resultados = $stmt->fetchAll();

        $eventos = [];

        foreach ($resultados as $dados) {
            $idEvento = (int) $dados['id_evento_chart'];

            // Cria o evento somente na primeira ocorrência.
            if (!isset($eventos[$idEvento])) {
                $eventos[$idEvento] = [
                    'id_evento_chart' => $idEvento,
                    'tempo_ms' => (int) $dados['tempo_ms'],
                    'notas' => []
                ];
            }

            // Um evento pode existir sem notas cadastradas.
            if ($dados['id_nota_evento'] !== null) {
                $eventos[$idEvento]['notas'][] = [
                    'id_nota_evento' => (int) $dados['id_nota_evento'],
                    'pista' => (int) $dados['pista'],
                    'tipo' => $dados['tipo'],
                    'duracao_ms' => (int) $dados['duracao_ms']
                ];
            }
        }

        // Reorganiza os índices para retornar um array sequencial.
        return array_values($eventos);
    }


    /**
     * Substitui todos os eventos e notas de um chart.
     *
     * Os registros antigos são excluídos e os novos são inseridos
     * dentro de uma única transação. Caso qualquer operação falhe,
     * todas as alterações são desfeitas.
     *
     * Os identificadores enviados pelo navegador são ignorados,
     * pois os registros recebem novos IDs no banco de dados.
     *
     * @param array $eventos Lista completa de eventos e respectivas notas.
     * @return void
     * @throws InvalidArgumentException Caso os dados sejam inválidos.
     * @throws PDOException Caso ocorra um erro no banco de dados.
     */
    public function substituirPorChart(array $eventos): void
    {
        if ($this->idChart === null || $this->idChart <= 0) {
            throw new InvalidArgumentException('O ID do chart não foi definido corretamente.');
        }

        try {
            $gerenciarTransacao = !$this->conexao->inTransaction();

            if ($gerenciarTransacao) {
                $this->conexao->beginTransaction();
            }

            // Obtém a duração da música vinculada ao chart.
            $sql = "SELECT m.duracao_ms
                    FROM chart c
                    INNER JOIN musica m ON m.id_musica = c.id_musica
                    WHERE c.id_chart = :id_chart";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bindValue(':id_chart', $this->idChart, PDO::PARAM_INT);
            $stmt->execute();

            $duracaoMusica = $stmt->fetchColumn();

            if ($duracaoMusica === false) {
                throw new InvalidArgumentException('O chart informado não existe.');
            }

            $duracaoMusica = (int) $duracaoMusica;

            $this->validarEventos($eventos, $duracaoMusica);

            // A exclusão também remove as notas por causa do ON DELETE CASCADE.
            $sql = "DELETE FROM evento_chart
                    WHERE id_chart = :id_chart";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bindValue(':id_chart', $this->idChart, PDO::PARAM_INT);
            $stmt->execute();

            $sqlEvento = "INSERT INTO evento_chart (id_chart, tempo_ms)
                          VALUES (:id_chart, :tempo_ms)";

            $stmtEvento = $this->conexao->prepare($sqlEvento);

            $sqlNota = "INSERT INTO nota_evento
                        (id_evento_chart, pista, tipo, duracao_ms)
                        VALUES
                        (:id_evento_chart, :pista, :tipo, :duracao_ms)";

            $stmtNota = $this->conexao->prepare($sqlNota);

            foreach ($eventos as $evento) {
                $stmtEvento->bindValue(':id_chart', $this->idChart, PDO::PARAM_INT);
                $stmtEvento->bindValue(':tempo_ms', $evento['tempo_ms'], PDO::PARAM_INT);
                $stmtEvento->execute();

                $idEvento = (int) $this->conexao->lastInsertId();

                foreach ($evento['notas'] as $nota) {
                    $stmtNota->bindValue(':id_evento_chart', $idEvento, PDO::PARAM_INT);
                    $stmtNota->bindValue(':pista', $nota['pista'], PDO::PARAM_INT);
                    $stmtNota->bindValue(':tipo', $nota['tipo'], PDO::PARAM_STR);
                    $stmtNota->bindValue(':duracao_ms', $nota['duracao_ms'], PDO::PARAM_INT);
                    $stmtNota->execute();
                }
            }

            if ($gerenciarTransacao) {
                $this->conexao->commit();
            }
        } catch (Throwable $erro) {
            if ($gerenciarTransacao && $this->conexao->inTransaction()) {
                $this->conexao->rollBack();
            }

            throw $erro;
        }
    }

    /**
     * Valida os eventos e as notas antes de substituir os registros.
     *
     * @param array $eventos Eventos recebidos do editor.
     * @param int $duracaoMusica Duração total da música em milissegundos.
     * @return void
     * @throws InvalidArgumentException Caso algum dado seja inválido.
     */
    private function validarEventos(array $eventos, int $duracaoMusica): void
    {
        $temposUtilizados = [];

        foreach ($eventos as $evento) {
            if (
                !is_array($evento) ||
                !isset($evento['tempo_ms'], $evento['notas']) ||
                !is_int($evento['tempo_ms']) ||
                !is_array($evento['notas'])
            ) {
                throw new InvalidArgumentException('A estrutura de um evento é inválida.');
            }

            $tempoMs = $evento['tempo_ms'];

            if ($tempoMs < 0 || $tempoMs > $duracaoMusica) {
                throw new InvalidArgumentException('Um evento possui tempo fora da duração da música.');
            }

            if (isset($temposUtilizados[$tempoMs])) {
                throw new InvalidArgumentException('Existem eventos duplicados no mesmo instante.');
            }

            $temposUtilizados[$tempoMs] = true;

            if (empty($evento['notas'])) {
                throw new InvalidArgumentException('Não é permitido salvar eventos sem notas.');
            }

            $pistasUtilizadas = [];

            foreach ($evento['notas'] as $nota) {
                if (
                    !is_array($nota) ||
                    !isset($nota['pista'], $nota['tipo'], $nota['duracao_ms']) ||
                    !is_int($nota['pista']) ||
                    !is_string($nota['tipo']) ||
                    !is_int($nota['duracao_ms'])
                ) {
                    throw new InvalidArgumentException('A estrutura de uma nota é inválida.');
                }

                $pista = $nota['pista'];
                $tipo = $nota['tipo'];
                $duracaoMs = $nota['duracao_ms'];

                if ($pista < 1 || $pista > 5) {
                    throw new InvalidArgumentException('Uma nota possui uma pista inválida.');
                }

                if (isset($pistasUtilizadas[$pista])) {
                    throw new InvalidArgumentException('Existem notas duplicadas na mesma pista e evento.');
                }

                $pistasUtilizadas[$pista] = true;

                if ($tipo === 'tap') {
                    if ($duracaoMs !== 0) {
                        throw new InvalidArgumentException('Uma nota tap não pode possuir duração.');
                    }
                } elseif ($tipo === 'hold') {
                    if ($duracaoMs <= 0 || $duracaoMs > ($duracaoMusica - $tempoMs)) {
                        throw new InvalidArgumentException('Uma nota hold possui duração inválida.');
                    }
                } else {
                    throw new InvalidArgumentException('O tipo de nota informado é inválido.');
                }
            }
        }
    }
}
