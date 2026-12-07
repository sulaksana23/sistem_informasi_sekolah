# AGENTS.md

Panduan untuk AI coding agent (Claude Code, Cursor, Codex, Copilot, dsb) dan
developer yang bekerja di project **sistem-informasi-sekolah**.

> Dibuat otomatis oleh `setup-project/scripts/new-project.sh`. Lengkapi bagian
> "Tentang project" dan sesuaikan Project Profile seiring project berkembang.

## Tentang project

Sistem Informasi Sekolah untuk pengelolaan administrasi dan kegiatan akademik. Aplikasi menyediakan akun lokal, master siswa/guru/kelas/mata pelajaran/tahun ajaran, penempatan siswa, penugasan guru, absensi, nilai, dan laporan. Asumsi peran awal dijelaskan di [PRD](docs/requirements/PRD-Sistem-Informasi-Sekolah.md).

Stack: Laravel + Inertia.js v2 + React + TypeScript, dijalankan di Docker.

## Perintah umum

```bash
./docker.sh up                                             # jalankan semua container
docker exec sistem-informasi-sekolah-app php artisan migrate
docker exec sistem-informasi-sekolah-app php artisan test          # test backend (PHPUnit)
docker exec sistem-informasi-sekolah-app vendor/bin/pint           # code style PHP
docker exec sistem-informasi-sekolah-app php artisan make:repository NamaModul --service
docker exec sistem-informasi-sekolah-app php artisan school:create-school "Nama Sekolah" --member-email admin@example.test
docker exec sistem-informasi-sekolah-app php artisan school:assign-member admin@example.test admin --school-id=
docker exec sistem-informasi-sekolah-node npx tsc --noEmit         # type-check frontend
```

## Coding standards (wajib)

Project ini mengikuti standar di `docs/standard/`:
- Backend (`app/`, `routes/`, `tests/`): [BACKEND-STANDARD.md](docs/standard/BACKEND-STANDARD.md)
- Frontend (`resources/js/`): [FRONTEND-STANDARD.md](docs/standard/FRONTEND-STANDARD.md)
- Tampilan/UI (komponen, halaman, CSS): [DESIGN-STANDARD.md](docs/standard/DESIGN-STANDARD.md)

Aturan kerja:
1. Sebelum menulis atau mengubah kode, baca bagian standar yang relevan dengan
   file yang disentuh. Aturan **[WAJIB]** tidak boleh dilanggar. Aturan
   **[DEFAULT]** diikuti kecuali Project Profile di bawah menyatakan lain.
2. Ikuti pola yang ada di kode hanya bila pola itu sesuai standar. Kode lama di
   "Known deviations" JANGAN ditiru. Tulis kode baru sesuai standar.
3. Fitur baru mengikuti checklist BACKEND §18 dan FRONTEND §18, termasuk test
   dan type-check. Perubahan UI dicek dengan checklist review UI (DESIGN §13).
4. Perubahan kontrak (nama route, permission, field form, enum) diterapkan di
   backend DAN frontend dalam perubahan yang sama.
5. Kalau sebuah aturan tidak bisa diikuti, jelaskan alasannya di ringkasan
   pekerjaan. Jangan melanggar diam-diam.
6. File di `docs/standard/` adalah salinan dari `setup-project/standards/`.
   Jangan diedit di sini. Perbedaan khusus project ditulis di Project Profile.

## Project Profile

