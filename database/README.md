# `database/` — Artefak Basis Data

Folder ini berisi artefak pendukung basis data (bukan migration Laravel; migration asli berada di `src/database/migrations`).

**Status:** selesai pada **F2**.

| Berkas | Isi |
| --- | --- |
| `erd.md` | ERD Mermaid 6 tabel domain (PRD 10.2). |
| `schema.sql` | Dump skema: tabel, constraint, dan indeks. |
| `contoh-query.sql` | Query saldo, laporan per kategori, filter, audit, dan antrean verifikasi. |

Tabel domain: `roles`, `users`, `categories`, `transactions`, `transaction_attachments`, `transaction_audit_logs`.

## Regenerasi database lokal

```bash
docker compose exec app php artisan migrate:fresh --seed
```

Saldo data uji harus **Rp 1.250.000** (TC-15). Untuk membuat ulang `schema.sql` dari PostgreSQL:

```bash
docker compose exec -T db pg_dump -U keuangan -d keuangan_himatif --schema-only --no-owner --no-privileges
```
