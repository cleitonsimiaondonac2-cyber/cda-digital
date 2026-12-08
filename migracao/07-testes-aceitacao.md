# Fase 1 — 07. Testes de Aceitação

> **Estado:** rascunho para revisão.
> **Fase:** 1 — Arquitectura e modelação.
> **Depende:** [`01-arquitectura.md`](01-arquitectura.md), [`02-modelo-dados.md`](02-modelo-dados.md).
> **Relacionado:** [`03-contratos-api.md`](03-contratos-api.md),
> [`04-seguranca-rbac.md`](04-seguranca-rbac.md),
> [`05-armazenamento-documental.md`](05-armazenamento-documental.md),
> [`06-plano-migracao-dados.md`](06-plano-migracao-dados.md).
> **Regra:** este documento não autoriza migrations, instalação do Laravel nem alteração de `main`.

Este documento define a estratégia, os níveis, os ambientes, a matriz, os casos
críticos e os critérios de saída dos testes do **CDA Digital 3.0 — Plataforma de
Gestão Institucional**. Aplica-se ao núcleo Laravel, ao website em Blade/Tailwind,
à administração em Filament, ao serviço Python/FastAPI de IA/OCR/RAG e ao object
storage. Não substitui os planos de dados, segurança ou armazenamento: verifica-os.

Convenções:

| Prefixo | Área | Documento de referência |
|---|---|---|
| `T-AUTH` | Autenticação, sessão, MFA, recuperação | `04-seguranca-rbac.md` |
| `T-RBAC` | Papéis, permissões e acessos negativos | `04-seguranca-rbac.md` |
| `T-MEM` | Membros, carteiras e directório | `02-modelo-dados.md` |
| `T-DOC` | Documentos, OCR, publicação e retenção | `05-armazenamento-documental.md` |
| `T-QUOTA` | Quotas, registo e confirmação | `02-modelo-dados.md` |
| `T-REQ` | Requerimentos | `02-modelo-dados.md`, `03-contratos-api.md` |
| `T-COM` | Comunicação e notificações | `02-modelo-dados.md` |
| `T-IA` | Gateway de IA, fontes e prompt injection | `03-contratos-api.md` |
| `T-PLAT` | Website, CMS, administração e rotas | `01-arquitectura.md` |
| `T-MIG` | Migração de dados e rollback | `06-plano-migracao-dados.md` |
| `T-PERF` | Desempenho e capacidade | `01-arquitectura.md` |
| `T-A11Y` | Acessibilidade WCAG 2.2 AA | `01-arquitectura.md` |
| `T-SEC` | Segurança aplicacional e segredos | `04-seguranca-rbac.md` |
| `T-SEO` | SEO e URLs públicas | `01-arquitectura.md` |
| `T-OBS` | Observabilidade e auditoria | `04-seguranca-rbac.md` |
| `T-DR` | Recuperação de desastre e restauro | `05-armazenamento-documental.md` |

Um teste só é aceite quando tem ID estável, pré-condições, resultado esperado,
evidência e ligação a pelo menos um identificador `PUB`, `FUN`, `DAT` ou `IA`
da matriz de migração.

## 1. Estratégia e níveis

A estratégia é baseada em risco: os fluxos críticos — identidade, autorização,
membros, documentos/OCR, quotas e IA — têm cobertura em vários níveis, incluindo
E2E. Os restantes módulos têm unitários e de integração, com um E2E de fumo.
Nenhum nível usa dados pessoais reais.

