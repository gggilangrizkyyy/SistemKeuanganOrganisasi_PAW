# Design System UI — Sistem Keuangan Organisasi (HIMATIF)

**Proyek:** Tugas Besar Pengembangan Aplikasi Web  
**Organisasi:** HIMATIF  
**Stack Front-end:** Laravel Blade + Bootstrap 5.3+ + Chart.js 4.x + Bootstrap Icons  
**Pendekatan Visual:** Bersih, tenang, terpercaya dengan hijau lembut (*Clarity Green*)<br>
**Dukungan Tema:** Mode Terang (*Light*) & Mode Gelap (*Dark*) otomatis mengikuti sistem perangkat (`prefers-color-scheme`) disertai tombol *toggle* manual (`Terang / Gelap / Sistem`).

---

## 1. Filosofi Desain & Arah Visual

Aplikasi pencatatan keuangan sering kali terasa kaku dan mengintimidasi. Untuk lingkungan organisasi mahasiswa (HIMATIF), antarmuka dirancang agar terasa **tenang, ramah, dan mudah dipindai** tanpa mengorbankan ketegasan hierarki data finansial:

1. **Kejelasan di Atas Dekorasi:** Nominal uang, status verifikasi, dan peringatan saldo negatif harus langsung terbaca dalam hitungan detik.
2. **Kesegaran Organik:** Menggunakan latar belakang *off-white* dengan tint hijau sangat lembut pada mode terang dan *green-black* pada mode gelap (menghindari hitam pekat `#000000` atau putih menyilaukan `#FFFFFF` pada area kanvas utama).
3. **Keterbacaan Angka (*Tabular Figures*):** Seluruh angka nominal dan tanggal wajib menggunakan `font-variant-numeric: tabular-nums` agar kolom angka sejajar rapi secara vertikal pada tabel maupun kartu ringkasan.

---

## 2. Sistem Warna & Token Desain (CSS Variables)

Seluruh warna didefinisikan menggunakan CSS Custom Properties yang terintegrasi dengan atribut `data-bs-theme="light|dark"` milik Bootstrap 5.3.

### 2.1 Palet Warna Utama & Semantik

| Token | Peran | Mode Terang (`light`) | Mode Gelap (`dark`) | Keterangan Penggunaan |
| :--- | :--- | :--- | :--- | :--- |
| `--bs-primary` | Aksen utama, merek | `#5E9E2E` *(primary-600)* | `#8FD654` *(primary-500 versi gelap)* | Garis aksen, latar ikon, grafik; teks memakai `--app-primary-text` |
| `--bs-primary-rgb` | Nilai RGB Primary | `94, 158, 46` | `143, 214, 84` | Utilitas transparansi Bootstrap |
| `--bs-secondary` | Aksi sekunder, tombol batal | `#6B7280` *(Slate Gray)* | `#A7B3A5` *(Muted Sage)* | Tombol kembali, filter sekunder |
| `--bs-success` | Pemasukan, status **Terverifikasi** | `#4CAF50` *(Fresh Green)* | `#4CAF50` | Latar/ikon; teks memakai `--app-success-text` |
| `--bs-danger` | Pengeluaran, status **Ditolak**, saldo negatif | `#E5533D` *(Soft Coral)* | `#E5533D` | Latar/ikon; teks memakai `--app-danger-text` |
| `--bs-warning` | Status **Menunggu Verifikasi**, peringatan | `#F5B83D` *(Warm Amber)* | `#F5B83D` | Latar/ikon; teks memakai `--app-warning-text` |
| `--bs-info` | Informasi sistem, catatan audit | `#4DA3E0` *(Sky Blue)* | `#4DA3E0` | Latar/ikon; teks memakai `--app-info-text` |

> Warna solid di atas dipakai untuk latar, ikon, garis, dan grafik. Teks kecil selalu memakai turunan `--app-*-text` yang lebih gelap (mode terang) atau lebih terang (mode gelap) agar memenuhi WCAG AA.

### 2.2 Warna Permukaan (*Surface*) & Teks

