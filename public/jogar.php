<?php

require_once __DIR__ . '/../auth/Autenticacao.php';
require_once __DIR__ . '/../controllers/PartidaController.php';

Autenticacao::iniciarSessao();

if (!Autenticacao::estaAutenticado()) {
    $_SESSION['flash'] = [
        'tipo' => 'warning',
        'mensagem' => 'Você precisa entrar para jogar.'
    ];

    header('Location: login.php');
    exit;
}

$idPartida = filter_input(INPUT_GET, 'id_partida', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);

if ($idPartida === false || $idPartida === null) {
    $_SESSION['flash'] = [
        'tipo' => 'danger',
        'mensagem' => 'Partida inválida.'
    ];

    header('Location: musicas.php');
    exit;
}

$controller = new PartidaController();
$dadosJogo = $controller->carregarDadosJogo($idPartida);

if ($dadosJogo === null) {
    $_SESSION['flash'] = [
        'tipo' => 'danger',
        'mensagem' => 'Não foi possível carregar esta partida.'
    ];

    header('Location: musicas.php');
    exit;
}

$partida = $dadosJogo['partida'];
$chart = $dadosJogo['chart'];
$musica = $dadosJogo['musica'];
$eventos = $dadosJogo['eventos'];

$tituloPagina = 'Jogando - ' . $musica->getTitulo();

$pistas = [
    ['numero' => 1, 'cor' => 'verde', 'tecla' => 'A'],
    ['numero' => 2, 'cor' => 'vermelho', 'tecla' => 'S'],
    ['numero' => 3, 'cor' => 'amarelo', 'tecla' => 'D'],
    ['numero' => 4, 'cor' => 'azul', 'tecla' => 'J'],
    ['numero' => 5, 'cor' => 'laranja', 'tecla' => 'K']
];

$eventosJson = json_encode(
    $eventos,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

if ($eventosJson === false) {
    $eventosJson = '[]';
}

require_once __DIR__ . '/../views/templates/cabecalho.php';
?>

<div class="container py-4">

    <div class="text-center mb-4">
        <h1 class="fw-bold">
            <?= htmlspecialchars($musica->getTitulo(), ENT_QUOTES, 'UTF-8') ?>
        </h1>

        <p class="text-secondary mb-1">
            <?= htmlspecialchars($musica->getArtista(), ENT_QUOTES, 'UTF-8') ?>
        </p>

        <span class="badge bg-secondary">
            <?= htmlspecialchars(ucfirst($chart->getDificuldade()), ENT_QUOTES, 'UTF-8') ?>
        </span>
    </div>


    <div class="painel-jogo">

        <div class="pistas-container" id="pistas-container">

            <?php foreach ($pistas as $pista): ?>
                <div
                    class="pista pista-<?= htmlspecialchars($pista['cor'], ENT_QUOTES, 'UTF-8') ?>"
                    data-pista="<?= $pista['numero'] ?>">
                    <div class="linha-execucao"></div>

                    <div class="tecla">
                        <?= htmlspecialchars($pista['tecla'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </div>
            <?php endforeach; ?>

        </div>

        <div class="text-center mt-4">
            <audio
                id="audio-musica"
                controls
                preload="metadata"
                class="w-100"
                src="uploads/musicas/<?= htmlspecialchars($musica->getArquivoAudio(), ENT_QUOTES, 'UTF-8') ?>">
                Seu navegador não suporta a reprodução de áudio.
            </audio>
        </div>

    </div>


    <div class="text-center mt-4">
        <a href="musicas.php" class="btn btn-outline-light">
            Sair da partida
        </a>
    </div>

</div>

<?php
$tokenCSRF = Autenticacao::gerarTokenCSRF();
?>

<script>
    window.dadosJogo = {
        idPartida: <?= (int) $partida->getIdPartida() ?>,
        tokenCSRF: <?= json_encode($tokenCSRF) ?>,
        bpm: <?= json_encode($chart->getBpm()) ?>,
        offsetMs: <?= (int) $chart->getOffsetMs() ?>,
        duracaoMs: <?= (int) $musica->getDuracaoMs() ?>,
        eventos: <?= $eventosJson ?>
    };
</script>

<script src="js/jogo.js"></script>

<?php require_once __DIR__ . '/../views/templates/rodape.php'; ?>