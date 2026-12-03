
<?php

require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../auth/Autenticacao.php';

/**
 * Controla o processo de cadastro de novos usuários.
 */
class CadastroController
{
    /**
     * Processa os dados enviados pelo formulário de cadastro.
     *
     * Valida os campos recebidos, verifica o token CSRF e utiliza
     * o model Usuario para persistir os dados no banco.
     *
     * @return void
     */
    public function cadastrar(): void
    {
        Autenticacao::iniciarSessao();

        // O cadastro somente pode ser realizado por uma requisição POST.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: cadastro.php');
            exit;
        }

        $tokenCSRF = $_POST['token_csrf'] ?? null;

        if (!is_string($tokenCSRF) || !Autenticacao::validarTokenCSRF($tokenCSRF)) {
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'Sua sessão expirou ou a requisição é inválida. Tente novamente.'
            ];

            header('Location: cadastro.php');
            exit;
        }

        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $confirmarSenha = $_POST['confirmar_senha'] ?? '';

        // Valida os campos obrigatórios.
        if ($nome === '' || $email === '' || $senha === '' || $confirmarSenha === '') {
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'Preencha todos os campos.'
            ];

            header('Location: cadastro.php');
            exit;
        }

        if (!is_string($nome) || !is_string($email) || !is_string($senha) || !is_string($confirmarSenha)) {
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'Os dados enviados são inválidos.'
            ];

            header('Location: cadastro.php');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'Informe um endereço de e-mail válido.'
            ];

            header('Location: cadastro.php');
            exit;
        }

        if (strlen($nome) > 100 || strlen($email) > 150) {
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'Nome ou e-mail excede o tamanho permitido.'
            ];

            header('Location: cadastro.php');
            exit;
        }

        if ($senha !== $confirmarSenha) {
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'As senhas informadas não coincidem.'
            ];

            header('Location: cadastro.php');
            exit;
        }

        try {
            $usuario = new Usuario();

            $usuario->setNome($nome);
            $usuario->setEmail($email);
            $usuario->setSenha($senha);

            $usuario->cadastrar();

            $_SESSION['flash'] = [
                'tipo' => 'success',
                'mensagem' => 'Cadastro realizado com sucesso! Você já pode entrar.'
            ];

            header('Location: login.php');
            exit;
        } catch (PDOException $e) {
            // O e-mail possui uma restrição UNIQUE no banco de dados.
            if ($e->getCode() === '23000') {
                $_SESSION['flash'] = [
                    'tipo' => 'danger',
                    'mensagem' => 'Este endereço de e-mail já está cadastrado.'
                ];
            } else {
                $_SESSION['flash'] = [
                    'tipo' => 'danger',
                    'mensagem' => 'Não foi possível realizar o cadastro. Tente novamente.'
                ];
            }

            header('Location: cadastro.php');
            exit;
        }
    }
}
