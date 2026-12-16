# PRD — YAKUSA (Yakin Kas Selalu Aman)

**Proyek:** Tugas Besar Pengembangan Aplikasi Web · **Organisasi contoh:** HIMATIF (data fiktif) · **Tim:** 6 anggota · **Tenggat:** 10 Desember 2026 · **Versi:** 0.1 (Bagian 1 dari 4: Bab 1–6)

> Catatan pembagian: PRD ini dibagi empat bagian. Bagian 1 = Bab 1–6. Bagian 2 = Bab 7–9. Bagian 3 = Bab 10–14. Bagian 4 = Bab 15–18.

## 1. Ringkasan Eksekutif

YAKUSA (Yakin Kas Selalu Aman) adalah aplikasi web full-stack untuk mencatat pemasukan dan pengeluaran, memverifikasi transaksi, menghitung saldo otomatis, serta menyajikan grafik dan laporan keuangan HIMATIF. Dua role dipakai: **Bendahara** (pencatat) dan **Ketua/Pengawas** (pemverifikasi dan pemantau).

Prinsip utama: **saldo hanya dihitung dari transaksi berstatus terverifikasi**, dan setiap perubahan pada transaksi terverifikasi tercatat dalam audit trail. Teknologi sudah ditetapkan: Laravel 11/12, PostgreSQL, Blade + Bootstrap 5 + Chart.js, Laravel Breeze, dan Docker Compose di VPS Linux dengan HTTPS.

Pendekatan: monolit Laravel sederhana (tanpa SPA, queue, WebSocket, atau microservices) agar mudah dipahami dan dipresentasikan oleh tim pemula.

## 2. Latar Belakang dan Masalah

Pencatatan keuangan organisasi mahasiswa umumnya memakai spreadsheet atau buku manual. Masalah yang lazim terjadi:

| ID | Masalah | Dampak |
| --- | --- | --- |
| P-01 | Bukti transaksi (nota/kuitansi) tercecer atau tidak terhubung ke catatan | Sulit dipertanggungjawabkan saat audit atau LPJ |
| P-02 | Tidak ada pemeriksaan independen atas catatan Bendahara | Risiko salah catat atau penyalahgunaan |
| P-03 | Saldo dihitung manual dan rawan salah | Laporan tidak akurat |
| P-04 | Perubahan data lama tidak meninggalkan jejak | Tidak diketahui siapa mengubah apa, kapan, dan mengapa |
| P-05 | Laporan harus disusun ulang tiap periode | Memakan waktu pengurus |

Sistem ini menjawab P-01 sampai P-05 dengan satu aplikasi web yang terpusat, memiliki alur verifikasi, dan menyimpan jejak perubahan.

## 3. Tujuan dan Metrik Keberhasilan

**Tujuan:**

- T-01: Seluruh transaksi tercatat digital beserta bukti yang tertaut.
- T-02: Setiap transaksi diverifikasi oleh pihak selain pencatat sebelum masuk saldo.
- T-03: Saldo dan laporan dihasilkan otomatis dan konsisten.
- T-04: Aplikasi dapat diakses online (VPS, domain, HTTPS) dan lulus ketentuan tugas.
- T-05: Setiap anggota tim memahami dan dapat menjelaskan bagian yang ia kerjakan.

**Metrik keberhasilan (terukur):**

| ID | Metrik | Target |
| --- | --- | --- |
| M-01 | Seluruh 10 fitur wajib berstatus lulus uji di lingkungan produksi | 10 dari 10 |
| M-02 | Test case prioritas Must yang lulus | 100% |
| M-03 | Selisih saldo aplikasi vs perhitungan manual pada data uji | Rp 0 |
| M-04 | Waktu muat dashboard dengan 1.000 transaksi dummy | ≤ 3 detik (jaringan normal) |
| M-05 | Akses HTTPS valid dan port database tidak terbuka ke internet | Lulus pemeriksaan |
| M-06 | Anggota tim yang dapat menjelaskan alur kode bagiannya saat presentasi | 6 dari 6 |
| M-07 | Fitur *Must *selesai dan ter-deploy sebelum 10 Desember 2026 | Tercapai |

## 4. Ruang Lingkup

**In-Scope (MVP, wajib untuk lulus ketentuan):**

- Login, logout, dashboard berbasis role.
- CRUD kategori transaksi (pemasukan/pengeluaran).
- Pencatatan pemasukan dan pengeluaran.
- Upload bukti transaksi (disk privat).
- Verifikasi/penolakan transaksi oleh Ketua/Pengawas.
- Perhitungan saldo otomatis dari transaksi terverifikasi.
- Grafik (Chart.js) dan laporan keuangan per periode.
- Pencarian dan filter (tanggal, kategori, status, jenis).
- Audit trail perubahan transaksi terverifikasi.
- Desain responsif (mobile, tablet, desktop).
- Deployment Docker Compose di VPS dengan domain/subdomain dan HTTPS.

**Out-of-Scope:**

- Integrasi bank/payment gateway, notifikasi email/WhatsApp, aplikasi mobile native.
- Multi-organisasi (tenant), anggaran/RAB, manajemen anggota selain akun pengguna.
- Arsitektur microservices, SPA terpisah, queue, WebSocket.

**Opsional (nice-to-have, hanya bila MVP selesai):**

- Ekspor laporan ke PDF/CSV.
- Halaman profil dan ganti password.
- Mode gelap.

## 5. Persona dan Matriks Hak Akses

### 5.1 Persona: Bendahara

- **Tujuan:** mencatat transaksi dengan cepat dan benar, melampirkan bukti, memastikan saldo dan laporan akurat.
- **Hak akses:** CRUD kategori; membuat, mengubah, dan menghapus transaksi berstatus draft/ditolak; mengajukan transaksi untuk verifikasi; mengunggah bukti; melihat saldo, grafik, dan laporan; mencari dan memfilter data.
- **Batasan:** tidak dapat memverifikasi atau menolak transaksi; tidak dapat melihat atau mengubah jejak audit; tidak dapat mengubah transaksi terverifikasi tanpa memicu verifikasi ulang (lihat Bab 8, bagian berikutnya).
- **User journey utama:** login → dashboard → buat transaksi (isi nominal, kategori, tanggal, keterangan) → unggah bukti → ajukan verifikasi → pantau status → bila ditolak, perbaiki dan ajukan ulang → lihat laporan bulanan.

### 5.2 Persona: Ketua/Pengawas

- **Tujuan:** memastikan hanya transaksi sah yang masuk saldo, memantau kondisi keuangan, dan menelusuri perubahan.
- **Hak akses:** melihat seluruh transaksi dan bukti; memverifikasi atau menolak (dengan alasan) transaksi yang menunggu verifikasi; melihat saldo, grafik, laporan; melihat audit trail.
- **Batasan:** tidak dapat membuat, mengubah, atau menghapus transaksi dan kategori; tidak dapat mengubah jejak audit.
- **User journey utama:** login → dashboard (jumlah transaksi menunggu) → buka antrean verifikasi → periksa data dan bukti → setujui atau tolak dengan alasan → pantau saldo dan grafik → telusuri audit trail bila ada perubahan.

### 5.3 Matriks Hak Akses (role × fitur)

Keterangan: ✔ = diizinkan, ✘ = ditolak (server mengembalikan HTTP 403), ◐ = diizinkan dengan syarat.

| Fitur | Bendahara | Ketua/Pengawas |
| --- | --- | --- |
| Login/logout | ✔ | ✔ |
| Dashboard | ✔ | ✔ |
| Lihat kategori | ✔ | ✔ |
| Tambah/ubah/hapus kategori | ✔ (hapus ◐: hanya bila belum dipakai) | ✘ |
| Buat transaksi | ✔ | ✘ |
| Ubah transaksi draft/ditolak | ✔ | ✘ |
| Ubah transaksi terverifikasi | ◐ (wajib alasan; status kembali menunggu verifikasi) | ✘ |
| Hapus transaksi | ◐ (soft delete; wajib alasan bila terverifikasi) | ✘ |
| Unggah/ganti bukti | ✔ | ✘ |
| Lihat/unduh bukti | ✔ | ✔ |
| Ajukan verifikasi | ✔ | ✘ |
| Verifikasi/tolak transaksi | ✘ | ✔ |
| Lihat saldo | ✔ | ✔ |
| Grafik dan laporan | ✔ | ✔ |
| Cari dan filter | ✔ | ✔ |
| Lihat audit trail | ✘ | ✔ |

**Asumsi A-01:** Hanya dua role yang dipakai; akun dibuat lewat seeder (tidak ada registrasi publik).

**Asumsi A-02:** Bendahara dapat melihat seluruh transaksi miliknya dan milik organisasi (satu organisasi, satu bendahara aktif).

## 6. User Journey dan User Story

### 6.1 Alur end-to-end

```mermaid
flowchart LR
  A[Bendahara login] --> B[Buat transaksi + unggah bukti]
  B --> C[Ajukan verifikasi]
  C --> D{Ketua/Pengawas memeriksa}
  D -- Setuju --> E[Terverifikasi: masuk saldo]
  D -- Tolak + alasan --> F[Ditolak]
  F --> B
  E --> G[Grafik dan laporan]
  E --> H[Edit/hapus: jejak audit + verifikasi ulang]
  H --> C
```

### 6.2 Daftar user story

| ID | User story | Prioritas |
| --- | --- | --- |
| US-01 | Sebagai Bendahara, saya ingin mengelola kategori pemasukan dan pengeluaran, agar transaksi dapat dikelompokkan rapi. | *Must* |
| US-02 | Sebagai Bendahara, saya ingin mencatat pemasukan, agar dana yang masuk terdokumentasi. | *Must* |
| US-03 | Sebagai Bendahara, saya ingin mencatat pengeluaran, agar penggunaan dana terdokumentasi. | *Must* |
| US-04 | Sebagai Bendahara, saya ingin mengunggah bukti transaksi, agar setiap catatan dapat dipertanggungjawabkan. | *Must* |
| US-05 | Sebagai Ketua/Pengawas, saya ingin memverifikasi atau menolak transaksi, agar hanya data sah yang masuk saldo. | *Must* |
| US-06 | Sebagai Bendahara/Ketua, saya ingin saldo terhitung otomatis dari transaksi terverifikasi, agar angka selalu akurat. | *Must* |
| US-07 | Sebagai Bendahara/Ketua, saya ingin melihat grafik dan laporan, agar kondisi keuangan mudah dipantau. | *Must* |
| US-08 | Sebagai pengguna, saya ingin login dan logout serta melihat dashboard sesuai role, agar akses aman dan relevan. | *Must* |
| US-09 | Sebagai pengguna, saya ingin mencari dan memfilter data, agar transaksi tertentu cepat ditemukan. | *Must* |
| US-10 | Sebagai pengguna, saya ingin aplikasi nyaman di ponsel, tablet, dan desktop, agar dapat diakses di mana saja. | *Must* |
| US-11 | Sebagai Ketua/Pengawas, saya ingin melihat jejak perubahan transaksi, agar dapat menelusuri siapa mengubah apa dan mengapa. | *Must* |
| US-12 | Sebagai Bendahara/Ketua, saya ingin mengekspor laporan ke PDF/CSV, agar mudah dilampirkan pada LPJ. | *Could (*opsional*)* |

