<?php
declare(strict_types=1);
require dirname(__DIR__) . '/api/validacoes.php';
require dirname(__DIR__) . '/api/security.php';
function teste(bool $cond, string $nome): void {
    if (!$cond) {fwrite(STDERR, "FALHA: $nome\n");exit(1);}
    echo "OK: $nome\n";
}
teste(cpfValido('529.982.247-25'), 'CPF válido');
teste(!cpfValido('111.111.111-11'), 'CPF repetido inválido');
teste(validarNascimento16('2019-01-01') !== null, 'bloqueio de menores');
teste(validarNascimento16('1995-01-01') === null, 'maior de idade');
teste(validarNascimento16('2024-02-30') !== null, 'data impossível');
teste(exigirValorPositivo('12.50') === 12.5, 'valor positivo com centavos');
$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . str_repeat('a', 64);
teste(tokenRecebido() === str_repeat('a',64), 'token Bearer válido');
$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer not-a-valid-token';
teste(tokenRecebido() === '', 'token Bearer inválido');
