<p align="center">
  <img src="docs/diagrams/banner.svg" alt="Sistem Informasi Sekolah — administrasi dan akademik multi-sekolah" width="100%">
</p>

<p align="center">
  <a href="https://www.php.net/"><img alt="PHP" src="https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white"></a>
  <a href="https://laravel.com/"><img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white"></a>
  <a href="https://inertiajs.com/"><img alt="Inertia.js" src="https://img.shields.io/badge/Inertia.js-v2-9553E9?style=flat-square&logo=inertia&logoColor=white"></a>
  <a href="https://react.dev/"><img alt="React" src="https://img.shields.io/badge/React-19-61DAFB?style=flat-square&logo=react&logoColor=black"></a>
  <a href="https://www.typescriptlang.org/"><img alt="TypeScript" src="https://img.shields.io/badge/TypeScript-5.9-3178C6?style=flat-square&logo=typescript&logoColor=white"></a>
  <a href="https://mariadb.org/"><img alt="MariaDB" src="https://img.shields.io/badge/MariaDB-003545?style=flat-square&logo=mariadb&logoColor=white"></a>
  <a href="https://www.docker.com/"><img alt="Docker" src="https://img.shields.io/badge/Docker-Compose-2496ED?style=flat-square&logo=docker&logoColor=white"></a>
  <a href="LICENSE"><img alt="License" src="https://img.shields.io/badge/License-MIT-005f33?style=flat-square"></a>
</p>

<p align="center">
  Aplikasi administrasi dan akademik <strong>multi-sekolah</strong> dalam satu instalasi.<br>
  Master data, penempatan siswa, penugasan guru, absensi, nilai, dan laporan — dengan isolasi data per sekolah.
</p>

---

## Daftar isi

