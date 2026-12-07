
<?php

require_once __DIR__ . '/../config/conexao.php';

/**
 * Representa e gerencia os dados de uma música.
 */
class Musica
{
    private PDO $conexao;

    private ?int $idMusica = null;
    private ?string $titulo = null;
    private ?string $artista = null;
    private ?string $arquivoAudio = null;
    private ?int $duracaoMs = null;
    private bool $ativo = true;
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
     * Define o título da música.
     *
     * @param string $titulo Título da música.
     * @return void
     */
    public function setTitulo(string $titulo): void
    {
        $this->titulo = $titulo;
    }

    /**
     * Define o artista da música.
     *
     * @param string $artista Nome do artista.
     * @return void
     */
    public function setArtista(string $artista): void
    {
        $this->artista = $artista;
    }

    /**
     * Define o caminho do arquivo de áudio.
     *
     * @param string $arquivoAudio Caminho do arquivo.
     * @return void
     */
    public function setArquivoAudio(string $arquivoAudio): void
    {
        $this->arquivoAudio = $arquivoAudio;
    }

    /**
     * Define a duração da música.
     *
     * @param int $duracaoMs Duração em milissegundos.
     * @return void
     */
    public function setDuracaoMs(int $duracaoMs): void
    {
        $this->duracaoMs = $duracaoMs;
    }

    /**
     * Define a disponibilidade da música.
     *
     * @param bool $ativo True para disponível; false para indisponível.
     * @return void
     */
    public function setAtivo(bool $ativo): void
    {
        $this->ativo = $ativo;
    }

    /**
     * Define o ID da música.
     *
     * @param int $idMusica Identificador da música.
     * @return void
     */
    public function setIdMusica(int $idMusica): void
    {
        $this->idMusica = $idMusica;
    }

    /**
     * Retorna o ID da música.
     *
     * @return int|null Identificador da música.
     */
    public function getIdMusica(): ?int
    {
        return $this->idMusica;
    }

    /**
     * Retorna o título da música.
     *
     * @return string|null Título da música.
     */
    public function getTitulo(): ?string
    {
        return $this->titulo;
    }

    /**
     * Retorna o artista da música.
     *
     * @return string|null Nome do artista.
     */
    public function getArtista(): ?string
    {
        return $this->artista;
    }

    /**
     * Retorna o caminho do arquivo de áudio.
     *
     * @return string|null Caminho do arquivo.
     */
    public function getArquivoAudio(): ?string
    {
        return $this->arquivoAudio;
    }

    /**
     * Retorna a duração da música.
     *
     * @return int|null Duração em milissegundos.
     */
    public function getDuracaoMs(): ?int
    {
        return $this->duracaoMs;
    }

    /**
     * Retorna a disponibilidade da música.
     *
     * @return bool True se estiver ativa.
     */
    public function getAtivo(): bool
    {
        return $this->ativo;
    }

    /**
     * Retorna a data de cadastro da música.
     *
     * @return string|null Data de cadastro.
     */
    public function getCriadoEm(): ?string
    {
        return $this->criadoEm;
    }

    /**
     * Cadastra uma música no banco de dados.
     *
     * @return int ID da música cadastrada.
     * @throws InvalidArgumentException Caso os dados obrigatórios não estejam definidos.
     * @throws PDOException Caso ocorra um erro na inserção.
     */
    public function cadastrar(): int
    {
        if (
            $this->titulo === null ||
            $this->artista === null ||
            $this->arquivoAudio === null ||
            $this->duracaoMs === null
        ) {
            throw new InvalidArgumentException('Os dados da música não foram preenchidos.');
        }

        $sql = "INSERT INTO musica (titulo, artista, arquivo_audio, duracao_ms, ativo)
                VALUES (:titulo, :artista, :arquivo_audio, :duracao_ms, :ativo)";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bindValue(':titulo', $this->titulo, PDO::PARAM_STR);
        $stmt->bindValue(':artista', $this->artista, PDO::PARAM_STR);
        $stmt->bindValue(':arquivo_audio', $this->arquivoAudio, PDO::PARAM_STR);
        $stmt->bindValue(':duracao_ms', $this->duracaoMs, PDO::PARAM_INT);
        $stmt->bindValue(':ativo', $this->ativo, PDO::PARAM_BOOL);

        $stmt->execute();

        $this->idMusica = (int) $this->conexao->lastInsertId();

        return $this->idMusica;
    }

