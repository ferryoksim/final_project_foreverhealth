# PRD Forever Health: Website Health & Wellbeing Tracker (SDGs 3)

Versi 1.0 · 28 November 2026 · Final Project Website (kelompok 3 orang) · Stack: HTML5, CSS3, JavaScript, PHP native, MySQL (XAMPP)

Nama project: Forever Health.

## 1. Ringkasan Produk

Forever Health adalah website pencatat kesehatan harian untuk membantu pengguna menjalani gaya hidup sehat. Pengguna dapat mencatat tidur, langkah kaki, asupan kalori, detak jantung, dan latihan fisik, menghitung kebutuhan kalori harian, serta membaca artikel edukasi kesehatan. Semua data dirangkum dalam satu dashboard berisi ringkasan dan grafik.

Produk ini dibuat sederhana dan realistis untuk dikerjakan dalam 2 sampai 3 minggu, namun tetap memenuhi seluruh requirement tugas.

## 2. Latar Belakang dan Keterkaitan SDGs 3

SDGs 3 (Good Health and Well-being) bertujuan memastikan kehidupan sehat dan mendukung kesejahteraan semua orang. Produk ini paling dekat dengan Target 3.4, yaitu pencegahan penyakit tidak menular dan promosi kesehatan mental dan kesejahteraan. Penyakit seperti obesitas, diabetes, dan penyakit jantung banyak dipengaruhi pola tidur, pola makan, dan aktivitas fisik. Dengan mencatat kebiasaan harian secara konsisten, pengguna lebih sadar terhadap kondisi tubuhnya dan lebih mudah membangun kebiasaan sehat.

## 3. Tujuan, Non-Tujuan, dan Indikator Keberhasilan

**Tujuan**

- Menyediakan satu tempat untuk mencatat lima aspek kesehatan harian: tidur, langkah, kalori, detak jantung, latihan.
- Memberi umpan balik sederhana (progress terhadap target, kategori, grafik 7 hari).
- Menyediakan edukasi kesehatan lewat artikel.
- Memenuhi requirement tugas: login dengan validasi JS, dashboard, minimal 5 fitur, backend PHP native, MySQL, struktur folder sesuai ketentuan.

**Non-tujuan (di luar scope)**

- Bukan alat diagnosis atau pengganti saran medis.
- Tidak terhubung ke sensor, smartwatch, atau API kesehatan (semua input manual).
- Tidak ada notifikasi real-time, chat dokter, atau pembayaran.
- Tidak ada database makanan besar (nama makanan dan kalori diinput manual).

**Indikator keberhasilan (untuk demo)**

- Semua 7 fitur dapat dijalankan end-to-end (tambah, lihat, ubah, hapus).
- Validasi JS dan PHP berfungsi di login dan register.
- Dashboard menampilkan data nyata dari database.
- Tidak ada halaman yang bisa diakses tanpa login.
- Seluruh anggota dapat menjelaskan alur kode modul yang mereka kerjakan.

## 4. Pengguna dan Skenario

**Role**

- **User**: mengelola data kesehatannya sendiri, membaca artikel.
- **Admin**: semua kemampuan user, ditambah mengelola artikel (tambah, ubah, hapus, upload gambar).

**Persona**

- Rina, 20 tahun, mahasiswa, tidur sering larut dan jarang olahraga. Ingin tahu kekurangan tidurnya dan target langkah hariannya.
- Dimas, 28 tahun, pekerja kantoran, ingin menurunkan berat badan. Ingin tahu kebutuhan kalori hariannya dan memantau asupan serta latihannya.

**Skenario utama**

1. User mendaftar, login, lalu mengisi profil (gender, tanggal lahir, tinggi, berat, level aktivitas).
2. User memakai kalkulator kalori dan menyimpan hasilnya sebagai target kalori harian.
3. Setiap hari user mencatat tidur, langkah, makanan, detak jantung, dan latihan.
4. User membuka dashboard untuk melihat ringkasan hari ini dan tren 7 hari.
5. User membaca artikel edukasi untuk menambah pengetahuan.

## 5. Batasan Teknis

