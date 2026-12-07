
<?php

require_once __DIR__ . '/../models/Musica.php';
require_once __DIR__ . '/../models/Chart.php';
require_once __DIR__ . '/../models/EventoChart.php';

/**
 * Coordena as operações necessárias ao editor de charts.
 */
class EditorController
{
    /**
     * Lista as músicas ativas disponíveis para edição.
     *
     * @return array Lista de músicas.
     */
    public function listarMusicas(): array
    {
        try {
            $musica = new Musica();

            return $musica->listar(true);
        } catch (PDOException $e) {
            error_log('Erro ao listar músicas no editor: ' . $e->getMessage());

            return [];
        }
    }

    /**
     * Lista todos os charts cadastrados para uma música.
     *
     * Inclui charts em rascunho e publicados.
     *
     * @param int $idMusica ID da música.
     * @return array Lista de charts.
     */
    public function listarChartsPorMusica(int $idMusica): array
    {
        if ($idMusica <= 0) {
            return [];
        }

        try {
            $chart = new Chart();
            $chart->setIdMusica($idMusica);

            return $chart->listarPorMusica(false);
        } catch (PDOException $e) {
            error_log('Erro ao listar charts no editor: ' . $e->getMessage());

            return [];
        } catch (InvalidArgumentException $e) {
            error_log('Dados inválidos ao listar charts: ' . $e->getMessage());

            return [];
        }
    }

    /**
     * Carrega um chart e seus eventos para edição.
     *
     * Confere se o chart pertence à música selecionada e se
     * essa música continua ativa no catálogo.
     *
     * @param int $idChart ID do chart.
     * @param int $idMusica ID da música selecionada.
     * @return array|null Dados do chart ou null se não encontrado.
     */
    public function carregarChart(int $idChart, int $idMusica): ?array
    {
        if ($idChart <= 0 || $idMusica <= 0) {
            return null;
        }

        try {
            $musica = new Musica();
            $musicas = $musica->listar(true);
            $dadosMusica = null;

            foreach ($musicas as $item) {
                if ((int) $item['id_musica'] === $idMusica) {
                    $dadosMusica = $item;
                    break;
                }
            }

            if ($dadosMusica === null) {
                return null;
            }

            $chart = new Chart();
            $chart->setIdChart($idChart);

            if (!$chart->buscarPorId()) {
                return null;
            }

            if ($chart->getIdMusica() !== $idMusica) {
                return null;
            }

            $eventoChart = new EventoChart();
            $eventoChart->setIdChart($idChart);

            return [
                'id_chart' => $chart->getIdChart(),
                'id_musica' => $chart->getIdMusica(),
                'dificuldade' => $chart->getDificuldade(),
                'bpm' => $chart->getBpm(),
                'offset_ms' => $chart->getOffsetMs(),
                'status' => $chart->getStatus(),
                'musica' => $dadosMusica,
                'eventos' => $eventoChart->listarPorChart()
            ];
        } catch (PDOException $e) {
            error_log('Erro ao carregar chart no editor: ' . $e->getMessage());

            return null;
        } catch (InvalidArgumentException $e) {
            error_log('Dados inválidos ao carregar chart: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Substitui os eventos de um chart pelos eventos recebidos.
     *
     * Verifica se o chart existe antes de solicitar a substituição
     * dos eventos ao model EventoChart.
     *
     * @param int $idChart Identificador do chart.
     * @param array $eventos Lista completa de eventos e respectivas notas.
     * @return array Resultado da operação, com status e mensagem.
     */
    public function salvarEventos(int $idChart, array $eventos): array
    {
        if ($idChart <= 0) {
            return [
                'sucesso' => false,
                'status' => 422,
                'mensagem' => 'O chart informado é inválido.'
            ];
        }

        try {
            $chart = new Chart();
            $chart->setIdChart($idChart);

            if (!$chart->buscarPorId()) {
                return [
                    'sucesso' => false,
                    'status' => 404,
                    'mensagem' => 'O chart informado não foi encontrado.'
                ];
            }

            $eventoChart = new EventoChart();
            $eventoChart->setIdChart($idChart);
            $eventoChart->substituirPorChart($eventos);

            return [
                'sucesso' => true,
                'status' => 200,
                'mensagem' => 'Chart salvo com sucesso.'
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'sucesso' => false,
                'status' => 422,
                'mensagem' => $e->getMessage()
            ];
        } catch (PDOException $e) {
            error_log('Erro ao salvar chart: ' . $e->getMessage());

            return [
                'sucesso' => false,
                'status' => 500,
                'mensagem' => 'Ocorreu um erro ao salvar o chart.'
            ];
        }
    }
}
