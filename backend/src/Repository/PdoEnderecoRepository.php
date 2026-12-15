<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class PdoEnderecoRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function listar(int $pessoaId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM enderecos WHERE pessoa_id = :pessoa_id ORDER BY id');
        $statement->execute(['pessoa_id' => $pessoaId]);

        return $statement->fetchAll();
    }

    public function buscar(int $pessoaId, int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM enderecos WHERE pessoa_id = :pessoa_id AND id = :id');
        $statement->execute(['pessoa_id' => $pessoaId, 'id' => $id]);

        return $statement->fetch() ?: null;
    }

    public function criar(int $pessoaId, array $dados): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO enderecos (pessoa_id, cep, logradouro, numero, complemento, bairro, cidade, uf)
             VALUES (:pessoa_id, :cep, :logradouro, :numero, :complemento, :bairro, :cidade, :uf)',
        );
        $statement->execute($dados + ['pessoa_id' => $pessoaId]);

        return (int) $this->pdo->lastInsertId();
    }

    public function atualizar(int $pessoaId, int $id, array $dados): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE enderecos
                SET cep = :cep, logradouro = :logradouro, numero = :numero, complemento = :complemento,
                    bairro = :bairro, cidade = :cidade, uf = :uf
              WHERE pessoa_id = :pessoa_id AND id = :id',
        );
        $statement->execute($dados + ['pessoa_id' => $pessoaId, 'id' => $id]);

        return $statement->rowCount() > 0;
    }

    public function remover(int $pessoaId, int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM enderecos WHERE pessoa_id = :pessoa_id AND id = :id');
        $statement->execute(['pessoa_id' => $pessoaId, 'id' => $id]);

        return $statement->rowCount() > 0;
    }
}
