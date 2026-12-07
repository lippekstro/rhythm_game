
<?php

require_once __DIR__ . '/../auth/Autenticacao.php';
require_once __DIR__ . '/../controllers/AutocharterController.php';

header('Content-Type: application/json; charset=utf-8');

/**
 * Envia uma resposta JSON e encerra a execução.
 *
 * @param int $status Código HTTP.
 * @param array $dados Dados da resposta.
 * @return void
 */
function responderJson(int $status, array $dados): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// Somente requisições POST são permitidas.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, [
        'sucesso' => false,
        'mensagem' => 'Método não permitido.'
    ]);
}

// Verifica autenticação e autorização.
Autenticacao::iniciarSessao();

if (!Autenticacao::estaAutenticado()) {
    responderJson(401, [
        'sucesso' => false,
        'mensagem' => 'É necessário estar autenticado.'
    ]);
}

if (!Autenticacao::ehAdministrador()) {
    responderJson(403, [
        'sucesso' => false,
        'mensagem' => 'Você não possui permissão para realizar esta operação.'
    ]);
}

// Valida o token CSRF enviado no cabeçalho.
$tokenCSRF = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

if (!Autenticacao::validarTokenCSRF($tokenCSRF)) {
    responderJson(403, [
        'sucesso' => false,
        'mensagem' => 'Token de segurança inválido.'
    ]);
}

// Verifica os dados recebidos.
$titulo = trim($_POST['titulo'] ?? '');
$artista = trim($_POST['artista'] ?? '');
$duracaoMs = filter_var($_POST['duracao_ms'] ?? null, FILTER_VALIDATE_INT);

if ($titulo === '' || $artista === '' || $duracaoMs === false || $duracaoMs <= 0) {
    responderJson(400, [
        'sucesso' => false,
        'mensagem' => 'Informe um título, artista e duração válidos.'
    ]);
}

// Verifica o JSON dos charts.
if (!isset($_POST['charts'])) {
    responderJson(400, [
        'sucesso' => false,
        'mensagem' => 'Os dados dos charts não foram enviados.'
    ]);
}

$charts = json_decode($_POST['charts'], true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($charts)) {
    responderJson(400, [
        'sucesso' => false,
        'mensagem' => 'Os dados dos charts estão em formato inválido.'
    ]);
}

// Verifica o upload.
if (!isset($_FILES['arquivo_audio'])) {
    responderJson(400, [
        'sucesso' => false,
        'mensagem' => 'Nenhum arquivo de áudio foi enviado.'
    ]);
}

$arquivo = $_FILES['arquivo_audio'];

if ($arquivo['error'] !== UPLOAD_ERR_OK) {
    $mensagem = $arquivo['error'] === UPLOAD_ERR_INI_SIZE
        || $arquivo['error'] === UPLOAD_ERR_FORM_SIZE
        ? 'O arquivo excede o limite permitido pelo servidor.'
        : 'Não foi possível receber o arquivo de áudio.';

    responderJson(400, [
        'sucesso' => false,
        'mensagem' => $mensagem
    ]);
}

// Limite inicial de 20 MB.
$limiteArquivo = 20 * 1024 * 1024;

if ($arquivo['size'] <= 0 || $arquivo['size'] > $limiteArquivo) {
    responderJson(400, [
        'sucesso' => false,
        'mensagem' => 'O arquivo deve possuir no máximo 20 MB.'
    ]);
}

if (!is_uploaded_file($arquivo['tmp_name'])) {
    responderJson(400, [
        'sucesso' => false,
        'mensagem' => 'O upload do arquivo é inválido.'
    ]);
}

// Identifica o tipo real do arquivo.
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $arquivo['tmp_name']);
finfo_close($finfo);

$tiposPermitidos = [
    'audio/mpeg' => '.mp3',
    'audio/ogg' => '.ogg',
    'application/ogg' => '.ogg'
];

if (!isset($tiposPermitidos[$mime])) {
    responderJson(400, [
        'sucesso' => false,
        'mensagem' => 'Formato inválido. Envie um arquivo MP3 ou OGG.'
    ]);
}

// Prepara o diretório de destino.
$diretorio = __DIR__ . '/uploads/musicas';

if (!is_dir($diretorio) && !mkdir($diretorio, 0755, true)) {
    responderJson(500, [
        'sucesso' => false,
        'mensagem' => 'Não foi possível preparar o armazenamento do áudio.'
    ]);
}

if (!is_writable($diretorio)) {
    responderJson(500, [
        'sucesso' => false,
        'mensagem' => 'O diretório de armazenamento não possui permissão de escrita.'
    ]);
}

// Gera um nome aleatório para evitar conflitos e exposição do nome original.
try {
    $nomeArquivo = bin2hex(random_bytes(16)) . $tiposPermitidos[$mime];
} catch (Throwable $erro) {
    error_log($erro->getMessage());

    responderJson(500, [
        'sucesso' => false,
        'mensagem' => 'Não foi possível preparar o arquivo de áudio.'
    ]);
}

$caminhoCompleto = $diretorio . '/' . $nomeArquivo;
$caminhoBanco = $nomeArquivo;

if (!move_uploaded_file($arquivo['tmp_name'], $caminhoCompleto)) {
    responderJson(500, [
        'sucesso' => false,
        'mensagem' => 'Não foi possível armazenar o arquivo de áudio.'
    ]);
}

// Prepara os dados para o controller.
$dadosMusica = [
    'titulo' => $titulo,
    'artista' => $artista,
    'arquivo_audio' => $caminhoBanco,
    'duracao_ms' => $duracaoMs
];

// Cadastra a música e os quatro charts.
$controller = new AutocharterController();
$resultado = $controller->cadastrarMusicaComCharts($dadosMusica, $charts);

// Se o cadastro falhar, remove o arquivo enviado.
// O arquivo está fora da transação do banco de dados.
if (!$resultado['sucesso']) {
    if (is_file($caminhoCompleto)) {
        unlink($caminhoCompleto);
    }

    responderJson(400, $resultado);
}

responderJson(201, $resultado);
