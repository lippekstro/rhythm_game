<?php

require_once __DIR__ . '/../auth/Autenticacao.php';
require_once __DIR__ . '/../controllers/PartidaController.php';

Autenticacao::iniciarSessao();

if (!Autenticacao::estaAutenticado()) {
    header('Location: login.php');
    exit;
}

$controller = new PartidaController();
$historico = $controller->listarHistorico();

$dificuldades = [
    'facil' => 'Fácil',
    'normal' => 'Normal',
    'dificil' => 'Difícil',
    'expert' => 'Expert'
];

require_once __DIR__ . '/../views/templates/cabecalho.php';

?>

<div class="container py-5">

    <div class="mb-5">
        <span class="text-uppercase text-secondary fw-bold">
            Seu desempenho
        </span>

        <h1 class="display-5 fw-bold mt-2">
            Histórico de partidas
        </h1>

        <p class="text-secondary">
            Consulte seus resultados e acompanhe sua evolução.
        </p>
    </div>

    <?php if (empty($historico)): ?>

        <div class="card bg-dark border-secondary">
            <div class="card-body text-center py-5">
                <h2 class="h4 fw-bold mb-3">
                    Nenhuma partida encontrada
                </h2>

                <p class="text-secondary mb-4">
                    Você ainda não possui partidas finalizadas.
                    Que tal começar a jogar?
                </p>

                <a href="musicas.php" class="btn btn-primary">
                    Explorar músicas
                </a>
            </div>
        </div>

    <?php else: ?>

        <div class="card bg-dark border-secondary">
            <div class="card-body p-0">

                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">

                        <thead>
                            <tr>
                                <th class="ps-4">Música</th>
                                <th>Dificuldade</th>
                                <th>Pontuação</th>
                                <th>Precisão</th>
                                <th>Combo</th>
                                <th>Data</th>
                                <th class="text-end pe-4">Resultado</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($historico as $partida): ?>

                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold">
                                            <?= htmlspecialchars($partida['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>

                                        <small class="text-secondary">
                                            <?= htmlspecialchars($partida['artista'], ENT_QUOTES, 'UTF-8') ?>
                                        </small>
                                    </td>

                                    <td>
                                        <span class="badge bg-primary">
                                            <?= htmlspecialchars(
                                                $dificuldades[$partida['dificuldade']] ?? 'Desconhecida',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>
                                    </td>

                                    <td class="fw-bold text-warning">
                                        <?= number_format((int) $partida['pontuacao'], 0, ',', '.') ?>
                                    </td>

                                    <td class="text-success fw-bold">
                                        <?= number_format((float) $partida['precisao'], 2, ',', '.') ?>%
                                    </td>

                                    <td>
                                        <?= number_format((int) $partida['combo_maximo'], 0, ',', '.') ?>
                                    </td>

                                    <td>
                                        <?= date('d/m/Y H:i', strtotime($partida['finalizada_em'])) ?>
                                    </td>

                                    <td class="text-end pe-4">
                                        <a
                                            href="resultado.php?id_partida=<?= (int) $partida['id_partida'] ?>"
                                            class="btn btn-outline-light btn-sm">
                                            Ver resultado
                                        </a>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>
                </div>

            </div>
        </div>

        <div class="text-secondary mt-3">
            <?= count($historico) ?>
            <?= count($historico) === 1 ? 'partida encontrada' : 'partidas encontradas' ?>
        </div>

    <?php endif; ?>

    <div class="mt-4">
        <a href="musicas.php" class="btn btn-outline-light">
            Voltar ao catálogo
        </a>
    </div>

</div>

<?php require_once __DIR__ . '/../views/templates/rodape.php'; ?>