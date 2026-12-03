<?php

require_once __DIR__ . '/../auth/Autenticacao.php';
require_once __DIR__ . '/../controllers/MusicaController.php';

Autenticacao::iniciarSessao();

// O catálogo exige autenticação.
if (!Autenticacao::estaAutenticado()) {
    $_SESSION['flash'] = [
        'tipo' => 'warning',
        'mensagem' => 'Entre na sua conta para acessar o catálogo de músicas.'
    ];

    header('Location: login.php');
    exit;
}

$controller = new MusicaController();
$musicas = $controller->listar();

$tituloPagina = 'Catálogo de músicas';

require_once __DIR__ . '/../views/templates/cabecalho.php';
require_once __DIR__ . '/../views/templates/mensagem.php';

?>

<div class="container py-5">

    <div class="mb-5">
        <h1 class="fw-bold">Catálogo de músicas</h1>
        <p class="text-secondary">
            Escolha uma música e prepare-se para dominar o ritmo.
        </p>
    </div>

    <?php if (empty($musicas)): ?>

        <div class="text-center py-5">
            <h4>Nenhuma música disponível</h4>
            <p class="text-secondary">
                Volte mais tarde para conferir as novidades.
            </p>
        </div>

    <?php else: ?>

        <div class="row g-4">

            <?php foreach ($musicas as $musica): ?>

                <?php
                $duracao = (int) $musica['duracao_ms'];
                $minutos = intdiv($duracao, 60000);
                $segundos = intdiv($duracao % 60000, 1000);

                $dificuldades = [
                    'facil' => 'Fácil',
                    'normal' => 'Normal',
                    'dificil' => 'Difícil',
                    'expert' => 'Expert'
                ];
                ?>

                <div class="col-12 col-md-6 col-lg-4">

                    <div class="card h-100 bg-dark text-light border-secondary">

                        <div class="card-body d-flex flex-column">

                            <h5 class="card-title fw-bold">
                                <?= htmlspecialchars($musica['titulo'], ENT_QUOTES, 'UTF-8') ?>
                            </h5>

                            <p class="card-text text-secondary">
                                <?= htmlspecialchars($musica['artista'], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <div class="mt-auto">

                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-secondary">
                                        <i class="bi bi-clock"></i>
                                        <?= sprintf('%d:%02d', $minutos, $segundos) ?>
                                    </span>

                                    <?php if (!empty($musica['charts'])): ?>
                                        <span class="badge bg-success">
                                            Disponível
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">
                                            Em breve
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <hr class="border-secondary">

                                <h6 class="fw-bold mb-3">Dificuldades</h6>

                                <?php if (!empty($musica['charts'])): ?>

                                    <div class="d-flex flex-wrap gap-2">

                                        <?php foreach ($musica['charts'] as $chart): ?>

                                            <a
                                                href="preparar.php?id_chart=<?= (int) $chart['id_chart'] ?>"
                                                class="btn btn-outline-light btn-sm">
                                                <?= htmlspecialchars(
                                                    $dificuldades[$chart['dificuldade']] ?? 'Indefinida',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </a>

                                        <?php endforeach; ?>

                                    </div>

                                <?php else: ?>

                                    <p class="text-secondary small mb-0">
                                        Nenhuma dificuldade disponível no momento.
                                    </p>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../views/templates/rodape.php'; ?>