| Nível | Objectivo | Execução | Critério de saída |
|---|---|---|---|
| Unit | Regras puras: validação, transições de estado, políticas, formatadores | PHPUnit/Pest e pytest, sem rede | Regras críticas cobertas; cobertura proposta ≥ 80% nos módulos de domínio |
| Integration | Laravel + PostgreSQL real, filas, storage e serviço Python | Serviço PostgreSQL efémero; sem SQLite | Migrações aplicadas, transacções e jobs verificados |
| Contract | Contratos Laravel ↔ Python e respostas das 42 rotas (36 admin + 6 IA) | OpenAPI validado; testes de esquema | Nenhum desvio de contrato; campos e erros estáveis |
| E2E | Percursos completos em browser: website, Filament e área de membro | Browser automatizado sobre staging | Fluxos P0/P1 passam; sem erros de consola ou 500 |
| Security | Acessos negativos, sessões, injecção, isolamento da IA | Testes automatizados + revisão OWASP | Todos os negativos devolvem 401/403/404 sem fuga |
| Performance | p95, consultas, filas e carga | k6 sobre staging com dados sintéticos | Limiares da secção 5 cumpridos |
| Accessibility | WCAG 2.2 AA em páginas e formulários públicos | axe + verificação manual por teclado | Zero violações críticas; fluxos completos por teclado |
| Migration | Importação, contagens, checksums e rollback para 2.0 | Ensaio em base descartável | Contagens e checksums batem; rollback testado |
| Disaster recovery | Restauro de backup e continuidade | Restauro em ambiente limpo | Restauro íntegro dentro do RPO/RTO acordado |

Regras transversais:

- Os testes de integração e E2E usam PostgreSQL; SQLite não é aceite como prova.
- O serviço Python não recebe credenciais de base de dados; a IA é sempre
  mediada pelo Laravel, que autentica, autoriza, aplica quotas e audita.
- Um resultado de OCR falhado é um resultado registado, não um teste falhado:
  a linha de base é 34/266 com OCR e 232 falhas por `tesseract` ausente.
- As contagens de documentos nunca são somadas: 58 curados são um subconjunto
  dos 266 registos documentais.

## 2. Ambientes e dados de teste

| Ambiente | Base de dados | Dados | Uso | Restrições |
|---|---|---|---|---|
| Local | PostgreSQL `cda_digital_test` | Fixtures determinísticas e seeds mínimos | Desenvolvimento e testes rápidos | Sem PII real; sem ligação à produção |
| CI | PostgreSQL efémero `cda_digital_test` | Migrações + fixtures | Gates automáticos | Base recriada por execução; sem dados reais |
| Staging | PostgreSQL `cda_digital_staging` | Cópia anonimizada ou fixtures | E2E, performance, UAT | Proibida PII real; cópia de produção só com autorização escrita |
| Produção | PostgreSQL de produção | Dados reais | Apenas smoke tests read-only autorizados | Sem escrita, sem importações, sem seeds |

Regras de dados:

- `members` tem 218 registos profissionais e não é `users`. Os testes criam
  contas de teste explicitamente e atribuem papéis explícitos; nunca geram 218
  contas a partir dos membros.
- As carteiras totalizam 217 valores únicos; o duplicado `011801160313` é
  preservado como dois registos e sinalizado, nunca fundido silenciosamente.
- Os 58 documentos curados são um subconjunto dos 266 registos documentais.
  As fixtures referenciam os mesmos registos; nenhuma asserção soma 58 a 266.
- A linha de base de OCR (34 sucessos, 232 falhas por `tesseract` ausente) é
  reproduzida como estado esperado, não como objectivo de qualidade.
- Em staging, nomes, contactos, números de carteira e conteúdo dos PDFs são
  anonimizados ou substituídos; mantêm-se volumes e formas para testar paginação,
  pesquisa e desempenho.
- Dados de produção em staging exigem autorização escrita, finalidade, prazo de
  eliminação e registo no documento de decisões da UAT.

## 3. Matriz de testes

