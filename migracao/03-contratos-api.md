# Fase 1 — 03. Contratos de API

> **Estado:** rascunho para revisão.
> **Fase:** 1 — Arquitectura e modelação.
> **Depende:** [`01-arquitectura.md`](01-arquitectura.md),
> [`02-modelo-dados.md`](02-modelo-dados.md).
> **Relacionado:** [`04-seguranca-rbac.md`](04-seguranca-rbac.md).
> **Regra:** este documento não autoriza migrations, instalação do Laravel nem
> alteração de `main`.

## 1. Princípios e âmbito

O **CDA Digital 3.0 — Plataforma de Gestão Institucional** expõe dois contratos
distintos, ambos versionados e definidos por OpenAPI:

| Contrato | Base | Consumidor | Fonte de verdade |
|---|---|---|---|
| API pública/institucional | `/api/v1` | Website (Blade/Tailwind), app, integrações | Laravel + PostgreSQL |
| API interna de IA | `/internal/v1` | Núcleo Laravel | Serviço Python/FastAPI |

Princípios vinculativos:

1. O **Laravel 13 é o núcleo** e o **PostgreSQL é a fonte de verdade**. Nenhum
   contrato cria estado paralelo.
2. O **Python não acede à base de dados**. Recebe apenas o escopo mínimo enviado
   pelo Laravel e devolve resultados; autenticação, autorização, quotas e
   auditoria são sempre decididas no Laravel.
3. O **website é um módulo Laravel**; não existe site provisório. A versão 2.0 é
   baseline e rollback.
4. `members` (218 registos profissionais) **não** é `users` (contas). Um membro
   pode não ter conta e uma conta pode servir vários papéis. Nunca se assumem 218
   contas.
5. Os **58 registos documentais curados** são um subconjunto dos 266 registos
   documentais — nunca são somados entre si.
6. A administração (28 rotas actuais) é servida por **Filament**, não por REST
   público.
7. Fora de âmbito até decisão: gateway de pagamento online, multas automáticas e
   suspensão automática.

## 2. Versionamento e compatibilidade

| Regra | Definição |
|---|---|
| Versão na URL | `/api/v1` (Laravel) e `/internal/v1` (Python) |
| Formato | JSON (`application/json`), salvo erros (`application/problem+json`) |
| Datas | UTC, ISO 8601 com `Z` (`2026-11-12T14:30:00Z`) |
| IDs públicos | **ULID** em maiúsculas; IDs internos nunca saem do núcleo |
| Moeda/quantidades | inteiros em cêntimos; nunca `float` |
| Texto | UTF-8, campos opcionais omitidos ou `null` (nunca `""` por omissão) |

Compatibilidade: dentro de uma versão principal só são permitidas alterações
aditivas (novos campos opcionais, novos parâmetros com omissão segura). Remoções,
mudanças de tipo ou de significado exigem `/api/v2`.

Depreciação: anúncio escrito com ≥ 6 meses de antecedência, resposta com
`Deprecation` e `Sunset` (HTTP `Sunset` em data ISO 8601), entrada em
`CHANGELOG` e remoção apenas na versão principal seguinte. O cliente deve ignorar
campos desconhecidos.

## 3. Autenticação e autorização

| Contexto | Mecanismo |
|---|---|
| Website (Blade) | sessão web + CSRF; cookie `HttpOnly`, `Secure`, `SameSite=Lax` |
| Integrações/app | token de API (`Authorization: Bearer`) com **abilities** explícitas |
| Laravel → Python | JWT/HMAC de curta duração (**5 min**) |
| Python → Laravel (callback) | pedido assinado (HMAC + `jti` anti-replay) |

**Serviço Laravel → Python.** JWT assinado (HS256 com chave rotativa, ou
EdDSA quando as chaves forem geridas), TTL de 5 minutos, claims obrigatórias:

```json
{
  "iss": "cda-laravel",
  "aud": "cda-ai",
  "sub": "usr_01J8Z9K3M4",
  "scope": "ai.ask documents.read",
  "iat": 1762951800,
  "exp": 1762952100,
  "jti": "01J8Z9Q1T7R8V2W3X4Y5Z6A7B8",
  "trace_id": "01J8Z9Q1T7R8V2W3X4Y5Z6A7B8"
}
```

Regras: rotação de chaves com `kid` no cabeçalho e sobreposição de 24 h; o
**cookie de sessão nunca é enviado ao Python**; o Python valida assinatura,
`aud`, `exp` e `scope`, mas não decide autorização de negócio. Cada chamada
transporta `trace_id` propagado do pedido original.

**Callback assinado.** `POST /api/v1/internal/ai/jobs/{job_id}/callback` com
`X-CDA-Timestamp` e `X-CDA-Signature = HMAC-SHA256(segredo, timestamp + "." + corpo)`;
janela de 300 s, `jti` registado para impedir repetição, resposta `202`.