| Aspek | Ketentuan |
| --- | --- |
| Frontend | HTML5, CSS3, JavaScript (tanpa framework seperti React/Vue/Bootstrap-JS) |
| Backend | PHP native, tanpa framework (tanpa Laravel, CodeIgniter, dll.) |
| Database | MySQL (via XAMPP), akses dengan `mysqli` prepared statements (satu gaya saja, konsisten) |
| Library | Hanya Chart.js untuk grafik, disimpan lokal di `assets/vendor/` agar demo tetap jalan tanpa internet |
| Environment | XAMPP (Apache + MySQL), VSCode, Git |
| Browser target | Chrome dan Edge versi terbaru, tampilan responsif (desktop dan mobile) |
| Bahasa antarmuka | Bahasa Indonesia |

## 6. Struktur Folder

Sesuaikan penamaan dengan repo yang sudah ada (perhatikan huruf besar/kecil seperti `Includes` vs `includes`, harus konsisten di semua file `require`).

```
foreverhealth/
├─ index.php              # landing page + info SDGs 3
├─ login.php
├─ register.php
├─ logout.php
├─ dashboard.php
├─ sleep.php              # tracker tidur
├─ steps.php              # langkah harian + target
├─ calories.php           # tracker kalori
├─ heart-rate.php         # detak jantung
├─ workouts.php           # latihan
├─ calculator.php         # kalkulator kalori harian
├─ articles.php           # daftar artikel
├─ article-detail.php
├─ profile.php
├─ admin-articles.php     # khusus admin
├─ assets/                # css/style.css, vendor/chart.min.js, font, icon
├─ config/                # database.php (koneksi), app.php (konstanta)
├─ database/              # foreverhealth.sql (schema + data dummy)
├─ docs/                  # PRD, PLAN.md, ERD, flow
├─ img/                   # logo dan gambar statis
├─ includes/              # header.php, sidebar.php, footer.php, auth.php, functions.php
├─ script/                # validation.js, main.js, charts.js
└─ uploads/               # articles/ dan profiles/ (gambar upload)
```

## 7. Daftar Fitur dan Acceptance Criteria

### F1. Autentikasi (Register, Login, Logout)

- Register: nama, email, password, konfirmasi password. Email unik. Password disimpan dengan `password_hash()`.
- Login: email dan password, diverifikasi dengan `password_verify()`. Setelah sukses, `session_regenerate_id(true)` lalu redirect ke dashboard.
- Validasi JS (`script/validation.js`): format email, password minimal 8 karakter dengan minimal 1 huruf dan 1 angka, konfirmasi password sama, nama minimal 3 karakter. Pesan error tampil inline di bawah field, submit dicegah jika tidak valid, ada tombol show/hide password.
- Validasi PHP: seluruh aturan yang sama diulang di server (JS bisa dilewati).
- Pesan gagal login generik (tidak membocorkan apakah email terdaftar).
- Logout menghancurkan session. Halaman terproteksi mengarahkan ke login jika belum login.

### F2. Dashboard

- Kartu ringkasan hari ini: durasi tidur terakhir, langkah vs target (progress bar), kalori masuk vs target, detak jantung terakhir, total menit latihan minggu ini.
- Grafik 7 hari terakhir: langkah dan durasi tidur (Chart.js). Opsional: kalori.
- Tiga artikel terbaru.
- Tombol cepat ke tiap modul (Catat tidur, Catat langkah, dst.).
- Jika data kosong, tampilkan empty state yang ramah, bukan error.

### F3. Tracker Jam Tidur (`sleep.php`)

- Input: tanggal, jam tidur, jam bangun, kualitas tidur (1 sampai 5), catatan.
- Durasi dihitung otomatis; jika jam bangun lebih kecil dari jam tidur, dianggap melewati tengah malam.
- Tampilkan kategori durasi (lihat Bagian 8) dan rata-rata 7 hari.
- CRUD penuh. Satu catatan per tanggal per user.

### F4. Target Langkah Harian (`steps.php`)

- User mengatur target langkah harian (default 8.000, dapat diubah).
- Input jumlah langkah per tanggal. Satu catatan per tanggal per user (input ulang di tanggal yang sama menjadi update).
- Tampilkan progress bar hari ini, status tercapai atau belum, dan riwayat.
- Estimasi jarak dan kalori dari langkah (informasi tambahan, lihat Bagian 8).

### F5. Tracker Kalori Harian (`calories.php`)

