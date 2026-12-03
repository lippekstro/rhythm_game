<?php

require_once __DIR__ . '/../auth/Autenticacao.php';
require_once __DIR__ . '/../controllers/CadastroController.php';

// Inicializa a sessão.
Autenticacao::iniciarSessao();

// Processa o cadastro quando o formulário é enviado.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new CadastroController();
    $controller->cadastrar();
}

// Prepara os dados necessários para a apresentação.
$tituloPagina = 'Criar conta';
$tokenCSRF = Autenticacao::gerarTokenCSRF();

$mensagemFlash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

require_once __DIR__ . '/../views/templates/cabecalho.php';
require_once __DIR__ . '/../views/templates/mensagem.php';
?>

<div class="row justify-content-center m-3">
    <div class="col-md-6 col-lg-5">

        <div class="card bg-dark text-light border-secondary shadow">
            <div class="card-body p-4">

                <h1 class="h3 text-center mb-4">Criar conta</h1>

                <form action="cadastro.php" method="POST">

                    <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCSRF, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="mb-3">
                        <label for="nome" class="form-label">Nome</label>
                        <input
                            type="text"
                            class="form-control"
                            id="nome"
                            name="nome"
                            maxlength="100"
                            autocomplete="name"
                            required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            maxlength="150"
                            autocomplete="email"
                            required>
                    </div>

                    <div class="mb-3">
                        <label for="senha" class="form-label">Senha</label>
                        <input
                            type="password"
                            class="form-control"
                            id="senha"
                            name="senha"
                            autocomplete="new-password"
                            required>
                    </div>

                    <div class="mb-4">
                        <label for="confirmar_senha" class="form-label">Confirmar senha</label>
                        <input
                            type="password"
                            class="form-control"
                            id="confirmar_senha"
                            name="confirmar_senha"
                            autocomplete="new-password"
                            required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        Criar conta
                    </button>

                </form>

                <p class="text-center mt-4 mb-0">
                    Já possui uma conta?
                    <a href="login.php">Faça login</a>
                </p>

            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../views/templates/rodape.php'; ?>