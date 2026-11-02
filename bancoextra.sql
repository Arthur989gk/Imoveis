-- Rode este arquivo DEPOIS do Imoveis.sql (usa o banco velmoraimoveis)
USE VELMORAIMOVEIS;

CREATE TABLE IF NOT EXISTS imoveis (
    id_imovel INT AUTO_INCREMENT PRIMARY KEY,
    titulo_imovel VARCHAR(120) NOT NULL,
    local_imovel VARCHAR(150) NOT NULL,
    tipo_imovel VARCHAR(10) NOT NULL DEFAULT 'Venda',      -- 'Venda' ou 'Aluguel'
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

CREATE TABLE IF NOT EXISTS favoritos (
    id_usu INT NOT NULL,
    id_imovel INT NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usu, id_imovel),
    FOREIGN KEY (id_usu) REFERENCES usuarios(id_usu) ON DELETE CASCADE,
    FOREIGN KEY (id_imovel) REFERENCES imoveis(id_imovel) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS visitas (
    id_visita INT AUTO_INCREMENT PRIMARY KEY,
    id_usu INT NOT NULL,
    id_imovel INT NOT NULL,
    data_visita DATE NOT NULL,
    hora_visita TIME NOT NULL,
    status_visita VARCHAR(15) NOT NULL DEFAULT 'agendada',  -- agendada | cancelada | realizada
    mensagem_visita TEXT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usu) REFERENCES usuarios(id_usu) ON DELETE CASCADE,
    FOREIGN KEY (id_imovel) REFERENCES imoveis(id_imovel) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS preferencias_usu (
    id_usu INT PRIMARY KEY,
    alerta_lancamentos TINYINT(1) NOT NULL DEFAULT 1,
    lembrete_visitas TINYINT(1) NOT NULL DEFAULT 1,
    novidades TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (id_usu) REFERENCES usuarios(id_usu) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Os 4 imóveis que já estavam em destaque no Index
INSERT INTO imoveis (id_imovel, titulo_imovel, local_imovel, tipo_imovel, preco_imovel, quartos_imovel, banheiros_imovel, vagas_imovel, area_imovel, img_imovel, destaque_imovel) VALUES
(1, 'Casa com piscina',        'Jardim Europa, São Paulo',        'Venda',   2850000, 4, 5, 4, 420, 'img/imovel1.jpg', 1),
(2, 'Apartamento na Vila Nova','Vila Nova Conceição, São Paulo',  'Venda',   1490000, 3, 3, 2, 142, 'img/imovel2.jpg', 1),
(3, 'Studio mobiliado',        'Pinheiros, São Paulo',            'Aluguel',    4200, 1, 1, 1,  38, 'img/imovel3.jpg', 1),
(4, 'Cobertura duplex',        'Moema, São Paulo',                'Venda',   3900000, 4, 4, 3, 310, 'img/imovel4.jpg', 1);