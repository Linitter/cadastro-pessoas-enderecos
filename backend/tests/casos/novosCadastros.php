<?php

declare(strict_types=1);

function testeNovosCampos(): int
{
    $originais = pessoa(['nome' => "Joa\u{0303}o Teste"]);
    $novos = [
        'email' => 'teste@example.com',
        'telefone' => '+55 (11) 98765-4321',
        'data_nascimento' => '2000-02-29',
    ];
    $criada = api('POST', '/pessoas', $originais + $novos);
    $id = (int) (corpo($criada)['data']['id'] ?? 0);
    try {
        afirmarIgual(201, $criada['status'], 'aceita nome colado com acento em forma decomposta');
        $caminho = '/pessoas/' . $id;
        $gravada = corpo(api('GET', $caminho))['data'];
        $esperados = $novos;
        $esperados['telefone'] = '+5511987654321';
        afirmarIgual($esperados, array_intersect_key($gravada, $novos), 'campos novos persistem e telefone é normalizado');

        $inalterada = api('PUT', $caminho, $originais);
        afirmarIgual(200, $inalterada['status'], 'PUT idêntico aceita registro existente no MariaDB');
        afirmarIgual($esperados, array_intersect_key(corpo($inalterada)['data'], $novos), 'cliente antigo mantém os campos omitidos');

        $invalida = api('PUT', $caminho, $originais + [
            'email' => 'email-invalido',
            'telefone' => '555',
            'data_nascimento' => '2001-02-29',
        ]);
        afirmarIgual(422, $invalida['status'], 'rejeita campos novos inválidos');
        afirmarIgual(array_keys($novos), array_keys(corpo($invalida)['error']['fields']), 'identifica os três campos');
        $limpa = corpo(api('PUT', $caminho, $originais + ['email' => '']))['data'];
        afirmar('e-mail pode ser removido explicitamente', array_key_exists('email', $limpa) && $limpa['email'] === null);
    } finally {
        apagar($id);
    }

    return 7;
}

function testeEnderecos(): int
{
    $pessoa = cadastrar(pessoa());
    $outra = cadastrar(pessoa());
    $dados = ['cep' => '01001-000', 'logradouro' => 'Praça da Sé', 'numero' => 's/n',
        'bairro' => 'Sé', 'cidade' => 'São Paulo', 'uf' => 'sp'];
    try {
        $colecao = "/pessoas/$pessoa/enderecos";
        $criado = api('POST', $colecao, $dados);
        afirmarIgual(201, $criado['status'], 'cria endereço vinculado à pessoa');
        $endereco = corpo($criado)['data'];
        $caminho = $colecao . '/' . $endereco['id'];
        afirmarIgual($caminho, $criado['cabecalhos']['location'], 'Location recupera o endereço');
        afirmar('endereço persiste', corpo(api('GET', $caminho))['data'] == $endereco);
        afirmar('lista só endereços da pessoa', corpo(api('GET', $colecao))['data'] == [$endereco]);
        afirmarIgual('01001000', $endereco['cep'], 'normaliza o CEP');
        afirmarIgual(404, api('GET', "/pessoas/$outra/enderecos/" . $endereco['id'])['status'], 'endereço não pertence à outra pessoa');
        afirmarIgual(422, api('POST', $colecao, [])['status'], 'rejeita endereço incompleto');

        $dados['numero'] = '45A';
        $editado = corpo(api('PUT', $caminho, $dados))['data'];
        afirmarIgual('45A', $editado['numero'], 'permite editar o endereço');
        afirmarIgual(204, api('DELETE', $caminho)['status'], 'permite excluir endereço');
        afirmarIgual([], corpo(api('GET', $colecao))['data'], 'lista vazia após exclusão');

        afirmarIgual(201, api('POST', $colecao, $dados)['status'], 'permite adicionar um segundo endereço');
        afirmarIgual(204, api('DELETE', "/pessoas/$pessoa")['status'], 'permite excluir pessoa com endereço vinculado');
        afirmarIgual(404, api('GET', $colecao)['status'], 'endereços indisponíveis após exclusão da pessoa');
    } finally {
        apagar($pessoa);
        apagar($outra);
    }

    return 13;
}

function testeTipoDeConteudoParecido(): int
{
    $resposta = api('POST', '/pessoas', [], ['Content-Type' => 'application/json-extra']);
    afirmarIgual(415, $resposta['status'], 'recusa um tipo de mídia apenas parecido com application/json');

    return 1;
}