Acceptance criteria Given-When-Then, alur normal, dan alur alternatif untuk tiap fitur dijabarkan di Bab 7 (Bagian 2).

---

**Bagian 1 selesai (Bab 1–6).** Berikutnya: Bab 7–9 (kebutuhan fungsional beserta acceptance criteria, aturan bisnis dan diagram status, kebutuhan non-fungsional dan keamanan).

## 7. Kebutuhan Fungsional

**Konvensi:** FR = Functional Requirement, AC = Acceptance Criteria. Semua fitur berikut berprioritas **Must (MVP)** kecuali ditandai lain. Aturan bisnis (BR-xx) dijabarkan di Bab 8.

### FR-01 CRUD Kategori Transaksi (Must)

- **Deskripsi:** Bendahara mengelola kategori berjenis pemasukan atau pengeluaran (contoh fiktif: Iuran Anggota, Sponsor, Konsumsi Acara, Cetak Spanduk).
- **User story:** US-01 — Sebagai Bendahara, saya ingin mengelola kategori transaksi, agar transaksi dapat dikelompokkan rapi.
- **Acceptance criteria:**
  - AC-01.1: *Given* Bendahara login, *when* mengisi nama "Konsumsi Acara" dan jenis "pengeluaran" lalu menyimpan, *then* kategori muncul di daftar dan tersimpan di database.
  - AC-01.2: *Given* kategori "Konsumsi Acara" sudah ada pada jenis yang sama, *when* Bendahara menyimpan nama yang sama, *then* sistem menolak dengan pesan validasi dan tidak ada data baru (BR-06).
  - AC-01.3: *Given* kategori sudah dipakai minimal satu transaksi, *when* Bendahara menekan hapus, *then* sistem menolak dan menawarkan opsi nonaktifkan (BR-06).
  - AC-01.4: *Given* Ketua/Pengawas login, *when* mengakses URL tambah/ubah/hapus kategori, *then* server mengembalikan HTTP 403.
- **Alur normal:** buka menu Kategori → klik Tambah → isi nama dan jenis → simpan → daftar diperbarui.
- **Alur alternatif/error:** nama kosong atau lebih dari 100 karakter → pesan validasi; nama duplikat → ditolak; kategori terpakai → hapus ditolak, hanya boleh dinonaktifkan.

### FR-02 Pencatatan Pemasukan (Must)

- **Deskripsi:** Bendahara mencatat dana masuk dengan tanggal, nominal, kategori pemasukan, dan keterangan. Transaksi baru berstatus *draft*.
- **User story:** US-02 — Sebagai Bendahara, saya ingin mencatat pemasukan, agar dana yang masuk terdokumentasi.
- **Acceptance criteria:**
  - AC-02.1: *Given* Bendahara membuka form pemasukan, *when* mengisi tanggal ≤ hari ini, nominal 500000, kategori pemasukan valid, lalu menyimpan, *then* transaksi tersimpan berstatus draft dan belum memengaruhi saldo.
  - AC-02.2: *Given* form terisi, *when* nominal 0, negatif, atau bukan angka, *then* sistem menolak di backend dengan pesan error pada kolom nominal (BR-01).
  - AC-02.3: *Given* form terisi, *when* kategori yang dipilih berjenis pengeluaran, *then* sistem menolak (BR-02).
  - AC-02.4: *Given* tanggal di masa depan, *then* sistem menolak (BR-10).
- **Alur normal:** menu Transaksi → Tambah Pemasukan → isi form → simpan (draft) → unggah bukti → ajukan verifikasi.
- **Alur alternatif/error:** validasi gagal → form kembali dengan isian lama dan pesan error; sesi habis → diarahkan ke login.

### FR-03 Pencatatan Pengeluaran (Must)

- **Deskripsi:** Sama seperti FR-02 untuk dana keluar, dengan kategori berjenis pengeluaran.
- **User story:** US-03 — Sebagai Bendahara, saya ingin mencatat pengeluaran, agar penggunaan dana terdokumentasi.
- **Acceptance criteria:**
  - AC-03.1: *Given* form pengeluaran, *when* data valid disimpan, *then* transaksi berjenis pengeluaran berstatus draft tersimpan.
  - AC-03.2: *Given* nominal ≤ 0, *then* ditolak (BR-01).
  - AC-03.3: *Given* pengeluaran terverifikasi melebihi saldo saat ini, *then* verifikasi tetap diizinkan namun dashboard menampilkan peringatan saldo negatif (**Asumsi A-03:** saldo negatif diperbolehkan tetapi ditandai).
- **Alur normal/alternatif:** sama seperti FR-02.

### FR-04 Upload Bukti Transaksi (Must)

- **Deskripsi:** Bendahara melampirkan berkas bukti (nota, kuitansi, foto) pada transaksi. Berkas disimpan di disk privat dengan nama acak.
- **User story:** US-04 — Sebagai Bendahara, saya ingin mengunggah bukti, agar setiap catatan dapat dipertanggungjawabkan.
- **Acceptance criteria:**
  - AC-04.1: *Given* transaksi draft, *when* Bendahara mengunggah JPG/PNG/PDF ≤ 2 MB, *then* berkas tersimpan, nama asli dicatat di database, dan nama di disk berupa UUID.
  - AC-04.2: *Given* berkas berekstensi .exe, .php, atau .svg, *then* ditolak (BR-07).
  - AC-04.3: *Given* berkas 3 MB, *then* ditolak dengan pesan ukuran maksimal 2 MB.
  - AC-04.4: *Given* pengguna belum login, *when* mengakses URL berkas, *then* diarahkan ke login (tidak ada akses publik langsung).
  - AC-04.5: *Given* Ketua/Pengawas login, *when* membuka transaksi, *then* dapat melihat/mengunduh bukti tetapi tidak mengunggah atau menghapusnya.
- **Alur normal:** buka detail transaksi → pilih berkas → unggah → bukti tampil di daftar lampiran.
- **Alur alternatif/error:** tipe/ukuran tidak valid → pesan error; transaksi sudah menunggu verifikasi/terverifikasi → unggah ditolak kecuali lewat alur edit (BR-04).

### FR-05 Verifikasi Transaksi oleh Ketua/Pengawas (Must)

- **Deskripsi:** Ketua/Pengawas memeriksa transaksi berstatus *menunggu verifikasi* beserta bukti, lalu menyetujui atau menolak (alasan wajib).
- **User story:** US-05 — Sebagai Ketua/Pengawas, saya ingin memverifikasi atau menolak transaksi, agar hanya data sah yang masuk saldo.
- **Acceptance criteria:**
  - AC-05.1: *Given* transaksi berstatus menunggu verifikasi, *when* Ketua menekan Setujui, *then* status menjadi terverifikasi, tercatat verified\_by dan verified\_at, dan saldo bertambah/berkurang sesuai jenis.
  - AC-05.2: *Given* transaksi menunggu verifikasi, *when* Ketua menolak dengan alasan ≥ 10 karakter, *then* status menjadi ditolak dan alasan tersimpan.
  - AC-05.3: *Given* penolakan tanpa alasan, *then* ditolak sistem.
  - AC-05.4: *Given* Bendahara login, *when* mengakses endpoint verifikasi, *then* HTTP 403.
  - AC-05.5: *Given* transaksi berstatus draft, *when* Ketua mencoba memverifikasi lewat request langsung, *then* ditolak (transisi tidak valid, BR-03).
  - AC-05.6: *Given* tidak ada bukti terlampir, *then* transaksi tidak dapat diajukan (BR-09).
- **Alur normal:** Verifikasi → pilih transaksi → periksa data dan bukti → Setujui.
- **Alur alternatif/error:** ditolak → Bendahara memperbaiki dan mengajukan ulang; dua request verifikasi bersamaan → yang kedua ditolak karena status sudah berubah.

### FR-06 Perhitungan Saldo Otomatis (Must)

- **Deskripsi:** Saldo dihitung dari transaksi terverifikasi yang tidak dihapus (rumus di BR-04 pada Bab 8).
- **User story:** US-06 — Sebagai Bendahara/Ketua, saya ingin saldo terhitung otomatis dari transaksi terverifikasi, agar angka selalu akurat.
- **Acceptance criteria:**
  - AC-06.1: *Given* data uji pada contoh Bab 8, *when* dashboard dibuka, *then* saldo tampil Rp 1.250.000 (selisih Rp 0 dari perhitungan manual).
  - AC-06.2: *Given* transaksi berstatus draft, menunggu, atau ditolak, *then* nominalnya tidak masuk saldo.
  - AC-06.3: *Given* transaksi terverifikasi diedit, *then* nominalnya keluar dari saldo sampai diverifikasi ulang.
  - AC-06.4: *Given* transaksi terverifikasi di-soft-delete, *then* saldo dihitung ulang tanpa transaksi itu.
- **Alur normal:** saldo dihitung lewat query agregat tiap halaman dimuat (tanpa kolom saldo tersimpan).
- **Alur alternatif:** belum ada transaksi terverifikasi → saldo Rp 0.

### FR-07 Grafik dan Laporan Keuangan (Must)

- **Deskripsi:** Chart.js menampilkan (a) pemasukan vs pengeluaran per bulan, (b) komposisi pengeluaran per kategori. Laporan berupa tabel per periode berisi total pemasukan, total pengeluaran, saldo akhir, dan rincian transaksi terverifikasi.
- **User story:** US-07 — Sebagai Bendahara/Ketua, saya ingin melihat grafik dan laporan, agar kondisi keuangan mudah dipantau.
- **Acceptance criteria:**
  - AC-07.1: *Given* data uji, *when* memilih periode 1–31 Oktober 2026, *then* total pada laporan sama dengan penjumlahan manual transaksi terverifikasi periode itu.
  - AC-07.2: *Given* grafik dimuat, *then* hanya transaksi terverifikasi yang dihitung.
  - AC-07.3: *Given* periode tanpa data, *then* tampil pesan "Belum ada data pada periode ini" tanpa error.
  - AC-07.4: *Given* tanggal awal > tanggal akhir, *then* validasi menolak.
- **Alur alternatif:** ekspor PDF/CSV bersifat opsional (Could).

### FR-08 Login, Logout, dan Dashboard (Must)

- **Deskripsi:** Autentikasi dengan Laravel Breeze; dashboard menyesuaikan role (Bendahara: saldo, transaksi draft/ditolak; Ketua: saldo, jumlah menunggu verifikasi, grafik).
- **User story:** US-08 — Sebagai pengguna, saya ingin login dan logout serta melihat dashboard sesuai role.
- **Acceptance criteria:**
  - AC-08.1: *Given* kredensial valid, *when* login, *then* diarahkan ke dashboard sesuai role.
  - AC-08.2: *Given* kredensial salah, *then* tampil pesan umum "Email atau password salah" tanpa membocorkan mana yang salah.
  - AC-08.3: *Given* pengguna belum login, *when* membuka halaman internal, *then* diarahkan ke login.
  - AC-08.4: *Given* logout, *when* menekan tombol Kembali pada browser, *then* halaman internal tidak dapat diakses tanpa login ulang.
  - AC-08.5: *Given* 5 kali gagal login dalam 1 menit, *then* percobaan berikutnya dibatasi (throttle bawaan Breeze).

