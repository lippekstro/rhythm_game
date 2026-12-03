<?php

require_once __DIR__ . '/../auth/Autenticacao.php';
require_once __DIR__ . '/../controllers/LoginController.php';

// Inicializa a sessão.
Autenticacao::iniciarSessao();

// Processa o login quando o formulário é enviado.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new LoginController();
    $controller->entrar();
}

// Prepara os dados necessários para a apresentação.
$tituloPagina = 'Entrar';
$tokenCSRF = Autenticacao::gerarTokenCSRF();

require_once __DIR__ . '/../views/templates/cabecalho.php';
require_once __DIR__ . '/../views/templates/mensagem.php';
?>

<div class="row justify-content-center m-3">
    <div class="col-md-6 col-lg-5">

        <div class="card bg-dark text-light border-secondary shadow">
            <div class="card-body p-4">

                <h1 class="h3 text-center mb-4">Entrar</h1>

                <form action="login.php" method="POST">

                    <input
                        type="hidden"
                        name="token_csrf"
                        value="<?= htmlspecialchars($tokenCSRF, ENT_QUOTES, 'UTF-8') ?>">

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

                    <div class="mb-4">
                        <label for="senha" class="form-label">Senha</label>
                        <input
                            type="password"
                            class="form-control"
                            id="senha"
                            name="senha"
                            autocomplete="current-password"
                            required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        Entrar
                    </button>

                </form>

                <p class="text-center mt-4 mb-0">
                    Ainda não possui uma conta?
                    <a href="cadastro.php">Cadastre-se</a>
                </p>

            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../views/templates/rodape.php'; ?>