- Input: tanggal, waktu makan (sarapan, makan siang, makan malam, camilan), nama makanan, kalori, catatan.
- Tampilkan total kalori hari ini terhadap target kalori, sisa kalori, dan pengelompokan per waktu makan.
- Filter berdasarkan tanggal. CRUD penuh.
- Target kalori diambil dari hasil kalkulator (F6) atau diisi manual di profil.

### F6. Kalkulator Kalori Harian (`calculator.php`)

- Input: gender, usia, tinggi, berat, level aktivitas, tujuan (turun berat badan, jaga berat, naikkan berat).
- Output: BMR, TDEE, dan target kalori sesuai tujuan, BMI beserta kategorinya.
- Form otomatis terisi dari data profil jika sudah ada.
- Tombol Simpan sebagai target kalori memperbarui target di `user_goals`.
- Kalkulasi dilakukan di PHP (server) dan boleh ditampilkan langsung tanpa reload memakai JS sebagai peningkatan.

### F7. Tracker Detak Jantung (`heart-rate.php`)

- Input: tanggal dan waktu pengukuran, bpm, kondisi (istirahat, aktif, setelah olahraga), catatan.
- Tampilkan label hasil sesuai kondisi (lihat Bagian 8), grafik bpm terakhir, dan rata-rata detak istirahat 7 hari.
- CRUD penuh. Disclaimer: bukan alat medis.

### F8. Tracker Latihan (`workouts.php`)

- Jenis latihan: jalan, lari, bersepeda, renang, lompat tali, gym, yoga, lainnya.
- Input: tanggal, jenis, durasi (menit), jarak (km, opsional), catatan.
- Kalori terbakar dihitung otomatis dengan rumus MET memakai berat badan terbaru user.
- Ringkasan: total menit dan kalori terbakar minggu ini. CRUD penuh.

### F9. Artikel Edukasi Kesehatan

- User: daftar artikel dengan filter kategori (Gizi, Tidur, Olahraga, Kesehatan Jantung, Kesehatan Mental, Gaya Hidup) dan pencarian judul; halaman detail artikel.
- Admin (`admin-articles.php`): tambah, ubah, hapus artikel, upload gambar sampul ke `uploads/articles/`.
- Sediakan minimal 6 artikel awal di data dummy (konten ringkas, ditulis sendiri atau diparafrasekan, cantumkan sumber).

### F10. Profil (`profile.php`)

- Ubah nama, gender, tanggal lahir, tinggi, berat, level aktivitas, foto profil, dan target (tidur, langkah, kalori).
- Ganti password (wajib password lama).

## 8. Aturan Bisnis dan Rumus

**BMI** = berat (kg) / (tinggi dalam meter)². Kategori: di bawah 18,5 kurus; 18,5 sampai 24,9 normal; 25 sampai 29,9 kelebihan berat; 30 ke atas obesitas.

**BMR (Mifflin-St Jeor)**

- Laki-laki: 10 × berat + 6,25 × tinggi(cm) − 5 × usia + 5
- Perempuan: 10 × berat + 6,25 × tinggi(cm) − 5 × usia − 161

**TDEE** = BMR × faktor aktivitas: sedentary 1,2; ringan 1,375; sedang 1,55; aktif 1,725; sangat aktif 1,9.

**Target kalori**: jaga berat = TDEE; turun berat = TDEE − 500; naik berat = TDEE + 500. Batas bawah target 1.200 kkal; jika hasil di bawah itu, tampilkan peringatan dan pakai 1.200.

**Kalori latihan** = MET × berat (kg) × durasi (jam). Nilai MET: jalan 3,5; lari 8,0; bersepeda 7,5; renang 6,0; lompat tali 10,0; gym 5,0; yoga 2,5; lainnya 4,0. (Perkiraan kasar, ditampilkan sebagai estimasi.)

**Estimasi langkah**: jarak (km) ≈ langkah × 0,0007; kalori ≈ langkah × 0,04.

**Kategori durasi tidur (dewasa)**: kurang dari 6 jam kurang; 6 sampai kurang dari 7 cukup; 7 sampai 9 ideal; lebih dari 9 berlebih.

**Detak jantung**