| Token | Peran | Mode Terang (`light`) | Mode Gelap (`dark`) |
| :--- | :--- | :--- | :--- |
| `--bs-body-bg` | Latar belakang kanvas halaman | `#F7FAF5` *(Green Mist)* | `#0E1410` *(Deep Forest Black)* |
| `--app-surface-card` | Latar belakang *Card*, Tabel, Modal | `#FFFFFF` *(Pure Crisp White)* | `#161D17` *(Elevated Forest Slate)* |
| `--app-surface-subtle` | Header tabel, input *disabled*, area unggah | `#F4FAEC` *(primary-50)* | `#1B251C` *(Deep Moss)* |
| `--bs-body-color` | Teks utama | `#1F2A1A` *(Forest Ink)* | `#EAF2E4` *(Soft Sage White)* |
| `--bs-secondary-color` | Teks sekunder, label bantuan, metadata | `#6B7280` *(Slate Gray)* | `#A7B3A5` *(Muted Sage)* |
| `--bs-border-color` | Garis pemisah tabel, tepi kartu & input | `#E5E7EB` *(Cool Border)* | `#2A362B` *(Forest Border)* |

### 2.3 Implementasi CSS Token & Pengelolaan Tema

```css
:root,
[data-bs-theme="light"] {
  --bs-primary: #5e9e2e;          /* aksen non-teks */
  --bs-primary-rgb: 94, 158, 46;
  --bs-secondary: #6b7280;
  --bs-secondary-rgb: 107, 114, 128;
  --bs-success: #4caf50;
  --bs-success-rgb: 76, 175, 80;
  --bs-danger: #e5533d;
  --bs-danger-rgb: 229, 83, 61;
  --bs-warning: #f5b83d;
  --bs-warning-rgb: 245, 184, 61;
  --bs-info: #4da3e0;
  --bs-info-rgb: 77, 163, 224;
  --bs-body-bg: #f7faf5;
  --bs-body-color: #1f2a1a;
  --bs-secondary-color: #6b7280;
  --bs-border-color: #e5e7eb;
  --bs-tertiary-bg: #f4faec;
  --app-surface-card: #ffffff;
  --app-surface-subtle: #f4faec;
  --app-primary-text: #3f7a1e;
  --app-success-text: #2b7530;
  --app-danger-text: #b3261e;
  --app-warning-text: #8a5a00;
  --app-info-text: #1d6fa5;
  --app-btn-primary-bg: #3f7a1e;
  --app-btn-primary-hover-bg: #356818;
  --app-btn-primary-text: #ffffff;
  --app-shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.06);
}

[data-bs-theme="dark"] {
  --bs-primary: #8fd654;
  --bs-primary-rgb: 143, 214, 84;
  --bs-secondary: #a7b3a5;
  --bs-secondary-rgb: 167, 179, 165;
  --bs-success: #4caf50;
  --bs-success-rgb: 76, 175, 80;
  --bs-danger: #e5533d;
  --bs-danger-rgb: 229, 83, 61;
  --bs-warning: #f5b83d;
  --bs-warning-rgb: 245, 184, 61;
  --bs-info: #4da3e0;
  --bs-info-rgb: 77, 163, 224;
  --bs-body-bg: #0e1410;
  --bs-body-color: #eaf2e4;
  --bs-secondary-color: #a7b3a5;
  --bs-border-color: #2a362b;
  --bs-tertiary-bg: #1b251c;
  --app-surface-card: #161d17;
  --app-surface-subtle: #1b251c;
  --app-primary-text: #a7e86b;
  --app-success-text: #8fe39a;
  --app-danger-text: #ff9a8a;
  --app-warning-text: #ffd97a;
  --app-info-text: #8fd0ff;
  --app-btn-primary-bg: #8fd654;
  --app-btn-primary-hover-bg: #a7e86b;
  --app-btn-primary-text: #102008;
  --app-shadow-sm: 0 2px 10px rgba(0, 0, 0, 0.35);
}
```

> **Catatan kontras (F13):** tombol berteks putih memakai `primary-700 #3F7A1E` (5.23:1). Aksen non-teks memakai `primary-600/500`; teks di atas hijau terang memakai `#102008` (7.85:1 di atas `#7DC242`). Warna semantik solid dipakai untuk latar/ikon, sedangkan teks memakai varian `--app-*-text` yang lebih gelap di mode terang dan lebih terang di mode gelap. Teks sukses mode terang memakai `#2B7530` — sedikit lebih gelap dari `#2E7D32` — agar tetap ≥ 4.5:1 di atas tint hijau 15% yang dipakai badge. Mode gelap memakai teks gelap `#102008` pada tombol/badge terang agar tetap terbaca.

