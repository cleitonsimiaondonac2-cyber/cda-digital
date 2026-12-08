# Fase 1 — 02. Modelo de Dados

> **Estado:** rascunho para revisão.
> **Fase:** 1 — Arquitectura e modelação.
> **Depende:** [`01-arquitectura.md`](01-arquitectura.md).
> **Relacionado:** [`03-contratos-api.md`](03-contratos-api.md),
> [`04-seguranca-rbac.md`](04-seguranca-rbac.md),
> [`05-armazenamento-documental.md`](05-armazenamento-documental.md),
> [`06-plano-migracao-dados.md`](06-plano-migracao-dados.md).
> **Regra:** este documento não autoriza migrations, instalação de Laravel nem
> alteração de `main`.

## 1. Objectivo e âmbito

Fixar o modelo de dados lógico do **CDA Digital 3.0 — Plataforma de Gestão
Institucional**, com o PostgreSQL como fonte de verdade, o Laravel 13 como
núcleo e o serviço Python/FastAPI (IA/OCR/RAG) como consumidor independente,
sem acesso directo à base de dados.

**Dentro do âmbito:**

- domínios lógicos, tabelas, chaves e relações;
- convenções de identificação, datas, dinheiro, estados e PII;
- integridade, unicidade, índices e pesquisa;
- mapeamento das fontes actuais (2.0) para o modelo 3.0;
- retenção, imutabilidade e critérios de aceitação.

**Fora do âmbito:**

| Tema | Documento |
|---|---|
| Contratos Laravel ↔ Python e versionamento | `03-contratos-api.md` |
| Papéis, permissões, sessões e auditoria detalhada | `04-seguranca-rbac.md` |
| Object storage, OCR, retenção e restauro | `05-armazenamento-documental.md` |
| Importação, checksums, ensaios e rollback | `06-plano-migracao-dados.md` |
| Matriz de testes e aprovação | `07-testes-aceitacao.md` |

O website é um módulo Laravel; não existe site provisório. A versão 2.0 é
baseline e rollback, não destino.

## 2. Convenções

| Convenção | Regra |
|---|---|
| Chave primária | `id bigint generated always as identity` em todas as tabelas. |
| Identificador público | `public_id char(26)` ULID, `unique`, em entidades expostas (URL, API, exports). |
| Rastreio de origem | `source_ref text` (ficheiro/registo de origem) e `legacy_ref text` (id na 2.0), indexados quando usados em importação. |
| Datas | `date` para factos civis (adesão, mandato, publicação); `timestamptz` em UTC para eventos técnicos. |
| Dinheiro | `amount_cents bigint` + `currency char(3)` (ISO 4217); nunca `float`. |
| Estados | `text`/`varchar` + `check` explícito; sem enums PostgreSQL que dificultem migração. |
| Eliminação editorial | `deleted_at timestamptz` apenas em conteúdo editorial (`pages`, `news`, `activities`, `media`); nunca em financeiro, auditoria ou documentos. |
| Auditoria | `audit_log` append-only: sem `UPDATE`/`DELETE` pela aplicação. |
| PII | Fora de `members`. E-mail, telefone, NUIT, morada e documentos pessoais ficam em tabelas restritas, com acesso auditado (a definir em `04`/`05`). |
| Nomenclatura | Tabelas e colunas em `snake_case`, plural para tabelas, singular para colunas. |
| Fuso e locale | Armazenamento UTC; apresentação em `Africa/Maputo`. |
| Contagens | Nunca somar 266 documentos com 58 curados; 58 é subconjunto. |

## 3. Domínios lógicos