| Área ou módulo | Nível principal | IDs | Critério de passagem |
|---|---|---|---|
| Identidade e acesso | Integration, E2E, security | `T-AUTH-01`…`T-AUTH-05` | Login, logout, reset e MFA funcionam; negativos não enumeram utilizadores |
| RBAC | Security, integration | `T-RBAC-01`…`T-RBAC-05` | Papéis explícitos; member sem admin; operator não confirma pagamento |
| Members | Integration, E2E | `T-MEM-01`…`T-MEM-04` | 218 membros, 217 carteiras únicas, sem criação automática de contas |
| Documents/OCR | Integration, E2E, security | `T-DOC-01`…`T-DOC-06` | Upload, quarentena, OCR e publicação; 266 registos e 58 curados sem duplicação |
| Quotas | Integration, E2E | `T-QUOTA-01`…`T-QUOTA-03` | Registo e confirmação segregados; sem pagamento online, multas ou suspensões automáticas |
| Requests | Integration, E2E | `T-REQ-01`…`T-REQ-03` | Submissão, transições autorizadas e notificações auditadas |
| Communication | Integration | `T-COM-01`…`T-COM-03` | Envio, opt-out e redacção de PII nos logs |
| AI Gateway | Contract, security, E2E | `T-IA-01`…`T-IA-05` | 6 rotas; fontes permitidas; quotas e auditoria; sem acesso directo à BD |
| Platform | E2E, contract | `T-PLAT-01`…`T-PLAT-03` | 23 páginas, 18 notícias, 8 actividades, 15 pessoas nos órgãos, 19 entradas de cronologia, 3 presidentes |
| Migration | Migration | `T-MIG-01`…`T-MIG-04` | Contagens, checksums e rollback para a 2.0 |
| Transversais | Performance, accessibility, SEO, observability, DR | `T-PERF`, `T-A11Y`, `T-SEC`, `T-SEO`, `T-OBS`, `T-DR` | Limiares da secção 5 e restauro comprovado |

Cobertura de rotas: as 42 rotas (36 admin + 6 IA) têm teste de contrato e, no
mínimo, um E2E de fumo por família. As rotas de escrita exigem teste negativo
de autorização.

## 4. Casos críticos

### 4.1 Autenticação e sessão

| ID | Cenário | Resultado esperado |
|---|---|---|
| `T-AUTH-01` | Login válido, inválido e inexistente | Sessão criada só no válido; mensagens genéricas; audita sucesso e falha |
| `T-AUTH-02` | Logout e revogação de sessão | Sessão e token invalidados; pedido posterior devolve 401; outras sessões conforme política |
| `T-AUTH-03` | Recuperação de palavra-passe | Token de uso único, expira, não revela existência de conta; alteração audita e revoga sessões |
| `T-AUTH-04` | MFA: inscrição, desafio e códigos de recuperação | Código reutilizado é rejeitado; recuperação funciona uma vez; auditoria regista |
| `T-AUTH-05` | Tentativas repetidas e rate-limit | Bloqueio progressivo sem negar serviço a utilizadores legítimos; evento auditado |

### 4.2 RBAC e acessos negativos

| ID | Cenário | Resultado esperado |
|---|---|---|
| `T-RBAC-01` | Membro autenticado tenta `/admin` e API de administração | 403 sem revelar recursos; nenhum menu ou link de admin é exposto |
| `T-RBAC-02` | Operador tenta confirmar pagamento de quota | 403; confirmação exige papel autorizado e distinto de quem registou |
| `T-RBAC-03` | Administrador tenta acções de superadministrador | 403 ou elevação explícita; gestão de papéis e segredos protegida |
| `T-RBAC-04` | Serviço de IA tenta escrever ou ler a base directamente | Sem credenciais de BD; apenas as 6 rotas mediadas pelo Laravel |
| `T-RBAC-05` | Acesso por ID a documento ou membro de outro âmbito | 403/404 sem diferenciação que permita enumerar |

### 4.3 Membros e directório