### FR-09 Pencarian dan Filter (Must)

- **Deskripsi:** Daftar transaksi dapat difilter berdasarkan rentang tanggal, kategori, status, dan jenis, serta dicari dengan kata kunci keterangan. Hasil dipaginasi 15 baris per halaman.
- **User story:** US-09 — Sebagai pengguna, saya ingin mencari dan memfilter data, agar transaksi tertentu cepat ditemukan.
- **Acceptance criteria:**
  - AC-09.1: *Given* 100 transaksi dummy, *when* filter jenis = pengeluaran dan status = terverifikasi, *then* hanya transaksi yang memenuhi kedua syarat tampil.
  - AC-09.2: *Given* filter tanggal 1–15 Oktober 2026, *then* semua hasil berada dalam rentang inklusif.
  - AC-09.3: *Given* kata kunci tanpa hasil, *then* tampil "Data tidak ditemukan".
  - AC-09.4: *Given* filter aktif, *when* pindah halaman, *then* filter tetap berlaku (query string dipertahankan).
  - AC-09.5: *Given* input kata kunci berisi `' OR 1=1 --`, *then* diperlakukan sebagai teks biasa (Eloquent/parameterized query).

### FR-10 Desain Responsif (Must)

- **Deskripsi:** Seluruh halaman memakai grid Bootstrap 5 dan dapat dipakai pada lebar 360 px, 768 px, dan ≥ 1200 px.
- **User story:** US-10 — Sebagai pengguna, saya ingin aplikasi nyaman di ponsel, tablet, dan desktop.
- **Acceptance criteria:**
  - AC-10.1: *Given* lebar 360 px, *then* tidak ada scroll horizontal pada halaman (tabel lebar berada dalam wadah `table-responsive`).
  - AC-10.2: *Given* lebar 360 px, *then* navigasi menjadi menu *hamburger* yang dapat dibuka dan ditutup.
  - AC-10.3: *Given* lebar 768 px dan ≥ 1200 px, *then* tata letak menyesuaikan tanpa elemen terpotong.
  - AC-10.4: *Given* grafik, *then* ukurannya menyesuaikan lebar wadah (responsive: true).

### FR-11 Jejak Audit (Must)

- **Deskripsi:** Setiap perubahan pada transaksi terverifikasi (ubah, hapus, dan perubahan status) dicatat otomatis lewat Eloquent Observer; Ketua/Pengawas dapat melihat dan memfilter log (US-11).
- **Acceptance criteria:**
  - AC-11.1: *Given* transaksi terverifikasi, *when* Bendahara mengubah nominal dari 200000 ke 250000 dengan alasan, *then* log memuat pengguna, waktu, aksi, nilai lama dan baru, serta alasan.
  - AC-11.2: *Given* perubahan tanpa alasan, *then* ditolak sebelum tersimpan.
  - AC-11.3: *Given* Bendahara login, *when* membuka halaman audit, *then* HTTP 403.
  - AC-11.4: *Given* siapa pun, *then* tidak ada fitur ubah/hapus log pada aplikasi.

### FR-12 Ekspor Laporan PDF/CSV (Could, opsional)

- Hanya dikerjakan bila seluruh Must selesai dan lulus uji. Tidak menjadi syarat kelulusan.

## 8. Aturan Bisnis dan Diagram Status Transaksi

### 8.1 Daftar aturan bisnis

| ID | Aturan | Sumber |
| --- | --- | --- |
| BR-01 | Nominal transaksi harus > 0, bertipe DECIMAL(15,2), maksimum 9.999.999.999.999,99. Divalidasi di Form Request dan dijaga constraint CHECK di database. | Ketentuan |
| BR-02 | Jenis kategori harus sesuai jenis transaksi (pemasukan hanya memakai kategori pemasukan, pengeluaran hanya kategori pengeluaran). | Asumsi |
| BR-03 | Perubahan status hanya mengikuti tabel transisi di 8.2; transisi lain ditolak server. | Penjabaran |
| BR-04 | **Saldo** = Σ nominal pemasukan terverifikasi − Σ nominal pengeluaran terverifikasi, hanya transaksi yang tidak di-soft-delete. | Ketentuan |
| BR-05 | Transaksi terverifikasi yang diedit: alasan wajib, nilai sebelum/sesudah dicatat di audit log, status kembali menjadi *menunggu verifikasi*, dan transaksi tidak dihitung dalam saldo sampai diverifikasi ulang. | Asumsi |
| BR-06 | Kategori yang sudah dipakai transaksi (termasuk transaksi soft-deleted) tidak boleh dihapus dan jenisnya tidak boleh diubah; boleh dinonaktifkan sehingga tidak muncul di form baru. Nama kategori unik per jenis (tanpa membedakan huruf besar/kecil). | Penjabaran |
| BR-07 | Validasi bukti: lihat 8.5. | Penjabaran |
| BR-08 | Penolakan transaksi wajib disertai alasan minimal 10 karakter. | Asumsi |
| BR-09 | Transaksi hanya dapat diajukan verifikasi bila memiliki minimal 1 bukti. | Asumsi |
| BR-10 | Tanggal transaksi tidak boleh di masa depan. | Asumsi |
| BR-11 | Penghapusan transaksi memakai soft delete (kolom deleted\_at). Menghapus transaksi terverifikasi wajib alasan dan tercatat di audit log. | Ketentuan + asumsi |
| BR-12 | Transaksi berstatus menunggu verifikasi terkunci: tidak dapat diubah atau dihapus oleh Bendahara sampai diputuskan Ketua/Pengawas. | Asumsi |
| BR-13 | Setiap pengguna hanya memiliki satu role; akun dibuat lewat seeder, tanpa registrasi publik. | Asumsi |

### 8.2 Diagram status transaksi

```mermaid
stateDiagram-v2
  [*] --> Draft: Bendahara membuat
  Draft --> MenungguVerifikasi: Bendahara mengajukan (ada bukti)
  MenungguVerifikasi --> Terverifikasi: Ketua/Pengawas menyetujui
  MenungguVerifikasi --> Ditolak: Ketua/Pengawas menolak + alasan
  Ditolak --> Draft: Bendahara memperbaiki
  Terverifikasi --> MenungguVerifikasi: Bendahara edit + alasan (audit)
  Draft --> Dihapus: Bendahara soft delete
  Ditolak --> Dihapus: Bendahara soft delete
  Terverifikasi --> Dihapus: Bendahara soft delete + alasan (audit)
  Dihapus --> [*]
```

**Tabel transisi dan pelaku:**

| Dari | Ke | Pelaku | Syarat |
| --- | --- | --- | --- |
| (baru) | Draft | Bendahara | Data valid (BR-01, BR-02, BR-10) |
| Draft | Menunggu verifikasi | Bendahara | Minimal 1 bukti (BR-09) |
| Menunggu verifikasi | Terverifikasi | Ketua/Pengawas | Mencatat verified\_by dan verified\_at |
| Menunggu verifikasi | Ditolak | Ketua/Pengawas | Alasan ≥ 10 karakter (BR-08) |
| Ditolak | Draft | Bendahara | Perbaikan data |
| Terverifikasi | Menunggu verifikasi | Bendahara | Edit dengan alasan (BR-05) |
| Draft, Ditolak, Terverifikasi | Dihapus (soft delete) | Bendahara | Terverifikasi wajib alasan (BR-11) |
| Menunggu verifikasi | (tidak ada) | — | Terkunci (BR-12) |

Setiap transisi yang melibatkan transaksi yang pernah terverifikasi dicatat pada `transaction_audit_logs`.

### 8.3 Perilaku edit dan hapus transaksi terverifikasi

| Skenario | Perilaku sistem |
| --- | --- |
| Bendahara mengedit transaksi terverifikasi | Form meminta alasan wajib. Setelah disimpan: nilai lama dan baru tercatat, status menjadi menunggu verifikasi, saldo berkurang/bertambah sementara (transaksi keluar dari perhitungan). |
| Ketua menyetujui ulang | Status kembali terverifikasi, transaksi masuk kembali ke saldo dengan nilai terbaru. |
| Ketua menolak ulang | Status ditolak; transaksi tetap di luar saldo; Bendahara dapat memperbaiki atau menghapus. |
| Bendahara menghapus transaksi terverifikasi | Alasan wajib; soft delete; keluar dari saldo; tercatat di audit log; data fisik tidak dihapus. |
| Bendahara menghapus draft yang belum pernah terverifikasi | Soft delete tanpa alasan wajib; tetap tercatat jika pernah menjadi menunggu verifikasi. |

### 8.4 Rumus saldo dengan contoh angka

**Rumus:** Saldo = Σ (pemasukan, status terverifikasi, tidak dihapus) − Σ (pengeluaran, status terverifikasi, tidak dihapus).

| No | Jenis | Nominal (Rp) | Status | Masuk saldo? |
| --- | --- | --- | --- | --- |
| 1 | Pemasukan | 2.000.000 | Terverifikasi | Ya |
| 2 | Pemasukan | 500.000 | Terverifikasi | Ya |
| 3 | Pemasukan | 300.000 | Menunggu verifikasi | Tidak |
| 4 | Pengeluaran | 750.000 | Terverifikasi | Ya |
| 5 | Pengeluaran | 400.000 | Ditolak | Tidak |
| 6 | Pengeluaran | 100.000 | Draft | Tidak |
| 7 | Pengeluaran | 250.000 | Terverifikasi, lalu di-soft-delete | Tidak |

Perhitungan: (2.000.000 + 500.000) − 750.000 = **Rp 1.750.000**.

Jika transaksi no. 4 kemudian diedit (status kembali menunggu verifikasi), saldo sementara menjadi 2.500.000 − 0 = **Rp 2.500.000** sampai diverifikasi ulang.

> Catatan: contoh uji saldo pada AC-06.1 memakai kumpulan data uji terpisah yang disiapkan di seeder dengan hasil Rp 1.250.000; angka pada tabel di atas khusus untuk ilustrasi rumus.

### 8.5 Aturan validasi file bukti (BR-07)

| Aspek | Aturan |
| --- | --- |
| Tipe yang diizinkan | JPG/JPEG, PNG, PDF (validasi ekstensi dan MIME type sisi server) |
| Ukuran maksimal | 2 MB per berkas |
| Jumlah | Maksimal 3 berkas per transaksi |
| Nama file | Nama asli hanya disimpan sebagai metadata (dibersihkan dan dibatasi 150 karakter); nama di disk berupa UUID + ekstensi asli |
| Penyimpanan | Disk privat Laravel (`storage/app/private`), bukan `public/` |
| Akses | Hanya lewat route berotorisasi (Bendahara dan Ketua/Pengawas yang login) |
| Ditolak | Ekstensi ganda (misal .php.jpg), SVG, berkas kosong, berkas dengan MIME tidak sesuai ekstensi |