| Domínio | Responsabilidade | Tabelas | Fronteira |
|---|---|---|---|
| Identity & Access | Contas, papéis, permissões, sessões | `users`, `roles`, `permissions`, `role_user`, `permission_role`, `sessions`, `password_reset_tokens` | Autentica e autoriza; não define membros. |
| Members | Membros profissionais, estado e delegações | `members`, `member_status_history`, `delegations` | 218 membros ≠ 218 contas. |
| Organs | Órgãos sociais, mandatos e composição | `organs`, `organ_terms`, `organ_memberships` | 15 pessoas nos órgãos, 3 presidentes. |
| CMS | Páginas, notícias, actividades, media, menus, cronologia | `pages`, `page_sections`, `news`, `activities`, `activity_images`, `media`, `menus`, `menu_items`, `timeline_entries`, `presidents`, `redirects` | Conteúdo editorial; admite `deleted_at`. |
| Documents | Documentos, versões, ficheiros, OCR, publicação e acessos | `document_categories`, `documents`, `document_versions`, `document_files`, `ocr_jobs`, `document_texts`, `document_publications`, `document_access_grants` | 266 registos numa só tabela `documents`. |
| Quotas | Ciclos, regras, quotas, pagamentos e recibos | `quota_cycles`, `quota_rules`, `quotas`, `payments`, `receipts`, `quota_events` | Financeiro imutável; sem pagamento online automático. |
| Requests | Requerimentos, eventos e anexos | `request_types`, `requests`, `request_events`, `request_attachments` | Fluxo auditado, sem suspensão automática. |
| Communication | Contactos e notificações | `contact_messages`, `notification_templates`, `notification_deliveries` | Envio delegado em jobs. |
| AI Gateway | Pedidos, fontes, consumo e feedback | `ai_requests`, `ai_sources`, `ai_usage`, `ai_feedback` | Python sem acesso directo à BD. |
| Platform | Configuração, auditoria e filas | `settings`, `audit_log`, `jobs`, `failed_jobs`, `job_batches` | Transversal; `audit_log` append-only. |

## 4. ERD

```mermaid
erDiagram
  users }o--o| members : "member_id (unique, nullable)"
  members ||--o{ quotas : "detem"
  quota_cycles ||--o{ quotas : "agrupa"
  quotas ||--o{ payments : "liquida"
  payments ||--o{ receipts : "comprova"
  members ||--o{ requests : "submete"
  requests ||--o{ request_events : "regista"
  documents ||--o{ document_versions : "versiona"
  document_versions ||--o{ document_files : "contem"
  document_files ||--o{ ocr_jobs : "processa"
  ocr_jobs ||--o| document_texts : "extrai"
  documents ||--o{ document_publications : "publica"
  organs ||--o{ organ_terms : "organiza"
  organ_terms ||--o{ organ_memberships : "composta"
  members ||--o{ organ_memberships : "integra"
  media ||--o{ news : "ilustra"
  media ||--o{ activities : "ilustra"
  users ||--o{ ai_requests : "autoriza"
  ai_requests ||--o{ ai_sources : "cita"
  users ||--o{ audit_log : "actua"
```

## 5. Tabelas por domínio

### 5.1 Identity & Access

| Tabela | Chave / unicidade | FKs e notas |
|---|---|---|
| `users` | `id`; `public_id`; `email` unique (citext); `member_id` unique nullable | FK `member_id → members.id`; conta de acesso, não membro; `status`, `password_hash`, `last_login_at`. |
| `roles` | `id`; `name` unique | `operador`, `administrador`, `superadministrador` são papéis explícitos, nunca inferidos do membro. |
| `permissions` | `id`; `name` unique | Permissões atómicas por módulo/recursos. |
| `role_user` | PK composta (`role_id`,`user_id`) | Atribuição explícita e auditada. |
| `permission_role` | PK composta (`permission_id`,`role_id`) | Matriz de autorização. |
| `sessions` | `id` (string) | Sessões Laravel; expiração e `user_id`. |
| `password_reset_tokens` | `email` PK | Tokens de reposição com expiração. |

### 5.2 Members

| Tabela | Chave / unicidade | FKs e notas |
|---|---|---|
| `members` | `id`; `public_id`; `member_number` unique; `license_number` sem unique inicial | Dados profissionais apenas: nome, número, carteira, estado, `joined_on`, `data_quality_flag`, `source_ref`/`legacy_ref`. Sem PII. |
| `member_status_history` | `id`; índice (`member_id`,`changed_at`) | FK `member_id`; estado anterior/novo, motivo, actor. |
| `delegations` | `id`; índice (`member_id`,`valid_from`) | Delegação de representação, com âmbito e validade; não concede permissões de sistema. |