- [Ringkasan](#ringkasan)
- [Fitur](#fitur)
- [Arsitektur](#arsitektur)
- [Alur & diagram](#alur--diagram)
- [Peran & hak akses](#peran--hak-akses)
- [Stack teknologi](#stack-teknologi)
- [Struktur proyek](#struktur-proyek)
- [Menjalankan proyek](#menjalankan-proyek)
- [Onboarding sekolah](#onboarding-sekolah)
- [Perintah umum](#perintah-umum)
- [Pengujian & kualitas kode](#pengujian--kualitas-kode)
- [Keamanan & isolasi tenant](#keamanan--isolasi-tenant)
- [Dokumentasi](#dokumentasi)
- [Lisensi](#lisensi)

---

## Ringkasan

Sistem Informasi Sekolah memusatkan administrasi sekolah dan pencatatan akademik untuk **banyak
sekolah (tenant)** dalam satu aplikasi. Setiap sekolah memiliki data master, keanggotaan, dan data
akademiknya sendiri. Pengguna bisa menjadi anggota lebih dari satu sekolah dengan peran berbeda di
masing-masing sekolah.

Aplikasi ini adalah MVP yang sudah berjalan dan siap dipakai untuk uji operasional. Keputusan
kebijakan sekolah (pendaftaran, peran kepala sekolah, format NIS/NIP, kalender akademik) masih
bersifat sementara dan perlu disahkan sebelum memakai data nyata — lihat
[PRD](docs/requirements/PRD-Sistem-Informasi-Sekolah.md).

| Aspek | Keterangan |
|---|---|
| Model tenant | Tenant = baris `schools`; keanggotaan per sekolah di `school_memberships` |
| Isolasi data | Kolom `school_id` di semua tabel data sekolah + global scope `BelongsToTenant` |
| Fail-closed | Tanpa konteks sekolah: query mengembalikan nol baris, Gate gagal, request dialihkan |
| Autentikasi | Sesi Laravel (email + password, remember me); API auth belum tersedia |
| Onboarding | Pendaftaran mandiri **tidak** memberi akses sekolah; keanggotaan ditetapkan operator lewat Artisan |
| Antarmuka | Inertia.js v2 + React 19 + TypeScript (SPA tanpa API terpisah) |

---

## Fitur

**Halaman depan & akun**

- Halaman depan publik `/` (tanpa login): profil dan angka agregat satu sekolah, dipilih lewat
  `LANDING_SCHOOL_ID` atau sekolah pertama bila kosong.
- Profil akun `/profile`: lihat keanggotaan di semua sekolah, ubah nama/email, ganti password
  (butuh password lama). Tersedia juga untuk akun yang belum tergabung di sekolah mana pun.

**Tenant & akses**

- Pemilih sekolah aktif; konteks sekolah dibentuk ulang pada setiap request.
- Peran per sekolah: `admin`, `staff`, `teacher`, `guardian` (wali/siswa, hanya portal baca-saja).
- Permission dihitung dari peran sekolah aktif: `school.manage`, `school.academic`, `school.report`, `school.members`.
- Halaman `/no-school` untuk akun yang belum tergabung di sekolah mana pun.
- Undangan anggota via email: admin mengirim undangan ke alamat mana pun; penerima masuk atau mendaftar dengan email yang sama lalu menerima keanggotaan otomatis. Tautan berlaku `SCHOOL_INVITATION_EXPIRY_DAYS` hari (default 7), sekali pakai, dan dapat dibatalkan.
- Verifikasi email opsional (`EMAIL_VERIFICATION_REQUIRED=true`): bila aktif, area sekolah menuntut email terverifikasi; halaman verifikasi menyediakan kirim ulang tautan.

**Master data**

- Profil sekolah: NPSN, jenjang, akreditasi, kontak, kepala sekolah, tahun berdiri.
- Siswa: NIS, NISN, identitas, status — unik per sekolah.
- Guru: nomor pegawai, kontak, status, tautan ke akun login.
- Kelas: tingkat, rombel, wali kelas — unik per sekolah.
- Mata pelajaran: kode dan nama — unik per sekolah.
- Tahun ajaran: periode dan satu tahun ajaran aktif per sekolah.
- Arsip siswa/guru: data yang dihapus dapat dilihat dan dipulihkan; nomor uniknya diambil kembali saat restore dan ditolak dengan pesan jelas bila nomor itu sudah dipakai data aktif.
- Impor/ekspor CSV siswa: unduh template, impor massal (maks. 1.000 baris) dengan validasi per baris dan normalisasi L/P, status, serta tanggal; ekspor seluruh siswa (tanpa arsip) aman dari formula injection.

**Akademik**

- Penempatan siswa: satu siswa satu kelas per tahun ajaran.
- Penugasan guru: kombinasi guru × kelas × mapel × tahun ajaran.
- Kalender akademik: hari libur, ujian, kegiatan, dan rapat per tahun ajaran.
- Jadwal pelajaran: kelas × mapel × guru × hari × jam, dengan penolakan bentrokan jam kelas maupun guru.
- Absensi harian: hadir, sakit, izin, alpa; menyimpan ulang memperbarui catatan.
- Nilai per asesmen dengan nilai maksimum yang bisa diatur.
- Kebijakan kunci nilai per sekolah (`grade_lock_after_days`): setelah N hari sejak tanggal asesmen guru tidak dapat mengoreksi; admin/tata usaha tetap dapat mengoreksi dan setiap perubahan tercatat di audit log. Kosong = tanpa kunci.
- Laporan akademik: filter tahun ajaran/kelas, cetak, dan unduh CSV.
- Rapor siswa (`/school/students/{id}/report-card`): nilai per asesmen dan rata-rata per mapel, rekap kehadiran, peringkat kelas, siap cetak/CSV.
- Rekap absensi bulanan per kelas (`/school/attendance/recap`): jumlah hadir/sakit/izin/alpa tiap siswa, hari tercatat, dan persentase kehadiran; bisa dicetak/CSV.
- Audit log mencakup nilai, absensi, dan perubahan master data (siswa, guru, kelas, mapel, tahun ajaran) dengan diff sebelum → sesudah.
- Data yang sudah dipakai absensi/nilai tidak bisa dihapus.

**Portal siswa/wali**

- Akun anggota dapat ditautkan ke satu baris siswa (kolom “Akun portal” di Data Siswa) dengan peran `guardian`.
- Portal `/portal` menampilkan identitas siswa, ringkasan kehadiran, rata-rata nilai per mapel, dan jadwal kelas — hanya untuk siswa yang tertaut ke akun tersebut, read-only.

**Lainnya**

- Autentikasi: login, register, logout, remember me, throttling login/register.
- Antarmuka multibahasa (Indonesia, Inggris, Arab, Prancis, Mandarin) lewat pemilih bahasa di menu akun; cakupan terjemahan masih bertahap.
- Modul contoh (`/example/*`) sebagai referensi pola; matikan dengan `EXAMPLE_ENABLED=false`.
- Docker Compose siap pakai: app (PHP-FPM), nginx, node, MariaDB.

---

## Arsitektur

<p align="center">
  <img src="docs/diagrams/architecture.svg" alt="Arsitektur sistem" width="100%">
</p>

<p align="center">
  <a href="docs/diagrams/sistem-informasi-sekolah.drawio"><strong>Buka diagram di draw.io</strong></a>
  · 7 halaman: arsitektur, siklus request, autentikasi, alur akademik, perjalanan pengguna,
  flowchart end-to-end, dan ERD.
</p>

Lapisan utama:

1. **Klien** — React 19 + TypeScript, dirender melalui Inertia; state server diambil dengan
   TanStack Query, tabel dengan TanStack Table, komponen Radix/Base UI, styling Tailwind CSS v4.
2. **Edge** — Nginx meneruskan request ke PHP-FPM; aset dibangun Vite (dev server dengan HMR).
3. **Aplikasi** — Laravel 13: middleware (`HandleInertiaRequests`, `SetTenantContext`), routing
   dengan Gate, controller + FormRequest, service, repository (`itmm/easy-repository`), dan model
   Eloquent dengan trait `BelongsToTenant`.
4. **Data** — MariaDB sebagai basis data tenant; cache, queue, dan sesi memakai driver `database`.

---

## Alur & diagram

### Siklus request & resolusi tenant

<p align="center">
  <img src="docs/diagrams/request-lifecycle.svg" alt="Siklus request dan resolusi tenant" width="100%">
</p>

Setiap request melewati rantai yang sama: sesi → `auth` → `tenant.context` → Gate → controller →
service → model. Middleware `SetTenantContext` hanya membentuk konteks dari baris
`school_memberships` yang sah. Bila konteks tidak terbentuk, tidak ada data yang bisa dibaca dan
semua Gate bernilai `false`.

### Autentikasi & onboarding sekolah

<p align="center">
  <img src="docs/diagrams/auth-onboarding.svg" alt="Autentikasi dan onboarding sekolah" width="100%">
</p>

Pendaftaran mandiri **tidak** menerima pilihan peran dan tidak mengaitkan akun ke sekolah mana pun.
Keanggotaan hanya dibuat operator melalui `school:create-school` dan `school:assign-member` dari
shell tepercaya.

### Perjalanan pengguna

<p align="center">
  <img src="docs/diagrams/user-journey.svg" alt="Perjalanan pengguna end-to-end" width="100%">
</p>

### Alur bisnis akademik

<p align="center">
  <img src="docs/diagrams/academic-flow.svg" alt="Alur bisnis akademik" width="100%">
</p>

### Flowchart end-to-end

<p align="center">
  <img src="docs/diagrams/flowchart.svg" alt="Flowchart proses end-to-end" width="100%">
</p>

### Model data (ERD)

<p align="center">
  <img src="docs/diagrams/erd.svg" alt="Entity relationship diagram" width="100%">
</p>

Seluruh tabel data sekolah (`academic_years`, `teachers`, `students`, `school_classes`, `subjects`,
`student_enrollments`, `teacher_assignments`, `attendances`, `grades`) membawa `school_id`
dengan foreign key ke `schools` dan dijaga global scope model.

---

## Peran & hak akses

Peran melekat pada **keanggotaan per sekolah**, bukan pada akun.

| Kemampuan | `admin` | `staff` | `teacher` | `guardian` |
|---|:--:|:--:|:--:|:--:|
| Lihat profil sekolah | ✅ | ✅ | ✅ | ✅ |
| Kelola profil sekolah | ✅ | ✅ | — | — |
| Master data (siswa, guru, kelas, mapel, tahun ajaran) | ✅ | ✅ | — | — |
| Penempatan siswa & penugasan guru | ✅ | ✅ | — | — |
| Kalender akademik & jadwal pelajaran | ✅ | ✅ | — | — |
| Absensi | ✅ | ✅ | ✅ (kelas yang ditugaskan) | — |
| Nilai | ✅ | ✅ | ✅ (pasangan kelas–mapel yang ditugaskan) | — |
| Laporan akademik | ✅ | ✅ | — | — |
| Portal siswa (data siswa yang tertaut) | ✅ | ✅ | ✅ | ✅ |
| Undangan & kelola anggota | ✅ | — | — | — |

Gate yang dipakai route: `school.manage`, `school.academic`, `school.report`, `school.members` (khusus admin).

---

## Stack teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | PHP 8.4, Laravel 13, `inertiajs/inertia-laravel` v2, `itmm/easy-repository`, Ziggy |
| Frontend | React 19, TypeScript 5.9 (strict), Inertia.js v2, Vite 8, Tailwind CSS v4 |
| Data & tabel | TanStack Query v5, TanStack Table v8, Radix UI / Base UI, Recharts |
| UI & i18n | `lucide-react`, `sonner`, `react-intl` (id/en/ar/fr/zh, switcher di menu user), `date-fns` |
| Database | MariaDB |
| Infrastruktur | Docker Compose (app PHP-FPM, nginx, node, mariadb) |
| Kualitas kode | PHPUnit 12, Laravel Pint, `tsc --noEmit` |

---

## Struktur proyek

```text
.
├── app/
│   ├── Console/Commands/        # school:create-school, school:assign-member
│   ├── Enums/                   # SchoolRole, AttendanceStatus, StudentStatus, ...
│   ├── Http/
│   │   ├── Controllers/         # Auth, Tenancy, Landing, Profile, Member, AuditLog,
│   │   │                        # MasterData, Enrollment, TeacherAssignment,
│   │   │                        # Attendance, Grade, Report, Example
│   │   ├── Middleware/          # HandleInertiaRequests, SetTenantContext
│   │   └── Requests/            # validasi per modul
│   ├── Models/Concerns/         # BelongsToTenant (global scope school_id)
│   ├── Providers/               # binding repository + definisi Gate
│   ├── Repositories/            # implementasi itmm/easy-repository (satu per modul)
│   ├── Services/                # satu service per modul (lihat Controllers di atas)
│   └── Support/                 # SchoolClock: tanggal operasional per zona waktu sekolah
├── config/landing.php           # sekolah yang ditampilkan di halaman depan publik
├── database/migrations/         # skema + migrasi tenantisasi
├── docs/
│   ├── diagrams/                # diagram SVG + berkas draw.io
│   ├── requirements/            # PRD
│   └── standard/                # standar backend, frontend, desain
├── resources/js/
│   ├── api/                     # klien HTTP + factory query key
│   ├── layouts/                 # layout auth & main
│   ├── pages/                   # halaman Inertia (auth, landing, profile, school, tenancy, example)
│   └── components/              # komponen UI bersama
├── routes/web.php               # seluruh route aplikasi
├── tests/Feature/               # Landing, Profile, Member, School/*, Auth, dll.
├── docker-compose.yml
└── docker.sh                    # pembungkus perintah Docker
```

---

## Menjalankan proyek

### Prasyarat

- Docker + Docker Compose v2.20 atau lebih baru
- Port host yang bebas: `8081` (app), `5174` (Vite), `3308` (MariaDB) — dapat diubah di `.env`

### Langkah

```bash
# 1. Siapkan environment
cp .env.example .env

# 2. Jalankan container (app, nginx, node, mariadb)
./docker.sh up

# 3. Siapkan basis data & dependensi
./docker.sh composer install
./docker.sh artisan key:generate
./docker.sh artisan migrate
./docker.sh npm install
```

Aplikasi tersedia di **http://localhost:8081**.

Untuk membangun ulang aset saat pengembangan:

```bash
./docker.sh npm run dev     # Vite dev server + HMR pada port 5174
./docker.sh npm run build   # build produksi ke public/build
```

### Menghentikan

```bash
./docker.sh down            # hentikan & hapus container
./docker.sh logs [service]  # ikuti log (app/nginx/node/mariadb)
```

---

## Onboarding sekolah

Pendaftaran mandiri hanya membuat akun. Agar akun dapat mengakses sekolah, operator harus
menjalankan perintah berikut dari shell tepercaya:

```bash
# 1. Buat tenant sekolah (opsional: langsung tetapkan admin pertama)
docker exec sistem-informasi-sekolah-app php artisan school:create-school "SMA Negeri 1" \
  --member-email=admin@example.test

# 2. Tambahkan anggota lain beserta perannya
docker exec sistem-informasi-sekolah-app php artisan school:assign-member \
  admin@example.test admin --school-id=1

docker exec sistem-informasi-sekolah-app php artisan school:assign-member \
  guru@example.test teacher --school-id=1
```

Catatan:

- Tanpa `--school-id`, perintah hanya berjalan bila tepat satu sekolah ada.
- Keanggotaan baru berlaku pada request berikutnya.
- Akun yang sudah ada **tidak otomatis** menjadi anggota setelah migrasi tenantisasi; tetapkan
  lewat `school:assign-member` sampai saat itu pengguna melihat halaman `/no-school`.

---

## Perintah umum

| Kebutuhan | Perintah |
|---|---|
| Jalankan container | `./docker.sh up` |
| Shell di container app | `./docker.sh shell` |
| Artisan | `./docker.sh artisan <args>` |
| Composer | `./docker.sh composer <args>` |
| npm | `./docker.sh npm <args>` |
| Migrasi | `./docker.sh artisan migrate` |
| Reset + seed | `./docker.sh fresh` |
| Perbaiki permission storage | `./docker.sh permissions` |
| Uji backend | `docker exec sistem-informasi-sekolah-app php artisan test` |
| Code style PHP | `docker exec sistem-informasi-sekolah-app vendor/bin/pint` |
| Type-check frontend | `docker exec sistem-informasi-sekolah-node npx tsc --noEmit` |
| Daftar route | `./docker.sh artisan route:list --except-vendor` |
| Cadangan basis data | `./docker.sh artisan school:backup` |

### Cadangan basis data

`php artisan school:backup` menulis satu berkas `storage/backups/school-<waktu>.sql.gz`
(skema + isi tabel, digzip dan diverifikasi), lalu memangkas cadangan terlama setelah
`BACKUP_RETENTION` berkas (default 14). Perintah ini tidak butuh biner `mariadb-dump`
sehingga bisa dijalankan di dalam container app. `scripts/backup.sh` tetap tersedia
sebagai alternatif berbasis `mariadb-dump` untuk host.

```bash
./docker.sh artisan school:backup          # manual
./docker.sh artisan school:backup --keep=30
```

Cadangan harian sudah dijadwalkan di `routes/console.php` (`BACKUP_TIME`, default 02:00).
Aktifkan scheduler di server dengan satu baris cron:

```bash
* * * * * cd /path/ke/proyek && php artisan schedule:run >> /dev/null 2>&1
```

Pemulihan: `gunzip -c storage/backups/school-*.sql.gz | mariadb -u root -p <database>`.
Salin hasilnya ke luar server untuk produksi; folder `storage/backups` tidak masuk repositori.

---

## Pengujian & kualitas kode

```bash
# Test backend (PHPUnit)
docker exec sistem-informasi-sekolah-app php artisan test

# Code style PHP (Pint)
docker exec sistem-informasi-sekolah-app vendor/bin/pint

# Type-check frontend (TypeScript strict)
docker exec sistem-informasi-sekolah-node npx tsc --noEmit
```

152 test fitur mencakup auth & reset kata sandi, verifikasi email, undangan anggota, halaman depan
publik (`Landing`), profil akun (`Profile`, termasuk akun tanpa keanggotaan), master data,
arsip/pulihkan siswa-guru, impor/ekspor CSV siswa, penempatan/penugasan, kalender akademik, jadwal
pelajaran, absensi (+ rekap bulanan), nilai (+ kunci nilai), laporan & rapor, portal siswa, kelola
anggota, audit log (nilai, absensi, master data), dan perintah cadangan — termasuk tanggal
operasional (`BusinessDateTest`), pemakaian ulang nomor unik
(`UniqueNumberReuseTest`), dan skala nilai per asesmen (`GradeAssessmentScaleTest`). Fokus khusus ada pada isolasi tenant dan otorisasi route
(`tests/Feature/School/TenantIsolationTest.php`): data sekolah lain tidak dapat dijangkau, guru
tidak dapat membuka route manajemen, dan akun tanpa keanggotaan diarahkan ke `/no-school`.

---

## Keamanan & isolasi tenant

- **Deny-by-default.** Tanpa konteks sekolah: query data sekolah mengembalikan nol baris, seluruh
  Gate gagal, dan request dialihkan ke `/no-school`.
- **Konteks per request.** `TenantContext` disimpan pada atribut `Request`, sehingga tidak bocor
  antar request maupun antar worker.
- **Sesi hanya menyimpan `current_school_id`**, dan nilai itu dipakai hanya bila masih cocok dengan
  keanggotaan yang sah.
- **Validasi server.** FormRequest membatasi rule `exists`/`unique` ke sekolah aktif; service
  memeriksa ulang kesetiaan tenant seluruh referensi sebelum menyimpan.
- **Tanpa peran dari input publik.** Role tidak diterima dari form register maupun request biasa.
- **Proteksi umum.** Password di-hash, CSRF aktif, sesi diregenerasi saat login, login/register
  dibatasi 5 percobaan per menit, ganti sekolah 10 per menit.
- **Zona waktu.** Timestamp disimpan UTC, tetapi tanggal operasional (absensi, tanggal asesmen,
  angka "hari ini" di dasbor) mengikuti `APP_BUSINESS_TIMEZONE` (default `Asia/Jakarta`) lewat
  `App\Support\SchoolClock`. Jadi pukul 06:30 WIB tanggal 5 sudah bisa mengisi absensi tanggal 5.
- **Nomor unik setelah hapus.** NIS/NISN/NIP dilepas saat siswa/guru di-soft delete (kolom
  `unique_owner` + unique index), sehingga nomor bisa dipakai lagi tanpa kehilangan riwayat; dua
  record hidup dengan nomor sama tetap ditolak database.

Untuk produksi: aktifkan HTTPS, backup rutin, batasi akses server, set `EXAMPLE_ENABLED=false`,
serta `APP_DEBUG=false` + `APP_ENV=production`.

---

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [PRD](docs/requirements/PRD-Sistem-Informasi-Sekolah.md) | Tujuan, cakupan MVP, peran, aturan bisnis, model tenant |
| [BACKEND-STANDARD](docs/standard/BACKEND-STANDARD.md) | Standar kode backend (route, service, repository, test) |
| [FRONTEND-STANDARD](docs/standard/FRONTEND-STANDARD.md) | Standar kode frontend (struktur, query key, tipe) |
| [DESIGN-STANDARD](docs/standard/DESIGN-STANDARD.md) | Standar tampilan, token warna, komponen |
| [Diagram draw.io](docs/diagrams/sistem-informasi-sekolah.drawio) | 7 halaman diagram yang dapat diedit |

---

## Lisensi

Dirilis di bawah [MIT License](LICENSE).
