
CREATE DATABASE IF NOT EXISTS rhythm_game
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE rhythm_game;

-- Usuários do sistema
CREATE TABLE usuario (
    id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    tipo_usuario ENUM('jogador', 'administrador') NOT NULL DEFAULT 'jogador',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Catálogo de músicas
CREATE TABLE musica (
    id_musica INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    artista VARCHAR(150) NOT NULL,
    arquivo_audio VARCHAR(255) NOT NULL,
    duracao_ms INT UNSIGNED NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Charts associados às músicas
CREATE TABLE chart (
    id_chart INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_musica INT UNSIGNED NOT NULL,
    dificuldade ENUM('facil', 'normal', 'dificil', 'expert') NOT NULL,
    bpm DECIMAL(7, 2) DEFAULT NULL,
    offset_ms INT NOT NULL DEFAULT 0,
    status ENUM('rascunho', 'publicado') NOT NULL DEFAULT 'rascunho',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uk_chart_musica_dificuldade (id_musica, dificuldade),

    CONSTRAINT fk_chart_musica
        FOREIGN KEY (id_musica)
        REFERENCES musica(id_musica)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Eventos de execução de um chart
CREATE TABLE evento_chart (
    id_evento_chart INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_chart INT UNSIGNED NOT NULL,
    tempo_ms INT UNSIGNED NOT NULL,

    UNIQUE KEY uk_evento_tempo (id_chart, tempo_ms),

    CONSTRAINT fk_evento_chart
        FOREIGN KEY (id_chart)
        REFERENCES chart(id_chart)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- Notas pertencentes a cada evento
CREATE TABLE nota_evento (
    id_nota_evento INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_evento_chart INT UNSIGNED NOT NULL,
    pista TINYINT UNSIGNED NOT NULL,
    tipo ENUM('tap', 'hold') NOT NULL,
    duracao_ms INT UNSIGNED NOT NULL DEFAULT 0,

    UNIQUE KEY uk_nota_evento_pista (id_evento_chart, pista),

    CONSTRAINT fk_nota_evento
        FOREIGN KEY (id_evento_chart)
        REFERENCES evento_chart(id_evento_chart)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- Histórico das partidas
CREATE TABLE partida (
    id_partida INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT UNSIGNED NOT NULL,
    id_chart INT UNSIGNED NOT NULL,
    pontuacao INT UNSIGNED NOT NULL DEFAULT 0,
    combo_maximo INT UNSIGNED NOT NULL DEFAULT 0,
    quantidade_perfect INT UNSIGNED NOT NULL DEFAULT 0,
    quantidade_great INT UNSIGNED NOT NULL DEFAULT 0,
    quantidade_good INT UNSIGNED NOT NULL DEFAULT 0,
    quantidade_miss INT UNSIGNED NOT NULL DEFAULT 0,
    precisao DECIMAL(5, 2) NOT NULL DEFAULT 0,
    iniciada_em DATETIME NOT NULL,
    finalizada_em DATETIME DEFAULT NULL,

    CONSTRAINT fk_partida_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario(id_usuario)
        ON DELETE RESTRICT,

    CONSTRAINT fk_partida_chart
        FOREIGN KEY (id_chart)
        REFERENCES chart(id_chart)
        ON DELETE RESTRICT
) ENGINE=InnoDB;
