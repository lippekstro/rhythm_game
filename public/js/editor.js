
document.addEventListener('DOMContentLoaded', () => {

    const audio = document.getElementById('audio-editor');
    const timeline = document.getElementById('editor-timeline');
    const timelineScroll = document.getElementById('editor-timeline-scroll');
    const regua = document.getElementById('editor-regua-tempos');
    const playhead = document.getElementById('editor-playhead');
    const faixas = document.getElementById('editor-faixas');

    if (!audio || !timeline || !timelineScroll || !regua || !playhead || !faixas) {
        return;
    }

    let eventos = JSON.parse(timeline.dataset.eventos || '[]');

    const larguraIdentificador = 54;
    const pixelsPorSegundo = 100;
    const intervaloRegua = 5;
    const limiteArraste = 5;

    let duracaoSegundos = 0;
    let animacaoAtiva = false;
    let quadroAnimacao = null;

    let notaSelecionada = null;
    let contadorTemporario = 0;
    let criacaoNota = null;

    // Identifica individualmente as notas já existentes.
    eventos.forEach(evento => {
        evento.notas = evento.notas || [];

        evento.notas.forEach(nota => {
            nota.tempId = `nota-${++contadorTemporario}`;
        });
    });

    /**
     * Calcula a duração da música utilizando os metadados do áudio
     * ou a duração cadastrada no banco como alternativa.
     *
     * @returns {number} Duração da música em segundos.
     */
    function obterDuracao() {
        if (Number.isFinite(audio.duration) && audio.duration > 0) {
            return audio.duration;
        }

        return Number(timeline.dataset.duracaoMs) / 1000 || 0;
    }

    /**
     * Converte a posição horizontal do ponteiro em milissegundos.
     *
     * @param {number} clientX Posição horizontal do ponteiro.
     * @returns {number} Tempo correspondente em milissegundos.
     */
    function obterTempoPorPosicao(clientX) {
        const retangulo = timeline.getBoundingClientRect();
        const posicao = clientX - retangulo.left - larguraIdentificador;

        const tempo = Math.max(
            0,
            Math.min(duracaoSegundos, posicao / pixelsPorSegundo)
        );

        return Math.round(tempo * 1000);
    }

    /**
     * Configura a largura da linha do tempo e das pistas.
     *
     * @returns {void}
     */
    function configurarTimeline() {
        duracaoSegundos = obterDuracao();

        if (duracaoSegundos <= 0) {
            return;
        }

        const largura = Math.max(700, duracaoSegundos * pixelsPorSegundo);

        timeline.style.width = `${larguraIdentificador + largura}px`;

        document.querySelectorAll('.editor-faixa-conteudo').forEach(faixa => {
            faixa.style.width = `${largura}px`;
        });

        regua.style.width = `${largura}px`;

        criarMarcacoes(largura);
        renderizarNotas();
        atualizarPlayhead();
    }

    /**
     * Cria as marcações de tempo na régua.
     *
     * @param {number} largura Largura disponível para a régua.
     * @returns {void}
     */
    function criarMarcacoes(largura) {
        regua.innerHTML = '';

        for (let tempo = 0; tempo <= duracaoSegundos; tempo += intervaloRegua) {
            const marcacao = document.createElement('div');

            marcacao.className = 'editor-marcacao';
            marcacao.style.left = `${tempo * pixelsPorSegundo}px`;
            marcacao.textContent = `${tempo}s`;

            regua.appendChild(marcacao);
        }
    }

    /**
     * Desenha as notas cadastradas nas respectivas pistas.
     *
     * @returns {void}
     */
    function renderizarNotas() {
        faixas.querySelectorAll('.editor-faixa-conteudo').forEach(faixa => {
            faixa.innerHTML = '';
        });

        eventos.forEach(evento => {
            (evento.notas || []).forEach(nota => {
                const faixa = faixas.querySelector(
                    `.editor-faixa[data-pista="${Number(nota.pista)}"] .editor-faixa-conteudo`
                );

                if (!faixa) {
                    return;
                }

                const elementoNota = document.createElement('div');

                elementoNota.classList.add('editor-nota');
                elementoNota.classList.add(`editor-nota-${nota.tipo}`);

                const posicao = (Number(evento.tempo_ms) / 1000) * pixelsPorSegundo;

                elementoNota.style.left = `${posicao}px`;

                if (nota.tipo === 'hold') {
                    const duracao = Number(nota.duracao_ms) || 0;
                    const largura = Math.max(18, (duracao / 1000) * pixelsPorSegundo);

                    elementoNota.style.width = `${largura}px`;
                }

                elementoNota.dataset.notaId = nota.tempId;
                elementoNota.title = `${nota.tipo} - ${evento.tempo_ms} ms`;

                if (notaSelecionada === nota.tempId) {
                    elementoNota.classList.add('editor-nota-selecionada');
                }

                faixa.appendChild(elementoNota);
            });
        });
    }

    /**
     * Procura uma nota pelo seu identificador temporário.
     *
     * @param {string} identificador Identificador da nota.
     * @returns {{evento: Object, nota: Object}|null} Nota encontrada.
     */
    function buscarNota(identificador) {
        for (const evento of eventos) {
            const nota = evento.notas.find(
                item => item.tempId === identificador
            );

            if (nota) {
                return { evento, nota };
            }
        }

        return null;
    }

    /**
     * Seleciona uma nota e atualiza sua aparência.
     *
     * @param {string|null} identificador Identificador da nota.
     * @returns {void}
     */
    function selecionarNota(identificador) {
        notaSelecionada = identificador;
        renderizarNotas();
    }

    /**
     * Cria uma nota tap ou hold na pista selecionada.
     *
     * Eventos que possuem o mesmo tempo são agrupados,
     * permitindo a criação de acordes.
     *
     * @param {number} pista Número da pista.
     * @param {number} tempoMs Tempo inicial em milissegundos.
     * @param {number} duracaoMs Duração da nota em milissegundos.
     * @returns {void}
     */
    function adicionarNota(pista, tempoMs, duracaoMs = 0) {
        const evento = eventos.find(item => Number(item.tempo_ms) === tempoMs);

        const notaExistente = evento?.notas.find(
            nota => Number(nota.pista) === pista
        );

        // Não permite duas notas na mesma pista e no mesmo instante.
        if (notaExistente) {
            selecionarNota(notaExistente.tempId);
            return;
        }

        const nota = {
            tempId: `nota-${++contadorTemporario}`,
            pista,
            tipo: duracaoMs > 0 ? 'hold' : 'tap',
            duracao_ms: duracaoMs
        };

        if (evento) {
            evento.notas.push(nota);
        } else {
            eventos.push({
                id_evento_chart: null,
                tempo_ms: tempoMs,
                notas: [nota]
            });

            eventos.sort((a, b) => Number(a.tempo_ms) - Number(b.tempo_ms));
        }

        selecionarNota(nota.tempId);
    }

    /**
     * Inicia a criação de uma nota ou seleciona uma nota existente.
     *
     * @param {PointerEvent} evento Evento do ponteiro.
     * @returns {void}
     */
    function iniciarCriacaoNota(evento) {
        if (evento.button !== 0 || duracaoSegundos <= 0) {
            return;
        }

        const elementoNota = evento.target.closest('.editor-nota');

        if (elementoNota) {
            selecionarNota(elementoNota.dataset.notaId);
            evento.preventDefault();
            return;
        }

        const faixa = evento.currentTarget.closest('.editor-faixa');
        const pista = Number(faixa.dataset.pista);

        criacaoNota = {
            pista,
            inicioMs: obterTempoPorPosicao(evento.clientX),
            posicaoInicial: evento.clientX,
            ponteiroId: evento.pointerId,
            arrastou: false
        };

        evento.currentTarget.setPointerCapture(evento.pointerId);
        evento.preventDefault();
    }

    /**
     * Verifica se o usuário está arrastando para criar uma nota hold.
     *
     * @param {PointerEvent} evento Evento do ponteiro.
     * @returns {void}
     */
    function atualizarCriacaoNota(evento) {
        if (!criacaoNota || criacaoNota.ponteiroId !== evento.pointerId) {
            return;
        }

        const distancia = Math.abs(
            evento.clientX - criacaoNota.posicaoInicial
        );

        if (distancia >= limiteArraste) {
            criacaoNota.arrastou = true;
        }
    }

    /**
     * Finaliza a criação da nota.
     *
     * Um clique cria tap. Um arraste horizontal cria hold.
     *
     * @param {PointerEvent} evento Evento do ponteiro.
     * @returns {void}
     */
    function finalizarCriacaoNota(evento) {
        if (!criacaoNota || criacaoNota.ponteiroId !== evento.pointerId) {
            return;
        }

        const tempoFinalMs = obterTempoPorPosicao(evento.clientX);

        const tempoInicialMs = criacaoNota.inicioMs;
        const pista = criacaoNota.pista;
        const arrastou = criacaoNota.arrastou;

        criacaoNota = null;

        if (arrastou) {
            const inicioMs = Math.min(tempoInicialMs, tempoFinalMs);
            const fimMs = Math.max(tempoInicialMs, tempoFinalMs);

            adicionarNota(pista, inicioMs, Math.max(1, fimMs - inicioMs));
        } else {
            adicionarNota(pista, tempoInicialMs);
        }
    }

    /**
     * Remove a nota selecionada.
     *
     * @returns {void}
     */
    function removerNotaSelecionada() {
        if (!notaSelecionada) {
            return;
        }

        const resultado = buscarNota(notaSelecionada);

        if (!resultado) {
            selecionarNota(null);
            return;
        }

        resultado.evento.notas = resultado.evento.notas.filter(
            nota => nota.tempId !== notaSelecionada
        );

        // Eventos vazios não precisam permanecer na linha do tempo.
        eventos = eventos.filter(evento => evento.notas.length > 0);

        selecionarNota(null);
    }

    /**
     * Atualiza a posição do indicador conforme o tempo do áudio.
     *
     * @returns {void}
     */
    function atualizarPlayhead() {
        const tempoAtual = audio.currentTime || 0;

        const posicao = larguraIdentificador + tempoAtual * pixelsPorSegundo;

        playhead.style.left = `${posicao}px`;

        const margemDireita = 100;
        const limiteVisivel = timelineScroll.scrollLeft + timelineScroll.clientWidth;

        if (posicao > limiteVisivel - margemDireita) {
            timelineScroll.scrollLeft = posicao - margemDireita;
        }
    }

    /**
     * Atualiza continuamente o indicador enquanto o áudio estiver tocando.
     *
     * @returns {void}
     */
    function animarPlayhead() {
        atualizarPlayhead();

        if (audio.paused || audio.ended) {
            animacaoAtiva = false;
            quadroAnimacao = null;
            return;
        }

        quadroAnimacao = requestAnimationFrame(animarPlayhead);
    }

    /**
     * Inicia a atualização visual do indicador.
     *
     * @returns {void}
     */
    function iniciarAnimacao() {
        if (animacaoAtiva) {
            return;
        }

        animacaoAtiva = true;
        quadroAnimacao = requestAnimationFrame(animarPlayhead);
    }

    /**
     * Encerra a atualização visual do indicador.
     *
     * @returns {void}
     */
    function pararAnimacao() {
        if (quadroAnimacao !== null) {
            cancelAnimationFrame(quadroAnimacao);
        }

        quadroAnimacao = null;
        animacaoAtiva = false;

        atualizarPlayhead();
    }

    /**
     * Permite alterar a posição da música clicando fora das pistas.
     *
     * @param {MouseEvent} evento Evento de clique.
     * @returns {void}
     */
    function selecionarTempo(evento) {
        if (evento.target.closest('.editor-faixa-conteudo')) {
            return;
        }

        const retangulo = timeline.getBoundingClientRect();
        const posicao = evento.clientX - retangulo.left - larguraIdentificador;

        const tempo = Math.max(
            0,
            Math.min(duracaoSegundos, posicao / pixelsPorSegundo)
        );

        audio.currentTime = tempo;

        atualizarPlayhead();
    }

    // Eventos das pistas.
    faixas.querySelectorAll('.editor-faixa-conteudo').forEach(faixa => {
        faixa.addEventListener('pointerdown', iniciarCriacaoNota);
        faixa.addEventListener('pointermove', atualizarCriacaoNota);
        faixa.addEventListener('pointerup', finalizarCriacaoNota);

        faixa.addEventListener('pointercancel', () => {
            criacaoNota = null;
        });
    });

    // Exclusão da nota selecionada pelo teclado.
    document.addEventListener('keydown', evento => {
        if (evento.key !== 'Delete' && evento.key !== 'Backspace') {
            return;
        }

        const elemento = evento.target;

        if (
            elemento.matches('input, textarea, select') ||
            elemento.isContentEditable
        ) {
            return;
        }

        if (notaSelecionada) {
            evento.preventDefault();
            removerNotaSelecionada();
        }
    });

    audio.addEventListener('loadedmetadata', configurarTimeline);
    audio.addEventListener('durationchange', configurarTimeline);

    audio.addEventListener('play', iniciarAnimacao);
    audio.addEventListener('pause', pararAnimacao);
    audio.addEventListener('ended', pararAnimacao);
    audio.addEventListener('seeked', atualizarPlayhead);
    audio.addEventListener('timeupdate', atualizarPlayhead);

    timeline.addEventListener('click', selecionarTempo);

    if (audio.readyState >= 1) {
        configurarTimeline();
    }


    // Elementos responsáveis pelo salvamento.
    const botaoSalvar = document.getElementById('btn-salvar-chart');
    const mensagemSalvamento = document.getElementById('mensagem-salvamento');

    /**
     * Envia todos os eventos atuais do editor para o servidor.
     *
     * @returns {Promise<void>}
     */
    async function salvarChart() {
        if (!botaoSalvar || !mensagemSalvamento) {
            return;
        }

        const idChart = Number(timeline.dataset.idChart);
        const tokenCSRF = timeline.dataset.tokenCsrf;

        botaoSalvar.disabled = true;
        botaoSalvar.textContent = 'Salvando...';

        mensagemSalvamento.textContent = '';
        mensagemSalvamento.className = 'small';

        try {
            const resposta = await fetch('salvar-chart.php', {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': tokenCSRF
                },

                body: JSON.stringify({
                    id_chart: idChart,
                    eventos: eventos
                })
            });

            const resultado = await resposta.json();

            if (!resposta.ok || !resultado.sucesso) {
                throw new Error(
                    resultado.mensagem || 'Não foi possível salvar o chart.'
                );
            }

            mensagemSalvamento.textContent = resultado.mensagem;
            mensagemSalvamento.classList.add('text-success');

        } catch (erro) {
            mensagemSalvamento.textContent =
                erro.message || 'Ocorreu um erro ao salvar o chart.';

            mensagemSalvamento.classList.add('text-danger');

        } finally {
            botaoSalvar.disabled = false;
            botaoSalvar.textContent = 'Salvar alterações';
        }
    }

    // Registra o evento de clique no botão.
    if (botaoSalvar) {
        botaoSalvar.addEventListener('click', salvarChart);
    }


});
