<?php
require_once __DIR__ . '/../controllers/LogoutController.php';

Autenticacao::iniciarSessao();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'logout') {
    $controller = new LogoutController();
    $controller->sair();
}

$tituloPagina = 'Início';

$pistas = [
    ['cor' => 'verde', 'tecla' => 'A'],
    ['cor' => 'vermelho', 'tecla' => 'S'],
    ['cor' => 'amarelo', 'tecla' => 'D'],
    ['cor' => 'azul', 'tecla' => 'J'],
    ['cor' => 'laranja', 'tecla' => 'K']
];

require_once __DIR__ . '/../views/templates/cabecalho.php';
require_once __DIR__ . '/../views/templates/mensagem.php';
?>

<section class="hero-section">
    <div class="container py-5">
        <div class="row align-items-center min-vh-75">

            <div class="col-lg-6">
                <span class="badge-destaque mb-3">
                    JOGO DE RITMO
                </span>

                <h1 class="display-3 fw-bold my-4">
                    SINTA A MÚSICA.
                    <span class="texto-destaque">DOMINE O RITMO.</span>
                </h1>

                <p class="lead texto-secundario mb-4">
                    Prepare seus dedos, acompanhe a batida e mostre
                    que você tem o ritmo necessário para alcançar
                    as melhores pontuações.
                </p>

                <button class="btn btn-destaque btn-lg" disabled>
                    EM BREVE
                </button>
            </div>

            <div class="col-lg-6 mt-5 mt-lg-0">
                <div class="painel-jogo">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold">RHYTHM GAME</span>
                        <span class="texto-destaque">DEMONSTRAÇÃO</span>
                    </div>

                    <div class="pistas-container">
                        <?php foreach ($pistas as $pista): ?>
                            <div class="pista pista-<?= htmlspecialchars($pista['cor']) ?>">
                                <div class="nota"></div>
                                <div class="linha-execucao"></div>

                                <div class="tecla">
                                    <?= htmlspecialchars($pista['tecla']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="text-center mt-3">
                        <small class="texto-secundario">
                            CINCO PISTAS. UMA SÓ MISSÃO.
                        </small>
                    </div>

                </div>
            </div>

        </div>
    </div>
</section>

<section class="container py-5">

    <div class="text-center mb-5">
        <h2 class="fw-bold">O QUE ESTÁ POR VIR</h2>

        <p class="texto-secundario">
            Prepare-se para desafiar suas habilidades musicais.
        </p>
    </div>

    <div class="row g-4">

        <div class="col-md-4">
            <div class="card card-destaque h-100">
                <div class="card-body p-4">
                    <h3 class="h5 fw-bold">Cinco pistas</h3>

                    <p class="texto-secundario mb-0">
                        Domine as cinco pistas e acerte as notas
                        no momento certo.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card card-destaque h-100">
                <div class="card-body p-4">
                    <h3 class="h5 fw-bold">Desafios musicais</h3>

                    <p class="texto-secundario mb-0">
                        Escolha suas músicas e enfrente desafios
                        em diferentes níveis de dificuldade.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card card-destaque h-100">
                <div class="card-body p-4">
                    <h3 class="h5 fw-bold">Ranking</h3>

                    <p class="texto-secundario mb-0">
                        Supere seus recordes e dispute as melhores
                        posições no ranking.
                    </p>
                </div>
            </div>
        </div>

    </div>

</section>

<?php
require_once __DIR__ . '/../views/templates/rodape.php';
?>