#### Mekanisme Deteksi & Toggle Tema (`app-theme.js`)
1. **Default Otomatis:** Saat pertama kali dibuka (`localStorage.getItem('theme')` bernilai `null` atau `'auto'`), sistem membaca `window.matchMedia('(prefers-color-scheme: dark)')` dan menyetel `data-bs-theme` secara otomatis.
2. **Anti-Flicker:** Skrip inisialisasi diletakkan inline di dalam `<head>` layout utama Blade sebelum pemuatan CSS selesai agar tidak terjadi kilatan putih (*FOUC*) saat pengguna memakai mode gelap.
3. **Live Listener:** Jika pengguna memilih mode `'auto'` (Sistem), aplikasi mendengarkan event `change` pada `matchMedia` sehingga tampilan berubah seketika saat pengaturan OS berganti.

---

## 3. Tipografi & Identitas Merek (Monogram)

### 3.1 Pemuatan Font (Google Fonts + System Fallback)

Font dimuat melalui Google Fonts CDN di `<head>` layout utama Blade, disertai *fallback* font sistem yang aman:

```html
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
```

* **Font Utama (UI & Heading):** `'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif`
* **Font Monospace (ID Audit Log):** `'JetBrains Mono', ui-monospace, SFMono-Regular, monospace`

### 3.2 Skala Tipografi

| Elemen | Ukuran (Desktop / Mobile) | Berat (*Weight*) | Line Height | Kelas Bootstrap |
| :--- | :--- | :--- | :--- | :--- |
| **Angka Saldo Utama** | `2rem` (32px) / `1.625rem` (26px) | `700` (Bold) | `1.2` | `.fs-2 .fw-bold .tabular-nums` |
| **Judul Halaman (`H1`)** | `1.5rem` (24px) / `1.35rem` (21.6px) | `700` (Bold) | `1.3` | `.h3 .fw-bold .mb-1` |
| **Judul Kartu / Bagian (`H2`)** | `1.125rem` (18px) | `600` (SemiBold) | `1.4` | `.h5 .fw-semibold` |
| **Teks Tubuh / Sel Tabel** | `0.9375rem` (15px) | `400` (Regular) | `1.5` | `.fs-6` (default) |
| **Label Form & Header Tabel** | `0.8125rem` (13px) | `600` (SemiBold) | `1.4` | `.form-label .small .fw-semibold` |
| **Teks Bantuan / Metadata** | `0.75rem` (12px) | `400` (Regular) | `1.4` | `.form-text .small .text-body-secondary` |

### 3.3 Identitas Monogram HIMATIF

Pengganti logo grafis menggunakan **Monogram Geometri Huruf "H"** yang dibentuk dengan CSS murni sehingga tajam di segala resolusi dan otomatis beradaptasi dengan mode terang/gelap:

* **Bentuk:** Kotak membulat (`width: 36px; height: 36px; border-radius: 10px`) dengan latar belakang gradien hijau `linear-gradient(135deg, #3F7A1E, #2F5F16)` dan teks huruf **`H`** tebal (`font-weight: 700; color: #ffffff; letter-spacing: -0.03em`). Di mode gelap gradien menjadi `linear-gradient(135deg, #8FD654, #6FB63B)` dengan teks `#102008`.
* **Penempatan:**
  * **Navbar:** Monogram `36x36px` di sisi kiri diikuti teks **"Kas HIMATIF"** (`fw-bold`).
  * **Halaman Login (PG-01):** Monogram diperbesar (`52x52px`, `border-radius: 14px`) di atas judul *"Sistem Keuangan HIMATIF"*.

### 3.4 Kelas Utilitas Keuangan

```css
.tabular-nums {
  font-variant-numeric: tabular-nums;
  font-feature-settings: "tnum";
}

.amount-income {
  color: var(--app-success-text);
  font-weight: 600;
}

.amount-expense {
  color: var(--app-danger-text);
  font-weight: 600;
}

/* Utilitas teks Bootstrap memakai varian *-text yang aman untuk kontras. */
.text-primary { color: var(--app-primary-text) !important; }
.text-success { color: var(--app-success-text) !important; }
.text-danger  { color: var(--app-danger-text) !important; }
.text-warning { color: var(--app-warning-text) !important; }
.text-info    { color: var(--app-info-text) !important; }
```

