# Product Requirements Document (PRD): ApexGrid — F1 Fantasy League & Telemetry Hub

| Metadata Dokumen | Detail |
| :--- | :--- |
| **Nama Produk** | ApexGrid (F1 Fantasy & Telemetry Hub) |
| **Versi Dokumen** | 1.1 (MVP — Updated DOTD Matrix & 8-Char Invite Code) |
| **Target Rilis** | Q4 2026 |
| **Tech Stack Utama** | Laravel 11/12, MySQL 8.0+, Tailwind CSS, Alpine.js / Livewire 3, Chart.js |
| **Integrasi Eksternal** | Jolpica F1 API (Jadwal, Pembalap & Klasemen), OpenF1 API (Telemetri & Lap Time) |

## 1. Ringkasan Produk (Product Overview)

ApexGrid adalah aplikasi web interaktif bagi penggemar Formula 1 untuk memantau jadwal balapan dalam zona waktu lokal, menganalisis perbandingan telemetri pembalap, serta berkompetisi dalam liga prediksi (*Fantasy Podium Predictor*) bersama komunitas atau teman.

### Masalah yang Diselesaikan (Problem Statement)
1. **Perbedaan Zona Waktu**: Jadwal balapan F1 global sering membingungkan penggemar lokal saat mengonversi waktu sesi (FP1, Sprint, Qualifying, Race) ke WIB (`Asia/Jakarta`).
2. **Kompetisi Komunitas Manual**: Tebak-tebakan podium di grup chat sulit direkap poinnya secara konsisten sepanjang musim (24 seri balapan).
3. **Data Telemetri Terpisah**: Data mendalam seperti perbandingan *lap time* dan penggunaan kompon ban jarang disajikan berdampingan dengan platform *fantasy game*.

### Tujuan Produk (Goals & Objectives)
* Menyediakan jadwal musim balap dan klasemen *real-time* yang tersinkronisasi otomatis dari API publik tanpa input manual admin.
* Mengotomatisasi sistem penguncian prediksi (*lockout*) tepat 5 menit sebelum sesi kualifikasi dimulai dan menghitung poin peserta secara otomatis di *background* setelah balapan selesai.
* Menampilkan visualisasi grafik telemetri (*lap-by-lap pace* & *tyre strategy*) yang ringan dan cepat melalui sistem *caching* Laravel.

## 2. Peran Pengguna (User Personas & Roles)

| Role | Deskripsi & Hak Akses |
| :--- | :--- |
| **Guest (Pengunjung)** | Melihat kalender jadwal GP (otomatis terkonversi ke WIB), melihat klasemen pembalap/konstruktor, dan melihat halaman komparasi telemetri dasar. |
| **Player (Registered User)** | Semua akses Guest + mengirim prediksi podium per seri GP, membuat/bergabung ke *Private League* via kode *invite* 8 karakter, melihat *leaderboard*, dan memantau riwayat poin pribadi. |
| **System / Admin** | Memantau status sinkronisasi API, menetapkan pemenang *Driver of the Day (DOTD)*, menjalankan pemicu manual (*manual trigger*) kalkulasi poin jika API eksternal mengalami keterlambatan data, dan mengelola data master pembalap/sirkuit. |

## 3. Spesifikasi Fitur & Kebutuhan Fungsional (Functional Requirements)

### Modul 1: Sinkronisasi Data & Race Hub (FR-01)
* **FR-01.1 (Auto-Sync Kalender & Driver)**: Sistem menarik daftar pembalap, tim, dan kalender balapan satu musim penuh dari Jolpica F1 API menggunakan Laravel Artisan Command (`f1:sync-season`).
* **FR-01.2 (Timezone Localization)**: Semua *timestamp* jadwal sesi disimpan dalam format UTC di database dan ditampilkan ke layar pengguna sesuai zona waktu perangkat atau pengaturan profil (default: `Asia/Jakarta` / WIB).
* **FR-01.3 (Countdown Timer)**: Halaman utama menampilkan *real-time countdown* menuju sesi terdekat dari seri Grand Prix yang akan datang.

### Modul 2: Podium Predictor & Aturan Penguncian (FR-02)
* **FR-02.1 (Form Prediksi)**: Player dapat memilih kombinasi pembalap untuk kategori: **P1**, **P2**, **P3**, **Fastest Lap**, dan **Driver of the Day (DOTD)** serta menebak total pembalap **DNF (Did Not Finish)**.
* **FR-02.2 (Validasi Duplikasi Pilihan)**: Pembalap yang sudah dipilih di posisi P1 tidak dapat dipilih lagi untuk posisi P2 atau P3 pada form yang sama (`different:p1_driver_id,p2_driver_id,p3_driver_id`).
* **FR-02.3 (Automatic Pit-Lane Lockout)**: Sistem otomatis menolak penyimpanan atau perubahan prediksi jika waktu server saat ini sudah mencapai 5 menit sebelum `quali_starts_at`.

### Modul 3: Kalkulasi Poin & Leaderboard (FR-03)
Setelah hasil resmi balapan masuk ke database, sistem menjalankan *Background Job* (`CalculateRacePredictionsJob`) dengan matriks penilaian berikut:

