
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const formulario = document.getElementById('form-autocharter');
    const inputArquivo = document.getElementById('arquivo-audio');
    const areaUpload = document.getElementById('area-upload');
    const painelAudio = document.getElementById('painel-audio');
    const previaAudio = document.getElementById('previa-audio');
    const nomeArquivo = document.getElementById('nome-arquivo');
    const informacoesAudio = document.getElementById('informacoes-audio');
    const mensagem = document.getElementById('mensagem-autocharter');
    const botaoRemover = document.getElementById('remover-audio');
    const botaoAnalisar = document.getElementById('analisar-audio');
    const painelAnalise = document.getElementById('painel-analise');

    const painelPreviaCharts = document.getElementById('painel-previa-charts');
    const timelinePreviaChart = document.getElementById('timeline-previa-chart');
    const tituloPreviaChart = document.getElementById('titulo-previa-chart');
    const estatisticasPreviaChart = document.getElementById('estatisticas-previa-chart');
    const abasCharts = document.getElementById('abas-charts');

    const inputTitulo = document.getElementById('titulo');
    const inputArtista = document.getElementById('artista');

    const botaoSalvar = document.getElementById('salvar-autocharter');
    const statusSalvamento = document.getElementById('status-salvamento');
    const linksEditorCharts = document.getElementById('links-editor-charts');

    let dificuldadeSelecionada = 'facil';

    let analiseAudio = null;
    let chartsGerados = null;
    let estatisticasCharts = null;

    const limiteArquivo = 20 * 1024 * 1024;
    let urlAudio = null;
    let duracaoMs = 0;

    /**
     * Exibe uma mensagem para o administrador.
     *
     * @param {string} texto Texto da mensagem.
     * @param {string} tipo Classe Bootstrap do alerta.
     */
    function exibirMensagem(texto, tipo = 'danger') {
        mensagem.textContent = texto;
        mensagem.className = `alert alert-${tipo}`;
    }

    /**
     * Oculta a mensagem exibida.
     */
    function ocultarMensagem() {
        mensagem.textContent = '';
        mensagem.className = 'alert d-none';
    }

    /**
     * Formata uma duração em milissegundos para minutos e segundos.
     *
     * @param {number} milissegundos Duração em milissegundos.
     * @returns {string} Duração formatada.
     */
    function formatarDuracao(milissegundos) {
        const totalSegundos = Math.floor(milissegundos / 1000);
        const minutos = Math.floor(totalSegundos / 60);
        const segundos = totalSegundos % 60;

        return `${String(minutos).padStart(2, '0')}:${String(segundos).padStart(2, '0')}`;
    }

    /**
     * Verifica extensão, tipo e tamanho do arquivo.
     *
     * @param {File} arquivo Arquivo selecionado.
     * @returns {boolean} Indica se o arquivo é permitido.
     */
    function validarArquivo(arquivo) {
        const extensao = arquivo.name.split('.').pop().toLowerCase();
        const extensoesPermitidas = ['mp3', 'ogg'];

        if (!extensoesPermitidas.includes(extensao)) {
            exibirMensagem('Selecione um arquivo MP3 ou OGG.');
            return false;
        }

        const tiposPermitidos = [
            'audio/mpeg',
            'audio/ogg',
            'application/ogg',
            ''
        ];

        if (!tiposPermitidos.includes(arquivo.type)) {
            exibirMensagem('O tipo do arquivo selecionado não é permitido.');
            return false;
        }

        if (arquivo.size <= 0 || arquivo.size > limiteArquivo) {
            exibirMensagem('O arquivo deve possuir no máximo 20 MB.');
            return false;
        }

        return true;
    }

    /**
     * Remove o áudio atualmente selecionado.
     */
    function removerAudio() {
        inputArquivo.value = '';
        previaAudio.pause();
        previaAudio.removeAttribute('src');
        previaAudio.load();
        painelPreviaCharts.classList.add('d-none');
        linksEditorCharts.replaceChildren();
        delete formulario.dataset.duracaoMs;

        if (urlAudio) {
            URL.revokeObjectURL(urlAudio);
            urlAudio = null;
        }

        duracaoMs = 0;
        painelAudio.classList.add('d-none');
        nomeArquivo.textContent = '';
        informacoesAudio.textContent = '';
        ocultarMensagem();

        botaoAnalisar.disabled = true;
        painelAnalise.classList.add('d-none');
        analiseAudio = null;
        chartsGerados = null;
        botaoSalvar.disabled = true;
        statusSalvamento.textContent = '';
    }

    /**
     * Carrega um arquivo e prepara sua prévia.
     *
     * @param {File} arquivo Arquivo selecionado.
     */
    function carregarArquivo(arquivo) {
        ocultarMensagem();

        if (!validarArquivo(arquivo)) {
            removerAudio();
            return;
        }

        botaoAnalisar.disabled = true;
        painelAnalise.classList.add('d-none');
        painelPreviaCharts.classList.add('d-none');
        analiseAudio = null;
        chartsGerados = null;
        botaoSalvar.disabled = true;
        statusSalvamento.textContent = '';
        linksEditorCharts.replaceChildren();

        if (urlAudio) {
            URL.revokeObjectURL(urlAudio);
        }

        urlAudio = URL.createObjectURL(arquivo);

        previaAudio.src = urlAudio;
        nomeArquivo.textContent = arquivo.name;
        informacoesAudio.textContent = 'Lendo informações do áudio...';
        painelAudio.classList.remove('d-none');

        previaAudio.addEventListener('loadedmetadata', function aoCarregar() {
            previaAudio.removeEventListener('loadedmetadata', aoCarregar);

            if (!Number.isFinite(previaAudio.duration) || previaAudio.duration <= 0) {
                removerAudio();
                exibirMensagem('Não foi possível identificar a duração do áudio.');
                return;
            }

            duracaoMs = Math.round(previaAudio.duration * 1000);

            formulario.dataset.duracaoMs = String(duracaoMs);

            botaoAnalisar.disabled = false;

            informacoesAudio.textContent =
                `${formatarDuracao(duracaoMs)} • ${(arquivo.size / 1024 / 1024).toFixed(2)} MB`;

            ocultarMensagem();
        });

        previaAudio.addEventListener('error', function aoFalhar() {
            removerAudio();
            exibirMensagem('Não foi possível reproduzir o arquivo selecionado.');
        }, { once: true });

        previaAudio.load();
    }

    inputArquivo.addEventListener('change', () => {
        const arquivo = inputArquivo.files[0];

        if (arquivo) {
            carregarArquivo(arquivo);
        }
    });

    botaoRemover.addEventListener('click', removerAudio);

    areaUpload.addEventListener('dragover', (evento) => {
        evento.preventDefault();
        areaUpload.classList.add('border-primary', 'bg-light');
    });

    areaUpload.addEventListener('dragleave', () => {
        areaUpload.classList.remove('border-primary', 'bg-light');
    });

    areaUpload.addEventListener('drop', (evento) => {
        evento.preventDefault();
        areaUpload.classList.remove('border-primary', 'bg-light');

        const arquivo = evento.dataTransfer.files[0];

        if (!arquivo) {
            return;
        }

        const transferencia = new DataTransfer();
        transferencia.items.add(arquivo);
        inputArquivo.files = transferencia.files;

        carregarArquivo(arquivo);
    });


    /**
     * Analisa a energia do áudio e estima sua estrutura rítmica.
     *
     * @param {AudioBuffer} audioBuffer Áudio decodificado pelo navegador.
     * @returns {Object} Dados estimados da análise.
     */
    function calcularAnaliseRitmica(audioBuffer) {
        const taxaAmostragem = audioBuffer.sampleRate;
        const quantidadeCanais = audioBuffer.numberOfChannels;
        const quantidadeAmostras = audioBuffer.length;

        // Cada quadro representa aproximadamente 10 milissegundos.
        const tamanhoQuadro = Math.round(taxaAmostragem * 0.01);
        const duracaoQuadroMs = tamanhoQuadro / taxaAmostragem * 1000;
        const quantidadeQuadros = Math.ceil(quantidadeAmostras / tamanhoQuadro);

        const canais = [];

        for (let canal = 0; canal < quantidadeCanais; canal++) {
            canais.push(audioBuffer.getChannelData(canal));
        }

        // Calcula a energia RMS de cada quadro do áudio.
        const envelope = new Float32Array(quantidadeQuadros);

        for (let quadro = 0; quadro < quantidadeQuadros; quadro++) {
            const inicio = quadro * tamanhoQuadro;
            const fim = Math.min(inicio + tamanhoQuadro, quantidadeAmostras);

            let somaQuadrados = 0;
            let totalAmostras = 0;

            for (let amostra = inicio; amostra < fim; amostra++) {
                for (let canal = 0; canal < quantidadeCanais; canal++) {
                    const valor = canais[canal][amostra];

                    somaQuadrados += valor * valor;
                    totalAmostras++;
                }
            }

            envelope[quadro] = totalAmostras > 0
                ? Math.sqrt(somaQuadrados / totalAmostras)
                : 0;
        }

        // Suaviza pequenas oscilações de energia.
        const suavizado = new Float32Array(quantidadeQuadros);

        for (let i = 0; i < quantidadeQuadros; i++) {
            const inicio = Math.max(0, i - 1);
            const fim = Math.min(quantidadeQuadros - 1, i + 1);

            let soma = 0;

            for (let j = inicio; j <= fim; j++) {
                soma += envelope[j];
            }

            suavizado[i] = soma / (fim - inicio + 1);
        }

        // Considera apenas os aumentos de energia.
        const ataques = new Float32Array(quantidadeQuadros);

        let somaAtaques = 0;
        let maiorAtaque = 0;

        for (let i = 1; i < quantidadeQuadros; i++) {
            const aumento = Math.max(0, suavizado[i] - suavizado[i - 1]);

            ataques[i] = aumento;
            somaAtaques += aumento;
            maiorAtaque = Math.max(maiorAtaque, aumento);
        }

        if (maiorAtaque <= 0) {
            throw new Error('Não foram identificadas variações suficientes no áudio.');
        }

        // Centraliza os valores para calcular a autocorrelação.
        const mediaAtaques = somaAtaques / quantidadeQuadros;
        const centralizado = new Float32Array(quantidadeQuadros);

        for (let i = 0; i < quantidadeQuadros; i++) {
            centralizado[i] = ataques[i] - mediaAtaques;
        }

        const quadrosPorSegundo = taxaAmostragem / tamanhoQuadro;

        // Considera BPM entre 50 e 200 nesta primeira versão.
        const atrasoMinimo = Math.max(
            2,
            Math.floor(quadrosPorSegundo * 60 / 200)
        );

        const atrasoMaximo = Math.min(
            Math.ceil(quadrosPorSegundo * 60 / 50),
            Math.floor(quantidadeQuadros / 2)
        );

        let melhorAtraso = 0;
        let melhorCorrelacao = -Infinity;

        // Procura o intervalo que apresenta maior repetição rítmica.
        for (let atraso = atrasoMinimo; atraso <= atrasoMaximo; atraso++) {
            let produto = 0;
            let energiaAtual = 0;
            let energiaAnterior = 0;

            for (let i = atraso; i < quantidadeQuadros; i++) {
                const atual = centralizado[i];
                const anterior = centralizado[i - atraso];

                produto += atual * anterior;
                energiaAtual += atual * atual;
                energiaAnterior += anterior * anterior;
            }

            const denominador = Math.sqrt(energiaAtual * energiaAnterior);

            const correlacao = denominador > 0
                ? produto / denominador
                : 0;

            if (correlacao > melhorCorrelacao) {
                melhorCorrelacao = correlacao;
                melhorAtraso = atraso;
            }
        }

        if (melhorAtraso === 0) {
            throw new Error('Não foi possível estimar o BPM desta música.');
        }

        // Procura a fase da grade que melhor coincide com os ataques.
        let melhorFase = 0;
        let maiorEnergiaFase = -Infinity;

        for (let fase = 0; fase < melhorAtraso; fase++) {
            let energiaFase = 0;

            for (
                let quadro = fase;
                quadro < quantidadeQuadros;
                quadro += melhorAtraso
            ) {
                energiaFase += ataques[quadro];
            }

            if (energiaFase > maiorEnergiaFase) {
                maiorEnergiaFase = energiaFase;
                melhorFase = fase;
            }
        }

        const intervaloMs = melhorAtraso * duracaoQuadroMs;
        const bpm = 60000 / intervaloMs;

        // Cria as batidas estimadas e guarda a intensidade relativa.
        const batidas = [];

        for (
            let quadro = melhorFase;
            quadro < quantidadeQuadros;
            quadro += melhorAtraso
        ) {
            batidas.push({
                tempo_ms: Math.round(quadro * duracaoQuadroMs),
                intensidade: Number((ataques[quadro] / maiorAtaque).toFixed(3))
            });
        }

        return {
            bpm: Number(bpm.toFixed(2)),
            intervalo_ms: Math.round(intervaloMs),
            duracao_ms: Math.round(audioBuffer.duration * 1000),
            correlacao: Number(melhorCorrelacao.toFixed(3)),
            batidas: batidas
        };
    }

    /**
 * Gera um valor pseudoaleatório estável para variar os padrões.
 *
 * @param {number} indice Índice da batida.
 * @param {number} subdivisao Índice da subdivisão.
 * @param {number} dificuldade Identificador numérico da dificuldade.
 * @returns {number} Valor entre zero e um.
 */
    function obterVariacao(indice, subdivisao, dificuldade) {
        const valor = Math.sin(
            (indice + 1) * 12.9898 +
            (subdivisao + 1) * 78.233 +
            dificuldade * 37.719
        ) * 43758.5453;

        return valor - Math.floor(valor);
    }

    /**
     * Escolhe uma pista evitando repetir a anterior e respeitando holds ativos.
     *
     * @param {number} pistaPreferida Pista inicialmente desejada.
     * @param {number} tempoMs Tempo do evento.
     * @param {number[]} fimHoldPorPista Final dos holds em cada pista.
     * @param {number} ultimaPista Última pista utilizada.
     * @returns {number|null} Pista escolhida ou null se todas estiverem ocupadas.
     */
    function escolherPista(pistaPreferida, tempoMs, fimHoldPorPista, ultimaPista) {
        let pistaDisponivel = null;

        for (let tentativa = 0; tentativa < 5; tentativa++) {
            const pista = ((pistaPreferida - 1 + tentativa) % 5) + 1;

            if (fimHoldPorPista[pista] <= tempoMs) {
                if (pista !== ultimaPista) {
                    return pista;
                }

                pistaDisponivel = pista;
            }
        }

        return pistaDisponivel;
    }


    /**
     * Gera os eventos de um chart a partir das batidas analisadas.
     *
     * @param {Object} analise Resultado da análise rítmica.
     * @param {Object} configuracao Parâmetros da dificuldade.
     * @param {number} dificuldade Identificador numérico da dificuldade.
     * @returns {Array} Eventos e respectivas notas.
     */
    function gerarEventosDificuldade(analise, configuracao, dificuldade) {
        const eventosPorTempo = new Map();
        const fimHoldPorPista = [0, 0, 0, 0, 0, 0];
        let candidatosAcorde = 0;
        let aprovadosProbabilidadeAcorde = 0;
        let acordesGerados = 0;

        let ultimaPista = 0;
        let ultimoHoldMs = -Infinity;

        /**
         * Insere uma nota no evento correspondente ao tempo.
         *
         * @param {number} tempoMs Tempo da nota.
         * @param {number} pista Pista da nota.
         * @param {string} tipo Tipo da nota.
         * @param {number} duracaoMs Duração da nota.
         */
        function adicionarNota(tempoMs, pista, tipo = 'tap', duracaoMs = 0) {
            if (!eventosPorTempo.has(tempoMs)) {
                eventosPorTempo.set(tempoMs, {
                    tempo_ms: tempoMs,
                    notas: []
                });
            }

            const evento = eventosPorTempo.get(tempoMs);

            if (evento.notas.some(nota => nota.pista === pista)) {
                return;
            }

            evento.notas.push({
                pista: pista,
                tipo: tipo,
                duracao_ms: duracaoMs
            });
        }

        analise.batidas.forEach((batida, indice) => {
            const intensidade = batida.intensidade;
            const tempoBase = batida.tempo_ms;

            // Batidas fracas podem ser descartadas conforme a dificuldade.
            if (
                intensidade < configuracao.limiteBatidaPrincipal &&
                obterVariacao(indice, 20, dificuldade) >
                configuracao.chanceBatidaFraca
            ) {
                return;
            }

            const candidatos = [{
                tempo_ms: tempoBase,
                intensidade: intensidade,
                subdivisao: 0
            }];

            // Cria subdivisões entre a batida atual e a próxima.
            for (
                let subdivisao = 1;
                subdivisao < configuracao.subdivisoes;
                subdivisao++
            ) {
                const proximaBatida = analise.batidas[indice + 1];

                if (!proximaBatida) {
                    continue;
                }

                const intensidadeSubdivisao =
                    (intensidade + proximaBatida.intensidade) / 2;

                const variacao = obterVariacao(
                    indice,
                    subdivisao,
                    dificuldade
                );

                if (
                    intensidadeSubdivisao < configuracao.limiteSubdivisao ||
                    variacao > configuracao.densidadeSubdivisao
                ) {
                    continue;
                }

                const tempoMs = Math.round(
                    tempoBase +
                    (proximaBatida.tempo_ms - tempoBase) *
                    subdivisao / configuracao.subdivisoes
                );

                candidatos.push({
                    tempo_ms: tempoMs,
                    intensidade: intensidadeSubdivisao,
                    subdivisao: subdivisao
                });
            }

            candidatos.forEach(candidato => {
                const tempoMs = candidato.tempo_ms;

                if (
                    tempoMs >= analise.duracao_ms ||
                    (eventosPorTempo.has(tempoMs) &&
                        candidato.subdivisao !== 0)
                ) {
                    return;
                }

                const pistaPreferida =
                    ((indice * 2 + candidato.subdivisao + dificuldade) % 5) + 1;

                const pista = escolherPista(
                    pistaPreferida,
                    tempoMs,
                    fimHoldPorPista,
                    ultimaPista
                );

                if (pista === null) {
                    return;
                }

                let tipo = 'tap';
                let duracaoMs = 0;

                // Verifica se existe espaço temporal para gerar outro hold.
                const intervaloMinimoHold =
                    analise.intervalo_ms * configuracao.intervaloHold;

                const tempoDesdeUltimoHold = tempoMs - ultimoHoldMs;

                const podeSerHold =
                    candidato.subdivisao === 0 &&
                    configuracao.intervaloHold > 0 &&
                    candidato.intensidade >= configuracao.limiteHold &&
                    tempoDesdeUltimoHold >= intervaloMinimoHold &&
                    obterVariacao(indice, 30, dificuldade) <= configuracao.chanceHold;

                if (podeSerHold) {
                    const duracaoHold = Math.min(
                        Math.round(
                            analise.intervalo_ms *
                            configuracao.multiplicadorDuracaoHold
                        ),
                        analise.duracao_ms - tempoMs
                    );

                    if (duracaoHold >= 200) {
                        tipo = 'hold';
                        duracaoMs = duracaoHold;

                        fimHoldPorPista[pista] = tempoMs + duracaoMs;
                        ultimoHoldMs = tempoMs;
                    }
                }


                adicionarNota(tempoMs, pista, tipo, duracaoMs);

                ultimaPista = pista;

                // Acordes só podem ser criados em batidas principais cuja primeira nota seja tap.
                const candidatoElegivelAcorde =
                    tipo === 'tap' &&
                    candidato.subdivisao === 0 &&
                    configuracao.chanceAcorde > 0 &&
                    candidato.intensidade >= configuracao.limiteAcorde;

                if (candidatoElegivelAcorde) {
                    candidatosAcorde++;

                    const passouProbabilidade =
                        obterVariacao(indice, 10, dificuldade) <=
                        configuracao.chanceAcorde;

                    if (passouProbabilidade) {
                        aprovadosProbabilidadeAcorde++;

                        const segundaPistaPreferida = (pista % 5) + 1;
                        let segundaPista = null;

                        for (let tentativa = 0; tentativa < 5; tentativa++) {
                            const pistaCandidata =
                                ((segundaPistaPreferida - 1 + tentativa) % 5) + 1;

                            if (
                                pistaCandidata !== pista &&
                                fimHoldPorPista[pistaCandidata] <= tempoMs
                            ) {
                                segundaPista = pistaCandidata;
                                break;
                            }
                        }

                        if (segundaPista !== null) {
                            adicionarNota(tempoMs, segundaPista);
                            acordesGerados++;
                        }
                    }
                }


            });
        });

        console.log(`Diagnóstico de acordes - ${dificuldade}`, {
            candidatosAcorde,
            aprovadosProbabilidadeAcorde,
            acordesGerados
        });

        return Array.from(eventosPorTempo.values())
            .filter(evento => evento.notas.length > 0)
            .sort((a, b) => a.tempo_ms - b.tempo_ms)
            .map(evento => ({
                tempo_ms: evento.tempo_ms,
                notas: evento.notas.sort((a, b) => a.pista - b.pista)
            }));
    }

    /**
     * Gera os quatro charts com padrões específicos de dificuldade.
     *
     * @param {Object} analise Resultado da análise rítmica.
     * @returns {Object} Charts separados por dificuldade.
     */
    function gerarChartsAutomaticos(analise) {
        if (
            !analise ||
            !Array.isArray(analise.batidas) ||
            analise.batidas.length === 0
        ) {
            throw new Error('Não existem batidas suficientes para gerar os charts.');
        }

        const configuracoes = {
            facil: {
                subdivisoes: 1,
                densidadeSubdivisao: 0,
                limiteSubdivisao: 1,

                limiteBatidaPrincipal: 0,
                chanceBatidaFraca: 1,

                chanceAcorde: 0,
                limiteAcorde: 1,

                intervaloHold: 24,
                chanceHold: 0.35,
                limiteHold: 0.55,
                multiplicadorDuracaoHold: 1.0
            },

            normal: {
                subdivisoes: 2,
                densidadeSubdivisao: 0.35,
                limiteSubdivisao: 0.22,

                limiteBatidaPrincipal: 0.25,
                chanceBatidaFraca: 0.70,

                chanceAcorde: 0.25,
                limiteAcorde: 0.60,

                intervaloHold: 16,
                chanceHold: 0.50,
                limiteHold: 0.50,
                multiplicadorDuracaoHold: 1.15
            },

            dificil: {
                subdivisoes: 2,
                densidadeSubdivisao: 0.60,
                limiteSubdivisao: 0.16,

                limiteBatidaPrincipal: 0.20,
                chanceBatidaFraca: 0.85,

                chanceAcorde: 0.40,
                limiteAcorde: 0.50,

                intervaloHold: 10,
                chanceHold: 0.65,
                limiteHold: 0.45,
                multiplicadorDuracaoHold: 1.20
            },

            expert: {
                subdivisoes: 4,
                densidadeSubdivisao: 0.82,
                limiteSubdivisao: 0.10,

                limiteBatidaPrincipal: 0.15,
                chanceBatidaFraca: 1,

                chanceAcorde: 0.55,
                limiteAcorde: 0.40,

                intervaloHold: 6,
                chanceHold: 0.80,
                limiteHold: 0.40,
                multiplicadorDuracaoHold: 1.25
            }
        };

        const charts = {};

        Object.entries(configuracoes).forEach(([dificuldade, configuracao], indice) => {
            charts[dificuldade] = gerarEventosDificuldade(
                analise,
                configuracao,
                indice + 1
            );
        });

        return {
            charts: charts,
            estatisticas: Object.fromEntries(
                Object.entries(charts).map(([dificuldade, eventos]) => [
                    dificuldade,
                    calcularEstatisticasChart(eventos, analise.duracao_ms)
                ])
            )
        };
    }

    /**
     * Desenha a prévia visual de um chart utilizando Canvas.
     *
     * @param {string} dificuldade Dificuldade selecionada.
     */
    function renderizarPreviaChart(dificuldade) {
        const eventos = chartsGerados[dificuldade];

        if (!eventos) {
            return;
        }

        const nomes = {
            facil: 'Fácil',
            normal: 'Normal',
            dificil: 'Difícil',
            expert: 'Expert'
        };

        const cores = [
            '#22c55e',
            '#ef4444',
            '#eab308',
            '#3b82f6',
            '#f97316'
        ];

        const duracao = analiseAudio.duracao_ms;
        const largura = Math.max(900, Math.min(20000, duracao / 1000 * 80));
        const altura = 310;
        const margemEsquerda = 55;
        const margemDireita = 20;
        const margemSuperior = 30;
        const alturaPista = 52;
        const larguraUtil = largura - margemEsquerda - margemDireita;

        const estatisticas = estatisticasCharts[dificuldade];

        const nomesPistas = ['A', 'S', 'D', 'J', 'K'];

        const resumoPistas = estatisticas.distribuicaoPistas
            .map((pista, indice) => {
                return `${nomesPistas[indice]}: ${pista.percentual.toFixed(1)}%`;
            })
            .join(' • ');

        const resumoSequencias =
            `${estatisticas.repeticoes} repetições • ` +
            `${estatisticas.alternancias} alternâncias • ` +
            `${estatisticas.saltos} saltos (2+ pistas) • ` +
            `${estatisticas.sequenciaMaxima} eventos na maior sequência`;

        const resumoMovimentos =
            `Distância média entre pistas: ` +
            `${estatisticas.distanciaMedia.toFixed(2)}`;

        tituloPreviaChart.textContent = nomes[dificuldade];

        estatisticasPreviaChart.textContent =
            `${estatisticas.totalEventos} eventos • ` +
            `${estatisticas.totalNotas} notas • ` +
            `${estatisticas.totalTaps} taps • ` +
            `${estatisticas.totalHolds} holds • ` +
            `${estatisticas.totalAcordes} acordes`;

        const resumoDensidade =
            `${estatisticas.notasPorMinuto.toFixed(1)} notas/min • ` +
            `${estatisticas.eventosPorMinuto.toFixed(1)} eventos/min • ` +
            `${Math.round(estatisticas.intervaloMedioMs)} ms entre eventos`;

        estatisticasPreviaChart.textContent += ' • ' + resumoDensidade;

        estatisticasPreviaChart.textContent +=
            ' • Pistas: ' + resumoPistas;

        estatisticasPreviaChart.textContent +=
            '\nSequências: ' + resumoSequencias +
            '\n' + resumoMovimentos;

        estatisticasPreviaChart.style.whiteSpace = 'pre-line';

        timelinePreviaChart.replaceChildren();

        const canvas = document.createElement('canvas');

        canvas.width = largura;
        canvas.height = altura;
        canvas.style.width = `${largura}px`;
        canvas.style.height = `${altura}px`;
        canvas.style.display = 'block';

        const contexto = canvas.getContext('2d');

        if (!contexto) {
            exibirMensagem('Não foi possível desenhar a prévia do chart.');
            return;
        }

        // Fundo da timeline.
        contexto.fillStyle = '#212529';
        contexto.fillRect(0, 0, largura, altura);

        // Desenha as cinco pistas.
        for (let indice = 0; indice < 5; indice++) {
            const y = margemSuperior + indice * alturaPista;

            contexto.fillStyle = indice % 2 === 0
                ? '#343a40'
                : '#2b3035';

            contexto.fillRect(
                margemEsquerda,
                y,
                larguraUtil,
                alturaPista
            );

            contexto.fillStyle = cores[indice];
            contexto.font = 'bold 14px Arial';
            contexto.textAlign = 'center';
            contexto.textBaseline = 'middle';

            contexto.fillText(
                ['A', 'S', 'D', 'J', 'K'][indice],
                25,
                y + alturaPista / 2
            );

            contexto.strokeStyle = '#495057';
            contexto.beginPath();
            contexto.moveTo(margemEsquerda, y + alturaPista);
            contexto.lineTo(largura - margemDireita, y + alturaPista);
            contexto.stroke();
        }

        // Desenha as marcações de tempo.
        const intervaloGrade = duracao > 120000 ? 10000 : 5000;

        contexto.font = '11px Arial';
        contexto.textAlign = 'center';
        contexto.textBaseline = 'middle';
        contexto.fillStyle = '#adb5bd';

        for (let tempo = 0; tempo <= duracao; tempo += intervaloGrade) {
            const x = margemEsquerda + (tempo / duracao) * larguraUtil;

            contexto.strokeStyle = '#6c757d';
            contexto.beginPath();
            contexto.moveTo(x, margemSuperior);
            contexto.lineTo(x, margemSuperior + alturaPista * 5);
            contexto.stroke();

            contexto.fillText(
                formatarDuracao(tempo),
                x,
                15
            );
        }

        // Desenha as notas e os holds.
        eventos.forEach(evento => {
            const x = margemEsquerda +
                (evento.tempo_ms / duracao) * larguraUtil;

            evento.notas.forEach(nota => {
                const indicePista = nota.pista - 1;

                if (indicePista < 0 || indicePista > 4) {
                    return;
                }

                const y = margemSuperior +
                    indicePista * alturaPista +
                    alturaPista / 2;

                contexto.fillStyle = cores[indicePista];

                if (nota.tipo === 'hold') {
                    const larguraHold = Math.max(
                        8,
                        (nota.duracao_ms / duracao) * larguraUtil
                    );

                    contexto.beginPath();
                    contexto.roundRect(
                        x,
                        y - 7,
                        Math.min(larguraHold, largura - x - margemDireita),
                        14,
                        6
                    );
                    contexto.fill();

                    // Cabeça da nota Hold.
                    contexto.beginPath();
                    contexto.arc(x, y, 8, 0, Math.PI * 2);
                    contexto.fill();
                } else {
                    contexto.beginPath();
                    contexto.arc(x, y, 7, 0, Math.PI * 2);
                    contexto.fill();
                }

                // Contorno para destacar as notas.
                contexto.strokeStyle = '#ffffff';
                contexto.lineWidth = 1;
                contexto.stroke();
            });
        });

        timelinePreviaChart.replaceChildren(canvas);
        timelinePreviaChart.style.width = `${largura}px`;
    }

    /**
     * Alterna entre as dificuldades na prévia.
     */
    abasCharts.addEventListener('click', evento => {
        const botao = evento.target.closest('[data-dificuldade]');

        if (!botao || !chartsGerados) {
            return;
        }

        dificuldadeSelecionada = botao.dataset.dificuldade;

        abasCharts.querySelectorAll('[data-dificuldade]').forEach(aba => {
            aba.classList.toggle('active', aba === botao);
        });

        renderizarPreviaChart(dificuldadeSelecionada);
    });

    /**
     * Calcula estatísticas de um chart gerado.
     *
     * @param {Array} eventos Eventos e respectivas notas.
     * @param {number} duracaoMs Duração total da música em milissegundos.
     * @returns {Object} Estatísticas do chart.
     */
    function calcularEstatisticasChart(eventos, duracaoMs) {
        let totalNotas = 0;
        let totalTaps = 0;
        let totalHolds = 0;
        let totalAcordes = 0;

        const quantidadePorPista = [0, 0, 0, 0, 0];

        eventos.forEach(evento => {
            totalNotas += evento.notas.length;

            if (evento.notas.length > 1) {
                totalAcordes++;
            }

            evento.notas.forEach(nota => {
                if (nota.tipo === 'hold') {
                    totalHolds++;
                } else {
                    totalTaps++;
                }

                if (nota.pista >= 1 && nota.pista <= 5) {
                    quantidadePorPista[nota.pista - 1]++;
                }
            });
        });

        const duracaoMinutos = duracaoMs / 60000;

        let intervaloMedioMs = 0;

        if (eventos.length > 1) {
            const somaIntervalos = eventos.slice(1).reduce(
                (total, evento, indice) => {
                    return total + (
                        evento.tempo_ms - eventos[indice].tempo_ms
                    );
                },
                0
            );

            intervaloMedioMs = somaIntervalos / (eventos.length - 1);
        }

        // Analisa as transições entre eventos consecutivos.
        let repeticoes = 0;
        let alternancias = 0;
        let saltos = 0;
        let distanciaTotal = 0;
        let transicoesPistasSimples = 0;

        let sequenciaAtual = eventos.length > 0 ? 1 : 0;
        let sequenciaMaxima = sequenciaAtual;

        for (let indice = 1; indice < eventos.length; indice++) {
            const pistasAnteriores = eventos[indice - 1].notas.map(
                nota => nota.pista
            );

            const pistasAtuais = eventos[indice].notas.map(
                nota => nota.pista
            );

            const possuiRepeticao = pistasAtuais.some(
                pista => pistasAnteriores.includes(pista)
            );

            if (possuiRepeticao) {
                repeticoes++;
                sequenciaAtual = 1;
            } else {
                sequenciaAtual++;
                sequenciaMaxima = Math.max(
                    sequenciaMaxima,
                    sequenciaAtual
                );
            }

            // Alternâncias e saltos são medidos entre eventos de nota única.
            if (pistasAnteriores.length === 1 && pistasAtuais.length === 1) {
                const distancia = Math.abs(
                    pistasAtuais[0] - pistasAnteriores[0]
                );

                transicoesPistasSimples++;

                if (distancia > 0) {
                    alternancias++;
                }

                if (distancia >= 2) {
                    saltos++;
                }

                distanciaTotal += distancia;
            }
        }

        const distribuicaoPistas = quantidadePorPista.map(
            (quantidade, indice) => ({
                pista: indice + 1,
                quantidade,
                percentual: totalNotas > 0
                    ? (quantidade / totalNotas) * 100
                    : 0
            })
        );

        return {
            totalEventos: eventos.length,
            totalNotas,
            totalTaps,
            totalHolds,
            totalAcordes,
            repeticoes,
            alternancias,
            saltos,
            distanciaMedia: transicoesPistasSimples > 0
                ? distanciaTotal / transicoesPistasSimples
                : 0,
            sequenciaMaxima,
            notasPorMinuto: duracaoMinutos > 0
                ? totalNotas / duracaoMinutos
                : 0,
            eventosPorMinuto: duracaoMinutos > 0
                ? eventos.length / duracaoMinutos
                : 0,
            intervaloMedioMs,
            distribuicaoPistas
        };
    }

    /**
     * Decodifica e analisa o arquivo de áudio selecionado.
     *
     * @returns {Promise<void>}
     */
    async function analisarAudio() {
        const arquivo = inputArquivo.files[0];

        if (!arquivo) {
            exibirMensagem('Selecione um arquivo de áudio primeiro.');
            return;
        }

        const AudioContexto = window.AudioContext || window.webkitAudioContext;

        if (!AudioContexto) {
            exibirMensagem('Seu navegador não oferece suporte à Web Audio API.');
            return;
        }

        let contextoAudio = null;

        botaoAnalisar.disabled = true;
        botaoAnalisar.textContent = 'Analisando áudio...';

        ocultarMensagem();
        painelAnalise.classList.add('d-none');

        try {
            contextoAudio = new AudioContexto();

            const dadosArquivo = await arquivo.arrayBuffer();
            const audioBuffer = await contextoAudio.decodeAudioData(dadosArquivo);

            analiseAudio = calcularAnaliseRitmica(audioBuffer);
            const resultadoGeracao = gerarChartsAutomaticos(analiseAudio);

            chartsGerados = resultadoGeracao.charts;
            estatisticasCharts = resultadoGeracao.estatisticas;

            console.log('Charts gerados:', chartsGerados);
            console.log('Tipo:', typeof chartsGerados);

            dificuldadeSelecionada = 'facil';

            abasCharts.querySelectorAll('[data-dificuldade]').forEach(aba => {
                aba.classList.toggle(
                    'active',
                    aba.dataset.dificuldade === dificuldadeSelecionada
                );
            });

            painelPreviaCharts.classList.remove('d-none');

            botaoSalvar.disabled = false;
            statusSalvamento.textContent = '';

            renderizarPreviaChart(dificuldadeSelecionada);

            document.getElementById('resultado-bpm').textContent =
                analiseAudio.bpm;

            document.getElementById('resultado-intervalo').textContent =
                analiseAudio.intervalo_ms;

            document.getElementById('resultado-batidas').textContent =
                analiseAudio.batidas.length;

            document.getElementById('resultado-duracao').textContent =
                formatarDuracao(analiseAudio.duracao_ms);

            const resumoCharts = Object.entries(estatisticasCharts)
                .map(([dificuldade, estatisticas]) => {
                    return `${dificuldade}: ${estatisticas.totalEventos} eventos, ` +
                        `${estatisticas.totalNotas} notas`;
                })
                .join(' | ');

            document.getElementById('observacao-analise').textContent =
                'O BPM é uma estimativa baseada na repetição dos ataques de energia. ' +
                'Em músicas com ritmos ambíguos, o valor pode corresponder à metade ' +
                'ou ao dobro do andamento percebido. ' +
                'Charts gerados: ' + resumoCharts;

            painelAnalise.classList.remove('d-none');

        } catch (erro) {
            console.error('Erro na análise do áudio:', erro);

            painelPreviaCharts.classList.add('d-none');
            analiseAudio = null;
            chartsGerados = null;
            estatisticasCharts = null;

            exibirMensagem(
                erro.message || 'Não foi possível analisar o áudio.'
            );

        } finally {
            try {
                if (contextoAudio && contextoAudio.state !== 'closed') {
                    await contextoAudio.close();
                }
            } catch (erro) {
                console.warn('Não foi possível fechar o contexto de áudio:', erro);
            } finally {
                botaoAnalisar.disabled = false;
                botaoAnalisar.textContent = 'Analisar novamente';
            }
        }
    }

    /**
 * Envia a música e os quatro charts gerados para o servidor.
 *
 * @returns {Promise<void>}
 */
    async function salvarMusicaECharts() {
        if (!analiseAudio || !chartsGerados) {
            statusSalvamento.textContent = 'Gere os charts antes de salvar.';
            return;
        }

        if (!formulario.reportValidity()) {
            return;
        }

        const arquivo = inputArquivo.files[0];

        if (!arquivo) {
            statusSalvamento.textContent = 'Selecione um arquivo de áudio.';
            return;
        }

        const dificuldades = ['facil', 'normal', 'dificil', 'expert'];

        const charts = {};

        dificuldades.forEach(dificuldade => {
            charts[dificuldade] = {
                bpm: analiseAudio.bpm,
                offset_ms: 0,
                eventos: chartsGerados[dificuldade]
            };
        });

        const dadosFormulario = new FormData();

        dadosFormulario.append('titulo', inputTitulo.value.trim());
        dadosFormulario.append('artista', inputArtista.value.trim());
        dadosFormulario.append('duracao_ms', String(duracaoMs));
        dadosFormulario.append('charts', JSON.stringify(charts));
        dadosFormulario.append('arquivo_audio', arquivo);

        botaoSalvar.disabled = true;
        statusSalvamento.textContent = 'Salvando música e charts...';

        try {
            const resposta = await fetch('processar-autocharter.php', {
                method: 'POST',
                headers: {
                    'X-CSRF-Token': formulario.dataset.tokenCsrf
                },
                body: dadosFormulario
            });

            const resultado = await resposta.json();

            if (!resposta.ok || !resultado.sucesso) {
                throw new Error(
                    resultado.mensagem || 'Não foi possível salvar a música.'
                );
            }

            statusSalvamento.textContent = resultado.mensagem;

            botaoSalvar.textContent = 'Salvo com sucesso';

            exibirLinksEditor(
                Number(resultado.id_musica),
                resultado.ids_charts
            );
        } catch (erro) {
            statusSalvamento.textContent = erro.message;

            botaoSalvar.disabled = false;
        }
    }

    /**
 * Exibe links para editar os quatro charts cadastrados.
 *
 * @param {number} idMusica ID da música cadastrada.
 * @param {Object} idsCharts IDs dos charts separados por dificuldade.
 * @returns {void}
 */
    function exibirLinksEditor(idMusica, idsCharts) {
        const dificuldades = {
            facil: 'Fácil',
            normal: 'Normal',
            dificil: 'Difícil',
            expert: 'Expert'
        };

        linksEditorCharts.replaceChildren();

        Object.entries(dificuldades).forEach(([dificuldade, nome]) => {
            const idChart = Number(idsCharts[dificuldade]);

            if (!Number.isInteger(idChart) || idChart <= 0) {
                return;
            }

            const link = document.createElement('a');

            const parametros = new URLSearchParams({
                id_musica: String(idMusica),
                id_chart: String(idChart)
            });

            link.href = `editor.php?${parametros.toString()}`;
            link.className = 'btn btn-outline-primary btn-sm';
            link.textContent = `Editar ${nome}`;

            linksEditorCharts.appendChild(link);
        });
    }

    botaoAnalisar.addEventListener('click', analisarAudio);
    botaoSalvar.addEventListener('click', salvarMusicaECharts);

});