Autorização: papéis explícitos (operador, administrador, superadministrador,
membro) conforme `04-seguranca-rbac.md`. O operador não é administrador por
omissão. Toda a decisão de acesso é tomada no Laravel e registada em auditoria.

## 4. Formato de erros

Todos os erros usam **RFC 9457** com `Content-Type: application/problem+json`:

| Campo | Tipo | Nota |
|---|---|---|
| `type` | URI | identificador estável do tipo de problema |
| `title` | string | resumo curto e estável |
| `status` | int | igual ao código HTTP |
| `detail` | string | explicação legível, sem dados sensíveis |
| `code` | string | código de máquina estável (`FORBIDDEN_SCOPE`) |
| `trace_id` | ULID | correlação com logs e auditoria |
| `errors` | objeto | mapa `campo -> [mensagens]` (validação) |

Exemplo — `403` por falta de ability:

```json
{
  "type": "https://cda.pt/problems/forbidden",
  "title": "Acesso negado",
  "status": 403,
  "detail": "O token não possui a ability necessária.",
  "code": "FORBIDDEN_SCOPE",
  "trace_id": "01J8Z9Q1T7R8V2W3X4Y5Z6A7B8",
  "errors": { "scope": ["ai.ask em falta"] }
}
```

Códigos mínimos: `VALIDATION_FAILED` (422), `UNAUTHENTICATED` (401),
`FORBIDDEN_SCOPE` (403), `NOT_FOUND` (404), `CONFLICT` (409),
`IDEMPOTENCY_CONFLICT` (409), `RATE_LIMITED` (429), `UPSTREAM_TIMEOUT` (504).
Nunca se devolvem stack traces, caminhos internos ou mensagens do Python.

## 5. Convenções transversais

| Convenção | Regra |
|---|---|
| Idempotência | `Idempotency-Key` (ULID) obrigatório em POSTs críticos: contacto, pedidos de membro, criação de OCR, `ai/ask` com efeitos |
| Paginação cursor | `?cursor=<opaque>&limit=20` (máx. 100); resposta com `data` + `next_cursor` |
| Paginação offset | só em listagens administrativas/relatórios; `?page=&per_page=` |
| Filtros | parâmetros explícitos por recurso (`?year=2026&status=published`), nunca expressões livres |
| Ordenação | `?sort=-published_at,title`; campos permitidos documentados por recurso |
| Rate-limit | por token/IP; cabeçalhos `RateLimit-Limit`, `RateLimit-Remaining`, `RateLimit-Reset`, `Retry-After` |
| Timeouts | cliente 10 s; Laravel→Python 20 s (`/ask`), 5 s (`/health`) |
| Retries | só em operações idempotentes/`GET`; backoff exponencial com jitter (3 tentativas) |
| Circuit breaker | por dependência (Python, OCR, storage); abre após 5 falhas em 30 s, half-open com sonda |
| Correlação | `X-Request-Id`/`trace_id` gerado no Laravel e devolvido sempre |
| Content-Type | pedidos JSON `application/json`; recusa `415` fora disso |

Exemplo de resposta paginada por cursor:

```json
{
  "data": [{ "id": "01J8Z8...", "title": "Sessão de formação" }],
  "next_cursor": "eyJpZCI6IjAxSjh...",
  "has_more": true
}
```

## 6. API pública

Rotas dentro do âmbito actual e do website. O que depende de decisão pendente
está marcado como **pendente** e não deve ser implementado antes da decisão.

| Método | Caminho | Autenticação | Resposta |
|---|---|---|---|
| GET | `/api/v1/pages/{slug}` | pública | página publicada |
| GET | `/api/v1/news` | pública | lista paginada de notícias |
| GET | `/api/v1/news/{slug}` | pública | notícia |
| GET | `/api/v1/activities` | pública | lista de actividades |
| GET | `/api/v1/activities/{id}` | pública | actividade |
| GET | `/api/v1/documents` | pública | registos documentais **curados** (subconjunto dos 266) |
| GET | `/api/v1/documents/{id}` | pública | metadados + URL assinada de descarga |
| GET | `/api/v1/directory` | **pendente** (privacidade do directório) | lista de membros visíveis |
| GET | `/api/v1/directory/{member_id}` | **pendente** | ficha pública do membro |
| POST | `/api/v1/verify` | pública + rate-limit | validação de carteira (CDA Verify) — **pendente** de regras |
| GET | `/api/v1/search` | pública | pesquisa (documentos curados + conteúdo público) |
| POST | `/api/v1/contact` | pública + `Idempotency-Key` | submissão de contacto |
| POST | `/api/v1/auth/login` | pública | sessão (web) ou token com abilities |
| POST | `/api/v1/auth/logout` | sessão/token | `204` |
| GET | `/api/v1/me` | sessão/token | conta + papéis + vínculo a `member` |
| GET | `/api/v1/me/quotas` | sessão (membro) | quotas de IA e consumo |
| POST | `/api/v1/me/requests` | sessão (membro) + `Idempotency-Key` | pedido do membro |
| POST | `/api/v1/ai/ask` | sessão/token + quota | resposta RAG com citações |

