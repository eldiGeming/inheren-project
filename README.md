# Inheren: Sertifikasi + Audit Internal

Satu instalasi Laravel berisi dua aplikasi:

| URL | Aplikasi | Login |
| --- | --- | --- |
| `/` | Company profile Inheren | publik |
| `/login`, `/company`, `/certification`, `/client`, ... | **Sertifikasi** (data PT, standar, sertifikat + QR, verifikasi, Data Client) | akun tabel `users` |
| `/verify/{kode}` | Halaman verifikasi sertifikat | publik |
| `/audit-internal` | **Audit Internal** (6 tahap audit, CAR, rekap, PDF, dashboard admin) | akun tabel `audit_users` |

Contoh produksi: `inheren.com` = sertifikasi, `inheren.com/audit-internal` = audit internal.

Kedua aplikasi berbagi database, session, dan build Vite, tetapi **akunnya terpisah**: login sertifikasi tidak bisa membuka halaman audit dan sebaliknya (guard `web` vs guard `audit`). Seseorang boleh login ke keduanya di browser yang sama; logout audit tidak mengeluarkan login sertifikasi.

## Untuk tim deploy: update server dari branch `main`

Kebutuhan server: **PHP 8.2, 8.3, atau 8.4** (sama dengan aplikasi sertifikasi sebelumnya, Laravel 11; server inheren.com memakai PHP 8.3) dengan ekstensi `imagick` (QR dan gambar sertifikat), `gd`, `pdo_mysql`, `mbstring`, `zip`, `intl`, `fileinfo`, `dom`, `openssl`; Composer. **Node tidak dibutuhkan di server**: hasil build CSS/JS/font (`public/build`) sudah ikut di repo.

```bash
git pull origin main
composer install --no-dev --optimize-autoloader   # wajib setiap kali composer.lock berubah
php artisan migrate --force             # hanya menambah 7 tabel audit, tabel sertifikasi tidak diubah
php artisan db:seed --class=AuditInternalSeeder --force   # sekali saja: akun admin audit, password acak dicetak di terminal
php artisan optimize
```

Lalu buka `https://domain/audit-internal`, login sebagai `admin` dengan password dari langkah seeder, dan buat akun auditor dari menu **Akun Auditor**. Semua halaman audit wajib login: membuka `/audit-internal` tanpa login diarahkan ke `/audit-internal/login`. Akun audit terpisah dari akun sertifikasi (akun `users` sertifikasi tidak bisa dipakai di sini).

Catatan:

- `.env` produksi tidak perlu variabel baru, tetapi pastikan `APP_ENV=production` dan **`APP_DEBUG=false`**. Dengan `APP_DEBUG=true` setiap error menampilkan path server, potongan kode, dan isi request ke pengunjung. Modul audit selalu berjalan dalam Bahasa Indonesia dan zona waktu Asia/Jakarta, apa pun `APP_LOCALE`/`APP_TIMEZONE` sertifikasi.
- Logo PT audit disimpan di `public/storage/audit-internal`, sama seperti upload sertifikasi yang langsung ditulis ke `public/storage`. Tidak perlu `storage:link`, cukup folder `public/storage` bisa ditulis oleh PHP.
- Nama cookie session sama dengan aplikasi sertifikasi sebelumnya, jadi pengguna yang sedang login tidak perlu login ulang.
- Migrasi audit bisa dibatalkan dengan `php artisan migrate:rollback` (satu batch, hanya menghapus 7 tabel audit).

Bila muncul `Class "Pdo\Mysql" not found` di `config/database.php`: server masih menjalankan kode versi 22 November (Laravel 13, butuh PHP 8.3+) atau `vendor/` belum diperbarui. Jalankan `git pull origin main` lalu `composer install --no-dev --optimize-autoloader` dan `php artisan optimize:clear`, kemudian ulangi `php artisan migrate --force`. Cek versi PHP dengan `php -v`; kalau perintah `php` di SSH berbeda dengan versi PHP website (umum di cPanel), pakai binary versi yang sama, misalnya `/opt/cpanel/ea-php82/root/usr/bin/php artisan migrate --force`.

Bila halaman `/audit-internal/login` menampilkan `Vite manifest not found at: .../public/build/manifest.json`: server masih memakai kode sebelum 23 November 2026, saat `public/build` belum ikut di repo. Jalankan `git pull origin main` lalu `php artisan optimize:clear`, kemudian pastikan file `public/build/manifest.json` ada.

## Struktur kode

