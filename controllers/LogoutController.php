<?php

require_once __DIR__ . '/../auth/Autenticacao.php';

/**
 * Controla o encerramento da sessão de autenticação.
 */
class LogoutController
{
    /**
     * Encerra a autenticação do usuário.
     *
     * Valida o método da requisição e o token CSRF antes
     * de solicitar à classe Autenticacao o encerramento da sessão.
     *
     * @return void
     */
    public function sair(): void
    {
        Autenticacao::iniciarSessao();

        // O logout somente pode ser realizado por uma requisição POST.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ../public/index.php');
            exit;
        }

        $tokenCSRF = $_POST['token_csrf'] ?? null;

        if (!is_string($tokenCSRF) || !Autenticacao::validarTokenCSRF($tokenCSRF)) {
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'Sua sessão expirou ou a requisição é inválida.'
            ];

            header('Location: ../public/index.php');
            exit;
        }

        Autenticacao::logout();

        $_SESSION['flash'] = [
            'tipo' => 'success',
            'mensagem' => 'Você saiu da sua conta com sucesso.'
        ];

        header('Location: ../public/index.php');
        exit;
    }
}
