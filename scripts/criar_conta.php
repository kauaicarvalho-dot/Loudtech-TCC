<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acesso negado');
}
if (count($argv) !== 3) {
    fwrite(STDERR, "Uso: php scripts/criar_conta.php 'Nome' email@exemplo.com\n");
    exit(1);
}
[$script, $nome, $email] = $argv;
fwrite(STDOUT, "Senha (pode ficar visível no terminal): ");
$senha = rtrim((string)fgets(STDIN), "\r\n");
$email = strtolower(trim($email));
if (strlen(trim($nome)) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($senha) < 12) {
    fwrite(STDERR,"Nome, e-mail ou senha inválidos (mínimo 12 caracteres para a senha).\n");
    exit(1);
}
require dirname(__DIR__) . '/conexao.php';
$id='u_'.bin2hex(random_bytes(12));
$stmt=$conexao->prepare("INSERT INTO usuarios(id,nome,email,senha_hash,tipo_usuario,ativo) VALUES(?,?,?,?,'ambos',1)");
$hash=password_hash($senha,PASSWORD_DEFAULT);
$stmt->bind_param('ssss',$id,$nome,$email,$hash);
try{$stmt->execute();echo "Conta criada.\n";}catch(mysqli_sql_exception $e){error_log($e->getMessage());fwrite(STDERR,"Não foi possível criar a conta.\n");exit(1);}