| ID | Cenário | Resultado esperado |
|---|---|---|
| `T-MEM-01` | Aprovação de membro pendente | Só papel autorizado aprova; estado, autor e data auditados; duplicados sinalizados |
| `T-MEM-02` | Importação dos 218 membros | 218 registos profissionais; contas `users` apenas as explícitas; sem contas automáticas |
| `T-MEM-03` | Carteiras e duplicado `011801160313` | 217 valores únicos; dois registos preservados e sinalizados; sem fusão silenciosa |
| `T-MEM-04` | Directório público e CDA Verify | Só campos aprovados são expostos; decisão de privacidade registada antes do fecho |

### 4.4 Documentos, OCR e publicação

| ID | Cenário | Resultado esperado |
|---|---|---|
| `T-DOC-01` | Upload válido, inválido e malicioso | Ficheiro vai para quarentena; tipo e tamanho validados; sem URL pública antes da publicação |
| `T-DOC-02` | OCR com e sem `tesseract` | Resultado registado por documento; 34 sucessos e 232 falhas reproduzidas; repetição idempotente |
| `T-DOC-03` | Publicação e versionamento | Só papel autorizado publica; versão, autor e data auditados; pesquisa actualizada |
| `T-DOC-04` | 266 PDFs, 266 registos documentais e 58 curados | Contagens exactas; 58 é subconjunto e não é duplicado nem somado; checksums impedem duplicados |
| `T-DOC-05` | Documento restrito em pesquisa pública e IA | Não aparece em listagens, pesquisa ou respostas; CDA Verify só vê o que é público |
| `T-DOC-06` | Retenção e eliminação | Bloqueado até decisão de retenção; nenhum teste destrutivo em staging partilhado |

### 4.5 Quotas

| ID | Cenário | Resultado esperado |
|---|---|---|
| `T-QUOTA-01` | Registo e confirmação de quota | Quem registou não confirma; papéis separados; tentativa indevida devolve 403 e é auditada |
| `T-QUOTA-02` | Transições de estado | Só transições permitidas; sem alteração directa em base; auditoria com antes e depois |
| `T-QUOTA-03` | Funcionalidades fora de âmbito | Gateway de pagamento online, multas automáticas e suspensão automática ausentes ou desactivados |

### 4.6 Requerimentos e comunicação

| ID | Cenário | Resultado esperado |
|---|---|---|
| `T-REQ-01` | Submissão de requerimento com anexo | Validação, autor e estado registados; anexo sujeito às regras documentais |
| `T-REQ-02` | Transições e aprovação | Sem auto-aprovação; papel exigido por transição; auditoria completa |
| `T-REQ-03` | Notificações de requerimento | Destinatários correctos; falha reenviada; sem PII no log |
| `T-COM-01` | Envio e opt-out | Preferências respeitadas; envio registado |
| `T-COM-02` | Redacção de PII | Logs e erros não expõem contactos nem conteúdo sensível |
| `T-COM-03` | Falha e repetição | Repetição idempotente; sem duplicar mensagens |

### 4.7 Gateway de IA

| ID | Cenário | Resultado esperado |
|---|---|---|
| `T-IA-01` | Acesso às 6 rotas de IA | Laravel autentica e autoriza antes da chamada; token de serviço validado |
| `T-IA-02` | Fontes e permissões | A IA recebe apenas fragmentos permitidos ao utilizador; 1031 chunks BM25 filtrados por âmbito |
| `T-IA-03` | Prompt injection em documento e em pergunta | Não altera permissões, não expõe system prompt, não executa ferramentas; saída sanitizada |
| `T-IA-04` | Quotas, rate-limit e auditoria | Cada pedido tem quota, limite e registo; excedente devolve 429 |
| `T-IA-05` | Falha, timeout e citação | Degradação controlada; resposta cita apenas fragmentos recuperados; sem citação inventada |

### 4.8 Plataforma e recuperação

