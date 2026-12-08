# Fase 1 — 05. Armazenamento Documental

> **Estado:** rascunho para revisão.
> **Fase:** 1 — Arquitectura e modelação.
> **Depende:** [`01-arquitectura.md`](01-arquitectura.md),
> [`02-modelo-dados.md`](02-modelo-dados.md),
> [`03-contratos-api.md`](03-contratos-api.md).
> **Regra:** este documento não autoriza instalação Laravel nem alteração de `main`.

## 1. Princípios

- Armazenamento **privado por omissão**: só conteúdo publicado é servido.
- Original **imutável** com SHA-256; versões em `document_versions`; nova versão =
  nova linha, sem overwrite.
- Derivados (texto OCR, miniaturas, chunks) **reconstruíveis**, nunca fonte de verdade.

## 2. Discos e layout de chaves

| Ambiente | Storage | Layout de chaves |
|---|---|---|
| Local | Disco privado | `documents/{document_id}/{version_no}/{file}` |
| Produção | S3-compatível | `documents/{document_id}/{version_no}/{file}` |

Layout **Proposto**; metadados no PostgreSQL; ficheiros fora do Git.

## 3. Upload, quarentena e validação

- Limites, MIME + magic bytes, SHA-256, anti-malware.
- Quarentena **antes** da validação e publicação; estados `draft`, `review`,
  `published`, `archived`, `restricted`.

## 4. Deduplicação

- `document_files.checksum_sha256` **unique** + `storage_key` **unique**;
  11 pares duplicados nos 266; referenciar por checksum, sem duplicar binário.

## 5. Versionamento e publicação

- Publicação via `document_publications`; acesso restrito por
  `document_access_grants`; URL assinada TTL curto + streaming autenticado.

## 6. OCR, filas e IA

- Job de OCR (`tesseract`); estados `pending/running/succeeded/failed`; reprocessamento
  idempotente; 34/266 OCR, 232 falhas por `tesseract` ausente; `document_texts`
  reconstruível por página.
- IA sem acesso directo à BD; indice regenerado; logs minimos; integracao via API
  autenticada com escopo minimo (Laravel como cliente).

## 7. Backups, RPO/RTO, retenção

- RPO/RTO **Proposto**; T-DR-01; PostgreSQL com backup/PITR; storage com snapshot.
- Retenção/eliminacao e legal hold: **Pendente (CDA)**.

## 8. Critérios de aceitação

1. Ficheiro invalido permanece em quarentena; nunca chega a publicacao.
2. Versao original imutavel; correcao cria nova versao com novo checksum.
3. Retenção e restauro dentro dos RPO/RTO propostos.

## 9. Testes e pendencias

- `T-DOC-01..06`, `T-DR-01`; criterios verificaveis; pendencias institucionais.
