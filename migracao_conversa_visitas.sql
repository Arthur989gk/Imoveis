-- Execute uma vez no banco velmoraimoveis para habilitar a conversa nas visitas.
USE VELMORAIMOVEIS;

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
    WHERE table_schema = DATABASE()
      AND table_name = 'respostas_visitas'
      AND column_name = 'id_usu'
);
PREPARE migracao FROM @ddl;
EXECUTE migracao;
DEALLOCATE PREPARE migracao;
