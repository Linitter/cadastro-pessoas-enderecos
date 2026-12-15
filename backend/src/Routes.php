<?php

declare(strict_types=1);

namespace App;

use App\Controller\EnderecoController;
use App\Controller\PessoaController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

/**
 * Tabela de rotas da API.
 * Separada do Bootstrap para que um novo endpoint não exija
 * editar a composição de dependências.
 *
 * O controller entra como fábrica (callable): só é construído quando uma rota
 * de /pessoas casa. /health e caminhos inexistentes não abrem conexão com o
 * banco.
 */
final class Routes
{
    /**
     * @param callable(): PessoaController $controller
     * @param callable(): EnderecoController|null $enderecos
     */
    public static function register(Router $router, callable $controller, ?callable $enderecos = null): void
    {
        $router->get('/health', static fn (): Response => Response::json(['status' => 'ok']));

        $router->get('/pessoas', static fn (): Response => $controller()->index());
        $router->post('/pessoas', static fn (Request $request): Response => $controller()->store($request));

        $router->get(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->show((int) $params['id']),
        );
        $router->put(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->update($request, (int) $params['id']),
        );
        $router->delete(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->destroy((int) $params['id']),
        );

        if ($enderecos !== null) {
            $colecao = '/pessoas/{id:int}/enderecos';
            $item = $colecao . '/{enderecoId:int}';

            $router->get($colecao, static fn (Request $request, array $params): Response
                => $enderecos()->index((int) $params['id']));
            $router->post($colecao, static fn (Request $request, array $params): Response
                => $enderecos()->store((int) $params['id'], $request));
            $router->get($item, static fn (Request $request, array $params): Response
                => $enderecos()->show((int) $params['id'], (int) $params['enderecoId']));
            $router->put($item, static fn (Request $request, array $params): Response
                => $enderecos()->update((int) $params['id'], (int) $params['enderecoId'], $request));
            $router->delete($item, static fn (Request $request, array $params): Response
                => $enderecos()->destroy((int) $params['id'], (int) $params['enderecoId']));
        }
    }
}
