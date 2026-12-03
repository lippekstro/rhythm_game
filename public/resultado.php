<?php

require_once __DIR__ . '/../auth/Autenticacao.php';
require_once __DIR__ . '/../controllers/PartidaController.php';

Autenticacao::iniciarSessao();

// Somente usuários autenticados podem acessar os resultados.
if (!Autenticacao::estaAutenticado()) {
    header('Location: login.php');
    exit;
}

// Valida o identificador recebido pela URL.
$idPartida = filter_input(INPUT_GET, 'id_partida', FILTER_VALIDATE_INT);

if ($idPartida === false || $idPartida === null || $idPartida <= 0) {
    $_SESSION['flash'] = [
        'tipo' => 'warning',
        'mensagem' => 'Partida não encontrada.'
    ];

    header('Location: musicas.php');
    exit;
}

// Carrega os dados da partida finalizada.
$controller = new PartidaController();
$dadosResultado = $controller->carregarResultado($idPartida);

if ($dadosResultado === null) {
    $_SESSION['flash'] = [
        'tipo' => 'warning',
        'mensagem' => 'Não foi possível carregar o resultado desta partida.'
    ];

    header('Location: musicas.php');
    exit;
}

$partida = $dadosResultado['partida'];
$chart = $dadosResultado['chart'];
$musica = $dadosResultado['musica'];

// Formata a dificuldade para apresentação.
$dificuldades = [
    'facil' => 'Fácil',
    'normal' => 'Normal',
    'dificil' => 'Difícil',
    'expert' => 'Expert'
];

$nomeDificuldade = $dificuldades[$chart->getDificuldade()] ?? 'Desconhecida';

require_once __DIR__ . '/../views/templates/cabecalho.php';

?>

<div class="container py-5">

    <div class="text-center mb-5">
        <span class="text-uppercase text-secondary fw-bold">Partida finalizada</span>
        <h1 class="display-4 fw-bold mt-2">Seu resultado</h1>
        <p class="text-secondary">
            Confira seu desempenho nesta música.
        </p>
    </div>

    <!-- Informações da música -->
    <div class="card bg-dark border-secondary mb-4">
        <div class="card-body text-center py-4">
            <h2 class="h3 fw-bold mb-1">
                <?= htmlspecialchars($musica->getTitulo(), ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <p class="text-secondary mb-3">
                <?= htmlspecialchars($musica->getArtista(), ENT_QUOTES, 'UTF-8') ?>
            </p>

            <span class="badge bg-primary fs-6">
                <?= htmlspecialchars($nomeDificuldade, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
    </div>

    <!-- Pontuação e precisão -->
    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="card bg-dark border-secondary h-100">
                <div class="card-body text-center py-4">
                    <p class="text-secondary text-uppercase fw-bold mb-2">
                        Pontuação
                    </p>

                    <div class="display-4 fw-bold text-warning">
                        <?= number_format($partida->getPontuacao(), 0, ',', '.') ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card bg-dark border-secondary h-100">
                <div class="card-body text-center py-4">
                    <p class="text-secondary text-uppercase fw-bold mb-2">
                        Precisão
                    </p>

                    <div class="display-4 fw-bold text-success">
                        <?= number_format($partida->getPrecisao(), 2, ',', '.') ?>%
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Combo máximo -->
    <div class="card bg-dark border-secondary mb-4">
        <div class="card-body text-center py-4">
            <p class="text-secondary text-uppercase fw-bold mb-2">
                Combo máximo
            </p>

            <div class="display-5 fw-bold">
                <?= number_format($partida->getComboMaximo(), 0, ',', '.') ?>
            </div>
        </div>
    </div>

    <!-- Julgamentos -->
    <div class="card bg-dark border-secondary mb-4">
        <div class="card-body p-4">

            <h2 class="h5 fw-bold text-center mb-4">
                Julgamentos
            </h2>

            <div class="row g-3 text-center">

                <div class="col-6 col-md-3">
                    <div class="border border-success rounded p-3 h-100">
                        <div class="h2 fw-bold text-success">
                            <?= $partida->getQuantidadePerfect() ?>
                        </div>
                        <span class="text-secondary">Perfect</span>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="border border-primary rounded p-3 h-100">
                        <div class="h2 fw-bold text-primary">
                            <?= $partida->getQuantidadeGreat() ?>
                        </div>
                        <span class="text-secondary">Great</span>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="border border-warning rounded p-3 h-100">
                        <div class="h2 fw-bold text-warning">
                            <?= $partida->getQuantidadeGood() ?>
                        </div>
                        <span class="text-secondary">Good</span>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="border border-danger rounded p-3 h-100">
                        <div class="h2 fw-bold text-danger">
                            <?= $partida->getQuantidadeMiss() ?>
                        </div>
                        <span class="text-secondary">Miss</span>
                    </div>
                </div>

            </div>

        </div>
    </div>

    <!-- Navegação -->
    <div class="d-flex flex-column flex-sm-row justify-content-center gap-3 mt-5">

        <a
            href="preparar.php?id_chart=<?= $chart->getIdChart() ?>"
            class="btn btn-primary btn-lg">
            <i class="bi bi-arrow-repeat"></i>
            Jogar novamente
        </a>

        <a href="musicas.php" class="btn btn-outline-light btn-lg">
            Voltar ao catálogo
        </a>

    </div>

</div>

<?php require_once __DIR__ . '/../views/templates/rodape.php'; ?>