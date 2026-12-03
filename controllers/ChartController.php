
<?php

require_once __DIR__ . '/../models/Chart.php';

/**
 * Controla as operações relacionadas aos charts das músicas.
 */
class ChartController
{
    /**
     * Lista os charts associados a uma música.
     *
     * @param int $idMusica Identificador da música.
     * @return array Lista de charts encontrados.
     */
    public function listarPorMusica(int $idMusica): array
    {
        try {
            $chart = new Chart();

            $chart->setIdMusica($idMusica);

            return $chart->listarPorMusica();
        } catch (PDOException $e) {
            error_log('Erro ao listar charts: ' . $e->getMessage());

            return [];
        }
    }

    /**
     * Lista somente os charts publicados de uma música.
     *
     * @param int $idMusica Identificador da música.
     * @return array Lista de charts publicados.
     */
    public function listarPublicadosPorMusica(int $idMusica): array
    {
        try {
            $chart = new Chart();

            $chart->setIdMusica($idMusica);

            return $chart->listarPorMusica(true);
        } catch (PDOException $e) {
            error_log('Erro ao listar charts publicados: ' . $e->getMessage());

            return [];
        }
    }
}