---

## 4. Spesifikasi Komponen Bootstrap 5

Seluruh komponen menggunakan pembulatan sudut yang lembut (`border-radius: 0.75rem` untuk kartu dan `0.5rem` untuk tombol/input) guna memperkuat kesan ramah.

### 4.1 Navbar & Tombol Toggle Tema

* **Tipe:** Top Navbar responsif (`navbar-expand-lg`) dengan latar `--app-surface-card` dan garis bawah `1px solid var(--bs-border-color)`.
* **Struktur Kiri:** Monogram **H** + Teks **"Kas HIMATIF"**.
* **Menu Tengah (Dinamis sesuai Role):**
  * **Semua Role:** `Dashboard`, `Transaksi`, `Kategori`, `Laporan`.
  * **Khusus Ketua/Pengawas:** `Verifikasi` (disertai *pill badge* jumlah antrean menunggu verifikasi berwarna `--bs-warning`), `Jejak Audit`.
* **Struktur Kanan:**
  * **Tombol Toggle Tema (`Theme Switcher`):** Dropdown ringkas berikon dinamis (`bi-sun-fill` saat terang, `bi-moon-stars-fill` saat gelap, `bi-circle-half` saat mengikuti sistem) dengan 3 pilihan:
    1. `Terang` (`light`)
    2. `Gelap` (`dark`)
    3. `Otomatis (Sistem)` (`auto` — default)
  * **Dropdown Profil Pengguna:** Menampilkan nama pengguna, *badge* role (*Bendahara* atau *Ketua/Pengawas*), dan tombol `Logout` via form `POST`.

### 4.2 Kartu Ringkasan (*KPI Cards*) di Dashboard (PG-02)

* Menggunakan grid 4 kolom di desktop (`col-12 col-sm-6 col-xl-3`).
* Memiliki aksen garis kiri (`border-start border-4`) sesuai konteks:
  1. **Saldo Kas Terverifikasi:** Aksen `--bs-primary`. Jika saldo `< 0` (Asumsi A-03), kartu berubah menjadi alert lembut merah muda dengan ikon peringatan *"Saldo kas saat ini negatif"*.
  2. **Pemasukan Bulan Ini:** Aksen `--bs-success`, diawali tanda `+ Rp ...`.
  3. **Pengeluaran Bulan Ini:** Aksen `--bs-danger`, diawali tanda `- Rp ...`.
  4. **Status Antrean (Dinamis per Role):**
     * *Bendahara:* Menampilkan jumlah transaksi berstatus `Draft` & `Ditolak` yang perlu ditindaklanjuti.
     * *Ketua/Pengawas:* Menampilkan jumlah transaksi `Menunggu Verifikasi` dengan tombol pintasan *"Periksa Sekarang"*.

### 4.3 Badge Status Transaksi (BR-03)

Setiap status menggunakan kombinasi warna latar lembut (*subtle*), teks kontras tinggi, dan ikon Bootstrap Icons agar tidak hanya bergantung pada warna:

| Status Database | Label UI | Gaya Visual & Ikon |
| :--- | :--- | :--- |
| `draft` | **Draft** | Latar netral (`--app-surface-subtle`), teks `--bs-secondary-color`, ikon `bi-pencil-square` |
| `menunggu_verifikasi` | **Menunggu Verifikasi** | Latar amber lembut (`rgba(245,184,61,0.15)`), teks `--app-warning-text`, ikon `bi-hourglass-split` |
| `terverifikasi` | **Terverifikasi** | Latar hijau lembut (`rgba(76,175,80,0.15)`), teks `--app-success-text`, ikon `bi-check-circle-fill` |
| `ditolak` | **Ditolak** | Latar koral lembut (`rgba(229,83,61,0.15)`), teks `--app-danger-text`, ikon `bi-x-circle-fill` |

### 4.4 Tabel Data & Filter (FR-09, FR-10)

