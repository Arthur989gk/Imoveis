-- Execute no banco velmoraimoveis após importar os esquemas base; pode ser executado novamente.
USE VELMORAIMOVEIS;

-- Garante as tabelas que alimentam o catálogo, o painel e o formulário de contato.
-- Em instalações existentes, CREATE TABLE IF NOT EXISTS preserva os registros.
CREATE TABLE IF NOT EXISTS imoveis (
    id_imovel INT AUTO_INCREMENT PRIMARY KEY,
    titulo_imovel VARCHAR(120) NOT NULL,
    local_imovel VARCHAR(150) NOT NULL,
    tipo_imovel VARCHAR(10) NOT NULL DEFAULT 'Venda',
    preco_imovel DECIMAL(12,2) NOT NULL,
    quartos_imovel INT NOT NULL DEFAULT 0,
    banheiros_imovel INT NOT NULL DEFAULT 0,
    vagas_imovel INT NOT NULL DEFAULT 0,
    area_imovel INT NOT NULL DEFAULT 0,
    img_imovel VARCHAR(255) NULL,
    destaque_imovel TINYINT(1) NOT NULL DEFAULT 0,
    descricao_imovel TEXT NULL,
    status_imovel VARCHAR(20) NOT NULL DEFAULT 'disponivel'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contatos (
    id_contato INT AUTO_INCREMENT PRIMARY KEY,
    id_usu INT NULL,
    nome_contato VARCHAR(100) NOT NULL,
    email_contato VARCHAR(150) NOT NULL,
    telefone_contato VARCHAR(20) NOT NULL DEFAULT '',
    assunto_contato VARCHAR(40) NOT NULL,
    mensagem_contato TEXT NOT NULL,
    status_contato VARCHAR(15) NOT NULL DEFAULT 'nova',
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usu) REFERENCES usuarios(id_usu) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS visitas (
    id_visita INT AUTO_INCREMENT PRIMARY KEY,
    id_usu INT NOT NULL,
    id_imovel INT NOT NULL,
    data_visita DATE NOT NULL,
    hora_visita TIME NOT NULL,
    status_visita VARCHAR(15) NOT NULL DEFAULT 'agendada',
    mensagem_visita TEXT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usu) REFERENCES usuarios(id_usu) ON DELETE CASCADE,
    FOREIGN KEY (id_imovel) REFERENCES imoveis(id_imovel) ON DELETE CASCADE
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

SET @ddl = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE funcionarios ADD COLUMN cpf_func CHAR(11) NULL',
        'SELECT 1')
    FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'funcionarios' AND column_name = 'cpf_func'
);
PREPARE migracao FROM @ddl;
EXECUTE migracao;
DEALLOCATE PREPARE migracao;

SET @ddl = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE funcionarios ADD COLUMN foto_func VARCHAR(255) NULL',
        'SELECT 1')
    FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'funcionarios' AND column_name = 'foto_func'
);
PREPARE migracao FROM @ddl;
EXECUTE migracao;
DEALLOCATE PREPARE migracao;

SET @ddl = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE funcionarios ADD UNIQUE KEY uq_funcionarios_cpf (cpf_func)',
        'SELECT 1')
    FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'funcionarios' AND index_name = 'uq_funcionarios_cpf'
);
PREPARE migracao FROM @ddl;
EXECUTE migracao;
DEALLOCATE PREPARE migracao;

SET @ddl = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE imoveis ADD COLUMN descricao_imovel TEXT NULL',
        'SELECT 1')
    FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'imoveis' AND column_name = 'descricao_imovel'
);
PREPARE migracao FROM @ddl;
EXECUTE migracao;
DEALLOCATE PREPARE migracao;

SET @ddl = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE imoveis ADD COLUMN status_imovel VARCHAR(20) NOT NULL DEFAULT ''disponivel''',
        'SELECT 1')
    FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'imoveis' AND column_name = 'status_imovel'
);
PREPARE migracao FROM @ddl;
EXECUTE migracao;
DEALLOCATE PREPARE migracao;

UPDATE imoveis
SET status_imovel = 'disponivel'
WHERE status_imovel IS NULL OR status_imovel = '';

CREATE TABLE IF NOT EXISTS respostas_contatos (
    id_resposta INT AUTO_INCREMENT PRIMARY KEY,
    id_contato INT NOT NULL,
    id_func INT NOT NULL,
    resposta TEXT NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_contato) REFERENCES contatos(id_contato) ON DELETE CASCADE,
    FOREIGN KEY (id_func) REFERENCES funcionarios(id_func) ON DELETE RESTRICT
) ENGINE=InnoDB;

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
