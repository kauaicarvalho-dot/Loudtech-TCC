from pathlib import Path
root = Path(__file__).resolve().parents[1]
php=(root/'api/index.php').read_text()
js=(root/'js/config.js').read_text()
assert 'garantirContaDemoLogin' not in php
assert 'Access-Control-Allow-Origin: *' not in php
assert 'password_verify' in php
assert 'SELECT * FROM contratos WHERE id=? AND id_cliente=? FOR UPDATE' in php
assert "if(!modoDemonstracao())out(['error'=>'Operação financeira indisponível" in php
assert 'demoAccountPassword' not in js
assert 'Loudtech123' not in php
assert "[$id,$me,$titulo" in php
assert "'currentUser'=>pub($current,true)" in php
print('OK: verificações estáticas essenciais')
