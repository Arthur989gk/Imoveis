-- Rode DEPOIS do Imoveis.sql e do Banco_extra.sql
USE VELMORAIMOVEIS;

-- ---------- Cargos ----------
-- nivel_cargo: quanto maior, mais alto o cargo.
-- pode_cadastrar = 1 permite cadastrar funcionarios (sempre de cargo MENOR que o seu).
CREATE TABLE IF NOT EXISTS cargos (
    id_cargo INT AUTO_INCREMENT PRIMARY KEY,
    nome_cargo VARCHAR(50) NOT NULL UNIQUE,
    nivel_cargo INT NOT NULL UNIQUE,
    pode_cadastrar TINYINT(1) NOT NULL DEFAULT 0,
    descricao_cargo VARCHAR(200) NULL
) ENGINE=InnoDB;

INSERT INTO cargos (nome_cargo, nivel_cargo, pode_cadastrar, descricao_cargo) VALUES
('Dono',      100, 1, 'Proprietário da empresa. Único cargo que não pode ser atribuído a ninguém.'),
('Diretor',    80, 1, 'Direção da empresa. Cadastra gerentes e cargos abaixo.'),
('Gerente',    60, 1, 'Gerencia a equipe. Cadastra corretores e atendentes.'),
('Corretor',   40, 0, 'Atende clientes e acompanha visitas.'),
('Atendente',  20, 0, 'Responde mensagens e dúvidas dos clientes.');

-- ---------- Funcionários ----------
CREATE TABLE IF NOT EXISTS funcionarios (
    id_func INT AUTO_INCREMENT PRIMARY KEY,
    nome_func VARCHAR(100) NOT NULL,
    email_func VARCHAR(150) NOT NULL UNIQUE,
    senha_func VARCHAR(255) NOT NULL,
    telefone_func VARCHAR(20) NOT NULL DEFAULT '',
    cpf_func CHAR(11) NULL UNIQUE,
    foto_func VARCHAR(255) NULL,
    id_cargo INT NOT NULL,
    ativo_func TINYINT(1) NOT NULL DEFAULT 1,
    trocar_senha_func TINYINT(1) NOT NULL DEFAULT 1,   -- 1 = precisa trocar a senha no próximo login
    criado_por INT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_login DATETIME NULL,
    FOREIGN KEY (id_cargo) REFERENCES cargos(id_cargo),
    FOREIGN KEY (criado_por) REFERENCES funcionarios(id_func) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Único funcionário já cadastrado: o DONO.
-- E-mail:  dono@velmoraimoveis.com.br      Senha provisória: Velmora@2026
-- (o sistema obriga a trocar a senha no primeiro login; troque também o e-mail aqui se quiser)
INSERT INTO funcionarios (nome_func, email_func, senha_func, telefone_func, id_cargo, trocar_senha_func)
VALUES ('Dono Velmora', 'dono@velmoraimoveis.com.br', '$2b$10$cVYj7Bf6tAqee7x2xTpqEeigyDnBQ6jTkoHu1noirXparQmuzwccG', '',
        (SELECT id_cargo FROM cargos WHERE nome_cargo = 'Dono'), 1);

-- ---------- Mensagens da página Contato ----------
CREATE TABLE IF NOT EXISTS contatos (
    id_contato INT AUTO_INCREMENT PRIMARY KEY,
    id_usu INT NULL,
    nome_contato VARCHAR(100) NOT NULL,
    email_contato VARCHAR(150) NOT NULL,
    telefone_contato VARCHAR(20) NOT NULL DEFAULT '',
    assunto_contato VARCHAR(40) NOT NULL,
    mensagem_contato TEXT NOT NULL,
    status_contato VARCHAR(15) NOT NULL DEFAULT 'nova',      -- nova | respondida
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usu) REFERENCES usuarios(id_usu) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS respostas_contatos (
    id_resposta INT AUTO_INCREMENT PRIMARY KEY,
    id_contato INT NOT NULL,
    id_func INT NOT NULL,
    resposta TEXT NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_contato) REFERENCES contatos(id_contato) ON DELETE CASCADE,
    FOREIGN KEY (id_func) REFERENCES funcionarios(id_func) ON DELETE RESTRICT
) ENGINE=InnoDB;

SET @ddl = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE visitas ADD COLUMN mensagem_visita TEXT NULL',
        'SELECT 1')
    FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'visitas' AND column_name = 'mensagem_visita'
);
PREPARE migracao FROM @ddl;
EXECUTE migracao;
DEALLOCATE PREPARE migracao;

CREATE TABLE IF NOT EXISTS respostas_visitas (
    id_resposta INT AUTO_INCREMENT PRIMARY KEY,
    id_visita INT NOT NULL,
    id_func INT NULL,
    id_usu INT NULL,
    resposta TEXT NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_visita) REFERENCES visitas(id_visita) ON DELETE CASCADE,
    FOREIGN KEY (id_func) REFERENCES funcionarios(id_func) ON DELETE RESTRICT
) ENGINE=InnoDB;

ALTER TABLE respostas_visitas MODIFY id_func INT NULL;

SET @ddl = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE respostas_visitas ADD COLUMN id_usu INT NULL',
        'SELECT 1')
    FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'respostas_visitas' AND column_name = 'id_usu'
);
PREPARE migracao FROM @ddl;
EXECUTE migracao;
DEALLOCATE PREPARE migracao;

CREATE TABLE IF NOT EXISTS pagina_sobre (
    id_pagina TINYINT PRIMARY KEY,
    titulo VARCHAR(120) NOT NULL,
    subtitulo VARCHAR(255) NOT NULL,
    historia TEXT NOT NULL,
    missao TEXT NOT NULL,
    valores TEXT NOT NULL,
    atualizado_por INT NULL,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (atualizado_por) REFERENCES funcionarios(id_func) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO pagina_sobre (id_pagina, titulo, subtitulo, historia, missao, valores)
VALUES (
    1,
    'Sobre a Velmora',
    'Mais do que encontrar um imóvel, ajudamos você a encontrar seu lugar.',
    'A Velmora Imóveis conecta pessoas a espaços onde novas histórias podem começar. Nossa equipe acompanha cada etapa da busca com atenção, transparência e conhecimento do mercado.',
    'Oferecer uma experiência imobiliária clara, acolhedora e segura, entendendo as necessidades de cada cliente.',
    'Transparência, respeito, confiança, atendimento próximo e compromisso com escolhas bem informadas.'
);