| Bagian | Sertifikasi | Audit Internal |
| --- | --- | --- |
| Route | `routes/web.php`, `routes/auth.php` | `routes/audit-internal.php` (prefix `/audit-internal`, nama route `audit.*`) |
| Controller | `app/Http/Controllers/*Controller.php`, `Auth/*` | `app/Http/Controllers/AuditInternal/*`, `app/Livewire/**` |
| Model | `User`, `Company`, `TypeCertificate`, `Certification`, `Client`, `ClientAttachment` | `AuditUser`, `AuditCompany`, `Audit`, `AuditDepartment`, `ChecklistItem`, `CorrectiveAction`, `RecapEntry` |
| Tabel | `users`, `companies`, `type_certificates`, `certifications`, `clients`, `client_attachments` | `audit_users`, `audit_companies`, `audits`, `audit_departments`, `checklist_items`, `corrective_actions`, `recap_entries` |
| View | `resources/views/{auth,certification,client,company,typeCertificate,layouts,profile}` | `resources/views/{audit,livewire,pdf,partials}`, `components/audit/*` |
| CSS/JS | `public/assets` (tema Bootstrap), `resources/css/app.css` + `resources/js/app.js` (halaman auth Breeze) | `resources/css/audit.css` + `resources/js/audit.js` |
| Test | `tests/Feature/Auth`, `tests/Feature/ProfileTest.php`, `tests/*/ExampleTest.php` | `tests/Feature/AuditInternal/*` |

Penghubung kedua aplikasi:

- `config/auth.php`: guard `audit` dengan provider `audit_users`.
- `app/Http/Middleware/SetAuditInternalContext.php`: dipasang di semua route audit dan sebagai persistent middleware Livewire; mengaktifkan guard `audit`, locale `id`, dan zona waktu Asia/Jakarta.
- `bootstrap/app.php`: tamu halaman audit diarahkan ke login audit, dan halaman yang dituju disimpan di kunci session sendiri (`audit.url.intended`) supaya tidak mengganggu redirect login sertifikasi.
- `config/livewire.php`: halaman Livewire memakai layout `audit.layouts.app`, bukan layout Bootstrap sertifikasi.
- `config/filesystems.php`: disk `local` tetap di `storage/app` (lokasi file sertifikasi sejak awal); disk `audit` untuk logo audit.

## Penggabungan branch (22 November 2026) dan alasannya

Sebelumnya audit internal ada di branch `internal-audit` dengan histori terpisah dari `main`, sehingga pull branch itu menghilangkan aplikasi sertifikasi. Sekarang `internal-audit` sudah di-merge ke `main` (histori kedua branch tetap ada) dan `main` adalah satu-satunya branch untuk deploy.

1. **Laravel 11 ke 13** untuk seluruh aplikasi (audit memakai Laravel 13 + Livewire 4). Paket sertifikasi tetap dipakai dengan versi yang mendukung Laravel 13: openspout 4.33 (export rekap), TCPDF 6.11 + FPDI 2.6 (PDF sertifikat), simple-qrcode 4.2, milon/barcode 13.6, inertia-laravel 3.7, Breeze 2.4. `spatie/laravel-ignition` (dev) dihapus karena tidak mendukung Laravel 13 dan Laravel sudah punya halaman error sendiri. **Dibatalkan pada 23 November 2026**, lihat bagian berikut.
2. **Tailwind 3 ke 4** untuk CSS halaman auth Breeze sertifikasi, karena satu project hanya bisa memasang satu versi Tailwind. Pengaturan lama (font Figtree, `@tailwindcss/forms`, path template) dipindah ke `resources/css/app.css`, plus gaya bawaan Tailwind 3 yang berubah di versi 4. Hasilnya dibandingkan per piksel dengan build lama: 0,00% berbeda. `tailwind.config.js` dan `postcss.config.js` dihapus.
3. **Akun dan tabel audit dipisah** (`audit_users`, `audit_companies`) karena sertifikasi sudah memakai `users` dan `companies` dengan struktur lain.
4. **Konfigurasi yang dipertahankan dari sertifikasi**: disk `local` di `storage/app`, timezone default `UTC`, jadwal `reminder:certification` di `routes/console.php`, middleware `HandleAppearance` dan trust proxies, migrasi dasar `0001_*` (sudah berjalan di produksi).

## Kembali ke Laravel 11 / PHP 8.2 (23 November 2026)