| Item | Nilai |
|---|---|
| Versi | PHP 8.4, Node 22, Laravel (lihat `composer.json`), Inertia v2, React + TS strict, TanStack Query v5 / Table v8 |
| Domain (folder `api/` & menu) | `auth` (login, daftar, reset kata sandi); `tenancy` (sekolah aktif + pemilih sekolah); `school` (master data, penempatan, absensi, nilai, laporan); `member` (kelola anggota sekolah); `audit-log` (riwayat perubahan nilai/absensi) |
| Repository pattern | `itmm/easy-repository` (`make:repository X --service`) |
| Sumber permission | Peran keanggotaan per sekolah (`SchoolRole` di `school_memberships`) + Gate `school.manage`, `school.academic`, `school.report`, `school.members` (khusus admin) milik sekolah aktif (TenantContext); hak akses juga dibagikan ke menu Inertia |
| Multi-tenant | Tenant = `schools`; konteks sekolah aktif dari sesi dibentuk middleware `tenant.context` **hanya dari keanggotaan sah**; fail-closed (tanpa konteks = tanpa data + Gate gagal). Semua model data sekolah memakai trait `BelongsToTenant`. |
| Auth web / API | Web memakai session guard, email + password, remember me, dan logout. Pendaftaran mandiri **tidak memberi akses ke sekolah mana pun** (halaman `/no-school`) dan tidak menerima pilihan/peran role; sekolah pertama + admin pertama dibuat operator lewat `school:create-school` / `school:assign-member`; setelah itu admin sekolah mengelola anggota & peran dari halaman **Anggota Sekolah** (`/school/members`). Reset kata sandi via email (`/forgot-password`, broker bawaan Laravel). API auth belum dibuat. |
| Database | mariadb-container |
| Query key | URL route, factory `{module}Keys` di `resources/js/api/` (FRONTEND §7) |
| Desain | DESIGN-STANDARD; brand default template `#005f33` (ganti lewat DESIGN §3.1); font sistem; ikon `lucide-react` |
| i18n | react-intl tersedia; halaman login/register memakai Bahasa Indonesia. Samakan strategi lokalisasi sebelum menambah modul. |
| Modul acuan | `resources/js/pages/example/` + `routes/example.php` (contoh modul sesuai standar — tiru polanya, hapus kalau tidak dibutuhkan; matikan dengan `EXAMPLE_ENABLED=false`) |

### Pengecualian dari standar ([DEFAULT] yang diganti)
- Matriks awal: peran berlaku per sekolah; `admin`/`staff` mengelola data dan laporan sekolahnya; `teacher` mengelola absensi/nilai untuk penugasannya per sekolah. Pendaftaran tidak menerima pilihan role. Tinjau asumsi ini bersama sekolah sebelum memakai data nyata.
- Teks halaman login/register memakai Bahasa Indonesia langsung; samakan dengan strategi react-intl saat lokalisasi project ditetapkan.

### Known deviations (kode lama — jangan ditiru)
- `routes/example.php` adalah halaman demo/reference dan hanya dilindungi `auth`. Jangan menyalin pola itu untuk modul bisnis atau data sekolah.
- Domain `school` sudah dipecah per submodul (`MasterData`, `Enrollment`, `TeacherAssignment`, `Attendance`, `Grade`, `Report`, masing-masing controller/service/repository sendiri). Modul baru ikut pola ini; jangan membuat kelas gabungan lagi.
- Master data (`catalog`) memakai route generik `{section}`. Daftar sudah dipaginasi + dicari di SQL (`?search=&page=`); modul baru tetap pakai controller/route sendiri, bukan `{section}`.
- Frontend `school` belum punya folder `resources/js/api/school/` dengan factory `schoolKeys`; data datang dari props Inertia. Fitur baru yang memakai TanStack Query membuat factory itu dulu.

