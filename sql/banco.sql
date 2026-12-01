-- =============================================================================
-- sql/banco.sql
-- Schema Oficial, VIEW vw_classificacao e Massa de Teste (2025 + 2026)
-- Projeto: Copa Interclasse Handebol ("Dynamo")
-- Compatível com MariaDB / MySQL (ONLY_FULL_GROUP_BY ativo)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS copa_interclasse
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE copa_interclasse;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW IF EXISTS vw_classificacao;
DROP TABLE IF EXISTS eventos_sumula;
DROP TABLE IF EXISTS partidas;
DROP TABLE IF EXISTS jogadores;
DROP TABLE IF EXISTS equipes;
DROP TABLE IF EXISTS edicoes;
DROP TABLE IF EXISTS usuarios;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. Tabela de Usuários (Organizador e Mesário)
-- -----------------------------------------------------------------------------
CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL,
    senha VARCHAR(255) NOT NULL,
    perfil ENUM('organizador', 'mesario') NOT NULL DEFAULT 'mesario',
    situacao ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo',
    criado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Tabela de Edições do Torneio
-- -----------------------------------------------------------------------------
CREATE TABLE edicoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ano SMALLINT UNSIGNED NOT NULL,
    nome VARCHAR(120) NOT NULL,
    status ENUM('andamento', 'encerrada') NOT NULL DEFAULT 'andamento',
    criado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_edicoes_ano (ano)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Tabela de Equipes
