<?php

/**
 * Gerencia a conexão com o banco de dados.
 */
class Conexao
{
    /**
     * Cria e retorna uma conexão PDO com o banco de dados.
     *
     * Lê as configurações do arquivo .env e configura o PDO
     * para utilizar exceções, resultados associativos e prepared statements nativos.
     *
     * @return PDO Conexão com o banco de dados.
     * @throws RuntimeException Se o arquivo .env não puder ser lido ou estiver incompleto.
     * @throws PDOException Se ocorrer um erro ao estabelecer a conexão.
     */
    public static function conectar(): PDO
    {
        // Lê as informações de configuração do arquivo .env
        $caminhoEnv = __DIR__ . "/../.env";
        $env = parse_ini_file($caminhoEnv);

        // Verifica se o arquivo foi lido corretamente
        if ($env === false) {
            throw new RuntimeException(
                "Não foi possível ler o arquivo .env."
            );
        }

        // Verifica se todas as configurações necessárias estão presentes
        $configuracoes = ["DB_HOST", "DB_NAME", "DB_USER", "DB_PASS"];

        foreach ($configuracoes as $configuracao) {
            if (!array_key_exists($configuracao, $env)) {
                throw new RuntimeException(
                    "A configuração " . $configuracao . " não foi encontrada no arquivo .env."
                );
            }
        }

        // Obtém as configurações de conexão
        $host = $env["DB_HOST"];
        $db = $env["DB_NAME"];
        $user = $env["DB_USER"];
        $pass = $env["DB_PASS"];

        // Monta a string de conexão com o MySQL usando UTF-8
        $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";

        // Cria e retorna a conexão com o banco de dados
        return new PDO($dsn, $user, $pass, [
            // Lança exceções quando ocorre um erro
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            // Retorna os resultados como arrays associativos por padrão
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            // Utiliza prepared statements nativos
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
    }
}