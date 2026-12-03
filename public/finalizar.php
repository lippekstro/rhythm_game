<?php

require_once __DIR__ . '/../auth/Autenticacao.php';
require_once __DIR__ . '/../controllers/PartidaController.php';

Autenticacao::iniciarSessao();

header('Content-Type: application/json; charset=utf-8');

/**
 * Encerra a requisição retornando uma resposta JSON.
 *
 * @param array $dados Dados que serão enviados ao navegador.
 * @param int $codigo Código HTTP da resposta.
 * @return void
 */
function responderJSON(array $dados, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// O endpoint aceita somente requisições POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON([
        'sucesso' => false,
        'mensagem' => 'Método de requisição inválido.'
    ], 405);
}

// Lê o conteúdo JSON enviado pelo JavaScript.
$conteudo = file_get_contents('php://input');
$dados = json_decode($conteudo, true);

if (!is_array($dados)) {
    responderJSON([
        'sucesso' => false,
        'mensagem' => 'Não foi possível interpretar os dados enviados.'
    ], 400);
}

// Valida os campos básicos da requisição.
$idPartida = filter_var($dados['idPartida'] ?? null, FILTER_VALIDATE_INT);
$historico = $dados['historico'] ?? null;
$tokenCSRF = $dados['tokenCSRF'] ?? null;

if ($idPartida === false || $idPartida === null || $idPartida <= 0 || !is_array($historico) || !is_string($tokenCSRF)) {
    responderJSON([
        'sucesso' => false,
        'mensagem' => 'Os dados enviados são inválidos.'
    ], 400);
}

$controller = new PartidaController();

$resposta = $controller->finalizar($idPartida, $historico, $tokenCSRF);

responderJSON($resposta, !empty($resposta['sucesso']) ? 200 : 400);
