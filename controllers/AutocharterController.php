
<?php

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../models/Musica.php';
require_once __DIR__ . '/../models/Chart.php';
require_once __DIR__ . '/../models/EventoChart.php';

/**
 * Coordena o cadastro de músicas e a criação automática de charts.
 */
class AutocharterController
{
    private PDO $conexao;

    /**
     * Inicializa o controller com uma conexão PDO.
     *
     * @param PDO|null $conexao Conexão existente, caso disponível.
     * @throws PDOException Caso ocorra um erro na conexão.
     */
    public function __construct(?PDO $conexao = null)
    {
        $this->conexao = $conexao ?? Conexao::conectar();
    }

    /**
     * Cadastra uma música e seus quatro charts automaticamente.
     *
     * Toda a operação utiliza uma única transação para garantir
     * que a música e seus charts sejam cadastrados em conjunto.
     *
     * @param array $dadosMusica Dados da música.
     * @param array $charts Charts separados por dificuldade.
     * @return array Resultado da operação e IDs dos charts criados.
     */
    public function cadastrarMusicaComCharts(array $dadosMusica, array $charts): array
    {
        try {
            $this->validarDados($dadosMusica, $charts);

            $this->conexao->beginTransaction();

            // Cadastra a música.
            $musica = new Musica($this->conexao);

            $musica->setTitulo(trim($dadosMusica['titulo']));
            $musica->setArtista(trim($dadosMusica['artista']));
            $musica->setArquivoAudio($dadosMusica['arquivo_audio']);
            $musica->setDuracaoMs($dadosMusica['duracao_ms']);
            $musica->setAtivo(true);

            $idMusica = $musica->cadastrar();

            $idsCharts = [];

            $eventoChart = new EventoChart($this->conexao);

            // Cria um chart para cada dificuldade.
            foreach ($charts as $dificuldade => $dadosChart) {
                $chart = new Chart($this->conexao);

                $chart->setIdMusica($idMusica);
                $chart->setDificuldade($dificuldade);
                $chart->setBpm(
                    $dadosChart['bpm'] === null
                        ? null
                        : (float) $dadosChart['bpm']
                );
                $chart->setOffsetMs($dadosChart['offset_ms']);
                $chart->setStatus('rascunho');

                $idChart = $chart->cadastrar();

                // Salva os eventos e as notas do chart.
                $eventoChart->setIdChart($idChart);
                $eventoChart->substituirPorChart($dadosChart['eventos']);

                $idsCharts[$dificuldade] = $idChart;
            }

            $this->conexao->commit();

            return [
                'sucesso' => true,
                'mensagem' => 'Música e charts cadastrados com sucesso.',
                'id_musica' => $idMusica,
                'ids_charts' => $idsCharts
            ];
        } catch (InvalidArgumentException $erro) {
            if ($this->conexao->inTransaction()) {
                $this->conexao->rollBack();
            }

            return [
                'sucesso' => false,
                'mensagem' => $erro->getMessage()
            ];
        } catch (PDOException $erro) {
            if ($this->conexao->inTransaction()) {
                $this->conexao->rollBack();
            }

            error_log($erro->getMessage());

            return [
                'sucesso' => false,
                'mensagem' => 'Não foi possível cadastrar a música e seus charts.'
            ];
        } catch (Throwable $erro) {
            if ($this->conexao->inTransaction()) {
                $this->conexao->rollBack();
            }

            error_log($erro->getMessage());

            return [
                'sucesso' => false,
                'mensagem' => 'Ocorreu um erro inesperado durante o cadastro.'
            ];
        }
    }

    /**
     * Valida os dados básicos da música e dos charts.
     *
     * A validação detalhada dos eventos e das notas permanece
     * sob responsabilidade do model EventoChart.
     *
     * @param array $dadosMusica Dados da música.
     * @param array $charts Charts separados por dificuldade.
     * @return void
     * @throws InvalidArgumentException Caso os dados sejam inválidos.
     */
    private function validarDados(array $dadosMusica, array $charts): void
    {
        $camposObrigatorios = [
            'titulo',
            'artista',
            'arquivo_audio',
            'duracao_ms'
        ];

        foreach ($camposObrigatorios as $campo) {
            if (!isset($dadosMusica[$campo])) {
                throw new InvalidArgumentException(
                    "O campo {$campo} é obrigatório."
                );
            }
        }

        if (
            !is_string($dadosMusica['titulo'])
            || trim($dadosMusica['titulo']) === ''
        ) {
            throw new InvalidArgumentException('Informe um título válido.');
        }

        if (
            !is_string($dadosMusica['artista'])
            || trim($dadosMusica['artista']) === ''
        ) {
            throw new InvalidArgumentException('Informe um artista válido.');
        }

        if (
            !is_string($dadosMusica['arquivo_audio'])
            || trim($dadosMusica['arquivo_audio']) === ''
        ) {
            throw new InvalidArgumentException('O arquivo de áudio é inválido.');
        }

        if (!is_int($dadosMusica['duracao_ms']) || $dadosMusica['duracao_ms'] <= 0) {
            throw new InvalidArgumentException('A duração da música é inválida.');
        }

        $dificuldades = ['facil', 'normal', 'dificil', 'expert'];

        if (
            count($charts) !== count($dificuldades)
            || array_diff($dificuldades, array_keys($charts))
        ) {
            throw new InvalidArgumentException(
                'É necessário enviar os charts das quatro dificuldades.'
            );
        }

        foreach ($dificuldades as $dificuldade) {
            $dadosChart = $charts[$dificuldade];

            if (
                !isset($dadosChart['offset_ms'])
                || !is_int($dadosChart['offset_ms'])
            ) {
                throw new InvalidArgumentException(
                    "O offset do chart {$dificuldade} é inválido."
                );
            }

            if (
                !array_key_exists('bpm', $dadosChart)
                || (
                    $dadosChart['bpm'] !== null
                    && (
                        !is_numeric($dadosChart['bpm'])
                        || !is_finite((float) $dadosChart['bpm'])
                        || (float) $dadosChart['bpm'] <= 0
                    )
                )
            ) {
                throw new InvalidArgumentException(
                    "O BPM do chart {$dificuldade} é inválido."
                );
            }

            if (
                !isset($dadosChart['eventos'])
                || !is_array($dadosChart['eventos'])
            ) {
                throw new InvalidArgumentException(
                    "Os eventos do chart {$dificuldade} são inválidos."
                );
            }
        }
    }
}
