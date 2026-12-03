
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
     * @throws RuntimeException Caso as configurações não estejam disponíveis.
     * @throws PDOException Caso ocorra um erro na conexão.
     */
    public function __construct()
    {
        $this->conexao = Conexao::conectar();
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
}