Notas vinculativas:

- `/directory` e `/verify` só são publicados depois de decididas as regras de
  privacidade; até lá respondem `501` em ambiente de ensaio, nunca com dados
  reais.
- `/documents` expõe apenas os 58 curados; não existe endpoint que os agregue aos
  266.
- Denúncias e formatos de carteira continuam pendentes e não geram rotas.
- Nenhuma rota administrativa é pública: toda a administração é Filament.

## 7. Mapeamento das rotas actuais

As 42 rotas da aplicação actual distribuem-se assim (total confirmado):

| Grupo | Rotas | Destino no 3.0 | Observações |
|---|---|---|---|
| Auth | 5 | `/api/v1/auth/*` + sessão web | login/logout mantêm semântica; CSRF no website |
| Membro | 2 | `/api/v1/me*` | passam a depender de `users` ligados a `members` |
| Contacto | 1 | `POST /api/v1/contact` | ganha `Idempotency-Key` e rate-limit |
| Admin | 28 | **Filament** (painel) | não há REST público; autorização por papéis explícitos |
| IA | 6 | `/api/v1/ai/ask` + `/internal/v1` | separação público vs. interno |
| **Total** | **42** | — | 5 + 2 + 1 + 28 + 6 |

Regras do mapeamento:

1. As 28 rotas de administração não são reescritas como API REST; são ecrãs e
   recursos Filament com policies do Laravel.
2. As 6 rotas de IA dividem-se: uma fachada pública autenticada (`/api/v1/ai/ask`)
   e o contrato interno (`/internal/v1`) consumido apenas pelo Laravel.
3. Nenhuma rota actual é removida sem equivalente documentado neste ficheiro.
4. O inventário definitivo (rota a rota) é anexado em `07-testes-aceitacao.md`;
   este documento fixa apenas o destino por grupo.
5. Rotas ligadas a denúncias, pagamentos, multas ou suspensão automática ficam
   **pendentes** e fora de âmbito.

## 8. API interna Python

Contrato consumido exclusivamente pelo Laravel, com JWT de 5 min. O Python não
tem acesso à base de dados nem decide autorização.

| Método | Caminho | Efeito |
|---|---|---|
| POST | `/internal/v1/ocr/jobs` | cria trabalho de OCR (idempotente) |
| GET | `/internal/v1/ocr/jobs/{job_id}` | estado do trabalho |
| POST | `/internal/v1/index/rebuild` | reconstrói índice BM25 (assíncrono) |
| GET | `/internal/v1/index/status` | estado/versão do índice e nº de chunks |
| POST | `/internal/v1/search` | pesquisa lexical sobre documentos autorizados |
| POST | `/internal/v1/rag/answers` | gera resposta com citações |
| GET | `/internal/v1/health` | liveness/readiness (sem dados) |

Estado de referência: **1031 chunks BM25**; OCR concluído em **34 de 266**
registos, com **232 falhas por `tesseract` ausente**. O Python devolve esses
números como métricas, nunca como decisão de negócio.

Criação de trabalho de OCR:

```json
POST /internal/v1/ocr/jobs
{
  "document_id": "01J8Z7Q2M3N4P5R6S7T8V9W0X1",
  "source_url": "s3://cda-docs/2026/acta-01.pdf",
  "checksum_sha256": "9f2c...",
  "trace_id": "01J8Z9Q1T7R8V2W3X4Y5Z6A7B8"
}
```

```json
201 Created
{ "job_id": "ocr_01J8ZA...", "status": "queued" }
```

Erro do serviço Python (forma estável, sem detalhes internos):

```json
{
  "type": "https://cda.pt/problems/ocr-unavailable",
  "title": "OCR indisponível",
  "status": 503,
  "detail": "O motor tesseract não está disponível no worker.",
  "code": "OCR_ENGINE_UNAVAILABLE",
  "trace_id": "01J8Z9Q1T7R8V2W3X4Y5Z6A7B8",
  "errors": {}
}
```

O Laravel traduz este erro para o cliente público (`503`/`UPSTREAM_TIMEOUT`,
mensagem genérica) e audita a falha.

## 9. Quotas de IA e validação de fontes

A decisão é **sempre do Laravel**, antes de chamar o Python:

1. autenticar e resolver papéis/abilities;
2. verificar quota do membro/conta (janela e limite documentados em
   `04-seguranca-rbac.md`);
3. validar o escopo de fontes (apenas documentos curados e autorizados);
4. emitir JWT de 5 min com `scope` e lista de IDs permitidos;
5. auditar pedido, custo estimado e resultado;
6. validar a resposta: citações têm de apontar para fontes do escopo enviado.

Pedido público:

```json
POST /api/v1/ai/ask
{
  "question": "Quais os requisitos de inscrição?",
  "scope": { "documents": ["01J8Z7Q2M3N4P5R6S7T8V9W0X1"] },
  "locale": "pt-PT"
}
```

Resposta:

```json
{
  "answer": "Os requisitos constam do regulamento...",
  "citations": [
    { "document_id": "01J8Z7Q2M3N4P5R6S7T8V9W0X1", "page": 3, "chunk_id": "c-0142" }
  ],
  "quota": { "limit": 50, "used": 12, "reset_at": "2026-12-01T00:00:00Z" },
  "trace_id": "01J8Z9Q1T7R8V2W3X4Y5Z6A7B8"
}
```

Regras: quota esgotada devolve `429 RATE_LIMITED` com `Retry-After`; citação fora
do escopo invalida a resposta (`502 UPSTREAM_INVALID_RESPONSE`) e é auditada; o
Python não vê quotas nem papéis, apenas `scope` e `trace_id`.

## 10. OpenAPI, testes e critérios

- **OpenAPI 3.1 é o contrato**: `/api/v1/openapi.json` e `/internal/v1/openapi.json`
  versionados no repositório; qualquer alteração de esquema exige actualização
  do ficheiro e revisão.
- **Testes de contrato** nos dois sentidos: Laravel valida respostas do Python
  contra o esquema; o Python valida pedidos recebidos. Fixtures partilhadas.
- **Testes de versionamento**: campos aditivos não quebram clientes; remoções
  falham o teste; cabeçalhos `Deprecation`/`Sunset` verificados.
- **Testes de autorização**: matriz de papéis × rotas, incluindo operador,
  administrador e superadministrador; `403` com `problem+json`.
- **Testes de idempotência e rate-limit**: repetição de `Idempotency-Key`,
  conflito `409`, cabeçalhos de limite.
- **Testes de resiliência**: timeout, retry com backoff, circuit breaker aberto.
- **Contract-first**: nenhum endpoint novo é implementado sem entrada OpenAPI
  aprovada.

### `## Critérios de aceitação`

1. Existem OpenAPI 3.1 válidos para `/api/v1` e `/internal/v1`, versionados e
   verificados em CI.
2. Todas as respostas de erro usam `application/problem+json` com `type`,
   `title`, `status`, `detail`, `code`, `trace_id` e `errors`.
3. Nenhum endpoint público expõe dados de administração; as 28 rotas de admin
   estão cobertas por Filament.
4. O cookie de sessão não atravessa a fronteira Laravel→Python em nenhum fluxo.
5. O JWT interno tem TTL ≤ 5 min, `kid` rotativo e `trace_id` propagado.
6. As 42 rotas actuais têm destino documentado por grupo, sem rotas órfãs.
7. `/documents` devolve apenas os 58 curados e nunca os apresenta como total
   dos 266 registos documentais.
8. Nenhum contrato trata os 218 membros como 218 contas.
9. `Idempotency-Key` obrigatório em todos os POSTs críticos, com `409` em
   conflito e sem efeitos duplicados.
10. Existem testes de contrato bidireccionais e testes de versionamento a passar.
11. Rate-limit, timeout, retry e circuit breaker estão configurados e testados.
12. Rotas dependentes de decisões pendentes estão marcadas e desactivadas em
   ensaio, sem dados reais.

## Questões abertas

| # | Questão | Impacto no contrato |
|---|---|---|
| 1 | Alojamento e domínio definitivos | `servers`, CORS e cookies |
| 2 | Privacidade do directório e regras do CDA Verify | `/directory`, `/verify` |
| 3 | Circuito de denúncias | eventual recurso novo (fora de âmbito) |
| 4 | Autorização de OCR em documentos sensíveis | escopo de `/internal/v1/ocr/jobs` |
| 5 | Retenção documental e URLs assinadas | validade/TTL das descargas |
| 6 | RPO/RTO | SLA de `/health` e circuit breaker |
| 7 | Formato da carteira (dados e assinatura) | contrato de `/verify` |
| 8 | Fonte canónica dos órgãos | modelo e filtros de `/directory` |

Enquanto estas questões não forem decididas, os endpoints correspondentes ficam
**pendentes**, sem contrato publicado e sem dados reais em ensaio.
