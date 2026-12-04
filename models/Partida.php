
<?php

require_once __DIR__ . '/../config/conexao.php';

/**
 * Representa e gerencia os dados de uma partida.
 */
class Partida
{
    private PDO $conexao;

    private ?int $idPartida = null;
    private ?int $idUsuario = null;
    private ?int $idChart = null;
    private int $pontuacao = 0;
    private int $comboMaximo = 0;
    private int $quantidadePerfect = 0;
    private int $quantidadeGreat = 0;
    private int $quantidadeGood = 0;
    private int $quantidadeMiss = 0;
    private float $precisao = 0;
    private ?string $iniciadaEm = null;
    private ?string $finalizadaEm = null;

    /**
     * Inicializa o Model e estabelece a conexão com o banco.
     *
     * @throws RuntimeException Caso as configurações não estejam disponíveis.
     * @throws PDOException Caso ocorra um erro na conexão.
     */
    public function __construct()
    {
        $this->conexao = Conexao::conectar();
    }

    /**
     * Define o ID da partida.
     *
     * @param int $idPartida Identificador da partida.
     * @return void
     */
    public function setIdPartida(int $idPartida): void
    {
        $this->idPartida = $idPartida;
    }

    /**
     * Define o ID do usuário.
     *
     * @param int $idUsuario Identificador do usuário.
     * @return void
     */
    public function setIdUsuario(int $idUsuario): void
    {
        $this->idUsuario = $idUsuario;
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
     * Define a data e hora de início da partida.
     *
     * @param string $iniciadaEm Data e hora no formato Y-m-d H:i:s.
     * @return void
     */
    public function setIniciadaEm(string $iniciadaEm): void
    {
        $this->iniciadaEm = $iniciadaEm;
    }

    /**
     * Retorna o ID da partida.
     *
     * @return int|null Identificador da partida.
     */
    public function getIdPartida(): ?int
    {
        return $this->idPartida;
    }

    /**
     * Retorna o ID do usuário.
     *
     * @return int|null Identificador do usuário.
     */
    public function getIdUsuario(): ?int
    {
        return $this->idUsuario;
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
     * Retorna a pontuação da partida.
     *
     * @return int Pontuação acumulada.
     */
    public function getPontuacao(): int
    {
        return $this->pontuacao;
    }

    /**
     * Retorna o maior combo alcançado.
     *
     * @return int Maior combo da partida.
     */
    public function getComboMaximo(): int
    {
        return $this->comboMaximo;
    }

    /**
     * Retorna a quantidade de notas avaliadas como Perfect.
     *
     * @return int Quantidade de Perfect.
     */
    public function getQuantidadePerfect(): int
    {
        return $this->quantidadePerfect;
    }

    /**
     * Retorna a quantidade de notas avaliadas como Great.
     *
     * @return int Quantidade de Great.
     */
    public function getQuantidadeGreat(): int
    {
        return $this->quantidadeGreat;
    }

    /**
     * Retorna a quantidade de notas avaliadas como Good.
     *
     * @return int Quantidade de Good.
     */
    public function getQuantidadeGood(): int
    {
        return $this->quantidadeGood;
    }

    /**
     * Retorna a quantidade de notas avaliadas como Miss.
     *
     * @return int Quantidade de Miss.
     */
    public function getQuantidadeMiss(): int
    {
        return $this->quantidadeMiss;
    }

    /**
     * Retorna a precisão da partida.
     *
     * @return float Precisão percentual.
     */
    public function getPrecisao(): float
    {
        return $this->precisao;
    }

    /**
     * Retorna a data e hora de início da partida.
     *
     * @return string|null Data e hora de início.
     */
    public function getIniciadaEm(): ?string
    {
        return $this->iniciadaEm;
    }

    /**
     * Retorna a data e hora de finalização da partida.
     *
     * @return string|null Data e hora de finalização.
     */
    public function getFinalizadaEm(): ?string
    {
        return $this->finalizadaEm;
    }

    /**
     * Cadastra uma nova partida no banco de dados.
     *
     * A pontuação, os contadores e a precisão começam zerados
     * conforme os valores padrão definidos na tabela.
     *
     * @return int ID da partida cadastrada.
     * @throws InvalidArgumentException Caso os dados obrigatórios não estejam definidos.
     * @throws PDOException Caso ocorra um erro na inserção.
     */
    public function cadastrar(): int
    {
        if (
            $this->idUsuario === null ||
            $this->idChart === null ||
            $this->iniciadaEm === null
        ) {
            throw new InvalidArgumentException('Os dados obrigatórios da partida não foram preenchidos.');
        }

        $sql = "INSERT INTO partida (id_usuario, id_chart, iniciada_em)
                VALUES (:id_usuario, :id_chart, :iniciada_em)";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bindValue(':id_usuario', $this->idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':id_chart', $this->idChart, PDO::PARAM_INT);
        $stmt->bindValue(':iniciada_em', $this->iniciadaEm, PDO::PARAM_STR);

        $stmt->execute();

        $this->idPartida = (int) $this->conexao->lastInsertId();

        return $this->idPartida;
    }

    /**
     * Busca uma partida pelo ID definido no objeto.
     *
     * Se encontrada, preenche as propriedades com os dados retornados.
     *
     * @return bool True se a partida foi encontrada; false caso contrário.
     * @throws InvalidArgumentException Caso o ID não esteja definido.
     * @throws PDOException Caso ocorra um erro na consulta.
     */
    public function buscarPorId(): bool
    {
        if ($this->idPartida === null) {
            throw new InvalidArgumentException('O ID da partida não foi definido.');
        }

        $sql = "SELECT id_partida, id_usuario, id_chart, pontuacao,
                       combo_maximo, quantidade_perfect, quantidade_great,
                       quantidade_good, quantidade_miss, precisao,
                       iniciada_em, finalizada_em
                FROM partida
                WHERE id_partida = :id_partida
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bindValue(':id_partida', $this->idPartida, PDO::PARAM_INT);
        $stmt->execute();

        $dados = $stmt->fetch();

        if ($dados === false) {
            return false;
        }

        $this->idUsuario = (int) $dados['id_usuario'];
        $this->idChart = (int) $dados['id_chart'];
        $this->pontuacao = (int) $dados['pontuacao'];
        $this->comboMaximo = (int) $dados['combo_maximo'];
        $this->quantidadePerfect = (int) $dados['quantidade_perfect'];
        $this->quantidadeGreat = (int) $dados['quantidade_great'];
        $this->quantidadeGood = (int) $dados['quantidade_good'];
        $this->quantidadeMiss = (int) $dados['quantidade_miss'];
        $this->precisao = (float) $dados['precisao'];
        $this->iniciadaEm = $dados['iniciada_em'];
        $this->finalizadaEm = $dados['finalizada_em'];

        return true;
    }


    /**
     * Salva o resultado final da partida.
     *
     * Uma partida só pode ser finalizada uma vez. A condição no UPDATE
     * impede que uma segunda requisição sobrescreva o resultado anterior.
     *
     * @param int $pontuacao Pontuação final.
     * @param int $comboMaximo Maior combo alcançado.
     * @param int $quantidadePerfect Quantidade de Perfect.
     * @param int $quantidadeGreat Quantidade de Great.
     * @param int $quantidadeGood Quantidade de Good.
     * @param int $quantidadeMiss Quantidade de Miss.
     * @param float $precisao Precisão percentual da partida.
     * @return bool True se o resultado foi salvo; false se a partida já foi finalizada ou não existe.
     * @throws InvalidArgumentException Caso os dados sejam inválidos.
     * @throws PDOException Caso ocorra um erro na atualização.
     */
    public function finalizar(
        int $pontuacao,
        int $comboMaximo,
        int $quantidadePerfect,
        int $quantidadeGreat,
        int $quantidadeGood,
        int $quantidadeMiss,
        float $precisao
    ): bool {
        if ($this->idPartida === null) {
            throw new InvalidArgumentException('O ID da partida não foi definido.');
        }

        if (
            $pontuacao < 0 ||
            $comboMaximo < 0 ||
            $quantidadePerfect < 0 ||
            $quantidadeGreat < 0 ||
            $quantidadeGood < 0 ||
            $quantidadeMiss < 0 ||
            $precisao < 0 ||
            $precisao > 100
        ) {
            throw new InvalidArgumentException('Os dados do resultado são inválidos.');
        }

        $sql = "UPDATE partida
                SET pontuacao = :pontuacao,
                    combo_maximo = :combo_maximo,
                    quantidade_perfect = :quantidade_perfect,
                    quantidade_great = :quantidade_great,
                    quantidade_good = :quantidade_good,
                    quantidade_miss = :quantidade_miss,
                    precisao = :precisao,
                    finalizada_em = CURRENT_TIMESTAMP
                WHERE id_partida = :id_partida
                  AND finalizada_em IS NULL";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bindValue(':pontuacao', $pontuacao, PDO::PARAM_INT);
        $stmt->bindValue(':combo_maximo', $comboMaximo, PDO::PARAM_INT);
        $stmt->bindValue(':quantidade_perfect', $quantidadePerfect, PDO::PARAM_INT);
        $stmt->bindValue(':quantidade_great', $quantidadeGreat, PDO::PARAM_INT);
        $stmt->bindValue(':quantidade_good', $quantidadeGood, PDO::PARAM_INT);
        $stmt->bindValue(':quantidade_miss', $quantidadeMiss, PDO::PARAM_INT);
        $stmt->bindValue(':precisao', $precisao);
        $stmt->bindValue(':id_partida', $this->idPartida, PDO::PARAM_INT);

        $stmt->execute();

        if ($stmt->rowCount() === 0) {
            return false;
        }

        $this->pontuacao = $pontuacao;
        $this->comboMaximo = $comboMaximo;
        $this->quantidadePerfect = $quantidadePerfect;
        $this->quantidadeGreat = $quantidadeGreat;
        $this->quantidadeGood = $quantidadeGood;
        $this->quantidadeMiss = $quantidadeMiss;
        $this->precisao = $precisao;
        $this->finalizadaEm = date('Y-m-d H:i:s');

        return true;
    }

    /**
     * Lista o histórico de partidas finalizadas de um usuário.
     *
     * @param int $idUsuario Identificador do usuário.
     * @return array Lista de partidas com informações da música e dificuldade.
     * @throws InvalidArgumentException Se o identificador do usuário for inválido.
     * @throws PDOException Se ocorrer um erro na consulta.
     */
    public function listarHistorico(int $idUsuario): array
    {
        if ($idUsuario <= 0) {
            throw new InvalidArgumentException('Identificador de usuário inválido.');
        }

        $sql = "SELECT
                p.id_partida,
                p.id_chart,
                p.pontuacao,
                p.combo_maximo,
                p.quantidade_perfect,
                p.quantidade_great,
                p.quantidade_good,
                p.quantidade_miss,
                p.precisao,
                p.iniciada_em,
                p.finalizada_em,
                c.dificuldade,
                m.titulo,
                m.artista
            FROM partida p
            INNER JOIN chart c ON p.id_chart = c.id_chart
            INNER JOIN musica m ON c.id_musica = m.id_musica
            WHERE p.id_usuario = :id_usuario
                AND p.finalizada_em IS NOT NULL
            ORDER BY p.finalizada_em DESC";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