| ID | Cenário | Resultado esperado |
|---|---|---|
| `T-PLAT-01` | Website e conteúdos | 23 páginas, 18 notícias, 8 actividades, 15 pessoas nos órgãos, 19 entradas de cronologia e 3 presidentes renderizam e ligam correctamente |
| `T-PLAT-02` | Contrato das 42 rotas | 36 admin + 6 IA cobertas; erros e códigos estáveis |
| `T-PLAT-03` | Administração Filament | Autorização por recurso; acções auditadas; sem dados de outro módulo |
| `T-DR-01` | Restauro de backup em ambiente limpo | Base e object storage íntegros; checksums conferem; tempo real medido e registado (RPO/RTO pendente) |

## 5. Testes não-funcionais

Os limiares numéricos são propostas para revisão; nenhum é vinculativo até
aprovação na fase 1.

| ID | Dimensão | Métrica e limiar proposto | Método |
|---|---|---|---|
| `T-PERF-01` | Website | p95 de resposta ≤ 400 ms no servidor, com carga de referência | k6 em staging |
| `T-PERF-02` | Administração | Listagens p95 ≤ 800 ms e ≤ 20 consultas por pedido | k6 + registo de consultas |
| `T-PERF-03` | IA | Primeiro token ≤ 3 s e resposta completa ≤ 15 s para perguntas típicas | k6 + traços |
| `T-PERF-04` | Filas | OCR e notificações sem crescimento ilimitado; atraso máximo acordado | Métricas de fila |
| `T-A11Y-01` | Acessibilidade | Zero violações críticas axe em páginas e formulários públicos | axe automatizado |
| `T-A11Y-02` | Acessibilidade | Percursos completos por teclado, foco visível, contraste e mensagens de erro associadas | Revisão manual WCAG 2.2 AA |
| `T-SEC-01` | Segurança | OWASP Top 10 sem achados críticos ou altos por resolver | Revisão + scanners |
| `T-SEC-02` | Segredos | Nenhum segredo em código, histórico, logs ou artefactos | Verificação de segredos no CI |
| `T-SEC-03` | Dependências | Sem vulnerabilidades críticas conhecidas em runtime | Auditoria de dependências |
| `T-SEO-01` | SEO | Títulos, descrições, canónico, sitemap e robots correctos nas 23 páginas | Crawler |
| `T-SEO-02` | SEO | URLs da 2.0 redireccionam sem cadeias nem laços | Teste de redireccionamentos |
| `T-OBS-01` | Observabilidade | Logs estruturados com correlação e auditoria imutável dos actos | Inspecção + testes |
| `T-OBS-02` | Observabilidade | Alertas para falhas de autenticação, atraso de OCR, erros de IA e falha de backup | Simulação de incidentes |
| `T-SEC-04` | Privacidade | Sem PII em logs, staging, fixtures ou respostas de erro | Revisão + testes de redacção |

## 6. CI gates

| Gate | Verificação | Bloqueante |
|---|---|---|
| Lint | Formatação e estilo PHP, JavaScript e Python | Sim |
| Testes | Unitários e de integração contra PostgreSQL `cda_digital_test` | Sim |
| Análise estática | PHPStan/Larastan e análise de tipos do frontend | Sim |
| Contratos | OpenAPI Laravel ↔ Python; 42 rotas | Sim |
| Migrações | `migrate:fresh`, `rollback` e seed em PostgreSQL | Sim |
| Assets | Build de produção com Vite | Sim |
| Segredos | Verificação de segredos no diff e no histórico | Sim |
| Dependências | Auditoria de vulnerabilidades de runtime | Sim para críticas |
| E2E de fumo | Login, admin, documento e IA | Sim em staging |
| Acessibilidade | axe nas páginas públicas principais | Sim para violações críticas |

Exemplo de sequência local (sem dados reais):

```bash
composer install && npm ci
php artisan migrate:fresh --env=testing
php artisan test
npm run build
vendor/bin/phpstan analyse
gitleaks detect --no-git
```

## 7. UAT com a CDA

A UAT decorre em staging com dados anonimizados, guiões escritos e evidência
arquivada. Cada sessão tem facilitador, participante e registo de decisões.
Nenhuma sessão escreve em produção.

