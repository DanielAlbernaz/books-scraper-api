# Books Scraper API

Serviço que coleta o catálogo do [Books to Scrape](https://books.toscrape.com), salva em MySQL e disponibiliza os livros por uma API REST. A coleta roda em segundo plano, em fila, e pode ser repetida sem duplicar registros.

**Stack:** PHP 8.4, Laravel 13, MySQL 8.4, Redis 7, Laravel Horizon, Nginx e Docker Compose.

## Como rodar

O único requisito é o Docker com Docker Compose v2. Não é preciso ter PHP ou Composer instalados.

```bash
docker compose up -d --build
```

O comando constrói as imagens, sobe o MySQL e o Redis, aplica as migrations e inicia a API e o worker.

| Recurso | Endereço |
|---|---|
| Documentação interativa (Swagger) | http://localhost:8000/docs |
| API | http://localhost:8000 |
| Painel da fila (Horizon) | http://localhost:8000/horizon |
| Saúde dos serviços (banco, Redis e worker) | http://localhost:8000/up |

As rotas da API usam o prefixo `/api`, o padrão do Laravel. Assim, o `POST /scrape` do enunciado é `POST /api/scrape`.

Para mudar a porta ou outras opções, copie `.env.example` para `.env` e ajuste os valores.

```bash
docker compose logs -f horizon
docker compose down
docker compose down -v
```

O primeiro comando acompanha a coleta, o segundo para os containers e o terceiro também apaga os dados.

## Como usar

O jeito mais rápido de testar é pelo navegador, em http://localhost:8000/docs: cada endpoint tem um botão **Execute**, inclusive o `POST /api/scrape`. A página carrega o Swagger UI por CDN, e a especificação está em `public/openapi.json`.

Para usar o Postman ou o Insomnia, importe o arquivo [postman/books-scraper-api.postman_collection.json](postman/books-scraper-api.postman_collection.json). Ele traz as chamadas organizadas em pastas, incluindo os casos de erro, e guarda o id da coleta para a consulta de status.

Os exemplos abaixo usam `curl`. No PowerShell do Windows, use `curl.exe`.

### 1. Disparar a coleta

```bash
curl -i -X POST http://localhost:8000/api/scrape
```

Responde `202 Accepted` com o identificador e o cabeçalho `Location`. Se já houver uma coleta em andamento, responde `409 Conflict` com os dados dela.

### 2. Acompanhar o status

```bash
curl http://localhost:8000/api/scrape/{id}
```

```json
{
  "data": {
    "id": "01m9n6qsabpwyhnbfp22dx3vbb",
    "status": "completed",
    "progress": { "total_pages": 50, "processed_pages": 50, "failed_pages": 0, "percentage": 100 },
    "books": { "created": 1000, "updated": 0, "unchanged": 0 },
    "error": null,
    "duration_seconds": 34,
    "started_at": "2026-12-12T13:23:07+00:00",
    "finished_at": "2026-12-12T13:23:41+00:00"
  }
}
```

Status possíveis: `pending`, `running`, `completed` e `failed`.

### 3. Consultar os livros

```bash
curl "http://localhost:8000/api/books?category=poetry&min_price=10&max_price=40&min_rating=4&per_page=5"
curl http://localhost:8000/api/books/1
curl http://localhost:8000/api/books/1/price-history
```

| Parâmetro | Descrição |
|---|---|
| `category` | Nome ou slug da categoria, como `Science Fiction` ou `science-fiction` |
| `min_price`, `max_price` | Faixa de preço em libras |
| `min_rating` | Avaliação mínima, de 1 a 5 |
| `page`, `per_page` | Paginação, com 20 itens por padrão e no máximo 100 |

Parâmetros inválidos respondem `422` com o detalhe de cada campo. Recursos inexistentes respondem `404`.

## Testes e qualidade

```bash
docker compose run --rm --build test composer test
docker compose run --rm --build test composer lint
docker compose run --rm --build test composer analyse
```

Os testes cobrem o parser (com páginas reais salvas como fixtures), os endpoints, os filtros, a repetição da coleta sem duplicidade, a mudança de preço e a falha na origem. Eles usam SQLite em memória e não acessam a internet. O CI executa os três comandos a cada push na `main` e a cada pull request.

## Arquitetura

```
POST /api/scrape ──> StartScrape ──> fila (Redis) ──> StartScrapeJob
                                                       │ lê o total de páginas
                                                       ▼
                                      lote: 1 ScrapeCataloguePageJob por página
                                                       │
                              CatalogueClient ──> CatalogueParser ──> CatalogueSynchronizer ──> MySQL
```

| Camada | Responsabilidade |
|---|---|
| `app/Http` | Controllers, validação e formato das respostas |
| `app/Services` | Início da coleta e sincronização do catálogo |
| `app/Jobs` | Orquestração em segundo plano |
| `app/Scraper` | Requisições HTTP e leitura do HTML |
| `app/Models` | Persistência |

## Decisões técnicas

**MySQL.** Os dados são relacionais, os filtros pedem índices e a não duplicidade é garantida por uma chave única.

**Um job por página, em lote.** Estoque, categoria e UPC só existem na página de cada livro, o que dá cerca de 1.050 requisições. Cada job trata 20 livros com concorrência limitada. Uma falha é repetida só naquela página, sem recomeçar a coleta, e o progresso fica visível.

**Gravação atômica por página.** A página inteira é baixada e interpretada antes de abrir a transação. Se um livro falhar, nada daquela página é gravado e o job é repetido. Os contadores sempre correspondem ao que está no banco.

**Sem duplicidade.** A URL é única. Na nova coleta o registro é atualizado somente se algo mudou. Um job executado duas vezes não conta o mesmo livro novamente.

**Histórico de preços.** Uma linha é criada no cadastro do livro e a cada mudança de preço.

**Preço em centavos.** O valor é armazenado como inteiro, o que evita erros de ponto flutuante nos filtros e comparações.

**Uma coleta por vez.** Uma coluna única no banco impede duas coletas simultâneas, mesmo com requisições concorrentes. Uma coleta sem progresso por 15 minutos é encerrada como falha para não bloquear as próximas.

**Falha explícita.** Se o layout do site mudar e um campo não for encontrado, a coleta falha em vez de salvar dados incompletos.

## Observabilidade

- Logs em JSON no `stderr`, com `scrape_id` e número da página em cada registro.
- Horizon para acompanhar jobs, repetições, falhas e tempo de execução.
- `/up` informa a situação do banco, do Redis e do worker. Responde `200` com `up`, `200` com `degraded` se só o worker estiver parado (a consulta de livros continua funcionando) e `503` com `down` se o banco ou o Redis falhar. O healthcheck do Nginx usa esse endereço.

## Limitações e próximos passos

O escopo foi mantido proporcional ao problema. Para um ambiente de produção, eu consideraria:

- autenticação e limite de requisições, principalmente no `POST /api/scrape`;
- proteção do Horizon, hoje aberto apenas porque o ambiente é `local`;
- métricas e alertas com Prometheus e Grafana ou um serviço equivalente;
- agendamento periódico da coleta;
- tratamento de livros removidos do site, que hoje permanecem no banco;
- um broker como RabbitMQ ou SQS caso outros serviços passem a consumir eventos, como a mudança de preço.

## Uso de IA

O projeto foi desenvolvido com o **Claude Code** (Anthropic), que gerou o código, os testes, a configuração Docker e a documentação.

- **Meu papel:** defini os requisitos e as restrições, aprovei o plano antes da implementação e decidi os ajustes ao longo do caminho, como o prefixo `/api`, a documentação Swagger, a coleção do Postman, o status de cada serviço no healthcheck e a ampliação dos testes.
- **Revisão:** antes da entrega, percorri o fluxo principal do código (controllers, services, jobs, parser, sincronização, models e testes).
- **Verificação:** testes automatizados, análise estática e execução real:
  1. coleta dos 1.000 livros;
  2. segunda coleta sem duplicar registros;
  3. preço alterado no banco e corrigido pela coleta seguinte.
- **Meus testes manuais:** subi o ambiente e exercitei os endpoints pelo terminal e pelo Insomnia.
