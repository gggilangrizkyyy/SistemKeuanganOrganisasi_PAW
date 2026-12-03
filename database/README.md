# `database/` — Artefak Basis Data

Folder ini berisi artefak pendukung basis data (bukan migration Laravel; migration asli berada di `src/database/migrations`).

**Status:** disiapkan pada F0, diisi pada **F2**.

Rencana isi:

| Berkas | Isi | Fase |
| --- | --- | --- |
| `erd.md` | ERD Mermaid 6 tabel domain (PRD 10.2) | F2 |
| `schema.sql` | Dump skema hasil migration | F2 |
| `contoh-query.sql` | Query saldo, laporan periode, filter transaksi | F2 |

Tabel domain: `roles`, `users`, `categories`, `transactions`, `transaction_attachments`, `transaction_audit_logs`.
