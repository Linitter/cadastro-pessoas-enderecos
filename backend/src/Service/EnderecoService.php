<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\PessoaRepository;
use App\Repository\PdoEnderecoRepository;

final class EnderecoService
{
    private const UFS = [
        'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
        'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
    ];

    public function __construct(
        private readonly PdoEnderecoRepository $enderecos,
        private readonly PessoaRepository $pessoas,
    ) {
    }

    public function listar(int $pessoaId): array
    {
        $this->exigirPessoa($pessoaId);

        return $this->enderecos->listar($pessoaId);
    }

    public function buscar(int $pessoaId, int $id): array
    {
        return $this->enderecos->buscar($pessoaId, $id)
            ?? throw new NotFoundException('Endereço não encontrado para esta pessoa.');
    }

    public function criar(int $pessoaId, array $dados): array
    {
        $this->exigirPessoa($pessoaId);
        $endereco = $this->validar($dados);
        $id = $this->enderecos->criar($pessoaId, $endereco);

        return ['id' => $id, 'pessoa_id' => $pessoaId] + $endereco;
    }

    public function atualizar(int $pessoaId, int $id, array $dados): array
    {
        $this->buscar($pessoaId, $id);
        $endereco = $this->validar($dados);
        if (!$this->enderecos->atualizar($pessoaId, $id, $endereco)) {
            throw new NotFoundException('Endereço não encontrado para esta pessoa.');
        }

        return ['id' => $id, 'pessoa_id' => $pessoaId] + $endereco;
    }

    public function remover(int $pessoaId, int $id): void
    {
        if (!$this->enderecos->remover($pessoaId, $id)) {
            throw new NotFoundException('Endereço não encontrado para esta pessoa.');
        }
    }

    private function exigirPessoa(int $pessoaId): void
    {
        if ($this->pessoas->buscar($pessoaId) === null) {
            throw new NotFoundException('Pessoa não encontrada.');
        }
    }

    private function validar(array $dados): array
    {
        $endereco = [];
        $erros = [];
        foreach (['logradouro' => 120, 'numero' => 20, 'bairro' => 80, 'cidade' => 80, 'complemento' => 80] as $campo => $limite) {
            $valor = $dados[$campo] ?? '';
            $texto = is_string($valor) ? trim($valor) : '';
            $endereco[$campo] = $texto === '' ? null : $texto;
            if (!is_string($valor) || ($campo !== 'complemento' && $texto === '')) {
                $erros[$campo] = 'Preencha este campo com texto.';
            } elseif (mb_strlen($texto, 'UTF-8') > $limite) {
                $erros[$campo] = "Use até $limite caracteres.";
            }
        }

        $cep = is_string($dados['cep'] ?? null) ? trim($dados['cep']) : '';
        if (preg_match('/^[0-9]{5}-?[0-9]{3}$/D', $cep) !== 1) {
            $erros['cep'] = 'Informe um CEP com 8 dígitos.';
        }
        $endereco['cep'] = str_replace('-', '', $cep);

        $uf = is_string($dados['uf'] ?? null) ? strtoupper(trim($dados['uf'])) : '';
        if (!in_array($uf, self::UFS, true)) {
            $erros['uf'] = 'Selecione uma UF válida.';
        }
        $endereco['uf'] = $uf;

        if ($erros !== []) {
            throw new ValidationException($erros);
        }

        return $endereco;
    }
}