### 5.3 Organs

| Tabela | Chave / unicidade | FKs e notas |
|---|---|---|
| `organs` | `id`; `public_id`; `slug` unique | Órgão social; nome e tipo. |
| `organ_terms` | `id`; `public_id`; unique (`organ_id`,`term_start`) | Mandato; datas `date`. |
| `organ_memberships` | `id`; unique (`organ_term_id`,`member_id`,`role`) | FK `organ_term_id`, `member_id`; 15 pessoas mapeadas; papel no órgão. |

### 5.4 CMS

| Tabela | Chave / unicidade | FKs e notas |
|---|---|---|
| `pages` | `id`; `public_id`; `slug` unique | `status`, `published_at`, `deleted_at`. |
| `page_sections` | `id`; índice (`page_id`,`position`) | FK `page_id`; blocos ordenados. |
| `news` | `id`; `public_id`; `slug` unique | 18 notícias; `published_at`, `deleted_at`. |
| `activities` | `id`; `public_id`; `slug` unique | 8 actividades; `starts_at timestamptz`. |
| `activity_images` | `id`; índice (`activity_id`,`position`) | FK `activity_id`, `media_id`. |
| `media` | `id`; `public_id`; `storage_key` unique | Metadados; ficheiro em object storage. |
| `menus` | `id`; `code` unique | Menu por localização. |
| `menu_items` | `id`; índice (`menu_id`,`position`) | FK `menu_id`; árvore e destino. |
| `timeline_entries` | `id`; índice (`year`,`position`) | 19 entradas de cronologia. |
| `presidents` | `id`; `public_id`; índice (`term_start`) | 3 presidentes; `member_id` nullable. |
| `redirects` | `id`; `from_path` unique | Preservação de URLs da 2.0. |

### 5.5 Documents

| Tabela | Chave / unicidade | FKs e notas |
|---|---|---|
| `document_categories` | `id`; `slug` unique | Taxonomia editorial. |
| `documents` | `id`; `public_id`; `source_ref`/`legacy_ref` indexados | 266 registos; `featured`, `curated_at`, `curated_by` para os 58 curados; `status`, `category_id`. |
| `document_versions` | `id`; unique (`document_id`,`version_no`) | Original imutável; nova versão é nova linha. |
| `document_files` | `id`; `storage_key` unique; `checksum_sha256` unique | FK `document_version_id`; MIME, tamanho, páginas. |
| `ocr_jobs` | `id`; índice (`document_file_id`,`status`) | 34/266 com OCR; 232 falhas por `tesseract` ausente registadas. |
| `document_texts` | `id`; unique (`document_file_id`,`page_no`) | Derivado do OCR; reconstruível, nunca fonte de verdade. |
| `document_publications` | `id`; índice (`document_id`,`published_at`) | Histórico de publicação/despublicação por canal. |
| `document_access_grants` | `id`; unique (`document_id`,`grantee_type`,`grantee_id`) | Acesso restrito a utilizador/papel; auditado. |

### 5.6 Quotas

| Tabela | Chave / unicidade | FKs e notas |
|---|---|---|
| `quota_cycles` | `id`; `year` unique | Ciclo anual; datas de abertura/fecho. |
| `quota_rules` | `id`; unique (`cycle_id`,`category`) | Regra de cálculo; valores em cêntimos. |
| `quotas` | `id`; unique (`member_id`,`cycle_id`) | FK membro e ciclo; `amount_cents`, `currency`, `status`. |
| `payments` | `id`; `public_id`; `external_ref` única quando existir | Imutável após confirmação; `recorded_by`, `confirmed_by`. |
| `receipts` | `id`; `public_id`; unique (`series`,`number`) | Emitido a partir de pagamento confirmado; anulação por estado, não por DELETE. |
| `quota_events` | `id`; índice (`quota_id`,`created_at`) | Append-only; histórico de transições e correcções. |

### 5.7 Requests

