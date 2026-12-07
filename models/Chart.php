
<?php

require_once __DIR__ . '/../config/conexao.php';

/**
 * Representa e gerencia os dados de um chart.
 */
class Chart
{
    private PDO $conexao;

    private ?int $idChart = null;
    private ?int $idMusica = null;
    private ?string $dificuldade = null;
    private ?float $bpm = null;
    private int $offsetMs = 0;
    private string $status = 'rascunho';
    private ?string $criadoEm = null;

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
     * Define o ID da música associada ao chart.
     *
     * @param int $idMusica Identificador da música.
     * @return void
     */
    public function setIdMusica(int $idMusica): void
    {
        $this->idMusica = $idMusica;
    }

    /**
     * Define a dificuldade do chart.
     *
     * @param string $dificuldade Dificuldade do chart.
     * @return void
     * @throws InvalidArgumentException Caso a dificuldade seja inválida.
     */
    public function setDificuldade(string $dificuldade): void
    {
        $dificuldadesPermitidas = ['facil', 'normal', 'dificil', 'expert'];

        if (!in_array($dificuldade, $dificuldadesPermitidas, true)) {
            throw new InvalidArgumentException('A dificuldade informada é inválida.');
        }

        $this->dificuldade = $dificuldade;
    }

    /**
     * Define o BPM do chart.
     *
     * @param float|null $bpm Batidas por minuto.
     * @return void
     */
    public function setBpm(?float $bpm): void
    {
        $this->bpm = $bpm;
    }

    /**
     * Define o offset do chart.
     *
     * @param int $offsetMs Ajuste de tempo em milissegundos.
     * @return void
     */
    public function setOffsetMs(int $offsetMs): void
    {
        $this->offsetMs = $offsetMs;
    }

