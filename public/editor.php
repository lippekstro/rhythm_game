<?php

require_once __DIR__ . '/../auth/Autenticacao.php';

// O editor exige autenticação.
if (!Autenticacao::estaAutenticado()) {
    header('Location: login.php');
    exit;
}

// Impede o acesso de usuários que não possuem perfil administrativo.
if (!Autenticacao::ehAdministrador()) {
    http_response_code(403);

    $tituloPagina = 'Acesso negado';

    require_once __DIR__ . '/../views/templates/cabecalho.php';
?>

    <div class="container py-5">
        <div class="alert alert-danger">
            <h4 class="alert-heading">Acesso negado</h4>
            <p class="mb-0">
                Você não possui permissão para acessar o editor de charts.
            </p>
        </div>

        <a href="index.php" class="btn btn-primary">
            Voltar ao início
        </a>
    </div>

<?php
    require_once __DIR__ . '/../views/templates/rodape.php';
    exit;
}

$tituloPagina = 'Editor de Charts';

$tokenCSRF = Autenticacao::gerarTokenCSRF();

require_once __DIR__ . '/../views/templates/cabecalho.php';

?>


<?php

require_once __DIR__ . '/../controllers/EditorController.php';

$editorController = new EditorController();

$musicas = $editorController->listarMusicas();

$idMusica = filter_input(INPUT_GET, 'id_musica', FILTER_VALIDATE_INT);
$idChart = filter_input(INPUT_GET, 'id_chart', FILTER_VALIDATE_INT);

$idMusica = $idMusica !== false && $idMusica !== null ? $idMusica : 0;
$idChart = $idChart !== false && $idChart !== null ? $idChart : 0;

$charts = [];
$dadosChart = null;

if ($idMusica > 0) {
    $charts = $editorController->listarChartsPorMusica($idMusica);
}

if ($idChart > 0 && $idMusica > 0) {
    $dadosChart = $editorController->carregarChart($idChart, $idMusica);
}

$dificuldades = [
    'facil' => 'Fácil',
    'normal' => 'Normal',
    'dificil' => 'Difícil',
    'expert' => 'Expert'
];

$statusCharts = [
    'rascunho' => 'Rascunho',
    'publicado' => 'Publicado'
];

$tituloPagina = 'Editor de Charts';

require_once __DIR__ . '/../views/templates/cabecalho.php';

?>

