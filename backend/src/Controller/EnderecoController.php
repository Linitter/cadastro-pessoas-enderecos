<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Service\EnderecoService;

final class EnderecoController
{
    public function __construct(private readonly EnderecoService $service)
    {
    }

    public function index(int $pessoaId): Response
    {
        return Response::json(['data' => $this->service->listar($pessoaId)]);
    }

    public function show(int $pessoaId, int $id): Response
    {
        return Response::json(['data' => $this->service->buscar($pessoaId, $id)]);
    }

    public function store(int $pessoaId, Request $request): Response
    {
        $endereco = $this->service->criar($pessoaId, $request->json());

        return Response::json(
            ['data' => $endereco],
            201,
            ['Location' => "/pessoas/$pessoaId/enderecos/" . $endereco['id']],
        );
    }

    public function update(int $pessoaId, int $id, Request $request): Response
    {
        return Response::json(['data' => $this->service->atualizar($pessoaId, $id, $request->json())]);
    }

    public function destroy(int $pessoaId, int $id): Response
    {
        $this->service->remover($pessoaId, $id);

        return Response::noContent();
    }
}
