# Fase 1 — 06. Plano de Migração de Dados

> **Estado:** rascunho para revisão.
> **Fase:** 1 — Arquitectura e modelação.
> **Depende:** [`02-modelo-dados.md`](02-modelo-dados.md).
> **Relacionado:** [`05-armazenamento-documental.md`](05-armazenamento-documental.md),
> [`07-testes-aceitacao.md`](07-testes-aceitacao.md).
> **Regra:** este documento não autoriza migrations, instalação de Laravel nem
> alteração de `main`. Descreve o procedimento; a execução carece de aprovação
> própria e de janela acordada.

## 1. Âmbito e inventário

O **CDA Digital 3.0 — Plataforma de Gestão Institucional** assenta num núcleo
**Laravel 13**, com **PostgreSQL** como fonte de verdade, **Blade/Tailwind** no
website, **Filament** na administração, um serviço **Python/FastAPI**
independente para IA/OCR/RAG e **object storage** para documentos.

O website é um **módulo Laravel**; não haverá site provisório. A plataforma
**2.0 é a baseline e o mecanismo de rollback**.

Este plano cobre a importação dos dados da 2.0 para os módulos Website, CMS,
Members, Quotas, Requests, Documents, Communication, Identity & Access, AI
Gateway e Platform.

| Conjunto | Contagem | Natureza |
|---|---:|---|
| Páginas do website | 23 | CMS |
| PDFs | 266 | Object storage |
| Registos documentais | 266 | 1:1 com PDFs |
| Registos curados | 58 | Subconjunto dos 266 — **nunca somar** |
| Membros | 218 | `members`, não `users` |
| Carteiras únicas | 217 | Duplicado `011801160313` |
| Notícias | 18 | CMS |
| Actividades | 8 | CMS |
| Pessoas nos órgãos | 15 | Fonte canónica a confirmar |
| Entradas de cronologia | 19 | CMS |
| Presidentes | 3 | Histórico institucional |
| Eventos | 38 | Arquivo/fixture |
| Despachantes | 10 | **Excluir** |
| Rotas | 42 | 36 admin + 6 IA (inventário, não migração) |
| Chunks BM25 | 1031 | Índice derivado, regenerável |
| OCR concluído | 34/266 | 232 falhas por `tesseract` ausente |

O inventário é de **controlo**, não de soma: 58 curados estão contidos nos 266
documentos; 217 carteiras resultam dos 218 membros. Nunca se escreve
"324 documentos" e nunca se trata 218 membros como 218 contas.

## 2. Princípios

1. **Idempotência** — cada importador pode correr várias vezes sem duplicar
   registos; a chave natural e o `source_ref` determinam a upsert.
2. **Checksums SHA-256** — por ficheiro PDF e por payload normalizado; qualquer
   divergência bloqueia a fase.
3. **Ensaio em staging** — nenhuma carga directa em produção; staging com cópia
   representativa e dados anonimizados quando aplicável.
4. **Contagens de controlo** — cada fase declara esperado, lido, carregado,
   rejeitado e reconciliado; a soma tem de fechar.
5. **Rollback** — backup verificado antes do cutover e regresso à 2.0 testado.
6. **Sem eliminação** — nada é apagado na origem; registos inválidos são
   rejeitados com relatório, não destruídos.
7. **Sem PII nova** — não se acrescentam campos pessoais que a 2.0 não tinha;
   o directório e o CDA Verify permanecem pendentes.
8. **Dry-run obrigatório** — toda a carga tem uma execução prévia sem escrita,
   com relatório de erros por linha.

## 3. Fases

```mermaid
flowchart LR
    A[Extrair] --> B[Normalizar]
    B --> C[Validar]
    C --> D[Carregar]
    D --> E[Reconciliar]
    E --> F[Cutover]
    C -. erros .-> R[Relatório por linha]
    E -. divergência .-> B
```

| Fase | Objectivo | Critério de passagem |
|---|---|---|
| 1. Extrair | Snapshot read-only da 2.0 e dos PDFs | Snapshot com data, autor e checksum do pacote |
| 2. Normalizar | Formato canónico, UTF-8, datas ISO-8601, telefones e NIF normalizados | 100% dos registos com esquema válido |
| 3. Validar | Regras de domínio, unicidade e integridade referencial | Zero erros bloqueantes; avisos classificados |
| 4. Carregar | Upsert idempotente para PostgreSQL e object storage | Contagens e checksums iguais ao esperado |
| 5. Reconciliar | Comparação origem↔destino, amostragem e relatório | Divergência zero nos conjuntos de controlo |
| 6. Cutover | Janela acordada, 2.0 em read-only, DNS/tráfego | Critérios de sucesso do §8 cumpridos |

Cada fase só avança com relatório assinado pelo responsável indicado no §10.

## 4. Mapeamento fonte → destino → regra → contagem

