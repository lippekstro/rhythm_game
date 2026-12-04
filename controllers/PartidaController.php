
<?php

require_once __DIR__ . '/../models/Partida.php';
require_once __DIR__ . '/../models/Chart.php';
require_once __DIR__ . '/../models/Musica.php';
require_once __DIR__ . '/../auth/Autenticacao.php';
require_once __DIR__ . '/../models/EventoChart.php';

/**
 * Controla as operações relacionadas às partidas.
 */
class PartidaController
{
    /**
     * Prepara os dados de um chart para iniciar uma partida.
     *
     * Verifica se o usuário está autenticado, se o chart está publicado
     * e se a música associada está ativa.
     *
     * @param int $idChart Identificador do chart.
     * @return array|null Dados do chart e da música ou null se inválidos.
     */
    public function preparar(int $idChart): ?array
    {
        try {
            if (!Autenticacao::estaAutenticado() || $idChart <= 0) {
                return null;
            }

            // Busca o chart selecionado.
            $chart = new Chart();
            $chart->setIdChart($idChart);

            if (!$chart->buscarPorId()) {
                return null;
            }

            // Somente charts publicados podem ser utilizados.
            if ($chart->getStatus() !== 'publicado') {
                return null;
            }

            // Busca a música associada ao chart.
            $musica = new Musica();
            $musica->setIdMusica($chart->getIdMusica());

            if (!$musica->buscarPorId()) {
                return null;
            }

            // Impede a execução de músicas desativadas.
            if (!$musica->getAtivo()) {
                return null;
            }

            return [
                'id_chart' => $chart->getIdChart(),
                'dificuldade' => $chart->getDificuldade(),
                'bpm' => $chart->getBpm(),
                'offset_ms' => $chart->getOffsetMs(),
                'musica' => [
                    'id_musica' => $musica->getIdMusica(),
                    'titulo' => $musica->getTitulo(),
                    'artista' => $musica->getArtista(),
                    'arquivo_audio' => $musica->getArquivoAudio(),
                    'duracao_ms' => $musica->getDuracaoMs()
                ]
            ];
        } catch (PDOException $e) {
            error_log('Erro ao preparar chart: ' . $e->getMessage());

            return null;
        } catch (InvalidArgumentException $e) {
            error_log('Dados inválidos ao preparar chart: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Inicia uma nova partida para o usuário autenticado.
     *
     * Antes de criar o registro, verifica novamente se o chart
     * está publicado e se a música está ativa.
     *
     * @param int $idChart Identificador do chart selecionado.
     * @return int|null ID da partida criada ou null em caso de erro.
     */
    public function iniciar(int $idChart): ?int
    {
        try {
            $idUsuario = Autenticacao::obterIdUsuario();

            if ($idUsuario === null || $idChart <= 0) {
                return null;
            }

            // Revalida o chart e a música no momento da criação.
            if ($this->preparar($idChart) === null) {
                return null;
            }

            $partida = new Partida();

            $partida->setIdUsuario($idUsuario);
            $partida->setIdChart($idChart);
            $partida->setIniciadaEm(date('Y-m-d H:i:s'));

            return $partida->cadastrar();
        } catch (PDOException $e) {
            error_log('Erro ao iniciar partida: ' . $e->getMessage());

            return null;
        } catch (InvalidArgumentException $e) {
            error_log('Dados inválidos ao iniciar partida: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Busca uma partida pertencente ao usuário autenticado.
     *
     * @param int $idPartida Identificador da partida.
     * @return Partida|null Objeto da partida ou null se não encontrada.
     */
    public function buscarPorId(int $idPartida): ?Partida
    {
        try {
            $idUsuario = Autenticacao::obterIdUsuario();

            if ($idUsuario === null || $idPartida <= 0) {
                return null;
            }

            $partida = new Partida();

            $partida->setIdPartida($idPartida);

            if (!$partida->buscarPorId()) {
                return null;
            }

            // Impede que um usuário acesse a partida de outra pessoa.
            if ($partida->getIdUsuario() !== $idUsuario) {
                return null;
            }

            return $partida;
        } catch (PDOException $e) {
            error_log('Erro ao buscar partida: ' . $e->getMessage());

            return null;
        } catch (InvalidArgumentException $e) {
            error_log('Dados inválidos ao buscar partida: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Carrega todos os dados necessários para executar uma partida.
     *
     * Verifica se a partida pertence ao usuário autenticado e recupera
     * os dados do chart, da música e dos eventos de execução.
     *
     * @param int $idPartida Identificador da partida.
     * @return array|null Dados necessários para executar o jogo ou null se não encontrados.
     * @throws PDOException Caso ocorra um erro no acesso ao banco.
     */
    public function carregarDadosJogo(int $idPartida): ?array
    {
        try {
            // Busca a partida e verifica se pertence ao usuário autenticado.
            $partida = $this->buscarPorId($idPartida);

            if ($partida === null) {
                return null;
            }

            $idChart = $partida->getIdChart();

            if ($idChart === null) {
                return null;
            }

            // Recupera os dados do chart.
            $chart = new Chart();
            $chart->setIdChart($idChart);

            if (!$chart->buscarPorId()) {
                return null;
            }

            $idMusica = $chart->getIdMusica();

            if ($idMusica === null) {
                return null;
            }

            // Recupera os dados da música.
            $musica = new Musica();
            $musica->setIdMusica($idMusica);

            if (!$musica->buscarPorId()) {
                return null;
            }

            // Recupera os eventos e as notas do chart.
            $eventoChart = new EventoChart();
            $eventoChart->setIdChart($idChart);

            $eventos = $eventoChart->listarPorChart();

            return [
                'partida' => $partida,
                'chart' => $chart,
                'musica' => $musica,
                'eventos' => $eventos
            ];
        } catch (PDOException $e) {
            error_log('Erro ao carregar dados do jogo: ' . $e->getMessage());

            return null;
        } catch (InvalidArgumentException $e) {
            error_log('Dados inválidos ao carregar jogo: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Valida o histórico e finaliza uma partida.
     *
     * O resultado é recalculado no servidor com base nos eventos
     * cadastrados no banco, sem confiar nos totais enviados pelo navegador.
     *
     * @param int $idPartida Identificador da partida.
     * @param array $historico Histórico de julgamentos do jogo.
     * @param string|null $tokenCSRF Token de proteção da requisição.
     * @return array Resultado da operação.
     */
    public function finalizar(int $idPartida, array $historico, ?string $tokenCSRF): array
    {
        try {
            if (!Autenticacao::estaAutenticado() || $idPartida <= 0) {
                return ['sucesso' => false, 'mensagem' => 'Partida inválida.'];
            }

            if (!Autenticacao::validarTokenCSRF($tokenCSRF)) {
                return ['sucesso' => false, 'mensagem' => 'Requisição inválida.'];
            }

            $dadosJogo = $this->carregarDadosJogo($idPartida);

            if ($dadosJogo === null) {
                return ['sucesso' => false, 'mensagem' => 'Partida não encontrada.'];
            }

            /** @var Partida $partida */
            $partida = $dadosJogo['partida'];

            if ($partida->getFinalizadaEm() !== null) {
                return ['sucesso' => false, 'mensagem' => 'Esta partida já foi finalizada.'];
            }

            /** @var Chart $chart */
            $chart = $dadosJogo['chart'];

            /** @var Musica $musica */
            $musica = $dadosJogo['musica'];

            $resultado = $this->validarRelatorio(
                $historico,
                $dadosJogo['eventos'],
                $chart->getOffsetMs(),
                $musica->getDuracaoMs()
            );

            if ($resultado === null) {
                return ['sucesso' => false, 'mensagem' => 'O relatório da partida é inválido.'];
            }

            $idPartidaAtual = $partida->getIdPartida();

            if ($idPartidaAtual === null) {
                return ['sucesso' => false, 'mensagem' => 'Partida inválida.'];
            }

            $partida->setIdPartida($idPartidaAtual);

            $salvou = $partida->finalizar(
                $resultado['pontuacao'],
                $resultado['combo_maximo'],
                $resultado['perfect'],
                $resultado['great'],
                $resultado['good'],
                $resultado['miss'],
                $resultado['precisao']
            );

            if (!$salvou) {
                return ['sucesso' => false, 'mensagem' => 'Não foi possível finalizar a partida.'];
            }

            return [
                'sucesso' => true,
                'mensagem' => 'Partida finalizada com sucesso.',
                'resultado' => $resultado
            ];
        } catch (PDOException $e) {
            error_log('Erro ao finalizar partida: ' . $e->getMessage());

            return ['sucesso' => false, 'mensagem' => 'Ocorreu um erro ao salvar o resultado.'];
        } catch (InvalidArgumentException $e) {
            error_log('Dados inválidos ao finalizar partida: ' . $e->getMessage());

            return ['sucesso' => false, 'mensagem' => 'Os dados da partida são inválidos.'];
        }
    }

    /**
     * Valida os julgamentos recebidos comparando-os com o chart do banco.
     *
     * Cada evento com notas precisa possuir um julgamento principal.
     * Holds interrompidos também precisam possuir um julgamento adicional.
     *
     * @param array $historico Histórico enviado pelo jogo.
     * @param array $eventos Eventos reais do chart.
     * @param int $offsetMs Offset configurado no chart.
     * @param int|null $duracaoMs Duração da música.
     * @return array|null Resultado calculado ou null se inválido.
     */
    private function validarRelatorio(
        array $historico,
        array $eventos,
        int $offsetMs,
        ?int $duracaoMs
    ): ?array {
        $eventosEsperados = [];

        foreach ($eventos as $evento) {
            if (empty($evento['notas'])) {
                continue;
            }

            $idEvento = (int) $evento['id_evento_chart'];

            $eventosEsperados[$idEvento] = [
                'id_evento_chart' => $idEvento,
                'tempo_esperado_ms' => (int) $evento['tempo_ms'] + $offsetMs,
                'notas' => $evento['notas']
            ];
        }

        if (count($eventosEsperados) === 0) {
            return null;
        }

        $julgamentosPrincipais = [];
        $falhasHold = [];

        foreach ($historico as $registro) {
            if (!is_array($registro)) {
                return null;
            }

            if (
                !isset($registro['julgamento']) ||
                !isset($registro['origem']) ||
                !isset($registro['notas']) ||
                !isset($registro['tempo_registro_ms']) ||
                !is_array($registro['notas']) ||
                count($registro['notas']) === 0 ||
                !is_numeric($registro['tempo_registro_ms'])
            ) {
                return null;
            }

            $julgamento = $registro['julgamento'];
            $origem = $registro['origem'];

            if (!in_array($julgamento, ['Perfect', 'Great', 'Good', 'Miss'], true)) {
                return null;
            }

            $tempoRegistro = (float) $registro['tempo_registro_ms'];

            if (!is_finite($tempoRegistro) || $tempoRegistro < 0) {
                return null;
            }

            if ($duracaoMs !== null && $tempoRegistro > $duracaoMs + 1000) {
                return null;
            }

            $idEvento = $registro['id_evento_chart'] ?? null;

            if (!is_numeric($idEvento)) {
                return null;
            }

            $idEvento = (int) $idEvento;

            if (!isset($eventosEsperados[$idEvento])) {
                return null;
            }

            if ($origem === 'falha_hold') {
                $falhasHold[] = $registro;
                continue;
            }

            if (isset($julgamentosPrincipais[$idEvento])) {
                return null;
            }

            $julgamentosPrincipais[$idEvento] = $registro;
        }

        // Cada evento com notas precisa ter exatamente um julgamento principal.
        if (count($julgamentosPrincipais) !== count($eventosEsperados)) {
            return null;
        }

        foreach ($eventosEsperados as $idEvento => $eventoEsperado) {
            $registro = $julgamentosPrincipais[$idEvento];

            if (!$this->validarJulgamentoPrincipal($registro, $eventoEsperado)) {
                return null;
            }
        }

        // Cada Hold interrompido precisa gerar exatamente um Miss adicional.
        $falhasPorNota = [];

        foreach ($falhasHold as $falha) {
            if ($falha['julgamento'] !== 'Miss' || count($falha['notas']) !== 1) {
                return null;
            }

            $notaFalha = $falha['notas'][0];

            if (!isset($notaFalha['id_nota_evento'])) {
                return null;
            }

            $idNota = (int) $notaFalha['id_nota_evento'];

            if (isset($falhasPorNota[$idNota])) {
                return null;
            }

            $falhasPorNota[$idNota] = $notaFalha;
        }

        foreach ($eventosEsperados as $idEvento => $eventoEsperado) {
            $registroPrincipal = $julgamentosPrincipais[$idEvento];

            foreach ($registroPrincipal['notas'] as $notaRegistro) {
                if ($notaRegistro['tipo'] !== 'hold') {
                    continue;
                }

                $idNota = (int) $notaRegistro['id_nota_evento'];
                $statusHold = $notaRegistro['status_hold'] ?? null;

                if ($statusHold === 'interrompida') {
                    if (!isset($falhasPorNota[$idNota])) {
                        return null;
                    }

                    $falha = $falhasPorNota[$idNota];

                    if (
                        (float) $falha['tempo_pressionamento_ms'] !==
                        (float) $notaRegistro['tempo_pressionamento_ms'] ||
                        (float) $falha['tempo_soltagem_ms'] !==
                        (float) $notaRegistro['tempo_soltagem_ms'] ||
                        (int) $falha['id_evento_chart'] !== $idEvento
                    ) {
                        return null;
                    }

                    unset($falhasPorNota[$idNota]);
                } elseif ($statusHold === 'concluida') {
                    if (isset($falhasPorNota[$idNota])) {
                        return null;
                    }
                }
            }
        }

        if (count($falhasPorNota) > 0) {
            return null;
        }

        return $this->calcularResultado($historico);
    }

    /**
     * Valida o julgamento principal de um evento.
     *
     * Eventos com mais de uma nota são tratados como acordes.
     *
     * @param array $registro Julgamento recebido.
     * @param array $evento Dados reais do evento.
     * @return bool True se o julgamento for válido.
     */
    private function validarJulgamentoPrincipal(array $registro, array $evento): bool
    {
        $notasEsperadas = $evento['notas'];
        $notasRecebidas = $registro['notas'];

        $ehAcorde = count($notasEsperadas) > 1;
        $origemEsperada = $ehAcorde ? 'acorde' : null;

        if ($ehAcorde && $registro['origem'] !== $origemEsperada) {
            return false;
        }

        if (!$ehAcorde && !in_array($registro['origem'], ['nota', 'nota_perdida'], true)) {
            return false;
        }

        if (count($notasEsperadas) !== count($notasRecebidas)) {
            return false;
        }

        $notasPorId = [];

        foreach ($notasRecebidas as $nota) {
            if (!is_array($nota) || !isset($nota['id_nota_evento'])) {
                return false;
            }

            $idNota = (int) $nota['id_nota_evento'];

            if (isset($notasPorId[$idNota])) {
                return false;
            }

            $notasPorId[$idNota] = $nota;
        }

        $temposPressionamento = [];
        $maiorDiferenca = 0;
        $algumaNotaNaoPressionada = false;

        foreach ($notasEsperadas as $notaEsperada) {
            $idNota = (int) $notaEsperada['id_nota_evento'];

            if (!isset($notasPorId[$idNota])) {
                return false;
            }

            $notaRecebida = $notasPorId[$idNota];

            if (
                (int) ($notaRecebida['id_evento_chart'] ?? 0) !== $evento['id_evento_chart'] ||
                (int) ($notaRecebida['pista'] ?? 0) !== (int) $notaEsperada['pista'] ||
                ($notaRecebida['tipo'] ?? null) !== $notaEsperada['tipo'] ||
                (int) ($notaRecebida['duracao_ms'] ?? -1) !== (int) $notaEsperada['duracao_ms'] ||
                !isset($notaRecebida['tempo_esperado_ms']) ||
                (float) $notaRecebida['tempo_esperado_ms'] !== (float) $evento['tempo_esperado_ms']
            ) {
                return false;
            }

            $pressionamento = $notaRecebida['tempo_pressionamento_ms'] ?? null;
            $soltagem = $notaRecebida['tempo_soltagem_ms'] ?? null;
            $statusHold = $notaRecebida['status_hold'] ?? null;

            if ($pressionamento === null) {
                $algumaNotaNaoPressionada = true;

                if ($soltagem !== null || $statusHold !== null) {
                    return false;
                }

                continue;
            }

            if (!is_numeric($pressionamento)) {
                return false;
            }

            $pressionamento = (float) $pressionamento;

            if (!is_finite($pressionamento) || $pressionamento < 0) {
                return false;
            }

            $diferenca = abs($pressionamento - $evento['tempo_esperado_ms']);
            $maiorDiferenca = max($maiorDiferenca, $diferenca);
            $temposPressionamento[] = $pressionamento;

            if ($notaEsperada['tipo'] !== 'hold') {
                if ($soltagem !== null || $statusHold !== null) {
                    return false;
                }

                continue;
            }

            if ($statusHold === null) {
                if ($soltagem !== null || $registro['julgamento'] !== 'Miss') {
                    return false;
                }

                continue;
            }

            if (!in_array($statusHold, ['concluida', 'interrompida'], true)) {
                return false;
            }

            if (!is_numeric($soltagem)) {
                return false;
            }

            $soltagem = (float) $soltagem;

            if (!is_finite($soltagem) || $soltagem < $pressionamento) {
                return false;
            }

            $tempoFim = $evento['tempo_esperado_ms'] + (int) $notaEsperada['duracao_ms'];

            if ($statusHold === 'concluida' && $soltagem < $tempoFim) {
                return false;
            }

            if ($statusHold === 'interrompida' && $soltagem >= $tempoFim) {
                return false;
            }
        }

        $julgamento = $registro['julgamento'];

        if (!$ehAcorde) {
            if ($registro['origem'] === 'nota_perdida') {
                return $julgamento === 'Miss' &&
                    $notasRecebidas[0]['tempo_pressionamento_ms'] === null;
            }

            if ($algumaNotaNaoPressionada || count($temposPressionamento) !== 1) {
                return false;
            }

            $julgamentoEsperado = $this->identificarPrecisao($maiorDiferenca);

            return $julgamento === $julgamentoEsperado;
        }

        if ($julgamento === 'Miss') {
            $intervaloAcorde = count($temposPressionamento) > 1
                ? max($temposPressionamento) - min($temposPressionamento)
                : 0;

            // Um acorde pode falhar por falta de notas, diferença de tempo
            // entre teclas superior a 100 ms ou precisão fora da janela.
            return $algumaNotaNaoPressionada ||
                $intervaloAcorde > 100 ||
                $maiorDiferenca > 150;
        }

        if ($algumaNotaNaoPressionada || count($temposPressionamento) !== count($notasEsperadas)) {
            return false;
        }

        if (max($temposPressionamento) - min($temposPressionamento) > 100) {
            return false;
        }

        return $julgamento === $this->identificarPrecisao($maiorDiferenca);
    }

    /**
     * Identifica o julgamento correspondente à diferença de tempo.
     *
     * @param float $diferencaMs Diferença absoluta em milissegundos.
     * @return string Julgamento calculado.
     */
    private function identificarPrecisao(float $diferencaMs): string
    {
        if ($diferencaMs <= 50) {
            return 'Perfect';
        }

        if ($diferencaMs <= 100) {
            return 'Great';
        }

        if ($diferencaMs <= 150) {
            return 'Good';
        }

        return 'Miss';
    }

    /**
     * Calcula a pontuação, o combo máximo e as estatísticas.
     *
     * A ordem dos registros é preservada, pois ela determina
     * a aplicação dos multiplicadores durante a partida.
     *
     * @param array $historico Histórico validado.
     * @return array Resultado calculado.
     */
    private function calcularResultado(array $historico): array
    {
        $pontuacao = 0;
        $combo = 0;
        $comboMaximo = 0;
        $multiplicador = 1;

        $estatisticas = [
            'perfect' => 0,
            'great' => 0,
            'good' => 0,
            'miss' => 0
        ];

        $pontosBase = [
            'Perfect' => 100,
            'Great' => 75,
            'Good' => 50,
            'Miss' => 0
        ];

        foreach ($historico as $registro) {
            $julgamento = $registro['julgamento'];
            $chave = strtolower($julgamento);

            $estatisticas[$chave]++;

            if ($julgamento === 'Miss') {
                $combo = 0;
                $multiplicador = 1;
                continue;
            }

            $combo++;
            $comboMaximo = max($comboMaximo, $combo);

            if ($combo >= 50) {
                $multiplicador = 4;
            } elseif ($combo >= 20) {
                $multiplicador = 3;
            } elseif ($combo >= 10) {
                $multiplicador = 2;
            } else {
                $multiplicador = 1;
            }

            $pontuacao += $pontosBase[$julgamento] * $multiplicador;
        }

        $totalJulgamentos = array_sum($estatisticas);

        $pontosPrecisao =
            $estatisticas['perfect'] +
            ($estatisticas['great'] * 0.75) +
            ($estatisticas['good'] * 0.5);

        $precisao = $totalJulgamentos > 0
            ? ($pontosPrecisao / $totalJulgamentos) * 100
            : 0;

        return [
            'pontuacao' => $pontuacao,
            'combo_maximo' => $comboMaximo,
            'perfect' => $estatisticas['perfect'],
            'great' => $estatisticas['great'],
            'good' => $estatisticas['good'],
            'miss' => $estatisticas['miss'],
            'precisao' => round($precisao, 2)
        ];
    }

    /**
     * Carrega os dados necessários para exibir o resultado de uma partida.
     *
     * A partida precisa estar finalizada e pertencer ao usuário autenticado.
     *
     * @param int $idPartida Identificador da partida.
     * @return array|null Dados da partida, chart e música, ou null se não encontrados.
     */
    public function carregarResultado(int $idPartida): ?array
    {
        try {
            $partida = $this->buscarPorId($idPartida);

            if ($partida === null || $partida->getFinalizadaEm() === null) {
                return null;
            }

            $chart = new Chart();
            $chart->setIdChart($partida->getIdChart());

            if (!$chart->buscarPorId()) {
                return null;
            }

            $musica = new Musica();
            $musica->setIdMusica($chart->getIdMusica());

            if (!$musica->buscarPorId()) {
                return null;
            }

            return [
                'partida' => $partida,
                'chart' => $chart,
                'musica' => $musica
            ];
        } catch (PDOException $e) {
            error_log('Erro ao carregar resultado da partida: ' . $e->getMessage());
            return null;
        } catch (InvalidArgumentException $e) {
            error_log('Dados inválidos ao carregar resultado: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Lista o histórico de partidas do usuário autenticado.
     *
     * @return array Lista de partidas finalizadas.
     */
    public function listarHistorico(): array
    {
        try {
            $idUsuario = Autenticacao::obterIdUsuario();

            if ($idUsuario === null) {
                return [];
            }

            $partida = new Partida();

            return $partida->listarHistorico($idUsuario);
        } catch (PDOException $e) {
            error_log('Erro ao listar histórico de partidas: ' . $e->getMessage());
            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'Não foi possível carregar seu histórico de partidas.'
            ];

            return [];
        } catch (InvalidArgumentException $e) {
            error_log('Dados inválidos ao listar histórico: ' . $e->getMessage());
            return [];
        }
    }
}
