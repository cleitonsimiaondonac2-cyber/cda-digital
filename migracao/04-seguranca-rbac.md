# Fase 1 — 04. Segurança, RBAC e Auditoria

> **Estado:** rascunho para revisão.
> **Fase:** 1 — Arquitectura e modelação.
> **Depende:** [`01-arquitectura.md`](01-arquitectura.md),
> [`02-modelo-dados.md`](02-modelo-dados.md),
> [`03-contratos-api.md`](03-contratos-api.md).
> **Regra:** este documento não autoriza instalação Laravel nem alteração de `main`.

## 1. Âmbito, actores e fronteiras

| Plano | Papéis | Autenticação | Autorização |
|---|---|---|---|
| Público | Visitante | Não | Apenas conteúdo publicado |
| Membro | Membro com conta | Sessão | Próprios dados, quotas e requerimentos |
| Operador | Funcionário | Sessão + papel | Tarefas operacionais limitadas |
| Administrador | Gestor de domínio | Sessão + MFA | Gestão do domínio, sem configuração crítica |
| Superadministrador | Responsável técnico | Sessão + MFA | Configuração, permissões e operações sensíveis |

Membro ≠ utilizador: `users.member_id` é único e nullable; papéis vêm de
`roles`/`permission_role`, nunca do registo de membro. Operador não é
administrador por omissão.

## 2. Modelo de ameaça resumido

| Ameaça | Vetor | Resposta no documento |
|---|---|---|
| Identidade | Phishing, credenciais partilhadas, força bruta | Rate-limit, lockout, MFA, reset |
| Sessão | Roubo ou reuso | Sessões BD, revogação, timeouts |
| Autorização | Escalada de membro a admin | Policies por papel/permissão |
| PII | Directório, logs, erros | Minimização, mascarado, logs sem PII |
| Upload | Malware, MIME falso, DoS | Quarentena, magic bytes, limites, SHA-256 |
| Admin | Acesso a `/admin` | Filament, policies, MFA |
| IA | Prompt injection, acesso indevido | Gateway, escopo mínimo, sem BD |

## 3. Autenticação

- Registo com prova de identidade **que não usa a lista pública de carteiras**:
  **Pendente (CDA)**; estados `pending` -> verificação manual -> aprovação.
- Login com rate-limit e lockout progressivo; reset single-use com expiração;
  mensagens genéricas (não enumeram utilizadores).
- Sessões em BD: cookie `HttpOnly`, `Secure`, `SameSite=Lax`; regeneração pós-login,
  revogação no logout, timeouts configuráveis.
- MFA TOTP **obrigatório para operador+**: **Proposto**; recovery codes; troca de
  password com revogação de sessões (force reset).

## 4. RBAC

| Papel | Módulos | Permissões |
|---|---|---|
| membro | Website, quotas, requisições | Próprios recursos, quotas IA |
| operador | Documents, Members, Quotas | Upload, OCR, publicação; quotas `registar` |
| administrador | CMS, Members, Documents, Quotas | Gestão, confirmações |
| superadministrador | Identity, Platform, segurança | Permissões, segredos, auditoria |

- Permissões atómicas por módulo/recursos (`permissions`, `permission_role`);
  policies no Laravel; separação de funções em quotas (`registar` != `confirmar`;
  `recorded_by <> confirmed_by`).
- Documentos restritos: estado `restricted` + `document_access_grants`; acesso por
  ID -> `403`/`404`, sem enumeração.

## 5. Auditoria

- Eventos mínimos: autenticação, login falho, reset, MFA, aprovação, publicação,
  pagamento/quota, acesso a documento restrito, alteração de permissões.
- Campos: `subject_type`, `subject_id`, `actor_id`, `action`, `before`/`after`, `created_at`.
- Append-only; consulta restrita; retenção **Proposto** (definida em `05`).

## 6. Browser security

- HTTPS obrigatório, HSTS; CSP com `nonce` + `frame-ancestors 'self'`;
  `Referrer-Policy`, `Permissions-Policy`; cookies `Secure`/`HttpOnly`/`SameSite`;
  CSRF; CORS restrito.

## 7. PII / privacidade

- Minimização; directório mascarado; CDA Verify **Pendente** de regras; logs sem PII;
  base legal **Pendente (CDA)**.

## 8. Segredos e ambientes

- Segredos via `ocvault`; rotação; `APP_DEBUG=false` em produção; nada no browser/Git.

## 9. Checklist de testes T-AUTH / T-RBAC / T-SEC

| ID | Critério verificável |
|---|---|
| `T-AUTH-01` | Login válido/inválido; mensagens genéricas; auditoria |
| `T-AUTH-02` | Logout/revogação; reset single-use; MFA/recovery |
| `T-AUTH-03` | Rate-limit/lockout; sessões expiradas |
| `T-RBAC-01` | Membro sem acesso a `/admin`; operador não confirma |
| `T-RBAC-02` | Admin não eleva para superadmin sem MFA |
| `T-RBAC-03` | Documento restrito: `403`/`404`, sem enumeração |
| `T-SEC-01` | OWASP sem achados críticos/altos; `T-SEC-02` segredos; `T-SEC-03` dependências; `T-SEC-04` PII em logs |

Critério: negativos devolvem 401/403/404 sem fuga de informação.
