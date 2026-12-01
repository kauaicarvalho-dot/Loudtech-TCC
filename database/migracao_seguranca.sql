USE quebra_galho;
CREATE TABLE IF NOT EXISTS tentativas_login (
  chave CHAR(64) PRIMARY KEY,
  falhas INT UNSIGNED NOT NULL DEFAULT 0,
  ultima_tentativa DATETIME NOT NULL,
  bloqueado_ate DATETIME NULL,
  INDEX idx_login_bloqueado (bloqueado_ate)
) ENGINE=InnoDB;
-- Tokens antigos em texto puro não são compatíveis com sessões protegidas por hash.
DELETE FROM sessoes;

-- Desativa somente a antiga conta de demonstração caso ainda use o hash divulgado.
UPDATE usuarios SET ativo=0 WHERE id='u1' AND senha_hash='$2b$12$fUsEfc2j27vVg4zHgTbiMe/YfR5S6fp4B0fsx.KIkfapL/u8./lFW';
