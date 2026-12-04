-- ==========================================================
-- Contoh query untuk Kas HIMATIF
-- ==========================================================

-- 1. Saldo organisasi (hanya transaksi terverifikasi yang tidak di-soft-delete)
SELECT SUM(CASE WHEN type = 'pemasukan' THEN amount ELSE 0 END) -
       SUM(CASE WHEN type = 'pengeluaran' THEN amount ELSE 0 END) AS saldo
FROM transactions
WHERE status = 'terverifikasi' AND deleted_at IS NULL;

-- 2. Laporan per kategori (income/expense breakdown)
SELECT c.name AS kategori,
       c.type,
       SUM(t.amount) AS total
FROM transactions t
JOIN categories c ON t.category_id = c.id
WHERE t.status = 'terverifikasi' AND t.deleted_at IS NULL
GROUP BY c.name, c.type
ORDER BY c.type, c.name;

-- 3. Filter transaksi berdasarkan rentang tanggal
SELECT * FROM transactions
WHERE transaction_date BETWEEN '2026-10-01' AND '2026-10-31'
ORDER BY transaction_date, id;

-- 4. Riwayat audit satu transaksi
SELECT * FROM transaction_audit_logs
WHERE transaction_id = 1
ORDER BY created_at;

-- 5. Transaksi yang menunggu verifikasi (untuk halaman verifikasi Ketua/Pengawas)
SELECT * FROM transactions
WHERE status = 'menunggu_verifikasi' AND deleted_at IS NULL
ORDER BY transaction_date, id;

-- 6. Daftar kategori yang aktif (untuk dropdown form transaksi)
SELECT * FROM categories WHERE is_active = true ORDER BY type, name;
```