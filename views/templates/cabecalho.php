<?php

require_once __DIR__ . '/../../auth/Autenticacao.php';

$tituloPagina = $tituloPagina ?? 'Rhythm Game';

// Verifica o estado da autenticação.
$estaAutenticado = Autenticacao::estaAutenticado();
$nomeUsuario = $_SESSION['nome_usuario'] ?? '';
$ehAdministrador = $estaAutenticado && Autenticacao::ehAdministrador();

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?> | Rhythm Game</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- CSS personalizado -->
    <link rel="stylesheet" href="css/estilo.css">
</head>

<body>

    <header>
        <nav class="navbar navbar-expand-lg navbar-dark navbar-principal">
            <div class="container">

                <a class="navbar-brand fw-bold" href="index.php">
                    <span class="marca-destaque">RHYTHM</span> GAME
                </a>

                <button
                    class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#menuPrincipal"
                    aria-controls="menuPrincipal"
                    aria-expanded="false"
                    aria-label="Alternar navegação">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="menuPrincipal">

                    <div class="navbar-nav ms-auto align-items-lg-center">

                        <a class="nav-link" href="index.php">
                            Início
                        </a>

                        <?php if ($estaAutenticado): ?>

                            <span class="navbar-text mx-lg-3">
                                Olá, <?= htmlspecialchars($nomeUsuario, ENT_QUOTES, 'UTF-8') ?>!
                            </span>

                            <a class="nav-link" href="musicas.php">
                                Musicas
                            </a>

                            <a class="nav-link" href="historico.php">
                                Histórico
                            </a>

                            <?php if ($ehAdministrador): ?>
                                <a class="nav-link" href="editor.php">
                                    Editor de Charts
                                </a>

                                 <a class="nav-link" href="autocharter.php">
                                    Autocharter
                                </a>
                            <?php endif; ?>

                            <form action="index.php" method="POST" class="d-inline">
                                <input type="hidden" name="acao" value="logout">

                                <input
                                    type="hidden"
                                    name="token_csrf"
                                    value="<?= htmlspecialchars(Autenticacao::gerarTokenCSRF(), ENT_QUOTES, 'UTF-8') ?>">

                                <button type="submit" class="btn btn-link nav-link">
                                    Sair
                                </button>
                            </form>

                        <?php else: ?>

                            <a class="nav-link" href="cadastro.php">
                                Cadastro
                            </a>

                            <a class="nav-link" href="login.php">
                                Login
                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            </div>
        </nav>
    </header>

    <main class="flex-grow-1">