## 9. Kebutuhan Non-Fungsional dan Keamanan

### 9.1 Keamanan

| ID | Kebutuhan | Cara verifikasi |
| --- | --- | --- |
| NFR-S01 | Password di-hash dengan bcrypt (bawaan Laravel/Breeze); tidak pernah disimpan atau dicatat dalam bentuk teks biasa. | Periksa kolom password di database berisi hash `$2y$`. |
| NFR-S02 | Seluruh input divalidasi di backend lewat Form Request; validasi di UI hanya pelengkap. | Kirim request langsung (curl/Postman) dengan data tidak valid → ditolak. |
| NFR-S03 | Hak akses diperiksa di server dengan middleware dan Policy/Gate pada setiap route dan aksi. | Akses URL terlarang dengan role salah → HTTP 403. |
| NFR-S04 | Semua query lewat Eloquent atau parameterized query; tidak ada penggabungan string SQL dari input pengguna. | Review kode; uji input `' OR 1=1 --`. |
| NFR-S05 | Secret (APP\_KEY, kredensial DB) berada di `.env`, tidak masuk repository; repository memuat `.env.example` tanpa nilai rahasia. | `.gitignore` memuat `.env`; periksa riwayat commit tanpa secret. |
| NFR-S06 | Upload divalidasi tipe dan ukuran, disimpan di disk privat dengan nama acak (lihat 8.5). | Uji unggah berkas terlarang → ditolak. |
| NFR-S07 | Tidak ada data pribadi nyata; seeder hanya memuat data fiktif. | Review seeder dan database produksi. |
| NFR-S08 | Proteksi CSRF aktif pada semua form POST/PUT/DELETE; output Blade di-escape (`{{ }}`) untuk mencegah XSS. | Kirim form tanpa token → HTTP 419; sisipkan `<script>` pada keterangan → tampil sebagai teks. |
| NFR-S09 | HTTPS valid; `APP_DEBUG=false` di produksi; port database tidak diekspos ke internet. | Akses lewat https; pindai port VPS dari luar. |
| NFR-S10 | Pembatasan percobaan login (throttle) aktif. | Uji 6 login gagal beruntun. |

### 9.2 Non-fungsional lain

| ID | Kategori | Kebutuhan terukur |
| --- | --- | --- |
| NFR-01 | Performa | Dashboard dan daftar transaksi termuat ≤ 3 detik dengan 1.000 transaksi dummy; daftar dipaginasi 15 baris; indeks database sesuai Bab 10. |
| NFR-02 | Performa | Hindari N+1 query: eager loading (`with()`) pada daftar transaksi; maksimal 15 query per halaman daftar. |
| NFR-03 | Usability | Pengguna baru dapat mencatat satu pemasukan lengkap dengan bukti dalam ≤ 2 menit tanpa bantuan (uji pada 3 anggota non-pengembang). |
| NFR-04 | Usability | Setiap pesan error menyebut kolom yang salah dan cara memperbaikinya; label dan pesan berbahasa Indonesia. |
| NFR-05 | Responsivitas | Berfungsi pada 360 px, 768 px, dan ≥ 1200 px; browser: Chrome dan Firefox versi terbaru. |
| NFR-06 | Keterpeliharaan | Kode mengikuti PSR-12 (Laravel Pint); logika bisnis tidak ditulis di Blade; satu controller per modul. |
| NFR-07 | Keterpeliharaan | Minimal 1 test (feature test PHPUnit) untuk tiap aturan bisnis BR-01, BR-03, BR-04, BR-05. |
| NFR-08 | Dokumentasi | README (cara menjalankan), `docs/deployment.md`, dan `docs/testing.md` tersedia dan diperbarui sebelum 10 Desember 2026. |
| NFR-09 | Ketersediaan | Container otomatis menyala kembali setelah VPS restart (`restart: unless-stopped`); data database tetap ada setelah `docker compose down` (volume persisten). |
| NFR-10 | Zona waktu | Aplikasi dan database memakai zona waktu Asia/Jakarta (WIB); format tanggal dd-mm-yyyy dan mata uang Rupiah. |

---

**Bagian 2 selesai (Bab 7–9).** Berikutnya: Bab 10–14 (rancangan data dan ERD, halaman/wireframe, endpoint, arsitektur dan deployment, rencana pengujian). Lanjut ke Bagian 3?

## 10. Rancangan Data

Database PostgreSQL dikelola lewat migration Laravel dan diakses lewat Eloquent. Terdapat 6 tabel domain (memenuhi minimal 5 tabel) dan 3 modul CRUD utama: **Kategori**, **Transaksi** (termasuk bukti), dan **Pengguna** (lewat seeder; CRUD pengguna bersifat opsional). Selain itu ada tabel bawaan Laravel (`migrations`, `sessions`, `password_reset_tokens`, `cache`).

**Asumsi A-04:** Modul CRUD utama yang diperagakan: (1) Kategori, (2) Transaksi pemasukan/pengeluaran, (3) Bukti transaksi (unggah, lihat, hapus).

### 10.1 Daftar tabel

**roles**

| Kolom | Tipe | Constraint |
| --- | --- | --- |
| id | BIGINT | PK, auto increment |
| name | VARCHAR(30) | NOT NULL, UNIQUE (`bendahara`, `ketua_pengawas`) |
| display\_name | VARCHAR(50) | NOT NULL |

**users**

| Kolom | Tipe | Constraint |
| --- | --- | --- |
| id | BIGINT | PK |
| role\_id | BIGINT | FK → roles.id, NOT NULL, ON DELETE RESTRICT |
| name | VARCHAR(100) | NOT NULL |
| email | VARCHAR(150) | NOT NULL, UNIQUE |
| password | VARCHAR(255) | NOT NULL (hash bcrypt) |
| remember\_token | VARCHAR(100) | NULL |
| created\_at, updated\_at | TIMESTAMP | NULL |

**categories**

| Kolom | Tipe | Constraint |
| --- | --- | --- |
| id | BIGINT | PK |
| name | VARCHAR(100) | NOT NULL |
| type | VARCHAR(12) | NOT NULL, CHECK (type IN ('pemasukan','pengeluaran')) |
| is\_active | BOOLEAN | NOT NULL, DEFAULT true |
| created\_by | BIGINT | FK → users.id, NOT NULL |
| created\_at, updated\_at | TIMESTAMP | NULL |
| (unik) | — | UNIQUE INDEX pada (type, LOWER(name)) |

**transactions**

| Kolom | Tipe | Constraint |
| --- | --- | --- |
| id | BIGINT | PK |
| category\_id | BIGINT | FK → categories.id, NOT NULL, ON DELETE RESTRICT |
| type | VARCHAR(12) | NOT NULL, CHECK (type IN ('pemasukan','pengeluaran')); harus sama dengan categories.type (divalidasi Form Request, BR-02) |
| amount | DECIMAL(15,2) | NOT NULL, **CHECK (amount > 0)** |
| transaction\_date | DATE | NOT NULL |
| description | VARCHAR(255) | NOT NULL |
| status | VARCHAR(25) | NOT NULL, DEFAULT 'draft', CHECK (status IN ('draft','menunggu\_verifikasi','terverifikasi','ditolak')) |
| rejection\_reason | TEXT | NULL |
| created\_by | BIGINT | FK → users.id, NOT NULL |
| verified\_by | BIGINT | FK → users.id, NULL |
| verified\_at | TIMESTAMP | NULL |
| deleted\_at | TIMESTAMP | NULL (soft delete) |
| created\_at, updated\_at | TIMESTAMP | NULL |

**transaction\_attachments**

| Kolom | Tipe | Constraint |
| --- | --- | --- |
| id | BIGINT | PK |
| transaction\_id | BIGINT | FK → transactions.id, NOT NULL, ON DELETE RESTRICT |
| original\_name | VARCHAR(150) | NOT NULL |
| stored\_name | VARCHAR(100) | NOT NULL, UNIQUE (UUID + ekstensi) |
| mime\_type | VARCHAR(50) | NOT NULL |
| size\_bytes | INTEGER | NOT NULL, CHECK (size\_bytes > 0 AND size\_bytes <= 2097152) |
| uploaded\_by | BIGINT | FK → users.id, NOT NULL |
| created\_at, updated\_at | TIMESTAMP | NULL |

**transaction\_audit\_logs** (tabel hanya-tambah; tanpa updated\_at)

| Kolom | Tipe | Constraint |
| --- | --- | --- |
| id | BIGINT | PK |
| transaction\_id | BIGINT | FK → transactions.id, NOT NULL, ON DELETE RESTRICT |
| user\_id | BIGINT | FK → users.id, NOT NULL |
| action | VARCHAR(30) | NOT NULL (`updated`, `deleted`, `submitted`, `verified`, `rejected`) |
| old\_values | JSONB | NULL |
| new\_values | JSONB | NULL |
| reason | TEXT | NULL (wajib pada edit/hapus transaksi terverifikasi) |
| created\_at | TIMESTAMP | NOT NULL |

### 10.2 ERD

```mermaid
erDiagram
  roles ||--o{ users : "memiliki"
  users ||--o{ categories : "membuat"
  users ||--o{ transactions : "mencatat (created_by)"
  users ||--o{ transactions : "memverifikasi (verified_by)"
  categories ||--o{ transactions : "mengelompokkan"
  transactions ||--o{ transaction_attachments : "memiliki bukti"
  transactions ||--o{ transaction_audit_logs : "dicatat"
  users ||--o{ transaction_audit_logs : "pelaku"
  users ||--o{ transaction_attachments : "mengunggah"
  roles { bigint id PK
    string name UK }
  users { bigint id PK
    bigint role_id FK
    string email UK }
  categories { bigint id PK
    string name
    string type }
  transactions { bigint id PK
    bigint category_id FK
    decimal amount
    date transaction_date
    string status
    bigint created_by FK
    bigint verified_by FK }
  transaction_attachments { bigint id PK
    bigint transaction_id FK
    string stored_name UK }
  transaction_audit_logs { bigint id PK
    bigint transaction_id FK
    bigint user_id FK
    jsonb old_values
    jsonb new_values }
```

### 10.3 Indeks yang disarankan

| Indeks | Tujuan |
| --- | --- |
| transactions (status, transaction\_date) | Filter daftar dan antrean verifikasi |
| transactions (type, transaction\_date) | Filter jenis dan rentang tanggal |
| transactions (category\_id) | Filter kategori dan pengecekan kategori terpakai |
| transactions (transaction\_date) WHERE status = 'terverifikasi' AND deleted\_at IS NULL (partial) | Perhitungan saldo, grafik, dan laporan |
| transactions (created\_by) | Transaksi per pengguna |
| transaction\_attachments (transaction\_id) | Memuat bukti per transaksi |
| transaction\_audit\_logs (transaction\_id, created\_at) | Riwayat satu transaksi |
| users (email) UNIQUE, categories (type, LOWER(name)) UNIQUE | Login dan keunikan kategori |

### 10.4 Contoh data dummy (fiktif)

**users** (password di seeder hanya untuk pengembangan; di produksi diambil dari `.env` dan diganti)

