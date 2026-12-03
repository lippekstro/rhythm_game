<?php

require_once __DIR__ . '/../auth/Autenticacao.php';
require_once __DIR__ . '/../controllers/PartidaController.php';

// Inicia a sessão antes de acessar os dados de autenticação.
Autenticacao::iniciarSessao();

// Somente usuários autenticados podem iniciar partidas.
if (!Autenticacao::estaAutenticado()) {
    header('Location: login.php');
    exit;
}

$controller = new PartidaController();

// Verifica se o formulário foi enviado.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $idChart = filter_input(INPUT_POST, 'id_chart', FILTER_VALIDATE_INT);

    // Valida o token CSRF antes de iniciar a partida.
    if (!Autenticacao::validarTokenCSRF($_POST['token_csrf'] ?? null)) {
        $_SESSION['flash'] = [
            'tipo' => 'danger',
            'mensagem' => 'Solicitação inválida. Tente novamente.'
        ];

        header('Location: musicas.php');
        exit;
    }

    if ($idChart === false || $idChart === null || $idChart <= 0) {
        $_SESSION['flash'] = [
            'tipo' => 'danger',
            'mensagem' => 'Chart inválido.'
        ];

        header('Location: musicas.php');
        exit;
    }

    // O Controller valida novamente o chart e a música antes de criar a partida.
    $idPartida = $controller->iniciar($idChart);

    if ($idPartida !== null) {
        header('Location: jogar.php?id_partida=' . $idPartida);
        exit;
    }

    $_SESSION['flash'] = [
        'tipo' => 'danger',
        'mensagem' => 'Não foi possível iniciar a partida. Tente novamente.'
    ];

    header('Location: preparar.php?id_chart=' . $idChart);
    exit;
}

// Obtém o ID do chart enviado pela URL.
$idChart = filter_input(INPUT_GET, 'id_chart', FILTER_VALIDATE_INT);

if ($idChart === false || $idChart === null || $idChart <= 0) {
    $_SESSION['flash'] = [
        'tipo' => 'danger',
        'mensagem' => 'Chart inválido ou não informado.'
    ];

    header('Location: musicas.php');
    exit;
}

// Busca os dados e valida se o chart pode ser utilizado.
$dados = $controller->preparar($idChart);

if ($dados === null) {
    $_SESSION['flash'] = [
        'tipo' => 'danger',
        'mensagem' => 'Essa música ou dificuldade não está disponível.'
    ];

    header('Location: musicas.php');
    exit;
}

// Dados para apresentação.
$tituloPagina = 'Preparar partida';

$dificuldades = [
    'facil' => 'Fácil',
    'normal' => 'Normal',
    'dificil' => 'Difícil',
    'expert' => 'Expert'
];

$duracaoMs = $dados['musica']['duracao_ms'];
$minutos = floor($duracaoMs / 60000);
$segundos = floor(($duracaoMs % 60000) / 1000);

$duracaoFormatada = sprintf('%02d:%02d', $minutos, $segundos);

require_once __DIR__ . '/../views/templates/cabecalho.php';
require_once __DIR__ . '/../views/templates/mensagem.php';

?>

<div class="container py-5">

    <div class="row justify-content-center">
        <div class="col-lg-7">

            <div class="card bg-dark text-white border-secondary shadow">

                <div class="card-body p-4 p-md-5">

                    <div class="text-center mb-4">
                        <span class="badge bg-primary mb-3">
                            PREPARAÇÃO
                        </span>

                        <h1 class="h2 fw-bold">
                            <?= htmlspecialchars($dados['musica']['titulo'], ENT_QUOTES, 'UTF-8') ?>
                        </h1>

                        <p class="text-secondary mb-0">
                            <?= htmlspecialchars($dados['musica']['artista'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>

                    <hr class="border-secondary">

                    <div class="row text-center g-3 my-4">

                        <div class="col-6">
                            <div class="bg-black bg-opacity-25 rounded p-3">
                                <small class="text-secondary d-block mb-1">
                                    Dificuldade
                                </small>

                                <strong class="fs-5">
                                    <?= htmlspecialchars(
                                        $dificuldades[$dados['dificuldade']] ?? 'Indefinida',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="bg-black bg-opacity-25 rounded p-3">
                                <small class="text-secondary d-block mb-1">
                                    Duração
                                </small>

                                <strong class="fs-5">
                                    <?= $duracaoFormatada ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="bg-black bg-opacity-25 rounded p-3">
                                <small class="text-secondary d-block mb-1">
                                    BPM
                                </small>

                                <strong class="fs-5">
                                    <?= $dados['bpm'] !== null
                                        ? htmlspecialchars((string) $dados['bpm'], ENT_QUOTES, 'UTF-8')
                                        : 'Não informado' ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="bg-black bg-opacity-25 rounded p-3">
                                <small class="text-secondary d-block mb-1">
                                    Pistas
                                </small>

                                <strong class="fs-5">
                                    5
                                </strong>
                            </div>
                        </div>

                    </div>

                    <div class="text-center mt-4">

                        <p class="text-secondary mb-4">
                            Prepare-se para acompanhar o ritmo e alcançar a maior pontuação possível!
                        </p>

                        <form method="POST" action="preparar.php">

                            <input
                                type="hidden"
                                name="id_chart"
                                value="<?= (int) $dados['id_chart'] ?>">

                            <input
                                type="hidden"
                                name="token_csrf"
                                value="<?= htmlspecialchars(
                                            Autenticacao::gerarTokenCSRF(),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>">

                            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                                <i class="bi bi-play-fill"></i>
                                Iniciar partida
                            </button>

                        </form>

                        <a href="musicas.php" class="btn btn-outline-light w-100">
                            Voltar ao catálogo
                        </a>

                    </div>

                </div>

            </div>

        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../views/templates/rodape.php'; ?>