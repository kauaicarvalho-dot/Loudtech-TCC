<?php

function somenteDigitos(string $valor): string
{
    return preg_replace('/\D+/', '', $valor) ?? '';
}

function cpfValido(string $cpf): bool
{
    $cpf = somenteDigitos($cpf);
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) return false;

    for ($digito = 9; $digito < 11; $digito++) {
        $soma = 0;
        for ($i = 0; $i < $digito; $i++) {
            $soma += ((int)$cpf[$i]) * (($digito + 1) - $i);
        }
        $verificador = (10 * $soma) % 11;
        if ($verificador === 10) $verificador = 0;
        if ($verificador !== (int)$cpf[$digito]) return false;
    }
    return true;
}

function validarNascimento16(string $data): ?string
{
    $nascimento = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
    $erros = DateTimeImmutable::getLastErrors();
    if (!$nascimento || ($erros !== false && ($erros['warning_count'] > 0 || $erros['error_count'] > 0)) || $nascimento->format('Y-m-d') !== $data) {
        return 'Informe uma data de nascimento válida.';
    }

    $hoje = new DateTimeImmutable('today');
    if ($nascimento > $hoje) return 'A data de nascimento não pode estar no futuro.';
    $idade = $nascimento->diff($hoje)->y;
    if ($idade < 16) return 'Apenas pessoas com 16 anos ou mais podem usar o Quebra Galho.';
    if ($idade > 120) return 'Informe uma data de nascimento válida.';
    return null;
}

function telefoneValido(string $telefone): bool
{
    $telefone = somenteDigitos($telefone);
    return strlen($telefone) === 10 || strlen($telefone) === 11;
}
