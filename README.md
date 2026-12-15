# Cadastro de Pessoas e Endereços

## Como rodar o projeto

Com o Docker aberto, entre na pasta que contém o `docker-compose.yml` e rode no terminal:

```bash
docker compose up --build
```

Aguarde os serviços subirem, mantenha o terminal aberto e acesse **[http://localhost:8080](http://localhost:8080)**.

## Sobre o projeto

Aplicação didática com HTML, CSS e JavaScript no frontend, PHP 8.3 na API e MariaDB para persistência. O cadastro de pessoas mantém nome, CPF, RG e nome da genitora e acrescenta e-mail, telefone e data de nascimento opcionais. Cada pessoa pode ter vários endereços, com CEP, logradouro, número, complemento opcional, bairro, cidade e UF.

Para facilitar a demonstração com dados fictícios, o cadastro aceita qualquer CPF com 11 dígitos, com ou sem pontuação. A aplicação não confere os dígitos verificadores e exige um número diferente para cada pessoa.

Na página **Pessoas**, cadastre ou edite uma pessoa. Na página **Endereços**, selecione a pessoa e cadastre, edite ou exclua endereços. O botão **Endereços** da listagem já abre a página com a pessoa selecionada. Ao excluir uma pessoa, o MariaDB exclui os endereços vinculados.

Os problemas encontrados no projeto-base e as formas de verificá-los estão em [erros.README](./erros.README).

## Opções para iniciar pelo VS Code ou WSL

No VS Code, pressione **Ctrl+Shift+P**, escolha **Tasks: Run Task** e selecione **Cadastro de Pessoas: iniciar**. A tarefa sobe o frontend, a API e o MariaDB com Docker Compose. Abra [http://localhost:8080](http://localhost:8080).

No Windows com Docker Engine no Ubuntu via WSL, execute no PowerShell:

~~~powershell
wsl.exe -u root -- docker compose up --build
~~~

Mantenha o terminal aberto enquanto usa o site. No Ubuntu via WSL, o terminal em primeiro plano mantém a distribuição ativa. Use Ctrl+C no terminal para parar os serviços.

A API fica em [http://127.0.0.1:8081/health](http://127.0.0.1:8081/health). O Compose inicia o MariaDB antes do backend, e a API cria as tabelas na primeira subida. O volume `banco-mariadb` mantém os dados ao executar `docker compose down`. As portas publicadas ficam restritas à máquina local.

### Executar manualmente sem Docker

Para executar com PHP e MariaDB instalados diretamente, crie um banco vazio e um usuário com acesso a ele. Configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASSWORD` no terminal, habilite `pdo_mysql` e `mbstring` no PHP e execute os comandos abaixo. Os dois servidores usam terminais separados. Configure as mesmas variáveis no terminal do backend.

```sh
php backend/bin/init-db.php
php -S 127.0.0.1:8081 -t backend/public backend/public/index.php
php -S 127.0.0.1:8080 -t frontend/public
```

### Trazer cadastros da versão SQLite

Com as tabelas do MariaDB criadas, use um PHP com `pdo_mysql` e `pdo_sqlite` e as variáveis de conexão do MariaDB:

```sh
php backend/bin/importar-sqlite.php caminho/do/pessoas.sqlite
```

Para preservar os IDs, prefira um banco de destino vazio na primeira importação. O comando lê o arquivo antigo em modo somente leitura. CPFs já presentes são ignorados, e conflitos de ID de outros CPFs desfazem a importação inteira. Os campos novos começam vazios nos registros importados.

## API e testes

| Recurso | Rotas |
| --- | --- |
| Pessoas | `GET/POST /pessoas` e `GET/PUT/DELETE /pessoas/{id}` |
| Endereços | `GET/POST /pessoas/{id}/enderecos` e `GET/PUT/DELETE /pessoas/{id}/enderecos/{enderecoId}` |

A API recebe JSON. Envie a data de nascimento como `AAAA-MM-DD`. Os campos opcionais podem ser enviados vazios para limpar um valor. Em uma atualização de pessoa, omitir os campos novos preserva os valores já cadastrados.

```sh
docker compose --profile testes run --rm unidade
docker compose --profile testes run --rm testes
docker compose --profile testes run --rm frontend-testes
```

Com o ambiente instalado localmente, rode `php backend/tests/unidade.php` no terminal com as variáveis do MariaDB, `php backend/tests/rodar.php` com a API em execução e `node frontend/tests/rodar.js`. Os testes de contrato isolam o banco com uma tabela temporária. Os testes HTTP criam e removem os próprios registros. Para experimentos manuais, use dados fictícios.