| Tabela | Chave / unicidade | FKs e notas |
|---|---|---|
| `request_types` | `id`; `code` unique | Tipologia e requisitos. |
| `requests` | `id`; `public_id`; `protocol_number` unique | FK `member_id`, `request_type_id`; `status`, `submitted_at`. |
| `request_events` | `id`; índice (`request_id`,`created_at`) | Append-only; actor, estado e nota. |
| `request_attachments` | `id`; `storage_key` unique | FK `request_id`; documento de suporte, com checksum. |

### 5.8 Communication

| Tabela | Chave / unicidade | FKs e notas |
|---|---|---|
| `contact_messages` | `id`; índice (`created_at`,`status`) | Mensagens do formulário; PII tratada como restrita. |
| `notification_templates` | `id`; unique (`code`,`channel`,`locale`) | Templates versionados. |
| `notification_deliveries` | `id`; índice (`template_id`,`created_at`) | Tentativas, estado e erro; sem conteúdo sensível em claro. |

### 5.9 AI Gateway

| Tabela | Chave / unicidade | FKs e notas |
|---|---|---|
| `ai_requests` | `id`; `public_id`; índice (`user_id`,`created_at`) | Laravel autentica, autoriza, aplica quotas e audita; Python recebe escopo mínimo. |
| `ai_sources` | `id`; índice (`ai_request_id`,`document_id`) | Citações/chunks; referência a `documents`/`document_texts`, nunca acesso directo do Python. |
| `ai_usage` | `id`; índice (`user_id`,`period`) | Tokens, custo e limites por período. |
| `ai_feedback` | `id`; unique (`ai_request_id`,`user_id`) | Avaliação do utilizador. |

### 5.10 Platform

| Tabela | Chave / unicidade | FKs e notas |
|---|---|---|
| `settings` | `id`; `key` unique | Valor `jsonb`; flag `is_public`. |
| `audit_log` | `id`; índice (`subject_type`,`subject_id`), (`actor_id`,`created_at`) | Append-only; `before`/`after` em `jsonb`. |
| `jobs` | `id`; índice (`queue`,`available_at`) | Fila Laravel. |
| `failed_jobs` | `id`; `uuid` unique | Inspecção e reprocessamento. |
| `job_batches` | `id` (string) | Lotes de importação/OCR. |

## 6. Integridade e unicidade

| Regra | Implementação | Efeito |
|---|---|---|
| Conta ↔ membro | `users.member_id` unique nullable | Uma conta no máximo por membro; membros sem conta são válidos. |
| Quota por ciclo | `unique(member_id, cycle_id)` em `quotas` | Impede duplicação de quota no mesmo ciclo. |
| Carteira duplicada | `members.license_number` sem unique; `data_quality_flag='duplicate_license'` | `011801160313` representável e sinalizado; unicidade adiada para `06`. |
| Documentos | 266 linhas em `documents` | Uma só tabela; sem tabela paralela de curados. |
| Curadoria | 58 registos actualizam `featured`/`curated_*` | Não criam linhas; 58 ⊂ 266. |
| Versões | Original imutável; nova linha em `document_versions` | Histórico preservado. |
| Ficheiros | `unique(checksum_sha256)`, `unique(storage_key)` | Sem duplicação binária nem colisão de chave. |
| Texto OCR | `document_texts` derivado, `unique(document_file_id,page_no)` | Reconstruível a partir do ficheiro. |
| Recibos | `unique(series, number)` | Numeração fiscal única. |
| Financeiro | Sem `UPDATE`/`DELETE` em `payments`/`receipts` após confirmação | Correções por evento/nota de crédito. |
| Segregação | `recorded_by <> confirmed_by` (check) | Quem regista não confirma. |

## 7. Índices e pesquisa

