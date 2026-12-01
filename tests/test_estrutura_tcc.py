from pathlib import Path
r = Path(__file__).resolve().parents[1]
api = (r / 'api/index.php').read_text(encoding='utf-8')
seguranca = (r / 'api/security.php').read_text(encoding='utf-8')
simulacao = (r / 'api/simulacao_demo.php').read_text(encoding='utf-8')
sql = (r / 'database/schema_mysql.sql').read_text(encoding='utf-8')
config = (r / 'conexao.php').read_text(encoding='utf-8')
assert "config.local.php" in config
assert "QG_DEMO_MODE" in config
assert "transferirPagamentoFicticio($conexao, $c)" in api
assert "transferirPagamentoFicticio($db, $contrato)" in simulacao
assert "UPDATE usuarios SET saldo=saldo-? WHERE id=? AND saldo>=?" in seguranca
assert "VALUES(?,?,?,'debito',?,'Pagamento virtual de serviço')" in seguranca
assert "VALUES(?,?,?,'credito',?,'Recebimento virtual de serviço')" in seguranca
assert "UNIQUE KEY uk_carteira_contrato_usuario_tipo" in sql
assert (r / 'database/INSTALAR_NO_PHPMYADMIN.sql').is_file()
print('OK: estrutura TCC, MySQL, fluxo financeiro fictício, documentação')
