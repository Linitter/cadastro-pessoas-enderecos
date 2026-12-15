<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Validação de campos independente de HTTP e de banco de dados.
 * Devolve os dados normalizados e os erros por campo dentro de um
 * ValidationResult, sem arrays soltos.
 */
final class PessoaValidator implements PessoaValidatorInterface
{
    private const NOME_MINIMO = 3;
    private const NOME_MAXIMO = 120;
    private const RG_MINIMO = 4;
    private const RG_MAXIMO = 20;

    /**
     * @param array<string, mixed> $dados
     */
    public function validar(array $dados): ValidationResult
    {

        $email = $this->textoOpcional($dados['email'] ?? null);
        $telefone = $this->textoOpcional($dados['telefone'] ?? null);
        $nascimento = $this->textoOpcional($dados['data_nascimento'] ?? null);
        $numero = preg_replace('/[ ().-]/', '', $telefone ?? '');

        $normalizados = [
            'nome' => $this->normalizarEspacos($this->texto($dados, 'nome')),
            'cpf' => preg_replace('/\D+/', '', $this->texto($dados, 'cpf')) ?? '',
            'rg' => $this->texto($dados, 'rg'),
            'nome_genitora' => $this->normalizarEspacos($this->texto($dados, 'nome_genitora')),
            'email' => $email === '' ? null : $email,
            'telefone' => $numero === '' ? null : $numero,
            'data_nascimento' => $nascimento === '' ? null : $nascimento,
        ];

        $erros = array_filter(
            [
                'nome' => $this->validarNome($normalizados['nome'], 'nome'),
                'cpf' => $this->validarCpf($normalizados['cpf']),
                'rg' => $this->validarRg($normalizados['rg']),
                'nome_genitora' => $this->validarNome($normalizados['nome_genitora'], 'nome da genitora'),
                'email' => $email === '' || ($email !== null && strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL))
                    ? null : 'Informe um e-mail válido.',
                'telefone' => $telefone === '' || ($telefone !== null && preg_match('/^\+?[0-9]{10,15}$/D', $numero) === 1)
                    ? null : 'Informe um telefone com 10 a 15 dígitos.',
                'data_nascimento' => $nascimento === '' || $this->dataDeNascimentoValida($nascimento)
                    ? null : 'Informe uma data de nascimento válida que não esteja no futuro.',
            ],
            static fn (?string $erro): bool => $erro !== null,
        );

        return new ValidationResult($normalizados, $erros);
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function texto(array $dados, string $campo): string
    {
        $valor = $dados[$campo] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    private function textoOpcional(mixed $valor): ?string
    {
        return $valor === null || is_string($valor) ? trim($valor ?? '') : null;
    }

    private function dataDeNascimentoValida(?string $data): bool
    {
        if ($data === null || preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $data, $partes) !== 1) {
            return false;
        }

        return (int) $partes[1] >= 1000
            && checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])
            && $data <= gmdate('Y-m-d');
    }

    private function normalizarEspacos(string $valor): string
    {
        return preg_replace('/\s+/u', ' ', $valor) ?? $valor;
    }

    private function validarNome(string $nome, string $rotulo): ?string
    {
        if ($nome === '') {
            return sprintf('O %s é obrigatório.', $rotulo);
        }

        if (mb_strlen($nome) < self::NOME_MINIMO) {
            return sprintf('O %s deve ter no mínimo %d caracteres.', $rotulo, self::NOME_MINIMO);
        }

        if (mb_strlen($nome) > self::NOME_MAXIMO) {
            return sprintf('O %s deve ter no máximo %d caracteres.', $rotulo, self::NOME_MAXIMO);
        }

        if (preg_match("/^[\p{L}][\p{L}\p{M} '.-]*$/u", $nome) !== 1) {
            return sprintf('O %s contém caracteres inválidos.', $rotulo);
        }

        return null;
    }

    private function validarCpf(string $cpf): ?string
    {
        if ($cpf === '') {
            return 'O CPF é obrigatório.';
        }

        if (strlen($cpf) !== 11) {
            return 'O CPF deve conter 11 dígitos.';
        }

        return null;
    }

    private function validarRg(string $rg): ?string
    {
        if ($rg === '') {
            return 'O RG é obrigatório.';
        }

        if (mb_strlen($rg) < self::RG_MINIMO || mb_strlen($rg) > self::RG_MAXIMO) {
            return sprintf('O RG deve ter entre %d e %d caracteres.', self::RG_MINIMO, self::RG_MAXIMO);
        }

        if (preg_match('#^[A-Za-z0-9./\- ]+$#', $rg) !== 1) {
            return 'O RG contém caracteres inválidos.';
        }

        return null;
    }
}
