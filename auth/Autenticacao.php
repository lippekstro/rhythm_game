<?php

require_once __DIR__ . '/../models/Usuario.php';

/**
 * Gerencia a autenticação dos usuários e os dados da sessão.
 */
class Autenticacao
{
    /**
     * Inicia a sessão e configura os parâmetros básicos de segurança.
     *
     * A sessão só é iniciada uma vez durante a requisição.
     *
     * @return void
     * @throws RuntimeException Caso não seja possível iniciar a sessão.
     */
    public static function iniciarSessao(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (headers_sent()) {
            throw new RuntimeException('Não foi possível iniciar a sessão.');
        }

        $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        ini_set('session.use_strict_mode', '1');

        if (!session_start()) {
            throw new RuntimeException('Não foi possível iniciar a sessão.');
        }

        self::gerarTokenCSRF();
    }

    /**
     * Verifica se existe um usuário autenticado na sessão.
     *
     * @return bool True se o usuário estiver autenticado.
     */
    public static function estaAutenticado(): bool
    {
        self::iniciarSessao();

        return isset($_SESSION['id_usuario']);
    }

    /**
     * Recupera o ID do usuário autenticado.
     *
     * @return int|null ID do usuário ou null caso não esteja autenticado.
     */
    public static function obterIdUsuario(): ?int
    {
        self::iniciarSessao();

        return isset($_SESSION['id_usuario'])
            ? (int) $_SESSION['id_usuario']
            : null;
    }

    /**
     * Gera um token CSRF para proteger os formulários.
     *
     * Se já existir um token na sessão, ele será reutilizado.
     *
     * @return string Token CSRF.
     * @throws Exception Caso não seja possível gerar bytes aleatórios.
     */
    public static function gerarTokenCSRF(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            self::iniciarSessao();
        }

        if (empty($_SESSION['token_csrf'])) {
            $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['token_csrf'];
    }

    /**
     * Valida um token CSRF recebido em uma requisição.
     *
     * @param string|null $token Token recebido pelo formulário.
     * @return bool True se o token for válido.
     */
    public static function validarTokenCSRF(?string $token): bool
    {
        self::iniciarSessao();

        if ($token === null || !isset($_SESSION['token_csrf'])) {
            return false;
        }

        return hash_equals($_SESSION['token_csrf'], $token);
    }

    /**
     * Registra os dados do usuário autenticado na sessão.
     *
     * Regenera o identificador da sessão para reduzir o risco
     * de session fixation após a autenticação.
     *
     * @param Usuario $usuario Usuário autenticado.
     * @return void
     * @throws InvalidArgumentException Caso os dados do usuário sejam inválidos.
     * @throws RuntimeException Caso não seja possível regenerar a sessão.
     * @throws Exception Caso não seja possível gerar o token CSRF.
     */
    public static function login(Usuario $usuario): void
    {
        self::iniciarSessao();

        $idUsuario = $usuario->getIdUsuario();
        $nomeUsuario = $usuario->getNome();
        $tipoUsuario = $usuario->getTipoUsuario();

        if ($idUsuario === null || $idUsuario <= 0 || $nomeUsuario === null) {
            throw new InvalidArgumentException('Os dados do usuário são inválidos.');
        }

        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Não foi possível renovar a sessão.');
        }

        $_SESSION['id_usuario'] = $idUsuario;
        $_SESSION['nome_usuario'] = $nomeUsuario;
        $_SESSION['tipo_usuario'] = $tipoUsuario ?? 'jogador';

        unset($_SESSION['token_csrf']);

        self::gerarTokenCSRF();
    }

    /**
     * Encerra a autenticação e remove os dados do usuário da sessão.
     *
     * A sessão anônima é mantida para permitir mensagens temporárias
     * e a geração de um novo token CSRF após o logout.
     *
     * @return void
     * @throws RuntimeException Caso não seja possível regenerar a sessão.
     * @throws Exception Caso não seja possível gerar o token CSRF.
     */
    public static function logout(): void
    {
        self::iniciarSessao();

        $_SESSION = [];

        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Não foi possível encerrar a sessão.');
        }

        self::gerarTokenCSRF();
    }

    /**
     * Verifica se o usuário autenticado possui perfil de administrador.
     *
     * @return bool True se o usuário for administrador.
     */
    public static function ehAdministrador(): bool
    {
        self::iniciarSessao();

        return isset($_SESSION['tipo_usuario'])
            && $_SESSION['tipo_usuario'] === 'administrador';
    }
}
