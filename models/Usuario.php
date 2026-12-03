
<?php

require_once __DIR__ . '/../config/conexao.php';

/**
 * Representa e gerencia os dados de um usuário.
 */
class Usuario
{
    private PDO $conexao;

    private ?int $idUsuario = null;
    private ?string $nome = null;
    private ?string $email = null;
    private ?string $senha = null;
    private ?string $tipoUsuario = null;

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
     * Define o nome do usuário.
     *
     * @param string $nome Nome do usuário.
     * @return void
     */
    public function setNome(string $nome): void
    {
        $this->nome = $nome;
    }

    /**
     * Define o e-mail do usuário.
     *
     * @param string $email E-mail do usuário.
     * @return void
     */
    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    /**
     * Define a senha do usuário.
     *
     * @param string $senha Senha em texto puro.
     * @return void
     */
    public function setSenha(string $senha): void
    {
        $this->senha = $senha;
    }

    /**
     * Retorna o ID do usuário.
     *
     * @return int|null ID do usuário.
     */
    public function getIdUsuario(): ?int
    {
        return $this->idUsuario;
    }

    /**
     * Retorna o nome do usuário.
     *
     * @return string|null Nome do usuário.
     */
    public function getNome(): ?string
    {
        return $this->nome;
    }

    /**
     * Retorna o e-mail do usuário.
     *
     * @return string|null E-mail do usuário.
     */
    public function getEmail(): ?string
    {
        return $this->email;
    }

    /**
     * Retorna o tipo de usuário.
     *
     * @return string|null Tipo do usuário.
     */
    public function getTipoUsuario(): ?string
    {
        return $this->tipoUsuario;
    }

    /**
     * Cadastra o usuário no banco de dados.
     *
     * @return int ID do usuário cadastrado.
     * @throws InvalidArgumentException Caso os dados obrigatórios não estejam definidos.
     * @throws RuntimeException Caso não seja possível gerar o hash da senha.
     * @throws PDOException Caso ocorra um erro na inserção.
     */
    public function cadastrar(): int
    {
        if ($this->nome === null || $this->email === null || $this->senha === null) {
            throw new InvalidArgumentException('Os dados do usuário não foram preenchidos.');
        }

        $senhaHash = password_hash($this->senha, PASSWORD_DEFAULT);

        if ($senhaHash === false) {
            throw new RuntimeException('Não foi possível proteger a senha.');
        }

        $sql = "INSERT INTO usuario (nome, email, senha)
                VALUES (:nome, :email, :senha)";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bindValue(':nome', $this->nome, PDO::PARAM_STR);
        $stmt->bindValue(':email', $this->email, PDO::PARAM_STR);
        $stmt->bindValue(':senha', $senhaHash, PDO::PARAM_STR);

        $stmt->execute();

        $this->idUsuario = (int) $this->conexao->lastInsertId();
        $this->senha = $senhaHash;

        return $this->idUsuario;
    }

    /**
     * Busca um usuário pelo e-mail definido no objeto.
     *
     * Se encontrado, preenche as propriedades com os dados retornados.
     *
     * @return bool True se o usuário foi encontrado; false caso contrário.
     */
    public function buscarPorEmail(): bool
    {
        if ($this->email === null) {
            throw new InvalidArgumentException('O e-mail não foi definido.');
        }

        $sql = "SELECT id_usuario, nome, email, senha, tipo_usuario
                FROM usuario
                WHERE email = :email
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bindValue(':email', $this->email, PDO::PARAM_STR);
        $stmt->execute();

        $dados = $stmt->fetch();

        if ($dados === false) {
            return false;
        }

        $this->idUsuario = (int) $dados['id_usuario'];
        $this->nome = $dados['nome'];
        $this->email = $dados['email'];
        $this->senha = $dados['senha'];
        $this->tipoUsuario = $dados['tipo_usuario'];

        return true;
    }

    /**
     * Busca um usuário pelo ID definido no objeto.
     *
     * Se encontrado, preenche as propriedades com os dados retornados.
     *
     * @return bool True se o usuário foi encontrado; false caso contrário.
     */
    public function buscarPorId(): bool
    {
        if ($this->idUsuario === null) {
            throw new InvalidArgumentException('O ID do usuário não foi definido.');
        }

        $sql = "SELECT id_usuario, nome, email, tipo_usuario
                FROM usuario
                WHERE id_usuario = :id_usuario
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bindValue(':id_usuario', $this->idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        $dados = $stmt->fetch();

        if ($dados === false) {
            return false;
        }

        $this->nome = $dados['nome'];
        $this->email = $dados['email'];
        $this->tipoUsuario = $dados['tipo_usuario'];

        return true;
    }

    /**
     * Verifica se uma senha corresponde ao hash armazenado.
     *
     * @param string $senha Senha informada pelo usuário.
     * @return bool True se a senha for válida; false caso contrário.
     */
    public function verificarSenha(string $senha): bool
    {
        return $this->senha !== null && password_verify($senha, $this->senha);
    }
}
