<?php

require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../auth/Autenticacao.php';

/**
 * Controla o processo de autenticação dos usuários.
 */
class LoginController
{
    /**
     * Processa os dados enviados pelo formulário de login.
     *
     * Localiza o usuário pelo e-mail, verifica sua senha
     * e inicia a sessão de autenticação.
     *
     * @return void
     */
    public function entrar(): void
    {
        Autenticacao::iniciarSessao();

        // O login somente pode ser realizado por uma requisição POST.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: login.php');
            exit;
        }

        $tokenCSRF = $_POST['token_csrf'] ?? null;

        if (!is_string($tokenCSRF) || !Autenticacao::validarTokenCSRF($tokenCSRF)) {
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'Sua sessão expirou ou a requisição é inválida. Tente novamente.'
            ];

            header('Location: login.php');
            exit;
        }

        $email = $_POST['email'] ?? '';
        $senha = $_POST['senha'] ?? '';

        if (!is_string($email) || !is_string($senha)) {
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'Os dados informados são inválidos.'
            ];

            header('Location: login.php');
            exit;
        }

        $email = trim($email);

        if ($email === '' || $senha === '') {
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'Informe seu e-mail e sua senha.'
            ];

            header('Location: login.php');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'E-mail ou senha incorretos.'
            ];

            header('Location: login.php');
            exit;
        }

        try {
            $usuario = new Usuario();

            $usuario->setEmail($email);

            // Busca o usuário e verifica a senha informada.
            if (!$usuario->buscarPorEmail() || !$usuario->verificarSenha($senha)) {
                $_SESSION['flash'] = [
                    'tipo' => 'danger',
                    'mensagem' => 'E-mail ou senha incorretos.'
                ];

                header('Location: login.php');
                exit;
            }

            // Registra os dados do usuário na sessão.
            Autenticacao::login($usuario);

            $_SESSION['flash'] = [
                'tipo' => 'success',
                'mensagem' => 'Login realizado com sucesso!'
            ];

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'Não foi possível realizar o login. Tente novamente.'
            ];

            header('Location: login.php');
            exit;
        }
    }
}