| Alvo | Índice | Nota |
|---|---|---|
| `members` | `tsvector` (`full_name`, `member_number`, `license_number`) + GIN | Pesquisa institucional. |
| `documents` | `tsvector` (`title`, `summary`, `reference`) + GIN | Pesquisa documental. |
| `document_texts` | `tsvector` (`content`) + GIN | Texto OCR pesquisável. |
| `news`, `pages` | `tsvector` (`title`, `body`) + GIN | Pesquisa pública. |
| Nomes e títulos | `pg_trgm` (`gin_trgm_ops`) + `unaccent` | Tolerância a erros e acentos. |
| `quotas` | parcial `where status in ('open','due','overdue')` | Cobrança corrente. |
| `requests` | parcial `where status in ('submitted','in_review')` | Fila operacional. |
| `documents` | parcial `where status='published'` | Listagem pública. |
| `ocr_jobs` | parcial `where status='pending'` | Fila de OCR. |
| `audit_log` | (`subject_type`,`subject_id`), (`actor_id`,`created_at`) | Investigação e auditoria. |

`pg_trgm` e `unaccent` são extensões obrigatórias. A pesquisa começa em FTS
nativo do PostgreSQL; um motor dedicado (ex.: Meilisearch/OpenSearch) só é
adoptado com justificação medida e ADR. Os 1031 chunks BM25 actuais pertencem
ao índice RAG do serviço Python e são regenerados a partir de `document_texts`,
não importados como tabela.

## 8. Estados principais

| Entidade | Estados | Transições relevantes |
|---|---|---|
| `members.status` | `pending`, `active`, `suspended`, `inactive`, `deceased` | `pending→active`; `active↔suspended`; `→inactive`/`deceased` com registo em histórico. |
| `users.status` | `invited`, `active`, `disabled` | `invited→active`; `active↔disabled`. |
| `documents.status` | `draft`, `review`, `published`, `archived`, `restricted` | `review→published`; `published→archived`; `restricted` exige grant. |
| `document_versions.status` | `uploaded`, `ocr_pending`, `ocr_failed`, `ocr_done`, `approved` | Falha de OCR não bloqueia o original; reprocessável. |
| `ocr_jobs.status` | `pending`, `running`, `succeeded`, `failed` | 34 sucessos, 232 falhas por `tesseract` ausente. |
| `quotas.status` | `open`, `due`, `partially_paid`, `paid`, `overdue`, `waived` | `due→partially_paid→paid`; `overdue` por tempo. |
| `payments.status` | `pending`, `confirmed`, `rejected`, `refunded` | Confirmação segregada; sem eliminação. |
| `receipts.status` | `issued`, `voided` | Anulação com motivo, sem DELETE. |
| `requests.status` | `submitted`, `in_review`, `awaiting_documents`, `approved`, `rejected`, `closed` | Cada transição gera `request_events`. |
| `ai_requests.status` | `queued`, `running`, `succeeded`, `failed`, `blocked` | `blocked` por quota/permissão. |

## 9. Mapeamento das fontes actuais

| Fonte (2.0) | Registos | Destino (3.0) | Nota |
|---|---|---|---|
| `membros.json` | 218 | `members` | 218 membros; não gera 218 contas. |
| `documentos.json` | 266 | `documents` + `document_files` | Uma linha por documento; ficheiros em versões. |
| Curadoria (58) | 58 | atributos `featured`/`curated_*` | Subconjunto dos 266; nunca duplicar. |
| `dados.js` (órgãos) | 15 | `organs` + `organ_memberships` | 15 pessoas nos órgãos. |
| Notícias | 18 | `news` | Preservar slugs e datas. |
| Actividades | 8 | `activities` | Imagens via `activity_images`. |
| Cronologia | 19 | `timeline_entries` | Ordem e ano preservados. |
| Presidentes | 3 | `presidents` | `member_id` quando identificável. |
| Carteiras | 217 únicas | `members.license_number` | 218 membros, duplicado `011801160313`. |
| `eventos.json` | 38 | arquivo/fixture | Não é tabela de produção. |
| `despachantes.json` | 10 | excluir | Fora do modelo 3.0. |
| Rotas | 42 (36 admin + 6 IA) | permissões/contratos | Mapeamento em `03`/`04`; não é dados. |
| OCR | 34/266 | `ocr_jobs` | 232 falhas por `tesseract` ausente. |
| Chunks BM25 | 1031 | RAG do Python | Regenerados de `document_texts`. |