<div class="container py-5">

    <div class="mb-4">
        <h1 class="fw-bold">Editor de Charts</h1>
        <p class="text-secondary">
            Selecione uma música e uma dificuldade para começar a edição.
        </p>
    </div>

    <!-- Seleção da música -->
    <div class="card bg-dark border-secondary mb-4">
        <div class="card-body">

            <h5 class="card-title mb-3">1. Selecione a música</h5>

            <form method="GET" action="editor.php">

                <div class="row align-items-end">

                    <div class="col-md-9 mb-3 mb-md-0">

                        <label for="id_musica" class="form-label">
                            Música
                        </label>

                        <select
                            name="id_musica"
                            id="id_musica"
                            class="form-select"
                            required>

                            <option value="">Selecione uma música</option>

                            <?php foreach ($musicas as $musica): ?>

                                <option
                                    value="<?= (int) $musica['id_musica'] ?>"
                                    <?= $idMusica === (int) $musica['id_musica'] ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($musica['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                    -
                                    <?= htmlspecialchars($musica['artista'], ENT_QUOTES, 'UTF-8') ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-3">

                        <button type="submit" class="btn btn-primary w-100">
                            Selecionar música
                        </button>

                    </div>

                </div>

            </form>

        </div>
    </div>

    <?php if ($idMusica > 0): ?>

        <!-- Seleção da dificuldade -->
        <div class="card bg-dark border-secondary mb-4">
            <div class="card-body">

                <h5 class="card-title mb-3">2. Selecione a dificuldade</h5>

                <?php if (empty($charts)): ?>

                    <div class="alert alert-warning mb-0">
                        Esta música ainda não possui charts cadastrados.
                    </div>

                <?php else: ?>

                    <div class="row g-3">

                        <?php foreach ($charts as $chart): ?>

                            <div class="col-md-3">

                                <a
                                    href="editor.php?id_musica=<?= $idMusica ?>&id_chart=<?= (int) $chart['id_chart'] ?>"
                                    class="card bg-secondary text-white text-decoration-none h-100">

                                    <div class="card-body text-center">

                                        <h5 class="mb-2">
                                            <?= htmlspecialchars($dificuldades[$chart['dificuldade']] ?? $chart['dificuldade'], ENT_QUOTES, 'UTF-8') ?>
                                        </h5>

                                        <span class="badge bg-<?= $chart['status'] === 'publicado' ? 'success' : 'warning' ?>">
                                            <?= htmlspecialchars($statusCharts[$chart['status']] ?? $chart['status'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>

                                        <div class="mt-3 small">
                                            <?= $chart['bpm'] !== null ? htmlspecialchars((string) $chart['bpm'], ENT_QUOTES, 'UTF-8') . ' BPM' : 'BPM não definido' ?>
                                        </div>

                                    </div>

                                </a>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>
        </div>

    <?php endif; ?>

    <?php if ($idChart > 0): ?>

        <?php if ($dadosChart === null): ?>

            <div class="alert alert-danger">
                Não foi possível carregar o chart selecionado.
            </div>

        <?php else: ?>

            <!-- Informações do chart selecionado -->
            <div class="card bg-dark border-secondary mb-4 text-white">
                <div class="card-body">

                    <h5 class="card-title mb-3">3. Chart selecionado</h5>

                    <h3>
                        <?= htmlspecialchars($dadosChart['musica']['titulo'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>

                    <p class="text-secondary mb-3">
                        <?= htmlspecialchars($dadosChart['musica']['artista'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <div class="row g-3">

                        <div class="col-md-3">
                            <span class="text-secondary">Dificuldade</span>
                            <div class="fw-bold">
                                <?= htmlspecialchars($dificuldades[$dadosChart['dificuldade']] ?? $dadosChart['dificuldade'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <span class="text-secondary">BPM</span>
                            <div class="fw-bold">
                                <?= $dadosChart['bpm'] !== null ? htmlspecialchars((string) $dadosChart['bpm'], ENT_QUOTES, 'UTF-8') : 'Não definido' ?>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <span class="text-secondary">Offset</span>
                            <div class="fw-bold">
                                <?= (int) $dadosChart['offset_ms'] ?> ms
                            </div>
                        </div>

                        <div class="col-md-3">
                            <span class="text-secondary">Eventos cadastrados</span>
                            <div class="fw-bold">
                                <?= count($dadosChart['eventos']) ?>
                            </div>
                        </div>

                    </div>

                </div>
            </div>


            <?php
            $arquivoAudio = basename($dadosChart['musica']['arquivo_audio']);
            ?>

            <!-- Área de edição -->
            <div class="editor-chart">

                <!-- Player -->
                <div class="editor-player mb-4">

                    <div>
                        <h5 class="mb-1">Reprodução</h5>
                        <small class="text-secondary">
                            Utilize o player para acompanhar a música.
                        </small>
                    </div>

                    <audio
                        id="audio-editor"
                        controls
                        preload="metadata"
                        src="<?= htmlspecialchars('uploads/musicas/' . rawurlencode($arquivoAudio), ENT_QUOTES, 'UTF-8') ?>">
                    </audio>

                </div>

                <!-- Ações do editor -->
                <div class="d-flex flex-wrap align-items-center gap-3 mb-4">

                    <button
                        type="button"
                        class="btn btn-success"
                        id="btn-salvar-chart">

                        <i class="bi bi-save me-2"></i>
                        Salvar alterações

                    </button>

                    <div
                        id="mensagem-salvamento"
                        class="small"
                        role="status"
                        aria-live="polite">
                    </div>

                </div>

                <!-- Área de edição das pistas -->
                <div class="editor-pistas">

                    <?php
                    $pistas = [
                        ['numero' => 1, 'cor' => 'verde', 'tecla' => 'A'],
                        ['numero' => 2, 'cor' => 'vermelho', 'tecla' => 'S'],
                        ['numero' => 3, 'cor' => 'amarelo', 'tecla' => 'D'],
                        ['numero' => 4, 'cor' => 'azul', 'tecla' => 'J'],
                        ['numero' => 5, 'cor' => 'laranja', 'tecla' => 'K']
                    ];
                    ?>

                    <div class="editor-timeline-scroll" id="editor-timeline-scroll">

                        <div class="editor-timeline" id="editor-timeline" data-id-chart="<?= (int) $dadosChart['id_chart'] ?>" data-token-csrf="<?= htmlspecialchars($tokenCSRF, ENT_QUOTES, 'UTF-8') ?>" data-duracao-ms="<?= (int) $dadosChart['musica']['duracao_ms'] ?>" data-eventos="<?= htmlspecialchars(json_encode($dadosChart['eventos'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>">

                            <!-- Régua de tempo -->
                            <div class="editor-regua">

                                <div class="editor-regua-identificador"></div>

                                <div class="editor-regua-tempos" id="editor-regua-tempos">
                                </div>

                            </div>

                            <!-- Cinco pistas -->
                            <div class="editor-faixas" id="editor-faixas">

                                <?php foreach ($pistas as $pista): ?>

                                    <div class="editor-faixa" data-pista="<?= $pista['numero'] ?>">

                                        <div class="editor-faixa-identificador pista-<?= $pista['cor'] ?>">
                                            <?= htmlspecialchars($pista['tecla'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>

                                        <div class="editor-faixa-conteudo"></div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                            <!-- Indicador da posição atual -->
                            <div class="editor-playhead" id="editor-playhead"></div>

                        </div>

                    </div>

                </div>


            </div>


        <?php endif; ?>

    <?php endif; ?>

</div>

<script src="js/editor.js"></script>

<?php require_once __DIR__ . '/../views/templates/rodape.php'; ?>