<?php

$mensagemFlash = $_SESSION['flash'] ?? null;

if (isset($mensagemFlash) && is_array($mensagemFlash)):

    $tiposPermitidos = ['success', 'danger', 'warning', 'info'];
    $tipo = $mensagemFlash['tipo'] ?? 'info';
    $mensagem = $mensagemFlash['mensagem'] ?? '';

    if (!in_array($tipo, $tiposPermitidos, true)) {
        $tipo = 'info';
    }

    if (is_string($mensagem) && $mensagem !== ''):
?>

        <div class="alert alert-<?= $tipo ?> m-3 text-center" role="alert">
            <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
        </div>

<?php
        unset($_SESSION['flash']);
    endif;
endif;
?>