CREATE DATABASE IF NOT EXISTS livrofacil
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE livrofacil;
SET NAMES utf8mb4;


CREATE TABLE IF NOT EXISTS series (
  id    TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome  VARCHAR(40)      NOT NULL,
  ordem TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_series_nome (nome)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categorias (
  id   SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(40)       NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categorias_nome (nome)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS usuarios (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome                 VARCHAR(120) NOT NULL,
  email                VARCHAR(150) NOT NULL,
  senha_hash           VARCHAR(255) NOT NULL,
  perfil               ENUM('aluno','admin') NOT NULL DEFAULT 'aluno',
  ativo                TINYINT(1)   NOT NULL DEFAULT 1,
  precisa_trocar_senha TINYINT(1)   NOT NULL DEFAULT 0,
  criado_em            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_email (email),
  CONSTRAINT ck_usuarios_ativo CHECK (ativo IN (0,1)),
  CONSTRAINT ck_usuarios_nome  CHECK (CHAR_LENGTH(TRIM(nome)) >= 3)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS alunos (
  usuario_id INT UNSIGNED     NOT NULL,
  matricula  VARCHAR(20)      NOT NULL,
  serie_id   TINYINT UNSIGNED NOT NULL,
  telefone   VARCHAR(11)      NOT NULL,
  PRIMARY KEY (usuario_id),
  UNIQUE KEY uq_alunos_matricula (matricula),
  KEY idx_alunos_serie (serie_id),
  CONSTRAINT fk_alunos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT fk_alunos_serie   FOREIGN KEY (serie_id)   REFERENCES series (id)   ON DELETE RESTRICT,
  CONSTRAINT ck_alunos_telefone CHECK (CHAR_LENGTH(telefone) BETWEEN 10 AND 11)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS livros (
  id                    INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  titulo                VARCHAR(150)      NOT NULL,
  autor                 VARCHAR(120)      NOT NULL,
  editora               VARCHAR(120)      NULL,
  ano_publicacao        SMALLINT UNSIGNED NULL,
  categoria_id          SMALLINT UNSIGNED NOT NULL,
  capa                  VARCHAR(255)      NULL,
  quantidade_total      SMALLINT UNSIGNED NOT NULL,
  quantidade_disponivel SMALLINT UNSIGNED NOT NULL,
  ativo                 TINYINT(1)        NOT NULL DEFAULT 1,
  criado_em             DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_livros_titulo_autor (titulo, autor),
  KEY idx_livros_categoria (categoria_id),
  CONSTRAINT fk_livros_categoria FOREIGN KEY (categoria_id) REFERENCES categorias (id) ON DELETE RESTRICT,
  CONSTRAINT ck_livros_quantidade CHECK (quantidade_total >= 1 AND quantidade_disponivel <= quantidade_total),
  CONSTRAINT ck_livros_ano CHECK (ano_publicacao IS NULL OR ano_publicacao BETWEEN 1000 AND 2100),
  CONSTRAINT ck_livros_ativo CHECK (ativo IN (0,1))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservas (
  id              INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  aluno_id        INT UNSIGNED     NOT NULL,
  livro_id        INT UNSIGNED     NOT NULL,
  data_reserva    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  data_retirada   DATE             NOT NULL,
  dias_emprestimo TINYINT UNSIGNED NOT NULL,
  status          ENUM('ativa','retirada','cancelada','expirada') NOT NULL DEFAULT 'ativa',
  ativa_flag      TINYINT GENERATED ALWAYS AS (CASE WHEN status = 'ativa' THEN 1 ELSE NULL END) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reserva_ativa (aluno_id, livro_id, ativa_flag),
  KEY idx_reservas_livro (livro_id),
  KEY idx_reservas_status (status, data_retirada),
  CONSTRAINT fk_reservas_aluno FOREIGN KEY (aluno_id) REFERENCES alunos (usuario_id) ON DELETE RESTRICT,
  CONSTRAINT fk_reservas_livro FOREIGN KEY (livro_id) REFERENCES livros (id)         ON DELETE RESTRICT,
  CONSTRAINT ck_reservas_dias  CHECK (dias_emprestimo IN (7,15,30))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS emprestimos (
  id                      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reserva_id              INT UNSIGNED NULL,
  aluno_id                INT UNSIGNED NOT NULL,
  livro_id                INT UNSIGNED NOT NULL,
  data_retirada           DATE         NOT NULL,
  data_prevista_devolucao DATE         NOT NULL,
  data_devolucao          DATE         NULL,
  status                  ENUM('ativo','devolvido') NOT NULL DEFAULT 'ativo',
  registrado_por          INT UNSIGNED NOT NULL,
  criado_em               DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ativo_flag              TINYINT GENERATED ALWAYS AS (CASE WHEN status = 'ativo' THEN 1 ELSE NULL END) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_emprestimo_reserva (reserva_id),
  UNIQUE KEY uq_emprestimo_ativo (aluno_id, livro_id, ativo_flag),
  KEY idx_emprestimos_livro (livro_id),
  KEY idx_emprestimos_status (status, data_prevista_devolucao),
  CONSTRAINT fk_emprestimos_reserva FOREIGN KEY (reserva_id)     REFERENCES reservas (id)         ON DELETE RESTRICT,
  CONSTRAINT fk_emprestimos_aluno   FOREIGN KEY (aluno_id)       REFERENCES alunos (usuario_id)   ON DELETE RESTRICT,
  CONSTRAINT fk_emprestimos_livro   FOREIGN KEY (livro_id)       REFERENCES livros (id)           ON DELETE RESTRICT,
  CONSTRAINT fk_emprestimos_admin   FOREIGN KEY (registrado_por) REFERENCES usuarios (id)         ON DELETE RESTRICT,
  CONSTRAINT ck_emprestimos_prazo      CHECK (data_prevista_devolucao >= data_retirada),
  CONSTRAINT ck_emprestimos_devolucao  CHECK (data_devolucao IS NULL OR data_devolucao >= data_retirada),
  CONSTRAINT ck_emprestimos_status     CHECK ((status = 'ativo' AND data_devolucao IS NULL)
                                           OR (status = 'devolvido' AND data_devolucao IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mensagens_contato (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome      VARCHAR(120) NOT NULL,
  email     VARCHAR(150) NOT NULL,
  assunto   VARCHAR(150) NOT NULL,
  mensagem  TEXT         NOT NULL,
  criada_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_tentativas (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email     VARCHAR(150) NOT NULL,
  ip        VARCHAR(45)  NOT NULL,
  criada_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tentativas (email, ip, criada_em)
) ENGINE=InnoDB;

INSERT IGNORE INTO series (nome, ordem) VALUES
  ('1º ano do Ensino Fundamental', 1), ('2º ano do Ensino Fundamental', 2),
  ('3º ano do Ensino Fundamental', 3), ('4º ano do Ensino Fundamental', 4),
  ('5º ano do Ensino Fundamental', 5), ('6º ano do Ensino Fundamental', 6),
  ('7º ano do Ensino Fundamental', 7), ('8º ano do Ensino Fundamental', 8),
  ('9º ano do Ensino Fundamental', 9), ('1º ano do Ensino Médio', 10),
  ('2º ano do Ensino Médio', 11),       ('3º ano do Ensino Médio', 12);

INSERT IGNORE INTO categorias (nome) VALUES
  ('Clássicos'), ('Literatura'), ('Infantil'), ('Ficção'), ('Aventura'),
  ('Romance'), ('Fantasia'), ('História'), ('Ciências');


INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo, precisa_trocar_senha)
SELECT 'Administrador', 'admin@livrofacil.local', '$2y$12$VJCbnXbGNiexcDJyhQ3X0OxEob6l6GiyUyug.JTgRg47upLt4hcwK', 'admin', 1, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM usuarios WHERE email = 'admin@livrofacil.local');
