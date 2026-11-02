-- Limpa contas e dados de teste, preservando o funcionário dono.
-- Execute primeiro um backup completo do banco velmoraimoveis.
-- Por padrão, este script NÃO apaga nada: preencha as duas confirmações abaixo
-- somente depois de verificar o backup e o funcionário dono.

USE velmoraimoveis;

SET @email_dono = 'dono@velmoraimoveis.com.br';
SET @confirmacao_backup = '';
SET @confirmacao_limpeza = '';

START TRANSACTION;

SET @id_dono = NULL;
SELECT id_func INTO @id_dono
FROM funcionarios
WHERE email_func = @email_dono
LIMIT 1
FOR UPDATE;

SET @pode_limpar = IF(
    @id_dono IS NOT NULL
    AND @confirmacao_backup = 'BACKUP_CONFIRMADO'
    AND @confirmacao_limpeza = 'APAGAR_CLIENTES_E_FUNCIONARIOS',
    1,
    0
);

-- Prévia do alvo e dos registros que serão removidos.
SELECT
    @pode_limpar AS limpeza_autorizada,
    @id_dono AS id_dono_preservado,
    @email_dono AS email_dono_preservado,
    (SELECT COUNT(*) FROM usuarios) AS clientes_a_remover,
    (SELECT COUNT(*) FROM visitas) AS visitas_e_conversas_a_remover,
    (SELECT COUNT(*) FROM contatos) AS contatos_a_remover,
    (SELECT COUNT(*) FROM funcionarios WHERE id_func <> @id_dono) AS funcionarios_a_remover;

-- Remove respostas antes das mensagens e funcionários, respeitando as FKs.
DELETE FROM respostas_contatos
WHERE @pode_limpar = 1;

DELETE FROM contatos
WHERE @pode_limpar = 1;

DELETE FROM respostas_visitas
WHERE @pode_limpar = 1;

DELETE FROM visitas
WHERE @pode_limpar = 1;

DELETE FROM usuarios
WHERE @pode_limpar = 1;

DELETE FROM funcionarios
WHERE @pode_limpar = 1
  AND id_func <> @id_dono;

COMMIT;

-- Se limpeza_autorizada for 0, nada foi apagado. Reveja as confirmações
-- e se o funcionário dono existe antes de executar novamente.
SELECT
    @pode_limpar AS limpeza_executada,
    @id_dono AS id_dono_preservado,
    (SELECT COUNT(*) FROM usuarios) AS clientes_restantes,
    (SELECT COUNT(*) FROM visitas) AS visitas_restantes,
    (SELECT COUNT(*) FROM respostas_visitas) AS respostas_de_visitas_restantes,
    (SELECT COUNT(*) FROM contatos) AS contatos_restantes,
    (SELECT COUNT(*) FROM respostas_contatos) AS respostas_de_contatos_restantes,
    (SELECT COUNT(*) FROM funcionarios WHERE id_func <> @id_dono) AS outros_funcionarios_restantes;

SELECT id_func, nome_func, email_func
FROM funcionarios
WHERE email_func = @email_dono;
