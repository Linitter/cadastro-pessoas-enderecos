<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use App\Controller\EnderecoController;
use App\Controller\PessoaController;
use App\Database\Connection;
use App\Domain\PessoaValidator;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\PdoEnderecoRepository;
use App\Repository\PdoPessoaRepository;
use App\Service\EnderecoService;
use App\Service\PessoaService;
use Throwable;

/**
 * Composition root: monta as dependências e orquestra o ciclo
 * requisição → roteamento → resposta.
 * Mapeamento de erros e rotas ficam em ErrorHandler e Routes.
 */
final class Bootstrap
{
    public function __construct(private readonly ErrorHandler $errorHandler = new ErrorHandler())
    {
    }

    public function handle(): Response
    {
        $request = Request::fromGlobals();
        $corsHeaders = (new Cors(Config::corsAllowedOrigins()))->headersFor($request);

        try {
            $response = $request->method() === 'OPTIONS'
                ? Response::noContent() // resposta ao preflight do navegador
                : $this->router()->dispatch($request);
        } catch (Throwable $exception) {
            $response = $this->errorHandler->toResponse($exception);
        }

        return $response->withHeaders($corsHeaders);
    }

    private function router(): Router
    {
        $router = new Router();

        // A conexão só é criada quando uma rota de cadastro é despachada.
        Routes::register(
            $router,
            fn (): PessoaController => new PessoaController($this->pessoaService()),
            static function (): EnderecoController {
                $pdo = Connection::create();

                return new EnderecoController(new EnderecoService(
                    new PdoEnderecoRepository($pdo),
                    new PdoPessoaRepository($pdo),
                ));
            },
        );

        return $router;
    }

    private function pessoaService(): PessoaService
    {
        $pdo = Connection::create();

        return new PessoaService(new PdoPessoaRepository($pdo), new PessoaValidator());
    }
}
