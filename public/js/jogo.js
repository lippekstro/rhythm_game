
document.addEventListener('DOMContentLoaded', () => {
    const audio = document.getElementById('audio-musica');
    const containerPistas = document.getElementById('pistas-container');

    const painelContagem = document.getElementById('contagem-regressiva');
    const valorContagem = document.getElementById('valor-contagem');
    const statusInicio = document.getElementById('status-inicio');
    const botaoInicio = document.getElementById('botao-iniciar');

    if (
        !audio ||
        !containerPistas ||
        !window.dadosJogo ||
        !painelContagem ||
        !valorContagem ||
        !statusInicio ||
        !botaoInicio
    ) {
        return;
    }

    let intervaloContagem = null;
    let iniciandoAudio = false;

    /**
     * Coloca o foco na área de jogo para facilitar a captura das teclas.
     */
    function focarAreaJogo() {
        containerPistas.focus({ preventScroll: true });
    }

    /**
     * Tenta iniciar a reprodução da música.
     *
     * @returns {Promise<void>}
     */
    async function iniciarReproducao() {
        if (iniciandoAudio || !audio.paused) {
            return;
        }

        iniciandoAudio = true;
        botaoInicio.disabled = true;
        statusInicio.textContent = 'Iniciando partida...';

        try {
            await audio.play();
        } catch (erro) {
            console.warn('Reprodução automática bloqueada:', erro);

            iniciandoAudio = false;
            botaoInicio.disabled = false;
            botaoInicio.hidden = false;

            valorContagem.textContent = '▶';
            statusInicio.textContent =
                'O navegador bloqueou a reprodução automática. Clique para começar.';
        }
    }

    /**
     * Executa a contagem regressiva antes de iniciar a partida.
     */
    function iniciarContagemRegressiva() {
        let segundos = 5;

        valorContagem.textContent = segundos;
        focarAreaJogo();

        intervaloContagem = setInterval(() => {
            segundos--;

            if (segundos > 0) {
                valorContagem.textContent = segundos;
                return;
            }

            clearInterval(intervaloContagem);
            intervaloContagem = null;

            valorContagem.textContent = 'GO!';
            statusInicio.textContent = 'Boa partida!';

            iniciarReproducao();
        }, 1000);
    }

    const tempoDescidaMs = 2000;
    const toleranciaVisualMs = 250;

    const pistas = Array.from(containerPistas.querySelectorAll('.pista'));
    const notas = [];
    const holdsAtivos = new Map();

    const acordes = [];
    const acordesPendentes = new Map();

    const toleranciaAcordeMs = 100;

    // Estado da pontuação durante a partida.
    let pontuacao = 0;
    let combo = 0;
    let comboMaximo = 0;
    let multiplicador = 1;

    const estatisticas = {
        perfect: 0,
        great: 0,
        good: 0,
        miss: 0
    };

    // Histórico dos julgamentos realizados durante a partida.
    const historicoJulgamentos = [];

    // Permite consultar o histórico pelo console durante os testes.
    window.historicoJulgamentos = historicoJulgamentos;

    /**
     * Prepara os dados de uma nota para o histórico da partida.
     *
     * @param {Object} nota Dados da nota.
     * @param {number|null} tempoPressionamentoMs Tempo da pressão.
     * @param {number|null} tempoSoltagemMs Tempo da soltura.
     * @param {string|null} statusHold Situação da sustentação.
     * @returns {Object} Dados da nota para o relatório.
     */
    function criarDadosNotaRegistro(
        nota,
        tempoPressionamentoMs = null,
        tempoSoltagemMs = null,
        statusHold = null
    ) {
        return {
            id_evento_chart: nota.idEventoChart,
            id_nota_evento: nota.idNotaEvento,
            pista: nota.pista,
            tipo: nota.tipo,
            duracao_ms: nota.duracao,
            tempo_esperado_ms: nota.tempo,
            tempo_pressionamento_ms: tempoPressionamentoMs,
            tempo_soltagem_ms: tempoSoltagemMs,
            status_hold: statusHold
        };
    }

    const pontosJulgamento = {
        Perfect: 100,
        Great: 75,
        Good: 50,
        Miss: 0
    };

    const precisao = {
        perfect: 50,
        great: 100,
        good: 150
    };

    // Painel de pontuação.
    const painelPontuacao = document.createElement('div');

    painelPontuacao.classList.add(
        'hud-pontuacao',
        'd-flex',
        'justify-content-between',
        'align-items-center',
        'bg-dark',
        'rounded',
        'p-3',
        'mb-3'
    );

    painelPontuacao.innerHTML = `
    <div class="hud-item hud-score">
        <small class="hud-rotulo">PONTUAÇÃO</small>
        <div id="valor-pontuacao" class="hud-valor">0</div>
    </div>

    <div class="hud-item hud-combo text-center">
        <small class="hud-rotulo">COMBO</small>
        <div id="valor-combo" class="hud-valor">0</div>
    </div>

    <div class="hud-item hud-multiplicador text-end">
        <small class="hud-rotulo">MULTIPLICADOR</small>
        <div id="valor-multiplicador" class="hud-valor">x1</div>
    </div>
`;

    containerPistas.parentElement.insertBefore(
        painelPontuacao,
        containerPistas
    );

    const elementoCombo = painelPontuacao.querySelector('.hud-combo');

    const painelEstatisticas = document.createElement('div');

    painelEstatisticas.classList.add(
        'hud-estatisticas',
        'd-flex',
        'flex-wrap',
        'justify-content-around',
        'gap-3',
        'bg-dark',
        'rounded',
        'p-3',
        'mb-3',
        'text-center'
    );

    painelEstatisticas.innerHTML = `
    <div class="hud-estatistica hud-perfect">
        <small class="hud-rotulo">PERFECT</small>
        <div id="valor-perfect" class="hud-valor">0</div>
    </div>

    <div class="hud-estatistica hud-great">
        <small class="hud-rotulo">GREAT</small>
        <div id="valor-great" class="hud-valor">0</div>
    </div>

    <div class="hud-estatistica hud-good">
        <small class="hud-rotulo">GOOD</small>
        <div id="valor-good" class="hud-valor">0</div>
    </div>

    <div class="hud-estatistica hud-miss">
        <small class="hud-rotulo">MISS</small>
        <div id="valor-miss" class="hud-valor">0</div>
    </div>

    <div class="hud-estatistica hud-precisao">
        <small class="hud-rotulo">PRECISÃO</small>
        <div id="valor-precisao" class="hud-valor">0,00%</div>
    </div>
`;

    containerPistas.parentElement.insertBefore(
        painelEstatisticas,
        containerPistas
    );

    /**
    * Atualiza os contadores de julgamentos e a precisão da partida.
    *
    * @returns {void}
    */
    function atualizarPainelEstatisticas() {
        const totalJulgamentos =
            estatisticas.perfect +
            estatisticas.great +
            estatisticas.good +
            estatisticas.miss;

        const pontosPrecisao =
            estatisticas.perfect +
            (estatisticas.great * 0.75) +
            (estatisticas.good * 0.5);

        const percentualPrecisao = totalJulgamentos > 0
            ? (pontosPrecisao / totalJulgamentos) * 100
            : 0;

        document.getElementById('valor-perfect').textContent =
            estatisticas.perfect;

        document.getElementById('valor-great').textContent =
            estatisticas.great;

        document.getElementById('valor-good').textContent =
            estatisticas.good;

        document.getElementById('valor-miss').textContent =
            estatisticas.miss;

        document.getElementById('valor-precisao').textContent =
            percentualPrecisao.toFixed(2).replace('.', ',') + '%';
    }

    // Relaciona cada tecla do teclado à sua respectiva pista.
    const teclasPistas = {
        KeyA: 1,
        KeyS: 2,
        KeyD: 3,
        KeyJ: 4,
        KeyK: 5
    };

    /**
    * Cria os elementos visuais das notas a partir dos eventos do chart.
    */
    function criarNotas() {
        window.dadosJogo.eventos.forEach(evento => {
            const acorde = evento.notas.length > 1 ? {
                id: Number(evento.id_evento_chart),
                tempo: Number(evento.tempo_ms) + Number(window.dadosJogo.offsetMs),
                notas: [],
                pressionadas: new Map(),
                primeiroPressMs: null,
                resolvido: false,
                falhou: false
            } : null;

            evento.notas.forEach(nota => {
                const pista = pistas.find(elemento =>
                    Number(elemento.dataset.pista) === Number(nota.pista)
                );

                if (!pista) {
                    return;
                }

                const elementoNota = document.createElement('div');

                elementoNota.classList.add('nota-animada');

                if (nota.tipo === 'hold') {
                    elementoNota.classList.add('nota-hold');
                }

                elementoNota.style.backgroundColor =
                    getComputedStyle(pista).getPropertyValue('--cor-pista').trim();

                pista.appendChild(elementoNota);

                const notaDados = {
                    idEventoChart: Number(evento.id_evento_chart),
                    idNotaEvento: Number(nota.id_nota_evento),
                    elemento: elementoNota,
                    pista: Number(nota.pista),
                    tipo: nota.tipo,
                    tempo: Number(evento.tempo_ms) + Number(window.dadosJogo.offsetMs),
                    duracao: Number(nota.duracao_ms),
                    julgada: false,
                    sustentando: false,
                    concluida: false,
                    falhou: false,
                    acorde: acorde,
                    registroHold: null,
                    indiceRegistroHold: null
                };

                notas.push(notaDados);

                if (acorde) {
                    acorde.notas.push(notaDados);
                }
            });

            if (acorde) {
                acordes.push(acorde);
            }
        });
    }

    /**
     * Atualiza a pontuação, o combo, as estatísticas e registra o julgamento.
     *
     * @param {string} julgamento Resultado do julgamento.
     * @param {string} origem Origem do julgamento.
     * @param {Array} notasRegistro Notas relacionadas ao julgamento.
     * @returns {Object|null} Registro criado ou null se inválido.
     */
    function registrarJulgamento(
        julgamento,
        origem = 'nota',
        notasRegistro = []
    ) {
        const chaveEstatistica = julgamento.toLowerCase();

        if (!Object.prototype.hasOwnProperty.call(estatisticas, chaveEstatistica)) {
            return null;
        }

        const registro = {
            id_evento_chart: notasRegistro.length > 0
                ? notasRegistro[0].id_evento_chart
                : null,
            julgamento: julgamento,
            origem: origem,
            tempo_registro_ms: Number((audio.currentTime * 1000).toFixed(3)),
            notas: notasRegistro
        };

        historicoJulgamentos.push(registro);

        estatisticas[chaveEstatistica]++;

        if (julgamento === 'Miss') {
            combo = 0;
            multiplicador = 1;
        } else {
            combo++;

            if (combo > comboMaximo) {
                comboMaximo = combo;
            }

            if (combo >= 50) {
                multiplicador = 4;
            } else if (combo >= 20) {
                multiplicador = 3;
            } else if (combo >= 10) {
                multiplicador = 2;
            } else {
                multiplicador = 1;
            }

            pontuacao += pontosJulgamento[julgamento] * multiplicador;
        }

        document.getElementById('valor-pontuacao').textContent =
            pontuacao.toLocaleString('pt-BR');

        document.getElementById('valor-combo').textContent = combo;

        document.getElementById('valor-multiplicador').textContent =
            `x${multiplicador}`;

        // Atualiza o efeito visual conforme o multiplicador atual.
        elementoCombo.classList.remove(
            'combo-nivel-2',
            'combo-nivel-3',
            'combo-nivel-4'
        );

        if (multiplicador >= 4) {
            elementoCombo.classList.add('combo-nivel-4');
        } else if (multiplicador >= 3) {
            elementoCombo.classList.add('combo-nivel-3');
        } else if (multiplicador >= 2) {
            elementoCombo.classList.add('combo-nivel-2');
        }

        atualizarPainelEstatisticas();

        console.log(
            `${julgamento} | Pontuação: ${pontuacao} | Combo: ${combo} | Multiplicador: x${multiplicador}`
        );

        return registro;
    }

    /**
     * Identifica a precisão de um pressionamento em relação à nota.
     *
     * @param {number} diferencaMs Diferença absoluta em milissegundos.
     * @returns {string} Nome do julgamento.
     */
    function identificarPrecisao(diferencaMs) {
        if (diferencaMs <= precisao.perfect) {
            return 'Perfect';
        }

        if (diferencaMs <= precisao.great) {
            return 'Great';
        }

        if (diferencaMs <= precisao.good) {
            return 'Good';
        }

        return 'Miss';
    }

    /**
     * Registra a falha de um acorde.
     *
     * Todas as notas do acorde são consideradas perdidas em conjunto,
     * evitando contabilizar um Miss individual para cada pista.
     *
     * @param {Object} acorde Dados do acorde.
     */
    function falharAcorde(acorde) {
        if (acorde.resolvido) {
            return;
        }

        acorde.resolvido = true;
        acorde.falhou = true;

        acordesPendentes.delete(acorde.id);

        acorde.notas.forEach(nota => {
            nota.julgada = true;
            nota.elemento.style.display = 'none';
        });

        const dadosNotas = acorde.notas.map(nota =>
            criarDadosNotaRegistro(
                nota,
                acorde.pressionadas.get(nota.pista) ?? null
            )
        );

        registrarJulgamento('Miss', 'acorde', dadosNotas);

        console.log(`Miss - Acorde ${acorde.id}`);
    }

    /**
     * Inicia a sustentação de uma nota Hold.
     *
     * @param {Object} nota Dados da nota.
     * @param {number} tempoAtualMs Tempo atual da música.
     */
    function iniciarHold(nota, tempoAtualMs) {
        nota.sustentando = true;
        nota.tempoFim = nota.tempo + nota.duracao;

        holdsAtivos.set(nota.pista, nota);

        atualizarSustentacao(nota, tempoAtualMs);
    }

    /**
     * Finaliza o julgamento de um acorde completo.
     *
     * O julgamento considera a maior diferença entre os pressionamentos
     * e os tempos esperados das notas.
     *
     * @param {Object} acorde Dados do acorde.
     * @param {number} tempoAtualMs Tempo atual da música.
     */
    function concluirAcorde(acorde, tempoAtualMs) {
        if (acorde.resolvido) {
            return;
        }

        const temposPressionamento = Array.from(acorde.pressionadas.values());

        const menorTempo = Math.min(...temposPressionamento);
        const maiorTempo = Math.max(...temposPressionamento);

        if (maiorTempo - menorTempo > toleranciaAcordeMs) {
            falharAcorde(acorde);
            return;
        }

        const maiorDiferenca = Math.max(
            ...acorde.notas.map(nota =>
                Math.abs(acorde.pressionadas.get(nota.pista) - nota.tempo)
            )
        );

        const julgamento = identificarPrecisao(maiorDiferenca);

        if (julgamento === 'Miss') {
            falharAcorde(acorde);
            return;
        }

        acorde.resolvido = true;

        acordesPendentes.delete(acorde.id);

        // O acorde inteiro gera apenas um julgamento e uma pontuação.
        const dadosNotas = acorde.notas.map(nota =>
            criarDadosNotaRegistro(
                nota,
                acorde.pressionadas.get(nota.pista)
            )
        );

        const registro = registrarJulgamento(
            julgamento,
            'acorde',
            dadosNotas
        );

        acorde.notas.forEach((nota, indice) => {
            nota.julgada = true;

            if (nota.tipo === 'hold') {
                nota.registroHold = registro;
                nota.indiceRegistroHold = indice;

                iniciarHold(nota, tempoAtualMs);
            } else {
                nota.elemento.style.display = 'none';
            }
        });

        console.log(
            `${julgamento} - Acorde ${acorde.id} - Diferença: ${Math.round(maiorDiferenca)} ms`
        );
    }

    /**
     * Registra o pressionamento de uma tecla pertencente a um acorde.
     *
     * @param {Object} nota Nota pressionada.
     * @param {number} tempoAtualMs Tempo atual da música.
     */
    function registrarPressaoAcorde(nota, tempoAtualMs) {
        const acorde = nota.acorde;

        if (acorde.resolvido || acorde.pressionadas.has(nota.pista)) {
            return;
        }

        if (acorde.primeiroPressMs !== null &&
            tempoAtualMs - acorde.primeiroPressMs > toleranciaAcordeMs) {
            falharAcorde(acorde);
            return;
        }

        if (acorde.primeiroPressMs === null) {
            acorde.primeiroPressMs = tempoAtualMs;
            acordesPendentes.set(acorde.id, acorde);
        }

        acorde.pressionadas.set(nota.pista, tempoAtualMs);

        if (acorde.pressionadas.size === acorde.notas.length) {
            concluirAcorde(acorde, tempoAtualMs);
        }
    }

    /**
     * Verifica se os acordes foram completados dentro do prazo.
     *
     * @param {number} tempoAtualMs Tempo atual da música.
     */
    function atualizarAcordes(tempoAtualMs) {
        acordes.forEach(acorde => {
            if (acorde.resolvido) {
                return;
            }

            if (acorde.primeiroPressMs !== null) {
                if (tempoAtualMs - acorde.primeiroPressMs > toleranciaAcordeMs) {
                    falharAcorde(acorde);
                }

                return;
            }

            // Um acorde não iniciado também recebe apenas um Miss.
            if (tempoAtualMs - acorde.tempo > precisao.good) {
                falharAcorde(acorde);
            }
        });
    }

    /**
     * Atualiza a aparência de uma nota Hold ainda não atingida.
     *
     * @param {Object} nota Dados da nota.
     * @param {number} posicao Posição vertical da cabeça da nota.
     * @param {number} distancia Distância percorrida pela nota na pista.
     */
    function atualizarVisualHold(nota, posicao, distancia) {
        const altura = Math.max(
            12,
            distancia * (nota.duracao / tempoDescidaMs)
        );

        nota.elemento.style.top = `${posicao - altura}px`;
        nota.elemento.style.height = `${altura}px`;
        nota.elemento.style.transform = 'translateX(-50%)';
    }

    /**
     * Atualiza a barra de uma nota Hold que está sendo sustentada.
     *
     * @param {Object} nota Dados da nota.
     * @param {number} tempoAtualMs Tempo atual da música.
     */
    function atualizarSustentacao(nota, tempoAtualMs) {
        const tempoRestante = Math.max(
            0,
            nota.tempoFim - tempoAtualMs
        );

        const pista = nota.elemento.parentElement;
        const alturaPista = pista.clientHeight;
        const posicaoLinha = alturaPista - 65;

        const distancia = posicaoLinha + 20;
        const altura = distancia * (tempoRestante / tempoDescidaMs);

        nota.elemento.style.top = `${posicaoLinha - altura}px`;
        nota.elemento.style.height = `${altura}px`;
        nota.elemento.style.display = 'block';
    }

    /**
     * Finaliza uma nota Hold que foi sustentada até o fim.
     *
     * @param {Object} nota Dados da nota.
     * @param {number} tempoAtualMs Tempo da conclusão.
     * @returns {void}
     */
    function concluirHold(nota, tempoAtualMs) {
        if (!nota.sustentando) {
            return;
        }

        nota.sustentando = false;
        nota.concluida = true;

        holdsAtivos.delete(nota.pista);

        nota.elemento.style.display = 'none';

        if (nota.registroHold) {
            const dadosNota = nota.registroHold.notas[nota.indiceRegistroHold];

            dadosNota.tempo_soltagem_ms = tempoAtualMs;
            dadosNota.status_hold = 'concluida';
        }

        console.log(`Hold concluído - Pista ${nota.pista}`);
    }

    /**
     * Registra a falha de uma nota Hold interrompida antes do fim.
     *
     * @param {Object} nota Dados da nota.
     * @param {number} tempoAtualMs Tempo da interrupção.
     * @returns {void}
     */
    function falharHold(nota, tempoAtualMs) {
        if (!nota.sustentando || !nota.registroHold) {
            return;
        }

        const dadosNotaInicial = nota.registroHold.notas[nota.indiceRegistroHold];

        nota.sustentando = false;
        nota.falhou = true;

        holdsAtivos.delete(nota.pista);

        nota.elemento.style.display = 'none';

        dadosNotaInicial.tempo_soltagem_ms = tempoAtualMs;
        dadosNotaInicial.status_hold = 'interrompida';

        registrarJulgamento(
            'Miss',
            'falha_hold',
            [
                criarDadosNotaRegistro(
                    nota,
                    dadosNotaInicial.tempo_pressionamento_ms,
                    tempoAtualMs,
                    'interrompida'
                )
            ]
        );

        console.log(`Hold interrompido - Pista ${nota.pista}`);
    }

    /**
     * Atualiza a posição das notas e identifica aquelas que passaram do prazo.
     *
     * @param {number} tempoAtualMs Tempo atual da música em milissegundos.
     */
    function atualizarNotas(tempoAtualMs) {

        atualizarAcordes(tempoAtualMs);

        notas.forEach(nota => {
            const pista = nota.elemento.parentElement;

            // Notas Hold que já foram iniciadas.
            if (nota.sustentando) {
                if (tempoAtualMs >= nota.tempoFim) {
                    concluirHold(nota, tempoAtualMs);
                    return;
                }

                atualizarSustentacao(nota, tempoAtualMs);
                return;
            }

            if (nota.julgada) {
                nota.elemento.style.display = 'none';
                return;
            }

            const tempoRestante = nota.tempo - tempoAtualMs;

            // Uma nota não atingida dentro da janela é considerada Miss.
            if (!nota.acorde && tempoRestante < -precisao.good) {
                nota.julgada = true;
                nota.elemento.style.display = 'none';

                registrarJulgamento(
                    'Miss',
                    'nota_perdida',
                    [criarDadosNotaRegistro(nota)]
                );

                console.log(`Miss - Pista ${nota.pista}`);

                return;
            }

            const alturaPista = pista.clientHeight;
            const posicaoLinha = alturaPista - 65;

            const posicaoInicial = -20;
            const distancia = posicaoLinha - posicaoInicial;

            if (tempoRestante > tempoDescidaMs || tempoRestante < -toleranciaVisualMs) {
                nota.elemento.style.display = 'none';
                return;
            }

            const progresso = Math.max(
                0,
                Math.min(1, 1 - (tempoRestante / tempoDescidaMs))
            );

            const posicao = posicaoInicial + (distancia * progresso);

            if (nota.tipo === 'hold') {
                atualizarVisualHold(nota, posicao, distancia);
            } else {
                nota.elemento.style.top = `${posicao}px`;
            }

            nota.elemento.style.display = 'block';
        });
    }

    /**
     * Procura e julga a nota correspondente à pista pressionada.
     *
     * @param {number} numeroPista Número da pista pressionada.
     */
    function julgarNota(numeroPista) {
        const tempoAtualMs = audio.currentTime * 1000;

        let notaMaisProxima = null;
        let menorDiferenca = Infinity;

        notas.forEach(nota => {
            if (nota.julgada || nota.pista !== numeroPista || (nota.acorde && (nota.acorde.resolvido || nota.acorde.pressionadas.has(numeroPista)))) {
                return;
            }

            const diferenca = Math.abs(nota.tempo - tempoAtualMs);

            if (diferenca < menorDiferenca) {
                menorDiferenca = diferenca;
                notaMaisProxima = nota;
            }
        });

        if (!notaMaisProxima || menorDiferenca > precisao.good) {
            return;
        }

        if (notaMaisProxima.acorde) {
            registrarPressaoAcorde(notaMaisProxima, tempoAtualMs);
            return;
        }

        const julgamento = identificarPrecisao(menorDiferenca);

        if (julgamento === 'Perfect') {
            aplicarEfeitoPerfect(numeroPista);
        }

        notaMaisProxima.julgada = true;

        const registro = registrarJulgamento(
            julgamento,
            'nota',
            [
                criarDadosNotaRegistro(
                    notaMaisProxima,
                    tempoAtualMs
                )
            ]
        );

        if (notaMaisProxima.tipo === 'hold') {
            notaMaisProxima.registroHold = registro;
            notaMaisProxima.indiceRegistroHold = 0;
        }

        console.log(
            `${julgamento} - Pista ${numeroPista} - Diferença: ${Math.round(menorDiferenca)} ms`
        );

        if (notaMaisProxima.tipo === 'hold') {
            iniciarHold(notaMaisProxima, tempoAtualMs);
        } else if (julgamento === 'Perfect') {
            aplicarEfeitoPerfect(notaMaisProxima.elemento);

            setTimeout(() => {
                notaMaisProxima.elemento.style.display = 'none';
            }, 350);
        } else {
            notaMaisProxima.elemento.style.display = 'none';
        }
    }

    /**
     * Executa o ciclo de animação enquanto o áudio estiver tocando.
     */
    function animar() {
        if (audio.paused || audio.ended) {
            return;
        }

        atualizarNotas(audio.currentTime * 1000);

        requestAnimationFrame(animar);
    }

    criarNotas();

    /**
     * Trata o pressionamento de uma tecla durante a partida.
     *
     * @param {KeyboardEvent} evento Evento do teclado.
     */
    function pressionarTecla(evento) {
        const numeroPista = teclasPistas[evento.code];

        if (!numeroPista || evento.repeat || audio.paused || audio.ended) {
            return;
        }

        const pista = pistas.find(elemento =>
            Number(elemento.dataset.pista) === numeroPista
        );

        if (pista) {
            pista.classList.add('pista-pressionada');
        }

        // Não permite iniciar outra sustentação na mesma pista.
        if (holdsAtivos.has(numeroPista)) {
            return;
        }

        julgarNota(numeroPista);
    }

    /**
     * Trata a soltura de uma tecla durante a partida.
     *
     * @param {KeyboardEvent} evento Evento do teclado.
     */
    function soltarTecla(evento) {
        const numeroPista = teclasPistas[evento.code];

        if (!numeroPista) {
            return;
        }

        const pista = pistas.find(elemento =>
            Number(elemento.dataset.pista) === numeroPista
        );

        if (pista) {
            pista.classList.remove('pista-pressionada');
        }

        const tempoAtualMs = audio.currentTime * 1000;

        // Soltar uma tecla antes de completar o acorde invalida a combinação.
        acordes.forEach(acorde => {
            if (!acorde.resolvido && acorde.pressionadas.has(numeroPista)) {
                falharAcorde(acorde);
            }
        });

        const notaHold = holdsAtivos.get(numeroPista);

        if (notaHold) {
            const tempoAtualMs = audio.currentTime * 1000;

            if (tempoAtualMs >= notaHold.tempoFim) {
                concluirHold(notaHold, tempoAtualMs);
            } else {
                falharHold(notaHold, tempoAtualMs);
            }
        }
    }

    let partidaFinalizando = false;

    /**
     * Envia o histórico da partida para validação e gravação no servidor.
     *
     * @returns {Promise<void>}
     */
    async function finalizarPartida() {
        if (partidaFinalizando) {
            return;
        }

        partidaFinalizando = true;

        try {
            const resposta = await fetch('finalizar.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    idPartida: window.dadosJogo.idPartida,
                    historico: window.historicoJulgamentos,
                    tokenCSRF: window.dadosJogo.tokenCSRF
                })
            });

            const resultado = await resposta.json();

            if (!resposta.ok || !resultado.sucesso) {
                throw new Error(resultado.mensagem || 'Não foi possível finalizar a partida.');
            }

            window.location.href = `resultado.php?id_partida=${encodeURIComponent(window.dadosJogo.idPartida)}`;

            // A próxima etapa será apresentar a tela de resultados.
        } catch (erro) {
            console.error('Erro ao finalizar partida:', erro);
            alert(erro.message);

            // Permite tentar novamente caso tenha ocorrido uma falha de comunicação.
            partidaFinalizando = false;
        }
    }

    /**
  * Aplica feedback visual de PERFECT na pista.
  *
  * @param {number} numeroPista Número da pista atingida.
  */
    function aplicarEfeitoPerfect(numeroPista) {
        const pista = containerPistas.querySelector(
            `.pista:nth-child(${numeroPista})`
        );

        if (!pista) {
            return;
        }

        const tecla = pista.querySelector('.tecla');
        const linha = pista.querySelector('.linha-execucao');

        [tecla, linha].forEach(elemento => {
            if (!elemento) {
                return;
            }

            elemento.classList.remove('perfect-ativo');

            // Reinicia a animação mesmo em acertos consecutivos.
            void elemento.offsetWidth;

            elemento.classList.add('perfect-ativo');

            elemento.addEventListener('animationend', () => {
                elemento.classList.remove('perfect-ativo');
            }, { once: true });
        });
    }

    // Registra os eventos de teclado.
    document.addEventListener('keydown', pressionarTecla);
    document.addEventListener('keyup', soltarTecla);

    // Perder o foco da janela equivale a soltar as teclas.
    window.addEventListener('blur', () => {
        pistas.forEach(pista => {
            pista.classList.remove('pista-pressionada');
        });

        const tempoAtualMs = audio.currentTime * 1000;

        holdsAtivos.forEach(nota => {
            falharHold(nota, tempoAtualMs);
        });

        acordesPendentes.forEach(acorde => {
            falharAcorde(acorde);
        });
    });

    audio.addEventListener('play', () => {
        if (intervaloContagem !== null) {
            clearInterval(intervaloContagem);
            intervaloContagem = null;
        }

        painelContagem.classList.add('d-none');
        iniciandoAudio = false;

        focarAreaJogo();

        animar();
    });

    audio.addEventListener('seeked', () => {
        atualizarNotas(audio.currentTime * 1000);
    });

    audio.addEventListener('pause', () => {
        atualizarNotas(audio.currentTime * 1000);
    });

    botaoInicio.addEventListener('click', iniciarReproducao);

    audio.addEventListener('ended', async () => {
        atualizarNotas(audio.currentTime * 1000);

        const tempoAtualMs = audio.currentTime * 1000;

        holdsAtivos.forEach(nota => {
            falharHold(nota, tempoAtualMs);
        });

        await finalizarPartida();
    });

    // Inicia automaticamente a contagem após carregar os elementos do jogo.
    iniciarContagemRegressiva();
});