| Kategori Tebakan | Kondisi | Poin |
| :--- | :--- | :--- |
| **Exact Podium (P1 / P2 / P3)** | Pembalap finis tepat di posisi podium yang ditebak | **+25 Poin / posisi** |
| **Off-Position Podium** | Pembalap yang ditebak masuk Top 3, tapi meleset posisinya (misal: ditebak P1, finis P3) | **+10 Poin / pembalap** |
| **Fastest Lap** | Tebakan peraih Fastest Lap tepat | **+5 Poin** |
| **Driver of the Day (DOTD)** | Tebakan peraih Driver of the Day tepat | **+5 Poin** |
| **Jumlah DNF** | Tebakan jumlah mobil gagal finis (DNF) tepat | **+5 Poin** |
| **Grand Slam Bonus (Kombinasi)** | P1, P2, P3, dan Fastest Lap ditebak tepat 100% dalam satu seri | **+15 Poin Bonus** |

* *Catatan Skor Maksimal*: Seorang Player dapat meraih maksimal **105 Poin** dalam satu seri Grand Prix (75 Poin Exact Podium + 5 Poin Fastest Lap + 5 Poin DOTD + 5 Poin DNF + 15 Poin Grand Slam Bonus).
* **FR-03.1 (Private Leagues)**: Player dapat membuat liga privat yang menghasilkan **kode unik 8 karakter** dengan format `F1-XXXXX` (contoh: `F1-9X2A8`, terdiri dari awalan `F1-` diikuti 5 karakter alfanumerik kapital) dan membagikan kode tersebut agar teman dapat bergabung ke *leaderboard* khusus.

### Modul 4: Head-to-Head Telemetry & Driver Stats (FR-04)
* **FR-04.1 (Lap Time Comparison Chart)**: Mengambil data dari OpenF1 API untuk menampilkan grafik garis (*line chart*) perbandingan waktu putaran (*lap time* dalam detik) antara 2 pembalap pada seri balapan tertentu.
* **FR-04.2 (Tyre Stint Breakdown)**: Menampilkan visualisasi kompon ban (*Soft*, *Medium*, *Hard*, *Intermediate*, *Wet*) yang digunakan pembalap pada tiap *stint* balapan.
* **FR-04.3 (Career Milestone Badge)**: Menampilkan indikator statistik khusus di profil pembalap (jumlah *Pole Position*, *Podium*, *Race Win*, dan rekor *Grand Slam*).

## 4. Rancangan Skema Database (Database Schema)

### 1. Tabel `drivers`
* `id` (PK, BigInt)
* `driver_ref` (String, Unique — contoh: `max_verstappen`, `norris`)
* `code` (Char 3 — contoh: `VER`, `NOR`)
* `permanent_number` (SmallInt — nomor mobil pembalap, digunakan juga untuk pemetaan `driver_number` OpenF1 API)
* `full_name` (String)
* `constructor_name` (String)
* `constructor_color` (String — Hex Code untuk warna garis grafik telemetri, misal `#3671C6`)
* `headshot_url` (String, Nullable)
* `career_poles` (SmallInt Unsigned, Default: `0`)
* `career_podiums` (SmallInt Unsigned, Default: `0`)
* `career_wins` (SmallInt Unsigned, Default: `0`)
* `career_grand_slams` (SmallInt Unsigned, Default: `0`)
* `is_active` (Boolean, Default: `true`)

### 2. Tabel `races`
* `id` (PK, BigInt)
* `season` (Year)
* `round` (TinyInt Unsigned)
* `race_name` (String — contoh: `Spanish Grand Prix`)
* `circuit_name` (String — contoh: `Circuit de Barcelona-Catalunya`)
* `country` (String)
* `openf1_session_key` (BigInt Unsigned, Nullable — referensi sesi Race pada OpenF1 API)
* `fp1_starts_at` (Timestamp UTC, Nullable)
* `quali_starts_at` (Timestamp UTC — Acuan Lockout Prediksi: H-5 menit)
* `sprint_starts_at` (Timestamp UTC, Nullable)
* `race_starts_at` (Timestamp UTC)
* `status` (Enum: `scheduled`, `qualifying_locked`, `completed`)
* Unique Constraint: `['season', 'round']`

### 3. Tabel `race_results`
* `id` (PK, BigInt)
* `race_id` (FK -> `races.id`)
* `driver_id` (FK -> `drivers.id`)
* `grid_position` (TinyInt Unsigned)
* `finish_position` (TinyInt Unsigned, Nullable untuk DNF/DSQ/DNS)
* `position_text` (String — angka posisi atau `R` untuk Retired/DNF, `D` untuk Disqualified)
* `points` (Decimal 4,1)
* `has_fastest_lap` (Boolean, Default: `false`)
* `is_dotd` (Boolean, Default: `false` — penanda peraih *Driver of the Day*)
* Unique Constraint: `['race_id', 'driver_id']`