* **Filter Bar:** Ditempatkan dalam kartu ringkas di atas tabel. Pada layar `< 768px`, filter dapat dilipat menggunakan komponen `collapse` dengan tombol *"Filter & Pencarian"* agar layar ponsel tidak penuh sesak.
* **Responsivitas Tabel:** Seluruh tabel wajib dibungkus `<div class="table-responsive">`.
* **Perataan Kolom:**
  * Tanggal, Status, Aksi: Rata tengah atau rata kiri konsisten.
  * Keterangan & Kategori: Rata kiri.
  * **Nominal (Rp): Wajib rata kanan (`text-end tabular-nums`)**.
* **Empty State:** Jika data kosong (AC-07.3 / AC-09.3), tampilkan ilustrasi ikon sederhana (`bi-inbox` ukuran `2.5rem`) dengan teks ramah, misalnya *"Belum ada transaksi pada periode ini"* dan tombol aksi cepat jika relevan.

### 4.5 Formulir, Unggah Bukti, & Pratinjau Langsung (FR-02 s.d. FR-05)

* **Input Nominal:** Menggunakan `input-group` dengan awalan teks **`Rp`** di sisi kiri dan input bertipe angka rata kanan atau kiri yang jelas.
* **Dropzone Bukti Transaksi:** Kotak bergaris putus-putus (`border: 2px dashed var(--bs-border-color)`) dengan latar `--app-surface-subtle`. Menampilkan informasi batas aturan BR-07 secara eksplisit: *"Format JPG, PNG, atau PDF. Maksimal 2 MB per berkas (maks. 3 berkas)."*
* **Pratinjau Langsung Bukti Transaksi (PG-07 & PG-08):**
  * Memudahkan Ketua/Pengawas memeriksa nota tanpa harus mengunduh berkas terlebih dahulu, serta menjaga keamanan karena berkas tetap dilayani lewat route berotorisasi (`GET /attachments/{id}` dari disk privat).
  * **Tipe Gambar (`image/jpeg`, `image/png`):** Ditampilkan langsung di panel pratinjau (`max-height: 420px; object-fit: contain`) dalam bingkai `--app-surface-subtle`, lengkap dengan tombol *"Perbesar (Modal Lightbox)"* dan *"Unduh Asli"*.
  * **Tipe Dokumen (`application/pdf`):** Ditampilkan langsung menggunakan `<iframe src="{{ route('attachments.show', $attachment) }}" class="w-100 rounded border" style="height: 480px;" title="Pratinjau Bukti PDF"></iframe>` disertai tombol cadangan *"Buka di Tab Baru"* untuk browser ponsel yang membatasi render PDF inline.
  * **Multi-Lampiran (Maks. 3 Berkas):** Menggunakan tab/pilihan thumbnail di atas panel pratinjau sehingga Ketua/Pengawas dapat berpindah antar nota dengan satu klik.
* **Validasi Error (NFR-04):** Menggunakan kelas bawaan Bootstrap `.is-invalid` dan `.invalid-feedback` tepat di bawah kolom terkait.
* **Modal Konfirmasi Alasan Wajib (BR-05, BR-08, BR-11):**
  * Digunakan saat Ketua menolak transaksi (min. 10 karakter) dan saat Bendahara mengedit/menghapus transaksi terverifikasi.
  * Dilengkapi penghitung karakter langsung (*live character counter*, misal: `0 / 10 karakter minimal`) agar tombol konfirmasi aktif secara visual saat syarat terpenuhi.

### 4.6 Visualisasi Grafik (Chart.js — FR-07)

* **Grafik Batang (Pemasukan vs Pengeluaran per Bulan):**
  * Batang Pemasukan: `#2E7D32` (Light) / `#8FE39A` (Dark), `borderRadius: 6`.
  * Batang Pengeluaran: `#B3261E` (Light) / `#FF9A8A` (Dark), `borderRadius: 6`.
* **Grafik Donat (Komposisi Pengeluaran per Kategori):**
  * Palet terang: `['#3F7A1E', '#5E9E2E', '#4DA3E0', '#F5B83D', '#E5533D', '#6B7280']`.
  * Palet gelap: `['#8FD654', '#A7E86B', '#8FD0FF', '#FFD97A', '#FF9A8A', '#A7B3A5']`.
* **Adaptasi Tema:** Saat tema beralih antara terang dan gelap lewat *toggle* maupun sistem, event kustom `themeChanged` memicu pembaruan warna sumbu (*axis ticks*), garis kisi (*grid lines*), batang, dan segmen donat pada instance Chart.js secara otomatis.

