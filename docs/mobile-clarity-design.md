# YAKUSA (Yakin Kas Selalu Aman) — Mobile UI Concept "Clarity Green"

**Tipe artefak:** eksplorasi desain mobile (bukan implementasi Blade)  
**Frame:** 390 × 844 px, margin layar 16 px, grid spasi 4 pt  
**Prototype interaktif:** [`mobile-clarity-prototype.html`](./mobile-clarity-prototype.html)  
**Nada visual:** bersih, tenang, terpercaya, hijau lembut, angka saldo sebagai fokus utama.

> Prototype memakai satu set layout dan tipografi. Mode gelap hanya mengganti token warna/permukaan, sesuai permintaan.

---

## 1. Prinsip desain

1. **Angka dulu, dekorasi kemudian.** Saldo memakai Display 32 px SemiBold dan `tabular-nums`; nominal transaksi rata kanan agar mudah dibandingkan.
2. **Satu kartu, satu tugas.** Setiap kartu hanya memuat satu kelompok informasi: saldo, kategori, persetujuan, rekening, atau target dana.
3. **Hijau untuk tindakan, bukan untuk semua hal.** Hijau dipakai pada aksi utama, progres, dan penanda aktif. Status lain tetap punya warna semantik + ikon + label.
4. **Status tidak boleh hanya warna.** Semua chip memakai ikon dan teks: Draft, Menunggu, Disetujui, Ditolak, Terverifikasi.
5. **Aman dilihat siapa pun.** Aksi yang tidak diizinkan disembunyikan, bukan sekadar di-disable. Data yang bersifat sensitif dapat diringkas sesuai peran.

---

## 2. Token warna

### 2.1 Light mode