**Regra de contagem:** 266 documentos e 58 curados não se somam; 58 é
subconjunto. Nunca escrever "324 documentos". 218 membros não são 218 contas.

## 10. Retenção e imutabilidade

| Classe | Tabelas | Operação | Estado |
|---|---|---|---|
| Financeiro | `quotas`, `payments`, `receipts`, `quota_events` | Sem DELETE físico; correcção por evento/estado | Proposto; prazo pendente na CDA |
| Auditoria | `audit_log`, `request_events`, `member_status_history` | Append-only; sem UPDATE/DELETE | Proposto |
| Documentos | `documents`, `document_versions`, `document_files` | Original imutável; versões acrescentadas | Proposto; retenção em `05` |
| Texto derivado | `document_texts`, `ocr_jobs` | Reconstruível; pode ser regenerado | Proposto |
| Editorial | `pages`, `news`, `activities`, `media` | `deleted_at` (soft delete) | Proposto |
| PII | tabelas restritas de contacto/documentos pessoais | Anonimização/purga com base legal | Pendente |
| Filas | `jobs`, `failed_jobs`, `job_batches` | Purga periódica (30/90 dias propostos) | Proposto |
| IA | `ai_requests`, `ai_sources`, `ai_usage`, `ai_feedback` | Retenção mínima; sem conteúdo sensível | Pendente |

A política final de retenção é da CDA; este documento distingue claramente o
que é **proposto** do que está **pendente**.

## 11. Critérios de aceitação

1. Todas as tabelas têm PK `bigint generated always as identity`; entidades expostas têm `public_id` ULID único.
2. `users.member_id` é único e nullable; nenhuma conta é inferida automaticamente de `members`.
3. `operador`, `administrador` e `superadministrador` existem como papéis explícitos em `roles`, não como atributos de membro.
4. `unique(member_id, cycle_id)` em `quotas` impede duas quotas do mesmo membro no mesmo ciclo.
5. O duplicado de carteira `011801160313` é representável e fica sinalizado com `data_quality_flag='duplicate_license'`; a unicidade é adiada e testada.
6. Os 266 documentos residem apenas em `documents`; não existe tabela paralela nem total "324".
7. Os 58 curados actualizam `featured`/`curated_*` nos mesmos 266 registos, sem criar linhas.
8. O original é imutável, `document_versions` acumula versões e `document_texts` é derivado e reconstruível.
9. `unique(checksum_sha256)` e `unique(storage_key)` impedem duplicação de ficheiros; `unique(series, number)` garante numeração de recibos.
10. `payments`/`receipts` não têm DELETE físico e a confirmação é segregada de quem regista (`recorded_by <> confirmed_by`).
11. Existem índices `tsvector` + GIN em membros, documentos, texto OCR, notícias e páginas, com `pg_trgm`/`unaccent` e índices parciais por estado.
12. O mapeamento cobre 218 membros, 266 documentos, 58 curados, 18 notícias, 8 actividades, 15 pessoas, 19 entradas, 3 presidentes; `eventos.json` fica em arquivo/fixture e `despachantes.json` é excluído.

## 12. Questões abertas

| # | Questão | Responsável | Documento |
|---|---|---|---|
| 1 | Alojamento, domínio e certificados definitivos | CDA / infraestrutura | `01`, `05` |
| 2 | Privacidade do directório e âmbito do CDA Verify | CDA / jurídico | `04`, `05` |
| 3 | Fluxo de denúncias e protecção de denunciantes | CDA / jurídico | `04`, `06` |
| 4 | Autorização e prioridade de reprocessamento OCR | CDA / operações | `05`, `06` |
| 5 | Política de retenção documental e prazos legais | CDA / jurídico | `05`, `10` |
| 6 | RPO/RTO e ensaios de restauro | CDA / infraestrutura | `05` |
| 7 | Formato oficial da carteira (número, emissão, validade) | CDA | `06` |
| 8 | Fonte canónica dos órgãos e mandatos | CDA / secretaria | `06` |

Fora de âmbito até decisão explícita: gateway de pagamento online, multas
automáticas e suspensão automática.