- Kondisi istirahat: di bawah 60 rendah (bisa normal pada orang terlatih); 60 sampai 100 normal; di atas 100 tinggi.
- Kondisi aktif atau setelah olahraga: tampilkan persentase terhadap detak maksimum (220 − usia) dan zonanya: kurang dari 60% ringan sekali; 60 sampai 70% ringan; 70 sampai 80% sedang; 80 sampai 90% berat; di atas 90% maksimal.

**Disclaimer wajib** (footer dan halaman terkait): Informasi pada website ini bersifat edukatif dan bukan pengganti saran, diagnosis, atau perawatan medis. Konsultasikan dengan tenaga kesehatan untuk kondisi tertentu.

## 9. Rancangan Database (MySQL)

Nama database: `foreverhealth`. Charset `utf8mb4`. Semua tabel data milik user memakai foreign key `user_id` dengan `ON DELETE CASCADE`.

```sql
CREATE DATABASE IF NOT EXISTS foreverhealth CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foreverhealth;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  gender ENUM('male','female') NULL,
  birth_date DATE NULL,
  height_cm DECIMAL(5,1) NULL,
  weight_kg DECIMAL(5,1) NULL,
  activity_level ENUM('sedentary','light','moderate','active','very_active') NOT NULL DEFAULT 'sedentary',
  photo VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE user_goals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  sleep_target_hours DECIMAL(3,1) NOT NULL DEFAULT 8.0,
  step_target INT NOT NULL DEFAULT 8000,
  calorie_target INT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE sleep_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  sleep_date DATE NOT NULL,
  bed_time TIME NOT NULL,
  wake_time TIME NOT NULL,
  duration_minutes INT NOT NULL,
  quality TINYINT NOT NULL DEFAULT 3,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sleep_user_date (user_id, sleep_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE step_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  log_date DATE NOT NULL,
  steps INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_steps_user_date (user_id, log_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE calorie_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  log_date DATE NOT NULL,
  meal_type ENUM('breakfast','lunch','dinner','snack') NOT NULL,
  food_name VARCHAR(150) NOT NULL,
  calories INT NOT NULL,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE heart_rate_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  measured_at DATETIME NOT NULL,
  bpm SMALLINT NOT NULL,
  condition_type ENUM('resting','active','post_workout') NOT NULL DEFAULT 'resting',
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE workout_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  workout_date DATE NOT NULL,
  workout_type ENUM('walking','running','cycling','swimming','jump_rope','gym','yoga','other') NOT NULL,
  duration_minutes INT NOT NULL,
  distance_km DECIMAL(5,2) NULL,
  calories_burned INT NOT NULL DEFAULT 0,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  category ENUM('gizi','tidur','olahraga','jantung','mental','gaya_hidup') NOT NULL,
  summary VARCHAR(300) NOT NULL,
  content TEXT NOT NULL,
  image VARCHAR(255) NULL,
  source VARCHAR(255) NULL,
  author_id INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (author_id) REFERENCES users(id)
);
```

**Data dummy yang harus ada di `foreverhealth.sql`**: 1 akun admin dan 2 akun user (password di-hash dengan `password_hash`, password demo dicatat di `docs/`), data tidur, langkah, kalori, detak jantung, dan latihan untuk 7 hari terakhir pada akun user demo supaya dashboard langsung terisi saat demo, serta minimal 6 artikel.

## 10. Validasi Input

| Field | Aturan |
| --- | --- |
| Email | Format valid, maksimal 150 karakter, unik |
| Password | Minimal 8 karakter, minimal 1 huruf dan 1 angka |
| Nama | 3 sampai 100 karakter |
| Tinggi | 50 sampai 250 cm |
| Berat | 20 sampai 300 kg |
| Usia (dari tanggal lahir) | 10 sampai 100 tahun |
| Langkah | Bilangan bulat 0 sampai 100.000 |
| Kalori makanan | Bilangan bulat 1 sampai 10.000 |
| Detak jantung | 30 sampai 220 bpm |
| Durasi latihan | 1 sampai 1.440 menit |
| Kualitas tidur | 1 sampai 5 |
| Tanggal | Format valid, tidak boleh di masa depan |
| Upload gambar | Hanya jpg, jpeg, png, webp; maksimal 2 MB; cek MIME dengan `finfo`; nama file di-rename acak |