### Status & kekurangan (per 2026-12-07)
Sudah ada: halaman depan publik `/` (angka agregat, sekolah dari `LANDING_SCHOOL_ID` atau sekolah pertama), profil akun `/profile` (nama, email, kata sandi; tetap terbuka untuk akun yang belum punya sekolah), domain `school` per submodul, tenant + keanggotaan per sekolah, UI kelola anggota (tambah/ubah peran/cabut; admin tidak bisa mengubah dirinya sendiri) + **undangan via email** (tautan sekali pakai), **verifikasi email opsional** (`EMAIL_VERIFICATION_REQUIRED`, middleware `email.verified`), profil & ganti nama sekolah, master CRUD dengan paginasi/pencarian server, soft delete siswa/guru + halaman **arsip & pulihkan**, impor/ekspor CSV siswa, penempatan, penugasan guru, **kalender akademik**, **jadwal pelajaran** (tolak bentrokan kelas/guru), absensi + **rekap bulanan**, nilai (+ **kunci nilai** `schools.grade_lock_after_days`), laporan (cetak/CSV) + **rapor siswa** (nilai per mapel, kehadiran, peringkat), **portal siswa/wali** (`/portal`, `students.user_id`, peran `guardian`), audit log nilai/absensi/**master data**, reset kata sandi via email, **cadangan `school:backup` + jadwal harian**, test fitur untuk semua modul (`tests/Feature/**`), CI GitHub Actions (Pint + PHPUnit + tsc + build).

Verifikasi 2026-12-07 (lanjutan): `php artisan test` **152 passed (1021 assertions)**, `tsc --noEmit` bersih, Pint 222 file bersih, `vite build` sukses, `school:backup` menghasilkan dump yang dipulihkan ke basis data uji (24 tabel, baris utuh), halaman rapor, rekap absensi, dan audit master data diuji lewat browser.

Belum ada (urut prioritas):
1. **API auth** (Sanctum/token) untuk integrasi luar; web masih session guard. Verifikasi email, undangan anggota, kalender/jadwal, kunci nilai, portal siswa, rapor, rekap absensi, audit master data, dan `school:backup` sudah selesai.
2. **Persetujuan koreksi nilai** (dua tingkat / kunci per semester) — dasar kunci nilai + audit log sudah ada; alur persetujuan masih keputusan sekolah.
3. **Semester sebagai entitas** (kalender & jadwal sudah tersedia, periode nilai masih per tahun ajaran); impor/ekspor **Excel** (CSV sudah ada); konsolidasi laporan lintas sekolah.
4. **Cakupan terjemahan**: i18n sudah tersambung (5 bahasa, switcher di menu user), tetapi baru 6 kunci `COMMON.*` + 14 kunci `USER.MENU.*` yang diterjemahkan. Halaman aplikasi masih teks Indonesia langsung — perlu keputusan apakah seluruh UI dilokalisasi atau cukup Bahasa Indonesia.
5. **Operasional produksi**: cron `schedule:run` untuk cadangan harian (perintah + jadwal sudah ada, tinggal dipasang di server), konfigurasi mailer (undangan & reset kata sandi bergantung padanya), dan monitoring. `deploy.sh` memaksa `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `EXAMPLE_ENABLED=false` + `artisan optimize`, dan memberi peringatan bila `MAIL_MAILER` masih `log`.

### Perbaikan yang sudah diterapkan (2026-12-07)
Bukan lagi temuan terbuka — sudah diperbaiki dan dijaga test:

1. **Tanggal operasional mengikuti zona waktu sekolah.** `App\Support\SchoolClock` (`config('app.business_timezone')`, env `APP_BUSINESS_TIMEZONE`, default `Asia/Jakarta`) dipakai absensi, asesmen, dan statistik "hari ini" dasbor. Timestamp tetap UTC. Dijaga `tests/Feature/School/BusinessDateTest.php`: tanggal lokal hari ini diterima pada 23:30 UTC, tanggal besok tetap ditolak.
2. **NIS/NISN/NIP dilepas saat soft delete.** Kolom `unique_owner` + trait `ReleasesUniqueValuesOnSoftDelete`; unique index `(school_id, nomor, unique_owner)`. `Rule::unique` di `CatalogRequest` memakai `whereNull('deleted_at')`. Dijaga `tests/Feature/School/UniqueNumberReuseTest.php` (termasuk kasus restore yang bertabrakan).
3. **`max_score` berlaku per asesmen.** Menyimpan nilai menyamakan `max_score` semua baris asesmen itu (termasuk baris tanpa skor), dengan audit; nilai lama yang melebihi skala baru ditandai `[perlu ditinjau: ...]` di catatan. Dijaga `tests/Feature/School/GradeAssessmentScaleTest.php`.
4. **i18n tersambung.** Semua id pesan yang dipakai kode ada di kelima file bahasa, bahasa `id` ditambahkan sebagai default, field `flag` yang menunjuk aset tidak ada dihapus, dan pemilih bahasa dipasang di menu user (`changeLanguage` kini benar-benar dipanggil).
5. **Produksi aman lewat `deploy.sh`** (lihat butir 5 "Belum ada").
6. **Profil akun tetap terbuka tanpa keanggotaan.** `profile.*` masuk `EXCEPT_ROUTES` di `SetTenantContext`, sehingga akun hasil pendaftaran mandiri bisa melihat profil, mengganti nama/email, dan mengganti kata sandi tanpa menunggu admin sekolah. Sebelumnya request dialihkan ke `/no-school` (terverifikasi lewat probe test: `GET /profile` → 302 `/no-school`). Dijaga `tests/Feature/Profile/ProfileTest.php` (`test_memberless_user_can_open_profile_and_change_password`).
7. **Tautan akun guru dilepas saat soft delete.** Unique index `teachers` menjadi `(school_id, user_id, unique_owner)` (migrasi `2026_12_04_000001_...`) dan `Rule::unique` untuk `user_id` memakai `whereNull('deleted_at')`; sebelumnya akun yang pernah dipakai guru terhapus tidak bisa ditautkan ke record guru baru ("The user id has already been taken", terverifikasi lewat probe test). Dijaga `tests/Feature/School/UniqueNumberReuseTest.php` (termasuk kasus dua guru hidup dengan akun sama tetap ditolak).
8. **Arsip & pulihkan siswa/guru.** Halaman `/school/catalog/{students|teachers}/archive` menampilkan baris ter-soft delete (cari + paginasi) dan tombol Pulihkan. Restore mengembalikan nomor unik (`unique_owner` = 0) dan menampilkan pesan ramah bila NIS/NISN/NIP atau akun guru sudah dipakai baris hidup; akun guru yang keanggotaannya sudah dicabut dilepas otomatis. Dijaga `tests/Feature/School/CatalogArchiveTest.php`.
9. **Impor/ekspor CSV siswa.** Template, impor maks. 1.000 baris (all-or-nothing; pesan menyebut nomor baris), header Indonesia/Inggris, delimiter koma/titik koma, normalisasi L/P, status, dan tanggal (`Y-m-d`, `d/m/Y`, `d-m-Y`), serta ekspor CSV ber-BOM yang aman formula-injection. Route hanya untuk `school.manage` dan tervalidasi tenant. Dijaga `tests/Feature/School/StudentImportExportTest.php`.

### Catatan desain yang tersisa (sengaja, bukan bug)
- Statistik dasbor "absen hari ini" menghitung hari berjalan penuh; belum ada konsep jam pelajaran/sesi.
- Laporan menghitung rata-rata per baris nilai (`score*100/max_score`), sehingga asesmen dengan bobot berbeda tidak dibobot — bobot asesmen belum jadi kebutuhan.
- Adapter Inertia di server `inertiajs/inertia-laravel` v3.7, klien `@inertiajs/react` v2.3 (protokol v2).

## Paseo request workflow

Run this workflow only when the user sends a prompt for this project; do not schedule recurring analysis.

1. **Analyze:** Use a separate Codex agent on `/analysis/sistem-informasi-sekolah` to inspect the reported error and relevant source files read-only. Identify the root cause with file and line evidence. Do not read `.env`, `.env.docker`, or data under `storage/`.
2. **Plan:** The coordinating agent summarizes the diagnosis and gives a short, ordered implementation plan.
3. **Execute:** For a clear request, immediately launch a separate OpenCode agent in `build` mode on `/workspace/sistem-informasi-sekolah` to implement the requested scope. Ask a question only when the scope is ambiguous or the action is destructive or high impact. Do not run tests unless the user asks for testing or verification.
4. **Review:** After implementation, launch a separate Codex agent on `/analysis/sistem-informasi-sekolah` to review the changed files read-only for bugs, regressions, security issues, and compliance with this file. Do not let the reviewer edit source. If the reviewer finds actionable issues, send them to the OpenCode executor as correction instructions, then run another independent Codex review. Repeat for up to 3 correction rounds; if issues remain, stop and report them to the user. Keep the reviewer read-only.
5. **Report:** Return the diagnosis, plan, changed files, review findings, and test status. Checkout ini **adalah** repositori Git (remote `origin`, branch `main`), jadi daftar file berubah diambil dari `git status` / `git diff --stat`. Jangan commit atau push kecuali diminta.

Use Paseo's built-in tools or CLI to launch the separate agents. Keep file exploration limited to the task.