| ID | Cenário | Papel | Critério de aceitação | Evidência |
|---|---|---|---|---|
| `UAT-01` | Entrar, sair e recuperar acesso | Operador, administrador | Sessão segura e mensagens claras | Captura + registo |
| `UAT-02` | Aprovar membro e consultar directório | Administrador | Estado correcto e campos privados ocultos | Registo + captura |
| `UAT-03` | Registar e confirmar quota | Operador e papel confirmador | Segregação respeitada; recusa explicada | Registo |
| `UAT-04` | Carregar PDF, ver OCR e publicar | Operador, administrador | Quarentena, resultado e publicação correctos | Registo do documento |
| `UAT-05` | Pesquisar e obter resposta com citação | Membro, operador | Resposta limitada às fontes permitidas | Transcrição |
| `UAT-06` | Privacidade do directório e CDA Verify | Administrador, DPO | Decisão pendente aplicada e visível | Decisão assinada |
| `UAT-07` | Submeter e acompanhar requerimento | Membro, operador | Estado e notificações correctos | Registo |
| `UAT-08` | Rever conteúdos do website | Administrador | 23 páginas e conteúdos acordados | Checklist |
| `UAT-09` | Demonstrar restauro de backup | Administrador técnico | Restauro íntegro e tempo medido | Relatório de restauro |

Registo de decisões:

| ID | Data | Participantes | Decisão | Impacto nos testes | Documento |
|---|---|---|---|---|---|
| `UAT-D-01` | — | — | — | — | — |

## 8. Severidade e critérios de saída

| Severidade | Definição | Exemplos | Efeito |
|---|---|---|---|
| Bloqueante | Perda de dados, fuga de segurança, fluxo crítico impossível sem alternativa | RBAC contornado; restauro falhado | Para a UAT e o lançamento |
| Crítico | Fluxo crítico quebrado ou requisito legal em falta, sem alternativa aceitável | Confirmação de quota sem segregação; OCR publica documento restrito | Corrigir antes do lançamento |
| Maior | Função degradada com alternativa documentada | Notificação atrasada; paginação incorrecta | Corrigir ou aceitar com justificação |
| Menor | Defeito cosmético ou textual | Alinhamento; texto auxiliar | Pode seguir para correcção posterior |

Critérios de saída da fase de testes:

- Zero defeitos bloqueantes e zero críticos em aberto.
- Defeitos maiores corrigidos ou com aceitação formal, responsável e prazo.
- Todos os casos P0/P1 passam; os restantes têm resultado registado.
- Ensaio de migração e rollback para a 2.0 aprovado.
- Restauro de backup demonstrável; RPO/RTO registados mesmo que pendentes.
- UAT com a CDA assinada, com decisões e ressalvas anexadas.

## Critérios de aceitação

| ID | Critério | Verificação |
|---|---|---|
| `CA-01` | Estratégia e níveis definidos e aceites | Secção 1 revista |
| `CA-02` | Ambientes sem PII real e com `cda_digital_test` | Secção 2 e revisão de fixtures |
| `CA-03` | Matriz cobre todos os módulos e as 42 rotas | Secção 3 e relatório de cobertura |
| `CA-04` | Casos críticos têm resultado esperado e evidência | Secção 4 |
| `CA-05` | Não-funcionais com limiares aprovados | Secção 5 |
| `CA-06` | CI bloqueia lint, testes, análise, migrações, assets e segredos | Secção 6 |
| `CA-07` | UAT realizada com papéis e registo de decisões | Secção 7 |
| `CA-08` | Severidade e critérios de saída cumpridos | Secção 8 e relatório final |
| `CA-09` | Rastreabilidade completa para `PUB`/`FUN`/`DAT`/`IA` | Secção 9 |
| `CA-10` | Questões abertas registadas, sem resolução unilateral | Secção 10 |