    /**
     * Define o status do chart.
     *
     * @param string $status Status do chart.
     * @return void
     * @throws InvalidArgumentException Caso o status seja inválido.
     */
    public function setStatus(string $status): void
    {
        $statusPermitidos = ['rascunho', 'publicado'];

        if (!in_array($status, $statusPermitidos, true)) {
            throw new InvalidArgumentException('O status informado é inválido.');
        }

        $this->status = $status;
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
     * Retorna o ID do chart.
     *
     * @return int|null Identificador do chart.
     */
    public function getIdChart(): ?int
    {
        return $this->idChart;
    }

    /**
     * Retorna o ID da música associada.
     *
     * @return int|null Identificador da música.
     */
    public function getIdMusica(): ?int
    {
        return $this->idMusica;
    }

    /**
     * Retorna a dificuldade do chart.
     *
     * @return string|null Dificuldade do chart.
     */
    public function getDificuldade(): ?string
    {
        return $this->dificuldade;
    }

    /**
     * Retorna o BPM do chart.
     *
     * @return float|null Batidas por minuto.
     */
    public function getBpm(): ?float
    {
        return $this->bpm;
    }

    /**
     * Retorna o offset do chart.
     *
     * @return int Offset em milissegundos.
     */
    public function getOffsetMs(): int
    {
        return $this->offsetMs;
    }

    /**
     * Retorna o status do chart.
     *
     * @return string Status do chart.
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * Retorna a data de criação do chart.
     *
     * @return string|null Data de criação.
     */
    public function getCriadoEm(): ?string
    {
        return $this->criadoEm;
    }

    /**
     * Cadastra um chart no banco de dados.
     *
     * @return int ID do chart cadastrado.
     * @throws InvalidArgumentException Caso os dados obrigatórios não estejam definidos.
     * @throws PDOException Caso ocorra um erro na inserção.
     */
    public function cadastrar(): int
    {
        if ($this->idMusica === null || $this->dificuldade === null) {
            throw new InvalidArgumentException('Os dados obrigatórios do chart não foram preenchidos.');
        }

        $sql = "INSERT INTO chart (id_musica, dificuldade, bpm, offset_ms, status)
                VALUES (:id_musica, :dificuldade, :bpm, :offset_ms, :status)";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bindValue(':id_musica', $this->idMusica, PDO::PARAM_INT);
        $stmt->bindValue(':dificuldade', $this->dificuldade, PDO::PARAM_STR);
        $stmt->bindValue(':bpm', $this->bpm, $this->bpm === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':offset_ms', $this->offsetMs, PDO::PARAM_INT);
        $stmt->bindValue(':status', $this->status, PDO::PARAM_STR);

        $stmt->execute();

        $this->idChart = (int) $this->conexao->lastInsertId();

        return $this->idChart;
    }

    /**
     * Busca um chart pelo ID definido no objeto.
     *
     * Se encontrado, preenche as propriedades com os dados retornados.
     *
     * @return bool True se o chart foi encontrado; false caso contrário.
     * @throws InvalidArgumentException Caso o ID não esteja definido.
     * @throws PDOException Caso ocorra um erro na consulta.
     */
    public function buscarPorId(): bool
    {
        if ($this->idChart === null) {
            throw new InvalidArgumentException('O ID do chart não foi definido.');
        }

        $sql = "SELECT id_chart, id_musica, dificuldade, bpm, offset_ms, status, criado_em
                FROM chart
                WHERE id_chart = :id_chart
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bindValue(':id_chart', $this->idChart, PDO::PARAM_INT);
        $stmt->execute();

        $dados = $stmt->fetch();

        if ($dados === false) {
            return false;
        }

        $this->idMusica = (int) $dados['id_musica'];
        $this->dificuldade = $dados['dificuldade'];
        $this->bpm = $dados['bpm'] !== null ? (float) $dados['bpm'] : null;
        $this->offsetMs = (int) $dados['offset_ms'];
        $this->status = $dados['status'];
        $this->criadoEm = $dados['criado_em'];

        return true;
    }

    /**
     * Lista os charts associados a uma música.
     *
     * @param bool $somentePublicados Define se retorna apenas charts publicados.
     * @return array Lista de charts da música.
     * @throws InvalidArgumentException Caso o ID da música não esteja definido.
     * @throws PDOException Caso ocorra um erro na consulta.
     */
    public function listarPorMusica(bool $somentePublicados = false): array
    {
        if ($this->idMusica === null) {
            throw new InvalidArgumentException('O ID da música não foi definido.');
        }

        $sql = "SELECT id_chart, id_musica, dificuldade, bpm, offset_ms, status, criado_em
                FROM chart
                WHERE id_musica = :id_musica";

        if ($somentePublicados) {
            $sql .= " AND status = :status";
        }

        $sql .= " ORDER BY FIELD(dificuldade, 'facil', 'normal', 'dificil', 'expert')";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bindValue(':id_musica', $this->idMusica, PDO::PARAM_INT);

        if ($somentePublicados) {
            $stmt->bindValue(':status', 'publicado', PDO::PARAM_STR);
        }

        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Atualiza os dados de um chart.
     *
     * @return bool True se algum registro foi alterado.
     * @throws InvalidArgumentException Caso os dados obrigatórios não estejam definidos.
     * @throws PDOException Caso ocorra um erro na atualização.
     */
    public function atualizar(): bool
    {

        if ($this->idChart === null || $this->dificuldade === null) {
            throw new InvalidArgumentException('Os dados obrigatórios do chart não foram preenchidos.');
        }

        if ($this->dificuldade === null) {
            throw new InvalidArgumentException('A dificuldade do chart não foi definida.');
        }

        $sql = "UPDATE chart
                SET dificuldade = :dificuldade,
                    bpm = :bpm,
                    offset_ms = :offset_ms,
                    status = :status
                WHERE id_chart = :id_chart";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bindValue(':dificuldade', $this->dificuldade, PDO::PARAM_STR);
        $stmt->bindValue(':bpm', $this->bpm, $this->bpm === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':offset_ms', $this->offsetMs, PDO::PARAM_INT);
        $stmt->bindValue(':status', $this->status, PDO::PARAM_STR);
        $stmt->bindValue(':id_chart', $this->idChart, PDO::PARAM_INT);

        return $stmt->execute() && $stmt->rowCount() > 0;
    }
}
