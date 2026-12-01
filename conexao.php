<?php
declare(strict_types=1);

// Segredos locais: copie config.local.example.php para config.local.php.
// Não versione o arquivo local; em hospedagem, prefira variáveis de ambiente.
$configuracaoLocal = [];
if (is_file(__DIR__ . '/config.local.php')) {
    $valor = require __DIR__ . '/config.local.php';
    if (is_array($valor)) $configuracaoLocal = $valor;
}

function configBanco(string $variavel, string $chave, mixed $padrao = null): mixed
{
    global $configuracaoLocal;
    $valorAmbiente = getenv($variavel);
    return $valorAmbiente !== false ? $valorAmbiente : ($configuracaoLocal[$chave] ?? $padrao);
}

define('QG_DEMO_MODE', filter_var(configBanco('QG_DEMO_MODE', 'demo_mode', false), FILTER_VALIDATE_BOOLEAN));
$dbHost = (string)configBanco('QG_DB_HOST', 'db_host', '127.0.0.1');
$dbPort = (int)configBanco('QG_DB_PORT', 'db_port', 3306);
$dbName = (string)configBanco('QG_DB_NAME', 'db_name', 'quebra_galho');
$dbUser = configBanco('QG_DB_USER', 'db_user');
$dbPassword = configBanco('QG_DB_PASSWORD', 'db_password');

if (!is_string($dbUser) || !is_string($dbPassword) || $dbUser === '') {
    error_log('Quebra Galho: configuração do MySQL ausente.');
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(['error' => 'Configure o acesso ao MySQL antes de iniciar a aplicação.']));
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conexao = new mysqli($dbHost, $dbUser, $dbPassword, $dbName, $dbPort);
    $conexao->set_charset('utf8mb4');
} catch (Throwable $e) {
    error_log('Quebra Galho: conexão MySQL: ' . $e->getMessage());
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(['error' => 'Não foi possível conectar ao MySQL. Verifique o XAMPP e a configuração.']));
}
