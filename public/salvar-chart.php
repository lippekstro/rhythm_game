
<?php

require_once __DIR__ . '/../auth/Autenticacao.php';

header('Content-Type: application/json; charset=UTF-8');

// Verifica o método da requisição.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Método não permitido.'
    ]);

    exit;
}

// Exige autenticação.
if (!Autenticacao::estaAutenticado()) {
    http_response_code(401);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'É necessário estar autenticado.'
    ]);

    exit;
}

// Somente administradores podem salvar charts.
if (!Autenticacao::ehAdministrador()) {
    http_response_code(403);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Você não possui permissão para realizar esta operação.'
    ]);

    exit;
}

// Valida o token CSRF enviado no cabeçalho.
$tokenCSRF = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

if (!Autenticacao::validarTokenCSRF($tokenCSRF)) {
    http_response_code(403);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Token de segurança inválido. Atualize a página e tente novamente.'
    ]);

    exit;
}

// Lê o conteúdo JSON da requisição.
$conteudo = file_get_contents('php://input');
$dados = json_decode($conteudo, true);

// Verifica se o JSON é válido.
if (json_last_error() !== JSON_ERROR_NONE || !is_array($dados)) {
    http_response_code(400);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Os dados enviados são inválidos.'
    ]);

    exit;
}

// Valida os dados obrigatórios.
if (
    !isset($dados['id_chart']) ||
    !is_int($dados['id_chart']) ||
    $dados['id_chart'] <= 0 ||
    !isset($dados['eventos']) ||
    !is_array($dados['eventos'])
) {
    http_response_code(400);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Os dados do chart estão incompletos ou inválidos.'
    ]);

    exit;
}

require_once __DIR__ . '/../controllers/EditorController.php';

$editorController = new EditorController();

$resultado = $editorController->salvarEventos(
    $dados['id_chart'],
    $dados['eventos']
);

http_response_code($resultado['status']);

echo json_encode([
    'sucesso' => $resultado['sucesso'],
    'mensagem' => $resultado['mensagem']
]);
