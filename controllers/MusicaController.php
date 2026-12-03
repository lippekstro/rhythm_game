
<?php

require_once __DIR__ . '/../models/Musica.php';
require_once __DIR__ . '/../models/Chart.php';

/**
 * Controla as operações relacionadas ao catálogo de músicas.
 */
class MusicaController
{
    /**
     * Lista as músicas disponíveis no catálogo e seus charts publicados.
     *
     * Retorna cada música acompanhada de um array com as dificuldades
     * disponíveis para jogar.
     *
     * @return array Lista de músicas com seus respectivos charts.
     */
    public function listar(): array
    {
        try {
            $musica = new Musica();
            $chart = new Chart();

            // Busca somente as músicas ativas.
            $musicas = $musica->listar();

            // Associa os charts publicados a cada música.
            foreach ($musicas as &$dadosMusica) {
                $chart->setIdMusica((int) $dadosMusica['id_musica']);

                $dadosMusica['charts'] = $chart->listarPorMusica(true);
            }

            // Libera a referência utilizada pelo foreach.
            unset($dadosMusica);

            return $musicas;
        } catch (PDOException $e) {
            error_log('Erro ao listar músicas: ' . $e->getMessage());

            $_SESSION['flash'] = [
                'tipo' => 'danger',
                'mensagem' => 'Não foi possível carregar o catálogo de músicas.'
            ];

            return [];
        }
    }
}