| id | role | name | email |
| --- | --- | --- | --- |
| 1 | bendahara | Rina Fiktif | bendahara@yakusa.test |
| 2 | ketua\_pengawas | Dimas Fiktif | ketua@yakusa.test |

**categories:** Iuran Anggota (pemasukan), Sponsor (pemasukan), Konsumsi Acara (pengeluaran), Cetak Spanduk (pengeluaran).

**transactions** (kumpulan data uji saldo, hasil **Rp 1.250.000** sesuai AC-06.1)

| id | Tanggal | Jenis | Kategori | Nominal (Rp) | Status | Masuk saldo |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | 2026-10-02 | pemasukan | Iuran Anggota | 2.000.000 | terverifikasi | Ya |
| 2 | 2026-10-05 | pemasukan | Sponsor | 500.000 | terverifikasi | Ya |
| 3 | 2026-10-09 | pengeluaran | Konsumsi Acara | 750.000 | terverifikasi | Ya |
| 4 | 2026-10-12 | pengeluaran | Cetak Spanduk | 500.000 | terverifikasi | Ya |
| 5 | 2026-10-15 | pemasukan | Sponsor | 300.000 | menunggu\_verifikasi | Tidak |
| 6 | 2026-10-16 | pengeluaran | Konsumsi Acara | 400.000 | ditolak | Tidak |
| 7 | 2026-10-18 | pengeluaran | Cetak Spanduk | 100.000 | draft | Tidak |

Perhitungan: (2.000.000 + 500.000) − (750.000 + 500.000) = **Rp 1.250.000**.

## 11. Rancangan Halaman/Layar

### 11.1 Daftar halaman dan navigasi

| Kode | Halaman | Isi utama | Role |
| --- | --- | --- | --- |
| PG-01 | Login | Email, password, tombol masuk | Publik |
| PG-02 | Dashboard | Saldo, ringkasan, grafik, pintasan | Keduanya |
| PG-03 | Daftar Kategori | Tabel kategori, tambah/ubah/hapus/nonaktifkan | Bendahara (Ketua: lihat) |
| PG-04 | Form Kategori | Nama, jenis | Bendahara |
| PG-05 | Daftar Transaksi | Filter, pencarian, tabel, paginasi | Keduanya |
| PG-06 | Form Transaksi | Tanggal, kategori, nominal, keterangan | Bendahara |
| PG-07 | Detail Transaksi | Data, status, bukti, riwayat, aksi | Keduanya |
| PG-08 | Antrean Verifikasi | Daftar menunggu verifikasi | Ketua/Pengawas |
| PG-09 | Laporan | Pilih periode, ringkasan, grafik, tabel | Keduanya |
| PG-10 | Jejak Audit | Log perubahan dengan filter | Ketua/Pengawas |

**Navigasi:** bilah atas (navbar Bootstrap) berisi Dashboard, Kategori, Transaksi, Laporan; Ketua/Pengawas melihat tambahan Verifikasi dan Jejak Audit; menu pengguna berisi Logout. Pada ponsel navbar menjadi *hamburger*. Menu yang tidak diizinkan tidak ditampilkan, tetapi tetap dijaga di server.

### 11.2 Wireframe teks

**PG-02 Dashboard**

```
+--------------------------------------------------------------+
| Navbar: Dashboard | Kategori | Transaksi | Laporan   [Logout] |
+--------------------------------------------------------------+
| [ Saldo: Rp 1.250.000 ] [ Pemasukan bln ini ] [ Pengeluaran ]|
| [ Menunggu verifikasi: 1 ]  (Ketua: tombol "Periksa")         |
+-------------------------------+------------------------------+
| Grafik batang: pemasukan vs   | Grafik donat: pengeluaran    |
| pengeluaran per bulan         | per kategori                 |
+-------------------------------+------------------------------+
| 5 transaksi terbaru: tanggal | kategori | nominal | status   |
+--------------------------------------------------------------+
```

**PG-06 Form Transaksi**

```
+------------------------------------------+
| Tambah Pemasukan / Pengeluaran           |
| Tanggal      [ 2026-10-02 ]              |
| Kategori     [ Iuran Anggota        v ]  |
| Nominal (Rp) [ 2000000 ]                 |
| Keterangan   [ ____________________ ]    |
| Bukti        [ Pilih berkas ] (JPG/PNG/PDF, maks 2 MB) |
| [ Simpan sebagai Draft ]  [ Batal ]      |
+------------------------------------------+
(pesan error tampil di bawah kolom yang salah)
```

**PG-08 Halaman Verifikasi**

```
+-------------------------------------------------------------+
| Antrean Verifikasi (1)                                      |
| Tgl | Jenis | Kategori | Nominal | Diajukan oleh | [Periksa]|
+-------------------------------------------------------------+
| Detail: data transaksi + pratinjau/unduh bukti              |
| Alasan penolakan: [ _____________________ ] (min. 10 huruf) |
| [ Setujui ]   [ Tolak ]                                     |
+-------------------------------------------------------------+
```

**PG-09 Laporan**

```
+-------------------------------------------------------------+
| Periode: [ 01-10-2026 ] s.d. [ 31-10-2026 ]  [ Tampilkan ]  |
| Total pemasukan: 2.500.000 | Total pengeluaran: 1.250.000    |
| Saldo akhir periode: 1.250.000                              |
| [ Grafik per bulan ]  [ Grafik per kategori ]               |
| Tabel transaksi terverifikasi (paginasi)                    |
| (opsional) [ Ekspor PDF ] [ Ekspor CSV ]                    |
+-------------------------------------------------------------+
```

## 12. Rancangan Endpoint (Tingkat Tinggi)

Aplikasi berbasis Blade (server-side rendering); "endpoint" berarti route web Laravel. Semua route kecuali login berada di grup `auth`. Pembatasan role memakai middleware `role:` dan Policy. B = Bendahara, K = Ketua/Pengawas.

| ID | Method | Path | Fungsi | Role |
| --- | --- | --- | --- | --- |
| EP-01 | GET, POST | /login | Tampilkan dan proses login | Publik |
| EP-02 | POST | /logout | Logout | B, K |
| EP-03 | GET | /dashboard | Dashboard | B, K |
| EP-04 | GET | /categories | Daftar kategori | B, K |
| EP-05 | GET, POST | /categories/create, /categories | Form dan simpan kategori | B |
| EP-06 | GET, PUT | /categories/{id}/edit, /categories/{id} | Ubah kategori | B |
| EP-07 | DELETE | /categories/{id} | Hapus kategori (ditolak bila terpakai) | B |
| EP-08 | PATCH | /categories/{id}/toggle | Aktif/nonaktifkan kategori | B |
| EP-09 | GET | /transactions | Daftar, filter, cari (query string) | B, K |
| EP-10 | GET, POST | /transactions/create, /transactions | Form dan simpan transaksi | B |
| EP-11 | GET | /transactions/{id} | Detail transaksi dan riwayat | B, K |
| EP-12 | GET, PUT | /transactions/{id}/edit, /transactions/{id} | Ubah transaksi (alasan wajib bila terverifikasi) | B |
| EP-13 | DELETE | /transactions/{id} | Soft delete transaksi | B |
| EP-14 | POST | /transactions/{id}/submit | Ajukan verifikasi | B |
| EP-15 | POST | /transactions/{id}/attachments | Unggah bukti | B |
| EP-16 | GET | /attachments/{id} | Lihat/unduh bukti (via controller, disk privat) | B, K |
| EP-17 | DELETE | /attachments/{id} | Hapus bukti | B |
| EP-18 | GET | /verifications | Antrean verifikasi | K |
| EP-19 | POST | /transactions/{id}/verify | Setujui | K |
| EP-20 | POST | /transactions/{id}/reject | Tolak dengan alasan | K |
| EP-21 | GET | /reports | Laporan dan grafik per periode | B, K |
| EP-22 | GET | /audit-logs | Jejak audit | K |
| EP-23 | GET | /reports/export?format=pdf\|csv | Ekspor laporan (opsional) | B, K |

Data grafik dikirim ke Blade sebagai variabel (`@json`), sehingga tidak ada API JSON terpisah. Semua route yang mengubah data memakai method POST/PUT/PATCH/DELETE dengan token CSRF.

## 13. Arsitektur, Tech Stack, dan Deployment

### 13.1 Arsitektur aplikasi

Monolit Laravel dengan pola MVC: Route → Middleware (auth, role) → Controller → Form Request (validasi) → Policy (otorisasi) → Model Eloquent → PostgreSQL. Observer pada model Transaction menulis audit log. Tampilan dirender oleh Blade. Tidak ada queue, WebSocket, microservices, atau SPA terpisah.

### 13.2 Tech stack: alasan dan risiko

| Komponen | Alasan | Risiko dan mitigasi |
| --- | --- | --- |
| PHP 8.3+ dan Laravel 11/12 | Konvensi jelas, fitur auth, validasi, ORM, dan migration sudah ada; dokumentasi luas | Kurva belajar pemula → ikuti urutan belajar 13.6; pastikan versi PHP image sesuai syarat Laravel |
| Composer | Standar pengelolaan dependency PHP | Versi tidak seragam antar anggota → commit `composer.lock` |
| PostgreSQL + Eloquent + migration | Mendukung CHECK, JSONB, partial index; migration membuat skema dapat diulang | Anggota terbiasa MySQL → pakai pgAdmin/psql; hati-hati tipe data dan kata kunci |
| Blade + Bootstrap 5 + Chart.js | Tanpa build front-end rumit, responsif, grafik sederhana | Breeze secara bawaan memakai Tailwind → lihat Asumsi A-05; CDN butuh internet → pin versi, siapkan salinan lokal |
| Laravel Breeze | Login, logout, hashing, throttle siap pakai | Bawaan menyediakan registrasi publik → dinonaktifkan (BR-13) |
| Middleware role + Policy/Gate | Pemeriksaan hak akses di server, mudah dijelaskan | Lupa memasang pada satu route → uji 403 per route (Bab 14) |
| Form Request | Validasi terpusat di backend | Aturan tersebar → satu Form Request per aksi |
| Laravel Storage disk privat | File tidak dapat diakses langsung lewat URL | Volume tidak persisten membuat bukti hilang → pakai volume Docker |
| Eloquent Observer | Audit trail otomatis di satu tempat | Alasan perubahan tidak tersedia di Observer → kirim lewat atribut sementara model dari controller |
| Docker Compose + Caddy/Nginx | Lingkungan seragam, HTTPS otomatis dengan Caddy | Izin folder dan konfigurasi jaringan → lihat 13.5 |
| Git dan GitHub | Kolaborasi dan riwayat | Konflik merge → branch per fitur, PR kecil |

**Asumsi A-05:** Setelah Breeze dipasang, tampilan Blade Tailwind bawaan diganti dengan layout Bootstrap 5; Bootstrap dan Chart.js dimuat dari CDN dengan versi dipin (atau salinan di `public/vendor`). Dengan begitu image Docker tidak memerlukan Node/npm.

### 13.3 Struktur folder