Semua aturan dicek di sisi PHP. Aturan untuk login dan register juga dicek di JS.

## 11. Keamanan (Minimum Wajib)

- Prepared statements untuk semua query yang memakai input pengguna.
- `password_hash()` dan `password_verify()`; password tidak pernah disimpan atau ditampilkan mentah.
- `htmlspecialchars()` pada semua output yang berasal dari user (bungkus dalam helper `e()`).
- Session: `session_start()` terpusat, `session_regenerate_id(true)` setelah login, logout menghapus session.
- Proteksi halaman: `require_login()` di setiap halaman user dan `require_admin()` di halaman admin (di `includes/auth.php`).
- Otorisasi data: setiap query membaca, mengubah, atau menghapus data harus menyertakan `user_id` dari session, bukan dari input form.
- CSRF token di semua form POST (dibuat di `includes/functions.php`).
- Pola Post/Redirect/Get setelah create, update, dan delete untuk mencegah submit ganda.
- Folder `uploads/` tidak boleh mengeksekusi PHP (tambahkan `.htaccess` berisi `php_flag engine off` atau cukup validasi ketat ekstensi dan MIME).
- Pesan error ke user bersifat umum; detail error hanya untuk log.

## 12. Desain dan UX

- Tema: hijau/teal dengan putih (bersih, kesan sehat). Font: Poppins atau Inter (boleh disimpan lokal).
- Layout dalam: sidebar kiri (Dashboard, Tidur, Langkah, Kalori, Detak Jantung, Latihan, Kalkulator, Artikel, Profil), topbar dengan nama user dan tombol logout. Di mobile sidebar menjadi menu yang bisa dibuka-tutup.
- Halaman login dan register: kartu di tengah, ilustrasi atau info singkat SDGs 3 di sisi kiri pada layar lebar.
- Komponen yang dipakai ulang: kartu statistik, tabel riwayat, form modal atau form halaman, progress bar, badge kategori, pesan flash (sukses dan error).
- Setiap modul punya pola sama: ringkasan di atas, form tambah, tabel riwayat dengan tombol ubah dan hapus (dengan konfirmasi hapus).
- Empty state, pesan error, dan label form harus jelas dalam Bahasa Indonesia.
- Aksesibilitas dasar: label terhubung ke input, kontras warna cukup, ukuran tap target memadai di mobile.

## 13. Alur Pengguna

```
Landing → Register → Login → Dashboard
                          ↓
   ┌────────┬────────┬───────┴──┬──────────┬─────────┬──────────┐
 Tidur   Langkah   Kalori   Detak Jantung  Latihan  Kalkulator  Artikel
 (CRUD)  (CRUD+    (CRUD)    (CRUD)        (CRUD)   (hitung →   (baca)
          target)                                     simpan
                                                      target)
                          ↓
                   Profil → Logout

Admin: Login → Dashboard → Kelola Artikel (tambah / ubah / hapus + upload)
```

## 14. Rencana Pengerjaan (2 sampai 3 Minggu)

| Minggu | Target |
| --- | --- |
| 1 | Finalisasi PRD, ERD, `foreverhealth.sql` + data dummy, `config/database.php`, layout (header, sidebar, footer) + CSS dasar, `includes/functions.php` dan `auth.php`, Register, Login, Logout + validasi JS, Profil. Satu modul contoh (Tidur) selesai sebagai pola acuan. |
| 2 | Modul Langkah, Kalori, Kalkulator, Detak Jantung, Latihan mengikuti pola modul contoh. Dashboard (kartu + grafik) dikerjakan setelah modul-modul memiliki data. |
| 3 | Artikel + admin, polish UI dan responsif, pengujian menyeluruh, perbaikan bug, laporan, dan latihan demo. |

**Usulan pembagian 3 orang** (sesuaikan dengan PLAN.md kelompok):

- Anggota 1: fondasi (layout, auth, functions, profil) + Dashboard.
- Anggota 2: Tidur, Langkah, Kalori, Kalkulator.
- Anggota 3: Detak Jantung, Latihan, Artikel + admin.

Aturan kerja tim: layout, `functions.php`, dan CSS dasar dikunci di awal minggu 1 agar tidak bentrok; satu branch per modul; commit kecil dan sering; merge ke main hanya setelah modul diuji.