### 4. Tabel `predictions`
* `id` (PK, BigInt)
* `user_id` (FK -> `users.id`)
* `race_id` (FK -> `races.id`)
* `p1_driver_id` (FK -> `drivers.id`)
* `p2_driver_id` (FK -> `drivers.id`)
* `p3_driver_id` (FK -> `drivers.id`)
* `fl_driver_id` (FK -> `drivers.id`)
* `dotd_driver_id` (FK -> `drivers.id`)
* `predicted_dnf_count` (TinyInt Unsigned)
* `points_earned` (SmallInt, Default: `0`)
* `breakdown_json` (JSON, Nullable — menyimpan detail rincian poin per kategori: `p1`, `p2`, `p3`, `fastest_lap`, `dotd`, `dnf_count`, `grand_slam_bonus`)
* `calculated_at` (Timestamp, Nullable)
* Unique Constraint: `['user_id', 'race_id']` (1 user hanya bisa punya 1 prediksi per balapan)

### 5. Tabel `leagues` & `league_user` (Pivot)
* `leagues`:
  * `id` (PK, BigInt)
  * `name` (String)
  * `invite_code` (Unique, **Char 8** — format `F1-XXXXX`, misal `F1-9X2A8`)
  * `owner_id` (FK -> `users.id`)
  * `season` (Year)
* `league_user`:
  * `id` (PK, BigInt)
  * `league_id` (FK -> `leagues.id`)
  * `user_id` (FK -> `users.id`)
  * `total_points` (Integer, Default: `0` — *cached aggregate* dari seluruh `predictions.points_earned` user pada musim tersebut)
  * `joined_at` (Timestamp)
  * Unique Constraint: `['league_id', 'user_id']`

## 5. Kebutuhan Non-Fungsional (Non-Functional Requirements)

1. **Strategi Caching & Rate Limiting**:
   * Semua request ke OpenF1 API (data telemetri *laps* & *stints*) wajib disimpan menggunakan `Cache::remember()` dengan TTL minimal 24 jam (86.400 detik) untuk balapan yang sudah selesai agar tidak terkena *rate-limit* API dan mempercepat *load time* grafik di bawah 300ms.
2. **Idempotency pada Kalkulasi Poin**:
   * Jika Admin atau Scheduler menjalankan ulang Job perhitungan poin (`CalculateRacePredictionsJob`) pada balapan yang sama, poin user di tabel `league_user` tidak boleh terduplikasi. Sistem menggunakan `DB::transaction()` dan menghitung ulang total poin musim user (`SUM(points_earned)`) dari tabel `predictions` secara atomik.
3. **UI/UX Responsiveness**:
   * Antarmuka menggunakan tema gelap (*Dark Mode* bergaya *F1 Broadcast Timing Tower*) dengan Tailwind CSS dan wajib nyaman diakses melalui layar HP (ketika user buru-buru mengisi prediksi sebelum kualifikasi dimulai) maupun layar Desktop.

## 6. Struktur Direktori Kode Sumber Laravel

Paket kode sumber Laravel 11/12 yang disertakan mencakup berkas-berkas berikut:

* `database/migrations/2026_01_01_000001_create_apexgrid_tables.php` — Skema lengkap 5 tabel utama (`drivers`, `races`, `race_results`, `predictions`, `leagues`, `league_user`).
* `app/Models/Driver.php`, `Race.php`, `RaceResult.php`, `Prediction.php`, `League.php`, `LeagueUser.php` — Model Eloquent dengan relasi, *lockout helper*, konversi zona waktu WIB, dan generator `invite_code` 8 karakter.
* `app/Services/JolpicaF1Service.php` — Klien HTTP untuk sinkronisasi jadwal, pembalap, klasemen, dan hasil balapan dari Jolpica F1 API.
* `app/Services/OpenF1TelemetryService.php` — Layanan komparasi *lap time* dan *tyre stint* dari OpenF1 API dengan `Cache::remember()` TTL 24 jam.
* `app/Console/Commands/SyncF1SeasonCommand.php` — Command `php artisan f1:sync-season {season?} {--results=}` untuk sinkronisasi otomatis dan penjadwalan kalkulasi poin.
* `app/Jobs/CalculateRacePredictionsJob.php` — *Background Job* idempoten dengan `DB::transaction()` untuk menghitung matriks poin (termasuk DOTD +5 poin dan Grand Slam Bonus +15 poin) serta memperbarui *leaderboard* `league_user`.
* `app/Http/Requests/StorePredictionRequest.php` — Validasi *Pit-Lane Lockout* (H-5 menit sebelum `quali_starts_at`) dan pencegahan duplikasi pembalap di P1, P2, dan P3.
* `app/Http/Controllers/ApexGridController.php` — Controller untuk *Race Hub*, penyimpanan prediksi, pembuatan/gabung *Private League* (kode 8 karakter), *endpoint* JSON telemetri, serta *manual trigger* Admin.
* `resources/views/apexgrid/hub.blade.php` — Antarmuka *Dark Mode F1 Broadcast Timing Tower* menggunakan Tailwind CSS, Alpine.js (*live countdown* WIB & validasi form interaktif), dan Chart.js (*Lap Time Comparison* & *Tyre Stint Breakdown*).
* `routes/web.php` & `routes/console.php` — Definisi routing web dan penjadwalan otomatis Laravel Scheduler.