| Token | Nilai | Pemakaian |
| :--- | :--- | :--- |
| `--bg` | `#F7FAF5` | Kanvas layar (putih dengan tint hijau sangat tipis) |
| `--surface` | `#FFFFFF` | Kartu, header, bottom nav, sheet |
| `--surface-2` | `#F4FAEC` | Segmented control, input, area unggah |
| `--surface-3` | `#E6F4D6` | Track progress, hover lembut |
| `--border` | `#E5E7EB` | Garis kartu dan input |
| `--text` | `#1F2A1A` | Teks utama, saldo, judul |
| `--text-2` | `#6B7280` | Teks sekunder, metadata, caption |
| `--text-3` | `#6B7280` | Label grafik, placeholder (dinaikkan dari #9CA3AF agar AA) |
| `--brand` | `#7DC242` | Progress, grafik, tab aktif |
| `--brand-mid` | `#5E9E2E` | Fokus ring, aksen sekunder |
| `--brand-strong` | `#3F7A1E` | Tombol putih-teks, tautan, outline |
| `--brand-soft` | `#E6F4D6` | Pill aktif, latar ikon kategori |
| `--brand-50` | `#F4FAEC` | Latar bagian dalam kartu |
| `--on-brand` | `#102008` | Teks di atas hijau terang |
| `--success` / `--success-text` | `#4CAF50` / `#2E7D32` | Pemasukan, Terverifikasi, Disetujui |
| `--warning` / `--warning-text` | `#F5B83D` / `#8A5A00` | Menunggu, Waspada, 80–99% |
| `--danger` / `--danger-text` | `#E5533D` / `#B3261E` | Ditolak, pengeluaran, ≥100% |
| `--info` / `--info-text` | `#4DA3E0` / `#1D6FA5` | Informasi, audit, lampiran |

**Aturan kontras penting**

- Putih di atas `primary-700 #3F7A1E` = **5.23:1** (AA normal).
- Putih di atas `primary-600 #5E9E2E` = **3.28:1** — jangan untuk teks normal; hanya untuk elemen besar/non-teks.
- `#102008` di atas `primary-500 #7DC242` = **7.85:1** — aman untuk label tab aktif.
- `#6B7280` di atas putih = **4.83:1** — aman untuk caption 12 px.
- Teks semantik memakai varian `*-text` yang lebih gelap; warna solid hanya untuk ikon/isi non-teks.

### 2.2 Dark mode

| Token | Nilai | Catatan |
| :--- | :--- | :--- |
| `--bg` | `#0E1410` | Hijau-hitam lembut, bukan `#000` |
| `--surface` | `#161D17` | Kartu utama |
| `--surface-2` | `#1B251C` | Input, segmented control |
| `--surface-3` | `#223024` | Track, hover |
| `--border` | `#2A362B` | Garis kartu |
| `--text` | `#EAF2E4` | Teks utama (kontras 14.99:1) |
| `--text-2` | `#A7B3A5` | Teks sekunder (kontras 7.88:1) |
| `--text-3` | `#8A9689` | Placeholder/axis (kontras ≥ 4.7:1 pada surface) |
| `--brand` | `#8FD654` | Aksen utama di gelap |
| `--brand-strong` | `#A7E86B` | Tautan/outline |
| `--brand-soft` | `#1D2E16` | Latar ikon/pill aktif |
| `--on-brand` | `#102008` | Teks di atas hijau terang |
| `--success-text` | `#8FE39A` | Pemasukan di kartu |
| `--warning-text` | `#FFD97A` | Menunggu |
| `--danger-text` | `#FF9A8A` | Ditolak/pengeluaran |
| `--info-text` | `#8FD0FF` | Informasi/audit |

**Perbedaan tombol antar-mode**

- Light: tombol primer `#3F7A1E` + teks putih; tab aktif `#7DC242` + teks `#102008`.
- Dark: tombol primer `#8FD654` + teks `#102008`; tab aktif `#A7E86B` + teks `#102008`.
- Outline memakai `#3F7A1E` (light) / `#A7E86B` (dark), tebal 1.5 px.

### 2.3 CSS variable inti

```css
:root {
  --bg: #F7FAF5;         --surface: #FFFFFF;
  --surface-2: #F4FAEC;  --surface-3: #E6F4D6;
  --border: #E5E7EB;     --text: #1F2A1A;
  --text-2: #6B7280;     --text-3: #6B7280;
  --brand: #7DC242;      --brand-mid: #5E9E2E;
  --brand-strong: #3F7A1E; --brand-soft: #E6F4D6;
  --on-brand: #102008;
  --btn-primary-bg: #3F7A1E; --btn-primary-text: #FFFFFF;
  --success-text: #2E7D32; --warning-text: #8A5A00;
  --danger-text: #B3261E; --info-text: #1D6FA5;
  --shadow: 0 2px 8px rgba(0, 0, 0, .06);
}

[data-theme="dark"] {
  --bg: #0E1410;         --surface: #161D17;
  --surface-2: #1B251C;  --surface-3: #223024;
  --border: #2A362B;     --text: #EAF2E4;
  --text-2: #A7B3A5;     --text-3: #8A9689;
  --brand: #8FD654;      --brand-mid: #7DC242;
  --brand-strong: #A7E86B; --brand-soft: #1D2E16;
  --on-brand: #102008;
  --btn-primary-bg: #8FD654; --btn-primary-text: #102008;
  --success-text: #8FE39A; --warning-text: #FFD97A;
  --danger-text: #FF9A8A; --info-text: #8FD0FF;
  --shadow: 0 2px 10px rgba(0, 0, 0, .35);
}
```

---

## 3. Tipografi

**Font:** Poppins (400, 500, 600, 700). Fallback: `Plus Jakarta Sans, Inter, system-ui, sans-serif`.

| Peran | Ukuran / line-height | Berat | Pemakaian |
| :--- | :--- | :--- | :--- |
| Display | 32 / 36 px | 600 | Saldo utama, total saldo akun |
| H1 | 20 / 28 px | 600 | Judul layar |
| H2 | 16 / 24 px | 600 | Judul kartu/section |
| Body | 14 / 22 px | 400–500 | Isi, nama transaksi |
| Caption | 12 / 18 px | 400–500 | Metadata, helper, error |
| Label | 12 / 16 px | 500 | Label field, label grafik |
| Tab | 10.5 / 13 px | 500–600 | Bottom nav |

Semua nominal memakai:

```css
font-variant-numeric: tabular-nums;
letter-spacing: -0.02em;
```

Format Rupiah: `Rp 8.018.000` (tanpa desimal, pemisah ribuan titik). Nilai panjang seperti `Rp 12.480.000` dan `Rp 41.200.000` sengaja dipakai untuk menguji layout.

---

## 4. Spasi, radius, elevasi, ikon

| Token | Nilai |
| :--- | :--- |
| Spasi | 4, 8, 12, 16, 24, 32 px |
| Margin layar | 16 px kiri/kanan |
| Jarak antar kartu | 16 px |
| Radius kartu | 16 px |
| Radius input | 12 px |
| Radius pill | 999 px |
| Tinggi tombol | 48 px |
| Tinggi input | 48 px |
| Target sentuh | minimal 44 × 44 px |
| Bayangan kartu | `0 2px 8px rgba(0,0,0,.06)` |
| Bayangan sheet | `0 -12px 40px rgba(0,0,0,.18)` |
| Ikon | Lucide/Phosphor outline, 1.5–1.8 px, 18–24 px |

---

## 5. Komponen

### Header
- Tinggi 56 px; kiri logo 34 × 34 (radius 11) + nama aplikasi 14 px/600 + subjudul 10.5 px.
- Kanan dua icon button 44 × 44 (notifikasi, pengaturan), radius 14, border `--border`.
- Notifikasi memakai dot merah + `aria-label="Notifikasi, 3 belum dibaca"`.

### Segmented control
- Tinggi 44 px, padding 4 px, track `--surface-2`, pill aktif memakai `--tab-active-bg`.
- Opsi: Hari / Minggu / Bulan / Tahun. Tab aktif memakai teks gelap `#102008` agar kontras AA.

### Chip status
Tinggi 24 px, radius 999, ikon 11 px + label 12 px/600.

| Status | Latar | Teks | Ikon |
| :--- | :--- | :--- | :--- |
| Draft | `#F3F4F6` | `#4B5563` | `file-edit` |
| Menunggu | `#FFF7E0` | `#8A5A00` | `clock` |
| Disetujui | `#E8F5E9` | `#2E7D32` | `circle-check` |
| Ditolak | `#FDECEA` | `#B3261E` | `x` |
| Terverifikasi | `#E6F4D6` | `#3F7A1E` | `shield-check` |

### Kartu saldo
- Kartu putih radius 16, padding 16.
- Label "Saldo Kas" 12 px uppercase; angka 32 px/600; ikon mata 44 × 44 di kanan.
- Chip tren memakai ikon `trending-up` + `+12,4%` + caption “vs bulan lalu”.
- Area chart tinggi 92 px, gradien hijau dari `rgba(125,194,66,.34)` ke transparan, garis `--brand`, titik terakhir diberi ring.
- Area chart diberi `role="img"` dan `aria-label` ringkasan, mis. “Arus kas naik dari Rp 5,2 juta ke Rp 8,0 juta pada November”.

### Progress bar
- Tinggi 7 px, radius 999, track `--surface-3`.
- Warna: hijau `<80%`, kuning `80–99%`, merah `≥100%`.
- Nilai persentase selalu ditulis di kanan; progress bukan satu-satunya pembawa makna.

### Donut chart
- Maksimal 5 segmen + “Lainnya”; diameter 132 px, lubang 56 px.
- Legenda: dot 8 px, nama 12 px, persentase rata kanan 12 px/600.
- Segmen memakai 4 turunan hijau + amber untuk “Lainnya” agar mudah dibedakan.
- `aria-label` menyebut total dan lima persentase.

### Gauge serapan
- Setengah lingkaran 200 × 112 px, stroke 14 px, ujung membulat.
- `stroke-dasharray` dianimasikan dari 0 ke nilai target (900–1100 ms).
- Badge: Sehat (hijau), Waspada (kuning), Kritis (merah), selalu disertai ikon.
- Contoh: 82% → `Waspada`, “Rp 41,2 jt dari Rp 50 jt”.

### Bottom navigation
- Tinggi 68 px, 5 tab: Beranda, Laporan, Anggaran, Persetujuan, Akun.
- Ikon 21 px, label 10.5 px; tab aktif memakai pill `--brand-soft` + ikon/label `--brand-strong` + `aria-current="page"`.
- Target sentuh tiap tab minimal 44 × 52 px.

### Tombol
- Primer: pill 48 px, `--btn-primary-bg`, teks `--btn-primary-text`, ikon 18 px.
- Sekunder: outline 1.5 px hijau, latar transparan.
- Tolak: outline merah, bukan filled besar, agar tidak terasa destruktif.
- Semua tombol memiliki state `:focus-visible` ring 2 px `--brand-mid` + offset 2 px.

### Input
- Tinggi 48 px, radius 12, border 1.5 px.
- Nominal memakai awalan “Rp” dan angka 24 px/600, pemisah ribuan otomatis saat mengetik.
- Error: border `--danger`, ring `--danger-soft`, teks error 12 px dengan ikon `alert-circle` di bawah field.
- Upload nota: area dashed radius 14, ikon kamera/upload, helper “JPG/PNG · maks. 5 MB”.

### Bottom sheet konfirmasi
- Muncul dari bawah, radius 24 px atas, handle 40 × 4 px.
- Dipakai untuk Setujui/Tolak, hapus, dan aksi penting lain.
- Isi: ikon status, judul, ringkasan nominal/tujuan, tombol primer, tombol batal.
- Backdrop `rgba(15,20,13,.42)` + blur 2 px.

### Skeleton & empty state
- Skeleton: blok radius 8 px, shimmer 1.4 s, hanya untuk area yang benar-benar menunggu data.
- Empty state: ikon outline 48 px di lingkaran `--brand-50`, judul 16 px, caption 12 px, satu aksi opsional.
- Contoh empty state: “Belum ada pengajuan ditolak” + “Pengajuan yang ditolak akan muncul di sini.”

---

## 6. Layar

### 6.1 Beranda

Urutan:

1. Status bar + header aplikasi.
2. Segmented periode: **Bulan** aktif.
3. Kartu saldo: `Rp 8.018.000`, ikon mata, chip `+12,4%`, area chart 30 hari.
4. Dua kartu kecil: Total Pemasukan `Rp 3.250.000` (hijau, 3 transaksi) dan Total Pengeluaran `Rp 1.925.000` (merah, 7 transaksi).
5. “Pengeluaran per Kategori” + tautan “Lihat semua”; tiga baris: Konsumsi 40%, Perlengkapan 26%, Transportasi 18%.
6. “Transaksi Terbaru” + tautan; tiga transaksi:
   - Seminar Nasional — Acara · 24 Nov — `-Rp 1.250.000` — **Menunggu**
   - Sponsorship Media Partner — Humas · 23 Nov — `+Rp 2.000.000` — **Terverifikasi**
   - ATK Sekretariat — Perlengkapan · 22 Nov — `-Rp 185.000` — **Disetujui**
7. Action bar lengket: `+ Catat Transaksi` (primer, hanya Bendahara) dan `Ajukan Dana` (outline, Bendahara/Ketua Divisi).
8. Bottom nav; tab **Beranda** aktif.

### 6.2 Laporan

Urutan:

1. Header “Laporan” + notifikasi/pengaturan.
2. Chip periode horizontal; **Bulan** aktif.
3. Kartu donut “Pengeluaran per Divisi” 34% Acara, 24% Humas, 18% Perlengkapan, 14% Konsumsi, 10% Lainnya; total `Rp 8,02 jt`.
4. Kartu bar chart “Transaksi per Hari” 7 batang (Sen–Min), hari tertinggi disorot.
5. Kartu gauge “Serapan Anggaran” 82% → badge **Waspada**, `Rp 41,2 jt dari Rp 50 jt`, sisa `Rp 8,8 jt`.
6. Tombol outline full-width “Ekspor Laporan (PDF/Excel)”—hanya Bendahara/Ketua.
7. Bottom nav; tab **Laporan** aktif.

### 6.3 Anggaran

Urutan:

1. Header “Anggaran”.
2. Kartu hero: ring progres total 68%, total `Rp 60.000.000`, terpakai `Rp 41.200.000`, sisa `Rp 18.800.000`.
3. Dua kartu kecil: “Proker aktif 6” dan “Perlu perhatian 1”.
4. “Anggaran per Proker”:
   - Seminar Nasional — Acara — `Rp 12.300.000 / Rp 15.000.000` — 82% — Waspada.
   - Bakti Sosial — Sosial — `Rp 5.400.000 / Rp 10.000.000` — 54% — Sehat.
   - PKKMB 2026 — Acara — `Rp 18.000.000 / Rp 18.000.000` — 100% — Kritis.
   - Pelatihan Desain — Media — `Rp 2.500.000 / Rp 5.000.000` — 50% — Sehat.
5. “Target Pendanaan Proker”:
   - Seminar Nasional: terkumpul `Rp 8.500.000` dari `Rp 12.000.000` (71%).
   - Bakti Sosial: terkumpul `Rp 4.200.000` dari `Rp 6.000.000` (70%).
6. Tombol outline `+ Tambah Anggaran` (Bendahara/Ketua).
7. Bottom nav; tab **Anggaran** aktif.

### 6.4 Persetujuan

Urutan:

1. Header "Persetujuan" + indikator 2 menunggu.
2. Segmented 3 tab: **Menunggu 2**, Disetujui, Ditolak.
3. Kartu pengajuan:
   - Avatar inisial `DP`, nama Dimas Pratama, peran “Ketua Divisi Acara”, tanggal 24 Nov 2026.
   - Tujuan “Dana Operasional Seminar Nasional”.
   - Nominal `Rp 4.750.000`; caption “Diajukan 2 hari lalu”.
   - Lampiran “2 lampiran · Proposal & RAB”.
   - Kolom komentar “Tulis catatan persetujuan…”.
   - Tombol **Setujui** (primer) + **Tolak** (outline merah) untuk Bendahara/Ketua.
   - Untuk peran lain, tombol diganti banner “Mode lihat saja — Anda tidak memiliki hak persetujuan.”
4. Kartu kedua: Reimbursement Konsumsi Rapat — Sari Wulandari — `Rp 685.000` — 1 lampiran.
5. Tab **Disetujui** menampilkan kartu riwayat; tab **Ditolak** menampilkan empty state.
6. Bottom nav; tab **Persetujuan** aktif.

### 6.5 Akun & Kas

Urutan:

1. Header “Akun & Kas” + chip peran “Bendahara”.
2. Kartu total saldo semua kas `Rp 12.480.000`, caption “3 rekening aktif”, ikon mata.
3. Daftar rekening:
   - Bank BCA — Kas Operasional · •••• 4821 — `Rp 6.250.000`.
   - DANA — Kas Digital · •••• 0912 — `Rp 2.768.000`.
   - Kas Tunai — Dipegang Bendahara — `Rp 3.462.000`.
4. Tombol outline `+ Tambah Rekening` (Bendahara).
5. Menu:
   - Anggota & Peran — “24 anggota · 4 peran”.
   - Log Aktivitas — “Audit trail lengkap” + badge “Baru”.
   - Pengaturan — “Tema, notifikasi, keamanan”.
6. Bottom nav; tab **Akun** aktif.

### 6.6 Form Catat Transaksi

Urutan:

1. Header modal: back 44 × 44, judul “Catat Transaksi”, ikon bantuan.
2. Segmented 2 opsi: Pemasukan / **Pengeluaran**.
3. Nominal: awalan “Rp”, nilai `1.250.000`, input 24 px/600, helper format ribuan.
4. Kategori: field select; contoh state error merah “Kategori wajib dipilih.”
5. Divisi/Proker: “Divisi Acara — Seminar Nasional”.
6. Tanggal: “24 Nov 2026” + ikon kalender.
7. Upload foto nota: dashed area, ikon kamera, helper format/ukuran.
8. Catatan: textarea 3 baris, counter 0/200.
9. Banner info: “Setelah disimpan, transaksi masuk ke alur persetujuan dan tercatat di audit log.”
10. Save bar lengket: **Simpan Transaksi** full-width 48 px.
11. Tanpa bottom nav karena ini alur modal.

---

## 7. Peran dan visibilitas aksi

Contoh ambang persetujuan: Bendahara dapat menyetujui sampai `Rp 5.000.000`; di atas itu diteruskan ke Ketua.

| Aksi | Ketua | Bendahara | Ketua Divisi | Anggota | Auditor/Pembina |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Lihat semua transaksi | ✓ | ✓ | divisi sendiri | ringkasan | ✓ |
| Catat transaksi | — | ✓ | — | — | — |
| Ajukan dana | — | ✓ | ✓ | — | — |
| Setujui/tolak | ✓ nominal besar | ✓ ≤ 5 jt | — | — | — |
| Tambah/ubah anggaran | ✓ | ✓ | — | — | — |
| Kelola rekening | — | ✓ | — | — | — |
| Ekspor laporan | ✓ | ✓ | — | — | — |
| Log aktivitas/audit | ✓ | ✓ | — | — | ✓ |

Implementasi UI:
- Elemen dengan `[data-allow]` disembunyikan jika peran tidak berhak.
- Aksi yang tidak diizinkan tidak ditampilkan sebagai tombol disabled, kecuali konteks membutuhkan penjelasan.
- Peran ditampilkan sebagai chip kecil di header atau kartu profil agar pengguna tahu mengapa aksi tertentu tidak muncul.
- Data nominal yang tidak boleh dilihat (mis. Anggota) dapat diringkas menjadi rentang atau disembunyikan, dengan caption “Ringkasan untuk anggota”.

---

## 8. Interaksi, motion, dan aksesibilitas

- Transisi 200–250 ms, easing `cubic-bezier(.2,.7,.2,1)`; progress/gauge masuk 900–1100 ms sekali saat layar pertama tampil.
- Ikon mata men-toggle saldo menjadi `••••••` tanpa mengubah layout; `aria-pressed` dan label berubah.
- Setujui/Tolak membuka bottom sheet konfirmasi, bukan aksi langsung.
- Tab Persetujuan dapat berganti tanpa reload; tab Ditolak memakai empty state.
- Skeleton hanya untuk kartu yang datanya belum siap; jangan menampilkan angka palsu.
- Target sentuh minimal 44 × 44 px; jarak antar aksi minimal 8 px.
- Fokus keyboard terlihat: ring 2 px `--brand-mid` + offset 2 px.
- Status selalu punya ikon + label; jangan mengandalkan warna saja.
- Grafik diberi ringkasan teks/`aria-label`; legenda tetap tersedia sebagai teks.
- Hormati `prefers-reduced-motion`: matikan shimmer/gauge/progress animation.
- Kontras teks minimal 4.5:1; teks besar minimal 3:1; token `*-text` sudah dipilih untuk ini.
- Nominal memakai `Intl.NumberFormat('id-ID')` dan `font-variant-numeric: tabular-nums`.

---

## 9. Data contoh

- Organisasi: HIMATIF
- Pengguna: Rina Fiktif — Bendahara
- Saldo kas: `Rp 8.018.000`
- Pemasukan bulan ini: `Rp 3.250.000`
- Pengeluaran bulan ini: `Rp 1.925.000`
- Total anggaran: `Rp 60.000.000`; terpakai `Rp 41.200.000` (68%)
- Proker: Seminar Nasional, Bakti Sosial, PKKMB 2026, Pelatihan Desain
- Divisi: Acara, Humas, Perlengkapan, Konsumsi, Media, Sosial
- Transaksi: Seminar Nasional `Rp 1.250.000`, Sponsorship `Rp 2.000.000`, ATK `Rp 185.000`
- Rekening: BCA `Rp 6.250.000`, DANA `Rp 2.768.000`, Kas Tunai `Rp 3.462.000`

---

## 10. Catatan handoff

Prototype HTML memakai CSS variable yang sama dengan tabel di atas. Untuk implementasi:

1. Pindahkan token ke `:root` dan `[data-bs-theme="dark"]` (Bootstrap 5.3) atau `[data-theme="dark"]`.
2. Ganti ikon Lucide CDN dengan Bootstrap Icons jika mengikuti stack yang sudah ada, atau pertahankan Lucide.
3. Gunakan `font-variant-numeric: tabular-nums` pada semua kelas nominal.
4. Validasi ulang kontras setelah mengganti font/ikon.
5. Pastikan komponen setuju/tolak memanggil policy Laravel dan menulis audit log, bukan hanya menyembunyikan tombol di UI.
6. Prototype memuat Poppins dari Google Fonts dan Lucide dari CDN; untuk demo offline, ganti dengan aset lokal.