## 15. Pengujian dan Definition of Done

Sebuah modul dianggap selesai jika:

- Create, read, update, delete berjalan tanpa error.
- Validasi menolak input kosong, negatif, di luar rentang, dan teks pada kolom angka.
- Data user A tidak bisa dilihat atau diubah user B (coba ubah id di URL atau form).
- Halaman tidak bisa dibuka tanpa login; halaman admin tidak bisa dibuka user biasa.
- Tidak ada warning atau notice PHP, dan tampilan rapi di lebar layar desktop dan mobile.
- Kode sudah di-commit dan dapat dijelaskan oleh pembuatnya.

**Checklist uji akhir**: register dengan email ganda, login salah, login benar, akses langsung `dashboard.php` tanpa login, input tanggal besok, input detak jantung 500, upload file bukan gambar, hapus data lalu cek dashboard, tampilan di ukuran layar ponsel.

## 16. Panduan untuk AI Coding Assistant

Bagian ini disalin ke awal setiap sesi saat memakai AI (opencode, Claude, dll.).

**Konteks tetap**

- Website PHP native tanpa framework, MySQL via XAMPP, struktur folder seperti Bagian 6, skema database seperti Bagian 9, rumus seperti Bagian 8.
- Koneksi database di `config/database.php` dengan variabel `$conn` (mysqli).
- Tidak boleh memakai Composer, npm, atau framework; satu-satunya library adalah Chart.js lokal.

**Konvensi kode**

- Satu modul per tugas. Modul acuan: `sleep.php`. Modul lain meniru strukturnya (urutan: require config dan includes, cek login, tangani POST dengan validasi dan CSRF, redirect, ambil data, render HTML).
- Semua query memakai prepared statements dan menyertakan `user_id` dari session.
- Output selalu melalui `e()`; nama fungsi dan variabel dalam bahasa Inggris, teks antarmuka dalam Bahasa Indonesia.
- Helper di `includes/functions.php`: `e()`, `redirect()`, `flash_set()`, `flash_get()`, `csrf_token()`, `csrf_verify()`, `calc_bmi()`, `calc_bmr()`, `calc_tdee()`, `calc_workout_calories()`, `sleep_category()`, `hr_label()`.
- CSS di `assets/css/style.css` memakai CSS variables untuk warna; JS di `script/`.
- Jangan mengubah file di luar modul yang diminta tanpa menyebutkannya.

**Template prompt per modul**

```
Konteks: lihat PRD Forever Health (stack, struktur folder, skema DB, rumus, konvensi).
Tugas: buat modul [nama modul] sesuai Fitur [F#] pada PRD.
File yang dibuat/diubah: [daftar file].
Ikuti pola yang sama dengan sleep.php. Gunakan prepared statements, require_login(),
validasi PHP, CSRF token, dan pola Post/Redirect/Get.
Setelah kode selesai: (1) jelaskan alur request dari form sampai data tersimpan,
(2) daftar kasus uji yang harus saya coba.
```

**Urutan permintaan yang disarankan ke AI**: schema SQL + data dummy → `config` dan `includes` → layout dan CSS → register/login + `validation.js` → modul Tidur → modul lainnya → dashboard → artikel dan admin → polish dan pengujian.

## 17. Risiko dan Mitigasi

| Risiko | Mitigasi |
| --- | --- |
| Waktu terbatas | Kerjakan modul mengikuti pola yang sama; fitur tambahan hanya jika inti sudah selesai |
| Kode dari AI tidak dipahami anggota | Minta penjelasan alur tiap modul; setiap anggota menjelaskan modulnya di latihan demo |
| Konflik Git | Satu branch per modul; file layout dikunci di awal |
| Nama file/folder tidak konsisten (huruf besar/kecil) | Tetapkan satu penamaan di awal dan patuhi di semua `require` |
| Bug keamanan dasar | Pakai checklist Bagian 11 dan 15 di setiap modul |
| Data kosong saat demo | Sediakan data dummy 7 hari di `foreverhealth.sql` |

## 18. Pengembangan Lanjutan (Future Work)

Bookmark artikel, ekspor riwayat ke CSV, riwayat berat badan dan grafiknya, pengingat minum air, mode gelap, target berat badan dengan progres, dan integrasi perangkat wearable.