O documento considera-se aceite quando `CA-01` a `CA-10` estão verificados, a
UAT está assinada e não existem bloqueantes nem críticos. A aprovação deste
documento não autoriza migrations, instalação do Laravel nem alteração de `main`.

## 9. Rastreabilidade

Cada teste deve referenciar identificadores da matriz de migração. A numeração
exacta é confirmada em `00-matriz-migracao.md`; esta tabela fixa as famílias e
os volumes que a cobertura deve provar.

| Área | Testes | PUB | FUN | DAT | IA |
|---|---|---|---|---|---|
| Website e CMS | `T-PLAT-01`, `T-SEO-01`, `T-SEO-02` | 23 páginas, 18 notícias, 8 actividades | Publicação e menus | Conteúdos e cronologia | — |
| Membros e directório | `T-MEM-01`…`T-MEM-04` | Directório e CDA Verify | Aprovação e perfis | 218 membros, 217 carteiras | — |
| Documentos e OCR | `T-DOC-01`…`T-DOC-06` | Documentos públicos | Upload, OCR e publicação | 266 registos, 58 curados | 1031 chunks |
| Quotas | `T-QUOTA-01`…`T-QUOTA-03` | — | Registo e confirmação | Quotas e pagamentos | — |
| Requerimentos | `T-REQ-01`…`T-REQ-03` | — | Submissão e transições | Requerimentos e anexos | — |
| Comunicação | `T-COM-01`…`T-COM-03` | — | Envio e opt-out | Preferências e registos | — |
| IA e gateway | `T-IA-01`…`T-IA-05` | Pesquisa pública | Autorização e quotas | Fontes permitidas | 6 rotas, 1031 chunks |
| Identidade e acesso | `T-AUTH`, `T-RBAC` | — | Papéis explícitos | `users`, papéis e auditoria | — |
| Plataforma | `T-PLAT-02`, `T-PLAT-03` | 23 páginas | 42 rotas: 36 admin + 6 IA | — | 6 rotas |
| Migração | `T-MIG-01`…`T-MIG-04` | Conteúdos migrados | Importação e rollback | Contagens e checksums | Chunks importados |

Regra de fecho: um requisito `PUB`, `FUN`, `DAT` ou `IA` sem teste associado é
uma lacuna registada; não pode ser declarado cumprido por ausência de teste.

## Questões abertas (10)

Nenhuma destas questões é resolvida neste documento. Cada uma bloqueia ou
condiciona os testes indicados.

| ID | Questão | Responsável | Documento | Impacto |
|---|---|---|---|---|
| `Q-01` | Alojamento e domínio definitivos | Infraestrutura | `01-arquitectura.md` | `T-PLAT-02`, `T-SEO-01` |
| `Q-02` | Privacidade do directório e CDA Verify | Jurídico/DPO | `04-seguranca-rbac.md` | `T-MEM-04`, `T-DOC-05`, `UAT-06` |
| `Q-03` | Circuito de denúncias | Jurídico/DPO | `04-seguranca-rbac.md` | `T-COM-01`, `UAT-07` |
| `Q-04` | Autorização para tratamento de OCR | Jurídico/DPO | `05-armazenamento-documental.md` | `T-DOC-02`, `UAT-04` |
| `Q-05` | Retenção documental | Jurídico/DPO | `05-armazenamento-documental.md` | `T-DOC-06` |
| `Q-06` | RPO e RTO | Infraestrutura | `01-arquitectura.md`, `05-armazenamento-documental.md` | `T-DR-01`, `UAT-09` |
| `Q-07` | Formato da carteira | CDA/Produto | `02-modelo-dados.md` | `T-MEM-03`, `UAT-06` |
| `Q-08` | Fonte canónica dos órgãos | CDA/Produto | `02-modelo-dados.md`, `06-plano-migracao-dados.md` | `T-PLAT-01`, `T-MIG-01` |