Di server, `php artisan migrate` gagal dengan `Class "Pdo\Mysql" not found` (`config/database.php` baris 63). Penyebabnya kenaikan ke Laravel 13: config bawaannya memakai kelas `Pdo\Mysql` yang baru ada di PHP 8.4 (di PHP 8.3 disediakan polyfill dari `vendor/` Laravel 13), sedangkan server menjalankan PHP yang dipakai aplikasi sertifikasi, sehingga `composer install` untuk Laravel 13 tidak bisa berjalan dan `vendor/` lama tetap dipakai. Karena itu seluruh aplikasi dikembalikan ke versi bawaan sertifikasi:

1. **Laravel 11** (11.57.1) dengan **PHP ^8.2**. `composer.json` mengunci `config.platform.php` ke `8.2.0`, sehingga `composer update` di laptop PHP 8.3 tetap memilih paket yang jalan di PHP 8.2. Paket ikut turun: tinker 2.11, PHPUnit 11.5, spatie/simple-excel 3.7, milon/barcode 12.1 dan openspout 4.28.5 (sama persis dengan sertifikasi). `laravel/pao` (dev, butuh PHP 8.3) dihapus. Livewire 4, dompdf, Boost, inertia-laravel 3.7, dan Breeze 2.4 tetap karena mendukung Laravel 11 dan PHP 8.2.
2. **Kode audit disesuaikan**: `config/database.php` kembali memakai `PDO::MYSQL_ATTR_SSL_CA`; atribut model Laravel 12/13 (`#[Fillable]`, `#[Hidden]`, `#[Scope]`) diganti `$fillable`, `$hidden`, dan method `scopeXxx()`; konstanta bertipe (`const string`, fitur PHP 8.3) di `SetAuditInternalContext` dan `Livewire\Auth\Login` dijadikan konstanta biasa.
3. **Config bawaan framework kembali ke milik sertifikasi**: `app`, `cache`, `logging`, `mail`, `queue`, `services`, `session` (versi Laravel 13 memakai kunci yang tidak dibaca Laravel 11, misalnya `services.postmark.key` dan `max_files` untuk log harian, serta driver yang tidak ada di Laravel 11). `.env.example` kembali memakai `MAIL_ENCRYPTION`. `auth`, `filesystems`, `livewire`, dan `database` tetap versi gabungan karena berisi pengaturan modul audit.
4. Script `composer dev` memakai `concurrently` (serve + queue + vite) karena `php artisan dev` hanya ada di Laravel 13.

Untuk pengembangan berikutnya: jangan pakai sintaks PHP 8.3+ (konstanta bertipe, dll.) atau API khusus Laravel 12/13. Cek cepat dengan PHP 8.2: `php -l` pada file yang diubah dan `php vendor/bin/phpunit`.

## Menjalankan di lokal (XAMPP)

```bash
composer install            # di laptop tanpa imagick: composer install --ignore-platform-req=ext-imagick
npm install
cp .env.example .env
php artisan key:generate
# isi DB_* di .env (MariaDB/MySQL), lalu:
php artisan migrate
php artisan db:seed --class=AuditInternalSeeder   # akun demo audit + 2 audit contoh
npm run build
php artisan serve           # http://localhost:8000 dan http://localhost:8000/audit-internal
```

Akun demo audit (hanya dibuat di luar production):

| Role | Username | Password |
| --- | --- | --- |
| Admin | `admin` | `admin123` |
| Auditor | `auditor` | `auditor123` |

Perintah lain:

```bash
php artisan test --compact        # semua test (sertifikasi + audit)
vendor/bin/pint --dirty           # rapikan format PHP yang diubah
```

---

# Audit Internal (`/audit-internal`)

Aplikasi web untuk mengelola audit internal: identitas audit, checklist per departemen, daftar periksa, CAR (Corrective Action Request), rekap kepatuhan, dan kesimpulan audit, lengkap dengan export PDF dan dashboard admin.

