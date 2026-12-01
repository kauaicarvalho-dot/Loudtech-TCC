<?php
declare(strict_types=1);

function modoDemonstracao(): bool
{
    return defined('QG_DEMO_MODE') && QG_DEMO_MODE === true;
}

function chaveTentativaLogin(string $email): string
{
    // Bind the limit to an e-mail and source IP; do not trust X-Forwarded-For.
    return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n" . $email);
}

function verificarLimiteLogin(mysqli $db, string $email): void
{
    $r = one($db,
        'SELECT bloqueado_ate FROM tentativas_login WHERE chave=?',
        's', [chaveTentativaLogin($email)]);
    if ($r && $r['bloqueado_ate'] !== null && strtotime($r['bloqueado_ate']) > time()) {
        header('Retry-After: 900');
        out(['error' => 'Muitas tentativas. Tente novamente em 15 minutos.'], 429);
    }
}

function registrarFalhaLogin(mysqli $db, string $email): void
{
    runq($db, "INSERT INTO tentativas_login(chave,falhas,ultima_tentativa,bloqueado_ate)
                VALUES(?,1,NOW(),NULL)
                ON DUPLICATE KEY UPDATE
                falhas=IF(ultima_tentativa<DATE_SUB(NOW(),INTERVAL 15 MINUTE),1,falhas+1),
                bloqueado_ate=IF(falhas>=5,DATE_ADD(NOW(),INTERVAL 15 MINUTE),NULL),
                ultima_tentativa=NOW()", 's', [chaveTentativaLogin($email)]);
}

function limparTentativasLogin(mysqli $db, string $email): void
{
    runq($db, 'DELETE FROM tentativas_login WHERE chave=?', 's', [chaveTentativaLogin($email)]);
}

function emitirSessao(mysqli $db, string $usuarioId): string
{
    $token = bin2hex(random_bytes(32));
    runq($db, 'INSERT INTO sessoes(token,id_usuario,expira_em) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 DAY))',
        'ss', [hash('sha256', $token), $usuarioId]);
    return $token;
}

function tokenRecebido(): string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    return preg_match('/^Bearer ([a-f0-9]{64})$/i', trim($header), $match) ? $match[1] : '';
}

function exigirValorPositivo(mixed $valor): float
{
    if (!is_int($valor) && !is_float($valor) && !is_string($valor)) {
        out(['error'=>'Informe um valor monetário válido.'],400);
    }
    if (!is_numeric($valor)) out(['error'=>'Informe um valor monetário válido.'],400);
    $v = (float)$valor;
    if (!is_finite($v) || $v < 1 || $v > 100000 || round($v,2) !== $v) {
        out(['error'=>'Informe um valor entre R$ 1,00 e R$ 100.000,00, com até duas casas decimais.'],400);
    }
    return $v;
}

/** Debita um cliente e credita o prestador somente na base de demonstração.
 *  Chamador deve manter transação aberta e validar contrato ainda não concluído.
 *  Retorna false se o cliente não possuir saldo fictício suficiente.
 */
/** Formato decimal exato para DECIMAL(12,2), sem comparação por float no SQL. */
function valorMonetarioSql(float $valor): string
{
    if (!is_finite($valor) || $valor <= 0 || $valor > 100000 || round($valor, 2) !== $valor) {
        throw new DomainException('Valor fictício inválido.');
    }
    return number_format($valor, 2, '.', '');
}

/** Deve ser chamada somente dentro de uma transação e com o contrato travado FOR UPDATE. */
function transferirPagamentoFicticio(mysqli $db, array $contrato): bool
{
    if (!modoDemonstracao()) throw new LogicException('Pagamento fictício fora do modo de demonstração.');
    if ((string)$contrato['id_cliente'] === (string)$contrato['id_prestador']) {
        throw new LogicException('Cliente e prestador devem ser diferentes.');
    }
    $valor = valorMonetarioSql((float)$contrato['valor']);
    $debitadas = runq($db,
        'UPDATE usuarios SET saldo=saldo-CAST(? AS DECIMAL(12,2)) WHERE id=? AND saldo>=CAST(? AS DECIMAL(12,2))',
        'sss', [$valor, $contrato['id_cliente'], $valor]);
    if ($debitadas !== 1) return false;

    $creditadas = runq($db,
        'UPDATE usuarios SET saldo=saldo+CAST(? AS DECIMAL(12,2)) WHERE id=?',
        'ss', [$valor, $contrato['id_prestador']]);
    if ($creditadas !== 1) throw new RuntimeException('Conta do prestador não encontrada.');

    runq($db, "INSERT INTO transacoes_carteira(id,id_usuario,id_contrato,tipo,valor,descricao)
              VALUES(?,?,?,'debito',CAST(? AS DECIMAL(12,2)),'Pagamento virtual de serviço')",
        'ssss', [uid('w'), $contrato['id_cliente'], $contrato['id'], $valor]);
    runq($db, "INSERT INTO transacoes_carteira(id,id_usuario,id_contrato,tipo,valor,descricao)
              VALUES(?,?,?,'credito',CAST(? AS DECIMAL(12,2)),'Recebimento virtual de serviço')",
        'ssss', [uid('w'), $contrato['id_prestador'], $contrato['id'], $valor]);
    return true;
}