Selaras dengan struktur minimum tugas: seluruh aplikasi Laravel berada di `src/`, sedangkan `database/` di akar berisi artefak pendukung basis data (dump skema, ERD, contoh query). Migration dan seeder asli tetap di `src/database/`.

```
project/
├── src/                      # aplikasi Laravel
│   ├── app/
│   │   ├── Http/Controllers/     # Category, Transaction, Attachment, Verification, Report, AuditLog, Dashboard
│   │   ├── Http/Middleware/      # EnsureRole
│   │   ├── Http/Requests/        # Store/Update Category, Store/Update Transaction, Upload Attachment, Reject
│   │   ├── Models/               # User, Role, Category, Transaction, TransactionAttachment, TransactionAuditLog
│   │   ├── Observers/            # TransactionObserver
│   │   ├── Policies/             # CategoryPolicy, TransactionPolicy
│   │   └── Services/             # BalanceService (rumus saldo)
│   ├── database/migrations, seeders, factories
│   ├── resources/views/          # layouts, dashboard, categories, transactions, verifications, reports, audit
│   ├── routes/web.php
│   ├── tests/Feature/
│   └── public/
├── database/                 # dump skema, erd.md, contoh query
├── docker/                   # Caddyfile, entrypoint.sh
├── Dockerfile
├── compose.yaml
├── .dockerignore
├── .env.example
├── .gitignore
├── README.md
└── docs/
    ├── deployment.md
    └── testing.md
```

### 13.4 Paket Composer

| Paket | Fungsi | Jenis |
| --- | --- | --- |
| laravel/framework | Inti framework | Wajib |
| laravel/tinker | Konsol interaktif untuk memeriksa data | Wajib |
| laravel/breeze | Scaffolding login/logout dan hashing | Dev (kode dihasilkan lalu dipakai) |
| laravel/pint | Perapian gaya kode (PSR-12) | Dev |
| phpunit/phpunit | Menjalankan feature test | Dev |
| fakerphp/faker | Data dummy fiktif untuk seeder/factory | Dev |
| nunomaduro/collision | Pesan error CLI yang mudah dibaca | Dev |
| barryvdh/laravel-dompdf | Ekspor PDF (hanya bila FR-12 dikerjakan) | Opsional |

Driver PostgreSQL (`pdo_pgsql`) dipasang sebagai ekstensi PHP di Dockerfile, bukan lewat Composer.

### 13.5 Arsitektur deployment dan catatan Docker

```mermaid
flowchart LR
  B[Browser] --> D[DNS: keuangan.contoh.id]
  D --> P[Reverse proxy Caddy/Nginx\nHTTPS port 443]
  subgraph VPS Linux - Docker Compose
    P --> A[Container app\nPHP-FPM + Laravel]
    A --> DB[(Container db\nPostgreSQL)]
    DB --- V[(Volume pgdata)]
    A --- S[(Volume storage\nbukti privat)]
  end
```

Port yang terbuka ke internet hanya 80 dan 443 (service `web`). Service `db` tidak memiliki `ports:` sehingga hanya dapat dijangkau dari jaringan internal Compose. Caddy dipilih karena sertifikat HTTPS diterbitkan dan diperbarui otomatis (syarat: DNS sudah menunjuk ke IP VPS dan port 80/443 terbuka).

**Kerangka `compose.yaml`:**

```yaml
services:
  app:
    build: .
    restart: unless-stopped
    env_file: .env
    depends_on:
      db: { condition: service_healthy }
    volumes:
      - app_storage:/var/www/html/storage
  web:
    image: caddy:2
    restart: unless-stopped
    ports: ["80:80", "443:443"]
    volumes:
      - ./docker/Caddyfile:/etc/caddy/Caddyfile:ro
      - ./src/public:/var/www/html/public:ro
      - caddy_data:/data
    depends_on: [app]
  db:
    image: postgres:16
    restart: unless-stopped
    environment:
      POSTGRES_DB: ${DB_DATABASE}
      POSTGRES_USER: ${DB_USERNAME}
      POSTGRES_PASSWORD: ${DB_PASSWORD}
    volumes: [pgdata:/var/lib/postgresql/data]
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U ${DB_USERNAME}"]
      interval: 10s
      retries: 5
volumes: { pgdata: {}, app_storage: {}, caddy_data: {} }
```

**Catatan konfigurasi khas Laravel di Docker:**

| Topik | Catatan |
| --- | --- |
| Izin folder | `storage/` dan `bootstrap/cache/` harus dapat ditulis user `www-data`; atur `chown -R www-data:www-data` di Dockerfile atau entrypoint. Karena `storage` memakai volume, entrypoint perlu membuat subfolder `framework/{cache,sessions,views}` dan `logs`. |
| APP\_KEY | Dibuat sekali dengan `php artisan key:generate --show`, ditaruh di `.env` server; tidak dimasukkan ke image atau repository. Mengganti APP\_KEY membuat sesi/data terenkripsi lama tidak valid. |
| Migrasi | `php artisan migrate --force` dijalankan setelah container db sehat (lewat entrypoint atau manual `docker compose exec app ...`). Seeder produksi hanya untuk akun awal. |
| storage:link | Tidak diperlukan untuk bukti (disk privat, diakses lewat controller); tetap dijalankan bila ada aset publik di `storage/app/public`. |
| Koneksi DB | `DB_CONNECTION=pgsql`, `DB_HOST=db` (nama service, bukan localhost), `DB_PORT=5432`. |
| Produksi | `APP_ENV=production`, `APP_DEBUG=false`; jalankan `config:cache`, `route:cache`, `view:cache` setelah `.env` final. `composer install --no-dev --optimize-autoloader` pada build. |
| Berkas statis | Caddy perlu membaca `public/` (mount read-only) dan meneruskan `.php` ke `app:9000` lewat `php_fastcgi`. |
| .dockerignore | Kecualikan `.git`, `.env`, `vendor`, `node_modules`, `storage/logs`. |

**Requirement deployment yang dapat dicek:**

| ID | Requirement | Cara cek |
| --- | --- | --- |
| DEP-01 | `Dockerfile`, `compose.yaml`, dan `.dockerignore` ada di repository | Periksa repository |
| DEP-02 | Container app dan db berjalan | `docker compose ps` berstatus running/healthy |
| DEP-03 | Volume persisten untuk database dan bukti | Data tetap ada setelah `docker compose down` lalu `up -d` |
| DEP-04 | Restart policy `unless-stopped` | Restart VPS, container menyala kembali |
| DEP-05 | Secret hanya di `.env` server; `.env.example` tersedia | Review repository |
| DEP-06 | Log dapat diperiksa | `docker compose logs -f app` menampilkan log |
| DEP-07 | Proses build dan start terdokumentasi | `docs/deployment.md` memuat langkah dari clone sampai HTTPS aktif |
| DEP-08 | Domain/subdomain unik dengan HTTPS valid | Browser menampilkan gembok, tanpa peringatan sertifikat |
| DEP-09 | Database tidak diekspos ke internet | Pindai port 5432 dari luar VPS → tertutup |

**Perintah Docker yang wajib dipahami:**

| Perintah | Fungsi |
| --- | --- |
| `docker build -t nama:tag .` | Membangun image dari Dockerfile |
| `docker ps` / `docker ps -a` | Melihat container berjalan / semua container |
| `docker images` | Melihat daftar image |
| `docker logs -f <container>` | Melihat log container secara langsung |
| `docker exec -it <container> sh` | Masuk ke dalam container berjalan |
| `docker compose up -d` | Membangun/menyalakan semua service di latar belakang |
| `docker compose down` | Menghentikan dan menghapus container dan jaringan (volume tetap, kecuali memakai `-v`) |
| `docker compose ps` | Status service pada proyek Compose |
| `docker compose logs -f <service>` | Log service tertentu |
| `docker stats` | Pemakaian CPU/memori container |

### 13.6 Urutan belajar yang disarankan untuk pemula

| Urutan | Topik | Hasil |
| --- | --- | --- |
| 1 | Git dan GitHub: clone, branch, commit, pull request | Dapat bekerja di branch fitur |
| 2 | PHP dasar dan OOP (class, namespace) | Dapat membaca kode Laravel |
| 3 | Laravel: route, controller, Blade | Halaman sederhana tampil |
| 4 | Migration, Eloquent, relasi, seeder | Tabel dan data dummy terbentuk |
| 5 | Breeze, middleware, Policy/Gate | Login dan pembatasan role |
| 6 | Form Request dan validasi | Validasi backend berjalan |
| 7 | Upload file dan Storage disk privat | Bukti dapat diunggah dan diunduh aman |
| 8 | Eloquent Observer dan soft delete | Audit trail otomatis |
| 9 | Bootstrap 5 dan Chart.js | Tampilan responsif dan grafik |
| 10 | Docker dan Docker Compose | Aplikasi berjalan di container |
| 11 | VPS, DNS, HTTPS | Aplikasi online |

## 14. Rencana Pengujian

Pendekatan: (1) feature test PHPUnit untuk aturan bisnis dan hak akses, (2) uji manual terstruktur untuk UI, responsivitas, dan deployment. Hasil dicatat di `docs/testing.md` dengan kolom ID, hasil, tanggal, penguji, dan bukti (tangkapan layar).

### 14.1 Test case fungsional dan aturan bisnis

