<?php

declare(strict_types=1);

use App\Database\Connection;

require dirname(__DIR__) . '/src/autoload.php';

$origem = $argv[1] ?? '';
if (!is_file($origem)) {
    fwrite(STDERR, 'Uso: php backend/bin/importar-sqlite.php caminho/do/pessoas.sqlite' . PHP_EOL);
    exit(1);
}

$sqlite = new PDO('sqlite:' . $origem, null, null, [
    PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$dados = $sqlite->query('SELECT id, nome, cpf, rg, nome_genitora, criado_em, atualizado_em FROM pessoas ORDER BY id');
$maria = Connection::create();
$existe = $maria->prepare('SELECT id FROM pessoas WHERE cpf = :cpf');
$inserir = $maria->prepare(
    'INSERT INTO pessoas (id, nome, cpf, rg, nome_genitora, criado_em, atualizado_em)
     VALUES (:id, :nome, :cpf, :rg, :nome_genitora, :criado_em, :atualizado_em)',
);

$importados = $ignorados = 0;
$maria->beginTransaction();

try {
    foreach ($dados as $pessoa) {
        $existe->execute(['cpf' => $pessoa['cpf']]);
        if ($existe->fetchColumn() !== false) {
            $ignorados++;
            continue;
        }

        foreach (['criado_em', 'atualizado_em'] as $campo) {
            $pessoa[$campo] = (new DateTimeImmutable($pessoa[$campo]))
                ->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        }
        $inserir->execute($pessoa);
        $importados++;
    }
    $maria->commit();
} catch (Throwable $erro) {
    $maria->rollBack();
    fwrite(STDERR, 'Importação desfeita. Confira o arquivo de origem e possíveis conflitos de ID no destino.' . PHP_EOL);
    throw $erro;
}

printf("%d cadastro(s) importado(s), %d CPF(s) já existente(s).%s", $importados, $ignorados, PHP_EOL);