    /**
     * Busca uma música pelo ID definido no objeto.
     *
     * Se encontrada, preenche as propriedades com os dados retornados.
     *
     * @return bool True se a música foi encontrada; false caso contrário.
     * @throws InvalidArgumentException Caso o ID não esteja definido.
     * @throws PDOException Caso ocorra um erro na consulta.
     */
    public function buscarPorId(): bool
    {
        if ($this->idMusica === null) {
            throw new InvalidArgumentException('O ID da música não foi definido.');
        }

        $sql = "SELECT id_musica, titulo, artista, arquivo_audio, duracao_ms, ativo, criado_em
                FROM musica
                WHERE id_musica = :id_musica
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bindValue(':id_musica', $this->idMusica, PDO::PARAM_INT);
        $stmt->execute();

        $dados = $stmt->fetch();

        if ($dados === false) {
            return false;
        }

        $this->titulo = $dados['titulo'];
        $this->artista = $dados['artista'];
        $this->arquivoAudio = $dados['arquivo_audio'];
        $this->duracaoMs = (int) $dados['duracao_ms'];
        $this->ativo = (bool) $dados['ativo'];
        $this->criadoEm = $dados['criado_em'];

        return true;
    }

    /**
     * Lista as músicas cadastradas.
     *
     * @param bool $somenteAtivas Define se retorna apenas músicas ativas.
     * @return array Lista de músicas.
     * @throws PDOException Caso ocorra um erro na consulta.
     */
    public function listar(bool $somenteAtivas = true): array
    {
        $sql = "SELECT id_musica, titulo, artista, arquivo_audio, duracao_ms, ativo, criado_em
                FROM musica";

        if ($somenteAtivas) {
            $sql .= " WHERE ativo = :ativo";
        }

        $sql .= " ORDER BY titulo ASC";

        $stmt = $this->conexao->prepare($sql);

        if ($somenteAtivas) {
            $stmt->bindValue(':ativo', true, PDO::PARAM_BOOL);
        }

        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Atualiza os dados da música identificada pelo ID.
     *
     * @return bool True se algum registro foi alterado.
     * @throws InvalidArgumentException Caso os dados obrigatórios não estejam definidos.
     * @throws PDOException Caso ocorra um erro na atualização.
     */
    public function atualizar(): bool
    {
        if (
            $this->idMusica === null ||
            $this->titulo === null ||
            $this->artista === null ||
            $this->arquivoAudio === null ||
            $this->duracaoMs === null
        ) {
            throw new InvalidArgumentException('Os dados da música não foram preenchidos.');
        }

        $sql = "UPDATE musica
                SET titulo = :titulo,
                    artista = :artista,
                    arquivo_audio = :arquivo_audio,
                    duracao_ms = :duracao_ms
                WHERE id_musica = :id_musica";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bindValue(':titulo', $this->titulo, PDO::PARAM_STR);
        $stmt->bindValue(':artista', $this->artista, PDO::PARAM_STR);
        $stmt->bindValue(':arquivo_audio', $this->arquivoAudio, PDO::PARAM_STR);
        $stmt->bindValue(':duracao_ms', $this->duracaoMs, PDO::PARAM_INT);
        $stmt->bindValue(':id_musica', $this->idMusica, PDO::PARAM_INT);

        return $stmt->execute() && $stmt->rowCount() > 0;
    }

    /**
     * Altera a disponibilidade da música.
     *
     * @return bool True se algum registro foi alterado.
     * @throws InvalidArgumentException Caso o ID não esteja definido.
     * @throws PDOException Caso ocorra um erro na atualização.
     */
    public function alterarStatus(): bool
    {
        if ($this->idMusica === null) {
            throw new InvalidArgumentException('O ID da música não foi definido.');
        }

        $sql = "UPDATE musica
                SET ativo = :ativo
                WHERE id_musica = :id_musica";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bindValue(':ativo', $this->ativo, PDO::PARAM_BOOL);
        $stmt->bindValue(':id_musica', $this->idMusica, PDO::PARAM_INT);

        return $stmt->execute() && $stmt->rowCount() > 0;
    }
}
