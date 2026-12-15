<?php

declare(strict_types=1);

use App\Database\Connection;

require dirname(__DIR__) . '/src/autoload.php';

$schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
if ($schema === false) {
    fwrite(STDERR, "Arquivo database/schema.sql não encontrado." . PHP_EOL);
    exit(1);
}

$pdo = Connection::create();
// O schema contém somente instruções DDL, sem ponto e vírgula em valores.
foreach (explode(';', $schema) as $statement) {
    if (trim($statement) !== '') {
        $pdo->exec($statement);
    }
}

echo 'Banco MariaDB pronto.' . PHP_EOL;