| Fonte (2.0) | Destino (3.0) | Regra | Contagem |
|---|---|---|---:|
| Membros profissionais | `members` | Chave natural; duplicado de carteira **preservado e sinalizado** | 218 (217 carteiras únicas) |
| PDFs | object storage | Nome canónico + SHA-256; sem recompressão | 266 |
| Registos documentais | `documents` | 1:1 com PDF; metadados preservados | 266 |
| Registos curados | `documents` (atributos) | **Mesmos registos**, apenas enriquecidos; nunca duplicar | 58 |
| Órgãos | `governance_bodies` / pessoas | Fonte canónica a confirmar pela CDA | 15 |
| Notícias | `posts` (CMS) | Slug estável; autoria preservada | 18 |
| Actividades | `activities` | Datas e descrição preservadas | 8 |
| Cronologia | `timeline_entries` | Ordem e ano preservados | 19 |
| Presidentes | `presidents` | Mandatos históricos | 3 |
| Eventos | arquivo/fixture | **Não vão para produção** sem decisão | 38 |
| Despachantes | — | **Excluir**; sem destino | 10 |
| Chunks BM25 | índice derivado | Regenerar a partir dos documentos, não migrar como fonte | 1031 |

Notas vinculativas:

- **Membros**: `members` ≠ `users`. Não se criam contas automaticamente; papéis
  são explícitos e atribuídos por decisão, não por importação.
- **Documentos**: checksum por PDF; um PDF sem checksum válido não é carregado.
- **Curados**: os 58 são subconjunto dos 266; os atributos de curadoria são
  aplicados aos mesmos registos documentais.
- **Órgãos**: os 15 registos exigem confirmação da CDA sobre a fonte canónica
  antes da carga.
- **Eventos**: ficam como arquivo/fixture, fora de produção até decisão.

## 5. Regras específicas

1. **Formato da carteira (12/16 dígitos)** — pendente; a decisão não bloqueia a
   extracção, mas bloqueia a validação final e o cutover.
2. **Sem contas automáticas** — nenhum membro ganha `user` por importação.
3. **Sem "324"** — 266 documentos + 58 curados nunca são somados; os curados
   são atributos dos mesmos 266.
4. **Eventos fora de produção** — os 38 eventos permanecem em arquivo/fixture
   até decisão explícita.
5. **Órgãos com confirmação** — os 15 registos só entram após validação da CDA.
6. **Despachantes excluídos** — os 10 registos não têm destino no 3.0.
7. **Duplicado de carteira** — `011801160313` é preservado como registo
   distinto e marcado para revisão; não é apagado nem fundido silenciosamente.
8. **OCR** — 34/266 concluídos; as 232 falhas por `tesseract` ausente são
   registadas como pendência, não como erro de migração.
9. **Índice BM25** — os 1031 chunks não são migrados; são reconstruídos no
   serviço Python a partir dos documentos carregados.

## 6. IDs e rastreabilidade

- Cada registo carregado tem `id` próprio no 3.0 e `source_ref` com a chave
  estável da 2.0 (`tabela:id`, ou `document:<sha256>` para ficheiros).
- `source_ref` é único por tipo e indexado; permite reimportação idempotente e
  auditoria origem↔destino.
- Cada execução tem `run_id` (data-hora + operador) gravado em relatório e nos
  registos de auditoria.
- Relatórios de erro são **por linha**: ficheiro, número de linha, chave,
  regra violada, valor observado e acção tomada.
- Nenhum `source_ref` é reutilizado; rejeições mantêm o seu `source_ref` para
  evitar colisões em reexecuções.

## 7. Erros e validações

| Tipo | Exemplo | Tratamento |
|---|---|---|
| Bloqueante | PDF sem SHA-256, membro sem chave | Rejeita e para a fase |
| Integridade | Documento sem PDF, curado órfão | Rejeita o registo, regista aviso |
| Domínio | Data inválida, carteira fora de 12/16 | Fila de revisão manual |
| Duplicado | `011801160313` repetido | Preserva ambos, sinaliza |
| Aviso | Texto com encoding reparado | Carrega com nota no relatório |

Validações mínimas:

- **SQL** — contagens por tabela, nulos em colunas obrigatórias, órfãos por
  chave estrangeira, unicidade de `source_ref`.
- **Contagens** — esperado vs. carregado vs. rejeitado, por conjunto.
- **Checksums** — SHA-256 por PDF e por payload; comparação origem↔destino.
- **Amostragem** — revisão manual de uma amostra por conjunto (mínimo 10% ou
  20 registos, o maior).

## 8. Dry-run e cutover

**Dry-run** (obrigatório, em staging):

1. Extrair e normalizar o snapshot completo.
2. Executar validar + carregar com escrita desactivada.
3. Produzir relatório de contagens, erros por linha e checksums.
4. Corrigir regras e repetir até zero erros bloqueantes.

**Janela de cutover** (proposta, a confirmar):