| ID | Terkait | Skenario | Hasil yang diharapkan | Jenis |
| --- | --- | --- | --- | --- |
| TC-01 | FR-01, BR-06 | Tambah kategori valid | Kategori tersimpan dan tampil | Otomatis |
| TC-02 | FR-01, BR-06 | Tambah kategori dengan nama duplikat pada jenis sama | Ditolak, pesan validasi | Otomatis |
| TC-03 | FR-01, BR-06 | Hapus kategori yang sudah dipakai transaksi | Ditolak; opsi nonaktifkan tersedia | Otomatis |
| TC-04 | FR-02, BR-01 | Simpan pemasukan nominal 0 dan −500 | Ditolak; tidak ada data tersimpan | Otomatis |
| TC-05 | FR-02, BR-02 | Pemasukan dengan kategori jenis pengeluaran | Ditolak | Otomatis |
| TC-06 | FR-02, BR-10 | Tanggal transaksi di masa depan | Ditolak | Otomatis |
| TC-07 | FR-03, BR-01 | Simpan pengeluaran valid | Tersimpan berstatus draft | Otomatis |
| TC-08 | FR-04, BR-07 | Unggah PDF 1 MB | Tersimpan; nama di disk berupa UUID | Otomatis |
| TC-09 | FR-04, BR-07 | Unggah .exe, .svg, dan berkas 3 MB | Semuanya ditolak | Otomatis |
| TC-10 | FR-04, BR-07 | Ubah nama berkas jadi `x.php.jpg` | Ditolak/dinetralkan; tidak dapat dieksekusi | Otomatis |
| TC-11 | BR-09 | Ajukan verifikasi tanpa bukti | Ditolak | Otomatis |
| TC-12 | FR-05, BR-03 | Ketua menyetujui transaksi menunggu verifikasi | Status terverifikasi; verified\_by dan verified\_at terisi | Otomatis |
| TC-13 | FR-05, BR-08 | Ketua menolak tanpa alasan / dengan alasan 5 karakter | Ditolak; dengan alasan ≥ 10 karakter berhasil | Otomatis |
| TC-14 | BR-03 | Verifikasi transaksi draft lewat request langsung | Ditolak (transisi tidak valid) | Otomatis |
| TC-15 | FR-06, BR-04 | Seed data 10.4 lalu buka dashboard | Saldo Rp 1.250.000 | Otomatis |
| TC-16 | FR-06, BR-04 | Transaksi draft/menunggu/ditolak ditambahkan | Saldo tidak berubah | Otomatis |
| TC-17 | BR-05, FR-11 | Edit transaksi terverifikasi tanpa alasan | Ditolak | Otomatis |
| TC-18 | BR-05, FR-11 | Edit nominal 200000→250000 dengan alasan | Status menunggu\_verifikasi; saldo turun/naik sementara; audit log berisi nilai lama/baru, alasan, pelaku, waktu | Otomatis |
| TC-19 | BR-11 | Hapus transaksi terverifikasi dengan alasan | Soft delete; keluar dari saldo; audit log tercatat | Otomatis |
| TC-20 | BR-12 | Bendahara mengedit transaksi menunggu verifikasi | Ditolak (terkunci) | Otomatis |
| TC-21 | FR-07 | Laporan periode 1–31 Okt 2026 | Total sama dengan perhitungan manual | Manual + otomatis |
| TC-22 | FR-07 | Periode tanpa data / tanggal awal > akhir | Pesan kosong / validasi | Manual |
| TC-23 | FR-09 | Filter jenis + status + rentang tanggal + kategori | Hasil sesuai seluruh filter; filter bertahan saat paginasi | Otomatis |
| TC-24 | FR-08 | Login valid, login salah, akses tanpa login, logout lalu tombol Kembali | Sesuai AC-08.1 sampai AC-08.4 | Manual |
| TC-25 | FR-10, NFR-05 | Buka semua halaman pada 360, 768, 1280 px | Tanpa scroll horizontal; navbar hamburger berfungsi | Manual |

### 14.2 Uji keamanan dan hak akses

| ID | Terkait | Skenario | Hasil yang diharapkan |
| --- | --- | --- | --- |
| TC-S01 | NFR-S03 | Login sebagai Ketua, akses route kategori (tambah/ubah/hapus), buat/ubah/hapus transaksi, unggah bukti | HTTP 403 |
| TC-S02 | NFR-S03 | Login sebagai Bendahara, akses `/verifications`, `/transactions/{id}/verify`, `/audit-logs` | HTTP 403 |
| TC-S03 | NFR-S03 | Tanpa login, akses `/dashboard` dan `/attachments/{id}` | Diarahkan ke login; tidak ada berkas terkirim |
| TC-S04 | NFR-S01 | Periksa kolom password di database | Berupa hash bcrypt `$2y$` |
| TC-S05 | NFR-S02 | Kirim request langsung (curl) dengan nominal negatif dan field kosong | Ditolak oleh backend |
| TC-S06 | NFR-S04 | Isi pencarian dengan `' OR 1=1 --` | Diperlakukan sebagai teks; hasil kosong, tidak ada error SQL |
| TC-S07 | NFR-S08 | Isi keterangan dengan `<script>alert(1)</script>` | Tampil sebagai teks; skrip tidak berjalan |
| TC-S08 | NFR-S08 | Kirim form tanpa token CSRF | HTTP 419 |
| TC-S09 | NFR-S05 | Periksa repository dan riwayat commit | Tidak ada `.env` atau secret; `.env.example` ada |
| TC-S10 | NFR-S06 | Akses langsung path berkas bukti lewat URL | Tidak dapat diakses tanpa route berotorisasi |
| TC-S11 | NFR-S10 | 6 login gagal beruntun | Percobaan ke-6 dibatasi (HTTP 429) |
| TC-S12 | NFR-S09 | Pindai port VPS dari luar | Hanya 80 dan 443 terbuka; 5432 tertutup; `APP_DEBUG=false` |
| TC-S13 | NFR-S07 | Review seeder dan data | Seluruh data fiktif |
| TC-S14 | FR-11 | Cari fitur ubah/hapus audit log | Tidak ada pada aplikasi |

### 14.3 Uji deployment dan non-fungsional

| ID | Terkait | Skenario | Hasil yang diharapkan |
| --- | --- | --- | --- |
| TC-D01 | DEP-02, DEP-06 | `docker compose ps` dan `docker compose logs app` | Service running/healthy; log terbaca |
| TC-D02 | DEP-03 | `docker compose down` lalu `up -d` | Data transaksi dan bukti tetap ada |
| TC-D03 | DEP-04, NFR-09 | Restart VPS | Container menyala kembali tanpa tindakan manual |
| TC-D04 | DEP-08 | Buka domain lewat `https://` | Sertifikat valid; `http://` dialihkan ke HTTPS |
| TC-N01 | NFR-01, NFR-02 | Seed 1.000 transaksi, ukur dashboard dan daftar | ≤ 3 detik; ≤ 15 query pada daftar |
| TC-N02 | NFR-03 | 3 anggota non-pengembang mencatat satu pemasukan + bukti | Selesai ≤ 2 menit tanpa bantuan |

---

**Bagian 3 selesai (Bab 10–14).** Berikutnya Bagian 4 (terakhir): Bab 15–18 (pembagian tugas dan strategi Git untuk 6 anggota, timeline 3 minggu, risiko/asumsi/pertanyaan terbuka, checklist kesesuaian dengan ketentuan tugas). Lanjut?

## 15. Pembagian Tugas Tim dan Strategi Git

**Asumsi A-06:** Nama anggota belum diketahui, sehingga memakai Anggota 1–6; ganti dengan nama sebenarnya. Setiap anggota memegang satu bagian vertikal (migration → model → controller → view → test) agar kontribusinya nyata dan dapat dijelaskan saat presentasi.

### 15.1 Pembagian tugas

| Anggota | Peran | Tanggung jawab (kebutuhan) | Wajib dijelaskan saat presentasi | Reviewer silang |
| --- | --- | --- | --- | --- |
| 1 | Koordinator dan DevOps | Repository dan aturan Git, Dockerfile, compose.yaml, Caddy, VPS, domain, HTTPS, `docs/deployment.md`, README (DEP-01 s.d. DEP-09) | Alur Docker Compose, volume, HTTPS, perintah Docker | Anggota 2 |
| 2 | Autentikasi, hak akses, layout | Breeze (registrasi dinonaktifkan), middleware `EnsureRole`, Policy dasar, layout Bootstrap responsif, dashboard (FR-08, FR-10) | Alur login, middleware vs Policy, hasil 403 | Anggota 3 |
| 3 | Data dan kategori | Migration roles/users/categories, seeder data fiktif, ERD dan `database/`, CRUD kategori (FR-01) | ERD, constraint, aturan kategori terpakai | Anggota 4 |
| 4 | Transaksi | Migration transactions, FR-02, FR-03, FR-09 (filter/cari), alur status (ajukan, edit, soft delete) | Diagram status, Form Request, query filter | Anggota 5 |
| 5 | Bukti, verifikasi, audit | FR-04 (upload aman), FR-05 (verifikasi), FR-11 (Observer, audit log) | Validasi file, penyimpanan privat, cara kerja Observer | Anggota 6 |
| 6 | Saldo, laporan, pengujian | `BalanceService`, FR-06, FR-07 (Chart.js, laporan), feature test, `docs/testing.md` | Rumus saldo, query agregat, hasil uji | Anggota 1 |

Aturan kontribusi: (1) setiap anggota menulis kode bagiannya sendiri; (2) setiap anggota me-review minimal satu Pull Request milik anggota lain (kolom reviewer silang); (3) setiap anggota menyiapkan penjelasan 3 menit untuk bagiannya; (4) pekerjaan lintas bagian dikerjakan berpasangan dan dicatat pada deskripsi PR.

### 15.2 Strategi Git

| Aspek | Ketentuan |
| --- | --- |
| Branch permanen | `main` (stabil, siap deploy) dan `develop` (integrasi) |
| Branch kerja | Satu branch per fitur dari `develop`, contoh: `feature/fr01-kategori`, `feature/fr04-upload-bukti`, `fix/saldo-pembulatan`, `docs/deployment` |
| Aturan push | Tidak ada push langsung ke `main` dan `develop`; semua lewat Pull Request |
| Pull Request | Judul mengikuti konvensi commit; deskripsi memuat ID kebutuhan (misal FR-04), cara menguji, dan tangkapan layar; minimal 1 persetujuan reviewer; selisih kode kecil (idealnya < 400 baris) |
| Merge | `feature/*` → `develop` setelah review; `develop` → `main` saat akhir milestone oleh Anggota 1 |
| Sinkronisasi | `git pull origin develop` ke branch kerja sebelum membuka PR; selesaikan konflik di branch sendiri |
| Konvensi commit | Format `jenis: ringkasan imperatif` dengan jenis `feat`, `fix`, `docs`, `test`, `refactor`, `chore`. Contoh: `feat: tambah validasi tipe dan ukuran bukti (FR-04)` |
| Keamanan | `.env`, `vendor/`, dan berkas unggahan masuk `.gitignore`; jangan commit secret; commit `composer.lock` |
| Definition of Done | Kode berjalan di Docker lokal; acceptance criteria fitur lulus; test terkait ditulis; PR disetujui; dokumentasi diperbarui bila perlu |

## 16. Timeline dan Milestone 3 Minggu

Tenggat akhir: **10 Desember 2026**. Rencana tiga minggu di bawah memakai pembagian standar; lihat 16.2 bila waktu tersisa kurang dari tiga minggu.

### 16.1 Rencana tiga minggu

| Minggu | Tanggal | Milestone | Keluaran (dapat diperiksa) | Fokus per anggota |
| --- | --- | --- | --- | --- |
| 1 | 19–25 Nov | **M1: MVP berjalan lokal** | Repository dan Docker lokal berjalan; login per role; kategori CRUD; transaksi draft dapat dibuat dan diajukan; seeder data fiktif | A1: Docker lokal. A2: login, role, layout. A3: migration + kategori. A4: form transaksi. A5: skema bukti. A6: `BalanceService` awal |
| 2 | 26 Nov–2 Des | **M2: Fitur lengkap** | Upload bukti, verifikasi, saldo otomatis, audit trail, filter/cari, grafik dan laporan, responsif; feature test BR utama | A4: filter dan alur edit/hapus. A5: upload, verifikasi, audit. A6: grafik, laporan, test. A2/A3: perapian UI dan data |
| 3 | 3–10 Des | **M3: Deployment, dokumentasi, presentasi** | Aplikasi online di VPS dengan HTTPS; `deployment.md`, `testing.md`, README final; uji keamanan dan hak akses selesai; latihan presentasi | A1: deploy. A6: eksekusi uji menyeluruh. Semua: dokumentasi bagian masing-masing dan latihan |

