<?php

require_once __DIR__ . '/../auth/Autenticacao.php';

Autenticacao::iniciarSessao();

if (!Autenticacao::estaAutenticado()) {
    header('Location: login.php');
    exit;
}

if (!Autenticacao::ehAdministrador()) {
    http_response_code(403);

    require_once __DIR__ . '/../views/templates/cabecalho.php';
?>

    <div class="alert alert-danger mt-4">
        Você não possui permissão para acessar o Autocharter.
    </div>

<?php
    require_once __DIR__ . '/../views/templates/rodape.php';
    exit;
}

$tokenCSRF = Autenticacao::gerarTokenCSRF();

require_once __DIR__ . '/../views/templates/cabecalho.php';
?>

<div class="container py-4">
    <div class="mb-4">
        <h1 class="h3">Autocharter</h1>
        <p class="text-white">
            Gere charts automaticamente a partir de arquivos de áudio.
        </p>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form
                id="form-autocharter"
                data-token-csrf="<?= htmlspecialchars($tokenCSRF, ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="titulo" class="form-label">Título da música</label>
                        <input
                            type="text"
                            class="form-control"
                            id="titulo"
                            name="titulo"
                            maxlength="150"
                            required>
                    </div>

                    <div class="col-md-6">
                        <label for="artista" class="form-label">Artista</label>
                        <input
                            type="text"
                            class="form-control"
                            id="artista"
                            name="artista"
                            maxlength="150"
                            required>
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="arquivo-audio">
                            Arquivo de áudio
                        </label>

                        <label
                            for="arquivo-audio"
                            id="area-upload"
                            class="border border-2 border-secondary border-dashed rounded p-5 text-center w-100"
                            style="cursor: pointer;">
                            <div class="fs-1 mb-2">♫</div>
                            <strong>Arraste o arquivo até aqui</strong>
                            <p class="text-muted mb-1">
                                ou clique para selecionar no computador
                            </p>
                            <small class="text-muted">
                                Formatos MP3 e OGG — máximo de 20 MB
                            </small>
                        </label>

                        <input
                            type="file"
                            class="form-control d-none"
                            id="arquivo-audio"
                            name="arquivo_audio"
                            accept=".mp3,.ogg,audio/mpeg,audio/ogg">
                    </div>

                    <div class="col-12 d-none" id="painel-audio">
                        <div class="card bg-light">
                            <div class="card-body">
                                <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                                    <div>
                                        <strong id="nome-arquivo"></strong>
                                        <div class="small text-muted" id="informacoes-audio"></div>
                                    </div>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        id="remover-audio">
                                        Remover áudio
                                    </button>
                                </div>

                                <audio
                                    id="previa-audio"
                                    controls
                                    class="w-100"></audio>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div
                            id="mensagem-autocharter"
                            class="alert d-none"
                            role="alert"></div>
                    </div>

                    <div class="col-12">
                        <div class="alert alert-info mb-0">
                            <strong>Próxima etapa:</strong>
                            o navegador analisará o áudio para estimar o BPM,
                            identificar batidas e gerar os padrões das quatro
                            dificuldades.
                        </div>

                        <div class="col-12">
                            <button
                                type="button"
                                class="btn btn-primary my-3"
                                id="analisar-audio"
                                disabled>
                                Analisar áudio
                            </button>
                        </div>

                        <div class="col-12 d-none" id="painel-analise">
                            <div class="card">
                                <div class="card-header">
                                    Resultado da análise rítmica
                                </div>

                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-6 col-md-3">
                                            <div class="text-muted small">BPM estimado</div>
                                            <div class="fs-3 fw-bold" id="resultado-bpm">--</div>
                                        </div>

                                        <div class="col-6 col-md-3">
                                            <div class="text-muted small">Intervalo</div>
                                            <div class="fs-3 fw-bold" id="resultado-intervalo">--</div>
                                            <small class="text-muted">milissegundos</small>
                                        </div>

                                        <div class="col-6 col-md-3">
                                            <div class="text-muted small">Batidas estimadas</div>
                                            <div class="fs-3 fw-bold" id="resultado-batidas">--</div>
                                        </div>

                                        <div class="col-6 col-md-3">
                                            <div class="text-muted small">Duração analisada</div>
                                            <div class="fs-3 fw-bold" id="resultado-duracao">--</div>
                                        </div>
                                    </div>

                                    <hr>

                                    <p class="text-muted mb-0" id="observacao-analise"></p>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 d-none" id="painel-previa-charts">
                            <hr>

                            <h2 class="h5 mb-3">Prévia dos charts gerados</h2>

                            <ul class="nav nav-tabs mb-3 flex-nowrap" id="abas-charts">
                                <li class="nav-item">
                                    <button type="button" class="nav-link active" data-dificuldade="facil">
                                        Fácil
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link" data-dificuldade="normal">
                                        Normal
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link" data-dificuldade="dificil">
                                        Difícil
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link" data-dificuldade="expert">
                                        Expert
                                    </button>
                                </li>
                            </ul>

                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
                                        <strong id="titulo-previa-chart">Fácil</strong>
                                        <span class="text-muted small" id="estatisticas-previa-chart"></span>
                                    </div>

                                    <div
                                        id="container-timeline-previa"
                                        class="w-100 overflow-auto"
                                        style="max-width: 100%;">
                                        <div id="timeline-previa-chart"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                                <button
                                    type="button"
                                    class="btn btn-success"
                                    id="salvar-autocharter"
                                    disabled>
                                    Salvar música e charts
                                </button>

                                <span class="text-muted small" id="status-salvamento"></span>
                            </div>

                            <div id="links-editor-charts" class="d-flex flex-wrap gap-2 mt-3"></div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="js/autocharter.js" defer></script>

<?php require_once __DIR__ . '/../views/templates/rodape.php'; ?>