---

## 5. Tata Letak (*Layout*) & Breakpoint Responsif (FR-10)

Mengacu pada sistem grid 12 kolom Bootstrap 5 dan persyaratan pengujian pada lebar **360 px**, **768 px**, dan **≥ 1200 px**:

| Breakpoint | Lebar Layar | Perilaku Tata Letak (*Layout*) |
| :--- | :--- | :--- |
| **Mobile (`xs`)** | `360 px` – `575 px` | • Navbar menciut menjadi menu *hamburger* (`navbar-toggler`); tombol *theme toggle* tetap mudah dijangkau.<br>• Kartu KPI dashboard menumpuk 1 kolom penuh (`col-12`).<br>• Filter daftar transaksi terlipat dalam *accordion/collapse* agar tabel langsung terlihat.<br>• Tabel dibungkus `.table-responsive` tanpa scroll horizontal pada body halaman.<br>• Panel pratinjau bukti menumpuk di bawah detail transaksi. |
| **Tablet (`md`)** | `768 px` – `991 px` | • Kartu KPI tampil dalam grid 2×2 (`col-sm-6`).<br>• Grafik batang dan grafik donat menumpuk vertikal (12 kolom) agar label sumbu tetap terbaca lega.<br>• Form transaksi dan antrean verifikasi memakai lebar penuh kontainer (`container-fluid px-4`). |
| **Desktop (`xl`)** | `≥ 1200 px` | • Kontainer dibatasi lebar maksimal nyaman (`container-xxl`) agar mata tidak lelah memindai baris tabel yang terlalu panjang.<br>• Kartu KPI tampil sejajar 4 kolom (`col-xl-3`).<br>• Grafik dashboard tampil berdampingan: Grafik Batang (`col-lg-8`) dan Grafik Donat (`col-lg-4`).<br>• Halaman Detail Transaksi (PG-07) & Verifikasi (PG-08) memakai tata letak 2 kolom: Rincian & Aksi (`col-lg-5`) di kiri, Pratinjau Langsung Bukti (`col-lg-7`) di kanan. |

---

## 6. Standar Aksesibilitas (*Accessibility*)

Untuk memastikan aplikasi inklusif, nyaman digunakan dalam waktu lama, dan ramah navigasi keyboard:

1. **Kontras Warna (WCAG 2.1 AA):**
   * Seluruh pasangan warna teks utama dan latar belakang (`#1F2A1A` di atas `#F7FAF5` / `#FFFFFF`, serta `#EAF2E4` di atas `#0E1410` / `#161D17`) memiliki rasio kontras **> 14:1** (melampaui standar minimum 4.5:1).
   * Warna status pada badge tidak pernah berdiri sendiri sebagai satu-satunya penanda; selalu disertai teks label dan ikon (`bi-check-circle-fill`, `bi-hourglass-split`, `bi-x-circle-fill`).
2. **Navigasi Keyboard & Indikator Fokus:**
   * Seluruh elemen interaktif (tautan, tombol *theme toggle*, input, tombol aksi tabel) mempertahankan cincin fokus (`:focus-visible`) berwarna `--bs-primary` dengan ketebalan `3px` dan transparansi `25%`.
   * Urutan *tab* mengikuti alur baca alami dari atas ke bawah, kiri ke kanan.
3. **Semantik HTML & ARIA:**
   * Setiap elemen `<input>`, `<select>`, dan `<textarea>` wajib terhubung dengan `<label for="...">` yang eksplisit.
   * Tombol ikon saja (seperti tombol *theme toggle*, tombol hapus lampiran, atau tombol pratinjau modal) wajib memiliki atribut `aria-label` berbahasa Indonesia yang deskriptif (misal: `aria-label="Ubah tema tampilan"`).
   * Pesan peringatan saldo negatif dan umpan balik validasi menggunakan `role="alert"` atau `aria-live="polite"` agar terbaca oleh *screen reader*.
4. **Area Sentuh (*Touch Target*) Mobile:**
   * Pada layar sentuh (`< 768px`), seluruh tombol aksi utama dan kontrol navigasi memiliki tinggi minimal `40px`–`44px` dengan jarak antar tombol minimal `8px` untuk mencegah salah tekan.