**Jadwal internal Minggu 3:** 3–4 Des deploy awal dan perbaikan bug; 5–6 Des uji keamanan, hak akses, dan performa; 7–8 Des pembekuan fitur (*feature freeze*) dan perapian dokumentasi; 9 Des latihan presentasi dan demo; 10 Des pengumpulan. Cadangan waktu: 1 hari (9 Des) tidak boleh dipakai untuk fitur baru.

### 16.2 Jadwal pemadatan (bila baru mulai pada 27 November 2026)

Per tanggal penyusunan PRD (26 November 2026) tersisa 14 hari sebelum tenggat. Bila pengerjaan baru dimulai 27 November, gunakan jadwal berikut dan tunda seluruh item Could.

| Periode | Target | Catatan |
| --- | --- | --- |
| 27–30 Nov | M1: login/role, kategori, transaksi draft+ajukan, Docker lokal, seeder | Semua anggota bekerja paralel pada bagiannya; deploy awal segera setelah login jalan |
| 1–4 Des | M2: bukti, verifikasi, saldo, audit, filter, grafik/laporan | Prioritaskan FR yang berstatus Must; FR-12 ditunda |
| 5–7 Des | M3: deployment HTTPS, uji keamanan/hak akses, dokumentasi | Feature freeze 7 Des |
| 8–9 Des | Perbaikan bug dan latihan presentasi | Tanpa fitur baru |
| 10 Des | Pengumpulan |  |

## 17. Risiko, Asumsi, dan Pertanyaan Terbuka

### 17.1 Risiko

| ID | Risiko | Dampak | Kemungkinan | Mitigasi |
| --- | --- | --- | --- | --- |
| R-01 | Waktu tersisa kurang dari rencana tiga minggu | Fitur tidak selesai | Tinggi | Pakai jadwal 16.2; kerjakan Must dulu; FR-12 ditunda |
| R-02 | Anggota pemula kesulitan memahami Laravel | Keterlambatan | Tinggi | Urutan belajar 13.6; kerja berpasangan; review silang |
| R-03 | Konflik merge karena banyak orang menyunting file yang sama (routes, layout) | Waktu terbuang | Sedang | Branch per fitur; PR kecil; satu pemilik `routes/web.php` per bagian dengan komentar pemisah |
| R-04 | Masalah izin folder `storage` dan volume di Docker | Aplikasi error 500 | Sedang | Entrypoint membuat folder dan chown; uji sejak M1 |
| R-05 | HTTPS gagal (DNS belum menyebar, port 80/443 tertutup) | Syarat deployment tidak terpenuhi | Sedang | Atur DNS di awal Minggu 3 atau lebih awal; cek firewall VPS |
| R-06 | Kebocoran secret ke repository | Keamanan | Sedang | `.gitignore`, `.env.example`, periksa sebelum push; ganti secret bila bocor |
| R-07 | Breeze Tailwind bertabrakan dengan Bootstrap | Tampilan rusak | Sedang | Asumsi A-05; Anggota 2 menggantikan layout sejak awal |
| R-08 | Lupa pemeriksaan hak akses pada route tertentu | Celah keamanan | Sedang | Test 403 per route (TC-S01, TC-S02); checklist route di PR |
| R-09 | Anggota tidak aktif | Bagian tidak selesai | Sedang | Reviewer silang paham bagian rekannya; koordinator memantau mingguan |
| R-10 | Satu anggota tidak memahami bagian sendiri saat presentasi | Penilaian individu rendah | Sedang | Penjelasan 3 menit per bagian dan latihan pada 9 Des |

### 17.2 Daftar asumsi

| ID | Asumsi |
| --- | --- |
| A-01 | Hanya dua role; akun dibuat lewat seeder, tanpa registrasi publik |
| A-02 | Satu organisasi dan satu Bendahara aktif; Bendahara melihat seluruh transaksi |
| A-03 | Saldo negatif diperbolehkan tetapi ditandai peringatan |
| A-04 | Tiga modul CRUD utama: Kategori, Transaksi, Bukti |
| A-05 | Layout Bootstrap 5 menggantikan tampilan Tailwind bawaan Breeze; Bootstrap dan Chart.js lewat CDN berversi dipin |
| A-06 | Anggota tim ditulis Anggota 1–6 sampai nama diketahui |
| A-07 | Mata uang Rupiah, tanpa multi-mata-uang; zona waktu Asia/Jakarta |
| A-08 | Caddy dipakai sebagai reverse proxy karena HTTPS otomatis; Nginx dapat menggantikan |
| A-09 | VPS dan domain/subdomain disediakan atau dibeli tim dan sudah tersedia sebelum Minggu 3 |
| A-10 | Aturan bisnis tambahan BR-02, BR-05, BR-08, BR-09, BR-10, BR-12, dan BR-13 adalah penjabaran asumsi (lihat kolom sumber pada 8.1) |

### 17.3 Pertanyaan terbuka

| ID | Pertanyaan | Ditujukan ke | Berdampak pada |
| --- | --- | --- | --- |
| Q-01 | Apakah struktur folder wajib persis `src/` dan `database/` di akar, atau aplikasi Laravel boleh berada di akar proyek? | Dosen | 13.3 |
| Q-02 | Apakah VPS dan domain disediakan kampus atau harus disiapkan sendiri oleh kelompok? | Dosen | A-09, R-05 |
| Q-03 | Apakah ekspor PDF/CSV diharapkan atau cukup tampilan laporan di web? | Dosen | FR-12 |
| Q-04 | Apakah boleh ada lebih dari satu akun per role (misal dua Bendahara)? | Dosen/tim | A-02, BR-13 |
| Q-05 | Apakah kebijakan verifikasi ulang setelah edit transaksi terverifikasi dapat diterima, atau ada ketentuan lain (misalnya hanya pembatalan)? | Dosen | BR-05, BR-11 |
| Q-06 | Bagaimana format demo dan presentasi (durasi, jumlah anggota yang bicara, tanya jawab individu)? | Dosen | 15.1, R-10 |
| Q-07 | Apakah ada batas maksimum nominal atau anggaran per periode yang perlu dimodelkan? | Tim | BR-01 |
| Q-08 | Apakah ada ketentuan format laporan (kop, periode, tanda tangan) yang harus diikuti? | Dosen | FR-07 |
| Q-09 | Tanggal mulai efektif pengerjaan kelompok untuk menyesuaikan jadwal 16.1 atau 16.2? | Tim | 16 |

## 18. Checklist Kesesuaian dengan Ketentuan Tugas

Kolom **Status PRD** menunjukkan apakah ketentuan sudah tercakup dalam rancangan. Kolom **Implementasi** diisi tim saat pengerjaan (☐ belum, ☑ selesai).

| No | Ketentuan | Bagian PRD | Status PRD | Implementasi |
| --- | --- | --- | --- | --- |
| 1 | CRUD kategori transaksi | FR-01, TC-01–TC-03 | Tercakup | ☐ |
| 2 | Pencatatan pemasukan | FR-02, TC-04–TC-06 | Tercakup | ☐ |
| 3 | Pencatatan pengeluaran | FR-03, TC-07 | Tercakup | ☐ |
| 4 | Upload bukti transaksi | FR-04, 8.5, TC-08–TC-10 | Tercakup | ☐ |
| 5 | Verifikasi oleh Ketua/Pengawas | FR-05, 8.2, TC-12–TC-14 | Tercakup | ☐ |
| 6 | Saldo otomatis dari transaksi terverifikasi | FR-06, 8.4, TC-15–TC-16 | Tercakup | ☐ |
| 7 | Grafik dan laporan keuangan | FR-07, PG-09, TC-21–TC-22 | Tercakup | ☐ |
| 8 | Login, logout, dashboard | FR-08, PG-01, PG-02, TC-24 | Tercakup | ☐ |
| 9 | Pencarian dan filter (tanggal, kategori, status, jenis) | FR-09, TC-23 | Tercakup | ☐ |
| 10 | Desain responsif | FR-10, NFR-05, TC-25 | Tercakup | ☐ |
| 11 | Nominal positif | BR-01, 10.1 (CHECK), TC-04 | Tercakup | ☐ |
| 12 | Saldo hanya dari transaksi terverifikasi | BR-04, TC-15, TC-16 | Tercakup | ☐ |
| 13 | Audit trail perubahan transaksi terverifikasi | BR-05, FR-11, 10.1, TC-17–TC-19 | Tercakup | ☐ |
| 14 | Password di-hash (bcrypt/argon2) | NFR-S01, TC-S04 | Tercakup | ☐ |
| 15 | Validasi input di backend | NFR-S02, 13.2 (Form Request), TC-S05 | Tercakup | ☐ |
| 16 | Pemeriksaan hak akses di server | 5.3, NFR-S03, TC-S01–TC-S03 | Tercakup | ☐ |
| 17 | ORM/parameterized query | NFR-S04, TC-S06 | Tercakup | ☐ |
| 18 | Secret di `.env`, ada `.env.example` | NFR-S05, DEP-05, TC-S09 | Tercakup | ☐ |
| 19 | Upload divalidasi dan disimpan aman | NFR-S06, 8.5, TC-S10 | Tercakup | ☐ |
| 20 | Tidak ada data pribadi nyata | NFR-S07, 10.4, TC-S13 | Tercakup | ☐ |
| 21 | Tech stack sesuai (Laravel, PostgreSQL, Blade, Bootstrap, Chart.js, Breeze) | 13.2 | Tercakup | ☐ |
| 22 | Minimal 5 tabel dan 3 modul CRUD | 10.1, A-04 | Tercakup | ☐ |
| 23 | ERD Mermaid | 10.2 | Tercakup | ☐ |
| 24 | Dockerfile, compose.yaml, .dockerignore | DEP-01, 13.5 | Tercakup | ☐ |
| 25 | Container app dan db berjalan, volume persisten, restart policy | DEP-02 s.d. DEP-04, TC-D01–TC-D03 | Tercakup | ☐ |
| 26 | `docker logs` dapat diperiksa | DEP-06, TC-D01 | Tercakup | ☐ |
| 27 | Build dan start terdokumentasi | DEP-07, 13.3 (`docs/deployment.md`) | Tercakup | ☐ |
| 28 | VPS Linux, domain unik, HTTPS valid | DEP-08, TC-D04 | Tercakup | ☐ |
| 29 | Database tidak diekspos ke internet | DEP-09, TC-S12 | Tercakup | ☐ |
| 30 | Struktur file minimum proyek | 13.3 | Tercakup | ☐ |
| 31 | `docs/testing.md` dan rencana pengujian | Bab 14 | Tercakup | ☐ |
| 32 | Git dan GitHub, branch per fitur, commit bermakna | 15.2 | Tercakup | ☐ |
| 33 | Kontribusi nyata 6 anggota | 15.1 | Tercakup | ☐ |
| 34 | Perintah Docker dipahami anggota | 13.5 (tabel perintah) | Tercakup | ☐ |
| 35 | Tenggat 10 Desember 2026 | Bab 16 | Tercakup (berisiko, lihat R-01) | ☐ |

---

**PRD selesai (Bab 1–18).** Pertanyaan terbuka Q-01 sampai Q-09 sebaiknya dikonfirmasi ke dosen/tim sebelum pengerjaan dimulai.