Acuan: prototype `Requirement_Auditor/Internal_audit.txt` (sama dengan [halaman referensi](https://sites.google.com/view/audit-internal-inheren/full-page-embed)) dan daftar perubahan klien `Requirement_Auditor/Menu.docx`. Bila keduanya berbeda, `Menu.docx` yang dipakai. Folder `Requirement_Auditor` tidak ikut di-commit karena repo ini publik.

## Fitur

| Menu | Isi |
| --- | --- |
| Login | Username **atau** email. Hanya 2 role: Admin dan Auditor. Dibatasi 5 percobaan per menit, akun nonaktif ditolak. |
| Daftar Audit | Auditor melihat audit miliknya, admin melihat semua. Cari PT / no. audit, buat audit baru, hapus audit. |
| 1. Identitas Audit | Client/PT, no. audit, tanggal, tujuan, upload logo, tabel Departemen / Auditee / Auditor. |
| 2. Checklist Audit | Pilih departemen, criteria bisa lebih dari satu, tabel awal hanya berisi pertanyaan, Hasil Pemeriksaan di kolom paling kanan (Sesuai / Tidak Sesuai lalu Major, Minor, Observasi). Import dan export **hanya Excel (.xlsx)** dengan layout template, download template. |
| 3. Daftar Periksa | Lembar formal per departemen (1 departemen = 1 PDF), criteria per item, ringkasan, tanda tangan. |
| 4. CAR | Otomatis dari setiap temuan Tidak Sesuai. Bagian A sampai E, dengan **C Tindakan Koreksi** dan **D Tindakan Pencegahan** dipisah. Logo tampil. Export PDF **per CAR** (tombol di atas tiap lembar) atau semua CAR dalam 1 file. Lembar CAR yang dipilih dari daftar atas, bar "Lompat ke" yang menempel saat scroll, atau yang sedang dibaca mendapat bingkai navy 3px; lembar di bawah kursor 2px. |
| 5. Rekap Audit | Hitung otomatis per departemen (Total, Sesuai, Major, Minor, Obs, % kepatuhan) + baris rekap manual. PDF landscape. |
| 6. Kesimpulan Audit | Pengganti menu Arsip: tabel rekap, semua CAR yang sudah diisi, pernyataan akhir tim auditor. PDF. |
| Admin | **Dashboard**: 6 angka utama (PT, auditor, kepatuhan, CAR terbuka, CAR lewat target, CAR selesai), status tindak lanjut CAR (selesai / dalam proses / lewat target / belum ada rencana), temuan per kategori, **tindak lanjut terdekat** (CAR terbuka urut tanggal target, klik langsung ke lembar CAR-nya), peringkat kepatuhan PT, **PT hasil audit terbaik**, audit per bulan (6 bulan), beban kerja auditor, audit terbaru. **Akun auditor**: CRUD, switch aktif/nonaktif, tombol **Salin akun** (nama, username, email, password, link login) untuk dikirim ke auditor. Dokumen CAR per PT (lihat detail dan hapus). |

Semua isian tersimpan otomatis ke server saat kursor pindah dari kolom (indikator "Tersimpan otomatis" di kanan atas). Selama mengetik, isian juga disimpan sebagai **draft di browser** (localStorage, `resources/js/drafts.js`). Bila halaman di-reload, tab tertutup, atau koneksi putus sebelum tersimpan, draft dipulihkan saat halaman dibuka lagi lalu dikirim ke server; indikator berubah menjadi "Draft tersimpan di perangkat" selama ada isian yang baru tersimpan lokal. Draft hanya ada di browser yang sama, dihapus begitu server menerimanya, dan kedaluwarsa setelah 7 hari. Kolom password dan pencarian tidak pernah disimpan.

**Rumus kepatuhan** (sama dengan prototype): `Sesuai / jumlah pertanyaan terisi x 100`, dibulatkan. Pertanyaan yang belum diperiksa tetap dihitung. Nomor CAR berurutan lintas departemen (CAR-001, CAR-002, ...) mengikuti urutan departemen dan item. Peringkat PT memakai audit **terbaru** tiap PT.

## Arsitektur

- **Laravel 11** (PHP 8.2+), **Livewire 4** (class-based component) dengan Alpine bawaan Livewire, **Tailwind CSS 4** lewat Vite.
- **MariaDB/MySQL**. Tabel: `audit_users`, `audit_companies` (PT + logo), `audits`, `audit_departments`, `checklist_items`, `corrective_actions`, `recap_entries`.
- PDF: `barryvdh/laravel-dompdf` (dibuat di server, font DejaVu Sans dengan subsetting, sekitar 30 sampai 50 KB per file).
- Spreadsheet: `spatie/simple-excel` (OpenSpout).
- Ikon: Phosphor (MIT), file SVG disalin ke `resources/svg/ph`, dipanggil dengan `<x-icon name="..." />`. Font Plus Jakarta Sans (SIL OFL) di-host sendiri: file woff2 di `resources/fonts/plus-jakarta-sans`, dimuat lewat `@font-face` di `resources/css/audit.css`.
- **Hasil build Vite (`public/build`) di-commit** karena server cPanel tidak menjalankan `npm run build`. Setiap kali mengubah CSS/JS (`resources/css`, `resources/js`) atau class Tailwind di Blade, jalankan `php artisan view:clear && npm run build` lalu commit `public/build` bersama perubahannya.
- Laravel Boost terpasang (dev) untuk panduan AI: `CLAUDE.md`, `AGENTS.md`, `.claude/skills`, `.mcp.json`.

File kunci:

| Lokasi | Isi |
| --- | --- |
| `routes/audit-internal.php` | Semua route audit (prefix `/audit-internal`, nama `audit.*`). |
| `app/Http/Middleware/SetAuditInternalContext.php` | Guard `audit`, Bahasa Indonesia, Asia/Jakarta untuk semua request audit. |
| `app/Support/AuditReport.php` | Satu-satunya sumber angka rekap, kepatuhan, dan nomor CAR (dipakai halaman dan PDF). |
| `app/Support/AuditSteps.php` | Urutan 6 menu audit. |
| `app/Support/ChecklistSpreadsheet.php` | Import/export checklist Excel (.xlsx) dan template. |
| `resources/js/drafts.js` | Draft isian di localStorage agar tidak hilang saat reload. |
| `resources/js/car-spy.js` | Penanda lembar CAR aktif (klik dari atas / sedang dibaca saat scroll). |
| `resources/js/clipboard.js`, `components/copy-button.blade.php` | Salin teks ke clipboard (dengan cadangan untuk hosting tanpa HTTPS). |
| `app/Enums/CarProgress.php` | Status tindak lanjut CAR untuk dashboard (lewat target, belum ada rencana, dalam proses, selesai). |
| `app/Livewire/Audits/*` | Halaman 6 tahap audit + daftar audit. `AuditStep.php` = base class (otorisasi, data dibatasi per audit). |
| `app/Livewire/Admin/*` | Dashboard admin, akun auditor, register CAR. |
| `app/Policies/AuditPolicy.php` | Admin boleh semua, auditor hanya audit miliknya. |
| `resources/views/audit/layouts/*` | Layout aplikasi dan halaman login audit. |
| `resources/views/livewire/**` | Tampilan halaman. |
| `resources/views/pdf/**` | Template PDF. |
| `resources/css/audit.css` | Design token (warna navy `brand-900` = `#0f294a`, radius, komponen tombol/field/tabel). Hanya memindai file audit. |
| `resources/views/components/{severity,compliance,car-status,stat-strip,empty-state}.blade.php` | Penanda kategori temuan (3 bar), meter kepatuhan, status CAR, baris angka ringkasan, tampilan kosong. |
| `database/seeders/AuditInternalSeeder.php` | Akun admin produksi (password acak) atau akun demo + audit contoh. |
| `lang/id/validation.php` | Pesan validasi Bahasa Indonesia. |

Tombol "Isi cepat akun demo" di halaman login hanya muncul bila `APP_ENV=local`.

## Mengubah konten

- Teks halaman: file Blade di `resources/views/livewire/...` (Bahasa Indonesia langsung di template).
- Label hasil, kategori temuan, status CAR: `app/Enums/*.php`.
- Nama dan urutan menu audit: `app/Support/AuditSteps.php`.
- Kalimat catatan otomatis rekap: `AuditReport::autoNote()`.
- Kop dan isi PDF: `resources/views/pdf/*.blade.php`.
- Warna dan gaya: token di `resources/css/audit.css` lalu `npm run build`, dan commit folder `public/build` (server tidak mem-build sendiri).
- Kolom template Excel: `ChecklistSpreadsheet::HEADER` (kolom dibaca berdasarkan posisi: No, Pertanyaan, Catatan, Hasil, Kategori).

## Penyimpangan dari prototype / referensi (dan alasannya)

1. **Urutan menu** mengikuti `Menu.docx`: 4 = CAR, 5 = Rekap (prototype: 4 Rekap, 5 CAR).
2. **Banyak audit, tersimpan di database.** Prototype hanya satu sesi di localStorage browser. Karena itu "Kosongkan Form", "Isi Data Contoh", dan "Sinkron Sesi PT Aktif" diganti dengan Daftar Audit (buat/hapus audit) dan seeder data demo.
3. **Tombol akun demo** di login hanya tampil di mode lokal, dan pilihan "Auditee" dihapus (`Menu.docx`: hanya 2 role).
4. **Lupa password** menampilkan petunjuk menghubungi admin. Admin mengganti password dari menu Akun Auditor. Reset lewat email belum dibuat karena SMTP belum ada.
5. **Password tidak pernah ditampilkan** di tabel admin (prototype menampilkannya sebagai teks biasa). Minimal 8 karakter (prototype 4).
6. **Logo** hanya PNG/JPG/WEBP maksimal 2 MB (SVG ditolak demi keamanan). Logo melekat ke PT, jadi otomatis dipakai lagi di audit berikutnya untuk PT yang sama.
7. **Import/export checklist hanya Excel (.xlsx)** sesuai permintaan (20 November 2026); CSV dan JSON dihapus. File hasil export bisa langsung diimpor lagi. Format lama `.xls` (Excel 97-2003) ditolak dengan pesan untuk menyimpan ulang sebagai .xlsx. Hasil import **ditambahkan** ke item yang sudah ada, tidak menimpa (prototype menimpa), supaya pekerjaan yang sudah terisi tidak hilang.
8. **PDF dibuat di server**, bukan lewat dialog print browser, sehingga hasilnya sama di semua perangkat. Export CAR = 1 file berisi 1 CAR per halaman.
9. **Rekap selalu terhitung otomatis**, sehingga tombol "Hitung Ulang Otomatis" tidak diperlukan. Catatan per departemen bisa diubah dan dikembalikan ke catatan otomatis.
10. **Criteria per item** bisa diisi di Daftar Periksa. Bila kosong, memakai criteria departemen.
11. **Auditor hanya melihat audit miliknya**, termasuk saran nama PT saat mengetik. Admin melihat semua.
12. **Hapus CAR oleh admin** mengikuti prototype: dokumen CAR dihapus dan itemnya ditandai Sesuai (ada konfirmasi yang menjelaskan hal ini).
13. Tampilan hanya **mode terang** dan hanya **Bahasa Indonesia**. Ini aplikasi internal yang dokumennya untuk dicetak, jadi tidak ada mode gelap atau pengalih EN/ID.
14. UI disesuaikan, tidak meniru referensi 100%: sidebar navigasi, stepper 6 tahap dengan angka jumlah, kartu pemilih temuan CAR, font Plus Jakarta Sans, dan ikon Phosphor.
15. **Tanpa pill/badge kapsul** (20 November 2026). Label berwarna berbentuk kapsul diganti bentuk yang membawa arti sendiri:
    - Kategori temuan: 3 bar naik (Major 3, Minor 2, Observasi 1) plus teks, tetap terbaca tanpa warna.
    - Kepatuhan: angka % plus meter pendek (hijau ≥85%, kuning ≥60%, merah di bawahnya).
    - Status CAR: ikon jam (Open) atau centang (Closed) plus teks.
    - Jumlah (temuan, pertanyaan, CAR): teks biasa di samping judul.
    - Status akun auditor: switch sungguhan (`role="switch"`), karena kolom itu memang tombol on/off.
    - Kartu KPI berikon diganti satu baris angka bergaris pemisah. Lingkaran ikon di tampilan kosong, avatar bulat, dan label kecil huruf kapital di atas judul dokumen dihapus.
    - Pemilih departemen menjadi tab bergaris bawah, stepper menjadi rel dengan garis penanda langkah aktif.
16. **Warna tombol berdasarkan jenis aksi**: navy untuk lanjut ke langkah berikutnya, export, dan simpan; hijau (`.btn-add`) untuk semua aksi tambah data (audit, departemen, item, baris, criteria, rekap manual, akun auditor); putih bergaris untuk aksi netral.
17. **Warna solid, tanpa gradient dan tanpa pastel** (20 November 2026): latar gradient di halaman login, tombol berwarna pucat, kotak hasil pemeriksaan pink/hijau pucat, header bagian CAR biru/hijau pucat, dan efek "kaca" transparan di sidebar diganti warna solid. Hasil Sesuai / Tidak sesuai kini select hijau / merah solid. Di PDF, penanda kategori dan status CAR menjadi kotak warna solid dengan teks putih, nomor CAR kotak navy. Logo Audit Internal dan favicon memakai perisai solid (Phosphor fill).
18. **Password auditor bisa disalin ulang.** Login tetap memeriksa password ber-hash. Password yang diberikan admin lewat form akun juga disimpan **terenkripsi** (kolom `issued_password`, enkripsi APP_KEY) agar tombol Salin akun bisa menyertakannya kapan saja. Password tidak pernah dicetak ke HTML; baru diambil dari server saat tombol diklik, dan hanya admin yang bisa memintanya. Konsekuensi: siapa pun yang memegang database **dan** APP_KEY bisa membaca password itu, jadi jaga `.env` tetap rahasia. Akun yang passwordnya diatur sebelum fitur ini: atur ulang sekali lewat Edit agar password ikut tersalin.
19. **Grafik dashboard** dibuat dengan HTML/CSS biasa (tanpa library chart). Palet kategori temuan dan status CAR dicek dengan validator palet (perbedaan warna untuk mata normal dan buta warna); setiap warna selalu disertai label dan angka.
20. **Berjalan di bawah `/audit-internal`** (22 November 2026, permintaan tim deploy) dengan akun sendiri, terpisah dari akun sertifikasi.

## Hasil verifikasi

Perbaikan login audit di server (23 November 2026). Di inheren.com (PHP 8.3.37, Laravel 11.57.1) `/audit-internal/login` error 500 `ViteManifestNotFoundException`, karena `public/build` di-gitignore dan server tidak menjalankan `npm run build`. Selain itu directive `@fonts` (plugin font Vite) hanya ada di Laravel 13, sehingga di Laravel 11 tercetak sebagai teks dan font tidak termuat. Perbaikan: `public/build` ikut di-commit, font dimuat lewat `@font-face` biasa.

- Error server direproduksi persis pada clone bersih `main` (tanpa `public/build`, `composer install --no-dev`, `APP_ENV=production`).
- Ditemukan saat simulasi deploy: `php artisan optimize` gagal dengan `Please provide a valid cache path` bila `APP_ENV=production`. Penyebabnya baris `app()->useStoragePath('/tmp')` di `AppServiceProvider` (bawaan aplikasi sertifikasi, pola untuk hosting serverless seperti Vercel): `config:cache` jadi menghitung semua path storage di `/tmp` dan Livewire gagal menemukan folder view hasil compile. Baris itu dihapus. Saat melayani web baris itu tidak berpengaruh (config sudah dimuat sebelum baris itu dijalankan), jadi session, log, cache, view hasil compile, dan file upload sertifikasi tetap di `storage/` seperti sebelumnya. Yang pindah dari `/tmp` ke `storage/` hanya file yang path-nya dihitung saat request berjalan, misalnya penanda mode maintenance `php artisan down`; kode aplikasi sendiri tidak memanggil `storage_path()`.
- Setelah perbaikan, clone bersih dengan langkah deploy yang sama (tanpa Node/npm, `APP_ENV=production`, PHP 8.3.36): `php artisan optimize` berhasil, `/audit-internal/login` 200, semua CSS/JS/font di `/build/assets` 200. Halaman Breeze sertifikasi (`/forgot-password`, `/register`), yang di server juga error 500 karena sebab yang sama, kini 200.
- **Browser sungguhan** (Chrome headless, 31 cek, semua lolos): tamu yang membuka `/audit-internal` atau `/audit-internal/admin` diarahkan ke login; password salah menampilkan pesan; login admin lalu dashboard, akun auditor, dokumen CAR, daftar audit, 6 tahap audit, 4 PDF dan template Excel; logout; login auditor dan auditor ditolak (403) di dashboard admin. Font Plus Jakarta Sans termuat (400 sampai 800), tidak ada teks `@fonts`, tanpa scroll horizontal di 390px, tanpa error konsol.
- **130 test**, 124 lolos; 6 yang gagal tetap test Breeze sertifikasi yang sama (lihat di bawah).

Kembali ke Laravel 11 / PHP 8.2 (23 November 2026), diuji dengan **PHP 8.2.12** (cadangan XAMPP, dengan imagick):

- `php -l` untuk 227 file PHP: tanpa error sintaks.
- **128 test**, 122 lolos; 6 yang gagal sama dengan sebelumnya (test Breeze sertifikasi, lihat di bawah). Hasil sama di PHP 8.3.36.
- **Simulasi perintah server**: salinan database sertifikasi (14 tabel, tanpa tabel audit), lalu `php artisan migrate --force` hanya menjalankan 7 migrasi audit, `db:seed --class=AuditInternalSeeder` berhasil. `php artisan optimize` (config, event, route, view cache) berhasil.
- **Browser sungguhan** (Chrome headless ke server PHP 8.2): login sertifikasi lalu Company, Standard, Certification, Data Client, Dashboard; login audit lalu semua halaman admin dan 6 tahap audit untuk 2 audit contoh, 12 PDF audit dan 3 file Excel, PDF sertifikat dan PDF draft, satu request Livewire (pencarian). Semua 200, tanpa error konsol.
- **Bug lama sertifikasi diperbaiki**: halaman publik `/certification/{id}` error 500 karena `CertificationController@show` mencari kolom `id_certificate` (yang benar `id_certification`). View-nya juga berakhiran `.php` biasa sehingga `{{ ... }}` tampil mentah; kini `detail-scan.blade.php`, dan favicon memakai logo company dari storage (atau logo Inheren bila kosong). Test baru: `tests/Feature/CertificationDetailTest.php`.

Penggabungan ke `main` (22 November 2026):

- **128 test**, 122 lolos. Yang gagal hanya 6 test bawaan Breeze milik sertifikasi (5 test halaman profil karena route `/profile` memanggil method `edit/update/destroy` yang tidak ada di `CompanyProfileController`, dan 1 test yang mengharapkan redirect ke `/dashboard` padahal login sertifikasi sengaja diarahkan ke `/company`). Keenamnya sudah gagal dengan cara yang sama di `main` sebelum merge.
- Test baru untuk pemisahan kedua aplikasi: login sertifikasi tidak membuka audit, login audit tidak membuka sertifikasi, logout audit mempertahankan login sertifikasi, redirect setelah login tidak saling tertukar, modul audit tetap Bahasa Indonesia dan Asia/Jakarta walau `.env` memakai `en`/`UTC`.
- **Jalur upgrade produksi** diuji pada salinan database lokal sertifikasi: `migrate` hanya menjalankan 7 migrasi audit, data sertifikasi tidak berubah, `migrate:rollback` kembali ke 14 tabel semula.
- **Browser sungguhan** (Chrome headless, 32 cek): company profile, login sertifikasi (termasuk pesan password salah), halaman Company, Standard, Data Client, export rekap sertifikat XLSX dan PDF, login audit, semua halaman audit dan admin, 4 PDF audit + template Excel, autosave Livewire dengan reload, pesan validasi Livewire berbahasa Indonesia, dua login aktif bersamaan, logout audit. Tanpa scroll horizontal di 1366px.
- **Tampilan sertifikasi tidak berubah**: halaman forgot-password dan register (390 dan 1280px), Company, Standard, Data Client, dan company profile dibandingkan per piksel dengan aplikasi lama: 0,00% berbeda, kecuali tabel Company yang lebar kolomnya dihitung DataTables saat dimuat (bergeser beberapa piksel).
- Halaman daftar sertifikat, PDF sertifikat, PDF draft, dan halaman verifikasi diuji lewat test sementara pada salinan database (QR diganti gambar kecil karena PHP di laptop tidak punya Imagick): semuanya 200 dan PDF valid.

Audit Internal sebelum penggabungan (19 dan 20 November 2026): login, otorisasi per audit, rekap/kepatuhan/nomor CAR, alur tiap halaman, import/export Excel, semua PDF, dashboard, salin akun, draft browser, responsif 360 sampai 1440px tanpa scroll horizontal, kontras WCAG AA (terendah 4,76:1), `prefers-reduced-motion` dihormati.

## Belum teruji / batasan

- **Laravel 11 sudah tidak menerima perbaikan keamanan.** `composer audit` mencatat 5 advisory untuk `laravel/framework` 11.x, termasuk satu berkategori high (CRLF injection pada rule validasi `email` bawaan) yang baru diperbaiki di Laravel 12.60+ / 13.10+. Aplikasi sertifikasi sebelumnya (Laravel 11.48) juga terkena hal yang sama. Keputusan 23 November 2026: **tetap di Laravel 11**, versi tidak dinaikkan lagi.
- **Imagick**: PHP 8.3 di laptop pengembang tidak punya ekstensi `imagick`; pengujian PHP 8.2 di atas memakai PHP 8.2.12 yang punya imagick. Gambar sertifikat (`/certification/image/{id}`) juga butuh **Ghostscript** (`gs`) untuk mengubah PDF ke PNG, dan Ghostscript tidak terpasang di laptop ini, jadi halaman itu belum teruji di lokal.
- Perbaikan 23 November 2026 belum dicoba di server sungguhan (diuji pada clone bersih di laptop dengan PHP 8.3.36, server memakai 8.3.37).
- Salin ke clipboard baru dicoba di Chrome. Safari/iOS asli dan Firefox belum dicoba.
- Lighthouse belum diukur.
- Aplikasi audit butuh JavaScript (Livewire), tanpa JS form tidak berfungsi.
- Dua orang mengedit kolom audit yang sama pada waktu bersamaan: yang terakhir disimpan yang dipakai.
- Draft audit hanya di browser dan perangkat yang sama. Form di dalam modal (buat audit, departemen baru, akun auditor) tidak memakai draft.
- Logout dari aplikasi sertifikasi (Breeze, tidak diubah) mengosongkan seluruh session, jadi ikut mengeluarkan login audit di browser yang sama.
- Database lokal XAMPP adalah MariaDB 10.4 (sudah end-of-life). Untuk produksi gunakan MariaDB 10.6+ atau MySQL 8.
- Lupa password audit via email belum ada (lihat penyimpangan no. 4).