| Passo | Acção | Responsável |
|---|---|---|
| T-1 dia | Backup completo verificado da 2.0 | Infraestrutura |
| T-0 | 2.0 em read-only; congelar escritas | Product owner |
| T+0 | Carga final idempotente | Dados |
| T+1h | Reconciliação e amostragem | Dados + QA |
| T+2h | Abrir 3.0 ao tráfego | Product owner |
| T+1 dia | Revisão pós-cutover | Todos |

**Critérios de sucesso**: contagens fechadas, checksums iguais, zero erros
bloqueantes, amostragem aprovada, login e pesquisa funcional. **Comunicação**:
aviso prévio aos utilizadores, janela publicada e ponto de contacto durante a
execução.

## 9. Rollback

1. **Restaurar backup** da 2.0 verificado em T-1 dia.
2. **Reverter aplicação** para a versão 2.0 e configuração anterior.
3. **Preservar dados antigos** — o 3.0 não apaga nem sobrescreve a 2.0; a
   origem mantém-se intacta.
4. **Testar antes** — o rollback é ensaiado em staging na mesma janela de
   ensaio do cutover.
5. Registar o motivo, o `run_id` e o estado final no relatório de incidente.

O rollback é acionado se falhar qualquer critério de sucesso do §8 ou se a
reconciliação revelar divergência não explicada.

## 10. Segurança e responsáveis

- **Acesso restrito**: snapshot e credenciais apenas para o grupo de migração;
  princípio do menor privilégio.
- **Staging anonimizado** quando os dados não forem necessários em claro;
  produção nunca é usada para ensaios destrutivos.
- **Sem segredos em scripts**: credenciais vêm do cofre/ambiente, nunca do
  repositório, logs ou relatórios.
- **Auditoria**: cada execução regista operador, `run_id`, contagens e
  checksums; relatórios retidos conforme a política documental.

| Responsabilidade | Papel |
|---|---|
| Aprovar fases e cutover | Product owner |
| Executar extracção e carga | Responsável de dados |
| Validar conteúdo e órgãos | CDA (conteúdo) |
| Reconciliar e testar | QA |
| Backup, rede e rollback | Infraestrutura |
| Decisões de privacidade e retenção | Encarregado de protecção de dados |

## 11. Critérios de aceitação

1. Snapshot extraído com data, autor e checksum do pacote.
2. 218 membros carregados em `members`, sem criar `users`.
3. 217 carteiras únicas e o duplicado `011801160313` preservado e sinalizado.
4. 266 PDFs e 266 registos documentais com SHA-256 verificado.
5. 58 curados aplicados aos mesmos registos, sem duplicação.
6. 23 páginas, 18 notícias, 8 actividades, 19 entradas de cronologia e 3
   presidentes reconciliados.
7. 15 pessoas nos órgãos confirmadas pela CDA antes da carga.
8. 38 eventos fora de produção e 10 despachantes excluídos.
9. Zero erros bloqueantes; relatório por linha disponível.
10. Índice BM25 reconstruído (1031 chunks) a partir dos documentos carregados.
11. Rollback ensaiado e aprovado antes do cutover.
12. Nenhuma PII nova introduzida e nenhum segredo em scripts.

## 12. Riscos

| Risco | Impacto | Mitigação |
|---|---|---|
| Duplicado de carteira tratado como erro | Perda de histórico | Preservar e sinalizar, com revisão manual |
| Formato da carteira indefinido (12/16) | Bloqueia validação final | Decisão antes do cutover |
| Fonte canónica dos órgãos ambígua | Dados institucionais incorrectos | Confirmação escrita da CDA |
| OCR incompleto (232 falhas) | Pesquisa parcial em 232 PDFs | Registar pendência; não bloquear carga |
| Rollback não testado | Indisponibilidade prolongada | Ensaio obrigatório em staging |
| Confusão 266 + 58 = "324" | Relatórios incorrectos | Regra explícita e validação de contagens |
| Criação acidental de contas | Risco de segurança e PII | Proibir criação automática de `users` |

## 13. Questões abertas

| # | Questão | Responsável | Documento |
|---|---|---|---|
| Q1 | Alojamento e domínio definitivos | Infraestrutura | `05-armazenamento-documental.md` |
| Q2 | Privacidade do directório e âmbito do CDA Verify | Protecção de dados | `04-seguranca-rbac.md` |
| Q3 | Tratamento de denúncias | CDA | `02-modelo-dados.md` |
| Q4 | Autorização para correr OCR nos 232 PDFs | CDA / Protecção de dados | `05-armazenamento-documental.md` |
| Q5 | Política de retenção documental | Protecção de dados | `05-armazenamento-documental.md` |
| Q6 | RPO/RTO aceites | Infraestrutura | `05-armazenamento-documental.md` |
| Q7 | Formato da carteira: 12 ou 16 dígitos | CDA | `02-modelo-dados.md` |
| Q8 | Fonte canónica dos órgãos | CDA | `02-modelo-dados.md` |

**Fora de âmbito até decisão**: gateway de pagamento online, multas automáticas
e suspensão automática. Não são implementados nem migrados neste plano.
