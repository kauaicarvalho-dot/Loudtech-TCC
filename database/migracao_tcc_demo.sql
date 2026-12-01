USE quebra_galho;
-- Execute APENAS em uma base criada antes desta versão, após um backup.
-- Não execute caso haja lançamentos duplicados por contrato, usuário e tipo.
ALTER TABLE transacoes_carteira
    ADD UNIQUE KEY uk_carteira_contrato_usuario_tipo (id_contrato,id_usuario,tipo);