-- -----------------------------------------------------------------------------
CREATE TABLE equipes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    edicao_id INT UNSIGNED NOT NULL,
    turma VARCHAR(60) NOT NULL,
    nome VARCHAR(120) NOT NULL,
    grupo ENUM('A', 'B') NULL DEFAULT NULL,
    cor_uniforme VARCHAR(60) NOT NULL,
    situacao ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo',
    criado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_equipes_edicao_nome (edicao_id, nome),
    CONSTRAINT fk_equipes_edicao FOREIGN KEY (edicao_id) REFERENCES edicoes (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. Tabela de Jogadores (7 a 14 atletas por equipe - RN05)
-- -----------------------------------------------------------------------------
CREATE TABLE jogadores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    equipe_id INT UNSIGNED NOT NULL,
    nome VARCHAR(120) NOT NULL,
    rm VARCHAR(30) NOT NULL,
    numero_camisa TINYINT UNSIGNED NOT NULL,
    situacao ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo',
    criado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_jogadores_equipe_camisa (equipe_id, numero_camisa),
    UNIQUE KEY uk_jogadores_equipe_rm (equipe_id, rm),
    CONSTRAINT fk_jogadores_equipe FOREIGN KEY (equipe_id) REFERENCES equipes (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. Tabela de Partidas
-- -----------------------------------------------------------------------------
CREATE TABLE partidas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    edicao_id INT UNSIGNED NOT NULL,
    fase ENUM('grupos', 'quartas', 'semifinal', 'final') NOT NULL DEFAULT 'grupos',
    grupo ENUM('A', 'B') NULL DEFAULT NULL,
    data DATE NOT NULL,
    horario TIME NOT NULL,
    quadra TINYINT UNSIGNED NOT NULL DEFAULT 1,
    equipe_casa_id INT UNSIGNED NOT NULL,
    equipe_visitante_id INT UNSIGNED NOT NULL,
    mesario_id INT UNSIGNED NULL DEFAULT NULL,
    status ENUM('agendada', 'andamento', 'encerrada') NOT NULL DEFAULT 'agendada',
    placar_casa_7m TINYINT UNSIGNED NULL DEFAULT NULL,
    placar_visitante_7m TINYINT UNSIGNED NULL DEFAULT NULL,
    criado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_partidas_conflito (data, horario, quadra),
    CONSTRAINT fk_partidas_edicao FOREIGN KEY (edicao_id) REFERENCES edicoes (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_partidas_casa FOREIGN KEY (equipe_casa_id) REFERENCES equipes (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_partidas_visitante FOREIGN KEY (equipe_visitante_id) REFERENCES equipes (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_partidas_mesario FOREIGN KEY (mesario_id) REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. Tabela de Eventos da Súmula (Placar calculado por COUNT de 'gol')
-- -----------------------------------------------------------------------------
CREATE TABLE eventos_sumula (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    partida_id INT UNSIGNED NOT NULL,
    jogador_id INT UNSIGNED NOT NULL,
    tipo ENUM('gol', 'exclusao_2min', 'cartao_amarelo', 'cartao_vermelho') NOT NULL,
    minuto TINYINT UNSIGNED NOT NULL,
    criado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_eventos_partida_tipo (partida_id, tipo),
    INDEX idx_eventos_jogador (jogador_id),
    CONSTRAINT fk_eventos_partida FOREIGN KEY (partida_id) REFERENCES partidas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_eventos_jogador FOREIGN KEY (jogador_id) REFERENCES jogadores (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. VIEW vw_classificacao (RN01 a RN04, UNION ALL, ONLY_FULL_GROUP_BY safe)
-- Pontuação no Handebol: Vitória = 2 pts, Empate = 1 pt, Derrota = 0 pts
-- -----------------------------------------------------------------------------
CREATE VIEW vw_classificacao AS
SELECT
    e.edicao_id,
    e.grupo,
    e.id AS equipe_id,
    e.nome AS equipe,
    e.turma,
    COALESCE(SUM(res.jogos), 0) AS J,
    COALESCE(SUM(res.vitorias), 0) AS V,
    COALESCE(SUM(res.empates), 0) AS E,
    COALESCE(SUM(res.derrotas), 0) AS D,
    COALESCE(SUM(res.gols_pro), 0) AS GP,
    COALESCE(SUM(res.gols_contra), 0) AS GC,
    COALESCE(SUM(res.gols_pro), 0) - COALESCE(SUM(res.gols_contra), 0) AS SG,
    COALESCE(SUM(res.pontos), 0) AS P
FROM equipes e
LEFT JOIN (
    -- Perspectiva Mandante
    SELECT
        m.equipe_casa_id AS equipe_id,
        1 AS jogos,
        CASE WHEN m.gols_casa > m.gols_visitante THEN 1 ELSE 0 END AS vitorias,
        CASE WHEN m.gols_casa = m.gols_visitante THEN 1 ELSE 0 END AS empates,
        CASE WHEN m.gols_casa < m.gols_visitante THEN 1 ELSE 0 END AS derrotas,
        m.gols_casa AS gols_pro,
        m.gols_visitante AS gols_contra,
        CASE
            WHEN m.gols_casa > m.gols_visitante THEN 2
            WHEN m.gols_casa = m.gols_visitante THEN 1
            ELSE 0
        END AS pontos
    FROM (
        SELECT
            p.id,
            p.equipe_casa_id,
            p.equipe_visitante_id,
            (SELECT COUNT(*) FROM eventos_sumula es INNER JOIN jogadores j ON es.jogador_id = j.id WHERE es.partida_id = p.id AND es.tipo = 'gol' AND j.equipe_id = p.equipe_casa_id) AS gols_casa,
            (SELECT COUNT(*) FROM eventos_sumula es INNER JOIN jogadores j ON es.jogador_id = j.id WHERE es.partida_id = p.id AND es.tipo = 'gol' AND j.equipe_id = p.equipe_visitante_id) AS gols_visitante
        FROM partidas p
        WHERE p.fase = 'grupos' AND p.status = 'encerrada'
    ) m

    UNION ALL

    -- Perspectiva Visitante
    SELECT
        m.equipe_visitante_id AS equipe_id,
        1 AS jogos,
        CASE WHEN m.gols_visitante > m.gols_casa THEN 1 ELSE 0 END AS vitorias,
        CASE WHEN m.gols_visitante = m.gols_casa THEN 1 ELSE 0 END AS empates,
        CASE WHEN m.gols_visitante < m.gols_casa THEN 1 ELSE 0 END AS derrotas,
        m.gols_visitante AS gols_pro,
        m.gols_casa AS gols_contra,
        CASE
            WHEN m.gols_visitante > m.gols_casa THEN 2
            WHEN m.gols_visitante = m.gols_casa THEN 1
            ELSE 0
        END AS pontos
    FROM (
        SELECT
            p.id,
            p.equipe_casa_id,
            p.equipe_visitante_id,
            (SELECT COUNT(*) FROM eventos_sumula es INNER JOIN jogadores j ON es.jogador_id = j.id WHERE es.partida_id = p.id AND es.tipo = 'gol' AND j.equipe_id = p.equipe_casa_id) AS gols_casa,
            (SELECT COUNT(*) FROM eventos_sumula es INNER JOIN jogadores j ON es.jogador_id = j.id WHERE es.partida_id = p.id AND es.tipo = 'gol' AND j.equipe_id = p.equipe_visitante_id) AS gols_visitante
        FROM partidas p
        WHERE p.fase = 'grupos' AND p.status = 'encerrada'
    ) m
) res ON res.equipe_id = e.id
WHERE e.situacao = 'ativo' AND e.grupo IS NOT NULL
GROUP BY e.edicao_id, e.grupo, e.id, e.nome, e.turma;

-- =============================================================================
-- 8. MASSA DE TESTE (SEED)
-- =============================================================================

-- Usuários (Senhas: admin123 / mesario123)
INSERT INTO usuarios (id, nome, email, senha, perfil, situacao) VALUES
(1, 'Coordenação Dynamo', 'organizador@dynamo.edu.br', '$2y$10$P73MIx2Oepye9QVkfz6i.e1NeQBAUp1OyZCW3kgvCGipwccKVR9iG', 'organizador', 'ativo'),
(2, 'Mesário Oficial', 'mesario@dynamo.edu.br', '$2y$10$v2zzomxvVGv5oZi/tBhV0upmn1szJUBUkkAsDky.a94BYSLs4ZAX2', 'mesario', 'ativo');

-- Edições (2025 encerrada + 2026 em andamento)
INSERT INTO edicoes (id, ano, nome, status) VALUES
(1, 2025, 'Copa Interclasse Handebol 2025', 'encerrada'),
(2, 2026, 'Copa Interclasse Handebol 2026', 'andamento');

-- Equipes Edição 2025 (4 equipes - encerrada)
INSERT INTO equipes (id, edicao_id, turma, nome, grupo, cor_uniforme, situacao) VALUES
(1, 1, '3ºA', 'Titãs 3A', 'A', 'Laranja e Preto', 'ativo'),
(2, 1, '3ºB', 'Falcões 3B', 'A', 'Azul Marinho', 'ativo'),
(3, 1, '2ºA', 'Leões 2A', 'B', 'Ciano e Branco', 'ativo'),
(4, 1, '2ºB', 'Panteras 2B', 'B', 'Preto e Dourado', 'ativo');

-- Equipes Edição 2026 (6 equipes em 2 grupos: A e B)
INSERT INTO equipes (id, edicao_id, turma, nome, grupo, cor_uniforme, situacao) VALUES
(5, 2, '3ºA', 'Dynamo 3A', 'A', 'Laranja Neon', 'ativo'),
(6, 2, '3ºB', 'Vipers 3B', 'A', 'Azul Ciano', 'ativo'),
(7, 2, '1ºA', 'Spartans 1A', 'A', 'Vermelho Carmesim', 'ativo'),
(8, 2, '2ºA', 'Sharks 2A', 'B', 'Azul Petróleo', 'ativo'),
(9, 2, '2ºB', 'Wolves 2B', 'B', 'Cinza Grafite', 'ativo'),
(10, 2, '1ºB', 'Hawks 1B', 'B', 'Verde Esmeralda', 'ativo');

-- Jogadores Edição 2025 (mínimo para histórico e final)
INSERT INTO jogadores (id, equipe_id, nome, rm, numero_camisa, situacao) VALUES
(1, 1, 'Lucas Ferreira', '25001', 10, 'ativo'),
(2, 1, 'Rafael Costa', '25002', 7, 'ativo'),
(3, 2, 'Bruno Almeida', '25003', 9, 'ativo'),
(4, 3, 'Gabriel Lima', '25004', 11, 'ativo'),
(5, 4, 'Matheus Rocha', '25005', 5, 'ativo');

-- Jogadores Edição 2026 (7 atletas para equipes principais para validar RN05)
INSERT INTO jogadores (id, equipe_id, nome, rm, numero_camisa, situacao) VALUES
-- Equipe 5: Dynamo 3A (7 atletas)
(6, 5, 'Pedro Henrique', '26101', 1, 'ativo'),
(7, 5, 'Cauã Silva', '26102', 4, 'ativo'),
(8, 5, 'Thiago Mendes', '26103', 7, 'ativo'),
(9, 5, 'Enzo Oliveira', '26104', 9, 'ativo'),
(10, 5, 'João Vitor', '26105', 10, 'ativo'),
(11, 5, 'Davi Santos', '26106', 11, 'ativo'),
(12, 5, 'Guilherme Souza', '26107', 14, 'ativo'),
-- Equipe 6: Vipers 3B (7 atletas)
(13, 6, 'Arthur Ribeiro', '26201', 1, 'ativo'),
(14, 6, 'Felipe Cardoso', '26202', 5, 'ativo'),
(15, 6, 'Vitor Hugo', '26203', 8, 'ativo'),
(16, 6, 'Murilo Dias', '26204', 10, 'ativo'),
(17, 6, 'Nicolas Gomes', '26205', 12, 'ativo'),
(18, 6, 'Igor Martins', '26206', 13, 'ativo'),
(19, 6, 'Leonardo Nunes', '26207', 15, 'ativo'),
-- Equipe 7: Spartans 1A (7 atletas)
(20, 7, 'Samuel Castro', '26301', 1, 'ativo'),
(21, 7, 'Caio Barbosa', '26302', 3, 'ativo'),
(22, 7, 'Breno Teixeira', '26303', 6, 'ativo'),
(23, 7, 'Heitor Vieira', '26304', 9, 'ativo'),
(24, 7, 'Lucca Moreira', '26305', 11, 'ativo'),
(25, 7, 'Danilo Azevedo', '26306', 17, 'ativo'),
(26, 7, 'Yuri Pereira', '26307', 20, 'ativo'),
-- Equipe 8: Sharks 2A (7 atletas)
(27, 8, 'André Luiz', '26401', 1, 'ativo'),
(28, 8, 'Gustavo Nogueira', '26402', 2, 'ativo'),
(29, 8, 'Rodrigo Cunha', '26403', 7, 'ativo'),
(30, 8, 'Eduardo Ramos', '26404', 10, 'ativo'),
(31, 8, 'Vinícius Melo', '26405', 14, 'ativo'),
(32, 8, 'Henrique Duarte', '26406', 18, 'ativo'),
(33, 8, 'Diego Monteiro', '26407', 22, 'ativo'),
-- Equipe 9: Wolves 2B (7 atletas)
(34, 9, 'Fábio Correia', '26501', 1, 'ativo'),
(35, 9, 'Renan Batista', '26502', 4, 'ativo'),
(36, 9, 'Marcos Paulo', '26503', 9, 'ativo'),
(37, 9, 'Otávio Freitas', '26504', 10, 'ativo'),
(38, 9, 'Sérgio Lopes', '26505', 15, 'ativo'),
(39, 9, 'Alexandre Pires', '26506', 19, 'ativo'),
(40, 9, 'Danilo Moura', '26507', 21, 'ativo'),
-- Equipe 10: Hawks 1B (7 atletas)
(41, 10, 'Pietro Santana', '26601', 1, 'ativo'),
(42, 10, 'Ryan Carvalho', '26602', 6, 'ativo'),
(43, 10, 'Kaio Fernandes', '26603', 8, 'ativo'),
(44, 10, 'Wesley Araujo', '26604', 10, 'ativo'),
(45, 10, 'Erick Teixeira', '26605', 12, 'ativo'),
(46, 10, 'Jonas Cavalcanti', '26606', 16, 'ativo'),
(47, 10, 'César Augusto', '26607', 23, 'ativo');

-- Partidas Edição 2025 (Final encerrada)
INSERT INTO partidas (id, edicao_id, fase, grupo, data, horario, quadra, equipe_casa_id, equipe_visitante_id, mesario_id, status) VALUES
(1, 1, 'final', NULL, '2025-10-20', '15:00:00', 1, 1, 3, 2, 'encerrada');

INSERT INTO eventos_sumula (partida_id, jogador_id, tipo, minuto) VALUES
(1, 1, 'gol', 5), (1, 1, 'gol', 12), (1, 2, 'gol', 18), (1, 1, 'gol', 31),
(1, 4, 'gol', 9), (1, 4, 'gol', 25);

-- Partidas Edição 2026 (Grupos A e B: encerrada, andamento, agendada)
INSERT INTO partidas (id, edicao_id, fase, grupo, data, horario, quadra, equipe_casa_id, equipe_visitante_id, mesario_id, status) VALUES
(2, 2, 'grupos', 'A', '2026-11-28', '09:00:00', 1, 5, 6, 2, 'encerrada'),
(3, 2, 'grupos', 'B', '2026-11-28', '10:00:00', 1, 8, 9, 2, 'encerrada'),
(4, 2, 'grupos', 'A', '2026-12-01', '15:00:00', 1, 5, 7, 2, 'andamento'),
(5, 2, 'grupos', 'B', '2026-12-02', '14:00:00', 1, 8, 10, 2, 'agendada'),
(6, 2, 'grupos', 'A', '2026-12-02', '15:00:00', 1, 6, 7, 2, 'agendada'),
(7, 2, 'grupos', 'B', '2026-12-02', '16:00:00', 1, 9, 10, 2, 'agendada');

-- Eventos Edição 2026
INSERT INTO eventos_sumula (partida_id, jogador_id, tipo, minuto) VALUES
(2, 10, 'gol', 4), (2, 10, 'gol', 11), (2, 8, 'gol', 17), (2, 9, 'gol', 26),
(2, 16, 'gol', 8), (2, 15, 'gol', 22), (2, 14, 'exclusao_2min', 19),
(3, 30, 'gol', 6), (3, 30, 'gol', 14), (3, 29, 'gol', 29),
(3, 37, 'gol', 12), (3, 36, 'gol', 20), (3, 37, 'gol', 35),
(4, 10, 'gol', 3), (4, 8, 'gol', 9), (4, 23, 'gol', 7);
